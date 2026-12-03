<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\RequestRevisionRequest;
use App\Http\Requests\User\StoreOrderRequest;
use App\Http\Requests\User\StoreRefundAccountRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderReference;
use App\Models\OrderTrack;
use App\Services\OrderService;
use App\Services\OrderTrackerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderTrackerService $orderTrackerService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->orderService->getClientOrdersData(
            $request->user(),
            $request->only(['filter', 'search'])
        );

        return view('user.orders.index', $data);
    }

    public function create(Request $request, int $menu): View|RedirectResponse
    {
        $page = $this->orderService->prepareCreateOrderPage(
            $request->user(),
            $menu,
            $request->only(['addons']),
            $request->old()
        );

        if (! $page['available']) {
            return redirect()
                ->route('katalog.detail', ['id' => $page['menu_id']])
                ->with('error', $page['reason'] ?? 'Maaf, slot paket komisi ini sedang penuh.');
        }

        return view('user.orders.create', $page['data']);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orderService->createOrder(
            $request->user(),
            $request->validated(),
            $request->file('references', [])
        );

        return redirect()
            ->route('user.orders.show', ['order' => $order->id])
            ->with('success', $this->orderService->buildOrderCreatedFlashMessage($order));
    }

    public function show(Request $request, Order $order): View
    {
        $data = $this->orderService->getClientOrderDetailData($request->user(), $order);

        return view('user.orders.show', $data);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $cancelledOrder = $this->orderService->cancelOrderByClient($request->user(), $order);

        return redirect()
            ->route('user.orders.show', ['order' => $cancelledOrder->id])
            ->with('success', "Pesanan #{$cancelledOrder->order_number} berhasil dibatalkan dan slot telah dikembalikan.");
    }

    public function showReference(Request $request, Order $order, OrderReference $reference): BinaryFileResponse
    {
        return $this->orderService->serveOrderReference($request->user(), $order, $reference);
    }

    public function approveTrack(Request $request, Order $order, OrderTrack $track): RedirectResponse
    {
        $result = $this->orderTrackerService->approveTrackByClient($request->user(), $order, $track);

        if (! empty($result['auto_completed'])) {
            return redirect()
                ->route('user.orders.show', ['order' => $order->id])
                ->with('success', 'Tahap Rendering disetujui! Karena total pesanan sudah lunas 100% melalui DP, pesanan otomatis selesai dan karya asli siap diunduh di menu Karya Selesai.');
        }

        if ($result['final_invoice'] !== null) {
            return redirect()
                ->route('user.orders.show', ['order' => $order->id])
                ->with('success', "Tahap Rendering disetujui! Invoice pelunasan {$result['final_invoice']->invoice_number} sudah diterbitkan di menu Tagihan & Escrow.");
        }

        return redirect()
            ->route('user.orders.show', ['order' => $order->id])
            ->with('success', "Tahap {$result['track']->stage_name} berhasil disetujui. Artist kini dapat melanjutkan ke tahap berikutnya.");
    }

    public function requestRevision(RequestRevisionRequest $request, Order $order, OrderTrack $track): RedirectResponse
    {
        $this->orderTrackerService->requestRevisionByClient(
            $request->user(),
            $order,
            $track,
            $request->validated('revision_notes')
        );

        return redirect()
            ->route('user.orders.show', ['order' => $order->id])
            ->with('success', "Permintaan revisi tahap {$track->stage_name} berhasil dikirim ke artist.");
    }

    public function approveDynamicInvoice(Request $request, Order $order, Invoice $invoice): RedirectResponse
    {
        $approved = $this->orderTrackerService->approveDynamicInvoiceByClient(
            $request->user(),
            $order,
            $invoice
        );

        return redirect()
            ->route('user.orders.show', ['order' => $order->id])
            ->with('success', "Biaya tambahan {$approved->invoice_number} disetujui dan telah ditambahkan ke tagihan pelunasan akhir.");
    }

    public function rejectDynamicInvoice(Request $request, Order $order, Invoice $invoice): RedirectResponse
    {
        $rejected = $this->orderTrackerService->rejectDynamicInvoiceByClient(
            $request->user(),
            $order,
            $invoice
        );

        return redirect()
            ->route('user.orders.show', ['order' => $order->id])
            ->with('success', "Pengajuan biaya tambahan {$rejected->invoice_number} telah ditolak.");
    }

    public function storeRefundAccount(StoreRefundAccountRequest $request, Order $order): RedirectResponse
    {
        $isUpdate = trim((string) ($order->refund_account_number ?? '')) !== '';
        $updated = $this->orderService->saveClientRefundAccount(
            $request->user(),
            $order,
            $request->validated()
        );

        return redirect()
            ->route('user.orders.show', ['order' => $updated->id])
            ->with(
                'success',
                $isUpdate
                    ? "Rekening tujuan refund untuk pesanan #{$updated->order_number} berhasil diperbarui."
                    : "Rekening tujuan refund untuk pesanan #{$updated->order_number} berhasil dikirim ke Administrator."
            );
    }
}
