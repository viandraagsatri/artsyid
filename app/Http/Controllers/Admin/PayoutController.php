<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProcessPayoutRequest;
use App\Models\Payout;
use App\Services\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PayoutController extends Controller
{
    public function __construct(
        private readonly PayoutService $payoutService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->payoutService->getAdminPayoutsData(
            $request->only(['status', 'search'])
        );

        return view('admin.payouts.index', $data);
    }

    public function process(ProcessPayoutRequest $request, Payout $payout): RedirectResponse
    {
        $processed = $this->payoutService->processPayoutByAdmin(
            $request->user(),
            $payout,
            $request->file('proof_of_transfer')
        );

        return back()->with(
            'success',
            "Payout #{$processed->id} berhasil ditandai sudah ditransfer dan notifikasi telah dikirim ke artist."
        );
    }

    public function showProof(Request $request, Payout $payout): BinaryFileResponse
    {
        return $this->payoutService->servePayoutProof($request->user(), $payout);
    }
}
