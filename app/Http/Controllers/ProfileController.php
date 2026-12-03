<?php

namespace App\Http\Controllers;


use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileBannerRequest;
use App\Http\Requests\UpdateProfilePhotoRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\CommissionMenu;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ProfileController extends Controller
{
    public function index(?User $user = null) {
        $user = $user ?? Auth::user();
        $isOwner = Auth::id() === $user->id;

        $role = $user->role;
        $tanggalGabung = $user->created_at;
        $tanggalGabungFormated = Carbon::parse($tanggalGabung)->locale('id')->translatedFormat('d F Y');

        if ($role == 'user') {
            return view('user.profile', compact('user', 'isOwner', 'tanggalGabungFormated'));
        } elseif ($role == 'admin') {
            if (!$isOwner) {
                abort(404);
            }
            return view('admin.profile', compact('user', 'isOwner', 'tanggalGabungFormated'));
        } elseif ($role == 'artist') {
            return $isOwner
                ? redirect()->route('profile.katalog')
                : redirect()->route('profile.user.katalog', $user->id);
        }
        abort(404);
    }

    public function katalog(?User $user = null) 
    {
        $user = $user ?? Auth::user();
        $isOwner = Auth::id() === $user->id;

        $tanggalGabung = $user -> created_at;
        $tanggalGabungFormated = Carbon::parse($tanggalGabung)->locale('id')->translatedFormat('d F Y');
        
        if ($user->role !== 'artist') {
            return redirect()->route('profile');
        }

        $katalog = CommissionMenu::with('category')
            ->where('artist_id', $user->id)
            ->get();

        return view('artist.profile.katalog', compact('tanggalGabungFormated', 'katalog', 'isOwner', 'user'));
    }

    public function portofolio(?User $user = null) 
    {
        $user = $user ?? Auth::user();
        $isOwner = Auth::id() === $user->id;
    
        if ($user->role !== 'artist') {
            return redirect()->route('profile');
        }
        $tanggalGabung = $user -> created_at;
        $tanggalGabungFormated = Carbon::parse($tanggalGabung)->locale('id')->translatedFormat('d F Y');
        

        $portofolios = Portfolio::where('artist_id', $user->id)
                                ->latest()
                                ->get();

        return view('artist.profile.portofolio', compact('tanggalGabungFormated', 'portofolios', 'isOwner','user'));
    }

    public function settings() 
    {
        $user = Auth::user();
        $isOwner = true;
        $tanggalGabung = $user -> created_at;
        $tanggalGabungFormated = Carbon::parse($tanggalGabung)->locale('id')->translatedFormat('d F Y');
        
        return view('artist.profile.setting', compact('tanggalGabungFormated', 'isOwner', 'user'));
    }

    public function updatePhoto(UpdateProfilePhotoRequest $request, ProfileService $profileService)
    {
        $profileService->updatePhoto(
            Auth::user(),
            $request->file('foto_url')
        );

        return redirect()->back()->with('success', 'Foto profil berhasil diperbarui!');
    }
    
    public function updatebanner(UpdateProfileBannerRequest $request, ProfileService $profileService)
    {
        $profileService->updateBanner(
            Auth::user(),
            $request->file('banner_url')
        );

        return redirect()->back()->with('success', 'Banner berhasil diperbarui!');
    }

    public function updateProfile(UpdateProfileRequest $request, ProfileService $service)
    {
        if (Auth::user()->role !== 'artist') {
            return redirect()->route('profile');
        }

        $user = User::findOrFail(Auth::id());
        $service->updateProfile($user, $request->validated());

        return redirect()->route('profile.setting')->with('success', 'Profil berhasil diperbarui!');
    }

    public function updatePassword(UpdatePasswordRequest $request, ProfileService $service)
    {
        if (Auth::user()->role !== 'artist') {
            return redirect()->route('profile');
        }

        $user = User::findOrFail(Auth::id());
        $service->updatePassword($user, $request->validated('password'));

        return back()->with('success', 'Password berhasil diubah!');
    }
}
