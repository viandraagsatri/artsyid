<?php

namespace App\Services;

use App\Models\ArtistApplication;
use App\Models\ArtistReport;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AdminDashboardService
{
    public function getMetrics(): array
    {
        $latestStatusSql = '(SELECT status FROM artist_applications WHERE artist_applications.user_id = users.id ORDER BY id DESC LIMIT 1)';

        $pendingApplicationsCount = User::whereHas('artistApplications')
            ->whereRaw("{$latestStatusSql} = ?", ['pending'])
            ->count();

        $pendingPayoutsCount = Payout::where('status', 'pending')->count();
        $pendingPayoutsAmount = Payout::where('status', 'pending');

        $potonganAdminPayout = array_sum(array_map(function($amount) {
            $potongan = $amount * 0.10;
            return $amount - $potongan;
        }, (clone $pendingPayoutsAmount)->pluck('amount')->toArray()));

        $totalEscrowTransacted = Payment::whereIn('payment_status', AdminPaymentService::SUCCESS_STATUSES)
            ->sum('amount');

        $activeOrdersCount = Order::whereIn('status', [
            'pending_review',
            'awaiting_dp',
            'on_progress',
            'review',
            'revision',
            'awaiting_final_payment',
        ])->count();

        $completedOrdersCount = Order::where('status', 'completed')->count();
        $totalUsersCount = User::where('role', 'user')->count();
        $totalArtistsCount = User::where('role', 'artist')->count();
        $pendingReportsCount = ArtistReport::whereIn('status', ['pending', 'investigating'])->count();

        $needsRefundOrders = Order::where('status', 'cancelled')
            ->whereNull('refunded_at')
            ->whereHas('invoices', fn ($q) => $q->where('status', 'paid'))
            ->whereRaw(
                "COALESCE((SELECT SUM(amount) FROM invoices WHERE invoices.order_id = orders.id AND invoices.status = 'paid'), 0) > COALESCE((SELECT SUM(amount) FROM payouts WHERE payouts.order_id = orders.id AND payouts.status = 'processed'), 0) + 0.009"
            )
            ->withSum(['invoices as paid_sum' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->withSum(['payouts as processed_payout_sum' => fn ($q) => $q->where('status', 'processed')], 'amount')
            ->get(['id']);

        $needsRefundOrdersCount = $needsRefundOrders->count();
        $needsRefundOrdersAmount = (float) $needsRefundOrders->sum(
            fn (Order $item): float => max(0.0, (float) ($item->paid_sum ?? 0) - (float) ($item->processed_payout_sum ?? 0))
        );

        return [
            'pendingApplicationsCount' => $pendingApplicationsCount,
            'pendingPayoutsCount'      => $pendingPayoutsCount,
            'pendingPayoutsAmount'     => (float) $potonganAdminPayout,
            'totalEscrowTransacted'    => (float) $totalEscrowTransacted,
            'activeOrdersCount'        => $activeOrdersCount,
            'completedOrdersCount'     => $completedOrdersCount,
            'totalUsersCount'          => $totalUsersCount,
            'totalArtistsCount'        => $totalArtistsCount,
            'pendingReportsCount'      => $pendingReportsCount,
            'needsRefundOrdersCount'   => $needsRefundOrdersCount,
            'needsRefundOrdersAmount'  => $needsRefundOrdersAmount,
        ];
    }

    public function getActionRequiredItems(): array
    {
        $metrics = $this->getMetrics();

        $items = [];

        if ($metrics['needsRefundOrdersCount'] > 0) {
            $refundLabel = 'Rp ' . number_format($metrics['needsRefundOrdersAmount'], 0, ',', '.');
            $items[] = [
                'type'        => 'refund',
                'title'       => "{$metrics['needsRefundOrdersCount']} Pesanan Dibatalkan Menunggu Refund Manual ({$refundLabel})",
                'description' => 'Pesanan dibatalkan memiliki dana Escrow lunas yang perlu segera ditransfer kembali kepada Client.',
                'link'        => route('admin.orders.index', ['status' => 'needs_refund']),
                'icon'        => 'fa-solid fa-rotate-left',
                'badge'       => 'Refund Manual',
                'color'       => 'rose',
            ];
        }

        if ($metrics['pendingApplicationsCount'] > 0) {
            $items[] = [
                'type'        => 'application',
                'title'       => "{$metrics['pendingApplicationsCount']} Pengajuan Artist Menunggu Verifikasi",
                'description' => 'Ada pendaftar artist baru yang menunggu peninjauan rekening bank dan portofolio.',
                'link'        => route('admin.applications.index', ['status' => 'pending']),
                'icon'        => 'fa-solid fa-id-card-clip',
                'badge'       => 'Verifikasi Segera',
                'color'       => 'amber',
            ];
        }

        if ($metrics['pendingPayoutsCount'] > 0) {
            $formattedAmount = 'Rp ' . number_format($metrics['pendingPayoutsAmount'], 0, ',', '.');
            $items[] = [
                'type'        => 'payout',
                'title'       => "{$metrics['pendingPayoutsCount']} Antrean Pencairan Dana ({$formattedAmount})",
                'description' => 'Artist telah menyelesaikan tahapan dan dana siap ditransfer secara manual.',
                'link'        => route('admin.payouts.index'),
                'icon'        => 'fa-solid fa-money-bill-transfer',
                'badge'       => 'Perlu Transfer',
                'color'       => 'sky',
            ];
        }

        if ($metrics['pendingReportsCount'] > 0) {
            $items[] = [
                'type'        => 'report',
                'title'       => "{$metrics['pendingReportsCount']} Laporan Sengketa Pengguna",
                'description' => 'Terdapat laporan pelanggaran atau sengketa transaksi yang perlu ditindaklanjuti.',
                'link'        => route('admin.reports.index'),
                'icon'        => 'fa-solid fa-triangle-exclamation',
                'badge'       => 'Tinjau Sengketa',
                'color'       => 'rose',
            ];
        }

        return $items;
    }

    public function getRecentOrders(int $limit = 5): Collection
    {
        return Order::with(['client', 'artist', 'commissionMenu'])
            ->latest('id')
            ->take($limit)
            ->get();
    }

    public function getRecentApplications(int $limit = 5): Collection
    {
        return ArtistApplication::with(['user', 'user.artistProfile'])
            ->latest('id')
            ->take($limit)
            ->get();
    }

    public function getDashboardData(): array
    {
        $metrics = $this->getMetrics();
        $actionItems = $this->getActionRequiredItems();
        $recentOrders = $this->getRecentOrders();
        $recentApplications = $this->getRecentApplications();

        return compact('metrics', 'actionItems', 'recentOrders', 'recentApplications');
    }
}
