<?php

namespace App\Services;

use App\Models\ArtistReport;
use App\Models\Order;
use App\Models\User;
use App\Services\Concerns\InteractsWithCatalogData;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArtistReportService
{
    use InteractsWithCatalogData;

    public const HIGH_RISK_UNIQUE_REPORTERS_THRESHOLD = 3;

    public const ALLOWED_ADMIN_STATUS_FILTERS = [
        'all',
        'open',
        'pending',
        'investigating',
        'resolved',
        'dismissed',
        'high_risk',
    ];

    public const ALLOWED_CLIENT_STATUS_FILTERS = [
        'all',
        'open',
        'resolved',
        'dismissed',
    ];

    public const ALLOWED_EVIDENCE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    public const STATUS_META = [
        'pending' => ['label' => 'Menunggu Tinjauan', 'tone' => 'amber'],
        'investigating' => ['label' => 'Sedang Diinvestigasi', 'tone' => 'sky'],
        'resolved' => ['label' => 'Selesai Ditindaklanjuti', 'tone' => 'emerald'],
        'dismissed' => ['label' => 'Ditolak / Tidak Terbukti', 'tone' => 'stone'],
    ];

    public const REASON_OPTIONS = [
        'Artist tidak merespons / mangkir setelah DP',
        'Melewati batas deadline tanpa kabar jelas',
        'Indikasi plagiarisme / tracing / bukan karya asli',
        'Pelanggaran aturan ToS atau komunikasi tidak pantas',
        'Permintaan transaksi di luar sistem Escrow Artsy ID',
        'Kualitas karya tidak sesuai sampel / penipuan',
        'Pelanggaran lainnya',
    ];

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly AdminUserService $adminUserService
    ) {
    }

    public function getClientReportsData(User $client, array $rawFilters = []): array
    {
        $rawStatus = $this->scalarParam($rawFilters, 'status', 'all');
        $activeStatus = in_array($rawStatus, self::ALLOWED_CLIENT_STATUS_FILTERS, true) ? $rawStatus : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $baseClientReports = ArtistReport::query()->where('reporter_id', $client->id);

        $stats = [
            'total_reports' => (clone $baseClientReports)->count(),
            'open_reports' => (clone $baseClientReports)->whereIn('status', ['pending', 'investigating'])->count(),
            'resolved_reports' => (clone $baseClientReports)->where('status', 'resolved')->count(),
            'dismissed_reports' => (clone $baseClientReports)->where('status', 'dismissed')->count(),
        ];

        $searchFiltered = ArtistReport::query()->where('reporter_id', $client->id);
        if ($search !== '') {
            $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
            $searchFiltered->where(function (Builder $sub) use ($pattern): void {
                $sub->whereRaw("LOWER(reason) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('artist', fn (Builder $aq) => $aq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('order', fn (Builder $oq) => $oq->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $filterTabs = [
            [
                'key' => 'all',
                'label' => 'Semua Laporan',
                'count' => (clone $searchFiltered)->count(),
                'active' => $activeStatus === 'all',
                'url' => route('user.reports.index', array_filter(['search' => $search !== '' ? $search : null])),
            ],
            [
                'key' => 'open',
                'label' => 'Diproses Admin',
                'count' => (clone $searchFiltered)->whereIn('status', ['pending', 'investigating'])->count(),
                'active' => $activeStatus === 'open',
                'url' => route('user.reports.index', array_filter(['status' => 'open', 'search' => $search !== '' ? $search : null])),
            ],
            [
                'key' => 'resolved',
                'label' => 'Selesai',
                'count' => (clone $searchFiltered)->where('status', 'resolved')->count(),
                'active' => $activeStatus === 'resolved',
                'url' => route('user.reports.index', array_filter(['status' => 'resolved', 'search' => $search !== '' ? $search : null])),
            ],
            [
                'key' => 'dismissed',
                'label' => 'Ditutup',
                'count' => (clone $searchFiltered)->where('status', 'dismissed')->count(),
                'active' => $activeStatus === 'dismissed',
                'url' => route('user.reports.index', array_filter(['status' => 'dismissed', 'search' => $search !== '' ? $search : null])),
            ],
        ];

        $listQuery = (clone $searchFiltered);
        if ($activeStatus === 'open') {
            $listQuery->whereIn('status', ['pending', 'investigating']);
        } elseif (in_array($activeStatus, ['resolved', 'dismissed'], true)) {
            $listQuery->where('status', $activeStatus);
        }

        $paginator = $listQuery
            ->with([
                'artist:id,name,avatar_url,is_blocked',
                'order:id,order_number,status,commission_menu_id',
                'order.commissionMenu:id,title',
                'handledByAdmin:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $reports = collect($paginator->items())
            ->map(fn (ArtistReport $report): array => $this->formatClientReportCard($report))
            ->values()
            ->all();

        $openOrderIds = ArtistReport::query()
            ->where('reporter_id', $client->id)
            ->whereIn('status', ['pending', 'investigating'])
            ->whereNotNull('order_id')
            ->pluck('order_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $reportableOrders = Order::query()
            ->where('client_id', $client->id)
            ->whereHas('artist', fn (Builder $aq) => $aq->where('role', 'artist'))
            ->with([
                'artist:id,name,role,is_blocked',
                'commissionMenu:id,title',
            ])
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (Order $order) use ($openOrderIds): array {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
                    'artist_id' => $order->artist_id,
                    'artist_name' => $order->artist?->name ?? 'Artist Artsy',
                    'artist_is_blocked' => (bool) ($order->artist?->is_blocked ?? false),
                    'status' => $order->status,
                    'has_open_report' => in_array((int) $order->id, $openOrderIds, true),
                ];
            })
            ->values()
            ->all();

        $artistEntriesById = User::query()
            ->where('role', 'artist')
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'name', 'is_blocked'])
            ->mapWithKeys(fn (User $artist): array => [
                (int) $artist->id => [
                    'id' => (int) $artist->id,
                    'name' => $artist->name,
                    'is_blocked' => (bool) $artist->is_blocked,
                ],
            ])
            ->all();

        foreach ($reportableOrders as $orderItem) {
            $orderArtistId = (int) $orderItem['artist_id'];
            if (! isset($artistEntriesById[$orderArtistId])) {
                $artistEntriesById[$orderArtistId] = [
                    'id' => $orderArtistId,
                    'name' => $orderItem['artist_name'],
                    'is_blocked' => (bool) $orderItem['artist_is_blocked'],
                ];
            }
        }

        $rawOrderId = $this->scalarParam($rawFilters, 'order_id');
        $preselectedOrderId = ctype_digit($rawOrderId)
            && collect($reportableOrders)->contains('id', (int) $rawOrderId)
            ? (int) $rawOrderId
            : null;

        $rawArtistId = $this->scalarParam($rawFilters, 'artist_id');
        $preselectedArtist = null;
        if (ctype_digit($rawArtistId)) {
            $artistCandidate = User::query()
                ->whereKey((int) $rawArtistId)
                ->where('role', 'artist')
                ->first(['id', 'name', 'avatar_url', 'is_blocked']);

            if ($artistCandidate) {
                $hasOpenGeneral = ArtistReport::query()
                    ->where('reporter_id', $client->id)
                    ->where('artist_id', $artistCandidate->id)
                    ->whereNull('order_id')
                    ->whereIn('status', ['pending', 'investigating'])
                    ->exists();

                $preselectedArtist = [
                    'id' => $artistCandidate->id,
                    'name' => $artistCandidate->name,
                    'avatar_url' => self::resolveSafeImageUrl($artistCandidate->avatar_url),
                    'initial' => mb_strtoupper(mb_substr($artistCandidate->name, 0, 1, 'UTF-8'), 'UTF-8'),
                    'is_blocked' => (bool) $artistCandidate->is_blocked,
                    'has_open_general_report' => $hasOpenGeneral,
                ];
            }
        } elseif ($preselectedOrderId !== null) {
            $matchedOrder = collect($reportableOrders)->firstWhere('id', $preselectedOrderId);
            if ($matchedOrder) {
                $artistCandidate = User::query()
                    ->whereKey((int) $matchedOrder['artist_id'])
                    ->where('role', 'artist')
                    ->first(['id', 'name', 'avatar_url', 'is_blocked']);

                if ($artistCandidate) {
                    $preselectedArtist = [
                        'id' => $artistCandidate->id,
                        'name' => $artistCandidate->name,
                        'avatar_url' => self::resolveSafeImageUrl($artistCandidate->avatar_url),
                        'initial' => mb_strtoupper(mb_substr($artistCandidate->name, 0, 1, 'UTF-8'), 'UTF-8'),
                        'is_blocked' => (bool) $artistCandidate->is_blocked,
                        'has_open_general_report' => false,
                    ];
                }
            }
        }

        if ($preselectedArtist !== null && ! isset($artistEntriesById[(int) $preselectedArtist['id']])) {
            $artistEntriesById[(int) $preselectedArtist['id']] = [
                'id' => (int) $preselectedArtist['id'],
                'name' => $preselectedArtist['name'],
                'is_blocked' => (bool) $preselectedArtist['is_blocked'],
            ];
        }

        $reportableArtists = collect($artistEntriesById)
            ->sortBy(fn (array $item): string => mb_strtolower($item['name'], 'UTF-8'))
            ->values()
            ->all();

        $filters = [
            'status' => $activeStatus,
            'search' => $search,
        ];
        $hasActiveFilters = $activeStatus !== 'all' || $search !== '';
        $pagination = $this->buildPaginationMeta($paginator);
        $reasonOptions = self::REASON_OPTIONS;

        return compact(
            'stats',
            'filterTabs',
            'filters',
            'hasActiveFilters',
            'reports',
            'pagination',
            'reportableOrders',
            'reportableArtists',
            'preselectedOrderId',
            'preselectedArtist',
            'reasonOptions'
        );
    }

    public function submitClientReport(
        User $client,
        array $validated,
        ?UploadedFile $evidenceFile = null
    ): ArtistReport {
        if ($client->role !== 'user' || $client->is_blocked) {
            throw new AuthorizationException('Hanya akun Client aktif yang dapat mengirim laporan.');
        }

        $storedPath = null;
        if ($evidenceFile !== null) {
            $rawExt = strtolower((string) ($evidenceFile->extension() ?: $evidenceFile->getClientOriginalExtension() ?: 'jpg'));
            $ext = in_array($rawExt, self::ALLOWED_EVIDENCE_EXTENSIONS, true) ? $rawExt : 'jpg';
            $storedPath = $evidenceFile->storeAs(
                "report-evidences/{$client->id}",
                Str::uuid()->toString() . '.' . $ext,
                'local'
            );

            if (! is_string($storedPath) || $storedPath === '') {
                throw new RuntimeException('Gagal menyimpan berkas bukti laporan.');
            }
        }

        try {
            return DB::transaction(function () use ($client, $validated, $storedPath): ArtistReport {
                $orderId = isset($validated['order_id']) && $validated['order_id'] !== null
                    ? (int) $validated['order_id']
                    : null;
                $submittedArtistId = isset($validated['artist_id']) && $validated['artist_id'] !== null
                    ? (int) $validated['artist_id']
                    : null;

                $lockedOrder = null;
                if ($orderId !== null) {
                    $lockedOrder = Order::query()
                        ->whereKey($orderId)
                        ->lockForUpdate()
                        ->first();

                    if (! $lockedOrder || (int) $lockedOrder->client_id !== (int) $client->id) {
                        throw new AuthorizationException('Anda hanya dapat melaporkan pesanan milik Anda sendiri.');
                    }

                    if ($submittedArtistId !== null && $submittedArtistId !== (int) $lockedOrder->artist_id) {
                        throw ValidationException::withMessages([
                            'artist_id' => 'Artist terlapor harus sesuai dengan Artist pada pesanan yang dipilih.',
                        ]);
                    }

                    $resolvedArtistId = (int) $lockedOrder->artist_id;
                } else {
                    $resolvedArtistId = (int) ($submittedArtistId ?? 0);
                }

                $artist = User::query()
                    ->whereKey($resolvedArtistId)
                    ->lockForUpdate()
                    ->first();

                if (! $artist || $artist->role !== 'artist' || (int) $artist->id === (int) $client->id) {
                    throw ValidationException::withMessages([
                        'artist_id' => 'Akun yang dilaporkan harus merupakan Artist yang valid.',
                    ]);
                }

                if ($lockedOrder !== null) {
                    $hasOpenOrderReport = ArtistReport::query()
                        ->where('reporter_id', $client->id)
                        ->where('order_id', $lockedOrder->id)
                        ->whereIn('status', ['pending', 'investigating'])
                        ->exists();

                    if ($hasOpenOrderReport) {
                        throw ValidationException::withMessages([
                            'report' => 'Anda sudah memiliki laporan aktif yang sedang ditinjau untuk pesanan ini.',
                        ]);
                    }
                } else {
                    $hasOpenGeneralReport = ArtistReport::query()
                        ->where('reporter_id', $client->id)
                        ->where('artist_id', $artist->id)
                        ->whereNull('order_id')
                        ->whereIn('status', ['pending', 'investigating'])
                        ->exists();

                    if ($hasOpenGeneralReport) {
                        throw ValidationException::withMessages([
                            'report' => 'Anda sudah memiliki laporan umum yang masih aktif untuk artist ini.',
                        ]);
                    }
                }

                $report = ArtistReport::create([
                    'reporter_id' => $client->id,
                    'artist_id' => $artist->id,
                    'order_id' => $lockedOrder?->id,
                    'reason' => trim((string) $validated['reason']),
                    'description' => trim((string) $validated['description']),
                    'evidence_file_url' => $storedPath,
                    'status' => 'pending',
                ]);

                $report->setRelation('artist', $artist);

                $uniqueReportersCount = (int) ArtistReport::query()
                    ->where('artist_id', $artist->id)
                    ->where('status', '!=', 'dismissed')
                    ->distinct()
                    ->count('reporter_id');

                $this->notificationService->notifyNewArtistReport($report, $lockedOrder, $uniqueReportersCount);

                return $report->fresh(['reporter', 'artist', 'order']);
            });
        } catch (\Throwable $e) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }
    }

    public function getAdminReportsData(array $rawFilters = []): array
    {
        $rawStatus = $this->scalarParam($rawFilters, 'status', 'all');
        $activeStatus = in_array($rawStatus, self::ALLOWED_ADMIN_STATUS_FILTERS, true) ? $rawStatus : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $highRiskArtistIds = ArtistReport::query()
            ->where('status', '!=', 'dismissed')
            ->select('artist_id')
            ->groupBy('artist_id')
            ->havingRaw('COUNT(DISTINCT reporter_id) > ?', [self::HIGH_RISK_UNIQUE_REPORTERS_THRESHOLD])
            ->pluck('artist_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $activeHighRiskArtistsCount = $highRiskArtistIds !== []
            ? User::query()
                ->whereIn('id', $highRiskArtistIds)
                ->where('role', 'artist')
                ->where('is_blocked', false)
                ->count()
            : 0;

        $pendingCount = ArtistReport::query()->where('status', 'pending')->count();
        $investigatingCount = ArtistReport::query()->where('status', 'investigating')->count();
        $resolvedCount = ArtistReport::query()->where('status', 'resolved')->count();
        $dismissedCount = ArtistReport::query()->where('status', 'dismissed')->count();

        $stats = [
            'total_reports' => $pendingCount + $investigatingCount + $resolvedCount + $dismissedCount,
            'pending_count' => $pendingCount,
            'investigating_count' => $investigatingCount,
            'open_count' => $pendingCount + $investigatingCount,
            'resolved_count' => $resolvedCount,
            'dismissed_count' => $dismissedCount,
            'high_risk_artists_count' => count($highRiskArtistIds),
            'active_high_risk_artists_count' => $activeHighRiskArtistsCount,
        ];

        $searchFiltered = ArtistReport::query();
        $this->applyAdminSearchFilter($searchFiltered, $search);

        $highRiskCountFiltered = $highRiskArtistIds !== []
            ? (clone $searchFiltered)->whereIn('artist_id', $highRiskArtistIds)->count()
            : 0;

        $tabMeta = [
            ['key' => 'all', 'label' => 'Semua Laporan', 'count' => (clone $searchFiltered)->count()],
            ['key' => 'open', 'label' => 'Perlu Tindakan', 'count' => (clone $searchFiltered)->whereIn('status', ['pending', 'investigating'])->count()],
            ['key' => 'pending', 'label' => 'Menunggu', 'count' => (clone $searchFiltered)->where('status', 'pending')->count()],
            ['key' => 'investigating', 'label' => 'Investigasi', 'count' => (clone $searchFiltered)->where('status', 'investigating')->count()],
            ['key' => 'resolved', 'label' => 'Selesai', 'count' => (clone $searchFiltered)->where('status', 'resolved')->count()],
            ['key' => 'dismissed', 'label' => 'Ditolak', 'count' => (clone $searchFiltered)->where('status', 'dismissed')->count()],
            ['key' => 'high_risk', 'label' => 'Artist Rawan (> 3 Pelapor)', 'count' => $highRiskCountFiltered],
        ];

        $filterTabs = array_map(function (array $tab) use ($activeStatus, $search): array {
            $params = array_filter([
                'status' => $tab['key'] !== 'all' ? $tab['key'] : null,
                'search' => $search !== '' ? $search : null,
            ], fn ($v) => $v !== null);

            return [
                'key' => $tab['key'],
                'label' => $tab['label'],
                'count' => $tab['count'],
                'active' => $activeStatus === $tab['key'],
                'url' => route('admin.reports.index', $params),
            ];
        }, $tabMeta);

        $listQuery = (clone $searchFiltered);
        if ($activeStatus === 'open') {
            $listQuery->whereIn('status', ['pending', 'investigating']);
        } elseif ($activeStatus === 'high_risk') {
            if ($highRiskArtistIds !== []) {
                $listQuery->whereIn('artist_id', $highRiskArtistIds);
            } else {
                $listQuery->whereRaw('1 = 0');
            }
        } elseif (in_array($activeStatus, ['pending', 'investigating', 'resolved', 'dismissed'], true)) {
            $listQuery->where('status', $activeStatus);
        }

        $paginator = $listQuery
            ->with([
                'reporter:id,name,email,avatar_url',
                'artist:id,name,email,role,avatar_url,is_blocked,blocked_at,block_reason',
                'order:id,order_number,status,commission_menu_id',
                'order.commissionMenu:id,title',
                'handledByAdmin:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'investigating' THEN 1 WHEN status = 'resolved' THEN 2 ELSE 3 END ASC")
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $artistIdsOnPage = collect($paginator->items())
            ->pluck('artist_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $artistReportStats = [];
        if ($artistIdsOnPage !== []) {
            $validStatsRows = ArtistReport::query()
                ->whereIn('artist_id', $artistIdsOnPage)
                ->where('status', '!=', 'dismissed')
                ->selectRaw('artist_id, COUNT(DISTINCT reporter_id) as unique_reporters_count, COUNT(*) as total_valid_reports_count')
                ->groupBy('artist_id')
                ->get()
                ->keyBy('artist_id');

            foreach ($artistIdsOnPage as $aId) {
                $rowStat = $validStatsRows->get($aId);
                $uniqueCount = (int) ($rowStat?->unique_reporters_count ?? 0);
                $artistReportStats[(int) $aId] = [
                    'unique_reporters_count' => $uniqueCount,
                    'total_valid_reports_count' => (int) ($rowStat?->total_valid_reports_count ?? 0),
                    'is_high_risk' => $uniqueCount > self::HIGH_RISK_UNIQUE_REPORTERS_THRESHOLD,
                ];
            }
        }

        $reports = collect($paginator->items())
            ->map(function (ArtistReport $report) use ($artistReportStats): array {
                $stat = $artistReportStats[(int) $report->artist_id] ?? [
                    'unique_reporters_count' => 0,
                    'total_valid_reports_count' => 0,
                    'is_high_risk' => false,
                ];

                return $this->formatAdminReportRow($report, $stat);
            })
            ->values()
            ->all();

        $filters = [
            'status' => $activeStatus,
            'search' => $search,
        ];
        $hasActiveFilters = $activeStatus !== 'all' || $search !== '';
        $pagination = $this->buildPaginationMeta($paginator);

        return compact('stats', 'filterTabs', 'filters', 'hasActiveFilters', 'reports', 'pagination');
    }

    public function handleReportByAdmin(
        User $admin,
        ArtistReport $report,
        string $newStatus,
        string $adminNotes,
        bool $blockArtist = false,
        ?string $blockReason = null
    ): array {
        if ($admin->role !== 'admin' || $admin->is_blocked) {
            throw new AuthorizationException('Anda tidak berhak menangani laporan sengketa sebagai administrator.');
        }

        if (! in_array($newStatus, ['investigating', 'resolved', 'dismissed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status tindak lanjut laporan tidak valid.',
            ]);
        }

        if ($blockArtist && $newStatus !== 'resolved') {
            throw ValidationException::withMessages([
                'block_artist' => 'Pemblokiran akun artist hanya dapat dilakukan jika status laporan ditandai Selesai Ditindaklanjuti (terbukti).',
            ]);
        }

        return DB::transaction(function () use ($admin, $report, $newStatus, $adminNotes, $blockArtist, $blockReason): array {
            $lockedReport = ArtistReport::query()
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedReport->status, ['pending', 'investigating'], true)) {
                throw ValidationException::withMessages([
                    'report' => 'Laporan ini sudah ditutup dan tidak dapat diubah kembali.',
                ]);
            }

            $cleanNotes = trim($adminNotes);

            $lockedReport->update([
                'status' => $newStatus,
                'admin_notes' => $cleanNotes,
                'handled_by_admin_id' => $admin->id,
                'handled_at' => now(),
            ]);

            $artistBlockedNow = false;
            if ($blockArtist) {
                $lockedArtist = User::query()
                    ->whereKey($lockedReport->artist_id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedArtist && $lockedArtist->role === 'artist' && ! $lockedArtist->is_blocked) {
                    $cleanBlockReason = trim((string) ($blockReason ?? ''));
                    $reasonToUse = $cleanBlockReason !== ''
                        ? $cleanBlockReason
                        : "Akun diblokir berdasarkan hasil peninjauan laporan sengketa #RPT-{$lockedReport->id}: {$cleanNotes}";

                    try {
                        $this->adminUserService->blockUser($lockedArtist, $admin, $reasonToUse);
                        $artistBlockedNow = true;
                    } catch (DomainException $e) {
                        throw ValidationException::withMessages([
                            'block_artist' => $e->getMessage(),
                        ]);
                    }
                }
            }

            $lockedReport->load('artist:id,name,is_blocked');
            $this->notificationService->notifyReportStatusUpdated($lockedReport, $artistBlockedNow);

            return [
                'report' => $lockedReport->fresh(['reporter', 'artist', 'order', 'handledByAdmin']),
                'artist_blocked_now' => $artistBlockedNow,
            ];
        });
    }

    public function serveEvidence(User $viewer, ArtistReport $report): BinaryFileResponse
    {
        $isAllowed = $viewer->role === 'admin'
            || ($viewer->role === 'user' && (int) $viewer->id === (int) $report->reporter_id);

        if (! $isAllowed) {
            throw new AuthorizationException('Anda tidak berhak mengakses berkas bukti laporan ini.');
        }

        $path = (string) ($report->evidence_file_url ?? '');
        if ($path === '' || ! $this->isValidEvidencePath($path, (int) $report->reporter_id)) {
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

    public function isValidEvidencePath(string $path, int $reporterId): bool
    {
        return (bool) preg_match(
            '#^report-evidences/' . $reporterId . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|pdf)$#i',
            $path
        );
    }

    private function applyAdminSearchFilter(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
        $matchedReportId = null;

        if (preg_match('/^#?rpt-0*(\d+)$/i', $search, $matches) === 1) {
            $candidate = (int) $matches[1];
            if ($candidate > 0 && $candidate <= 2147483647) {
                $matchedReportId = $candidate;
            }
        } elseif (ctype_digit($search) && strlen($search) <= 10) {
            $candidate = (int) $search;
            if ($candidate > 0 && $candidate <= 2147483647) {
                $matchedReportId = $candidate;
            }
        }

        $query->where(function (Builder $sub) use ($pattern, $matchedReportId): void {
            $sub->whereRaw("LOWER(reason) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(COALESCE(admin_notes, '')) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('reporter', function (Builder $rq) use ($pattern): void {
                    $rq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orWhereHas('artist', function (Builder $aq) use ($pattern): void {
                    $aq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orWhereHas('order', fn (Builder $oq) => $oq->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern]));

            if ($matchedReportId !== null) {
                $sub->orWhere('id', $matchedReportId);
            }
        });
    }

    private function formatClientReportCard(ArtistReport $report): array
    {
        $statusMeta = self::STATUS_META[$report->status] ?? [
            'label' => ucfirst((string) $report->status),
            'tone' => 'stone',
        ];

        $evidencePath = (string) ($report->evidence_file_url ?? '');
        $hasEvidence = $evidencePath !== ''
            && $this->isValidEvidencePath($evidencePath, (int) $report->reporter_id)
            && Storage::disk('local')->exists($evidencePath);

        $artistName = $report->artist?->name ?? 'Artist Artsy';

        return [
            'id' => $report->id,
            'report_code' => 'RPT-' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT),
            'reason' => $report->reason,
            'description' => $report->description,
            'status' => $report->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'is_open' => in_array($report->status, ['pending', 'investigating'], true),
            'artist_name' => $artistName,
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($report->artist?->avatar_url),
            'artist_is_blocked' => (bool) ($report->artist?->is_blocked ?? false),
            'order_id' => $report->order_id,
            'order_number' => $report->order?->order_number,
            'order_menu_title' => $report->order?->commissionMenu?->title,
            'order_detail_url' => $report->order_id ? route('user.orders.show', ['order' => $report->order_id]) : null,
            'has_evidence' => $hasEvidence,
            'evidence_url' => $hasEvidence ? route('reports.evidence', ['report' => $report->id]) : null,
            'evidence_is_pdf' => $hasEvidence && str_ends_with(strtolower($evidencePath), '.pdf'),
            'admin_notes' => $report->admin_notes,
            'handled_by_name' => $report->handledByAdmin?->name,
            'handled_at_label' => $report->handled_at
                ? $report->handled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'created_at_label' => $report->created_at
                ? $report->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
        ];
    }

    private function formatAdminReportRow(ArtistReport $report, array $artistStat): array
    {
        $statusMeta = self::STATUS_META[$report->status] ?? [
            'label' => ucfirst((string) $report->status),
            'tone' => 'stone',
        ];

        $evidencePath = (string) ($report->evidence_file_url ?? '');
        $hasEvidence = $evidencePath !== ''
            && $this->isValidEvidencePath($evidencePath, (int) $report->reporter_id)
            && Storage::disk('local')->exists($evidencePath);

        $reporterName = $report->reporter?->name ?? 'Client Artsy';
        $artistName = $report->artist?->name ?? 'Artist Artsy';
        $isOpen = in_array($report->status, ['pending', 'investigating'], true);
        $reportCode = 'RPT-' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT);
        $createdAtLabel = $report->created_at
            ? $report->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
            : '-';
        $handledAtLabel = $report->handled_at
            ? $report->handled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
            : null;
        $orderMediationUrl = $report->order_id ? route('admin.orders.show', ['order' => $report->order_id]) : null;
        $evidenceUrl = $hasEvidence ? route('reports.evidence', ['report' => $report->id]) : null;
        $evidenceIsPdf = $hasEvidence && str_ends_with(strtolower($evidencePath), '.pdf');
        $artistUsersUrl = $report->artist?->email
            ? route('admin.users.index', ['role' => 'artist', 'search' => $report->artist->email])
            : route('admin.users.index', ['role' => 'artist']);
        $handleUrl = route('admin.reports.handle', ['report' => $report->id]);

        $modalPayload = [
            'id' => $report->id,
            'report_code' => $reportCode,
            'status' => $report->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'is_open' => $isOpen,
            'reason' => $report->reason,
            'description' => $report->description,
            'reporter_name' => $reporterName,
            'reporter_email' => $report->reporter?->email ?? '-',
            'artist_name' => $artistName,
            'artist_email' => $report->artist?->email ?? '-',
            'artist_is_blocked' => (bool) ($report->artist?->is_blocked ?? false),
            'artist_can_block' => $isOpen && $report->artist?->role === 'artist' && ! ($report->artist?->is_blocked ?? false),
            'unique_reporters_count' => (int) ($artistStat['unique_reporters_count'] ?? 0),
            'total_valid_reports_count' => (int) ($artistStat['total_valid_reports_count'] ?? 0),
            'is_high_risk' => (bool) ($artistStat['is_high_risk'] ?? false),
            'order_number' => $report->order?->order_number,
            'order_menu_title' => $report->order?->commissionMenu?->title,
            'order_mediation_url' => $orderMediationUrl,
            'has_evidence' => $hasEvidence,
            'evidence_url' => $evidenceUrl,
            'evidence_is_pdf' => $evidenceIsPdf,
            'artist_users_url' => $artistUsersUrl,
            'handle_url' => $handleUrl,
            'admin_notes' => $report->admin_notes ?? '',
            'handled_by_name' => $report->handledByAdmin?->name,
            'handled_at_label' => $handledAtLabel,
            'created_at_label' => $createdAtLabel,
        ];

        return [
            'id' => $report->id,
            'report_code' => $reportCode,
            'reason' => $report->reason,
            'description_excerpt' => Str::limit((string) $report->description, 120),
            'status' => $report->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'is_open' => $isOpen,
            'reporter_name' => $reporterName,
            'reporter_email' => $report->reporter?->email ?? '-',
            'artist_id' => $report->artist_id,
            'artist_name' => $artistName,
            'artist_email' => $report->artist?->email ?? '-',
            'artist_is_blocked' => (bool) ($report->artist?->is_blocked ?? false),
            'unique_reporters_count' => (int) ($artistStat['unique_reporters_count'] ?? 0),
            'total_valid_reports_count' => (int) ($artistStat['total_valid_reports_count'] ?? 0),
            'is_high_risk' => (bool) ($artistStat['is_high_risk'] ?? false),
            'order_id' => $report->order_id,
            'order_number' => $report->order?->order_number,
            'order_mediation_url' => $orderMediationUrl,
            'has_evidence' => $hasEvidence,
            'evidence_url' => $evidenceUrl,
            'evidence_is_pdf' => $evidenceIsPdf,
            'artist_users_url' => $artistUsersUrl,
            'created_at_label' => $createdAtLabel,
            'handled_at_label' => $handledAtLabel,
            'modal_payload' => $modalPayload,
        ];
    }

    private function buildPaginationMeta($paginator): array
    {
        return [
            'showing_count' => $paginator->count(),
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => max(1, $paginator->lastPage()),
            'has_pages' => $paginator->hasPages(),
            'prev_url' => $paginator->previousPageUrl(),
            'next_url' => $paginator->nextPageUrl(),
            'pages' => $this->buildPaginationItems($paginator),
        ];
    }
}
