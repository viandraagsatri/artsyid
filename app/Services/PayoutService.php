<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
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
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PayoutService
{
    use InteractsWithCatalogData;

    public const ALLOWED_STATUS_FILTERS = ['all', 'pending', 'processed'];

    private const ALLOWED_PROOF_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    public function __construct(
        private readonly NotificationService $notificationService
    ) {
    }

    public function potonganAdmin(array $arrayAmount): float
    {
        $potonganadmin = (float) array_sum(array_map(function ($amount) {
            $potongan = $amount * 0.10;
            return $amount - $potongan;
        }, $arrayAmount));

        return $potonganadmin;
    }

    public function getAdminPayoutsData(array $rawFilters = []): array
    {
        $rawStatus = $this->scalarParam($rawFilters, 'status', 'all');
        $activeStatus = in_array($rawStatus, self::ALLOWED_STATUS_FILTERS, true) ? $rawStatus : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $pendingBase = Payout::query()->where('status', 'pending');
        $processedBase = Payout::query()->where('status', 'processed');
        $pendingCount = (clone $pendingBase)->count();
        $processedCount = (clone $processedBase)->count();

        $missingBankPendingCount = (clone $pendingBase)
            ->where(function (Builder $q): void {
                $q->whereDoesntHave('artist.artistProfile')
                    ->orWhereHas('artist.artistProfile', function (Builder $pq): void {
                        $pq->whereRaw("TRIM(COALESCE(bank_name, '')) = ''")
                            ->orWhereRaw("TRIM(COALESCE(account_number, '')) = ''")
                            ->orWhereRaw("TRIM(COALESCE(account_holder, '')) = ''");
                    });
            })
            ->count();
        
        $stats = [
            'pending_count' => $pendingCount,
            'pending_amount' => (int) round($this->potonganAdmin((clone $pendingBase)->pluck('amount')->toArray())),
            'processed_count' => $processedCount,
            'processed_amount' => (int) round($this->potonganAdmin((clone $processedBase)->pluck('amount')->toArray())),
            'total_count' => ($pendingCount + $processedCount),
            'missing_bank_pending_count' => $missingBankPendingCount,
        ];

        $searchFilteredQuery = Payout::query();
        $this->applySearchFilter($searchFilteredQuery, $search);

        $allCount = (clone $searchFilteredQuery)->count();
        $pendingCount = (clone $searchFilteredQuery)->where('status', 'pending')->count();
        $processedCount = (clone $searchFilteredQuery)->where('status', 'processed')->count();

        $listQuery = (clone $searchFilteredQuery);
        if ($activeStatus === 'pending') {
            $listQuery->where('status', 'pending');
        } elseif ($activeStatus === 'processed') {
            $listQuery->where('status', 'processed');
        }

        $paginator = $listQuery
            ->with([
                'artist:id,name,email,avatar_url,is_blocked',
                'artist.artistProfile:id,user_id,bank_name,account_number,account_holder',
                'order:id,order_number,client_id,commission_menu_id,status,total_amount,dp_amount,final_amount',
                'order.client:id,name',
                'order.commissionMenu:id,title',
                'order.invoices:id,order_id,invoice_type,amount,status',
                'processedByAdmin:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $items = collect($paginator->items());
        $orderIds = $items->pluck('order_id')->filter()->unique()->values()->all();
        $processedSumByOrder = $orderIds !== []
            ? Payout::query()
                ->whereIn('order_id', $orderIds)
                ->where('status', 'processed')
                ->selectRaw('order_id, COALESCE(SUM(amount), 0) as agg')
                ->groupBy('order_id')
                ->pluck('agg', 'order_id')
            : collect();

        $payouts = $items
            ->map(function (Payout $payout) use ($processedSumByOrder): array {
                $totalProcessedOnOrder = (float) ($processedSumByOrder->get($payout->order_id) ?? 0);
                $otherProcessed = $payout->status === 'processed'
                    ? max(0.0, $totalProcessedOnOrder - (float) $payout->amount)
                    : $totalProcessedOnOrder;

                return $this->formatAdminPayoutRow($payout, $otherProcessed);
            })
            ->values()
            ->all();

        $searchQuery = $search !== '' ? ['search' => $search] : [];
        $filterTabs = [
            [
                'key' => 'all',
                'label' => 'Semua Payout',
                'count' => $allCount,
                'active' => $activeStatus === 'all',
                'url' => route('admin.payouts.index', $searchQuery),
            ],
            [
                'key' => 'pending',
                'label' => 'Menunggu Transfer',
                'count' => $pendingCount,
                'active' => $activeStatus === 'pending',
                'url' => route('admin.payouts.index', array_merge($searchQuery, ['status' => 'pending'])),
            ],
            [
                'key' => 'processed',
                'label' => 'Sudah Ditransfer',
                'count' => $processedCount,
                'active' => $activeStatus === 'processed',
                'url' => route('admin.payouts.index', array_merge($searchQuery, ['status' => 'processed'])),
            ],
        ];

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

        return compact('stats', 'filterTabs', 'filters', 'hasActiveFilters', 'payouts', 'pagination');
    }

    public function getArtistPayoutsData(User $artist, array $rawFilters = []): array
    {
        $rawStatus = $this->scalarParam($rawFilters, 'status', 'all');
        $activeStatus = in_array($rawStatus, self::ALLOWED_STATUS_FILTERS, true) ? $rawStatus : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $artistBase = Payout::query()->where('artist_id', $artist->id);
        $pendingBase = (clone $artistBase)->where('status', 'pending');
        $processedBase = (clone $artistBase)->where('status', 'processed');
        $totalAmountPending = (clone $pendingBase)->sum('amount');
        $totalAmountProcessed = (clone $processedBase)->sum('amount');

        $stats = [
            'pending_count' => (clone $pendingBase)->count(),
            'pending_total' => (int) round((float) $totalAmountPending - ($totalAmountPending * 0.10)),
            'processed_count' => (clone $processedBase)->count(),
            'processed_total' => (int) round((float) $totalAmountProcessed - ($totalAmountProcessed * 0.10)),
            'total_count' => (clone $artistBase)->count(),
        ];

        $artist->loadMissing('artistProfile:id,user_id,bank_name,account_number,account_holder');
        $profile = $artist->artistProfile;
        $bankName = trim((string) ($profile?->bank_name ?? ''));
        $accountNumber = trim((string) ($profile?->account_number ?? ''));
        $accountHolder = trim((string) ($profile?->account_holder ?? ''));
        $hasCompleteBank = $bankName !== '' && $accountNumber !== '' && $accountHolder !== '';

        $bank = [
            'bank_name' => $bankName !== '' ? $bankName : 'Belum diatur',
            'account_number' => $accountNumber !== '' ? $accountNumber : '-',
            'account_holder' => $accountHolder !== '' ? $accountHolder : '-',
            'has_complete_bank' => $hasCompleteBank,
            'profile_setting_url' => route('profile.setting'),
        ];

        $searchFilteredQuery = (clone $artistBase);
        $this->applyArtistSearchFilter($searchFilteredQuery, $search);

        $allCount = (clone $searchFilteredQuery)->count();
        $pendingCount = (clone $searchFilteredQuery)->where('status', 'pending')->count();
        $processedCount = (clone $searchFilteredQuery)->where('status', 'processed')->count();

        $listQuery = (clone $searchFilteredQuery);
        if ($activeStatus === 'pending') {
            $listQuery->where('status', 'pending');
        } elseif ($activeStatus === 'processed') {
            $listQuery->where('status', 'processed');
        }

        $paginator = $listQuery
            ->with([
                'order:id,order_number,client_id,commission_menu_id,status',
                'order.client:id,name',
                'order.commissionMenu:id,title',
                'processedByAdmin:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $payouts = collect($paginator->items())
            ->map(fn (Payout $payout): array => $this->formatArtistPayoutRow($payout))
            ->values()
            ->all();

        $searchQuery = $search !== '' ? ['search' => $search] : [];
        $filterTabs = [
            [
                'key' => 'all',
                'label' => 'Semua Payout',
                'count' => $allCount,
                'active' => $activeStatus === 'all',
                'url' => route('artist.payouts.index', $searchQuery),
            ],
            [
                'key' => 'pending',
                'label' => 'Menunggu Transfer',
                'count' => $pendingCount,
                'active' => $activeStatus === 'pending',
                'url' => route('artist.payouts.index', array_merge($searchQuery, ['status' => 'pending'])),
            ],
            [
                'key' => 'processed',
                'label' => 'Selesai Ditransfer',
                'count' => $processedCount,
                'active' => $activeStatus === 'processed',
                'url' => route('artist.payouts.index', array_merge($searchQuery, ['status' => 'processed'])),
            ],
        ];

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

        return compact('stats', 'bank', 'filterTabs', 'filters', 'hasActiveFilters', 'payouts', 'pagination');
    }

    public function processPayoutByAdmin(User $admin, Payout $payout, UploadedFile $proofFile): Payout
    {
        if ($admin->role !== 'admin') {
            throw new AuthorizationException('Anda tidak berhak memproses pencairan dana artist.');
        }

        $rawExt = strtolower((string) ($proofFile->extension() ?: $proofFile->getClientOriginalExtension() ?: 'jpg'));
        $ext = in_array($rawExt, self::ALLOWED_PROOF_EXTENSIONS, true) ? $rawExt : 'jpg';
        $storedPath = $proofFile->storeAs(
            "payout-proofs/{$payout->id}",
            Str::uuid()->toString() . '.' . $ext,
            'local'
        );

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Gagal menyimpan berkas bukti transfer.');
        }

        try {
            return DB::transaction(function () use ($admin, $payout, $storedPath): Payout {
                $lockedPayout = Payout::query()
                    ->whereKey($payout->id)
                    ->with('artist.artistProfile')
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPayout->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'payout' => 'Payout ini sudah diproses sebelumnya dan tidak dapat diproses ulang.',
                    ]);
                }

                $lockedOrder = Order::query()
                    ->whereKey($lockedPayout->order_id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedOrder) {
                    throw ValidationException::withMessages([
                        'payout' => 'Pesanan terkait pencairan dana ini tidak ditemukan.',
                    ]);
                }

                if ($lockedPayout->payout_stage === 'final' && $lockedOrder->status !== 'completed') {
                    throw ValidationException::withMessages([
                        'payout' => 'Payout pelunasan penuh hanya dapat diproses untuk pesanan yang sudah berstatus selesai.',
                    ]);
                }

                if (
                    $lockedPayout->payout_stage === 'dp'
                    && in_array($lockedOrder->status, ['pending_review', 'rejected', 'awaiting_dp', 'cancelled', 'refunded'], true)
                ) {
                    throw ValidationException::withMessages([
                        'payout' => 'Payout DP tidak dapat diproses karena status pesanan belum aktif atau sudah ditutup.',
                    ]);
                }

                $paidTotal = (float) Invoice::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', 'paid')
                    ->sum('amount');

                $otherProcessed = (float) Payout::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('id', '!=', $lockedPayout->id)
                    ->where('status', 'processed')
                    ->sum('amount');

                if (($paidTotal - $otherProcessed + 0.01) < (float) $lockedPayout->amount) {
                    throw ValidationException::withMessages([
                        'payout' => 'Nominal pencairan melebihi saldo dana escrow yang telah lunas pada pesanan ini.',
                    ]);
                }

                $profile = $lockedPayout->artist?->artistProfile;
                $bankName = trim((string) ($profile?->bank_name ?? ''));
                $accountNumber = trim((string) ($profile?->account_number ?? ''));
                $accountHolder = trim((string) ($profile?->account_holder ?? ''));

                if ($bankName === '' || $accountNumber === '' || $accountHolder === '') {
                    throw ValidationException::withMessages([
                        'payout' => 'Data rekening bank artist belum lengkap. Minta artist melengkapi rekening di halaman profil terlebih dahulu.',
                    ]);
                }

                $lockedPayout->update([
                    'status' => 'processed',
                    'proof_of_transfer' => $storedPath,
                    'processed_by_admin_id' => $admin->id,
                    'processed_at' => now(),
                ]);

                $this->notificationService->notifyPayoutProcessed($lockedPayout, $lockedOrder);

                return $lockedPayout->fresh(['order', 'artist', 'processedByAdmin']);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);
            throw $e;
        }
    }

    public function servePayoutProof(User $viewer, Payout $payout): BinaryFileResponse
    {
        $isAllowed = $viewer->role === 'admin'
            || ($viewer->role === 'artist' && (int) $viewer->id === (int) $payout->artist_id);

        if (! $isAllowed) {
            throw new AuthorizationException('Anda tidak berhak mengakses bukti transfer payout ini.');
        }

        $path = (string) ($payout->proof_of_transfer ?? '');
        if ($path === '' || ! $this->isValidProofPath($path, (int) $payout->id)) {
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

    public function isValidProofPath(string $path, int $payoutId): bool
    {
        return (bool) preg_match(
            '#^payout-proofs/' . $payoutId . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|pdf)$#i',
            $path
        );
    }

    private function applySearchFilter(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';

        $query->where(function (Builder $sub) use ($pattern): void {
            $sub->whereHas('order', function (Builder $oq) use ($pattern): void {
                $oq->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('client', fn (Builder $cq) => $cq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
            })->orWhereHas('artist', function (Builder $aq) use ($pattern): void {
                $aq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('artistProfile', function (Builder $pq) use ($pattern): void {
                        $pq->whereRaw("LOWER(COALESCE(bank_name, '')) LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereRaw("LOWER(COALESCE(account_number, '')) LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereRaw("LOWER(COALESCE(account_holder, '')) LIKE ? ESCAPE '!'", [$pattern]);
                    });
            });
        });
    }

    private function formatAdminPayoutRow(Payout $payout, float $otherProcessedOnOrder): array
    {
        $artist = $payout->artist;
        $profile = $artist?->artistProfile;
        $order = $payout->order;

        $artistName = $artist?->name ?? 'Artist Artsy';
        $bankName = trim((string) ($profile?->bank_name ?? ''));
        $accountNumber = trim((string) ($profile?->account_number ?? ''));
        $accountHolder = trim((string) ($profile?->account_holder ?? ''));
        $hasCompleteBank = $bankName !== '' && $accountNumber !== '' && $accountHolder !== '';

        $paidInvoicesTotal = $order
            ? (float) $order->invoices->where('status', 'paid')->sum('amount')
            : 0.0;

        $isPending = $payout->status === 'pending';
        $blockedReason = null;

        if ($isPending) {
            if (! $order) {
                $blockedReason = 'Data pesanan terkait tidak ditemukan.';
            } elseif ($payout->payout_stage === 'final' && $order->status !== 'completed') {
                $blockedReason = 'Pesanan belum berstatus selesai.';
            } elseif (
                $payout->payout_stage === 'dp'
                && in_array($order->status, ['pending_review', 'rejected', 'awaiting_dp', 'cancelled', 'refunded'], true)
            ) {
                $blockedReason = 'Status pesanan tidak aktif untuk pencairan DP.';
            } elseif (($paidInvoicesTotal - $otherProcessedOnOrder + 0.01) < (float) $payout->amount) {
                $blockedReason = 'Saldo escrow lunas pada pesanan ini tidak mencukupi nominal payout.';
            } elseif (! $hasCompleteBank) {
                $blockedReason = 'Rekening bank artist belum lengkap.';
            }
        }

        $proofPath = (string) ($payout->proof_of_transfer ?? '');
        $hasProof = $proofPath !== ''
            && $this->isValidProofPath($proofPath, (int) $payout->id)
            && Storage::disk('local')->exists($proofPath);

        $year = $payout->created_at
            ? $payout->created_at->timezone('Asia/Jakarta')->format('Y')
            : now('Asia/Jakarta')->format('Y');
        $stageShort = $payout->payout_stage === 'dp' ? 'DP' : 'FN';
        $payoutCode = 'PO-' . $year . '-' . $stageShort . '-' . str_pad((string) $payout->id, 4, '0', STR_PAD_LEFT);

        $orderStatus = $order?->status ?? '-';
        $orderStatusLabel = AdminPaymentService::ORDER_STATUS_LABELS[$orderStatus] ?? ucfirst(str_replace('_', ' ', $orderStatus));

        $potonganadmin = $payout->amount - ($payout->amount * 0.10);

        return [
            'id' => $payout->id,
            'payout_code' => $payoutCode,
            'payout_stage' => $payout->payout_stage,
            'stage_label' => $payout->payout_stage === 'dp' ? 'Pencairan DP (Legacy)' : 'Pencairan Penuh (Final)',
            'amount' => (int) round((float) $potonganadmin),
            'status' => $payout->status,
            'status_label' => $isPending ? 'Menunggu Transfer' : 'Sudah Ditransfer',
            'status_tone' => $isPending ? 'amber' : 'emerald',
            'order_number' => $order?->order_number ?? '-',
            'order_status' => $orderStatus,
            'order_status_label' => $orderStatusLabel,
            'menu_title' => $order?->commissionMenu?->title ?? 'Paket Komisi',
            'client_name' => $order?->client?->name ?? 'Client Artsy',
            'paid_invoices_total' => (int) round($paidInvoicesTotal),
            'artist_name' => $artistName,
            'artist_email' => $artist?->email ?? '-',
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($artist?->avatar_url),
            'artist_is_blocked' => (bool) ($artist?->is_blocked ?? false),
            'bank_name' => $bankName !== '' ? $bankName : 'Belum diatur',
            'account_number' => $accountNumber !== '' ? $accountNumber : '-',
            'account_holder' => $accountHolder !== '' ? $accountHolder : '-',
            'has_complete_bank' => $hasCompleteBank,
            'created_at_label' => $payout->created_at
                ? $payout->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'processed_at_label' => $payout->processed_at
                ? $payout->processed_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'processed_by_name' => $payout->processedByAdmin?->name,
            'has_proof' => $hasProof,
            'proof_url' => $hasProof ? route('payouts.proof', ['payout' => $payout->id]) : null,
            'proof_is_pdf' => $hasProof && str_ends_with(strtolower($proofPath), '.pdf'),
            'can_process' => $isPending && $blockedReason === null,
            'blocked_process_reason' => $blockedReason,
            'process_url' => route('admin.payouts.process', ['payout' => $payout->id]),
        ];
    }

    private function applyArtistSearchFilter(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
        $matchedPayoutId = null;

        if (preg_match('/^po-\d{4}-(?:dp|fn)-0*(\d+)$/i', $search, $matches) === 1) {
            $candidate = (int) $matches[1];
            if ($candidate > 0 && $candidate <= 2147483647) {
                $matchedPayoutId = $candidate;
            }
        } elseif (ctype_digit($search) && strlen($search) <= 10) {
            $candidate = (int) $search;
            if ($candidate > 0 && $candidate <= 2147483647) {
                $matchedPayoutId = $candidate;
            }
        }

        $query->where(function (Builder $sub) use ($pattern, $matchedPayoutId): void {
            $sub->whereHas('order', function (Builder $oq) use ($pattern): void {
                $oq->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('client', fn (Builder $cq) => $cq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('commissionMenu', fn (Builder $mq) => $mq->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]));
            });

            if ($matchedPayoutId !== null) {
                $sub->orWhere('id', $matchedPayoutId);
            }
        });
    }

    private function formatArtistPayoutRow(Payout $payout): array
    {
        $order = $payout->order;
        $isPending = $payout->status === 'pending';

        $year = $payout->created_at
            ? $payout->created_at->timezone('Asia/Jakarta')->format('Y')
            : now('Asia/Jakarta')->format('Y');
        $stageShort = $payout->payout_stage === 'dp' ? 'DP' : 'FN';
        $payoutCode = 'PO-' . $year . '-' . $stageShort . '-' . str_pad((string) $payout->id, 4, '0', STR_PAD_LEFT);

        $proofPath = (string) ($payout->proof_of_transfer ?? '');
        $hasProof = $proofPath !== ''
            && $this->isValidProofPath($proofPath, (int) $payout->id)
            && Storage::disk('local')->exists($proofPath);

        return [
            'id' => $payout->id,
            'payout_code' => $payoutCode,
            'payout_stage' => $payout->payout_stage,
            'stage_label' => $payout->payout_stage === 'dp' ? 'Pencairan DP (Legacy)' : 'Pencairan Penuh (Final)',
            'is_pending' => $isPending,
            'status' => $payout->status,
            'status_label' => $isPending ? 'MENUNGGU TRANSFER ADMIN' : 'BERHASIL DITRANSFER',
            'amount' => (int) round((float) $payout->amount),
            'order_number' => $order?->order_number ?? '-',
            'order_url' => $order ? route('artist.orders.show', ['order' => $order->id]) : route('artist.orders.index'),
            'menu_title' => $order?->commissionMenu?->title ?? 'Paket Komisi',
            'client_name' => $order?->client?->name ?? 'Client',
            'created_at_label' => $payout->created_at
                ? $payout->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'processed_at_label' => $payout->processed_at
                ? $payout->processed_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'processed_by_name' => $payout->processedByAdmin?->name,
            'has_proof' => $hasProof,
            'proof_url' => $hasProof ? route('payouts.proof', ['payout' => $payout->id]) : null,
            'proof_is_pdf' => $hasProof && str_ends_with(strtolower($proofPath), '.pdf'),
        ];
    }
}
