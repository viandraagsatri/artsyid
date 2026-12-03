<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function __construct(
        private readonly PayoutService $payoutService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->payoutService->getArtistPayoutsData(
            $request->user(),
            $request->only(['status', 'search'])
        );

        return view('artist.payouts.index', $data);
    }
}