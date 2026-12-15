<?php

namespace App\Services;

use App\Models\ArtistApplication;
use App\Models\CommissionAddon;
use App\Models\CommissionMenu;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\OrderAddon;
use App\Models\OrderReference;
use App\Models\OrderTrack;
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
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderService
{
    use InteractsWithCatalogData;

    public const FILTER_KEYS = [
        'all',
        'pending_review',
        'awaiting_payment',
        'in_progress',
        'completed',
        'cancelled',
    ];

    public const ARTIST_FILTER_KEYS = [
        'all',
        'pending_review',
        'awaiting_dp',
        'in_progress',
        'awaiting_final_payment',
        'completed',
        'closed',
    ];

    public const TRACK_STAGES = [
        1 => 'Sketsa',
        2 => 'Line Art',
        3 => 'Pewarnaan',
        4 => 'Rendering',
    ];

    public const ORDER_STATUS_META = [
        'pending_review' => [
            'label' => 'Menunggu Konfirmasi Artist',
            'tone' => 'amber',
            'description' => 'Permintaan komisi sedang ditinjau oleh artist sebelum tagihan DP diterbitkan.',
        ],
        'rejected' => [
            'label' => 'Ditolak Artist',
            'tone' => 'rose',
            'description' => 'Artist menolak permintaan komisi ini. Slot paket telah dikembalikan.',
        ],
        'awaiting_dp' => [
            'label' => 'Menunggu Pembayaran DP',
            'tone' => 'amber',
            'description' => 'Pesanan sudah disetujui. Silakan lunasi invoice DP agar pengerjaan tahap Sketsa dapat dimulai.',
        ],
        'on_progress' => [
            'label' => 'Sedang Dikerjakan',
            'tone' => 'sky',
            'description' => 'Dana DP aman di Escrow dan artist sedang mengerjakan tahapan progres karya.',
        ],
        'review' => [
            'label' => 'Menunggu Tinjauan Anda',
            'tone' => 'amber',
            'description' => 'Artist mengunggah draf progres baru. Silakan tinjau draf ber-watermark atau ajukan revisi.',
        ],
        'revision' => [
            'label' => 'Dalam Revisi Artist',
            'tone' => 'sky',
            'description' => 'Permintaan revisi Anda sedang diperbaiki oleh artist sesuai catatan.',
        ],
        'awaiting_final_payment' => [
            'label' => 'Menunggu Pelunasan Akhir',
            'tone' => 'amber',
            'description' => 'Hasil rendering telah disetujui. Lunasi sisa tagihan untuk membuka file asli tanpa watermark.',
        ],
        'completed' => [
            'label' => 'Selesai',
            'tone' => 'emerald',
            'description' => 'Seluruh tagihan telah lunas dan karya final bebas watermark tersedia untuk diunduh.',
        ],
        'cancelled' => [
            'label' => 'Dibatalkan',
            'tone' => 'stone',
            'description' => 'Pesanan dibatalkan sebelum pembayaran DP.',
        ],
        'refunded' => [
            'label' => 'Dana Dikembalikan',
            'tone' => 'stone',
            'description' => 'Pesanan dihentikan dan dana Escrow telah dikembalikan oleh admin.',
        ],
    ];

    public const ARTIST_ORDER_STATUS_META = [
        'pending_review' => [
            'label' => 'Perlu Konfirmasi Anda',
            'tone' => 'amber',
            'description' => 'Tinjau brief client dan pilih Terima (terbitkan DP) atau Tolak pesanan dengan alasan jelas.',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'tone' => 'rose',
            'description' => 'Anda telah menolak permintaan komisi ini dan slot paket sudah dikembalikan.',
        ],
        'awaiting_dp' => [
            'label' => 'Menunggu Pembayaran DP',
            'tone' => 'amber',
            'description' => 'Pesanan telah diterima. Menunggu client melunasi invoice DP sebelum pengerjaan Sketsa dimulai.',
        ],
        'on_progress' => [
            'label' => 'Sedang Dikerjakan',
            'tone' => 'sky',
            'description' => 'Dana DP sudah aman di Escrow. Silakan lanjutkan unggah progres anda secara bertahap.',
        ],
        'review' => [
            'label' => 'Menunggu Tinjauan Client',
            'tone' => 'amber',
            'description' => 'Draf progres terbaru sudah dikirim dan sedang menunggu persetujuan atau catatan revisi dari client.',
        ],
        'revision' => [
            'label' => 'Perlu Revisi',
            'tone' => 'sky',
            'description' => 'Client mengajukan permintaan revisi. Periksa catatan client dan unggah pembaruan draf WIP.',
        ],
        'awaiting_final_payment' => [
            'label' => 'Menunggu Pelunasan Client',
            'tone' => 'amber',
            'description' => 'Hasil rendering sudah disetujui client. Menunggu pelunasan akhir sebelum karya final diserahkan.',
        ],
        'completed' => [
            'label' => 'Selesai',
            'tone' => 'emerald',
            'description' => 'Pesanan telah dilunasi dan diselesaikan. Pencairan dana masuk antrean admin.',
        ],
        'cancelled' => [
            'label' => 'Dibatalkan Client',
            'tone' => 'stone',
            'description' => 'Pesanan dibatalkan oleh client sebelum pembayaran DP.',
        ],
        'refunded' => [
            'label' => 'Dana Dikembalikan',
            'tone' => 'stone',
            'description' => 'Pesanan dihentikan dan dana Escrow telah dikembalikan kepada client oleh admin.',
        ],
    ];

    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly OrderTrackerService $orderTrackerService
    ) {
    }

    public function findOrderableMenuOrFail(int $menuId): CommissionMenu
    {
        return CommissionMenu::query()
            ->whereKey($menuId)
            ->where('is_active', true)
            ->whereHas('artist', fn (Builder $q) => $q->where('role', 'artist')->where('is_blocked', false))
            ->with([
                'category:id,name,slug',
                'artist:id,name,bio,avatar_url,role,is_blocked',
                'artist.artistProfile:id,user_id,tos',
                'samples' => fn ($q) => $q->orderBy('id'),
                'addons' => fn ($q) => $q->orderBy('id'),
            ])
            ->firstOrFail();
    }

    public function prepareCreateOrderPage(
        User $client,
        int $menuId,
        array $rawQuery = [],
        array $oldInput = []
    ): array {
        $menu = $this->findOrderableMenuOrFail($menuId);

        if ((int) $menu->artist_id === (int) $client->id) {
            throw new AuthorizationException('Anda tidak dapat memesan paket komisi milik sendiri.');
        }

        if (ArtistApplication::where('user_id', $client->id)->where('status', 'pending')->exists()) {
            return [
                'available' => false,
                'menu_id' => $menu->id,
                'reason' => 'Akun Anda sedang memiliki pengajuan menjadi Artist yang menunggu verifikasi Admin, sehingga tidak dapat membuat pesanan komisi baru.',
                'data' => [],
            ];
        }

        if ((int) $menu->available_slots <= 0) {
            return [
                'available' => false,
                'menu_id' => $menu->id,
                'reason' => 'Maaf, slot paket komisi ini sedang penuh.',
                'data' => [],
            ];
        }

        return [
            'available' => true,
            'menu_id' => $menu->id,
            'data' => $this->getCreateOrderFormData($client, $menu, $rawQuery, $oldInput),
        ];
    }

    public function buildOrderCreatedFlashMessage(Order $order): string
    {
        return $order->request_type === 'instant'
            ? "Pesanan #{$order->order_number} berhasil dibuat dan invoice DP sudah diterbitkan. Silakan lanjutkan pembayaran DP."
            : "Permintaan komisi #{$order->order_number} berhasil dikirim ke artist. Silakan tunggu konfirmasi sebelum membayar DP.";
    }

    public function getCreateOrderFormData(
        User $client,
        CommissionMenu $menu,
        array $rawQuery = [],
        array $oldInput = []
    ): array {
        if ((int) $menu->artist_id === (int) $client->id) {
            throw new AuthorizationException('Anda tidak dapat memesan paket komisi milik sendiri.');
        }

        $artistName = $menu->artist?->name ?? 'Artist Artsy';
        $thumbnailUrl = $menu->samples
            ->map(fn ($sample) => self::resolveSafeImageUrl($sample->image_url))
            ->filter()
            ->first();

        $basePrice = (int) round((float) $menu->base_price);
        $dpPercentage = (int) round((float) $menu->dp_percentage);

        $menuSummary = [
            'id' => $menu->id,
            'title' => $menu->title,
            'category_name' => $menu->category?->name ?? 'Umum',
            'detail_url' => route('katalog.detail', ['id' => $menu->id]),
            'thumbnail_url' => $thumbnailUrl,
            'artist_name' => $artistName,
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($menu->artist?->avatar_url),
            'request_type' => $menu->request_type,
            'request_type_label' => $menu->request_type === 'instant' ? 'Order Instant' : 'Custom Request',
            'estimated_days' => (int) $menu->estimated_days,
            'max_revision' => (int) $menu->max_revision,
            'available_slots' => (int) $menu->available_slots,
            'base_price' => $basePrice,
            'dp_percentage' => $dpPercentage,
        ];

        $rawTos = $menu->artist?->artistProfile?->tos;
        $tos = [
            'can_draw' => $this->normalizeTosList($rawTos['bisa_digambar'] ?? []),
            'cannot_draw' => $this->normalizeTosList($rawTos['tidak_menerima'] ?? []),
        ];

        $hasSubmittedOldInput = array_key_exists('_token', $oldInput) || array_key_exists('commission_menu_id', $oldInput);
        $selectedSource = $hasSubmittedOldInput
            ? ($oldInput['selected_addons'] ?? [])
            : ($rawQuery['addons'] ?? []);

        $preselectedIds = is_array($selectedSource)
            ? array_values(array_unique(array_map(
                fn ($v) => (int) $v,
                array_filter($selectedSource, fn ($v) => is_scalar($v) && is_numeric($v) && (int) $v > 0)
            )))
            : [];

        $oldQtyMap = ($hasSubmittedOldInput && isset($oldInput['addon_qty']) && is_array($oldInput['addon_qty']))
            ? $oldInput['addon_qty']
            : [];

        $addonsAmount = 0;
        $addons = $menu->addons
            ->map(function (CommissionAddon $addon) use ($preselectedIds, $oldQtyMap, &$addonsAmount) {
                $checked = in_array((int) $addon->id, $preselectedIds, true);
                $rawQty = $oldQtyMap[$addon->id] ?? ($oldQtyMap[(string) $addon->id] ?? 1);
                $qty = (is_scalar($rawQty) && is_numeric($rawQty))
                    ? max(1, min(10, (int) $rawQty))
                    : 1;
                $price = (int) round((float) $addon->price);

                if ($checked) {
                    $addonsAmount += $price * $qty;
                }

                return [
                    'id' => $addon->id,
                    'title' => $addon->title,
                    'description' => $addon->description ?? '',
                    'price' => $price,
                    'checked' => $checked,
                    'qty' => $qty,
                ];
            })
            ->values()
            ->all();

        $totalAmount = $basePrice + $addonsAmount;
        $dpAmount = (int) round(($totalAmount * $dpPercentage) / 100);
        $finalAmount = $totalAmount - $dpAmount;

        $priceSummary = [
            'base_price' => $basePrice,
            'addons_amount' => $addonsAmount,
            'total_amount' => $totalAmount,
            'dp_percentage' => $dpPercentage,
            'dp_amount' => $dpAmount,
            'final_amount' => $finalAmount,
        ];

        $calculatorConfig = [
            'basePrice' => $basePrice,
            'dpPercentage' => $dpPercentage,
        ];

        $rawCharCount = $this->scalarParam($oldInput, 'character_count', '1');
        $characterCount = is_numeric($rawCharCount) ? max(1, min(20, (int) $rawCharCount)) : 1;

        $formValues = [
            'concept_description' => $this->scalarParam($oldInput, 'concept_description'),
            'vibes' => $this->scalarParam($oldInput, 'vibes'),
            'background_type' => $this->scalarParam($oldInput, 'background_type'),
            'character_count' => $characterCount,
            'agree_tos' => filter_var($oldInput['agree_tos'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];

        return compact('menuSummary', 'tos', 'addons', 'priceSummary', 'calculatorConfig', 'formValues');
    }

    public function createOrder(User $client, array $validated, array $referenceFiles = []): Order
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($client, $validated, $referenceFiles, &$storedPaths) {
                $lockedClient = User::query()
                    ->whereKey($client->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedClient->role !== 'user') {
                    throw new AuthorizationException('Hanya akun Client yang dapat membuat pesanan komisi.');
                }

                if (ArtistApplication::where('user_id', $lockedClient->id)->where('status', 'pending')->exists()) {
                    throw ValidationException::withMessages([
                        'order' => 'Akun Anda sedang memiliki pengajuan menjadi Artist yang menunggu verifikasi Admin, sehingga tidak dapat membuat pesanan komisi baru.',
                    ]);
                }

                $menu = CommissionMenu::query()
                    ->whereKey((int) $validated['commission_menu_id'])
                    ->lockForUpdate()
                    ->with([
                        'artist:id,name,role,is_blocked',
                        'addons' => fn ($q) => $q->orderBy('id'),
                    ])
                    ->first();

                if (
                    ! $menu
                    || ! $menu->is_active
                    || ! $menu->artist
                    || $menu->artist->role !== 'artist'
                    || $menu->artist->is_blocked
                ) {
                    throw ValidationException::withMessages([
                        'commission_menu_id' => 'Paket komisi ini sedang tidak tersedia untuk dipesan.',
                    ]);
                }

                if ((int) $menu->artist_id === (int) $client->id) {
                    throw new AuthorizationException('Anda tidak dapat memesan paket komisi milik sendiri.');
                }

                if ((int) $menu->available_slots <= 0) {
                    throw ValidationException::withMessages([
                        'commission_menu_id' => 'Maaf, slot paket komisi ini sudah penuh.',
                    ]);
                }

                $menuAddonsById = $menu->addons->keyBy('id');
                $selectedAddonIds = array_values(array_unique(array_map(
                    'intval',
                    $validated['selected_addons'] ?? []
                )));
                $rawQtyMap = $validated['addon_qty'] ?? [];

                $addonsAmount = 0;
                $orderAddonsPayload = [];

                foreach ($selectedAddonIds as $addonId) {
                    $addon = $menuAddonsById->get($addonId);
                    if (! $addon) {
                        throw ValidationException::withMessages([
                            'selected_addons' => 'Add-on yang dipilih tidak valid untuk paket komisi ini.',
                        ]);
                    }

                    $rawQty = $rawQtyMap[$addonId] ?? ($rawQtyMap[(string) $addonId] ?? 1);
                    $qty = is_numeric($rawQty) ? max(1, min(10, (int) $rawQty)) : 1;
                    $price = (int) round((float) $addon->price);

                    $addonsAmount += $price * $qty;
                    $orderAddonsPayload[] = [
                        'addon_id' => $addon->id,
                        'title' => $addon->title,
                        'qty' => $qty,
                        'price' => $price,
                    ];
                }

                $baseAmount = (int) round((float) $menu->base_price);
                $totalAmount = $baseAmount + $addonsAmount;
                $dpPercentage = (int) round((float) $menu->dp_percentage);
                $dpAmount = (int) round(($totalAmount * $dpPercentage) / 100);
                $finalAmount = $totalAmount - $dpAmount;

                $isInstant = $menu->request_type === 'instant';
                $initialStatus = $isInstant ? 'awaiting_dp' : 'pending_review';
                $vibes = trim((string) ($validated['vibes'] ?? ''));
                $backgroundType = trim((string) ($validated['background_type'] ?? ''));

                $order = Order::create([
                    'order_number' => $this->generateUniqueOrderNumber(),
                    'client_id' => $client->id,
                    'artist_id' => $menu->artist_id,
                    'commission_menu_id' => $menu->id,
                    'concept_description' => trim((string) $validated['concept_description']),
                    'vibes' => $vibes !== '' ? $vibes : null,
                    'background_type' => $backgroundType !== '' ? $backgroundType : null,
                    'character_count' => (int) $validated['character_count'],
                    'request_type' => $menu->request_type,
                    'status' => $initialStatus,
                    'base_amount' => $baseAmount,
                    'addons_amount' => $addonsAmount,
                    'total_amount' => $totalAmount,
                    'dp_amount' => $dpAmount,
                    'final_amount' => $finalAmount,
                    'deadline_at' => now()->addDays(max(1, (int) $menu->estimated_days)),
                ]);

                $menu->decrement('available_slots');

                foreach ($orderAddonsPayload as $addonRow) {
                    OrderAddon::create([
                        'order_id' => $order->id,
                        'addon_id' => $addonRow['addon_id'],
                        'title' => $addonRow['title'],
                        'qty' => $addonRow['qty'],
                        'price' => $addonRow['price'],
                    ]);
                }

                foreach ($referenceFiles as $file) {
                    if (! $file instanceof UploadedFile || ! $file->isValid()) {
                        continue;
                    }

                    $extension = strtolower($file->guessExtension() ?: $file->extension() ?: 'jpg');
                    $filename = Str::uuid()->toString() . '.' . $extension;
                    $relativePath = Storage::disk('local')->putFileAs(
                        "order-references/{$order->id}",
                        $file,
                        $filename
                    );

                    if ($relativePath !== false) {
                        $storedPaths[] = $relativePath;
                        OrderReference::create([
                            'order_id' => $order->id,
                            'file_url' => $relativePath,
                        ]);
                    }
                }

                if ($isInstant) {
                    $this->createDpInvoiceForOrder($order, $menu);
                }

                $this->notificationService->notifyNewOrder($order);

                return $order;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }

    public function getClientOrdersData(User $client, array $rawFilters = []): array
    {
        $rawFilter = $this->scalarParam($rawFilters, 'filter', 'all');
        $activeFilter = in_array($rawFilter, self::FILTER_KEYS, true) ? $rawFilter : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $statusCounts = Order::query()
            ->where('client_id', $client->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $countMap = [
            'all' => (int) $statusCounts->sum(),
            'pending_review' => (int) ($statusCounts['pending_review'] ?? 0),
            'awaiting_payment' => (int) (($statusCounts['awaiting_dp'] ?? 0) + ($statusCounts['awaiting_final_payment'] ?? 0)),
            'in_progress' => (int) (($statusCounts['on_progress'] ?? 0) + ($statusCounts['review'] ?? 0) + ($statusCounts['revision'] ?? 0)),
            'completed' => (int) ($statusCounts['completed'] ?? 0),
            'cancelled' => (int) (($statusCounts['rejected'] ?? 0) + ($statusCounts['cancelled'] ?? 0) + ($statusCounts['refunded'] ?? 0)),
        ];

        $tabLabels = [
            'all' => 'Semua',
            'pending_review' => 'Menunggu Konfirmasi',
            'awaiting_payment' => 'Menunggu Bayar',
            'in_progress' => 'Sedang Dikerjakan',
            'completed' => 'Selesai',
            'cancelled' => 'Ditolak / Batal',
        ];

        $filterTabs = [];
        foreach (self::FILTER_KEYS as $key) {
            $params = array_filter([
                'filter' => $key !== 'all' ? $key : null,
                'search' => $search !== '' ? $search : null,
            ], fn ($v) => $v !== null);

            $filterTabs[] = [
                'key' => $key,
                'label' => $tabLabels[$key],
                'count' => $countMap[$key],
                'active' => $activeFilter === $key,
                'url' => route('user.orders.index', $params),
            ];
        }

        $query = Order::query()
            ->where('client_id', $client->id)
            ->with([
                'artist:id,name,avatar_url',
                'commissionMenu:id,title,estimated_days,max_revision,dp_percentage',
                'tracks' => fn ($q) => $q->orderBy('step_order'),
                'invoices' => fn ($q) => $q->orderBy('id'),
                'payouts:id,order_id,amount,status',
            ])
            ->withCount(['addons', 'references']);

        if ($activeFilter === 'pending_review') {
            $query->where('status', 'pending_review');
        } elseif ($activeFilter === 'awaiting_payment') {
            $query->whereIn('status', ['awaiting_dp', 'awaiting_final_payment']);
        } elseif ($activeFilter === 'in_progress') {
            $query->whereIn('status', ['on_progress', 'review', 'revision']);
        } elseif ($activeFilter === 'completed') {
            $query->where('status', 'completed');
        } elseif ($activeFilter === 'cancelled') {
            $query->whereIn('status', ['rejected', 'cancelled', 'refunded']);
        }

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
            $query->where(function (Builder $sub) use ($pattern) {
                $sub->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(concept_description) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('commissionMenu', fn (Builder $q) => $q->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('artist', fn (Builder $q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $orders = collect($paginator->items())
            ->map(fn (Order $order) => $this->formatClientOrderCard($order))
            ->values()
            ->all();

        $filters = [
            'filter' => $activeFilter,
            'search' => $search,
        ];
        $hasActiveFilters = $activeFilter !== 'all' || $search !== '';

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

        return compact('filterTabs', 'filters', 'hasActiveFilters', 'orders', 'pagination');
    }

    public function getClientOrderDetailData(User $client, Order $order): array
    {
        if ((int) $order->client_id !== (int) $client->id) {
            throw new AuthorizationException('Anda tidak berhak melihat detail pesanan ini.');
        }

        $order->load([
            'artist:id,name,bio,avatar_url,role',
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
            'chats' => fn ($q) => $q->orderBy('id'),
            'chats.sender:id,name,role,avatar_url',
            'review',
            'payouts:id,order_id,amount,status',
            'reports' => fn ($q) => $q->where('reporter_id', $client->id)->orderByDesc('id'),
        ]);

        $statusMeta = $this->resolveOrderStatusMeta($order->status);
        $artistName = $order->artist?->name ?? 'Artist Artsy';
        $hasPaidInvoice = $order->invoices->contains(fn (Invoice $inv) => $inv->status === 'paid');
        $hasUnpaidInvoice = $order->invoices->contains(
            fn (Invoice $inv) => in_array($inv->invoice_type, ['dp', 'final'], true) && $inv->status === 'unpaid'
        );
        $hasPendingDynamicInvoice = $order->invoices->contains(
            fn (Invoice $inv) => $inv->invoice_type === 'dynamic' && $inv->status === 'unpaid' && $inv->approved_at === null
        );
        $canCancel = in_array($order->status, ['pending_review', 'awaiting_dp'], true) && ! $hasPaidInvoice;
        $dpPercentage = $this->resolveOrderDpPercentage($order);
        $revisionSummary = $this->orderTrackerService->buildRevisionSummary($order);
        $canChat = in_array($order->status, OrderTrackerService::CHATTABLE_ORDER_STATUSES, true);

        $hasRefundProofPath = is_string($order->refund_proof_url)
            && preg_match('#^order-refunds/' . (int) $order->id . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|pdf)$#i', $order->refund_proof_url) === 1
            && Storage::disk('local')->exists($order->refund_proof_url);

        $paidTotal = (float) $order->invoices->where('status', 'paid')->sum('amount');
        $processedPayoutTotal = (float) $order->payouts->where('status', 'processed')->sum('amount');
        $refundableAmount = max(0.0, round($paidTotal - $processedPayoutTotal, 2));
        $needsRefund = $order->status === 'cancelled'
            && $order->refunded_at === null
            && $refundableAmount > 0.009;
        $refundBankName = trim((string) ($order->refund_bank_name ?? ''));
        $refundAccountNumber = trim((string) ($order->refund_account_number ?? ''));
        $refundAccountHolder = trim((string) ($order->refund_account_holder ?? ''));
        $hasRefundAccount = $refundBankName !== '' && $refundAccountNumber !== '' && $refundAccountHolder !== '';
        $latestReport = $order->reports->first();
        $hasOpenReport = $order->reports->contains(
            fn ($r) => in_array($r->status, ['pending', 'investigating'], true)
        );
        $latestReportMeta = $latestReport
            ? (ArtistReportService::STATUS_META[$latestReport->status] ?? ['label' => ucfirst((string) $latestReport->status)])
            : null;

        $orderDetail = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_id' => $order->commission_menu_id,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'category_name' => $order->commissionMenu?->category?->name ?? 'Umum',
            'menu_url' => $order->commission_menu_id ? route('katalog.detail', ['id' => $order->commission_menu_id]) : route('katalog'),
            'request_type' => $order->request_type,
            'request_type_label' => $order->request_type === 'instant' ? 'Order Instant' : 'Custom Request',
            'status' => $order->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'status_description' => $statusMeta['description'],
            'rejection_reason' => $order->rejection_reason,
            'admin_cancel_reason' => $order->admin_cancel_reason,
            'cancelled_at_label' => $order->cancelled_at
                ? $order->cancelled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'refundable_amount' => (int) round($refundableAmount),
            'needs_refund' => $needsRefund,
            'can_submit_refund_account' => $needsRefund,
            'refund_account_url' => route('user.orders.refundAccount.store', ['order' => $order->id]),
            'has_refund_account' => $hasRefundAccount,
            'refund_bank_name' => $refundBankName,
            'refund_account_number' => $refundAccountNumber,
            'refund_account_holder' => $refundAccountHolder,
            'refund_account_submitted_at_label' => $order->refund_account_submitted_at
                ? $order->refund_account_submitted_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'refund_amount' => $order->refund_amount !== null ? (int) round((float) $order->refund_amount) : 0,
            'refund_notes' => $order->refund_notes,
            'refunded_at_label' => $order->refunded_at
                ? $order->refunded_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'has_refund_proof' => $hasRefundProofPath,
            'refund_proof_url' => $hasRefundProofPath ? route('orders.refundProof', ['order' => $order->id]) : null,
            'refund_proof_is_pdf' => $hasRefundProofPath && str_ends_with(strtolower((string) $order->refund_proof_url), '.pdf'),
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
            'dp_amount' => (int) round((float) $order->dp_amount),
            'final_amount' => (int) round((float) $order->final_amount),
            'created_at_label' => $order->created_at
                ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'artist_id' => $order->artist_id,
            'artist_name' => $artistName,
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($order->artist?->avatar_url),
            'can_report_artist' => $order->artist !== null && $order->artist->role === 'artist',
            'has_open_report' => $hasOpenReport,
            'latest_report_status_label' => $latestReportMeta['label'] ?? null,
            'report_store_url' => route('user.reports.store'),
            'reports_index_url' => route('user.reports.index'),
            'report_reason_options' => ArtistReportService::REASON_OPTIONS,
            'can_cancel' => $canCancel,
            'has_unpaid_invoice' => $hasUnpaidInvoice,
            'has_pending_dynamic_invoice' => $hasPendingDynamicInvoice,
            'can_chat' => $canChat,
            'chat_store_url' => route('orders.chats.store', ['order' => $order->id]),
            'cancel_url' => route('user.orders.cancel', ['order' => $order->id]),
            'invoices_url' => route('user.invoices.index', ['search' => $order->order_number]),
            'completed_url' => route('user.completed.index', ['search' => $order->order_number]),
            'review' => $this->formatOrderReview($order->review),
        ];

        $addons = $this->formatOrderAddons($order);
        $references = $this->formatOrderReferences($order);
        $tracks = $this->orderTrackerService->formatDetailedTracksForOrder($order, 'user');
        $invoices = $this->formatOrderInvoices($order);
        $dynamicInvoices = $this->orderTrackerService->formatDynamicInvoicesForOrder($order, 'user');
        $chats = $this->orderTrackerService->formatChatsForOrder($order, $client);

        return compact('orderDetail', 'addons', 'references', 'tracks', 'invoices', 'revisionSummary', 'dynamicInvoices', 'chats');
    }

    public function cancelOrderByClient(User $client, Order $order): Order
    {
        return DB::transaction(function () use ($client, $order) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak membatalkan pesanan ini.');
            }

            $hasPaidInvoice = $lockedOrder->invoices()->where('status', 'paid')->exists();

            if (! in_array($lockedOrder->status, ['pending_review', 'awaiting_dp'], true) || $hasPaidInvoice) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini sudah tidak dapat dibatalkan karena telah dibayar atau diproses.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
            $lockedOrder->invoices()->where('status', 'unpaid')->update(['status' => 'cancelled']);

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

            $this->notificationService->notifyUser(
                $lockedOrder->artist_id,
                'Pesanan Dibatalkan Client',
                "Client membatalkan pesanan #{$lockedOrder->order_number} sebelum pembayaran DP.",
                route('artist.orders.show', ['order' => $lockedOrder->id]),
                'artist'
            );

            return $lockedOrder;
        });
    }

    public function saveClientRefundAccount(User $client, Order $order, array $validated): Order
    {
        return DB::transaction(function () use ($client, $order, $validated): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak mengatur rekening refund untuk pesanan ini.');
            }

            if ($lockedOrder->refunded_at !== null || $lockedOrder->status === 'refunded') {
                throw ValidationException::withMessages([
                    'refund_account' => 'Pengembalian dana untuk pesanan ini sudah selesai diproses sehingga rekening tujuan tidak dapat diubah lagi.',
                ]);
            }

            if ($lockedOrder->status !== 'cancelled') {
                throw ValidationException::withMessages([
                    'refund_account' => 'Rekening tujuan refund hanya dapat diisi untuk pesanan yang sudah dibatalkan.',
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

            if (round($paidTotal - $processedPayouts, 2) <= 0.009) {
                throw ValidationException::withMessages([
                    'refund_account' => 'Pesanan ini tidak memiliki dana Escrow lunas yang perlu di-refund.',
                ]);
            }

            $wasAlreadySubmitted = trim((string) ($lockedOrder->refund_account_number ?? '')) !== '';

            $lockedOrder->update([
                'refund_bank_name' => trim((string) $validated['refund_bank_name']),
                'refund_account_number' => trim((string) $validated['refund_account_number']),
                'refund_account_holder' => trim((string) $validated['refund_account_holder']),
                'refund_account_submitted_at' => now(),
            ]);

            $this->notificationService->notifyClientRefundAccountSubmitted($lockedOrder, $wasAlreadySubmitted);

            return $lockedOrder->fresh();
        });
    }

    public function advanceOrderAfterInvoicePaid(Invoice $invoice, Order $order): void
    {
        if ($invoice->invoice_type === 'dp') {
            if ($order->status === 'awaiting_dp') {
                $order->update(['status' => 'on_progress']);
            }

            if ($order->tracks()->count() === 0) {
                foreach (self::TRACK_STAGES as $stepOrder => $stageName) {
                    OrderTrack::create([
                        'order_id'   => $order->id,
                        'step_order' => $stepOrder,
                        'stage_name' => $stageName,
                        'status'     => 'pending',
                    ]);
                }
            }

            $this->notificationService->notifyUser(
                $order->client_id,
                'Pembayaran DP Terverifikasi',
                "Pembayaran DP untuk pesanan #{$order->order_number} ({$invoice->invoice_number}) telah diverifikasi. Dana aman di Escrow dan pengerjaan dimulai.",
                route('user.orders.show', ['order' => $order->id]),
                'user'
            );

            $this->notificationService->notifyUser(
                $order->artist_id,
                'DP Pesanan Masuk Escrow',
                "Client telah melunasi DP untuk pesanan #{$order->order_number}. Silakan mulai mengerjakan tahap Sketsa.",
                route('artist.orders.show', ['order' => $order->id]),
                'artist'
            );

            return;
        }

        if ($invoice->invoice_type === 'final') {
            if ($order->status === 'awaiting_final_payment') {
                $order->update(['status' => 'completed']);
            }

            $hasFinalPayout = Payout::where('order_id', $order->id)
                ->where('payout_stage', 'final')
                ->exists();

            if (! $hasFinalPayout) {
                $alreadyQueued = (float) Payout::where('order_id', $order->id)->sum('amount');
                $paidInvoicesTotal = (float) Invoice::where('order_id', $order->id)
                    ->where('status', 'paid')
                    ->sum('amount');
                $remainingPayout = $paidInvoicesTotal - $alreadyQueued;
                $payoutAmount = $remainingPayout > 0.01 ? $remainingPayout : (float) $invoice->amount;

                $finalPayout = Payout::create([
                    'artist_id'    => $order->artist_id,
                    'order_id'     => $order->id,
                    'payout_stage' => 'final',
                    'amount'       => $payoutAmount,
                    'status'       => 'pending',
                ]);

                $this->notificationService->notifyPayoutQueued($finalPayout, $order);
            }

            $this->notificationService->notifyUser(
                $order->client_id,
                'Pelunasan Selesai & Karya Siap Diunduh',
                "Pelunasan untuk pesanan #{$order->order_number} ({$invoice->invoice_number}) telah terverifikasi. Berkas karya final tanpa watermark kini tersedia.",
                route('user.completed.index'),
                'user'
            );

            $this->notificationService->notifyUser(
                $order->artist_id,
                'Pelunasan Client Masuk Antrean Payout',
                "Pesanan #{$order->order_number} telah dilunasi Client. Pencairan dana komisi penuh sedang diantrekan ke Administrator.",
                route('artist.payouts.index'),
                'artist'
            );

            return;
        }

        $this->notificationService->notifyUser(
            $order->client_id,
            'Pembayaran Add-on Terverifikasi',
            "Pembayaran invoice tambahan {$invoice->invoice_number} untuk pesanan #{$order->order_number} telah diverifikasi.",
            route('user.invoices.index'),
            'user'
        );

        $this->notificationService->notifyUser(
            $order->artist_id,
            'Invoice Tambahan Telah Dibayar',
            "Client telah melunasi invoice tambahan {$invoice->invoice_number} untuk pesanan #{$order->order_number}.",
            route('artist.orders.show', ['order' => $order->id]),
            'artist'
        );
    }

    public function getArtistOrdersData(User $artist, array $rawFilters = []): array
    {
        $rawFilter = $this->scalarParam($rawFilters, 'filter', 'all');
        $activeFilter = in_array($rawFilter, self::ARTIST_FILTER_KEYS, true) ? $rawFilter : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $statusCounts = Order::query()
            ->where('artist_id', $artist->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $countMap = [
            'all' => (int) $statusCounts->sum(),
            'pending_review' => (int) ($statusCounts['pending_review'] ?? 0),
            'awaiting_dp' => (int) ($statusCounts['awaiting_dp'] ?? 0),
            'in_progress' => (int) (($statusCounts['on_progress'] ?? 0) + ($statusCounts['review'] ?? 0) + ($statusCounts['revision'] ?? 0)),
            'awaiting_final_payment' => (int) ($statusCounts['awaiting_final_payment'] ?? 0),
            'completed' => (int) ($statusCounts['completed'] ?? 0),
            'closed' => (int) (($statusCounts['rejected'] ?? 0) + ($statusCounts['cancelled'] ?? 0) + ($statusCounts['refunded'] ?? 0)),
        ];

        $tabLabels = [
            'all' => 'Semua',
            'pending_review' => 'Perlu Konfirmasi',
            'awaiting_dp' => 'Menunggu DP',
            'in_progress' => 'Sedang Dikerjakan',
            'awaiting_final_payment' => 'Menunggu Pelunasan',
            'completed' => 'Selesai',
            'closed' => 'Ditolak / Batal',
        ];

        $filterTabs = [];
        foreach (self::ARTIST_FILTER_KEYS as $key) {
            $params = array_filter([
                'filter' => $key !== 'all' ? $key : null,
                'search' => $search !== '' ? $search : null,
            ], fn ($v) => $v !== null);

            $filterTabs[] = [
                'key' => $key,
                'label' => $tabLabels[$key],
                'count' => $countMap[$key],
                'active' => $activeFilter === $key,
                'url' => route('artist.orders.index', $params),
            ];
        }

        $query = Order::query()
            ->where('artist_id', $artist->id)
            ->with([
                'client:id,name,avatar_url',
                'commissionMenu:id,title,estimated_days,max_revision,dp_percentage',
                'addons' => fn ($q) => $q->orderBy('id'),
                'tracks' => fn ($q) => $q->orderBy('step_order'),
                'invoices' => fn ($q) => $q->orderBy('id'),
                'payouts:id,order_id,amount,status',
            ])
            ->withCount(['addons', 'references']);

        if ($activeFilter === 'pending_review') {
            $query->where('status', 'pending_review');
        } elseif ($activeFilter === 'awaiting_dp') {
            $query->where('status', 'awaiting_dp');
        } elseif ($activeFilter === 'in_progress') {
            $query->whereIn('status', ['on_progress', 'review', 'revision']);
        } elseif ($activeFilter === 'awaiting_final_payment') {
            $query->where('status', 'awaiting_final_payment');
        } elseif ($activeFilter === 'completed') {
            $query->where('status', 'completed');
        } elseif ($activeFilter === 'closed') {
            $query->whereIn('status', ['rejected', 'cancelled', 'refunded']);
        }

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
            $query->where(function (Builder $sub) use ($pattern) {
                $sub->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(concept_description) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('commissionMenu', fn (Builder $q) => $q->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('client', fn (Builder $q) => $q->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $orders = collect($paginator->items())
            ->map(fn (Order $order) => $this->formatArtistOrderCard($order))
            ->values()
            ->all();

        $filters = [
            'filter' => $activeFilter,
            'search' => $search,
        ];
        $hasActiveFilters = $activeFilter !== 'all' || $search !== '';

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

        $summary = [
            'pending_review_count' => $countMap['pending_review'],
            'awaiting_dp_count' => $countMap['awaiting_dp'],
            'in_progress_count' => $countMap['in_progress'],
            'total_orders_count' => $countMap['all'],
        ];

        return compact('filterTabs', 'filters', 'hasActiveFilters', 'orders', 'pagination', 'summary');
    }

    public function getArtistOrderDetailData(User $artist, Order $order): array
    {
        if ((int) $order->artist_id !== (int) $artist->id) {
            throw new AuthorizationException('Anda tidak berhak melihat detail pesanan ini.');
        }

        $order->load([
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
            'invoices.payments' => fn ($q) => $q->orderByDesc('id'),
            'chats' => fn ($q) => $q->orderBy('id'),
            'chats.sender:id,name,role,avatar_url',
            'review',
            'payouts:id,order_id,amount,status',
        ]);

        $statusMeta = $this->resolveArtistOrderStatusMeta($order->status);
        $clientName = $order->client?->name ?? 'Client Artsy';
        $dpPercentage = $this->resolveOrderDpPercentage($order);
        $canReview = $order->status === 'pending_review';
        $showTrackerCta = in_array($order->status, ['on_progress', 'review', 'revision'], true);
        $revisionSummary = $this->orderTrackerService->buildRevisionSummary($order);
        $canChat = in_array($order->status, OrderTrackerService::CHATTABLE_ORDER_STATUSES, true);

        $orderDetail = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_id' => $order->commission_menu_id,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'category_name' => $order->commissionMenu?->category?->name ?? 'Umum',
            'request_type' => $order->request_type,
            'request_type_label' => $order->request_type === 'instant' ? 'Order Instant' : 'Custom Request',
            'status' => $order->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'status_description' => $statusMeta['description'],
            'rejection_reason' => $order->rejection_reason,
            'admin_cancel_reason' => $order->admin_cancel_reason,
            'cancelled_at_label' => $order->cancelled_at
                ? $order->cancelled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
            'refund_amount' => $order->refund_amount !== null ? (int) round((float) $order->refund_amount) : 0,
            'refunded_at_label' => $order->refunded_at
                ? $order->refunded_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : null,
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
            'created_at_label' => $order->created_at
                ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-',
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'client_name' => $clientName,
            'client_initial' => mb_strtoupper(mb_substr($clientName, 0, 1, 'UTF-8'), 'UTF-8'),
            'client_avatar_url' => self::resolveSafeImageUrl($order->client?->avatar_url),
            'can_review' => $canReview,
            'show_tracker_cta' => $showTrackerCta,
            'can_chat' => $canChat,
            'chat_store_url' => route('orders.chats.store', ['order' => $order->id]),
            'accept_url' => route('artist.orders.accept', ['order' => $order->id]),
            'reject_url' => route('artist.orders.reject', ['order' => $order->id]),
            'tracker_url' => route('artist.tracker.index', ['order' => $order->id]),
            'index_url' => route('artist.orders.index'),
            'review' => $this->formatOrderReview($order->review),
        ];

        $addons = $this->formatOrderAddons($order);
        $references = $this->formatOrderReferences($order);
        $tracks = $this->orderTrackerService->formatDetailedTracksForOrder($order, 'artist');
        $invoices = $this->formatOrderInvoices($order);
        $dynamicInvoices = $this->orderTrackerService->formatDynamicInvoicesForOrder($order, 'artist');
        $chats = $this->orderTrackerService->formatChatsForOrder($order, $artist);

        return compact('orderDetail', 'addons', 'references', 'tracks', 'invoices', 'revisionSummary', 'dynamicInvoices', 'chats');
    }

    public function acceptOrderByArtist(User $artist, Order $order): Order
    {
        return DB::transaction(function () use ($artist, $order) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->artist_id !== (int) $artist->id) {
                throw new AuthorizationException('Anda tidak berhak menerima pesanan ini.');
            }

            if ($lockedOrder->status !== 'pending_review') {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini tidak sedang menunggu konfirmasi sehingga tidak dapat diterima.',
                ]);
            }

            $menu = CommissionMenu::query()
                ->whereKey($lockedOrder->commission_menu_id)
                ->first();

            $deadlineAt = $menu
                ? now()->addDays(max(1, (int) $menu->estimated_days))
                : $lockedOrder->deadline_at;

            $lockedOrder->update([
                'status' => 'awaiting_dp',
                'deadline_at' => $deadlineAt,
            ]);

            $existingDpInvoice = $lockedOrder->invoices()
                ->where('invoice_type', 'dp')
                ->whereIn('status', ['unpaid', 'paid'])
                ->first();

            if ($existingDpInvoice) {
                $dpInvoice = $existingDpInvoice;
                $dpPercentage = $this->resolveOrderDpPercentage($lockedOrder);
            } else {
                $issued = $this->createDpInvoiceForOrder($lockedOrder, $menu);
                $dpInvoice = $issued['invoice'];
                $dpPercentage = $issued['dp_percentage'];
            }

            $this->notificationService->notifyOrderAccepted($lockedOrder, $dpInvoice, $dpPercentage);

            return $lockedOrder;
        });
    }

    public function rejectOrderByArtist(User $artist, Order $order, string $rejectionReason): Order
    {
        return DB::transaction(function () use ($artist, $order, $rejectionReason) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedOrder->artist_id !== (int) $artist->id) {
                throw new AuthorizationException('Anda tidak berhak menolak pesanan ini.');
            }

            $hasPaidInvoice = $lockedOrder->invoices()->where('status', 'paid')->exists();

            if ($lockedOrder->status !== 'pending_review' || $hasPaidInvoice) {
                throw ValidationException::withMessages([
                    'order' => 'Hanya pesanan yang sedang menunggu konfirmasi yang dapat ditolak.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'rejected',
                'rejection_reason' => trim($rejectionReason),
            ]);

            $lockedOrder->invoices()->where('status', 'unpaid')->update(['status' => 'cancelled']);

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

            $this->notificationService->notifyOrderRejected($lockedOrder);

            return $lockedOrder;
        });
    }

    public function serveOrderReference(User $viewer, Order $order, OrderReference $reference): BinaryFileResponse
    {
        $isParticipant = $viewer->role === 'admin'
            || (int) $viewer->id === (int) $order->client_id
            || (int) $viewer->id === (int) $order->artist_id;

        if (! $isParticipant) {
            throw new AuthorizationException('Anda tidak berhak mengakses berkas referensi pesanan ini.');
        }

        if ((int) $reference->order_id !== (int) $order->id) {
            abort(404);
        }

        $relativePath = (string) $reference->file_url;
        if (! $this->isValidPrivateReferencePath($relativePath, (int) $order->id)) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($relativePath)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($relativePath), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function formatClientOrderCard(Order $order): array
    {
        $artistName = $order->artist?->name ?? 'Artist Artsy';
        $statusMeta = $this->resolveOrderStatusMeta($order->status);
        $hasUnpaidInvoice = $order->invoices->contains(
            fn (Invoice $inv) => in_array($inv->invoice_type, ['dp', 'final'], true) && $inv->status === 'unpaid'
        );

        $paidTotal = (float) $order->invoices->where('status', 'paid')->sum('amount');
        $processedPayoutTotal = (float) $order->payouts->where('status', 'processed')->sum('amount');
        $refundableAmount = max(0.0, round($paidTotal - $processedPayoutTotal, 2));
        $hasCompleteRefundAccount = trim((string) ($order->refund_bank_name ?? '')) !== ''
            && trim((string) ($order->refund_account_number ?? '')) !== ''
            && trim((string) ($order->refund_account_holder ?? '')) !== '';
        $canSubmitRefundAccount = $order->status === 'cancelled'
            && $order->refunded_at === null
            && $refundableAmount > 0.009;
        $needsRefundAccount = $canSubmitRefundAccount && ! $hasCompleteRefundAccount;

        $cancelledNotice = null;
        if ($order->status === 'cancelled') {
            $refundableLabel = number_format((int) round($refundableAmount), 0, ',', '.');
            if ($needsRefundAccount) {
                $cancelledNotice = "Pesanan dibatalkan Administrator. Lengkapi rekening tujuan refund di detail pesanan agar dana Escrow Rp {$refundableLabel} dapat dikembalikan.";
            } elseif ($canSubmitRefundAccount && $hasCompleteRefundAccount) {
                $cancelledNotice = "Rekening tujuan refund sudah terkirim. Menunggu Administrator memproses pengembalian dana Rp {$refundableLabel}.";
            } elseif ($order->admin_cancel_reason) {
                $cancelledNotice = 'Dibatalkan Administrator: ' . $order->admin_cancel_reason;
            }
        }

        $notice = match ($order->status) {
            'pending_review' => 'Menunggu konfirmasi artist sebelum invoice DP diterbitkan.',
            'awaiting_dp' => 'Invoice DP sudah terbit. Selesaikan pembayaran DP agar pengerjaan dimulai.',
            'awaiting_final_payment' => 'Karya akhir telah disetujui. Silakan lunasi sisa tagihan untuk mengunduh file bersih.',
            'rejected' => $order->rejection_reason ? 'Alasan penolakan: ' . $order->rejection_reason : 'Permintaan ditolak oleh artist.',
            'cancelled' => $cancelledNotice,
            'refunded' => $order->refund_amount > 0
                ? 'Dana Escrow sebesar Rp ' . number_format((int) round((float) $order->refund_amount), 0, ',', '.') . ' telah dikembalikan (refund) oleh Administrator.'
                : null,
            default => null,
        };

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'concept_excerpt' => Str::limit((string) $order->concept_description, 160),
            'artist_name' => $artistName,
            'artist_initial' => mb_strtoupper(mb_substr($artistName, 0, 1, 'UTF-8'), 'UTF-8'),
            'artist_avatar_url' => self::resolveSafeImageUrl($order->artist?->avatar_url),
            'request_type_label' => $order->request_type === 'instant' ? 'Instant' : 'Custom',
            'status' => $order->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'needs_attention' => in_array($order->status, ['awaiting_dp', 'review', 'awaiting_final_payment'], true) || $needsRefundAccount,
            'can_submit_refund_account' => $canSubmitRefundAccount,
            'needs_refund_account' => $needsRefundAccount,
            'has_refund_account' => $hasCompleteRefundAccount,
            'refund_account_section_url' => route('user.orders.show', ['order' => $order->id]) . '#refund-account-section',
            'total_amount' => (int) round((float) $order->total_amount),
            'dp_amount' => (int) round((float) $order->dp_amount),
            'addons_count' => (int) ($order->addons_count ?? 0),
            'references_count' => (int) ($order->references_count ?? 0),
            'created_at_label' => $order->created_at
                ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'tracks' => $this->formatOrderTracks($order),
            'notice' => $notice,
            'has_unpaid_invoice' => $hasUnpaidInvoice,
            'detail_url' => route('user.orders.show', ['order' => $order->id]),
            'invoices_url' => route('user.invoices.index', ['search' => $order->order_number]),
        ];
    }

    private function formatArtistOrderCard(Order $order): array
    {
        $clientName = $order->client?->name ?? 'Client Artsy';
        $statusMeta = $this->resolveArtistOrderStatusMeta($order->status);

        $notice = match ($order->status) {
            'pending_review' => 'Menunggu konfirmasi Anda. Klik Tinjau & Konfirmasi untuk menerima atau menolak request.',
            'awaiting_dp' => 'Pesanan diterima dan invoice DP sudah terbit. Menunggu pembayaran DP dari client.',
            'awaiting_final_payment' => 'Rendering disetujui client. Menunggu pelunasan akhir sebelum karya final diserahkan.',
            'rejected' => $order->rejection_reason ? 'Alasan penolakan: ' . $order->rejection_reason : 'Anda menolak permintaan komisi ini.',
            'cancelled' => $order->admin_cancel_reason
                ? 'Dibatalkan Administrator: ' . $order->admin_cancel_reason
                : 'Pesanan dibatalkan oleh client sebelum pembayaran DP.',
            'refunded' => 'Dana Escrow pesanan ini telah dikembalikan (refund) kepada client oleh Administrator.',
            default => null,
        };

        $addonTags = $order->addons
            ->map(fn (OrderAddon $addon) => [
                'title' => $addon->title,
                'qty' => max(1, (int) $addon->qty),
            ])
            ->values()
            ->all();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'menu_title' => $order->commissionMenu?->title ?? 'Paket Komisi',
            'concept_excerpt' => Str::limit((string) $order->concept_description, 160),
            'character_count' => (int) $order->character_count,
            'client_name' => $clientName,
            'client_initial' => mb_strtoupper(mb_substr($clientName, 0, 1, 'UTF-8'), 'UTF-8'),
            'client_avatar_url' => self::resolveSafeImageUrl($order->client?->avatar_url),
            'request_type_label' => $order->request_type === 'instant' ? 'Instant' : 'Custom',
            'status' => $order->status,
            'status_label' => $statusMeta['label'],
            'status_tone' => $statusMeta['tone'],
            'can_review' => $order->status === 'pending_review',
            'show_tracker_cta' => in_array($order->status, ['on_progress', 'review', 'revision'], true),
            'needs_attention' => in_array($order->status, ['pending_review', 'revision'], true),
            'total_amount' => (int) round((float) $order->total_amount),
            'dp_amount' => (int) round((float) $order->dp_amount),
            'dp_percentage' => $this->resolveOrderDpPercentage($order),
            'addons_count' => (int) ($order->addons_count ?? 0),
            'addon_tags' => $addonTags,
            'references_count' => (int) ($order->references_count ?? 0),
            'created_at_label' => $order->created_at
                ? $order->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'deadline_label' => $order->deadline_at
                ? $order->deadline_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
            'tracks' => $this->formatOrderTracks($order),
            'notice' => $notice,
            'detail_url' => route('artist.orders.show', ['order' => $order->id]),
            'tracker_url' => route('artist.tracker.index', ['order' => $order->id]),
        ];
    }

    private function formatOrderAddons(Order $order): array
    {
        return $order->addons
            ->map(function (OrderAddon $addon) {
                $price = (int) round((float) $addon->price);
                $qty = max(1, (int) $addon->qty);

                return [
                    'title' => $addon->title,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $price * $qty,
                ];
            })
            ->values()
            ->all();
    }

    private function formatOrderReferences(Order $order): array
    {
        return $order->references
            ->map(function (OrderReference $ref) use ($order) {
                if ($this->isValidPrivateReferencePath((string) $ref->file_url, (int) $order->id)) {
                    $url = route('orders.references.show', ['order' => $order->id, 'reference' => $ref->id]);
                } else {
                    $url = self::resolveSafeImageUrl($ref->file_url);
                }

                return $url ? [
                    'id' => $ref->id,
                    'url' => $url,
                ] : null;
            })
            ->filter()
            ->values()
            ->map(fn (array $ref, int $index) => [
                'id' => $ref['id'],
                'url' => $ref['url'],
                'label' => 'Referensi #' . ($index + 1),
            ])
            ->all();
    }

    private function formatOrderInvoices(Order $order): array
    {
        return $order->invoices
            ->map(function (Invoice $invoice) {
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

                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'type' => $invoice->invoice_type,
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
                    'approved_at_label' => $invoice->approved_at
                        ? $invoice->approved_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                        : null,
                    'items' => $invoice->items->map(fn (InvoiceItem $item) => [
                        'name' => $item->item_name,
                        'qty' => (int) $item->qty,
                        'price' => (int) round((float) $item->price),
                        'subtotal' => (int) round((float) $item->subtotal),
                    ])->values()->all(),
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
        $dynamicAddonsSum = $order->relationLoaded('addons')
            ? (float) $order->addons
                ->whereNull('addon_id')
                ->sum(fn (OrderAddon $a) => max(1, (int) $a->qty) * (float) $a->price)
            : (float) $order->addons()
                ->whereNull('addon_id')
                ->selectRaw('COALESCE(SUM(qty * price), 0) as agg')
                ->value('agg');

        $originalTotal = (float) $order->total_amount - $dynamicAddonsSum;

        if ($originalTotal > 0) {
            return (int) round(((float) $order->dp_amount / $originalTotal) * 100);
        }

        $order->loadMissing('commissionMenu:id,dp_percentage');
        if ($order->commissionMenu) {
            return (int) round((float) $order->commissionMenu->dp_percentage);
        }

        return 50;
    }

    private function createDpInvoiceForOrder(Order $order, ?CommissionMenu $menu = null): array
    {
        $menuTitle = $menu?->title ?? $order->commissionMenu?->title ?? 'Paket Komisi';
        $dpPercentage = $this->resolveOrderDpPercentage($order);
        $dpAmount = (int) round((float) $order->dp_amount);

        $invoice = Invoice::create([
            'invoice_number' => $this->generateUniqueInvoiceNumber($order->order_number, 'DP'),
            'order_id' => $order->id,
            'invoice_type' => 'dp',
            'amount' => $dpAmount,
            'status' => 'unpaid',
            'due_date' => now()->addDays(2),
            'paid_at' => null,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'item_name' => Str::limit("DP {$dpPercentage}% - {$menuTitle}", 255, ''),
            'qty' => 1,
            'price' => $dpAmount,
            'subtotal' => $dpAmount,
        ]);

        return [
            'invoice' => $invoice,
            'dp_percentage' => $dpPercentage,
        ];
    }

    private function formatOrderTracks(Order $order): array
    {
        $byStep = $order->tracks->keyBy('step_order');
        $result = [];

        foreach (self::TRACK_STAGES as $stepOrder => $defaultName) {
            $track = $byStep->get($stepOrder);
            $status = $track?->status ?? 'pending';

            $stateMap = match ($status) {
                'approved', 'completed' => ['label' => 'Disetujui', 'tone' => 'emerald'],
                'review' => ['label' => 'Perlu Tinjauan', 'tone' => 'amber'],
                'revision' => ['label' => 'Dalam Revisi', 'tone' => 'sky'],
                default => ['label' => 'Menunggu', 'tone' => 'stone'],
            };

            $result[] = [
                'step' => $stepOrder,
                'name' => $track?->stage_name ?? $defaultName,
                'status' => $status,
                'status_label' => $stateMap['label'],
                'tone' => $stateMap['tone'],
                'notes' => $track?->notes,
            ];
        }

        return $result;
    }

    private function resolveOrderStatusMeta(string $status): array
    {
        return self::ORDER_STATUS_META[$status] ?? [
            'label' => ucfirst(str_replace('_', ' ', $status)),
            'tone' => 'stone',
            'description' => '',
        ];
    }

    private function resolveArtistOrderStatusMeta(string $status): array
    {
        return self::ARTIST_ORDER_STATUS_META[$status] ?? [
            'label' => ucfirst(str_replace('_', ' ', $status)),
            'tone' => 'stone',
            'description' => '',
        ];
    }

    private function generateUniqueOrderNumber(): string
    {
        $datePrefix = now('Asia/Jakarta')->format('Ymd');

        do {
            $candidate = 'ORD-' . $datePrefix . '-' . strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }

    private function generateUniqueInvoiceNumber(string $orderNumber, string $suffix): string
    {
        $base = 'INV-' . $orderNumber . '-' . strtoupper($suffix);
        $candidate = $base;
        $counter = 1;

        while (Invoice::query()->where('invoice_number', $candidate)->exists()) {
            $counter++;
            $candidate = $base . '-' . $counter;
        }

        return $candidate;
    }

    private function isValidPrivateReferencePath(string $path, int $orderId): bool
    {
        return (bool) preg_match(
            '#^order-references/' . $orderId . '/[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$#i',
            $path
        );
    }
}
