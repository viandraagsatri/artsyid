<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateArtistProfileRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileBannerRequest;
use App\Http\Requests\UpdateProfilePhotoRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Services\ProfileService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {
    }

    public function index(Request $request, ?User $user = null): View|RedirectResponse
    {
        $viewer = $request->user();
        $target = $user ?? $viewer;

        if (! $target) {
            abort(404);
        }

        $isOwner = $viewer !== null && (int) $viewer->id === (int) $target->id;

        if (! $isOwner && $target->is_blocked) {
            abort(404);
        }

        $tanggalGabungFormated = $this->formatJoinDate($target);
        $backUrl = $this->resolveBackUrl($isOwner);

        if ($target->role === 'user') {
            if ($viewer === null) {
                abort(404);
            }

            return view('user.profile', [
                'user'                  => $target,
                'isOwner'               => $isOwner,
                'tanggalGabungFormated' => $tanggalGabungFormated,
                'backUrl'               => $backUrl,
            ]);
        }

        if ($target->role === 'admin') {
            if (! $isOwner) {
                abort(404);
            }

            return view('admin.profile', [
                'user'                  => $target,
                'isOwner'               => true,
                'tanggalGabungFormated' => $tanggalGabungFormated,
                'backUrl'               => $backUrl,
            ]);
        }

        if ($target->role === 'artist') {
            return $isOwner
                ? redirect()->route('profile.katalog')
                : redirect()->route('profile.user.katalog', $target->id);
        }

        abort(404);
    }

    public function katalog(Request $request, ?User $user = null): View|RedirectResponse
    {
        $viewer = $request->user();
        $target = $user ?? $viewer;

        if (! $target) {
            abort(404);
        }

        $isOwner = $viewer !== null && (int) $viewer->id === (int) $target->id;

        if ($target->role !== 'artist' || (! $isOwner && $target->is_blocked)) {
            if ($isOwner) {
                return redirect()->route('profile');
            }

            abort(404);
        }

        $tanggalGabungFormated = $this->formatJoinDate($target);
        $backUrl = $this->resolveBackUrl($isOwner);
        $katalog = $this->profileService->getArtistCatalogMenus($target, ! $isOwner);
        $katalogByCategory = $katalog->groupBy(fn ($item) => $item->category?->name ?? 'Tanpa Kategori');

        return view('artist.profile.katalog', [
            'tanggalGabungFormated' => $tanggalGabungFormated,
            'backUrl'               => $backUrl,
            'katalog'               => $katalog,
            'katalogByCategory'     => $katalogByCategory,
            'isOwner'               => $isOwner,
            'user'                  => $target,
        ]);
    }

    public function portofolio(Request $request, ?User $user = null): View|RedirectResponse
    {
        $viewer = $request->user();
        $target = $user ?? $viewer;

        if (! $target) {
            abort(404);
        }

        $isOwner = $viewer !== null && (int) $viewer->id === (int) $target->id;

        if ($target->role !== 'artist' || (! $isOwner && $target->is_blocked)) {
            if ($isOwner) {
                return redirect()->route('profile');
            }

            abort(404);
        }

        $tanggalGabungFormated = $this->formatJoinDate($target);
        $backUrl = $this->resolveBackUrl($isOwner);
        $portofolios = $this->profileService->getArtistPortfolios($target);

        return view('artist.profile.portofolio', [
            'tanggalGabungFormated' => $tanggalGabungFormated,
            'backUrl'               => $backUrl,
            'portofolios'           => $portofolios,
            'isOwner'               => $isOwner,
            'user'                  => $target,
        ]);
    }

    public function settings(Request $request): View
    {
        $user = $request->user()->load('artistProfile');
        $isOwner = true;
        $tanggalGabungFormated = $this->formatJoinDate($user);
        $backUrl = $this->resolveBackUrl(true);
        $artistProfile = $user->role === 'artist' ? $user->artistProfile : null;
        $tosText = $this->profileService->formatTosText($artistProfile);

        return view('artist.profile.setting', compact(
            'tanggalGabungFormated',
            'backUrl',
            'isOwner',
            'user',
            'artistProfile',
            'tosText'
        ));
    }

    public function updatePhoto(UpdateProfilePhotoRequest $request): RedirectResponse
    {
        try {
            $this->profileService->updatePhoto(
                $request->user(),
                $request->file('foto_url')
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->withErrors(['foto_url' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'Foto profil berhasil diperbarui!');
    }

    public function updateBanner(UpdateProfileBannerRequest $request): RedirectResponse
    {
        try {
            $this->profileService->updateBanner(
                $request->user(),
                $request->file('banner_url')
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->withErrors(['banner_url' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'Banner berhasil diperbarui!');
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profileService->updateProfile($request->user(), $request->validated());

        return redirect()->route('profile.setting')->with('success', 'Profil berhasil diperbarui!');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->profileService->updatePassword($request->user(), $request->validated('password'));

        return redirect()->route('profile.setting')->with('success', 'Password berhasil diubah!');
    }

    public function updateArtistProfile(UpdateArtistProfileRequest $request): RedirectResponse
    {
        if ($request->user()->role !== 'artist') {
            abort(403, 'Hanya akun Artist yang dapat mengubah rekening pencairan dan ToS.');
        }

        $this->profileService->updateArtistProfile($request->user(), $request->validated());

        return redirect()->route('profile.setting')->with('success', 'Rekening pencairan dan Syarat & Ketentuan (ToS) berhasil diperbarui!');
    }

    public function showMedia(string $folder, string $filename): StreamedResponse
    {
        return $this->profileService->servePublicMedia($folder, $filename);
    }

    private function formatJoinDate(User $user): string
    {
        return $user->created_at
            ? Carbon::parse($user->created_at)->locale('id')->translatedFormat('d F Y')
            : '-';
    }

    private function resolveBackUrl(bool $isOwner): string
    {
        if ($isOwner) {
            return route('dashboard');
        }

        $previous = url()->previous();
        $prevParts = parse_url($previous);
        $baseParts = parse_url(url('/'));

        if (
            is_array($prevParts)
            && is_array($baseParts)
            && ($prevParts['host'] ?? null) === ($baseParts['host'] ?? null)
            && ($prevParts['port'] ?? null) === ($baseParts['port'] ?? null)
        ) {
            $path = (string) ($prevParts['path'] ?? '');
            if ($path !== '' && $path !== '/profile' && ! str_starts_with($path, '/profile/')) {
                return $previous;
            }
        }

        return route('katalog');
    }
}
