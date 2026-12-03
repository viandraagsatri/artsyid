@extends('layouts.profile_layout')

@section('profile_content')
<div>
    <div class="flex flex-col gap-5">
        <div class="flex flex-row gap-5 overflow-x-auto hide-scrollbar">
            @forelse ($katalog as $item)
                <a href="#{{ $item->category->name ?? 'Tanpa Kategori' }}" class="shrink-0 whitespace-nowrap btn-primary hover:shadow-none px-5 py-2 rounded-full transition-colors bg-gray-100 text-slate-muted hover:bg-gray-200">{{ $item->category->name }}</a>
            @empty
                <p></p>
            @endforelse
        </div>
        @forelse ($katalog as $item)
            <div id="{{ $item->category->name ?? 'Tanpa Kategori' }}" class="flex flex-col gap-5 bg-gray-100 w-full p-5 rounded-2xl">
                <h2 class="font-bold text-2xl">{{ $item->category->name }}</h2>
                <div class="flex flex-row items-start w-full h-fit rounded-xl bg-amber-100 overflow-hidden">
                    <img src="{{ asset('images/logo.png') }}" class="w-1/2 h-50 object-cover" alt="">
                    <div class="flex flex-col flex-1 min-w-0 px-8 py-7">
                        <h3 class="truncate font-bold text-2xl">{{ $item->title }}</h3>
                        <span class="font-medium opacity-75 text-xl">Mulai dari Rp {{ number_format($item->base_price, 0, ',', '.') }}</span>
                        <a href="{{ route('katalog.detail', ['id' => $item->id]) }}" class="btn-primary font-bold text-lg bg-slate-dark text-white rounded-full w-fit px-5 py-2 mt-8">Lihat Detail -></a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full flex flex-col w-full justify-center items-center pt-10 gap-5">
            <span>Kamu belum buat katalog menu nihh, buat dulu yaa</span>
            <img src="{{ asset('images/cry_chibi.png') }}" alt="" class="w-20">
        </div>
        @endforelse
    </div>
</div>
@endsection
