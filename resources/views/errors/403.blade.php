@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('heading', 'Akses Ditolak')

@section('message')
    @if (isset($exception) && trim($exception->getMessage()) !== '')
        {{ $exception->getMessage() }}
    @else
        Kamu tidak memiliki izin untuk membuka halaman atau melakukan aksi ini.
    @endif
@endsection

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

    <button type="button" onclick="window.history.back()"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-slate-body hover:text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        Halaman Sebelumnya
    </button>
@endsection
