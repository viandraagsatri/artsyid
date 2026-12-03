<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Http\Requests\Artist\RejectOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->orderService->getArtistOrdersData(
            $request->user(),
            $request->only(['filter', 'search'])
        );

        return view('artist.orders.index', $data);
    }

    public function show(Request $request, Order $order): View
    {
        $data = $this->orderService->getArtistOrderDetailData($request->user(), $order);

        return view('artist.orders.show', $data);
    }

    public function accept(Request $request, Order $order): RedirectResponse
    {
        $accepted = $this->orderService->acceptOrderByArtist($request->user(), $order);

        return redirect()
            ->route('artist.orders.show', ['order' => $accepted->id])
            ->with('success', "Pesanan #{$accepted->order_number} berhasil diterima dan invoice DP sudah diterbitkan untuk client.");
    }

    public function reject(RejectOrderRequest $request, Order $order): RedirectResponse
    {
        $rejected = $this->orderService->rejectOrderByArtist(
            $request->user(),
            $order,
            $request->validated('rejection_reason')
        );

        return redirect()
            ->route('artist.orders.show', ['order' => $rejected->id])
            ->with('success', "Permintaan pesanan #{$rejected->order_number} telah ditolak dan slot paket komisi dikembalikan.");
    }
}
