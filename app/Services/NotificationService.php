<?php

namespace App\Services;

use App\Models\ArtistReport;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class NotificationService
{
    public const ALLOWED_FILTERS = ['all', 'unread'];

    private const FORBIDDEN_PREFIXES_BY_ROLE = [
        'admin'  => ['/artist', '/user', '/register/artist', '/profile/katalog', '/profile/portofolio'],
        'artist' => ['/admin', '/user', '/register/artist'],
        'user'   => ['/admin', '/artist', '/profile/katalog', '/profile/portofolio'],
    ];

    public function scopedQueryForUser(User $user): Builder
    {
        $query = Notification::query()->where('user_id', $user->id);
        $forbiddenPrefixes = self::FORBIDDEN_PREFIXES_BY_ROLE[$user->role] ?? self::FORBIDDEN_PREFIXES_BY_ROLE['user'];
        $allowRegisterArtist = !in_array('/register/artist', $forbiddenPrefixes, true);

        foreach ($forbiddenPrefixes as $prefix) {
            $query->where(function (Builder $q) use ($prefix, $allowRegisterArtist) {
                $applyForbidden = function (Builder $sub) use ($prefix): void {
                    $sub->whereRaw("LOWER(COALESCE(link_url, '')) NOT LIKE ?", ['%' . $prefix])
                        ->whereRaw("LOWER(COALESCE(link_url, '')) NOT LIKE ?", ['%' . $prefix . '/%'])
                        ->whereRaw("LOWER(COALESCE(link_url, '')) NOT LIKE ?", ['%' . $prefix . '?%'])
                        ->whereRaw("LOWER(COALESCE(link_url, '')) NOT LIKE ?", ['%' . $prefix . '#%']);
                };

                if ($allowRegisterArtist && $prefix === '/artist') {
                    $q->whereRaw("LOWER(COALESCE(link_url, '')) LIKE '/register/artist%'")
                        ->orWhereRaw("LOWER(COALESCE(link_url, '')) LIKE '%/register/artist'")
                        ->orWhereRaw("LOWER(COALESCE(link_url, '')) LIKE '%/register/artist?%'")
                        ->orWhereRaw("LOWER(COALESCE(link_url, '')) LIKE '%/register/artist#%'")
                        ->orWhere($applyForbidden);
                } else {
                    $applyForbidden($q);
                }
            });
        }

        return $query;
    }

    public function isAccessibleToUser(Notification $notification, User $user): bool
    {
        if ((int) $notification->user_id !== (int) $user->id) {
            return false;
        }

        $linkUrl = trim((string) $notification->link_url);
        if ($linkUrl === '') {
            return true;
        }

        $path = strtolower((string) parse_url($linkUrl, PHP_URL_PATH));
        if ($path === '') {
            return true;
        }

        $forbiddenPrefixes = self::FORBIDDEN_PREFIXES_BY_ROLE[$user->role] ?? self::FORBIDDEN_PREFIXES_BY_ROLE['user'];

        foreach ($forbiddenPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return false;
            }
        }

        return true;
    }

    public function resolveSafeRedirectUrl(?string $linkUrl, string $currentHost): ?string
    {
        $trimmed = trim((string) $linkUrl);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(javascript|data|vbscript):/i', $trimmed)) {
            return route('dashboard', absolute: false);
        }

        if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//')) {
            return $trimmed;
        }

        if (preg_match('#^https?://#i', $trimmed) && filter_var($trimmed, FILTER_VALIDATE_URL) !== false) {
            $parts = parse_url($trimmed);
            $targetHost = strtolower((string) ($parts['host'] ?? ''));
            $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
            $allowedHosts = array_filter([$appHost, strtolower($currentHost)]);

            if ($targetHost !== '' && in_array($targetHost, $allowedHosts, true)) {
                $path = (string) ($parts['path'] ?? '/');
                if ($path === '' || !str_starts_with($path, '/')) {
                    $path = '/' . $path;
                }
                if (str_starts_with($path, '//')) {
                    return route('dashboard', absolute: false);
                }

                $relative = $path;
                if (isset($parts['query']) && $parts['query'] !== '') {
                    $relative .= '?' . $parts['query'];
                }
                if (isset($parts['fragment']) && $parts['fragment'] !== '') {
                    $relative .= '#' . $parts['fragment'];
                }

                return $relative;
            }
        }

        return route('dashboard', absolute: false);
    }

    public function getUnreadCountForUser(User $user): int
    {
        return $this->scopedQueryForUser($user)
            ->where('is_read', false)
            ->count();
    }

    public function getHeaderNotificationsForUser(User $user, int $limit = 8): EloquentCollection
    {
        return $this->scopedQueryForUser($user)
            ->latest('id')
            ->take($limit)
            ->get();
    }

    public function getPaginatedForUser(User $user, string $filter = 'all', int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->scopedQueryForUser($user);

        if ($filter === 'unread') {
            $query->where('is_read', false);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    public function markAsRead(Notification $notification, User $user): Notification
    {
        if (!$this->isAccessibleToUser($notification, $user)) {
            throw new AuthorizationException('Anda tidak berhak mengakses notifikasi ini.');
        }

        if (!$notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return $notification->fresh();
    }

    public function markAllAsRead(User $user): int
    {
        return $this->scopedQueryForUser($user)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function resolveCategoryMeta(Notification $notification): array
    {
        $haystack = strtolower($notification->title . ' ' . ($notification->link_url ?? ''));

        if (str_contains($haystack, 'artist') && (str_contains($haystack, 'pengajuan') || str_contains($haystack, 'applications'))) {
            return [
                'icon'  => 'fa-id-card-clip',
                'bg'    => 'bg-pastel-100 text-amber-900 border-pastel-300',
                'label' => 'Verifikasi Artist',
            ];
        }

        if (str_contains($haystack, 'payout') || str_contains($haystack, 'pencairan')) {
            return [
                'icon'  => 'fa-money-bill-transfer',
                'bg'    => 'bg-sky-50 text-sky-800 border-sky-200',
                'label' => 'Pencairan Dana',
            ];
        }

        if (str_contains($haystack, 'revisi') || str_contains($haystack, 'draf') || str_contains($haystack, 'rendering') || str_contains($haystack, 'tracker')) {
            return [
                'icon'  => 'fa-stamp',
                'bg'    => 'bg-pastel-100 text-amber-900 border-pastel-300',
                'label' => 'Progres Karya',
            ];
        }

        if (str_contains($haystack, 'pesan') || str_contains($haystack, 'chat')) {
            return [
                'icon'  => 'fa-comments',
                'bg'    => 'bg-sky-50 text-sky-800 border-sky-200',
                'label' => 'Diskusi Pesanan',
            ];
        }

        if (str_contains($haystack, 'refund') || str_contains($haystack, 'pengembalian')) {
            return [
                'icon'  => 'fa-rotate-left',
                'bg'    => 'bg-sky-50 text-sky-800 border-sky-200',
                'label' => 'Pengembalian Dana',
            ];
        }

        if (str_contains($haystack, 'pembayaran') || preg_match('/\bdp\b/', $haystack) || str_contains($haystack, 'pelunasan') || str_contains($haystack, 'invoice') || str_contains($haystack, 'add-on')) {
            return [
                'icon'  => 'fa-file-invoice-dollar',
                'bg'    => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'label' => 'Transaksi',
            ];
        }

        if (str_contains($haystack, 'sengketa') || str_contains($haystack, 'laporan') || str_contains($haystack, 'reports')) {
            return [
                'icon'  => 'fa-triangle-exclamation',
                'bg'    => 'bg-red-50 text-red-800 border-red-200',
                'label' => 'Laporan Sengketa',
            ];
        }

        if (str_contains($haystack, 'ulasan') || str_contains($haystack, 'rating')) {
            return [
                'icon'  => 'fa-star',
                'bg'    => 'bg-pastel-100 text-amber-900 border-pastel-300',
                'label' => 'Ulasan Client',
            ];
        }

        if (str_contains($haystack, 'order') || str_contains($haystack, 'pesanan')) {
            return [
                'icon'  => 'fa-palette',
                'bg'    => 'bg-pastel-100 text-amber-900 border-pastel-300',
                'label' => 'Pesanan',
            ];
        }

        if (str_contains($haystack, 'blokir') || str_contains($haystack, 'role') || str_contains($haystack, 'akun')) {
            return [
                'icon'  => 'fa-shield-halved',
                'bg'    => 'bg-stone-100 text-slate-dark border-stone-200',
                'label' => 'Keamanan Akun',
            ];
        }

        return [
            'icon'  => 'fa-bell',
            'bg'    => 'bg-pastel-100 text-amber-900 border-pastel-300',
            'label' => 'Sistem',
        ];
    }

    public function notifyUser(
        User|int $recipient,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?string $expectedRole = null
    ): ?Notification {
        $user = $recipient instanceof User ? $recipient : User::find($recipient);

        if (!$user) {
            return null;
        }

        if ($expectedRole !== null && $user->role !== $expectedRole) {
            return null;
        }

        return Notification::create([
            'user_id'  => $user->id,
            'title'    => $title,
            'message'  => $message,
            'link_url' => $linkUrl,
            'is_read'  => false,
        ]);
    }

    public function notifyAdmins(
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?int $excludeUserId = null
    ): int {
        $query = User::query()
            ->where('role', 'admin')
            ->where('is_blocked', false);

        if ($excludeUserId !== null) {
            $query->where('id', '!=', $excludeUserId);
        }

        $admins = $query->get(['id']);

        foreach ($admins as $admin) {
            Notification::create([
                'user_id'  => $admin->id,
                'title'    => $title,
                'message'  => $message,
                'link_url' => $linkUrl,
                'is_read'  => false,
            ]);
        }

        return $admins->count();
    }

    public function notifyNewArtistApplication(User $applicant, bool $isReapplication = false): int
    {
        $title = $isReapplication ? 'Pengajuan Ulang Artist Baru' : 'Pengajuan Artist Baru';
        $message = $isReapplication
            ? "{$applicant->name} ({$applicant->email}) mengajukan ulang pendaftaran menjadi Artist. Silakan tinjau berkas dan portofolio terbarunya."
            : "{$applicant->name} ({$applicant->email}) mendaftar menjadi Artist dan menunggu verifikasi admin.";

        return $this->notifyAdmins(
            $title,
            $message,
            route('admin.applications.index', [
                'status' => 'pending',
                'search' => $applicant->email,
            ]),
            $applicant->id
        );
    }

    public function notifyNewOrder(Order $order): void
    {
        if ($order->request_type === 'instant') {
            $this->notifyUser(
                $order->artist_id,
                'Pesanan Instant Baru Masuk',
                "Pesanan instant #{$order->order_number} dibuat oleh Client dan sedang menunggu pembayaran DP.",
                route('artist.orders.show', ['order' => $order->id]),
                'artist'
            );

            $order->loadMissing('commissionMenu:id,dp_percentage');
            $dpPercentage = $order->commissionMenu
                ? (int) round((float) $order->commissionMenu->dp_percentage)
                : ((float) $order->total_amount > 0
                    ? (int) round(((float) $order->dp_amount / (float) $order->total_amount) * 100)
                    : 50);

            $this->notifyUser(
                $order->client_id,
                'Pesanan Instant Diterima',
                "Pesanan #{$order->order_number} otomatis diterima. Silakan selesaikan pembayaran DP {$dpPercentage}% agar pengerjaan segera dimulai.",
                route('user.invoices.index'),
                'user'
            );

            return;
        }

        $this->notifyUser(
            $order->artist_id,
            'Request Komisi Baru Masuk',
            "Client mengajukan permintaan komisi baru (#{$order->order_number}). Silakan tinjau dan konfirmasi pesanan.",
            route('artist.orders.show', ['order' => $order->id]),
            'artist'
        );
    }

    public function notifyOrderAccepted(Order $order, Invoice $dpInvoice, int $dpPercentage): void
    {
        $amountLabel = number_format((float) $dpInvoice->amount, 0, ',', '.');

        $this->notifyUser(
            $order->client_id,
            'Pesanan Diterima Artist',
            "Artist menerima permintaan komisi #{$order->order_number}. Invoice DP {$dpPercentage}% ({$dpInvoice->invoice_number}) sebesar Rp {$amountLabel} telah diterbitkan. Silakan selesaikan pembayaran DP agar pengerjaan dimulai.",
            route('user.orders.show', ['order' => $order->id]),
            'user'
        );
    }

    public function notifyOrderRejected(Order $order): void
    {
        $cleanReason = rtrim(trim((string) $order->rejection_reason), '.');
        if ($cleanReason === '') {
            $cleanReason = 'Tidak memenuhi kriteria paket komisi';
        }

        $this->notifyUser(
            $order->client_id,
            'Permintaan Komisi Ditolak',
            "Permintaan komisi #{$order->order_number} ditolak oleh artist. Alasan: {$cleanReason}.",
            route('user.orders.show', ['order' => $order->id]),
            'user'
        );
    }

    public function notifyPayoutQueued(Payout $payout, Order $order): int
    {
        $isLegacyDp = $payout->payout_stage === 'dp';
        $amountLabel = 'Rp ' . number_format((float) $payout->amount, 0, ',', '.');

        return $this->notifyAdmins(
            $isLegacyDp ? 'Antrean Payout DP Siap Diproses' : 'Antrean Payout Komisi Siap Diproses',
            $isLegacyDp
                ? "Pencairan dana DP sebesar {$amountLabel} untuk pesanan #{$order->order_number} siap ditransfer ke rekening Artist."
                : "Pencairan dana komisi penuh sebesar {$amountLabel} untuk pesanan #{$order->order_number} siap ditransfer ke rekening Artist.",
            route('admin.payouts.index')
        );
    }

    public function notifyPayoutProcessed(Payout $payout, Order $order): ?Notification
    {
        $isLegacyDp = $payout->payout_stage === 'dp';
        $amountLabel = 'Rp ' . number_format((float) $payout->amount, 0, ',', '.');

        return $this->notifyUser(
            $payout->artist_id,
            $isLegacyDp ? 'Payout DP Telah Ditransfer' : 'Payout Komisi Telah Ditransfer',
            $isLegacyDp
                ? "Dana DP sebesar {$amountLabel} untuk pesanan #{$order->order_number} telah diproses dan ditransfer oleh admin."
                : "Dana komisi penuh sebesar {$amountLabel} untuk pesanan #{$order->order_number} telah diproses dan ditransfer oleh admin.",
            route('artist.payouts.index'),
            'artist'
        );
    }

    public function notifyNewArtistReport(ArtistReport $report, ?Order $order = null, int $uniqueReportersCount = 1): int
    {
        $report->loadMissing('artist:id,name,is_blocked');
        $orderInfo = $order ? " pada pesanan #{$order->order_number}" : '';
        $artistName = $report->artist?->name ?? "Artist #{$report->artist_id}";
        $isArtistBlocked = (bool) ($report->artist?->is_blocked ?? false);

        if ($uniqueReportersCount > ArtistReportService::HIGH_RISK_UNIQUE_REPORTERS_THRESHOLD && ! $isArtistBlocked) {
            return $this->notifyAdmins(
                'Peringatan: Artist Dilaporkan > 3 Pembeli Berbeda',
                "{$artistName} telah dilaporkan oleh {$uniqueReportersCount} pembeli berbeda{$orderInfo} (alasan terbaru: {$report->reason}). Segera audit dan pertimbangkan pemblokiran akun.",
                route('admin.reports.index', ['status' => 'high_risk'])
            );
        }

        return $this->notifyAdmins(
            'Laporan Sengketa Baru Masuk',
            "Terdapat laporan baru terhadap {$artistName}{$orderInfo} dengan alasan: {$report->reason}. Segera tinjau di menu Laporan Sengketa.",
            route('admin.reports.index')
        );
    }

    public function notifyReportStatusUpdated(ArtistReport $report, bool $artistBlockedNow = false): void
    {
        $report->loadMissing('artist:id,is_blocked');
        $reportCode = 'RPT-' . str_pad((string) $report->id, 4, '0', STR_PAD_LEFT);
        $cleanNotes = trim((string) ($report->admin_notes ?? ''));
        $notesSuffix = $cleanNotes !== '' ? " Catatan Admin: {$cleanNotes}" : '';

        if ($report->status === 'investigating') {
            $this->notifyUser(
                $report->reporter_id,
                'Laporan Sengketa Sedang Diinvestigasi',
                "Laporan {$reportCode} sedang ditinjau dan diinvestigasi oleh Administrator.{$notesSuffix}",
                route('user.reports.index'),
                'user'
            );

            return;
        }

        if ($report->status === 'resolved') {
            $blockClause = $artistBlockedNow ? ' Akun Artist terkait telah diblokir.' : '';
            $this->notifyUser(
                $report->reporter_id,
                'Laporan Sengketa Selesai Ditindaklanjuti',
                "Laporan {$reportCode} dinyatakan terbukti dan selesai ditindaklanjuti.{$blockClause}{$notesSuffix}",
                route('user.reports.index'),
                'user'
            );

            $isArtistBlocked = (bool) ($report->artist?->is_blocked ?? false);
            if (! $artistBlockedNow && ! $isArtistBlocked) {
                $this->notifyUser(
                    $report->artist_id,
                    'Peringatan Pelanggaran dari Administrator',
                    "Administrator menindaklanjuti laporan sengketa terkait layanan Anda ({$reportCode}).{$notesSuffix} Harap patuhi ketentuan platform Artsy ID.",
                    route('dashboard'),
                    'artist'
                );
            }

            return;
        }

        if ($report->status === 'dismissed') {
            $this->notifyUser(
                $report->reporter_id,
                'Laporan Sengketa Ditutup',
                "Laporan {$reportCode} ditutup setelah peninjauan Administrator.{$notesSuffix}",
                route('user.reports.index'),
                'user'
            );
        }
    }

    public function notifyReviewSubmitted(Review $review, Order $order): ?Notification
    {
        $rating = max(1, min(5, (int) $review->rating));
        $tipAmount = (float) ($review->tip_amount ?? 0);
        $tipClause = $tipAmount > 0
            ? ' beserta apresiasi tip sebesar Rp ' . number_format($tipAmount, 0, ',', '.')
            : '';

        return $this->notifyUser(
            $order->artist_id,
            'Ulasan & Rating Baru dari Client',
            "Client memberikan rating {$rating}/5 untuk pesanan #{$order->order_number}{$tipClause}.",
            route('artist.orders.show', ['order' => $order->id]),
            'artist'
        );
    }

    public function notifyOrderCancelledByAdmin(Order $order, bool $needsRefund): void
    {
        $cleanReason = rtrim(trim((string) $order->admin_cancel_reason), '.');
        if ($cleanReason === '') {
            $cleanReason = 'Dibatalkan oleh administrator sesuai hasil tinjauan sengketa atau batas waktu';
        }

        $clientMessage = $needsRefund
            ? "Pesanan #{$order->order_number} dibatalkan oleh Administrator. Alasan: {$cleanReason}. Silakan isi rekening bank / e-wallet tujuan pengembalian dana (refund) pada halaman detail pesanan."
            : "Pesanan #{$order->order_number} dibatalkan oleh Administrator. Alasan: {$cleanReason}.";

        $this->notifyUser(
            $order->client_id,
            'Pesanan Dibatalkan Administrator',
            $clientMessage,
            route('user.orders.show', ['order' => $order->id]),
            'user'
        );

        $this->notifyUser(
            $order->artist_id,
            'Pesanan Dibatalkan Administrator',
            "Pesanan #{$order->order_number} dihentikan dan dibatalkan oleh Administrator. Alasan: {$cleanReason}.",
            route('artist.orders.show', ['order' => $order->id]),
            'artist'
        );
    }

    public function notifyOrderRefundedByAdmin(Order $order): void
    {
        $amountLabel = 'Rp ' . number_format((float) ($order->refund_amount ?? 0), 0, ',', '.');

        $this->notifyUser(
            $order->client_id,
            'Pengembalian Dana (Refund) Diproses',
            "Dana Escrow sebesar {$amountLabel} untuk pesanan #{$order->order_number} telah ditransfer kembali oleh Administrator. Anda dapat melihat bukti transfer di detail pesanan.",
            route('user.orders.show', ['order' => $order->id]),
            'user'
        );

        $this->notifyUser(
            $order->artist_id,
            'Refund Pesanan Selesai Diproses',
            "Dana untuk pesanan #{$order->order_number} telah dikembalikan kepada Client sebesar {$amountLabel} oleh Administrator.",
            route('artist.orders.show', ['order' => $order->id]),
            'artist'
        );
    }

    public function notifyClientRefundAccountSubmitted(Order $order, bool $isUpdate = false): int
    {
        $title = $isUpdate
            ? 'Client Memperbarui Rekening Tujuan Refund'
            : 'Client Mengirim Rekening Tujuan Refund';

        $accountSummary = "{$order->refund_bank_name} · {$order->refund_account_number} a.n {$order->refund_account_holder}";

        return $this->notifyAdmins(
            $title,
            "Client melampirkan rekening tujuan refund ({$accountSummary}) untuk pesanan #{$order->order_number}. Silakan transfer dan unggah bukti refund.",
            route('admin.orders.show', ['order' => $order->id])
        );
    }
}
