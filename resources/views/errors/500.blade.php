@extends('errors.layout')

@section('code', '500')
@section('title', 'Kendala Server')
@section('heading', 'Terjadi Kendala di Server')
@section('message', 'Sistem sedang mengalami gangguan sementara saat memproses permintaan kamu. Coba muat ulang beberapa saat lagi.')

@section('actions')
    <a href="{{ url('/') }}"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        Kembali ke Beranda
    </a>

    <button type="button" onclick="window.location.reload()"
        class="min-h-11 sm:min-h-10 flex-1 px-4 py-2.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-slate-body hover:text-slate-dark text-xs sm:text-sm font-bold font-heading inline-flex items-center justify-center transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
        Muat Ulang
    </button>
@endsection
