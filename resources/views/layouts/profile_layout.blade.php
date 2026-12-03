@php
    $user = $user ?? Auth::user();
    $isOwner = $isOwner ?? (Auth::id() === $user->id);
    $tanggalGabungFormated = $tanggalGabungFormated ?? \Carbon\Carbon::parse($user->created_at)->locale('id')->translatedFormat('d F Y');
@endphp

@extends('layouts.app')

@section('content')
<div class="flex flex-col bg-bg-light relative min-h-screen">
    <!-- banner -->
    
    <div class="relative w-full h-64">
        <a href="{{ route('dashboard') }}" class="flex justify-center items-center absolute top-4 left-4 w-10 h-10 bg-bg-light/60 rounded-full hover:bg-bg-light/80 transition-all duration-200">
           <i class="fa-solid fa-arrow-left text-slate-dark/70 text-2xl cursor-pointer hover:text-slate-dark transition-all duration-200"></i>
        </a>
        <img src="{{ $user->banner_url ?? asset('images/default_banner.jpg') }}" 
            alt="Banner Profil" 
            class="w-full h-full object-cover">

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
                class="absolute bottom-4 right-4 bg-pastel-100 hover:bg-pastel-300 text-teks/70 hover:text-teks border border-pastel-500 py-2 px-3  rounded-full cursor-pointer shadow-sm transition">
                <i class="fa-solid fa-pencil "></i>
                Ubah Banner
            </label>
        </form>
    </div>

    <div class="grid grid-cols-12 gap-8 mt-8 pl-10 pr-10 relative">
        <!-- kiri -->
        <div class="col-span-4 bg-bg-light p-10 flex flex-col gap-2">
            <div class="relative w-36 h-36 -mt-28">
                <img src="{{ $user->foto_url ?? asset('images/default_profile.jpg') }}" alt="" class="w-full h-full object-cover rounded-full absolute  border-3 border-slate-dark">
                <form action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')
                    
                    <input type="file" 
                        id="fotoInput" 
                        name="foto_url" 
                        accept="image/png, image/jpeg, image/jpg" 
                        class="hidden" 
                        onchange="this.form.submit()">

                    <label for="fotoInput" 
                        class="absolute  top-25 right-0 bg-pastel-100 hover:bg-pastel-300 text-teks/70 hover:text-teks py-2 px-3 rounded-full cursor-pointer shadow-sm transition-all">
                        <i class="fa-solid fa-pencil "></i>
                    </label>
                </form>
            </div>
            @error('foto_url')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
            
            <div class="pt-7 pb-4">
                <h2 class=" font-bold text-slate-dark text-3xl">{{ $user-> name }}</h2>
                <p class="font-light text-sm text-slate-dark opacity-75"> Bergabung pada {{ $tanggalGabungFormated }} </p>
            </div>
            <div class="bg-slate-muted/7 w-full min-h-20 rounded-xl px-5 py-4">
                @if ($user->bio)
                    <p class="text-slate-dark whitespace-pre-line">{{ $user->bio }}</p>
                
                @else
                    <h2 class="text-slate-dark italic opacity-70">Bio belum ditambahkan.</h2>
                @endif
            </div>

        </div>
        <!-- kanan -->
        <div class="col-span-8 bg-bg-light p-6">
            <!-- tab -->
            <div class="border-b border-gray-200 mb-6">
                <nav class="flex gap-6">
                    <a href="{{ $isOwner ? route('profile.katalog') : route('profile.user.katalog', $user->id) }}"
                    class="{{ request()->routeIs('profile.katalog', 'profile.user.katalog') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500' }}">
                        Commission
                    </a>

                    <a href="{{ $isOwner ? route('profile.portofolio') : route('profile.user.portofolio', $user->id) }}"
                    class="{{ request()->routeIs('profile.portofolio', 'profile.user.portofolio') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500' }}">
                        Portofolio
                    </a>

                    @if ($isOwner)
                        <a href="{{ route('profile.setting') }}"
                        class="{{ request()->routeIs('profile.setting') ? 'font-bold text-slate-dark border-b-2 border-slate-dark' : 'text-gray-500' }}">
                            Setting
                        </a>
                    @endif
                </nav>
            </div>
            <div>
                @yield('profile_content')
            </div>
        </div>
    </div> 
</div>

@endsection