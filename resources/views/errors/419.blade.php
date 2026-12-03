@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Berakhir')
@section('heading', 'Sesi Halaman Sudah Berakhir')
@section('message', 'Halaman ini terlalu lama tidak aktif sehingga formulir tidak dapat diproses. Muat ulang halaman lalu coba kembali.')

@section('actions')
    <button type="button" onclick="window.location.reload()"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        Muat Ulang Halaman
    </button>

    <a href="{{ url('/') }}"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-slate-body hover:text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        Kembali ke Beranda
    </a>
@endsection
