<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Concerns\InteractsWithCatalogData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClientInvoiceService
{
    use InteractsWithCatalogData;

    public const FILTER_KEYS = ['all', 'unpaid', 'paid', 'closed'];

    public function __construct(
        private readonly MidtransService $midtransService,
        private readonly AdminPaymentService $adminPaymentService,
        private readonly OrderTrackerService $orderTrackerService
    ) {
    }

    public function getClientInvoicesData(User $client, array $rawFilters = []): array
    {
        $priorityOrderId = $this->scalarParam($rawFilters, 'order_id');
        $this->midtransService->syncPendingPaymentsForClient(
            $client,
            $priorityOrderId !== '' ? $priorityOrderId : null
        );

        $rawFilter = $this->scalarParam($rawFilters, 'filter', 'all');
        $activeFilter = in_array($rawFilter, self::FILTER_KEYS, true) ? $rawFilter : 'all';
        $search = trim($this->scalarParam($rawFilters, 'search'));

        $clientInvoiceBase = fn () => Invoice::query()
            ->join('orders', 'orders.id', '=', 'invoices.order_id')
            ->where('orders.client_id', $client->id);

        $statusCounts = $clientInvoiceBase()
            ->selectRaw('invoices.status, COUNT(*) as total')
            ->groupBy('invoices.status')
            ->pluck('total', 'invoices.status');

        $countMap = [
            'all' => (int) $statusCounts->sum(),
            'unpaid' => (int) ($statusCounts['unpaid'] ?? 0),
            'paid' => (int) ($statusCounts['paid'] ?? 0),
            'closed' => (int) (($statusCounts['expired'] ?? 0) + ($statusCounts['cancelled'] ?? 0)),
        ];

        $escrowRow = $clientInvoiceBase()
            ->where('invoices.status', 'paid')
            ->whereIn('orders.status', ['on_progress', 'review', 'revision', 'awaiting_final_payment'])
            ->selectRaw('COALESCE(SUM(invoices.amount), 0) as total_amount, COUNT(DISTINCT orders.id) as orders_count')
            ->first();

        $unpaidStats = $clientInvoiceBase()
            ->where('invoices.status', 'unpaid')
            ->where(function (Builder $q) {
                $q->whereNull('invoices.due_date')
                    ->orWhere('invoices.due_date', '>=', now());
            })
            ->whereNotIn('orders.status', ['rejected', 'cancelled', 'refunded'])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN invoices.invoice_type IN ('dp', 'final') THEN invoices.amount ELSE 0 END), 0) as total_amount,
                SUM(CASE WHEN invoices.invoice_type IN ('dp', 'final') THEN 1 ELSE 0 END) as total_count,
                SUM(CASE WHEN invoices.invoice_type = 'dp' THEN 1 ELSE 0 END) as dp_count,
                SUM(CASE WHEN invoices.invoice_type = 'final' THEN 1 ELSE 0 END) as final_count,
                SUM(CASE WHEN invoices.invoice_type = 'dynamic' AND invoices.approved_at IS NULL THEN 1 ELSE 0 END) as dynamic_count
            ")
            ->first();

        $paidTotalAmount = (int) round((float) $clientInvoiceBase()
            ->where('invoices.status', 'paid')
            ->sum('invoices.amount'));

        $summary = [
            'escrow_amount' => (int) round((float) ($escrowRow?->total_amount ?? 0)),
            'escrow_orders_count' => (int) ($escrowRow?->orders_count ?? 0),
            'unpaid_amount' => (int) round((float) ($unpaidStats?->total_amount ?? 0)),
            'unpaid_count' => (int) ($unpaidStats?->total_count ?? 0),
            'unpaid_dp_count' => (int) ($unpaidStats?->dp_count ?? 0),
            'unpaid_final_count' => (int) ($unpaidStats?->final_count ?? 0),
            'unpaid_dynamic_count' => (int) ($unpaidStats?->dynamic_count ?? 0),
            'paid_total_amount' => $paidTotalAmount,
            'paid_count' => $countMap['paid'],
        ];

        $tabLabels = [
            'all' => 'Semua Invoice',
            'unpaid' => 'Menunggu Pembayaran',
            'paid' => 'Lunas / Escrow',
            'closed' => 'Digabung / Batal',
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
                'url' => route('user.invoices.index', $params),
            ];
        }

        $query = Invoice::query()
            ->whereHas('order', fn (Builder $q) => $q->where('client_id', $client->id))
            ->with([
                'order:id,order_number,artist_id,commission_menu_id,status,total_amount',
                'order.artist:id,name,avatar_url',
                'order.commissionMenu:id,title',
                'items' => fn ($q) => $q->orderBy('id'),
                'payments' => fn ($q) => $q->orderByDesc('id'),
            ]);

        if ($activeFilter === 'unpaid') {
            $query->where('status', 'unpaid');
        } elseif ($activeFilter === 'paid') {
            $query->where('status', 'paid');
        } elseif ($activeFilter === 'closed') {
            $query->whereIn('status', ['expired', 'cancelled']);
        }

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike(mb_strtolower($search, 'UTF-8')) . '%';
            $query->where(function (Builder $sub) use ($pattern) {
                $sub->whereRaw("LOWER(invoice_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('order', function (Builder $oq) use ($pattern) {
                        $oq->whereRaw("LOWER(order_number) LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereHas('commissionMenu', fn (Builder $mq) => $mq->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern]))
                            ->orWhereHas('artist', fn (Builder $aq) => $aq->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
                    });
            });
        }

        $paginator = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        $pageItems = collect($paginator->items());
        $pageOrderIds = $pageItems->pluck('order_id')->filter()->unique()->values()->all();

        $ordersWithActiveOrPaidFinal = $pageOrderIds !== []
            ? Invoice::query()
                ->whereIn('order_id', $pageOrderIds)
                ->where('invoice_type', 'final')
                ->where(function (Builder $q): void {
                    $q->where('status', 'paid')
                        ->orWhere(function (Builder $sub): void {
                            $sub->where('status', 'unpaid')
                                ->where(function (Builder $dq): void {
                                    $dq->whereNull('due_date')
                                        ->orWhere('due_date', '>=', now());
                                });
                        });
                })
                ->pluck('order_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all()
            : [];

        $latestExpiredFinalIdByOrder = $pageOrderIds !== []
            ? Invoice::query()
                ->whereIn('order_id', $pageOrderIds)
                ->where('invoice_type', 'final')
                ->where(function (Builder $q): void {
                    $q->where('status', 'expired')
                        ->orWhere(function (Builder $sub): void {
                            $sub->where('status', 'unpaid')
                                ->whereNotNull('due_date')
                                ->where('due_date', '<', now());
                        });
                })
                ->selectRaw('order_id, MAX(id) as latest_id')
                ->groupBy('order_id')
                ->pluck('latest_id', 'order_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $invoices = $pageItems
            ->map(fn (Invoice $invoice) => $this->formatInvoiceCard(
                $invoice,
                $ordersWithActiveOrPaidFinal,
                $latestExpiredFinalIdByOrder
            ))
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

        $midtrans = $this->midtransService->getSnapFrontendConfig();

        return compact('summary', 'filterTabs', 'filters', 'hasActiveFilters', 'invoices', 'pagination', 'midtrans');
    }

    public function getClientInvoiceReceiptData(User $client, Invoice $invoice): array
    {
        $invoice->load([
            'order:id,order_number,client_id,artist_id,commission_menu_id,status,total_amount,dp_amount,final_amount',
            'order.client:id,name,email',
            'order.artist:id,name',
            'order.commissionMenu:id,title',
            'items' => fn ($q) => $q->orderBy('id'),
            'payments' => fn ($q) => $q->orderByDesc('id'),
        ]);

        if (! $invoice->order || (int) $invoice->order->client_id !== (int) $client->id) {
            throw new AuthorizationException('Anda tidak berhak melihat kwitansi tagihan ini.');
        }

        abort_unless($invoice->status === 'paid', 404);

        $settledPayment = $invoice->payments
            ->first(fn (Payment $payment) => in_array($payment->payment_status, AdminPaymentService::SUCCESS_STATUSES, true))
            ?? $invoice->payments->first();

        $paidTimestamp = $invoice->paid_at ?? $settledPayment?->paid_at ?? $invoice->updated_at;

        $receipt = [
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'type_label' => AdminPaymentService::INVOICE_TYPE_LABELS[$invoice->invoice_type] ?? strtoupper((string) $invoice->invoice_type),
            'amount' => (int) round((float) $invoice->amount),
            'paid_at_label' => $paidTimestamp
                ? $paidTimestamp->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB'
                : '-',
            'order_number' => $invoice->order->order_number,
            'menu_title' => $invoice->order->commissionMenu?->title ?? 'Paket Komisi',
            'client_name' => $invoice->order->client?->name ?? $client->name,
            'client_email' => $invoice->order->client?->email ?? $client->email,
            'artist_name' => $invoice->order->artist?->name ?? 'Artist Artsy',
            'payment_reference' => $settledPayment?->transaction_id
                ?: ($settledPayment ? sprintf('PAY-%05d', $settledPayment->id) : $invoice->invoice_number),
            'payment_method_label' => ($settledPayment === null && $invoice->invoice_type === 'final' && $invoice->status === 'paid' && (int) round((float) $invoice->amount) === 0)
                ? 'Lunas 100% via DP'
                : $this->adminPaymentService->formatPaymentMethod($settledPayment?->payment_method),
            'payment_status_label' => AdminPaymentService::PAYMENT_STATUS_LABELS[$settledPayment?->payment_status ?? ''] ?? 'Lunas',
            'items' => $invoice->items->map(fn (InvoiceItem $item) => [
                'name' => $item->item_name,
                'qty' => (int) $item->qty,
                'price' => (int) round((float) $item->price),
                'subtotal' => (int) round((float) $item->subtotal),
            ])->values()->all(),
            'back_url' => route('user.invoices.index', ['search' => $invoice->order->order_number]),
            'order_url' => route('user.orders.show', ['order' => $invoice->order->id]),
        ];

        return compact('receipt');
    }

    public function reissueExpiredFinalInvoice(User $client, Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($client, $invoice): Invoice {
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOrder = $lockedInvoice->order_id
                ? Order::query()
                    ->whereKey($lockedInvoice->order_id)
                    ->lockForUpdate()
                    ->with(['commissionMenu:id,title', 'addons' => fn ($q) => $q->orderBy('id')])
                    ->first()
                : null;

            if (! $lockedOrder || (int) $lockedOrder->client_id !== (int) $client->id) {
                throw new AuthorizationException('Anda tidak berhak menerbitkan ulang tagihan ini.');
            }

            if ($lockedInvoice->invoice_type !== 'final' || $lockedOrder->status !== 'awaiting_final_payment') {
                throw ValidationException::withMessages([
                    'invoice' => 'Penerbitan ulang hanya berlaku untuk tagihan pelunasan pada pesanan yang menunggu pelunasan akhir.',
                ]);
            }

            $hasPaidFinal = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'final')
                ->where('status', 'paid')
                ->exists();

            if ($hasPaidFinal) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan pelunasan untuk pesanan ini sudah berstatus lunas.',
                ]);
            }

            $existingActiveFinal = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'final')
                ->where('status', 'unpaid')
                ->where(function (Builder $dq): void {
                    $dq->whereNull('due_date')
                        ->orWhere('due_date', '>=', now());
                })
                ->orderByDesc('id')
                ->first();

            if ($existingActiveFinal) {
                return $existingActiveFinal->fresh('items');
            }

            $isExpiredTarget = $lockedInvoice->status === 'expired'
                || ($lockedInvoice->status === 'unpaid' && $lockedInvoice->due_date !== null && $lockedInvoice->due_date->isPast());

            if (! $isExpiredTarget) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan pelunasan ini masih aktif atau sudah dibatalkan.',
                ]);
            }

            $overdueIds = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'final')
                ->where('status', 'unpaid')
                ->whereNotNull('due_date')
                ->where('due_date', '<', now())
                ->pluck('id');

            if ($overdueIds->isNotEmpty()) {
                Invoice::query()
                    ->whereIn('id', $overdueIds)
                    ->update(['status' => 'expired']);
            }

            $expiredFinalIds = Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->where('invoice_type', 'final')
                ->where('status', 'expired')
                ->pluck('id');

            if ($expiredFinalIds->isNotEmpty()) {
                Payment::query()
                    ->whereIn('invoice_id', $expiredFinalIds)
                    ->where('payment_status', 'pending')
                    ->update(['payment_status' => 'expire']);
            }

            if ((int) round((float) $lockedOrder->final_amount) <= 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'Nominal sisa pelunasan tidak valid untuk diterbitkan ulang.',
                ]);
            }

            return $this->orderTrackerService->issueFinalInvoiceForOrder($lockedOrder);
        });
    }

    private function formatInvoiceCard(
        Invoice $invoice,
        array $ordersWithActiveOrPaidFinal = [],
        array $latestExpiredFinalIdByOrder = []
    ): array
    {
        $order = $invoice->order;
        $artistName = $order?->artist?->name ?? 'Artist Artsy';
        $isPastDue = $invoice->status === 'unpaid' && $invoice->due_date !== null && $invoice->due_date->isPast();

        $typeLabel = match ($invoice->invoice_type) {
            'dp' => 'Uang Muka (DP)',
            'final' => 'Pelunasan Akhir',
            'dynamic' => 'Add-on Dinamis',
            default => 'Tagihan',
        };

        $isDynamic = $invoice->invoice_type === 'dynamic';
        $isApprovedMerged = $isDynamic && $invoice->approved_at !== null;

        if ($isDynamic) {
            if ($isApprovedMerged) {
                $statusLabel = 'Digabung ke Pelunasan';
                $statusTone = 'sky';
            } elseif ($invoice->status === 'cancelled') {
                $statusLabel = 'Ditolak / Dibatalkan';
                $statusTone = 'stone';
            } elseif ($invoice->status === 'expired' || $isPastDue) {
                $statusLabel = 'Kedaluwarsa';
                $statusTone = 'rose';
            } else {
                $statusLabel = 'Menunggu Persetujuan';
                $statusTone = 'amber';
            }

            $canPay = false;
            $canSync = false;
        } else {
            if ($invoice->status === 'paid') {
                $statusLabel = $order && $order->status === 'completed' ? 'Lunas & Selesai' : 'Lunas di Escrow';
                $statusTone = 'emerald';
            } elseif ($invoice->status === 'cancelled') {
                $statusLabel = 'Dibatalkan';
                $statusTone = 'stone';
            } elseif ($invoice->status === 'expired' || $isPastDue) {
                $statusLabel = 'Kedaluwarsa';
                $statusTone = 'rose';
            } else {
                $statusLabel = $invoice->invoice_type === 'final' ? 'Menunggu Pelunasan' : 'Menunggu Pembayaran';
                $statusTone = 'amber';
            }

            $isOrderPayable = $order !== null
                && ! in_array($order->status, ['pending_review', 'rejected', 'cancelled', 'refunded'], true)
                && (
                    ($invoice->invoice_type === 'dp' && $order->status === 'awaiting_dp')
                    || ($invoice->invoice_type === 'final' && $order->status === 'awaiting_final_payment')
                );

            $canPay = $invoice->status === 'unpaid' && ! $isPastDue && $isOrderPayable;
            $latestPayment = $invoice->payments->first();
            $hasMidtransSession = $latestPayment !== null && trim((string) $latestPayment->transaction_id) !== '';
            $canSync = $invoice->status === 'unpaid' && $hasMidtransSession && $isOrderPayable;
        }

        $latestPayment = $invoice->payments->first();
        $canViewReceipt = $invoice->status === 'paid';

        $latestPaymentSummary = $latestPayment ? [
            'transaction_id' => $latestPayment->transaction_id ?: sprintf('PAY-%05d', $latestPayment->id),
            'method_label' => $this->adminPaymentService->formatPaymentMethod($latestPayment->payment_method),
            'status' => $latestPayment->payment_status,
            'status_label' => AdminPaymentService::PAYMENT_STATUS_LABELS[$latestPayment->payment_status] ?? $latestPayment->payment_status,
        ] : null;

        $canReissueFinal = $invoice->invoice_type === 'final'
            && $order !== null
            && $order->status === 'awaiting_final_payment'
            && ($invoice->status === 'expired' || $isPastDue)
            && ! in_array((int) $order->id, $ordersWithActiveOrPaidFinal, true)
            && ((int) ($latestExpiredFinalIdByOrder[(int) $order->id] ?? 0) === (int) $invoice->id);

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'type' => $invoice->invoice_type,
            'type_label' => $typeLabel,
            'is_dynamic' => $isDynamic,
            'is_approved_merged' => $isApprovedMerged,
            'amount' => (int) round((float) $invoice->amount),
            'status' => $invoice->status,
            'status_label' => $statusLabel,
            'status_tone' => $statusTone,
            'is_past_due' => $isPastDue,
            'can_pay' => $canPay,
            'can_sync' => $canSync,
            'can_reissue_final' => $canReissueFinal,
            'can_view_receipt' => $canViewReceipt,
            'pay_cta_label' => $invoice->invoice_type === 'final' ? 'Bayar Pelunasan' : 'Bayar via Midtrans',
            'order_number' => $order?->order_number ?? '-',
            'menu_title' => $order?->commissionMenu?->title ?? 'Paket Komisi',
            'artist_name' => $artistName,
            'created_at_label' => $invoice->created_at
                ? $invoice->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : '-',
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
            'latest_payment' => $latestPaymentSummary,
            'order_url' => $order ? route('user.orders.show', ['order' => $order->id]) : route('user.orders.index'),
            'pay_url' => route('user.invoices.pay', ['invoice' => $invoice->id]),
            'sync_url' => route('user.invoices.sync', ['invoice' => $invoice->id]),
            'reissue_url' => route('user.invoices.reissue', ['invoice' => $invoice->id]),
            'receipt_url' => route('user.invoices.receipt', ['invoice' => $invoice->id]),
        ];
    }
}
