<?php

namespace App\Services;

use App\Models\CommissionMenu;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\OrderAddon;
use App\Models\OrderReference;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Review;
use App\Models\User;
use App\Services\Concerns\InteractsWithCatalogData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminOrderService
{
    use InteractsWithCatalogData;

    public const ALLOWED_STATUS_FILTERS = [
        'all',
        'active',
        'needs_refund',
        'overdue',
        'completed',
        'refunded',
        'cancelled',
        'rejected',
    ];

    public const ACTIVE_STATUSES = [
        'pending_review',
        'awaiting_dp',
        'on_progress',
        'review',
        'revision',
        'awaiting_final_payment',
    ];

    public const CANCELLABLE_STATUSES = self::ACTIVE_STATUSES;

    private const ALLOWED_PROOF_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    private const ORDER_STATUS_META = [
        'pending_review' => ['label' => 'Menunggu Review Artist', 'tone' => 'amber'],
        'rejected' => ['label' => 'Ditolak Artist', 'tone' => 'rose'],
        'awaiting_dp' => ['label' => 'Menunggu Pembayaran DP', 'tone' => 'amber'],
        'on_progress' => ['label' => 'Sedang Dikerjakan', 'tone' => 'sky'],
        'review' => ['label' => 'Menunggu Review Client', 'tone' => 'amber'],
        'revision' => ['label' => 'Dalam Revisi', 'tone' => 'sky'],
        'awaiting_final_payment' => ['label' => 'Menunggu Pelunasan', 'tone' => 'amber'],
        'completed' => ['label' => 'Selesai', 'tone' => 'emerald'],
        'cancelled' => ['label' => 'Dibatalkan', 'tone' => 'stone'],
        'refunded' => ['label' => 'Dana Dikembalikan (Refund)', 'tone' => 'sky'],
    ];

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly OrderTrackerService $orderTrackerService,
        private readonly PayoutService $payoutService
    ) {
    }

    public function getAdminOrdersData(array $rawFilters = []): array
    {
        $rawStatus = $this->scalarParam($rawFilters, 'status', 'all');
        $activeStatus = in_array($rawStatus, self::ALLOWED_STATUS_FILTERS, true) ? $rawStatus : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $needsRefundQuery = Order::query();
        $this->applyNeedsRefundScope($needsRefundQuery);

        $needsRefundOrders = (clone $needsRefundQuery)
            ->withSum(['invoices as paid_sum' => fn (Builder $q) => $q->where('status', 'paid')], 'amount')
            ->withSum(['payouts as processed_payout_sum' => fn (Builder $q) => $q->where('status', 'processed')], 'amount')
            ->get(['id']);

        $needsRefundAmount = $needsRefundOrders->sum(
            fn (Order $item): float => max(0.0, (float) ($item->paid_sum ?? 0) - (float) ($item->processed_payout_sum ?? 0))
        );

        $overdueQuery = Order::query();
        $this->applyOverdueScope($overdueQuery);

        $stats = [
            'total_orders' => Order::query()->count(),
            'active_orders' => Order::query()->whereIn('status', self::ACTIVE_STATUSES)->count(),
            'needs_refund_count' => $needsRefundOrders->count(),
            'needs_refund_amount' => (int) round($needsRefundAmount),
            'overdue_active_count' => $overdueQuery->count(),
            'completed_orders' => Order::query()->where('status', 'completed')->count(),
            'refunded_count' => Order::query()->where('status', 'refunded')->count(),
            'refunded_total' => (int) round((float) Order::query()->where('status', 'refunded')->sum('refund_amount')),
        ];

        $searchFiltered = Order::query();
        $this->applySearchFilter($searchFiltered, $search);

        $tabCounts = [
            'all' => (clone $searchFiltered)->count(),
            'active' => (clone $searchFiltered)->whereIn('status', self::ACTIVE_STATUSES)->count(),
            'needs_refund' => $this->countWithScope(clone $searchFiltered, fn (Builder $q) => $this->applyNeedsRefundScope($q)),
            'overdue' => $this->countWithScope(clone $searchFiltered, fn (Builder $q) => $this->applyOverdueScope($q)),
            'completed' => (clone $searchFiltered)->where('status', 'completed')->count(),
            'refunded' => (clone $searchFiltered)->where('status', 'refunded')->count(),
            'cancelled' => (clone $searchFiltered)->where('status', 'cancelled')->count(),
            'rejected' => (clone $searchFiltered)->where('status', 'rejected')->count(),
        ];

        $listQuery = (clone $searchFiltered);
        if ($activeStatus === 'active') {
            $listQuery->whereIn('status', self::ACTIVE_STATUSES);
        } elseif ($activeStatus === 'needs_refund') {
            $this->applyNeedsRefundScope($listQuery);
        } elseif ($activeStatus === 'overdue') {
            $this->applyOverdueScope($listQuery);
        } elseif (in_array($activeStatus, ['completed', 'refunded', 'cancelled', 'rejected'], true)) {
            $listQuery->where('status', $activeStatus);
        }

        $paginator = $listQuery
            ->with([
                'client:id,name,email,avatar_url',
                'artist:id,name,email,avatar_url',
                'commissionMenu:id,title,category_id',
                'commissionMenu.category:id,name',
                'invoices:id,order_id,invoice_type,amount,status',
                'payouts:id,order_id,amount,status',
            ])
            ->withCount('tracks')
            ->orderByRaw(
                "CASE WHEN status = 'cancelled' AND refunded_at IS NULL AND COALESCE((SELECT SUM(amount) FROM invoices WHERE invoices.order_id = orders.id AND invoices.status = 'paid'), 0) > COALESCE((SELECT SUM(amount) FROM payouts WHERE payouts.order_id = orders.id AND payouts.status = 'processed'), 0) + 0.009 THEN 0 ELSE 1 END ASC"
            )
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $orders = collect($paginator->items())
            ->map(fn (Order $order): array => $this->formatAdminOrderRow($order))
            ->values()
            ->all();

        $tabLabels = [
            'all' => 'Semua Pesanan',
            'active' => 'Aktif Berjalan',
            'needs_refund' => 'Perlu Refund',
            'overdue' => 'Lewat Deadline',
            'completed' => 'Selesai',
            'refunded' => 'Sudah Refund',
            'cancelled' => 'Dibatalkan',
            'rejected' => 'Ditolak Artist',
        ];

        $searchQuery = $search !== '' ? ['search' => $search] : [];
        $filterTabs = [];
        foreach (self::ALLOWED_STATUS_FILTERS as $key) {
            $params = $key !== 'all' ? array_merge($searchQuery, ['status' => $key]) : $searchQuery;
            $filterTabs[] = [
                'key' => $key,
                'label' => $tabLabels[$key],
                'count' => $tabCounts[$key],
                'active' => $activeStatus === $key,
                'url' => route('admin.orders.index', $params),
            ];
        }

        $filters = [
            'status' => $activeStatus,
            'search' => $search,
        ];
        $hasActiveFilters = $activeStatus !== 'all' || $search !== '';

        $pagination = [
            'showing_count' => $paginator->count(),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => max(1, $paginator->lastPage()),
            'has_pages' => $paginator->hasPages(),
            'prev_url' => $paginator->previousPageUrl(),
            'next_url' => $paginator->nextPageUrl(),
            'pages' => $this->buildPaginationItems($paginator),
        ];

        return compact('stats', 'filterTabs', 'filters', 'hasActiveFilters', 'orders', 'pagination');
    }

    public function getAdminOrderDetailData(User $admin, Order $order): array
    {
        if ($admin->role !== 'admin') {
            throw new AuthorizationException('Hanya Administrator yang dapat mengakses halaman pengawasan pesanan.');
        }

        $order->load([
            'client:id,name,email,avatar_url,is_blocked',
            'artist:id,name,email,avatar_url,is_blocked',
            'artist.artistProfile:id,user_id,bank_name,account_number,account_holder',
            'commissionMenu:id,title,category_id,estimated_days,max_revision,dp_percentage',
            'commissionMenu.category:id,name',
            'addons' => fn ($q) => $q->orderBy('id'),
            'references' => fn ($q) => $q->orderBy('id'),
            'tracks' => fn ($q) => $q->orderBy('step_order'),
            'tracks.revisions' => fn ($q) => $q->orderByDesc('id'),
            'revisions' => fn ($q) => $q->orderByDesc('id'),
            'invoices' => fn ($q) => $q->orderBy('id'),
            'invoices.items' => fn ($q) => $q->orderBy('id'),
            'invoices.payments' => fn ($q) => $q->orderByDesc('id'),
            'payouts' => fn ($q) => $q->orderBy('id'),
            'payouts.processedByAdmin:id,name',
            'chats' => fn ($q) => $q->orderBy('id'),
            'chats.sender:id,name,role,avatar_url',
            'review',
            'reports' => fn ($q) => $q->with('reporter:id,name')->orderByDesc('id'),
            'cancelledByAdmin:id,name',
            'refundedByAdmin:id,name',
        ]);

        $statusMeta = self::ORDER_STATUS_META[$order->status] ?? [
            'label' => ucfirst(str_replace('_', ' ', (string) $order->status)),
            'tone' => 'stone',
        ];

        $paidTotal = (float) $order->invoices->where('status', 'paid')->sum('amount');
        $processedPayoutTotal = (float) $order->payouts->where('status', 'processed')->sum('amount');
        $refundableAmount = max(0.0, round($paidTotal - $processedPayoutTotal, 2));
        $hasProcessedPayout = $order->payouts->where('status', 'processed')->isNotEmpty();

        $canCancel = in_array($order->status, self::CANCELLABLE_STATUSES, true) && ! $hasProcessedPayout;
        $cancelBlockedReason = null;
        if (! in_array($order->status, self::CANCELLABLE_STATUSES, true)) {
            $cancelBlockedReason = 'Pesanan tidak berada pada status aktif sehingga tidak dapat dibatalkan.';
        } elseif ($hasProcessedPayout) {
            $cancelBlockedReason = 'Dana payout untuk pesanan ini sudah dicairkan ke artist.';
        }

        $needsRefund = $order->status === 'cancelled'
            && $order->refunded_at === null
            && $refundableAmount > 0.009;
        $hasRefundAccount = $this->hasCompleteRefundAccount($order);
        $canRefund = $needsRefund && $hasRefundAccount;
        $refundBlockedReason = ($needsRefund && ! $hasRefundAccount)
            ? 'Menunggu Client mengisi rekening bank / e-wallet tujuan refund pada halaman detail pesanannya.'
            : null;

        $isOverdue = in_array($order->status, self::ACTIVE_STATUSES, true)
            && $order->deadline_at !== null
            && $order->deadline_at->isPast();

        $refundProofPath = (string) ($order->refund_proof_url ?? '');
        $hasRefundProof = $refundProofPath !== ''
            && $this->isValidRefundProofPath($refundProofPath, (int) $order->id)
            && Storage::disk('local')->exists($refundProofPath);

        $clientName = $order->client?->name ?? 'Client Artsy';
        $artistName = $order->artist?->name ?? 'Artist Artsy';
        $dpPercentage = $this->resolveOrderDpPercentage($order);
        $revisionSummary = $this->orderTrackerService->buildRevisionSummary($order);

        $orderDetail = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_id' => $order->commission_menu_id,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'category_name' => $order->commissionMenu?->category?->name ?? 'Umum',
            'menu_url' => $order->commission_menu_id ? route('katalog.detail', ['id' => $order->commission_menu_id]) : null,
            'request_type' => $order->request_type,
            'request_type_label' => $order->request_type === 'instant' ? 'Order Instant' : 'Custom Request',
            'status' => $order->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'is_overdue' => $isOverdue,
            'rejection_reason' => $order->rejection_reason,
            'admin_cancel_reason' => $order->admin_cancel_reason,
            'cancelled_by_name' => $order->cancelledByAdmin?->name,
            'cancelled_at_label' => $order->cancelled_at
                ? $order->cancelled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'refund_amount' => $order->refund_amount !== null ? (int) round((float) $order->refund_amount) : 0,
            'needs_refund' => $needsRefund,
            'has_refund_account' => $hasRefundAccount,
            'refund_blocked_reason' => $refundBlockedReason,
            'refund_bank_name' => trim((string) ($order->refund_bank_name ?? '')),
            'refund_account_number' => trim((string) ($order->refund_account_number ?? '')),
            'refund_account_holder' => trim((string) ($order->refund_account_holder ?? '')),
            'refund_account_submitted_at_label' => $order->refund_account_submitted_at
                ? $order->refund_account_submitted_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'refund_notes' => $order->refund_notes,
            'refunded_by_name' => $order->refundedByAdmin?->name,
            'refunded_at_label' => $order->refunded_at
                ? $order->refunded_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'has_refund_proof' => $hasRefundProof,
            'refund_proof_url' => $hasRefundProof ? route('orders.refundProof', ['order' => $order->id]) : null,
            'refund_proof_is_pdf' => $hasRefundProof && str_ends_with(strtolower($refundProofPath), '.pdf'),
            'concept_description' => $order->concept_description,
            'vibes' => $order->vibes,
            'background_type' => $order->background_type,
            'character_count' => (int) $order->character_count,
            'estimated_days' => (int) ($order->commissionMenu?->estimated_days ?? 0),
            'max_revision' => (int) ($order->commissionMenu?->max_revision ?? 0),
            'dp_percentage' => $dpPercentage,
            'base_amount' => (int) round((float) $order->base_amount),
            'addons_amount' => (int) round((float) $order->addons_amount),
            'total_amount' => (int) round((float) $order->total_amount),
            'total_potongan' => (int) round((float) $order->total_amount * 0.10),
            'dp_amount' => (int) round((float) $order->dp_amount),
            'final_amount' => (int) round((float) $order->final_amount),
            'paid_total' => (int) round($paidTotal),
            'processed_payout_total' => (int) round($processedPayoutTotal - ($order->total_amount * 0.10)),
            'refundable_amount' => (int) round($refundableAmount),
            'created_at_label' => $order->created_at
                ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'client_name' => $clientName,
            'client_email' => $order->client?->email ?? '-',
            'client_initial' => mb_strtoupper(mb_substr($clientName, 0, 1, 'UTF-8'), 'UTF-8'),
            'client_avatar_url' => self::resolveSafeImageUrl($order->client?->avatar_url),
            'client_is_blocked' => (bool) ($order->client?->is_blocked ?? false),
            'artist_name' => $artistName,
            'artist_email' => $order->artist?->email ?? '-',
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($order->artist?->avatar_url),
            'artist_is_blocked' => (bool) ($order->artist?->is_blocked ?? false),
            'can_cancel' => $canCancel,
            'cancel_blocked_reason' => $cancelBlockedReason,
            'can_refund' => $canRefund,
            'cancel_url' => route('admin.orders.cancel', ['order' => $order->id]),
            'refund_url' => route('admin.orders.refund', ['order' => $order->id]),
            'index_url' => route('admin.orders.index'),
            'review' => $this->formatOrderReview($order->review),
        ];

        $addons = $this->formatOrderAddons($order);
        $references = $this->formatOrderReferences($order);
        $tracks = $this->orderTrackerService->formatDetailedTracksForOrder($order, 'admin');
        $invoices = $this->formatOrderInvoices($order);
        $payouts = $this->formatOrderPayouts($order);
        $chats = $this->orderTrackerService->formatChatsForOrder($order, $admin);
        $reports = $order->reports->map(function ($report) use ($order): array {
            $meta = ArtistReportService::STATUS_META[$report->status] ?? [
                'label' => ucfirst((string) $report->status),
                'tone' => 'stone',
            ];

            return [
                'id' => $report->id,
                'report_code' => 'RPT-' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT),
                'status' => $report->status,
                'status_label' => $meta['label'],
                'status_tone' => $meta['tone'],
                'reason' => $report->reason,
                'reporter_name' => $report->reporter?->name ?? 'Client Artsy',
                'created_at_label' => $report->created_at
                    ? $report->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                    : '-',
                'admin_reports_url' => route('admin.reports.index', ['search' => $order->order_number]),
            ];
        })->values()->all();

        return compact('orderDetail', 'addons', 'references', 'tracks', 'revisionSummary', 'invoices', 'payouts', 'chats', 'reports');
    }

    public function cancelOrderByAdmin(User $admin, Order $order, string $reason): Order
    {
        if ($admin->role !== 'admin') {
            throw new AuthorizationException('Anda tidak berhak membatalkan pesanan sebagai administrator.');
        }

        return DB::transaction(function () use ($admin, $order, $reason): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedOrder->status, self::CANCELLABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Hanya pesanan yang masih aktif berjalan yang dapat dibatalkan oleh Administrator.',
                ]);
            }

            $hasProcessedPayout = Payout::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'processed')
                ->exists();

            if ($hasProcessedPayout) {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'Pesanan ini sudah memiliki pencairan dana (payout) ke artist sehingga tidak dapat dibatalkan.',
                ]);
            }

            Payout::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->delete();

            $paidTotal = (float) Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'paid')
                ->sum('amount');

            $lockedOrder->update([
                'status' => 'cancelled',
                'admin_cancel_reason' => trim($reason),
                'cancelled_by_admin_id' => $admin->id,
                'cancelled_at' => now(),
            ]);

            Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'unpaid')
                ->update(['status' => 'cancelled']);

            Payment::query()
                ->whereIn('invoice_id', $lockedOrder->invoices()->select('id'))
                ->where('payment_status', 'pending')
                ->update(['payment_status' => 'cancel']);

            $menu = CommissionMenu::query()
                ->whereKey($lockedOrder->commission_menu_id)
                ->lockForUpdate()
                ->first();

            if ($menu) {
                $menu->increment('available_slots');
            }

            $this->notificationService->notifyOrderCancelledByAdmin($lockedOrder, $paidTotal > 0.009);

            return $lockedOrder->fresh(['client', 'artist', 'commissionMenu', 'cancelledByAdmin']);
        });
    }

    public function processRefundByAdmin(User $admin, Order $order, UploadedFile $proofFile, string $refundNotes): Order
    {
        if ($admin->role !== 'admin') {
            throw new AuthorizationException('Anda tidak berhak memproses pengembalian dana (refund) pesanan.');
        }

        $rawExt = strtolower((string) ($proofFile->extension() ?: $proofFile->getClientOriginalExtension() ?: 'jpg'));
        $ext = in_array($rawExt, self::ALLOWED_PROOF_EXTENSIONS, true) ? $rawExt : 'jpg';
        $storedPath = $proofFile->storeAs(
            "order-refunds/{$order->id}",
            Str::uuid()->toString() . '.' . $ext,
            'local'
        );

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Gagal menyimpan berkas bukti transfer refund.');
        }

        try {
            return DB::transaction(function () use ($admin, $order, $storedPath, $refundNotes): Order {
                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedOrder->status === 'refunded' || $lockedOrder->refunded_at !== null) {
                    throw ValidationException::withMessages([
                        'refund' => 'Pengembalian dana (refund) untuk pesanan ini sudah diproses sebelumnya.',
                    ]);
                }

                if ($lockedOrder->status !== 'cancelled') {
                    throw ValidationException::withMessages([
                        'refund' => 'Refund manual hanya dapat diproses untuk pesanan yang sudah dibatalkan.',
                    ]);
                }

                $paidTotal = (float) Invoice::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', 'paid')
                    ->sum('amount');

                $processedPayouts = (float) Payout::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', 'processed')
                    ->sum('amount');

                $refundableAmount = round($paidTotal - $processedPayouts, 2);

                if ($refundableAmount <= 0.009) {
                    throw ValidationException::withMessages([
                        'refund' => 'Pesanan ini tidak memiliki dana Escrow lunas yang perlu dikembalikan kepada Client.',
                    ]);
                }

                if (! $this->hasCompleteRefundAccount($lockedOrder)) {
                    throw ValidationException::withMessages([
                        'refund' => 'Client belum melengkapi data rekening atau e-wallet tujuan refund. Minta Client mengisi rekening tujuan di halaman detail pesanannya terlebih dahulu.',
                    ]);
                }

                Payout::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', 'pending')
                    ->delete();

                Invoice::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', 'unpaid')
                    ->update(['status' => 'cancelled']);

                Payment::query()
                    ->whereIn('invoice_id', $lockedOrder->invoices()->select('id'))
                    ->where('payment_status', 'pending')
                    ->update(['payment_status' => 'cancel']);

                $lockedOrder->update([
                    'status' => 'refunded',
                    'refund_amount' => $refundableAmount,
                    'refund_proof_url' => $storedPath,
                    'refund_notes' => trim($refundNotes),
                    'refunded_by_admin_id' => $admin->id,
                    'refunded_at' => now(),
                ]);

                $this->notificationService->notifyOrderRefundedByAdmin($lockedOrder);

                return $lockedOrder->fresh(['client', 'artist', 'refundedByAdmin']);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);
            throw $e;
        }
    }

    public function serveRefundProof(User $viewer, Order $order): BinaryFileResponse
    {
        $isAllowed = $viewer->role === 'admin'
            || ($viewer->role === 'user' && (int) $viewer->id === (int) $order->client_id);

        if (! $isAllowed) {
            throw new AuthorizationException('Anda tidak berhak mengakses berkas bukti refund pesanan ini.');
        }

        $path = (string) ($order->refund_proof_url ?? '');
        if ($path === '' || ! $this->isValidRefundProofPath($path, (int) $order->id)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            abort(404);
        }

        return response()->file($disk->path($path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function isValidRefundProofPath(string $path, int $orderId): bool
    {
        return (bool) preg_match(
            '#^order-refunds/' . $orderId . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|pdf)$#i',
            $path
        );
    }

    private function hasCompleteRefundAccount(Order $order): bool
    {
        return trim((string) ($order->refund_bank_name ?? '')) !== ''
            && trim((string) ($order->refund_account_number ?? '')) !== ''
            && trim((string) ($order->refund_account_holder ?? '')) !== '';
    }

    private function applyNeedsRefundScope(Builder $query): void
    {
        $query->where('status', 'cancelled')
            ->whereNull('refunded_at')
            ->whereHas('invoices', fn (Builder $iq) => $iq->where('status', 'paid'))
            ->whereRaw(
                "COALESCE((SELECT SUM(amount) FROM invoices WHERE invoices.order_id = orders.id AND invoices.status = 'paid'), 0) > COALESCE((SELECT SUM(amount) FROM payouts WHERE payouts.order_id = orders.id AND payouts.status = 'processed'), 0) + 0.009"
            );
    }

    private function applyOverdueScope(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES)
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<', now());
    }

    private function countWithScope(Builder $base, callable $scope): int
    {
        $scope($base);

        return $base->count();
    }

    private function applySearchFilter(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';

        $query->where(function (Builder $sub) use ($pattern): void {
            $sub->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('client', function (Builder $cq) use ($pattern): void {
                    $cq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orWhereHas('artist', function (Builder $aq) use ($pattern): void {
                    $aq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orWhereHas('commissionMenu', fn (Builder $mq) => $mq->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]));
        });
    }

    private function formatAdminOrderRow(Order $order): array
    {
        $statusMeta = self::ORDER_STATUS_META[$order->status] ?? [
            'label' => ucfirst(str_replace('_', ' ', (string) $order->status)),
            'tone' => 'stone',
        ];

        $paidTotal = (float) $order->invoices->where('status', 'paid')->sum('amount');
        $processedPayoutTotal = (float) $order->payouts->where('status', 'processed')->sum('amount');
        $refundableAmount = max(0.0, round($paidTotal - $processedPayoutTotal, 2));

        $needsRefund = $order->status === 'cancelled'
            && $order->refunded_at === null
            && $refundableAmount > 0.009;

        $isOverdue = in_array($order->status, self::ACTIVE_STATUSES, true)
            && $order->deadline_at !== null
            && $order->deadline_at->isPast();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'category_name' => $order->commissionMenu?->category?->name ?? 'Umum',
            'request_type_label' => $order->request_type === 'instant' ? 'Instant' : 'Custom',
            'client_name' => $order->client?->name ?? 'Client Artsy',
            'client_email' => $order->client?->email ?? '-',
            'artist_name' => $order->artist?->name ?? 'Artist Artsy',
            'artist_email' => $order->artist?->email ?? '-',
            'status' => $order->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'total_amount' => (int) round((float) $order->total_amount),
            'paid_total' => (int) round($paidTotal),
            'refundable_amount' => (int) round($refundableAmount),
            'refund_amount' => $order->refund_amount !== null ? (int) round((float) $order->refund_amount) : 0,
            'needs_refund' => $needsRefund,
            'has_refund_account' => $this->hasCompleteRefundAccount($order),
            'is_overdue' => $isOverdue,
            'created_at_label' => $order->created_at
                ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'detail_url' => route('admin.orders.show', ['order' => $order->id]),
        ];
    }

    private function formatOrderAddons(Order $order): array
    {
        return $order->addons
            ->map(function (OrderAddon $addon): array {
                $qty = max(1, (int) $addon->qty);
                $price = (int) round((float) $addon->price);

                return [
                    'id' => $addon->id,
                    'title' => $addon->title,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $qty * $price,
                    'is_dynamic' => $addon->addon_id === null,
                ];
            })
            ->values()
            ->all();
    }

    private function formatOrderReferences(Order $order): array
    {
        return $order->references
            ->map(function (OrderReference $ref) use ($order): ?array {
                $path = (string) $ref->file_url;
                $isPrivate = (bool) preg_match('#^order-references/' . (int) $order->id . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i', $path);
                $url = $isPrivate
                    ? route('orders.references.show', ['order' => $order->id, 'reference' => $ref->id])
                    : self::resolveSafeImageUrl($path);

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
    }

    private function formatOrderInvoices(Order $order): array
    {
        return $order->invoices
            ->map(function (Invoice $invoice): array {
                $typeLabel = match ($invoice->invoice_type) {
                    'dp' => 'Uang Muka (DP)',
                    'final' => 'Pelunasan Akhir',
                    'dynamic' => 'Add-on Dinamis',
                    default => 'Tagihan',
                };

                if ($invoice->invoice_type === 'dynamic') {
                    if ($invoice->approved_at !== null) {
                        $statusMap = ['label' => 'Digabung ke Pelunasan', 'tone' => 'sky'];
                    } elseif ($invoice->status === 'unpaid') {
                        $statusMap = ['label' => 'Menunggu Persetujuan', 'tone' => 'amber'];
                    } elseif ($invoice->status === 'expired') {
                        $statusMap = ['label' => 'Kedaluwarsa', 'tone' => 'rose'];
                    } else {
                        $statusMap = ['label' => 'Ditolak / Dibatalkan', 'tone' => 'stone'];
                    }
                } else {
                    $statusMap = match ($invoice->status) {
                        'paid' => ['label' => 'Lunas', 'tone' => 'emerald'],
                        'expired' => ['label' => 'Kedaluwarsa', 'tone' => 'rose'],
                        'cancelled' => ['label' => 'Dibatalkan', 'tone' => 'stone'],
                        default => ['label' => 'Belum Dibayar', 'tone' => 'amber'],
                    };
                }

                $settledPayment = $invoice->payments
                    ->first(fn (Payment $p) => in_array($p->payment_status, AdminPaymentService::SUCCESS_STATUSES, true));

                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'type_label' => $typeLabel,
                    'amount' => (int) round((float) $invoice->amount),
                    'status' => $invoice->status,
                    'status_label' => $statusMap['label'],
                    'status_tone' => $statusMap['tone'],
                    'due_date_label' => $invoice->due_date
                        ? $invoice->due_date->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',
                    'paid_at_label' => $invoice->paid_at
                        ? $invoice->paid_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : null,
                    'payment_ref' => $settledPayment?->transaction_id,
                    'items' => $invoice->items->map(fn (InvoiceItem $item): array => [
                        'name' => $item->item_name,
                        'qty' => (int) $item->qty,
                        'subtotal' => (int) round((float) $item->subtotal),
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function formatOrderPayouts(Order $order): array
    {
        return $order->payouts
            ->map(function (Payout $payout): array {
                $isPending = $payout->status === 'pending';
                $proofPath = (string) ($payout->proof_of_transfer ?? '');
                $hasProof = $proofPath !== ''
                    && $this->payoutService->isValidProofPath($proofPath, (int) $payout->id)
                    && Storage::disk('local')->exists($proofPath);

                return [
                    'id' => $payout->id,
                    'status' => $payout->status,
                    'stage_label' => $payout->payout_stage === 'dp' ? 'Pencairan DP (Legacy)' : 'Pencairan Penuh (Final)',
                    'amount' => (int) round((float) $payout->amount),
                    'potongan' => (int) round((float) $payout->amount * 0.10),
                    'status_label' => $isPending ? 'Menunggu Transfer' : 'Sudah Ditransfer',
                    'status_tone' => $isPending ? 'amber' : 'emerald',
                    'processed_at_label' => $payout->processed_at
                        ? $payout->processed_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : null,
                    'processed_by_name' => $payout->processedByAdmin?->name,
                    'has_proof' => $hasProof,
                    'proof_url' => $hasProof ? route('payouts.proof', ['payout' => $payout->id]) : null,
                    'proof_is_pdf' => $hasProof && str_ends_with(strtolower($proofPath), '.pdf'),
                ];
            })
            ->values()
            ->all();
    }

    private function formatOrderReview(?Review $review): ?array
    {
        if (! $review) {
            return null;
        }

        return [
            'id' => $review->id,
            'rating' => max(1, min(5, (int) $review->rating)),
            'comment' => $review->comment ?? '',
            'tip_amount' => (int) round((float) ($review->tip_amount ?? 0)),
            'created_at_label' => $review->created_at
                ? $review->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
        ];
    }

    private function resolveOrderDpPercentage(Order $order): int
    {
        $dynamicAddonsSum = (float) $order->addons
            ->whereNull('addon_id')
            ->sum(fn (OrderAddon $a) => max(1, (int) $a->qty) * (float) $a->price);

        $originalTotal = (float) $order->total_amount - $dynamicAddonsSum;

        if ($originalTotal > 0) {
            return (int) round(((float) $order->dp_amount / $originalTotal) * 100);
        }

        return (int) round((float) ($order->commissionMenu?->dp_percentage ?? 50));
    }
}
