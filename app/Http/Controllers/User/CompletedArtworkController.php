<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreReviewRequest;
use App\Models\Order;
use App\Services\CompletedArtworkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompletedArtworkController extends Controller
{
    public function __construct(
        private readonly CompletedArtworkService $completedArtworkService
    ) {
    }

    public function index(Request $request): View
    {
        $data = $this->completedArtworkService->getClientCompletedArtworksData(
            $request->user(),
            $request->only(['filter', 'search'])
        );

        return view('user.completed.index', $data);
    }

    public function previewFinal(Request $request, Order $order): BinaryFileResponse
    {
        return $this->completedArtworkService->serveFinalArtwork($request->user(), $order, false);
    }

    public function downloadFinal(Request $request, Order $order): BinaryFileResponse
    {
        return $this->completedArtworkService->serveFinalArtwork($request->user(), $order, true);
    }

    public function storeReview(StoreReviewRequest $request, Order $order): RedirectResponse
    {
        $review = $this->completedArtworkService->submitReviewByClient(
            $request->user(),
            $order,
            $request->validated()
        );

        return back()->with(
            'success',
            "Terima kasih! Ulasan dan rating bintang {$review->rating} Anda berhasil disimpan."
        );
    }
}
