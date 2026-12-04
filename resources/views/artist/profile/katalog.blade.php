@extends('layouts.profile_layout')

@section('profile_content')
<div>
    <div class="flex flex-col gap-5">
        @if ($katalogByCategory->isNotEmpty())
            <div class="flex flex-row gap-3 sm:gap-5 overflow-x-auto hide-scrollbar pb-1">
                @foreach ($katalogByCategory as $categoryName => $menus)
                    @php
                        $categorySlug = \Illuminate\Support\Str::slug($categoryName) ?: 'tanpa-kategori';
                    @endphp
                    <a href="#kategori-{{ $categorySlug }}" class="shrink-0 whitespace-nowrap btn-primary hover:shadow-none px-5 py-2 rounded-full transition-colors bg-gray-100 text-slate-muted hover:bg-gray-200">
                        {{ $categoryName }}
                    </a>
                @endforeach
            </div>
        @endif

        @forelse ($katalogByCategory as $categoryName => $menus)
            @php
                $categorySlug = \Illuminate\Support\Str::slug($categoryName) ?: 'tanpa-kategori';
            @endphp
            <div id="kategori-{{ $categorySlug }}" class="flex flex-col gap-5 bg-gray-100 w-full p-5 rounded-2xl">
                <h2 class="font-bold text-2xl">{{ $categoryName }}</h2>

                @foreach ($menus as $item)
                    @php
                        $sampleUrl = $item->samples->first()?->image_url;
                        $hasValidSample = is_string($sampleUrl) && (
                            str_starts_with($sampleUrl, 'https://') ||
                            str_starts_with($sampleUrl, 'http://') ||
                            str_starts_with($sampleUrl, '/storage/')
                        );
                        $thumbUrl = $hasValidSample ? $sampleUrl : asset('images/logo.png');
                    @endphp
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-start w-full rounded-xl bg-amber-100 overflow-hidden">
                        <img src="{{ $thumbUrl }}" class="w-full sm:w-1/2 h-48 sm:h-50 object-cover shrink-0" alt="{{ $item->title }}">
                        <div class="flex flex-col flex-1 min-w-0 px-6 sm:px-8 py-6 sm:py-7">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="truncate font-bold text-xl sm:text-2xl">{{ $item->title }}</h3>
                                @if ($isOwner && ! $item->is_active)
                                    <span class="px-2.5 py-0.5 rounded-full bg-stone-200 text-slate-dark text-[11px] font-bold">
                                        Nonaktif
                                    </span>
                                @endif
                            </div>
                            <span class="font-medium opacity-75 text-base sm:text-xl mt-1">Mulai dari Rp {{ number_format((float) $item->base_price, 0, ',', '.') }}</span>
                            <a href="{{ route('katalog.detail', ['id' => $item->id]) }}" class="inline-flex items-center justify-center font-heading font-bold text-sm sm:text-base bg-slate-dark text-white hover:opacity-90 rounded-full w-fit px-5 py-2 mt-6 transition">
                                Lihat Detail -&gt;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="col-span-full flex flex-col w-full justify-center items-center pt-10 gap-5">
                @if ($isOwner)
                    <span>Kamu belum buat katalog menu nihh, buat dulu yaa</span>
                @else
                    <span class="text-slate-muted">Artist ini belum membuka paket komisi saat ini.</span>
                @endif
                <img src="{{ asset('images/cry_chibi.png') }}" alt="" class="w-20">
            </div>
        @endforelse
    </div>
</div>
@endsection
