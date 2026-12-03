<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Artist\StorePortfolioRequest;
use App\Http\Requests\Artist\UpdatePortfolioRequest;
use App\Services\PortfolioService;
use Carbon\Carbon;

class PortfolioController extends Controller
{
    public function index()
    {
        $portofolios = Portfolio::where('artist_id', Auth::id())
                                ->latest()
                                ->get();
        
        $tanggalGabung = Auth::user() -> created_at;
        $tanggalGabungFormated = Carbon::parse($tanggalGabung)->locale('id')->translatedFormat('d F Y');

        return view('artist.portfolios.index', compact('portofolios', 'tanggalGabungFormated'));
    }

    public function create()
    {
        return view('artist.portfolios.form_create_portofolio');
    }

    public function storePortfolio(StorePortfolioRequest $request, PortfolioService $portfolioService)
    {
        $portfolioService->createPortfolio(
            $request->validated(),      
            $request->file('image_url'), 
            Auth::id()                   
        );

        return redirect()->route('profile.portofolio')
            ->with('success', 'Portofolio berhasil diunggah!');
    }

    public function destroy(Portfolio $portfolio, PortfolioService $portfolioService)
    {        
        if ($portfolio->artist_id !== Auth::id()) {
            abort(403, 'Kamu tidak memiliki akses untuk menghapus portofolio ini.');
        }

        $portfolioService->deletePortfolio($portfolio);

        return redirect()->route('profile.portofolio')
            ->with('success', 'Portofolio berhasil dihapus!');
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio, PortfolioService $portfolioService)
    {
        if ($portfolio->artist_id !== Auth::id()) {
            abort(403);
        }

        $portfolioService->updatePortfolio(
            $portfolio,
            $request->validated(),
            $request->file('image_url')
        );

        return redirect()->back()->with('success', 'Portofolio berhasil diperbarui!');
    }
    

}
