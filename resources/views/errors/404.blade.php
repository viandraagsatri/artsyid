@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('heading', 'Halaman Tidak Ditemukan')
@section('message', 'Halaman atau data yang kamu cari tidak ditemukan, sudah dihapus, atau tidak lagi tersedia.')

@section('actions')
    @php
        try {
            $isLoggedIn = auth()->check();
        } catch (\Throwable) {
            $isLoggedIn = false;
        }
    @endphp

    <a href="{{ $isLoggedIn ? url('/dashboard') : url('/') }}"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        {{ $isLoggedIn ? 'Ke Dashboard' : 'Kembali ke Beranda' }}
    </a>

    <a href="{{ url('/katalog') }}"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-slate-body hover:text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        Lihat Katalog
    </a>
@endsection
