@extends('layouts.app')

@section('content')
    <div class="flex h-screen overflow-hidden bg-bg-light text-slate-body font-sans">

        <div id="sidebar-backdrop"
            class="fixed inset-0 bg-slate-dark/50 backdrop-blur-xs z-20 hidden lg:hidden transition-opacity duration-200">
        </div>

        <div id="sidebar-drawer"
            class="fixed inset-y-0 left-0 z-30 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0">
            @include('layouts.sidebar')
        </div>

        <div class="flex-1 flex flex-col h-screen overflow-y-auto min-w-0">
            @include('layouts.header')
            <main class="p-4 sm:p-6 lg:p-8 space-y-8 max-w-7xl w-full mx-auto">
                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-6">
                    <h2 class="text-xl font-bold font-heading text-slate-dark">Pencairan Dana Artist</h2>
                    <p class="text-xs text-slate-muted mt-1">Pantau saldo komisi di escrow dan riwayat pencairan dana oleh admin ke rekening bank Anda.</p>
                </div>
                
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-medium text-slate-muted">Saldo Menunggu Transfer Admin</p>
                        <h3 class="mt-1 text-2xl font-extrabold text-slate-dark">Rp {{ number_format($pendingTotal, 0, ',', '.') }}</h3>
                        <span class="mt-2 inline-flex rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">
                            {{ $pendingDpCount }} DP + {{ $pendingFinalCount }} Pelunasan Menunggu
                        </span>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-medium text-slate-muted">Total Dana Berhasil Dicairkan</p>
                        <h3 class="mt-1 text-2xl font-extrabold text-slate-dark">Rp {{ number_format($processedTotal, 0, ',', '.') }}</h3>
                        <span class="mt-2 inline-flex rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">
                            {{ $completedPayoutCount }} Kali Payout Selesai
                        </span>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-medium text-slate-muted">
                            Rekening Bank Pencairan
                        </p>

                        <h3 class="mt-1 text-2xl font-extrabold text-slate-dark">
                            {{ $artist?->bank_name ?? 'Belum diatur' }}
                        </h3>

                        <span class="mt-2 inline-flex rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">
                            {{ $artist?->account_number ?? '-' }}
                            a.n {{ $artist?->account_holder ?? '-' }}
                        </span>

                    </div>
                </div>

                <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="rounded-xl border border-slate-dark bg-slate-dark px-3.5 py-2.5 text-xs font-bold text-white sm:text-sm">
                            Semua Payout ({{ $payouts->count() }})
                        </button>
                        <button type="button" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-muted sm:text-sm">
                            Menunggu Transfer ({{ $pendingDpCount + $pendingFinalCount }})
                        </button>
                        <button type="button" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-muted sm:text-sm">
                            Selesai Ditransfer ({{ $completedPayoutCount }})
                        </button>
                    </div>

                    <input type="text" placeholder="Cari nomor payout / pesanan..." aria-label="Cari nomor payout atau pesanan"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-dark outline-none placeholder:text-slate-400 focus:border-amber-400 sm:w-64 sm:text-sm">
                </div>

                @forelse ($payouts as $payout)
                    @php
                        $isPending = $payout->status === 'pending';

                        $stageLabel = $payout->payout_stage === 'dp'
                            ? 'Pencairan Tahap 1: DP (50%)'
                            : 'Pencairan Tahap 2: Pelunasan Final';

                        $statusLabel = $isPending
                            ? 'MENUNGGU TRANSFER ADMIN'
                            : 'BERHASIL DITRANSFER';

                        $statusClass = $isPending
                            ? 'border border-amber-300 bg-amber-100 text-amber-800'
                            : 'border border-emerald-300 bg-emerald-50 text-emerald-700';

                        $cardBorder = $isPending
                            ? 'border-2 border-amber-500'
                            : 'border border-slate-200';

                        $clientName = $payout->order?->client?->name ?? 'Client';
                        $orderNumber = $payout->order?->order_number ?? '-';

                        $payoutNumber = 'PO-' .
                            $payout->created_at->format('Y') . '-' .
                            strtoupper($payout->payout_stage === 'dp' ? 'DP' : 'FN') . '-' .
                            str_pad($payout->id, 4, '0', STR_PAD_LEFT);
                    @endphp

                    <article
                        data-payout-card
                        data-status="{{ $payout->status }}"
                        data-search="{{ strtolower($payoutNumber . ' ' . $orderNumber . ' ' . $clientName) }}"
                        class="rounded-[20px] {{ $cardBorder }} bg-white p-5 sm:p-6 shadow-sm">

                        <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
                                    <h3 class="font-extrabold text-slate-dark">{{ $payoutNumber }}</h3>
                                    <span class="text-slate-muted">• Pesanan #{{ $orderNumber }}</span>
                                    <span class="rounded-full bg-stone-50 px-3 py-1.5 text-[10px] font-semibold text-slate-body sm:text-xs">{{ $stageLabel }}</span>
                                </div>

                                <p class="mt-4 text-xs font-bold text-slate-dark sm:text-sm">Client: {{ $clientName }}</p>
                                <p class="mt-1 text-xs text-slate-muted">
                                    @if ($isPending)

                                        Diajukan pada
                                        {{ $payout->created_at->format('d M Y') }}

                                    @else

                                        @if ($payout->processed_at)
                                            Ditransfer oleh Admin pada
                                            {{ $payout->processed_at->format('d M Y') }}
                                        @else
                                            Berhasil ditransfer
                                        @endif

                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                                <span class="rounded-full px-3 py-1.5 text-[10px] font-bold uppercase sm:text-xs {{ $statusClass }}">{{ $statusLabel }}</span>
                                <p class="text-base font-extrabold text-slate-dark">Rp {{ number_format($payout->amount, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="mt-3 flex justify-end">
                            <a href="{{ route('artist.orders.index') }}"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-dark transition hover:bg-stone-50 sm:text-sm">Detail Pesanan</a>
                        </div>
                    </article>

                @empty
                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-full bg-pastel-100 text-amber-700 flex items-center justify-center mx-auto text-xl">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <h4 class="font-heading font-bold text-sm text-slate-dark">Tidak Ada Riwayat Pencairan</h4>
                        <p class="text-xs text-slate-muted max-w-sm mx-auto">
                            Riwayat pencairan dana akan muncul di sini setelah admin memproses pencairan dari saldo escrow Anda.
                        </p>
                    </div>
                @endforelse

                <div id="emptyPayouts"
                    class="hidden min-h-[45vh] w-full flex-col items-center justify-center px-4 text-center">
                    <h2 class="text-3xl sm:text-4xl font-extrabold font-heading text-slate-dark tracking-tight">Belum ada payout yang cocok</h2>
                    <p class="mt-4 text-base sm:text-xl text-slate-muted leading-relaxed">Ubah kata kunci pencarian atau pilih kategori payout lainnya.</p>
                </div>
            </main>
        </div>
    </div>
@endsection
