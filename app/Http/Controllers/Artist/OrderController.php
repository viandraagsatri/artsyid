<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        $artist = auth()->user();

        $orders = $artist->ordersAsArtist()
            ->with([
                'client',
                'commissionMenu',
                'addons'
            ])
            ->latest()
            ->get();

        $pendingCount = $artist->ordersAsArtist()
            ->where('status', 'pending_review')
            ->count();

        $progressCount = $artist->ordersAsArtist()
            ->whereIn('status', [
                'on_progress',
                'review',
                'revision'
            ])
            ->count();

        $paymentCount = $artist->ordersAsArtist()
            ->where('status', 'awaiting_final_payment')
            ->count();

        $completedCount = $artist->ordersAsArtist()
            ->where('status', 'completed')
            ->count();

        return view('artist.orders.index', compact(
            'orders',
            'pendingCount',
            'progressCount',
            'paymentCount',
            'completedCount'
        ));
    }
}
