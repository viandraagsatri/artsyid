@php
    $user = $user ?? Auth::user();
    $isOwner = $isOwner ?? (Auth::check() && (int) Auth::id() === (int) $user->id);
    $tanggalGabungFormated = $tanggalGabungFormated ?? ($user->created_at
        ? \Carbon\Carbon::parse($user->created_at)->locale('id')->translatedFormat('d F Y')
        : '-');
    $backUrl = $backUrl ?? ($isOwner ? route('dashboard') : route('katalog'));
@endphp

@extends('layouts.app', ['title' => $user->name . ' - Profil Artsy ID'])

@section('content')
<div class="flex flex-col bg-bg-light relative min-h-screen">
    <!-- banner -->
    <div class="relative w-full h-64">
        <a href="{{ $backUrl }}" title="Kembali" class="flex justify-center items-center absolute top-4 left-4 w-10 h-10 bg-bg-light/60 rounded-full hover:bg-bg-light/80 transition-all duration-200">
            <i class="fa-solid fa-arrow-left text-slate-dark/70 text-2xl cursor-pointer hover:text-slate-dark transition-all duration-200"></i>
        </a>
        <img src="{{ $user->banner_url ?? asset('images/default_banner.jpg') }}"
            alt="Banner Profil"
            class="w-full h-full object-cover">

        @if ($isOwner)
            <form action="{{ route('profile.banner.update') }}" method="POST" enctype="multipart/form-data" class="m-0">
                @csrf
                @method('PATCH')

                <input type="file"
                    id="bannerInput"
                    name="banner_url"
                    accept="image/png, image/jpeg, image/jpg, image/webp"
                    class="hidden"
                    onchange="this.form.submit()">

                <label for="bannerInput"
                    title="Ganti Banner"
                    class="absolute bottom-4 right-4 bg-pastel-100 hover:bg-pastel-300 text-teks/70 hover:text-teks border border-pastel-500 py-2 px-3 rounded-full cursor-pointer shadow-sm transition">
                    <i class="fa-solid fa-pencil"></i>
                    Ubah Banner
                </label>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 mt-8 px-4 sm:px-6 lg:px-10 relative">
        <!-- kiri -->
        <div class="lg:col-span-4 bg-bg-light p-5 sm:p-8 lg:p-10 flex flex-col gap-2">
            <div class="relative w-36 h-36 -mt-28">
                <img src="{{ $user->avatar_url ?? $user->foto_url ?? asset('images/default_profile.jpg') }}" alt="{{ $user->name }}" class="w-full h-full object-cover rounded-full absolute border-3 border-slate-dark">
                @if ($isOwner)
                    <form action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')

                        <input type="file"
                            id="fotoInput"
                            name="foto_url"
                            accept="image/png, image/jpeg, image/jpg, image/webp"
                            class="hidden"
                            onchange="this.form.submit()">

                        <label for="fotoInput"
                            title="Ubah Foto Profil"
                            class="absolute top-25 right-0 bg-pastel-100 hover:bg-pastel-300 text-teks/70 hover:text-teks py-2 px-3 rounded-full cursor-pointer shadow-sm transition-all">
                            <i class="fa-solid fa-pencil"></i>
                        </label>
                    </form>
                @endif
            </div>
            @error('foto_url')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
            @error('banner_url')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror

            <div class="pt-7 pb-4">
                <h1 class="font-bold text-slate-dark text-3xl wrap-break-word">{{ $user->name }}</h1>
                <p class="font-light text-sm text-slate-dark opacity-75">Bergabung pada {{ $tanggalGabungFormated }}</p>
            </div>
            <div class="bg-slate-muted/7 w-full min-h-20 rounded-xl px-5 py-4">
                @if ($user->bio)
                    <p class="text-slate-dark whitespace-pre-line wrap-break-word">{{ $user->bio }}</p>
                @else
                    <h2 class="text-slate-dark italic opacity-70">Bio belum ditambahkan.</h2>
                @endif
            </div>
        </div>

        <!-- kanan -->
        <div class="lg:col-span-8 bg-bg-light p-4 sm:p-6">
            <!-- tab -->
            <div class="border-b border-gray-200 mb-6">
                <nav class="flex flex-wrap gap-6">
                    @if ($user->role === 'artist')
                        <a href="{{ $isOwner ? route('profile.katalog') : route('profile.user.katalog', $user->id) }}"
                            class="pb-2 {{ request()->routeIs('profile.katalog', 'profile.user.katalog') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500 hover:text-slate-dark' }}">
                            Commission
                        </a>

                        <a href="{{ $isOwner ? route('profile.portofolio') : route('profile.user.portofolio', $user->id) }}"
                            class="pb-2 {{ request()->routeIs('profile.portofolio', 'profile.user.portofolio') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500 hover:text-slate-dark' }}">
                            Portofolio
                        </a>
                    @elseif ($user->role === 'user')
                        <a href="{{ $isOwner ? route('profile') : route('profile.user', $user->id) }}"
                            class="pb-2 {{ request()->routeIs('profile', 'profile.user') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500 hover:text-slate-dark' }}">
                            Profil
                        </a>
                    @elseif ($user->role === 'admin')
                        <a href="{{ route('profile') }}"
                            class="pb-2 {{ request()->routeIs('profile') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500 hover:text-slate-dark' }}">
                            Profil Admin
                        </a>
                    @endif

                    @if ($isOwner)
                        <a href="{{ route('profile.setting') }}"
                            class="pb-2 {{ request()->routeIs('profile.setting') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500 hover:text-slate-dark' }}">
                            Setting
                        </a>
                    @endif
                </nav>
            </div>

            @if (session('success'))
                <div role="status" class="mb-5 p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-semibold flex items-center justify-between gap-3">
                    <span class="wrap-break-word">{{ session('success') }}</span>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi"
                        class="cursor-pointer px-2 py-1 rounded-lg hover:bg-emerald-100 font-bold shrink-0">
                        &times;
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-semibold flex items-center justify-between gap-3">
                    <span class="wrap-break-word">{{ $errors->first() }}</span>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan"
                        class="cursor-pointer px-2 py-1 rounded-lg hover:bg-red-100 font-bold shrink-0">
                        &times;
                    </button>
                </div>
            @endif

            <div>
                @yield('profile_content')
            </div>
        </div>
    </div>
</div>
@endsection
