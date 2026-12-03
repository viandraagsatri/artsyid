<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArtistApplicationRequest;
use App\Services\ArtistApplicationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DaftarArtist extends Controller
{
    public function __construct(
        private readonly ArtistApplicationService $artistApplicationService
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === 'artist') {
            return redirect()->route('dashboard')->with('success', 'Kamu sudah terdaftar sebagai artist.');
        }

        if ($user->role !== 'user') {
            return redirect()->route('dashboard')->with('error', 'Hanya akun Client yang dapat mendaftar menjadi Artist.');
        }

        $hasPending = $this->artistApplicationService->hasPendingApplication($user->id);
        $clientOrdersCount = $this->artistApplicationService->getClientOrdersCount($user->id);
        $hasClientOrders = $clientOrdersCount > 0;
        $lastRejected = $this->artistApplicationService->getLastRejectedApplication($user->id);
        $previousProfile = $user->artistProfile;
        $history = $this->artistApplicationService->getApplicationHistory($user->id);
        $previousLinks = $this->artistApplicationService->getLastRejectedLinks($user->id);

        return view('daftar_artist', compact('hasPending', 'clientOrdersCount', 'hasClientOrders', 'lastRejected', 'previousProfile', 'history', 'previousLinks'));
    }

    public function store(ArtistApplicationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'user') {
            return redirect()->route('dashboard')->with('error', 'Hanya akun Client yang dapat mengajukan pendaftaran menjadi Artist.');
        }

        if ($this->artistApplicationService->hasPendingApplication($user->id)) {
            return redirect()->route('register.artist');
        }

        if ($this->artistApplicationService->hasClientOrders($user->id)) {
            return redirect()->route('register.artist')->with('error', 'Akun yang sudah memiliki riwayat pesanan komisi tidak dapat diubah menjadi Artist. Silakan daftar akun baru terpisah khusus untuk toko Artist.');
        }

        try {
            $this->artistApplicationService->storeApplication($user, $request->validated());
        } catch (DomainException $e) {
            return redirect()->route('register.artist')->with('error', $e->getMessage());
        }

        return redirect()->route('register.artist')->with('success', 'Pengajuan terkirim! Admin akan memverifikasi portofolio kamu.');
    }
}
