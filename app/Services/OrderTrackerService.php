<?php

namespace App\Services;

use App\Jobs\WatermarkImageJob;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\OrderAddon;
use App\Models\OrderChat;
use App\Models\OrderReference;
use App\Models\OrderRevision;
use App\Models\OrderTrack;
use App\Models\Payout;
use App\Models\User;
use App\Services\Concerns\InteractsWithCatalogData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderTrackerService
{
    use InteractsWithCatalogData;

    public const TRACK_STAGES = [
        1 => 'Sketsa',
        2 => 'Line Art',
        3 => 'Pewarnaan',
        4 => 'Rendering',
    ];

    public const TRACKER_FILTER_KEYS = [
        'all',
        'needs_action',
        'in_review',
        'awaiting_final',
    ];

    public const ACTIVE_WIP_STATUSES = [
        'on_progress',
        'review',
        'revision',
        'awaiting_final_payment',
    ];

    public const CHATTABLE_ORDER_STATUSES = [
        'pending_review',
        'awaiting_dp',
        'on_progress',
        'review',
        'revision',
        'awaiting_final_payment',
    ];

    public const MAX_PENDING_DYNAMIC_INVOICES = 5;

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly WatermarkService $watermarkService
    ) {
    }

    public function getArtistTrackerData(User $artist, array $rawFilters = []): array
    {
        $rawFilter = $this->scalarParam($rawFilters, 'filter', 'all');
        $activeFilter = in_array($rawFilter, self::TRACKER_FILTER_KEYS, true) ? $rawFilter : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));
        $requestedOrderId = (int) $this->scalarParam($rawFilters, 'order');

        $baseQuery = Order::query()
            ->where('artist_id', $artist->id)
            ->whereIn('status', self::ACTIVE_WIP_STATUSES);

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $needsActionCount = (int) (($statusCounts['on_progress'] ?? 0) + ($statusCounts['revision'] ?? 0));
        $inReviewCount = (int) ($statusCounts['review'] ?? 0);
        $awaitingFinalCount = (int) ($statusCounts['awaiting_final_payment'] ?? 0);
        $totalActiveCount = $needsActionCount + $inReviewCount + $awaitingFinalCount;

        $summary = [
            'needs_action_count' => $needsActionCount,
            'in_review_count' => $inReviewCount,
            'awaiting_final_count' => $awaitingFinalCount,
            'total_active_count' => $totalActiveCount,
        ];

        $tabCounts = [
            'all' => $totalActiveCount,
            'needs_action' => $needsActionCount,
            'in_review' => $inReviewCount,
            'awaiting_final' => $awaitingFinalCount,
        ];

        $tabLabels = [
            'all' => 'Semua Aktif',
            'needs_action' => 'Perlu Unggah / Revisi',
            'in_review' => 'Menunggu Review',
            'awaiting_final' => 'Menunggu Pelunasan',
        ];

        $filterTabs = [];
        foreach (self::TRACKER_FILTER_KEYS as $key) {
            $params = array_filter([
                'filter' => $key !== 'all' ? $key : null,
                'search' => $search !== '' ? $search : null,
            ], fn ($v) => $v !== null);

            $filterTabs[] = [
                'key' => $key,
                'label' => $tabLabels[$key],
                'count' => $tabCounts[$key],
                'active' => $activeFilter === $key,
                'url' => route('artist.tracker.index', $params),
            ];
        }

        $query = (clone $baseQuery)
            ->with([
                'client:id,name,avatar_url',
                'commissionMenu:id,title,max_revision,estimated_days',
                'tracks' => fn ($q) => $q->orderBy('step_order'),
                'revisions' => fn ($q) => $q->orderByDesc('id'),
            ]);

        if ($activeFilter === 'needs_action') {
            $query->whereIn('status', ['on_progress', 'revision']);
        } elseif ($activeFilter === 'in_review') {
            $query->where('status', 'review');
        } elseif ($activeFilter === 'awaiting_final') {
            $query->where('status', 'awaiting_final_payment');
        }

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
            $query->where(function (Builder $sub) use ($pattern) {
                $sub->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('commissionMenu', fn (Builder $mq) => $mq->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('client', fn (Builder $cq) => $cq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $activeOrders = $query
            ->orderByRaw("CASE status WHEN 'revision' THEN 0 WHEN 'on_progress' THEN 1 WHEN 'review' THEN 2 WHEN 'awaiting_final_payment' THEN 3 ELSE 4 END ASC")
            ->orderBy('deadline_at')
            ->orderByDesc('id')
            ->get();

        $selectedOrder = null;
        if ($requestedOrderId > 0) {
            $selectedOrder = $activeOrders->firstWhere('id', $requestedOrderId)
                ?? Order::query()
                    ->whereKey($requestedOrderId)
                    ->where('artist_id', $artist->id)
                    ->whereIn('status', self::ACTIVE_WIP_STATUSES)
                    ->first();
        }

        if (! $selectedOrder && $activeOrders->isNotEmpty()) {
            $selectedOrder = $activeOrders->first();
        }

        $selectedOrderId = $selectedOrder ? (int) $selectedOrder->id : 0;

        $orders = $activeOrders
            ->map(fn (Order $item) => $this->formatTrackerQueueItem($item, $selectedOrderId, $activeFilter, $search))
            ->values()
            ->all();

        $workspace = null;
        if ($selectedOrder) {
            $this->ensureOrderTracksExist($selectedOrder);
            $selectedOrder->load([
                'client:id,name,avatar_url',
                'commissionMenu:id,title,category_id,estimated_days,max_revision,dp_percentage',
                'commissionMenu.category:id,name',
                'addons' => fn ($q) => $q->orderBy('id'),
                'references' => fn ($q) => $q->orderBy('id'),
                'tracks' => fn ($q) => $q->orderBy('step_order'),
                'tracks.revisions' => fn ($q) => $q->orderByDesc('id'),
                'revisions' => fn ($q) => $q->orderByDesc('id'),
                'invoices' => fn ($q) => $q->orderBy('id'),
                'invoices.items' => fn ($q) => $q->orderBy('id'),
                'chats' => fn ($q) => $q->orderBy('id'),
                'chats.sender:id,name,role,avatar_url',
            ]);

            $workspace = $this->formatArtistWorkspace($selectedOrder, $artist);
        }

        $filters = [
            'filter' => $activeFilter,
            'search' => $search,
        ];
        $hasActiveFilters = $activeFilter !== 'all' || $search !== '';

        return compact('summary', 'filterTabs', 'filters', 'hasActiveFilters', 'orders', 'workspace');
    }

    public function uploadTrackDraft(
        User $artist,
        Order $order,
        OrderTrack $track,
        UploadedFile $file,
        ?string $notes = null
    ): OrderTrack {
        if ((int) $order->artist_id !== (int) $artist->id) {
            throw new AuthorizationException('Anda tidak berhak mengunggah progres pada pesanan ini.');
        }

        if ((int) $track->order_id !== (int) $order->id) {
            abort(404);
        }

        if (! in_array($order->status, ['on_progress', 'revision'], true)) {
            throw ValidationException::withMessages([
                'draft_image' => 'Draf progres hanya dapat diunggah ketika pesanan berstatus dikerjakan atau perlu revisi.',
            ]);
        }

        if (! in_array($track->status, ['pending', 'revision'], true)) {
            throw ValidationException::withMessages([
                'draft_image' => "Tahap {$track->stage_name} tidak sedang menunggu unggahan draf baru.",
            ]);
        }

        $isFinalStage = (int) $track->step_order === 4;
        $directory = $isFinalStage
            ? "order-tracks/{$order->id}/final"
            : "order-tracks/{$order->id}/raw";

        $extension = strtolower($file->guessExtension() ?: $file->extension() ?: 'jpg');
        $filename = Str::uuid()->toString() . '.' . $extension;
        $storedPath = Storage::disk('local')->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'draft_image' => 'Gagal menyimpan berkas draf progres ke penyimpanan aman.',
            ]);
        }

        $oldPathsToDelete = [];

        try {
            $updatedTrack = DB::transaction(function () use (
                $artist,
                $order,
                $track,
                $storedPath,
                $notes,
                &$oldPathsToDelete
            ): OrderTrack {
                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $lockedOrder->artist_id !== (int) $artist->id) {
                    throw new AuthorizationException('Anda tidak berhak mengunggah progres pada pesanan ini.');
                }

                $lockedTrack = OrderTrack::query()
                    ->whereKey($track->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $lockedTrack->order_id !== (int) $lockedOrder->id) {
                    abort(404);
                }

                if (! in_array($lockedOrder->status, ['on_progress', 'revision'], true)) {
                    throw ValidationException::withMessages([
                        'draft_image' => 'Draf progres hanya dapat diunggah ketika pesanan berstatus dikerjakan atau perlu revisi.',
                    ]);
                }

                if (! in_array($lockedTrack->status, ['pending', 'revision'], true)) {
                    throw ValidationException::withMessages([
                        'draft_image' => "Tahap {$lockedTrack->stage_name} tidak sedang menunggu unggahan draf baru.",
                    ]);
                }

                $allTracks = OrderTrack::query()
                    ->where('order_id', $lockedOrder->id)
                    ->orderBy('step_order')
                    ->lockForUpdate()
                    ->get();

                $hasIncompletePrevious = $allTracks->contains(function (OrderTrack $item) use ($lockedTrack): bool {
                    return (int) $item->step_order < (int) $lockedTrack->step_order
                        && ! in_array($item->status, ['approved', 'completed'], true);
                });

                if ($hasIncompletePrevious) {
                    throw ValidationException::withMessages([
                        'draft_image' => 'Selesaikan dan dapatkan persetujuan client pada tahap sebelumnya terlebih dahulu.',
                    ]);
                }

                $hasOtherOpenStage = $allTracks->contains(function (OrderTrack $item) use ($lockedTrack): bool {
                    return (int) $item->id !== (int) $lockedTrack->id
                        && in_array($item->status, ['review', 'revision'], true);
                });

                if ($hasOtherOpenStage) {
                    throw ValidationException::withMessages([
                        'draft_image' => 'Masih ada tahap lain yang sedang ditinjau atau dalam proses revisi.',
                    ]);
                }

                $existingWatermark = (string) ($lockedTrack->watermarked_image_url ?? '');
                if ($existingWatermark !== '' && $this->watermarkService->isValidWatermarkedPath($existingWatermark, (int) $lockedOrder->id)) {
                    $oldPathsToDelete[] = $existingWatermark;
                }

                $isStepFour = (int) $lockedTrack->step_order === 4;
                if ($isStepFour) {
                    $existingFinal = (string) ($lockedTrack->final_file_url ?? '');
                    if ($existingFinal !== '' && $existingFinal !== $storedPath && $this->watermarkService->isValidFinalPath($existingFinal, (int) $lockedOrder->id)) {
                        $oldPathsToDelete[] = $existingFinal;
                    }
                }

                $trimmedNotes = trim((string) $notes);

                $trackPayload = [
                    'status' => 'review',
                    'watermarked_image_url' => null,
                    'notes' => $trimmedNotes !== '' ? $trimmedNotes : null,
                ];

                if ($isStepFour) {
                    $trackPayload['final_file_url'] = $storedPath;
                }

                $lockedTrack->update($trackPayload);

                OrderRevision::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('track_id', $lockedTrack->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'completed']);

                $lockedOrder->update(['status' => 'review']);

                WatermarkImageJob::dispatch(
                    (int) $lockedTrack->id,
                    $storedPath,
                    ! $isStepFour
                )->afterCommit();

                $this->notificationService->notifyUser(
                    $lockedOrder->client_id,
                    "Draf Tahap {$lockedTrack->stage_name} Siap Ditinjau",
                    "Artist mengunggah pratinjau ber-watermark tahap {$lockedTrack->stage_name} untuk pesanan #{$lockedOrder->order_number}. Silakan tinjau atau ajukan revisi.",
                    route('user.orders.show', ['order' => $lockedOrder->id]),
                    'user'
                );

                return $lockedTrack->fresh();
            });

            foreach ($oldPathsToDelete as $oldPath) {
                Storage::disk('local')->delete($oldPath);
            }

            return $updatedTrack;
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);

            throw $e;
        }
    }

    public function approveTrackByClient(User $client, Order $order, OrderTrack $track): array
    {
        return DB::transaction(function () use ($client, $order, $track): array {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with([
                    'commissionMenu:id,title,max_revision,dp_percentage',
                    'addons' => fn ($q) => $q->orderBy('id'),
                ])
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak menyetujui tahapan pesanan ini.');
            }

            $lockedTrack = OrderTrack::query()
                ->whereKey($track->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedTrack->order_id !== (int) $lockedOrder->id) {
                abort(404);
            }

            if ($lockedOrder->status !== 'review' || $lockedTrack->status !== 'review') {
                throw ValidationException::withMessages([
                    'track' => 'Tahap ini belum berada pada status menunggu tinjauan Anda.',
                ]);
            }

            $watermarkPath = (string) ($lockedTrack->watermarked_image_url ?? '');
            if ($watermarkPath === '' || ! $this->watermarkService->isValidWatermarkedPath($watermarkPath, (int) $lockedOrder->id)) {
                throw ValidationException::withMessages([
                    'track' => 'Pratinjau ber-watermark masih diproses sistem. Silakan muat ulang halaman beberapa saat lagi.',
                ]);
            }

            if ((int) $lockedTrack->step_order === 4) {
                $hasPendingDynamic = Invoice::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('invoice_type', 'dynamic')
                    ->where('status', 'unpaid')
                    ->whereNull('approved_at')
                    ->exists();

                if ($hasPendingDynamic) {
                    throw ValidationException::withMessages([
                        'track' => 'Harap setujui atau tolak pengajuan biaya tambahan (Dynamic Invoice) terlebih dahulu sebelum menyetujui tahap Rendering.',
                    ]);
                }

                $finalPath = (string) ($lockedTrack->final_file_url ?? '');
                if ($finalPath === '' || ! $this->watermarkService->isValidFinalPath($finalPath, (int) $lockedOrder->id)) {
                    throw ValidationException::withMessages([
                        'track' => 'Berkas karya final pada tahap Rendering belum lengkap. Hubungi artist melalui chat pesanan.',
                    ]);
                }
            }

            $lockedTrack->update([
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            if ((int) $lockedTrack->step_order < 4) {
                $lockedOrder->update(['status' => 'on_progress']);

                $this->notificationService->notifyUser(
                    $lockedOrder->artist_id,
                    "Tahap {$lockedTrack->stage_name} Disetujui Client",
                    "Client menyetujui tahap {$lockedTrack->stage_name} untuk pesanan #{$lockedOrder->order_number}. Silakan lanjutkan ke tahap berikutnya melalui Tracker WIP.",
                    route('artist.tracker.index', ['order' => $lockedOrder->id]),
                    'artist'
                );

                return [
                    'order' => $lockedOrder->fresh(),
                    'track' => $lockedTrack->fresh(),
                    'final_invoice' => null,
                    'auto_completed' => false,
                ];
            }

            $remainingFinalAmount = max(0, (int) round((float) $lockedOrder->final_amount));

            if ($remainingFinalAmount <= 0) {
                $paidInvoicesTotal = (float) Invoice::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', 'paid')
                    ->sum('amount');

                if ($paidInvoicesTotal + 0.01 < (float) $lockedOrder->total_amount) {
                    throw ValidationException::withMessages([
                        'track' => 'Total pembayaran pesanan belum mencukupi untuk menyelesaikan pesanan secara otomatis.',
                    ]);
                }

                $existingFinalInvoice = Invoice::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('invoice_type', 'final')
                    ->whereIn('status', ['unpaid', 'paid'])
                    ->lockForUpdate()
                    ->first();

                if ($existingFinalInvoice) {
                    if ($existingFinalInvoice->status !== 'paid') {
                        $existingFinalInvoice->update([
                            'status' => 'paid',
                            'paid_at' => now(),
                        ]);
                    }
                    $finalInvoice = $existingFinalInvoice->fresh('items');
                } else {
                    $menuTitle = $lockedOrder->commissionMenu?->title ?? 'Paket Komisi';
                    $finalInvoice = Invoice::create([
                        'invoice_number' => $this->generateUniqueFinalInvoiceNumber($lockedOrder->order_number),
                        'order_id' => $lockedOrder->id,
                        'invoice_type' => 'final',
                        'amount' => 0,
                        'status' => 'paid',
                        'due_date' => now(),
                        'paid_at' => now(),
                        'approved_at' => null,
                    ]);

                    InvoiceItem::create([
                        'invoice_id' => $finalInvoice->id,
                        'item_name' => Str::limit("Pelunasan Akhir (Lunas 100% via DP) - {$menuTitle}", 255, ''),
                        'qty' => 1,
                        'price' => 0,
                        'subtotal' => 0,
                    ]);
                    $finalInvoice = $finalInvoice->fresh('items');
                }

                $lockedOrder->update(['status' => 'completed']);

                if (! Payout::query()->where('order_id', $lockedOrder->id)->where('payout_stage', 'final')->exists()) {
                    $alreadyQueued = (float) Payout::query()->where('order_id', $lockedOrder->id)->sum('amount');
                    $payoutAmount = max(0.0, $paidInvoicesTotal - $alreadyQueued);

                    if ($payoutAmount > 0.01) {
                        $finalPayout = Payout::create([
                            'artist_id' => $lockedOrder->artist_id,
                            'order_id' => $lockedOrder->id,
                            'payout_stage' => 'final',
                            'amount' => $payoutAmount,
                            'status' => 'pending',
                        ]);

                        $this->notificationService->notifyPayoutQueued($finalPayout, $lockedOrder);
                    }
                }

                $this->notificationService->notifyUser(
                    $lockedOrder->client_id,
                    'Rendering Disetujui & Karya Siap Diunduh',
                    "Tahap Rendering pesanan #{$lockedOrder->order_number} disetujui. Karena DP sudah melunasi 100% tagihan, pesanan selesai dan berkas karya final kini tersedia.",
                    route('user.completed.index', ['search' => $lockedOrder->order_number]),
                    'user'
                );

                $this->notificationService->notifyUser(
                    $lockedOrder->artist_id,
                    'Rendering Disetujui & Masuk Antrean Payout',
                    "Client menyetujui hasil Rendering pesanan #{$lockedOrder->order_number} (lunas 100% via DP). Pencairan dana komisi penuh kini masuk antrean Admin.",
                    route('artist.payouts.index'),
                    'artist'
                );

                return [
                    'order' => $lockedOrder->fresh(),
                    'track' => $lockedTrack->fresh(),
                    'final_invoice' => $finalInvoice,
                    'auto_completed' => true,
                ];
            }

            $lockedOrder->update(['status' => 'awaiting_final_payment']);

            $existingFinalInvoice = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'final')
                ->whereIn('status', ['unpaid', 'paid'])
                ->lockForUpdate()
                ->first();

            $finalInvoice = $existingFinalInvoice ?? $this->createFinalInvoiceForOrder($lockedOrder);

            $amountLabel = number_format((float) $finalInvoice->amount, 0, ',', '.');

            $this->notificationService->notifyUser(
                $lockedOrder->client_id,
                'Rendering Disetujui & Invoice Pelunasan Terbit',
                "Tahap Rendering pesanan #{$lockedOrder->order_number} disetujui. Invoice pelunasan {$finalInvoice->invoice_number} sebesar Rp {$amountLabel} telah diterbitkan.",
                route('user.invoices.index', ['search' => $lockedOrder->order_number]),
                'user'
            );

            $this->notificationService->notifyUser(
                $lockedOrder->artist_id,
                'Rendering Disetujui Client',
                "Client menyetujui hasil Rendering pesanan #{$lockedOrder->order_number}. Sistem telah menerbitkan tagihan pelunasan ke Client.",
                route('artist.orders.show', ['order' => $lockedOrder->id]),
                'artist'
            );

            return [
                'order' => $lockedOrder->fresh(),
                'track' => $lockedTrack->fresh(),
                'final_invoice' => $finalInvoice,
                'auto_completed' => false,
            ];
        });
    }

    public function requestRevisionByClient(
        User $client,
        Order $order,
        OrderTrack $track,
        string $revisionNotes
    ): OrderRevision {
        return DB::transaction(function () use ($client, $order, $track, $revisionNotes): OrderRevision {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with('commissionMenu:id,max_revision')
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak mengajukan revisi pada pesanan ini.');
            }

            $lockedTrack = OrderTrack::query()
                ->whereKey($track->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedTrack->order_id !== (int) $lockedOrder->id) {
                abort(404);
            }

            if ($lockedOrder->status !== 'review' || $lockedTrack->status !== 'review') {
                throw ValidationException::withMessages([
                    'revision_notes' => 'Revisi hanya dapat diajukan saat draf tahap ini berstatus menunggu tinjauan.',
                ]);
            }

            $watermarkPath = (string) ($lockedTrack->watermarked_image_url ?? '');
            if ($watermarkPath === '' || ! $this->watermarkService->isValidWatermarkedPath($watermarkPath, (int) $lockedOrder->id)) {
                throw ValidationException::withMessages([
                    'revision_notes' => 'Pratinjau ber-watermark masih diproses sistem. Silakan muat ulang halaman beberapa saat lagi.',
                ]);
            }

            $maxRevision = max(0, (int) ($lockedOrder->commissionMenu?->max_revision ?? 0));
            $usedRevisions = OrderRevision::query()
                ->where('order_id', $lockedOrder->id)
                ->count();

            if ($usedRevisions >= $maxRevision) {
                throw ValidationException::withMessages([
                    'revision_notes' => $maxRevision <= 0
                        ? 'Paket komisi ini tidak menyediakan kuota revisi tambahan.'
                        : "Kuota revisi pesanan ini ({$maxRevision}x total) sudah habis terpakai.",
                ]);
            }

            $revision = OrderRevision::create([
                'order_id' => $lockedOrder->id,
                'track_id' => $lockedTrack->id,
                'revision_notes' => trim($revisionNotes),
                'status' => 'pending',
            ]);

            $lockedTrack->update(['status' => 'revision']);
            $lockedOrder->update(['status' => 'revision']);

            $remainingAfter = max(0, $maxRevision - ($usedRevisions + 1));

            $this->notificationService->notifyUser(
                $lockedOrder->artist_id,
                "Permintaan Revisi Tahap {$lockedTrack->stage_name}",
                "Client mengajukan revisi pada tahap {$lockedTrack->stage_name} untuk pesanan #{$lockedOrder->order_number} (sisa kuota revisi: {$remainingAfter}x).",
                route('artist.tracker.index', ['order' => $lockedOrder->id]),
                'artist'
            );

            return $revision;
        });
    }

    public function createDynamicInvoiceByArtist(User $artist, Order $order, array $validated): Invoice
    {
        return DB::transaction(function () use ($artist, $order, $validated): Invoice {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->artist_id !== (int) $artist->id) {
                throw new AuthorizationException('Anda tidak berhak membuat pengajuan biaya tambahan untuk pesanan ini.');
            }

            if (! in_array($lockedOrder->status, ['on_progress', 'review', 'revision'], true)) {
                throw ValidationException::withMessages([
                    'title' => 'Pengajuan biaya tambahan hanya dapat dibuat saat pesanan masih aktif dikerjakan sebelum pelunasan.',
                ]);
            }

            $hasFinalInvoice = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'final')
                ->whereIn('status', ['unpaid', 'paid'])
                ->exists();

            if ($hasFinalInvoice) {
                throw ValidationException::withMessages([
                    'title' => 'Invoice pelunasan akhir sudah diterbitkan sehingga tidak dapat menambah biaya baru.',
                ]);
            }

            $pendingCount = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'dynamic')
                ->where('status', 'unpaid')
                ->whereNull('approved_at')
                ->count();

            if ($pendingCount >= self::MAX_PENDING_DYNAMIC_INVOICES) {
                throw ValidationException::withMessages([
                    'title' => 'Maksimal 5 pengajuan biaya tambahan menunggu persetujuan client dalam satu waktu.',
                ]);
            }

            $qty = max(1, (int) $validated['qty']);
            $price = max(1000, (int) $validated['price']);
            $subtotal = $qty * $price;
            $title = trim((string) $validated['title']);

            $invoice = Invoice::create([
                'invoice_number' => $this->generateUniqueDynamicInvoiceNumber($lockedOrder->order_number),
                'order_id' => $lockedOrder->id,
                'invoice_type' => 'dynamic',
                'amount' => $subtotal,
                'status' => 'unpaid',
                'due_date' => now()->addDays(3),
                'paid_at' => null,
                'approved_at' => null,
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'item_name' => Str::limit($title, 255, ''),
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal,
            ]);

            $amountLabel = number_format($subtotal, 0, ',', '.');

            $this->notificationService->notifyUser(
                $lockedOrder->client_id,
                'Pengajuan Biaya Tambahan (Dynamic Invoice)',
                "Artist mengajukan biaya tambahan \"{$title}\" sebesar Rp {$amountLabel} pada pesanan #{$lockedOrder->order_number}. Silakan tinjau dan setujui di detail pesanan.",
                route('user.orders.show', ['order' => $lockedOrder->id]),
                'user'
            );

            return $invoice->fresh('items');
        });
    }

    public function approveDynamicInvoiceByClient(User $client, Order $order, Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($client, $order, $invoice): Invoice {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak menyetujui pengajuan biaya tambahan ini.');
            }

            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            if ((int) $lockedInvoice->order_id !== (int) $lockedOrder->id) {
                abort(404);
            }

            if ($lockedInvoice->invoice_type !== 'dynamic') {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Pengajuan biaya tambahan ini sudah diproses atau tidak lagi aktif.',
                ]);
            }

            $this->ensureDynamicInvoiceOrderActive($lockedOrder);

            if ($lockedInvoice->approved_at !== null) {
                return $lockedInvoice;
            }

            if ($lockedInvoice->status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Pengajuan biaya tambahan ini sudah diproses atau tidak lagi aktif.',
                ]);
            }

            $dynamicAmount = (int) round((float) $lockedInvoice->amount);
            if ($dynamicAmount <= 0) {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Nominal pengajuan biaya tambahan tidak valid.',
                ]);
            }

            if ($lockedInvoice->items->isEmpty()) {
                OrderAddon::create([
                    'order_id' => $lockedOrder->id,
                    'addon_id' => null,
                    'title' => 'Add-on Tambahan (' . $lockedInvoice->invoice_number . ')',
                    'qty' => 1,
                    'price' => $dynamicAmount,
                ]);
            } else {
                foreach ($lockedInvoice->items as $item) {
                    OrderAddon::create([
                        'order_id' => $lockedOrder->id,
                        'addon_id' => null,
                        'title' => $item->item_name,
                        'qty' => max(1, (int) $item->qty),
                        'price' => (int) round((float) $item->price),
                    ]);
                }
            }

            $newAddonsAmount = (int) round((float) $lockedOrder->addons_amount) + $dynamicAmount;
            $newTotalAmount = (int) round((float) $lockedOrder->total_amount) + $dynamicAmount;
            $newFinalAmount = (int) round((float) $lockedOrder->final_amount) + $dynamicAmount;

            $lockedOrder->update([
                'addons_amount' => $newAddonsAmount,
                'total_amount' => $newTotalAmount,
                'final_amount' => $newFinalAmount,
            ]);

            $lockedInvoice->update([
                'status' => 'cancelled',
                'approved_at' => now(),
            ]);

            $amountLabel = number_format($dynamicAmount, 0, ',', '.');

            $this->notificationService->notifyUser(
                $lockedOrder->artist_id,
                'Biaya Tambahan Disetujui Client',
                "Client menyetujui pengajuan {$lockedInvoice->invoice_number} sebesar Rp {$amountLabel} pada pesanan #{$lockedOrder->order_number}. Nominal diakumulasikan ke pelunasan akhir.",
                route('artist.tracker.index', ['order' => $lockedOrder->id]),
                'artist'
            );

            return $lockedInvoice->fresh();
        });
    }

    public function rejectDynamicInvoiceByClient(User $client, Order $order, Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($client, $order, $invoice): Invoice {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak menolak pengajuan biaya tambahan ini.');
            }

            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedInvoice->order_id !== (int) $lockedOrder->id) {
                abort(404);
            }

            if ($lockedInvoice->invoice_type !== 'dynamic' || $lockedInvoice->approved_at !== null) {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Pengajuan biaya tambahan ini sudah diproses atau tidak lagi aktif.',
                ]);
            }

            $this->ensureDynamicInvoiceOrderActive($lockedOrder);

            if ($lockedInvoice->status === 'cancelled') {
                return $lockedInvoice;
            }

            if ($lockedInvoice->status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Pengajuan biaya tambahan ini sudah diproses atau tidak lagi aktif.',
                ]);
            }

            $lockedInvoice->update([
                'status' => 'cancelled',
                'approved_at' => null,
            ]);

            $this->notificationService->notifyUser(
                $lockedOrder->artist_id,
                'Biaya Tambahan Ditolak Client',
                "Client menolak pengajuan biaya tambahan {$lockedInvoice->invoice_number} pada pesanan #{$lockedOrder->order_number}. Silakan koordinasi kembali via chat pesanan.",
                route('artist.tracker.index', ['order' => $lockedOrder->id]),
                'artist'
            );

            return $lockedInvoice->fresh();
        });
    }

    public function cancelDynamicInvoiceByArtist(User $artist, Order $order, Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($artist, $order, $invoice): Invoice {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->artist_id !== (int) $artist->id) {
                throw new AuthorizationException('Anda tidak berhak membatalkan pengajuan biaya tambahan ini.');
            }

            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedInvoice->order_id !== (int) $lockedOrder->id) {
                abort(404);
            }

            if ($lockedInvoice->invoice_type !== 'dynamic' || $lockedInvoice->approved_at !== null) {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Pengajuan biaya tambahan ini sudah diproses atau tidak dapat dibatalkan.',
                ]);
            }

            $this->ensureDynamicInvoiceOrderActive($lockedOrder);

            if ($lockedInvoice->status === 'cancelled') {
                return $lockedInvoice;
            }

            if ($lockedInvoice->status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'dynamic_invoice' => 'Pengajuan biaya tambahan ini sudah diproses atau tidak dapat dibatalkan.',
                ]);
            }

            $lockedInvoice->update([
                'status' => 'cancelled',
                'approved_at' => null,
            ]);

            $this->notificationService->notifyUser(
                $lockedOrder->client_id,
                'Pengajuan Biaya Tambahan Dibatalkan',
                "Artist membatalkan pengajuan biaya tambahan {$lockedInvoice->invoice_number} untuk pesanan #{$lockedOrder->order_number}.",
                route('user.orders.show', ['order' => $lockedOrder->id]),
                'user'
            );

            return $lockedInvoice->fresh();
        });
    }

    private function ensureDynamicInvoiceOrderActive(Order $lockedOrder): void
    {
        if (! in_array($lockedOrder->status, ['on_progress', 'review', 'revision'], true)) {
            throw ValidationException::withMessages([
                'dynamic_invoice' => 'Status pesanan saat ini tidak memungkinkan perubahan biaya tambahan.',
            ]);
        }

        $hasFinalInvoice = Invoice::query()
            ->where('order_id', $lockedOrder->id)
            ->where('invoice_type', 'final')
            ->whereIn('status', ['unpaid', 'paid'])
            ->exists();

        if ($hasFinalInvoice) {
            throw ValidationException::withMessages([
                'dynamic_invoice' => 'Invoice pelunasan akhir sudah diterbitkan untuk pesanan ini.',
            ]);
        }
    }

    public function sendOrderChat(
        User $sender,
        Order $order,
        ?string $message,
        ?UploadedFile $attachment = null
    ): OrderChat {
        $isParticipant = (int) $sender->id === (int) $order->client_id
            || (int) $sender->id === (int) $order->artist_id;

        if (! $isParticipant) {
            throw new AuthorizationException('Anda tidak berhak mengirim pesan pada pesanan ini.');
        }

        if (! in_array($order->status, self::CHATTABLE_ORDER_STATUSES, true)) {
            throw ValidationException::withMessages([
                'message' => 'Chat pesanan ditutup karena pesanan sudah selesai atau dibatalkan.',
            ]);
        }

        $trimmedMessage = trim((string) $message);
        if ($trimmedMessage === '' && ! ($attachment instanceof UploadedFile && $attachment->isValid())) {
            throw ValidationException::withMessages([
                'message' => 'Tulis pesan atau lampirkan gambar terlebih dahulu.',
            ]);
        }

        $storedAttachmentPath = null;
        if ($attachment instanceof UploadedFile && $attachment->isValid()) {
            $extension = strtolower($attachment->guessExtension() ?: $attachment->extension() ?: 'jpg');
            $filename = Str::uuid()->toString() . '.' . $extension;
            $putResult = Storage::disk('local')->putFileAs(
                "order-chats/{$order->id}",
                $attachment,
                $filename
            );

            if ($putResult === false) {
                throw ValidationException::withMessages([
                    'attachment' => 'Gagal menyimpan lampiran gambar chat.',
                ]);
            }

            $storedAttachmentPath = $putResult;
        }

        try {
            return DB::transaction(function () use ($sender, $order, $trimmedMessage, $storedAttachmentPath): OrderChat {
                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($lockedOrder->status, self::CHATTABLE_ORDER_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'message' => 'Chat pesanan ditutup karena pesanan sudah selesai atau dibatalkan.',
                    ]);
                }

                $chat = OrderChat::create([
                    'order_id' => $lockedOrder->id,
                    'sender_id' => $sender->id,
                    'message' => $trimmedMessage !== '' ? $trimmedMessage : 'Lampiran gambar',
                    'attachment_url' => $storedAttachmentPath,
                ]);

                $isClientSender = (int) $sender->id === (int) $lockedOrder->client_id;
                $recipientId = $isClientSender ? $lockedOrder->artist_id : $lockedOrder->client_id;
                $recipientRole = $isClientSender ? 'artist' : 'user';
                $senderLabel = $isClientSender ? 'Client' : 'Artist';

                $recipientLink = $isClientSender
                    ? (in_array($lockedOrder->status, self::ACTIVE_WIP_STATUSES, true)
                        ? route('artist.tracker.index', ['order' => $lockedOrder->id]) . '#order-chat'
                        : route('artist.orders.show', ['order' => $lockedOrder->id]) . '#order-chat')
                    : route('user.orders.show', ['order' => $lockedOrder->id]) . '#order-chat';

                $excerpt = Str::limit($chat->message, 90);

                $this->notificationService->notifyUser(
                    $recipientId,
                    "Pesan Baru dari {$senderLabel}",
                    "Pesanan #{$lockedOrder->order_number}: \"{$excerpt}\"",
                    $recipientLink,
                    $recipientRole
                );

                return $chat;
            });
        } catch (\Throwable $e) {
            if ($storedAttachmentPath !== null) {
                Storage::disk('local')->delete($storedAttachmentPath);
            }

            throw $e;
        }
    }

    public function serveTrackPreview(User $viewer, Order $order, OrderTrack $track): BinaryFileResponse
    {
        $isParticipant = $viewer->role === 'admin'
            || (int) $viewer->id === (int) $order->client_id
            || (int) $viewer->id === (int) $order->artist_id;

        if (! $isParticipant) {
            throw new AuthorizationException('Anda tidak berhak melihat pratinjau tahap pesanan ini.');
        }

        if ((int) $track->order_id !== (int) $order->id) {
            abort(404);
        }

        $relativePath = (string) ($track->watermarked_image_url ?? '');
        if ($relativePath === '' || ! $this->watermarkService->isValidWatermarkedPath($relativePath, (int) $order->id)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            abort(404);
        }

        return response()->file($disk->path($relativePath), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="preview-tahap-' . (int) $track->step_order . '.jpg"',
        ]);
    }

    public function serveChatAttachment(User $viewer, Order $order, OrderChat $chat): BinaryFileResponse
    {
        $isParticipant = $viewer->role === 'admin'
            || (int) $viewer->id === (int) $order->client_id
            || (int) $viewer->id === (int) $order->artist_id;

        if (! $isParticipant) {
            throw new AuthorizationException('Anda tidak berhak mengakses lampiran chat pesanan ini.');
        }

        if ((int) $chat->order_id !== (int) $order->id) {
            abort(404);
        }

        $relativePath = (string) ($chat->attachment_url ?? '');
        if ($relativePath === '' || ! $this->isValidChatAttachmentPath($relativePath, (int) $order->id)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            abort(404);
        }

        return response()->file($disk->path($relativePath), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function formatDetailedTracksForOrder(Order $order, string $viewerRole): array
    {
        $order->loadMissing(['tracks.revisions', 'commissionMenu', 'invoices']);

        $byStep = $order->tracks->keyBy('step_order');
        $revisionSummary = $this->buildRevisionSummary($order);
        $hasPendingDynamic = $order->invoices->contains(
            fn (Invoice $inv): bool => $inv->invoice_type === 'dynamic'
                && $inv->status === 'unpaid'
                && $inv->approved_at === null
        );

        $allPreviousApproved = true;
        $hasAnyOpenStage = $order->tracks->contains(
            fn (OrderTrack $item): bool => in_array($item->status, ['review', 'revision'], true)
        );

        $result = [];

        foreach (self::TRACK_STAGES as $stepOrder => $defaultName) {
            /** @var OrderTrack|null $track */
            $track = $byStep->get($stepOrder);
            $status = $track?->status ?? 'pending';

            $stateMap = match ($status) {
                'approved', 'completed' => ['label' => 'Disetujui', 'tone' => 'emerald'],
                'review' => ['label' => 'Menunggu Tinjauan', 'tone' => 'amber'],
                'revision' => ['label' => 'Perlu Revisi', 'tone' => 'sky'],
                default => ['label' => 'Menunggu', 'tone' => 'stone'],
            };

            $hasPreview = $track !== null
                && ! empty($track->watermarked_image_url)
                && $this->watermarkService->isValidWatermarkedPath((string) $track->watermarked_image_url, (int) $order->id);

            $isProcessingWatermark = $track !== null
                && $status === 'review'
                && ! $hasPreview;

            $hasFinalFile = $track !== null
                && $stepOrder === 4
                && ! empty($track->final_file_url)
                && $this->watermarkService->isValidFinalPath((string) $track->final_file_url, (int) $order->id);

            $hasBlockingOpenStage = $hasAnyOpenStage && ! in_array($status, ['review', 'revision'], true);

            $canUpload = $viewerRole === 'artist'
                && $track !== null
                && in_array($order->status, ['on_progress', 'revision'], true)
                && $allPreviousApproved
                && in_array($status, ['pending', 'revision'], true)
                && ! $hasBlockingOpenStage;

            $canClientRespond = $viewerRole === 'user'
                && $track !== null
                && $order->status === 'review'
                && $status === 'review'
                && $hasPreview;

            $canApprove = $canClientRespond && ! ($stepOrder === 4 && $hasPendingDynamic);
            $blockedApproveReason = ($canClientRespond && $stepOrder === 4 && $hasPendingDynamic)
                ? 'Setujui atau tolak pengajuan biaya tambahan terlebih dahulu sebelum menyetujui tahap Rendering.'
                : null;

            $canRequestRevision = $canClientRespond && $revisionSummary['can_request_more'];

            $trackRevisions = $track
                ? $track->revisions
                    ->sortByDesc('id')
                    ->map(fn (OrderRevision $rev) => [
                        'id' => $rev->id,
                        'notes' => $rev->revision_notes,
                        'status' => $rev->status,
                        'status_label' => $rev->status === 'completed' ? 'Sudah Diperbaiki' : 'Menunggu Revisi',
                        'created_at_label' => $rev->created_at
                            ? $rev->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                            : '-',
                    ])
                    ->values()
                    ->all()
                : [];

            $result[] = [
                'id' => $track?->id,
                'step' => $stepOrder,
                'name' => $track?->stage_name ?? $defaultName,
                'status' => $status,
                'status_label' => $stateMap['label'],
                'tone' => $stateMap['tone'],
                'notes' => $track?->notes,
                'approved_at_label' => $track?->approved_at
                    ? $track->approved_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                    : null,
                'has_preview' => $hasPreview,
                'preview_url' => ($hasPreview && $track)
                    ? route('orders.tracks.preview', ['order' => $order->id, 'track' => $track->id])
                    : null,
                'is_processing_watermark' => $isProcessingWatermark,
                'has_final_file' => $hasFinalFile,
                'is_locked' => ! $allPreviousApproved && $status === 'pending',
                'can_upload' => $canUpload,
                'upload_url' => ($canUpload && $track)
                    ? route('artist.tracker.upload', ['order' => $order->id, 'track' => $track->id])
                    : null,
                'can_client_respond' => $canClientRespond,
                'can_approve' => $canApprove,
                'blocked_approve_reason' => $blockedApproveReason,
                'can_request_revision' => $canRequestRevision,
                'approve_url' => ($track && $viewerRole === 'user')
                    ? route('user.orders.tracks.approve', ['order' => $order->id, 'track' => $track->id])
                    : null,
                'revision_url' => ($track && $viewerRole === 'user')
                    ? route('user.orders.tracks.revision', ['order' => $order->id, 'track' => $track->id])
                    : null,
                'revisions' => $trackRevisions,
            ];

            if (! in_array($status, ['approved', 'completed'], true)) {
                $allPreviousApproved = false;
            }
        }

        return $result;
    }

    public function formatDynamicInvoicesForOrder(Order $order, string $viewerRole): array
    {
        $order->loadMissing('invoices.items');
        $canRespondOrder = in_array($order->status, ['on_progress', 'review', 'revision'], true);
        $hasFinalInvoice = $order->invoices->contains(
            fn (Invoice $inv): bool => $inv->invoice_type === 'final' && in_array($inv->status, ['unpaid', 'paid'], true)
        );

        return $order->invoices
            ->filter(fn (Invoice $inv): bool => $inv->invoice_type === 'dynamic')
            ->sortByDesc('id')
            ->map(function (Invoice $inv) use ($order, $viewerRole, $canRespondOrder, $hasFinalInvoice): array {
                $isApprovedMerged = $inv->approved_at !== null;
                $isPending = $inv->status === 'unpaid' && ! $isApprovedMerged;

                if ($isApprovedMerged) {
                    $statusLabel = 'Disetujui · Masuk Pelunasan';
                    $statusTone = 'sky';
                } elseif ($isPending) {
                    $statusLabel = 'Menunggu Persetujuan Client';
                    $statusTone = 'amber';
                } else {
                    $statusLabel = 'Ditolak / Dibatalkan';
                    $statusTone = 'stone';
                }

                $firstItem = $inv->items->first();
                $canAct = $isPending && $canRespondOrder && ! $hasFinalInvoice;

                return [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'title' => $firstItem?->item_name ?? 'Biaya Tambahan',
                    'qty' => (int) ($firstItem?->qty ?? 1),
                    'unit_price' => (int) round((float) ($firstItem?->price ?? $inv->amount)),
                    'amount' => (int) round((float) $inv->amount),
                    'status' => $inv->status,
                    'is_pending' => $isPending,
                    'is_approved_merged' => $isApprovedMerged,
                    'status_label' => $statusLabel,
                    'status_tone' => $statusTone,
                    'created_at_label' => $inv->created_at
                        ? $inv->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',
                    'approved_at_label' => $inv->approved_at
                        ? $inv->approved_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : null,
                    'can_approve' => $canAct && $viewerRole === 'user',
                    'can_reject' => $canAct && $viewerRole === 'user',
                    'can_cancel' => $canAct && $viewerRole === 'artist',
                    'approve_url' => route('user.orders.dynamicInvoices.approve', ['order' => $order->id, 'invoice' => $inv->id]),
                    'reject_url' => route('user.orders.dynamicInvoices.reject', ['order' => $order->id, 'invoice' => $inv->id]),
                    'cancel_url' => route('artist.tracker.dynamicInvoices.cancel', ['order' => $order->id, 'invoice' => $inv->id]),
                ];
            })
            ->values()
            ->all();
    }

    public function formatChatsForOrder(Order $order, User $viewer): array
    {
        $order->loadMissing('chats.sender:id,name,role,avatar_url');

        return $order->chats
            ->sortBy('id')
            ->map(function (OrderChat $chat) use ($order, $viewer): array {
                $senderName = $chat->sender?->name ?? 'Pengguna Artsy';
                $isMine = (int) $chat->sender_id === (int) $viewer->id;
                $senderRole = (int) $chat->sender_id === (int) $order->artist_id ? 'Artist' : 'Client';

                $hasAttachment = ! empty($chat->attachment_url)
                    && $this->isValidChatAttachmentPath((string) $chat->attachment_url, (int) $order->id);

                return [
                    'id' => $chat->id,
                    'sender_name' => $senderName,
                    'sender_initial' => mb_strtoupper(mb_substr($senderName, 0, 1, 'UTF-8'), 'UTF-8'),
                    'sender_avatar_url' => self::resolveSafeImageUrl($chat->sender?->avatar_url),
                    'sender_role_label' => $senderRole,
                    'is_mine' => $isMine,
                    'message' => $chat->message,
                    'has_attachment' => $hasAttachment,
                    'attachment_url' => $hasAttachment
                        ? route('orders.chats.attachment', ['order' => $order->id, 'chat' => $chat->id])
                        : null,
                    'created_at_label' => $chat->created_at
                        ? $chat->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',
                ];
            })
            ->values()
            ->all();
    }

    public function buildRevisionSummary(Order $order): array
    {
        $order->loadMissing(['commissionMenu:id,max_revision', 'revisions']);
        $max = max(0, (int) ($order->commissionMenu?->max_revision ?? 0));
        $used = $order->revisions->count();
        $remaining = max(0, $max - $used);

        return [
            'used' => $used,
            'max' => $max,
            'remaining' => $remaining,
            'can_request_more' => $remaining > 0,
        ];
    }

    private function ensureOrderTracksExist(Order $order): void
    {
        if ($order->tracks()->exists()) {
            return;
        }

        foreach (self::TRACK_STAGES as $stepOrder => $stageName) {
            OrderTrack::create([
                'order_id' => $order->id,
                'step_order' => $stepOrder,
                'stage_name' => $stageName,
                'status' => 'pending',
            ]);
        }
    }

    private function formatTrackerQueueItem(Order $order, int $selectedOrderId, string $activeFilter, string $search): array
    {
        $clientName = $order->client?->name ?? 'Client Artsy';
        $meta = OrderService::ARTIST_ORDER_STATUS_META[$order->status] ?? [
            'label' => ucfirst(str_replace('_', ' ', $order->status)),
            'tone' => 'stone',
        ];

        $approvedCount = $order->tracks
            ->filter(fn (OrderTrack $t): bool => in_array($t->status, ['approved', 'completed'], true))
            ->count();

        $activeTrack = $order->tracks
            ->sortBy('step_order')
            ->first(fn (OrderTrack $t): bool => ! in_array($t->status, ['approved', 'completed'], true))
            ?? $order->tracks->sortByDesc('step_order')->first();

        $currentStageLabel = $activeTrack
            ? "Tahap {$activeTrack->step_order}: {$activeTrack->stage_name}"
            : 'Siap Tahap 1: Sketsa';

        $params = array_filter([
            'filter' => $activeFilter !== 'all' ? $activeFilter : null,
            'search' => $search !== '' ? $search : null,
            'order' => $order->id,
        ], fn ($v) => $v !== null);

        $revisionSummary = $this->buildRevisionSummary($order);

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'client_name' => $clientName,
            'client_initial' => mb_strtoupper(mb_substr($clientName, 0, 1, 'UTF-8'), 'UTF-8'),
            'client_avatar_url' => self::resolveSafeImageUrl($order->client?->avatar_url),
            'status' => $order->status,
            'status_label' => $meta['label'],
            'status_tone' => $meta['tone'],
            'current_stage_label' => $currentStageLabel,
            'approved_count' => $approvedCount,
            'revision_used' => $revisionSummary['used'],
            'max_revision' => $revisionSummary['max'],
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'selected' => (int) $order->id === $selectedOrderId,
            'select_url' => route('artist.tracker.index', $params),
        ];
    }

    private function formatArtistWorkspace(Order $order, User $artist): array
    {
        $clientName = $order->client?->name ?? 'Client Artsy';
        $meta = OrderService::ARTIST_ORDER_STATUS_META[$order->status] ?? [
            'label' => ucfirst(str_replace('_', ' ', $order->status)),
            'tone' => 'stone',
            'description' => '',
        ];

        $tracks = $this->formatDetailedTracksForOrder($order, 'artist');
        $activeUploadTrack = collect($tracks)->first(fn (array $t): bool => $t['can_upload']);
        $dynamicInvoices = $this->formatDynamicInvoicesForOrder($order, 'artist');
        $pendingDynamicCount = collect($dynamicInvoices)->where('is_pending', true)->count();

        $hasFinalInvoice = $order->invoices->contains(
            fn (Invoice $inv): bool => $inv->invoice_type === 'final' && in_array($inv->status, ['unpaid', 'paid'], true)
        );

        $canCreateDynamicInvoice = in_array($order->status, ['on_progress', 'review', 'revision'], true)
            && ! $hasFinalInvoice
            && $pendingDynamicCount < self::MAX_PENDING_DYNAMIC_INVOICES;

        $references = $order->references
            ->map(function (OrderReference $ref) use ($order): ?array {
                $path = (string) $ref->file_url;
                if (preg_match('#^order-references/' . $order->id . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i', $path)) {
                    $url = route('orders.references.show', ['order' => $order->id, 'reference' => $ref->id]);
                } else {
                    $url = self::resolveSafeImageUrl($path);
                }

                return $url ? ['id' => $ref->id, 'url' => $url] : null;
            })
            ->filter()
            ->values()
            ->map(fn (array $ref, int $index): array => [
                'id' => $ref['id'],
                'url' => $ref['url'],
                'label' => 'Referensi #' . ($index + 1),
            ])
            ->all();

        $addons = $order->addons
            ->map(function (OrderAddon $addon): array {
                $qty = max(1, (int) $addon->qty);
                $price = (int) round((float) $addon->price);

                return [
                    'title' => $addon->title,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $price * $qty,
                    'is_dynamic' => $addon->addon_id === null,
                ];
            })
            ->values()
            ->all();
            

        return [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
                'category_name' => $order->commissionMenu?->category?->name ?? 'Umum',
                'client_name' => $clientName,
                'client_initial' => mb_strtoupper(mb_substr($clientName, 0, 1, 'UTF-8'), 'UTF-8'),
                'client_avatar_url' => self::resolveSafeImageUrl($order->client?->avatar_url),
                'status' => $order->status,
                'status_label' => $meta['label'],
                'status_tone' => $meta['tone'],
                'status_description' => $meta['description'],
                'concept_description' => $order->concept_description,
                'vibes' => $order->vibes,
                'background_type' => $order->background_type,
                'character_count' => (int) $order->character_count,
                'deadline_label' => $order->deadline_at
                    ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                    : '-',
                'base_amount' => (int) round((float) $order->base_amount),
                'addons_amount' => (int) round((float) $order->addons_amount),
                'total_amount' => (int) round((float) $order->total_amount),
                'total_potongan' => (int) round((float) $order->total_amount * 0.10),
                'dp_amount' => (int) round((float) $order->dp_amount),
                'final_amount' => (int) round((float) $order->final_amount),
                'detail_url' => route('artist.orders.show', ['order' => $order->id]),
                'references' => $references,
                'addons' => $addons,
            ],
            'revisionSummary' => $this->buildRevisionSummary($order),
            'tracks' => $tracks,
            'activeUploadTrack' => $activeUploadTrack,
            'dynamicInvoices' => $dynamicInvoices,
            'pendingDynamicCount' => $pendingDynamicCount,
            'canCreateDynamicInvoice' => $canCreateDynamicInvoice,
            'dynamicInvoiceStoreUrl' => route('artist.tracker.dynamicInvoices.store', ['order' => $order->id]),
            'chats' => $this->formatChatsForOrder($order, $artist),
            'canChat' => in_array($order->status, self::CHATTABLE_ORDER_STATUSES, true),
            'chatStoreUrl' => route('orders.chats.store', ['order' => $order->id]),
        ];
    }

    public function issueFinalInvoiceForOrder(Order $order): Invoice
    {
        return $this->createFinalInvoiceForOrder($order);
    }

    private function createFinalInvoiceForOrder(Order $order): Invoice
    {
        $finalAmount = max(0, (int) round((float) $order->final_amount));
        $menuTitle = $order->commissionMenu?->title ?? 'Paket Komisi';

        $invoice = Invoice::create([
            'invoice_number' => $this->generateUniqueFinalInvoiceNumber($order->order_number),
            'order_id' => $order->id,
            'invoice_type' => 'final',
            'amount' => $finalAmount,
            'status' => 'unpaid',
            'due_date' => now()->addDays(2),
            'paid_at' => null,
            'approved_at' => null,
        ]);

        $dynamicAddons = $order->addons
            ->filter(fn (OrderAddon $addon): bool => $addon->addon_id === null)
            ->values();

        $dynamicSum = 0;
        $dynamicItems = [];
        foreach ($dynamicAddons as $addon) {
            $qty = max(1, (int) $addon->qty);
            $price = (int) round((float) $addon->price);
            $subtotal = $qty * $price;
            if ($subtotal <= 0) {
                continue;
            }
            $dynamicSum += $subtotal;
            $dynamicItems[] = [
                'item_name' => Str::limit("Add-on Tambahan: {$addon->title}", 255, ''),
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal,
            ];
        }

        $baseRemaining = $finalAmount - $dynamicSum;

        if ($baseRemaining > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'item_name' => Str::limit("Sisa Pelunasan - {$menuTitle}", 255, ''),
                'qty' => 1,
                'price' => $baseRemaining,
                'subtotal' => $baseRemaining,
            ]);

            foreach ($dynamicItems as $itemPayload) {
                InvoiceItem::create(array_merge(['invoice_id' => $invoice->id], $itemPayload));
            }
        } elseif ($baseRemaining === 0 && $dynamicItems !== []) {
            foreach ($dynamicItems as $itemPayload) {
                InvoiceItem::create(array_merge(['invoice_id' => $invoice->id], $itemPayload));
            }
        } else {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'item_name' => Str::limit("Pelunasan Akhir - {$menuTitle}", 255, ''),
                'qty' => 1,
                'price' => $finalAmount,
                'subtotal' => $finalAmount,
            ]);
        }

        return $invoice->fresh('items');
    }

    private function generateUniqueFinalInvoiceNumber(string $orderNumber): string
    {
        $base = 'INV-' . $orderNumber . '-FINAL';
        $candidate = $base;
        $counter = 1;

        while (Invoice::query()->where('invoice_number', $candidate)->exists()) {
            $counter++;
            $candidate = $base . '-' . $counter;
        }

        return $candidate;
    }

    private function generateUniqueDynamicInvoiceNumber(string $orderNumber): string
    {
        do {
            $candidate = 'INV-' . $orderNumber . '-DYN-' . strtoupper(Str::random(4));
        } while (Invoice::query()->where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    private function isValidChatAttachmentPath(string $path, int $orderId): bool
    {
        return (bool) preg_match(
            '#^order-chats/' . $orderId . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i',
            $path
        );
    }
}
