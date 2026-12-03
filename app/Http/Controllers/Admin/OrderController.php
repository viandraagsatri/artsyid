<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelOrderRequest;
use App\Http\Requests\Admin\ProcessRefundRequest;
use App\Models\Order;
use App\Services\AdminOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly AdminOrderService $adminOrderService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->adminOrderService->getAdminOrdersData(
            $request->only(['status', 'search'])
        );

        return view('admin.orders.index', $data);
    }

    public function show(Request $request, Order $order): View
    {
        $data = $this->adminOrderService->getAdminOrderDetailData($request->user(), $order);

        return view('admin.orders.show', $data);
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $cancelled = $this->adminOrderService->cancelOrderByAdmin(
            $request->user(),
            $order,
            $request->validated('cancel_reason')
        );

        $hasRefundable = $cancelled->invoices()->where('status', 'paid')->exists();
        $message = $hasRefundable
            ? "Pesanan #{$cancelled->order_number} dibatalkan dan masuk antrean Pengembalian Dana (Refund)."
            : "Pesanan #{$cancelled->order_number} berhasil dibatalkan tanpa tagihan lunas.";

        return redirect()
            ->route('admin.orders.show', ['order' => $cancelled->id])
            ->with('success', $message);
    }

    public function refund(ProcessRefundRequest $request, Order $order): RedirectResponse
    {
        $refunded = $this->adminOrderService->processRefundByAdmin(
            $request->user(),
            $order,
            $request->file('refund_proof'),
            $request->validated('refund_notes')
        );

        $amountLabel = number_format((float) $refunded->refund_amount, 0, ',', '.');

        return redirect()
            ->route('admin.orders.show', ['order' => $refunded->id])
            ->with('success', "Pengembalian dana (refund) Rp {$amountLabel} untuk pesanan #{$refunded->order_number} berhasil dicatat.");
    }

    public function showRefundProof(Request $request, Order $order): BinaryFileResponse
    {
        return $this->adminOrderService->serveRefundProof($request->user(), $order);
    }
}
