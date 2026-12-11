@extends('layouts.app')

@section('title', 'Pencairan Dana Artist - Artsy ID')

@section('content')
    <div class="flex h-dvh overflow-clip bg-bg-light text-slate-body font-sans">

        <div id="sidebar-backdrop"
            class="fixed inset-0 bg-slate-dark/50 backdrop-blur-xs z-20 hidden lg:hidden transition-opacity duration-200">
        </div>

        <div id="sidebar-drawer"
            class="fixed inset-y-0 left-0 z-30 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0">
            @include('layouts.sidebar')
        </div>

        <div id="main-scroll-container" class="flex-1 flex flex-col h-dvh overflow-y-auto min-w-0">
            @include('layouts.header')
            <main class="p-4 sm:p-6 lg:p-8 space-y-8 max-w-7xl w-full mx-auto">
                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-6">
                    <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Pencairan Dana Artist</h1>
                    <p class="text-xs text-slate-muted mt-1">Pantau saldo komisi di escrow dan riwayat pencairan dana oleh admin ke rekening bank Anda.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-medium text-slate-muted">Saldo Menunggu Transfer Admin</p>
                        <h3 class="mt-1 text-2xl font-extrabold text-slate-dark tabular-nums">Rp {{ number_format($stats['pending_total'], 0, ',', '.') }}</h3>
                        <span class="mt-2 inline-flex rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">
                            {{ $stats['pending_count'] }} Pencairan Menunggu Diproses
                        </span>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-medium text-slate-muted">Total Dana Berhasil Dicairkan</p>
                        <h3 class="mt-1 text-2xl font-extrabold text-slate-dark tabular-nums">Rp {{ number_format($stats['processed_total'], 0, ',', '.') }}</h3>
                        <span class="mt-2 inline-flex rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">
                            {{ $stats['processed_count'] }} Kali Payout Selesai
                        </span>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-medium text-slate-muted">
                            Rekening Bank Pencairan
                        </p>

                        <h3 class="mt-1 text-2xl font-extrabold text-slate-dark">
                            {{ $bank['bank_name'] }}
                        </h3>

                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">
                                {{ $bank['account_number'] }}
                                a.n {{ $bank['account_holder'] }}
                            </span>
                            @if (! $bank['has_complete_bank'])
                                <a href="{{ $bank['profile_setting_url'] }}"
                                    class="inline-flex items-center gap-1 rounded-full bg-status-danger-bg border border-status-danger-border px-2.5 py-1 text-[10px] font-bold text-status-danger-text hover:opacity-90 transition">
                                    Lengkapi Rekening
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($filterTabs as $tab)
                            <a href="{{ $tab['url'] }}"
                                class="rounded-xl border px-3.5 py-2.5 text-xs sm:text-sm transition {{ $tab['active'] ? 'border-pastel-300 bg-pastel-200 font-bold text-slate-dark shadow-xs' : 'border-slate-200 bg-white font-medium text-slate-muted hover:bg-stone-50 hover:text-slate-dark' }}">
                                {{ $tab['label'] }} ({{ $tab['count'] }})
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('artist.payouts.index') }}" class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
                        @if ($filters['status'] !== 'all')
                            <input type="hidden" name="status" value="{{ $filters['status'] }}">
                        @endif
                        <input type="search" name="search" value="{{ $filters['search'] }}"
                            placeholder="Cari nomor payout / pesanan..." aria-label="Cari nomor payout atau pesanan"
                            class="w-full flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-dark outline-none placeholder:text-slate-400 focus:border-amber-400 sm:w-64 sm:flex-none sm:text-sm">
                        <button type="submit"
                            class="cursor-pointer rounded-xl border border-pastel-300 bg-pastel-200 hover:bg-pastel-300 px-4 py-2.5 text-xs font-bold font-heading text-slate-dark transition sm:text-sm">
                            Cari
                        </button>
                        @if ($hasActiveFilters)
                            <a href="{{ route('artist.payouts.index') }}"
                                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-muted hover:bg-stone-50 hover:text-slate-dark transition sm:text-sm">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>

                @forelse ($payouts as $payout)
                    @php
                        $statusClass = $payout['is_pending']
                            ? 'border border-amber-300 bg-amber-100 text-amber-800'
                            : 'border border-emerald-300 bg-emerald-50 text-emerald-700';

                        $cardBorder = $payout['is_pending']
                            ? 'border-2 border-amber-500'
                            : 'border border-slate-200';
                    @endphp

                    <article
                        data-payout-card
                        data-status="{{ $payout['status'] }}"
                        class="rounded-[20px] {{ $cardBorder }} bg-white p-5 sm:p-6 shadow-sm">

                        <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
                                    <h3 class="font-extrabold text-slate-dark">{{ $payout['payout_code'] }}</h3>
                                    <span class="text-slate-muted">• Pesanan #{{ $payout['order_number'] }}</span>
                                    <span class="rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">{{ $payout['stage_label'] }}</span>
                                </div>

                                <p class="mt-4 text-xs font-bold text-slate-dark sm:text-sm">
                                    Client: {{ $payout['client_name'] }}
                                    <span class="font-normal text-slate-muted">• {{ $payout['menu_title'] }}</span>
                                </p>
                                <p class="mt-1 text-xs text-slate-muted">
                                    @if ($payout['is_pending'])
                                        Diajukan pada {{ $payout['created_at_label'] }}
                                    @elseif ($payout['processed_at_label'])
                                        Ditransfer oleh Admin{{ $payout['processed_by_name'] ? ' (' . $payout['processed_by_name'] . ')' : '' }} pada {{ $payout['processed_at_label'] }}
                                    @else
                                        Berhasil ditransfer
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                                <span class="rounded-full px-3 py-1.5 text-[10px] font-bold uppercase sm:text-xs {{ $statusClass }}">{{ $payout['status_label'] }}</span>
                                <p class="text-base font-extrabold text-slate-dark tabular-nums">Rp {{ number_format($payout['amount'] - ($payout['amount'] * 0.10), 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                            @if ($payout['has_proof'])
                                <a href="{{ $payout['proof_url'] }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 sm:text-sm">
                                    <i class="fa-solid fa-receipt text-[11px]" aria-hidden="true"></i>
                                    <span>{{ $payout['proof_is_pdf'] ? 'Lihat Bukti PDF' : 'Lihat Bukti Transfer' }}</span>
                                </a>
                            @endif
                            <a href="{{ $payout['order_url'] }}"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-dark transition hover:bg-stone-50 sm:text-sm">Detail Pesanan</a>
                        </div>
                    </article>

                @empty
                    @if ($stats['total_count'] === 0)
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-8 text-center space-y-3">
                            <div class="w-12 h-12 rounded-full bg-pastel-100 text-amber-700 flex items-center justify-center mx-auto text-xl">
                                <i class="fa-solid fa-wallet" aria-hidden="true"></i>
                            </div>
                            <h4 class="font-heading font-bold text-sm text-slate-dark">Tidak Ada Riwayat Pencairan</h4>
                            <p class="text-xs text-slate-muted max-w-sm mx-auto">
                                Riwayat pencairan dana akan muncul di sini setelah admin memproses pencairan dari saldo escrow Anda.
                            </p>
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-8 text-center space-y-3">
                            <h4 class="font-heading font-bold text-base text-slate-dark">Belum ada payout yang cocok</h4>
                            <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                Ubah kata kunci pencarian atau pilih tab kategori payout lainnya.
                            </p>
                            <div class="pt-1">
                                <a href="{{ route('artist.payouts.index') }}"
                                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-dark transition hover:bg-stone-50">
                                    Reset Filter
                                </a>
                            </div>
                        </div>
                    @endif
                @endforelse

                @if ($pagination['has_pages'])
                    <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-stone-200/80">
                        <span class="text-xs text-slate-muted">
                            Menampilkan <strong class="text-slate-dark tabular-nums">{{ $pagination['showing_count'] }}</strong> dari
                            <strong class="text-slate-dark tabular-nums">{{ $pagination['total'] }}</strong> pencairan dana
                        </span>

                        <div class="flex flex-wrap items-center gap-1.5 text-xs font-heading">
                            @if ($pagination['prev_url'])
                                <a href="{{ $pagination['prev_url'] }}" class="min-h-11 sm:min-h-9 px-3 py-2 rounded-xl bg-white text-slate-body hover:bg-pastel-100 hover:text-slate-dark border border-stone-200 transition font-medium shadow-xs inline-flex items-center gap-1">
                                    <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i>
                                    <span>Sebelumnya</span>
                                </a>
                            @else
                                <span class="min-h-11 sm:min-h-9 px-3 py-2 rounded-xl bg-stone-100 text-slate-400 cursor-not-allowed inline-flex items-center gap-1">
                                    <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i>
                                    <span>Sebelumnya</span>
                                </span>
                            @endif

                            @foreach ($pagination['pages'] as $pageItem)
                                @if (($pageItem['type'] ?? 'page') === 'ellipsis')
                                    <span aria-hidden="true" class="min-w-11 min-h-11 sm:min-w-9 sm:min-h-9 inline-flex items-center justify-center text-slate-muted select-none">...</span>
                                @elseif ($pageItem['active'])
                                    <span aria-current="page" class="min-w-11 min-h-11 sm:min-w-9 sm:min-h-9 rounded-xl bg-pastel-200 text-slate-dark font-bold border border-pastel-300 shadow-xs inline-flex items-center justify-center tabular-nums">{{ $pageItem['number'] }}</span>
                                @else
                                    <a href="{{ $pageItem['url'] }}" class="min-w-11 min-h-11 sm:min-w-9 sm:min-h-9 rounded-xl bg-white text-slate-body hover:bg-pastel-100 hover:text-slate-dark border border-stone-200 transition font-medium inline-flex items-center justify-center tabular-nums">{{ $pageItem['number'] }}</a>
                                @endif
                            @endforeach

                            @if ($pagination['next_url'])
                                <a href="{{ $pagination['next_url'] }}" class="min-h-11 sm:min-h-9 px-3 py-2 rounded-xl bg-white text-slate-body hover:bg-pastel-100 hover:text-slate-dark border border-stone-200 transition font-medium shadow-xs inline-flex items-center gap-1">
                                    <span>Selanjutnya</span>
                                    <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            @else
                                <span class="min-h-11 sm:min-h-9 px-3 py-2 rounded-xl bg-stone-100 text-slate-400 cursor-not-allowed inline-flex items-center gap-1">
                                    <span>Selanjutnya</span>
                                    <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                                </span>
                            @endif
                        </div>
                    </div>
                @endif
            </main>
        </div>
    </div>
@endsection
