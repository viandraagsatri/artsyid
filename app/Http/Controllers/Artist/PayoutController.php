<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Services\ArtistPayoutService;

class PayoutController extends Controller
{
    
public function index()
    {
        $user = auth()->user();
        $artist = $user->artistProfile;

        $payouts = $user->payouts()
            ->with(['order.client'])
            ->latest('created_at')
            ->get();

        $pendingPayouts = $payouts->where('status', 'pending');
        $processedPayouts = $payouts->where('status', 'processed');

        $pendingDpCount = $pendingPayouts
            ->where('payout_stage', 'dp')
            ->count();

        $pendingFinalCount = $pendingPayouts
            ->where('payout_stage', 'final')
            ->count();

        $completedPayoutCount = $payouts
            ->where('status', 'processed')
            ->count();
            
        $pendingTotal = $pendingPayouts->sum('amount');
        $processedTotal = $processedPayouts->sum('amount');

        return view('artist.payouts.index', compact(
            'artist',
            'payouts',
            'pendingDpCount',
            'pendingFinalCount',
            'completedPayoutCount',
            'pendingTotal',
            'processedTotal'
        ));
    }
}