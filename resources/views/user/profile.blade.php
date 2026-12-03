@extends('layouts.profile_layout')

@section('profile_content')
<div class="flex flex-col items-center gap-6 py-6">
    <img src="{{ asset('images/cry_chibi.png') }}" alt="" class="w-30 h-30 object-cover">
    @if ($isOwner)
        <span class="text-center">Yahh kamu belum punya etalase artist :< <br>
            Daftar jadi artist terlebih dahulu untuk membuka katalog dan portofolio</span>
        <a href="{{ route('register.artist') }}" class="bg-slate-dark text-white px-4 py-2 rounded-full w-fit hover:opacity-90 transition">
            Daftar jadi artist
        </a>
    @else
        <span class="text-center text-slate-muted">Pengguna ini terdaftar sebagai Client di Artsy ID.</span>
    @endif
</div>
@endsection
