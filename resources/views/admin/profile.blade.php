@extends('layouts.profile_layout')

@section('profile_content')
<div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-5">
    <div>
        <h2 class="text-lg font-bold font-heading text-slate-dark">Informasi Akun Administrator</h2>
        <p class="text-xs sm:text-sm text-slate-muted mt-1">Ringkasan identitas akun pengelola platform Artsy ID.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div class="rounded-xl bg-bg-light border border-stone-200 p-4">
            <span class="text-xs text-slate-muted block">Nama Lengkap</span>
            <span class="font-semibold text-slate-dark mt-1 block wrap-break-word">{{ $user->name }}</span>
        </div>

        <div class="rounded-xl bg-bg-light border border-stone-200 p-4">
            <span class="text-xs text-slate-muted block">Email</span>
            <span class="font-semibold text-slate-dark mt-1 block wrap-break-word">{{ $user->email }}</span>
        </div>

        <div class="rounded-xl bg-bg-light border border-stone-200 p-4">
            <span class="text-xs text-slate-muted block">Role Akun</span>
            <span class="font-semibold text-slate-dark mt-1 block">Administrator</span>
        </div>

        <div class="rounded-xl bg-bg-light border border-stone-200 p-4">
            <span class="text-xs text-slate-muted block">Tanggal Bergabung</span>
            <span class="font-semibold text-slate-dark mt-1 block">{{ $tanggalGabungFormated }}</span>
        </div>

        <div class="rounded-xl bg-bg-light border border-stone-200 p-4 sm:col-span-2">
            <span class="text-xs text-slate-muted block">Status Akun</span>
            <span class="inline-flex items-center mt-1 px-3 py-1 rounded-full bg-status-success-bg border border-status-success-border text-status-success-text text-xs font-bold">
                {{ $user->is_blocked ? 'Diblokir' : 'Aktif' }}
            </span>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 pt-2">
        <a href="{{ route('profile.setting') }}" class="btn-primary">Pengaturan Akun &amp; Password</a>
        <a href="{{ route('dashboard') }}" class="btn-secondary">Kembali ke Dashboard</a>
    </div>
</div>
@endsection
