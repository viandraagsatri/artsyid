<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Http\Requests\Artist\StorePortfolioRequest;
use App\Http\Requests\Artist\UpdatePortfolioRequest;
use App\Models\Portfolio;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService,
    ) {
    }

    public function index(Request $request): View
    {
        $portofolios = $this->portfolioService->getArtistPortfolios((int) $request->user()->id);

        return view('artist.portfolios.index', compact('portofolios'));
    }

    public function create(): View
    {
        return view('artist.portfolios.form_create_portofolio');
    }

    public function storePortfolio(StorePortfolioRequest $request): RedirectResponse
    {
        try {
            $this->portfolioService->createPortfolio(
                $request->validated(),
                $request->file('image_url'),
                (int) $request->user()->id
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['image_url' => $e->getMessage()]);
        }

        return redirect()
            ->route('artist.portfolios.index')
            ->with('success', 'Portofolio berhasil diunggah!');
    }

    public function destroy(Request $request, Portfolio $portfolio): RedirectResponse
    {
        if ((int) $portfolio->artist_id !== (int) $request->user()->id) {
            abort(403, 'Kamu tidak memiliki akses untuk menghapus portofolio ini.');
        }

        $this->portfolioService->deletePortfolio($portfolio);

        return redirect()
            ->route('artist.portfolios.index')
            ->with('success', 'Portofolio berhasil dihapus!');
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        if ((int) $portfolio->artist_id !== (int) $request->user()->id) {
            abort(403, 'Kamu tidak memiliki akses untuk mengubah portofolio ini.');
        }

        try {
            $this->portfolioService->updatePortfolio(
                $portfolio,
                $request->validated(),
                $request->file('image_url')
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route('artist.portfolios.index')
                ->withErrors(['image_url' => $e->getMessage()]);
        }

        return redirect()
            ->route('artist.portfolios.index')
            ->with('success', 'Portofolio berhasil diperbarui!');
    }

    public function showImage(int $artistId, string $filename): StreamedResponse
    {
        return $this->portfolioService->servePublicImage($artistId, $filename);
    }
}
