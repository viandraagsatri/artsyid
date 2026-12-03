<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderChatRequest;
use App\Models\Order;
use App\Models\OrderChat;
use App\Models\OrderTrack;
use App\Services\OrderTrackerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderProgressController extends Controller
{
    public function __construct(
        private readonly OrderTrackerService $orderTrackerService
    ) {
    }

    public function showTrackPreview(Request $request, Order $order, OrderTrack $track): BinaryFileResponse
    {
        return $this->orderTrackerService->serveTrackPreview($request->user(), $order, $track);
    }

    public function storeChat(StoreOrderChatRequest $request, Order $order): RedirectResponse
    {
        $user = $request->user();
        $this->orderTrackerService->sendOrderChat(
            $user,
            $order,
            $request->validated('message'),
            $request->file('attachment')
        );

        $redirectTo = (string) ($request->validated('redirect_to') ?? 'order');

        if ($user->role === 'artist') {
            $baseUrl = $redirectTo === 'tracker'
                ? route('artist.tracker.index', ['order' => $order->id])
                : route('artist.orders.show', ['order' => $order->id]);
        } else {
            $baseUrl = route('user.orders.show', ['order' => $order->id]);
        }

        return redirect($baseUrl . '#order-chat')
            ->with('success', 'Pesan berhasil dikirim.');
    }

    public function showChatAttachment(Request $request, Order $order, OrderChat $chat): BinaryFileResponse
    {
        return $this->orderTrackerService->serveChatAttachment($request->user(), $order, $chat);
    }
}
