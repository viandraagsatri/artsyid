<?php

namespace App\Services;

use App\Models\ArtistReport;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class SidebarIndicatorService
{
    public function getIndicatorsForUser(?User $user): array
    {
        $indicators = [
            'admin' => [
                'payouts'      => false,
                'payments'     => false,
                'orders'       => false,
                'applications' => false,
                'reports'      => false,
            ],
            'artist' => [
                'orders'  => false,
                'tracker' => false,
                'payouts' => false,
            ],
            'user' => [
                'orders'   => false,
                'invoices' => false,
            ],
        ];

        if (!$user) {
            return $indicators;
        }

        return match ($user->role) {
            'admin' => [
                ...$indicators,
                'admin' => $this->getAdminIndicators(),
            ],
            'artist' => [
                ...$indicators,
                'artist' => $this->getArtistIndicators($user),
            ],
            'user' => [
                ...$indicators,
                'user' => $this->getClientIndicators($user),
            ],
            default => $indicators,
        };
    }

    private function getAdminIndicators(): array
    {
        $hasPendingPayouts = Payout::where('status', 'pending')->exists();

        $hasPendingOrMismatchedPayments = Payment::where('payment_status', 'pending')
            ->orWhere(function (Builder $q) {
                $q->whereIn('payment_status', AdminPaymentService::SUCCESS_STATUSES)
                    ->whereHas('invoice', function (Builder $iq) {
                        $iq->where(function (Builder $inner) {
                            $inner->where('status', '!=', 'paid')
                                ->orWhereRaw('ABS(payments.amount - invoices.amount) > 0.01');
                        });
                    });
            })
            ->exists();

        $latestStatusSql = '(SELECT status FROM artist_applications WHERE artist_applications.user_id = users.id ORDER BY id DESC LIMIT 1)';
        $hasPendingApplications = User::whereHas('artistApplications')
            ->whereRaw("{$latestStatusSql} = ?", ['pending'])
            ->exists();

        $hasPendingReports = ArtistReport::whereIn('status', ['pending', 'investigating'])->exists();

        $hasOrdersNeedingRefund = Order::where('status', 'cancelled')
            ->whereNull('refunded_at')
            ->whereHas('invoices', fn (Builder $iq) => $iq->where('status', 'paid'))
            ->whereRaw(
                "COALESCE((SELECT SUM(amount) FROM invoices WHERE invoices.order_id = orders.id AND invoices.status = 'paid'), 0) > COALESCE((SELECT SUM(amount) FROM payouts WHERE payouts.order_id = orders.id AND payouts.status = 'processed'), 0) + 0.009"
            )
            ->exists();

        return [
            'payouts'      => $hasPendingPayouts,
            'payments'     => $hasPendingOrMismatchedPayments,
            'orders'       => $hasOrdersNeedingRefund,
            'applications' => $hasPendingApplications,
            'reports'      => $hasPendingReports,
        ];
    }

    private function getArtistIndicators(User $artist): array
    {
        $hasPendingOrders = Order::where('artist_id', $artist->id)
            ->where('status', 'pending_review')
            ->exists();

        $hasWipTasks = Order::where('artist_id', $artist->id)
            ->where(function (Builder $q) {
                $q->where('status', 'revision')
                    ->orWhere(function (Builder $sub) {
                        $sub->where('status', 'on_progress')
                            ->whereDoesntHave('tracks', function (Builder $tq) {
                                $tq->where('status', 'review');
                            });
                    })
                    ->orWhere(function (Builder $sub) {
                        $sub->whereNotIn('status', ['completed', 'cancelled', 'refunded', 'rejected'])
                            ->whereHas('tracks', function (Builder $tq) {
                                $tq->where('status', 'revision');
                            });
                    });
            })
            ->exists();

        $hasPendingPayouts = Payout::where('artist_id', $artist->id)
            ->where('status', 'pending')
            ->exists();

        return [
            'orders'  => $hasPendingOrders,
            'tracker' => $hasWipTasks,
            'payouts' => $hasPendingPayouts,
        ];
    }

    private function getClientIndicators(User $client): array
    {
        $hasOrdersAwaitingApproval = Order::where('client_id', $client->id)
            ->where(function (Builder $q) {
                $q->where('status', 'review')
                    ->orWhere(function (Builder $sub) {
                        $sub->whereNotIn('status', ['completed', 'cancelled', 'refunded', 'rejected'])
                            ->whereHas('tracks', function (Builder $tq) {
                                $tq->where('status', 'review');
                            });
                    })
                    ->orWhere(function (Builder $sub) {
                        $sub->whereIn('status', ['on_progress', 'review', 'revision'])
                            ->whereHas('invoices', function (Builder $iq) {
                                $iq->where('invoice_type', 'dynamic')
                                    ->where('status', 'unpaid')
                                    ->whereNull('approved_at');
                            });
                    })
                    ->orWhere(function (Builder $sub) {
                        $sub->where('status', 'cancelled')
                            ->whereNull('refunded_at')
                            ->where(function (Builder $bankQ) {
                                $bankQ->whereNull('refund_bank_name')
                                    ->orWhere('refund_bank_name', '')
                                    ->orWhereNull('refund_account_number')
                                    ->orWhere('refund_account_number', '')
                                    ->orWhereNull('refund_account_holder')
                                    ->orWhere('refund_account_holder', '');
                            })
                            ->whereHas('invoices', fn (Builder $iq) => $iq->where('status', 'paid'))
                            ->whereRaw(
                                "COALESCE((SELECT SUM(amount) FROM invoices WHERE invoices.order_id = orders.id AND invoices.status = 'paid'), 0) > COALESCE((SELECT SUM(amount) FROM payouts WHERE payouts.order_id = orders.id AND payouts.status = 'processed'), 0) + 0.009"
                            );
                    });
            })
            ->exists();

        $hasUnpaidInvoices = Invoice::where('status', 'unpaid')
            ->whereIn('invoice_type', ['dp', 'final'])
            ->where(function (Builder $dq) {
                $dq->whereNull('due_date')
                    ->orWhere('due_date', '>=', now());
            })
            ->whereHas('order', function (Builder $q) use ($client) {
                $q->where('client_id', $client->id)
                    ->whereNotIn('status', ['rejected', 'cancelled', 'refunded']);
            })
            ->exists();

        return [
            'orders'   => $hasOrdersAwaitingApproval,
            'invoices' => $hasUnpaidInvoices,
        ];
    }
}
