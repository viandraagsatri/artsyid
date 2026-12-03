@extends('layouts.app', ['title' => 'Tagihan & Perlindungan Dana Escrow - Artsy ID'])

@section('content')
    <div class="relative flex h-dvh overflow-clip bg-bg-light text-slate-body font-sans">

        <div id="sidebar-backdrop"
            class="fixed inset-0 bg-slate-dark/50 backdrop-blur-xs z-20 hidden lg:hidden transition-opacity duration-200">
        </div>

        <div id="sidebar-drawer"
            class="fixed inset-y-0 left-0 z-30 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0">
            @include('layouts.sidebar')
        </div>

        <div class="flex-1 flex flex-col h-dvh overflow-clip min-w-0">
            @include('layouts.header')

            <div id="main-scroll-container" class="flex-1 overflow-y-auto">
                <main class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto pb-16">
                    <div class="bg-white rounded-2xl border border-stone-200/90 p-5 sm:p-6 shadow-2xs">
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Tagihan &amp; Perlindungan Dana Escrow</h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Pembayaran DP dan pelunasan diamankan sistem Escrow Artsy ID via Midtrans hingga karya selesai Anda setujui.
                        </p>
                    </div>

                    @if (session('success'))
                        <div class="p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-medium flex items-center gap-3">
                            <i class="fa-solid fa-circle-check shrink-0" aria-hidden="true"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-medium flex items-center gap-3">
                            <i class="fa-solid fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-medium flex items-center gap-3">
                            <i class="fa-solid fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    @if (! $midtrans['is_configured'])
                        <div class="p-4 rounded-2xl bg-pastel-50 border border-pastel-300 text-amber-900 text-xs sm:text-sm font-medium flex items-start gap-3">
                            <i class="fa-solid fa-circle-info shrink-0 mt-0.5" aria-hidden="true"></i>
                            <span>Pembayaran online sedang tidak aktif sementara. Silakan coba lagi nanti atau hubungi admin jika perlu bantuan.</span>
                        </div>
                    @endif

                    <div id="payment-feedback-banner" class="hidden p-4 rounded-2xl border text-xs sm:text-sm font-medium items-center gap-3" role="status" aria-live="polite">
                        <i id="payment-feedback-icon" class="fa-solid fa-circle-info shrink-0" aria-hidden="true"></i>
                        <span id="payment-feedback-text"></span>
                    </div>

                    <!-- Ringkasan Escrow & Tagihan -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-1.5">
                            <span class="text-xs font-medium text-slate-muted block">Dana Diamankan di Escrow</span>
                            <p class="text-xl sm:text-2xl font-black font-heading text-slate-dark tabular-nums">
                                Rp {{ number_format($summary['escrow_amount'], 0, ',', '.') }}
                            </p>
                            <span class="text-[11px] text-slate-muted block">
                                {{ $summary['escrow_orders_count'] }} pesanan aktif terlindungi
                            </span>
                        </div>

                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-1.5">
                            <span class="text-xs font-medium text-slate-muted block">Total Tagihan Menunggu Bayar</span>
                            <p class="text-xl sm:text-2xl font-black font-heading text-slate-dark tabular-nums">
                                Rp {{ number_format($summary['unpaid_amount'], 0, ',', '.') }}
                            </p>
                            <span class="text-[11px] text-slate-muted block">
                                {{ $summary['unpaid_dp_count'] }} DP · {{ $summary['unpaid_final_count'] }} Pelunasan
                                @if ($summary['unpaid_dynamic_count'] > 0)
                                    · {{ $summary['unpaid_dynamic_count'] }} Pengajuan Add-on (Menunggu Persetujuan)
                                @endif
                            </span>
                        </div>

                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-1.5">
                            <span class="text-xs font-medium text-slate-muted block">Total Transaksi Lunas</span>
                            <p class="text-xl sm:text-2xl font-black font-heading text-slate-dark tabular-nums">
                                Rp {{ number_format($summary['paid_total_amount'], 0, ',', '.') }}
                            </p>
                            <span class="text-[11px] text-slate-muted block">
                                {{ $summary['paid_count'] }} invoice terverifikasi
                            </span>
                        </div>
                    </div>

                    <!-- Filter & Pencarian -->
                    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($filterTabs as $tab)
                                <a href="{{ $tab['url'] }}"
                                    class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-heading transition {{ $tab['active'] ? 'border-pastel-300 bg-pastel-200 text-slate-dark font-bold shadow-xs' : 'border-stone-200 bg-white text-slate-body hover:bg-pastel-50 font-medium' }}">
                                    <span>{{ $tab['label'] }}</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $tab['active'] ? 'bg-white text-slate-dark' : 'bg-stone-100 text-slate-dark' }}">{{ $tab['count'] }}</span>
                                </a>
                            @endforeach
                        </div>

                        <form action="{{ route('user.invoices.index') }}" method="GET" class="flex items-center gap-2 w-full xl:w-auto">
                            @if ($filters['filter'] !== 'all')
                                <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
                            @endif
                            <div class="relative flex items-center grow xl:w-72">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5" aria-hidden="true"></i>
                                <input type="search" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari nomor invoice, order, paket..."
                                    aria-label="Cari tagihan"
                                    class="w-full min-h-11 rounded-xl border border-stone-200 bg-white pl-9 pr-3 py-2 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                            </div>
                            <button type="submit"
                                class="min-h-11 px-4 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark transition cursor-pointer shrink-0">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('user.invoices.index') }}"
                                    class="min-h-11 inline-flex items-center px-3 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-semibold text-slate-muted hover:text-slate-dark transition shrink-0">
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    <!-- Daftar Invoice -->
                    <div class="space-y-4">
                        @forelse ($invoices as $invoice)
                            <article class="bg-white rounded-2xl border {{ $invoice['can_pay'] ? 'border-amber-300' : 'border-stone-200/90' }} p-5 shadow-xs space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-sm font-bold font-heading text-slate-dark">{{ $invoice['invoice_number'] }}</h2>
                                            <span class="px-2 py-0.5 rounded-full bg-stone-100 text-slate-body text-[10px] font-semibold">{{ $invoice['type_label'] }}</span>
                                            @if ($invoice['status_tone'] === 'emerald')
                                                <span class="rounded-full bg-status-success-bg border border-status-success-border text-status-success-text px-2.5 py-0.5 text-[10px] font-bold font-heading">{{ $invoice['status_label'] }}</span>
                                            @elseif ($invoice['status_tone'] === 'rose')
                                                <span class="rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text px-2.5 py-0.5 text-[10px] font-bold font-heading">{{ $invoice['status_label'] }}</span>
                                            @elseif ($invoice['status_tone'] === 'amber')
                                                <span class="rounded-full bg-amber-100 border border-amber-300 text-amber-900 px-2.5 py-0.5 text-[10px] font-bold font-heading">{{ $invoice['status_label'] }}</span>
                                            @elseif ($invoice['status_tone'] === 'sky')
                                                <span class="rounded-full bg-status-info-bg border border-status-info-border text-status-info-text px-2.5 py-0.5 text-[10px] font-bold font-heading">{{ $invoice['status_label'] }}</span>
                                            @else
                                                <span class="rounded-full bg-stone-100 border border-stone-200 text-slate-muted px-2.5 py-0.5 text-[10px] font-bold font-heading">{{ $invoice['status_label'] }}</span>
                                            @endif
                                        </div>

                                        <p class="text-xs text-slate-body">
                                            <strong class="font-heading text-slate-dark">{{ $invoice['menu_title'] }}</strong>
                                            · Pesanan <a href="{{ $invoice['order_url'] }}" class="font-semibold text-slate-dark hover:text-amber-700 underline decoration-stone-300">#{{ $invoice['order_number'] }}</a>
                                            · Artist: {{ $invoice['artist_name'] }}
                                        </p>
                                        <p class="text-[11px] text-slate-muted">
                                            Terbit {{ $invoice['created_at_label'] }}
                                            @if ($invoice['paid_at_label'])
                                                · Dibayar: {{ $invoice['paid_at_label'] }}
                                            @elseif (!empty($invoice['approved_at_label']))
                                                · Disetujui: {{ $invoice['approved_at_label'] }}
                                            @else
                                                · Jatuh tempo: {{ $invoice['due_date_label'] }}
                                            @endif
                                        </p>
                                    </div>

                                    <div class="text-left sm:text-right shrink-0">
                                        <span class="text-[10px] uppercase tracking-wider text-slate-muted block font-heading font-bold">Total Tagihan</span>
                                        <strong class="text-lg font-black font-heading text-slate-dark tabular-nums">
                                            Rp {{ number_format($invoice['amount'], 0, ',', '.') }}
                                        </strong>
                                    </div>
                                </div>

                                <details class="rounded-xl border border-stone-200/80 bg-stone-50/70">
                                    <summary class="min-h-11 sm:min-h-9 px-4 py-2 flex items-center justify-between gap-2 text-xs font-bold font-heading text-slate-dark cursor-pointer select-none">
                                        <span>Rincian Tagihan ({{ count($invoice['items']) }} item)</span>
                                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-muted" aria-hidden="true"></i>
                                    </summary>

                                    <div class="px-4 pb-3.5 pt-2 border-t border-stone-200/70 space-y-2.5 text-xs">
                                        @if (count($invoice['items']) > 0)
                                            <ul class="space-y-1.5">
                                                @foreach ($invoice['items'] as $item)
                                                    <li class="flex items-start justify-between gap-3">
                                                        <span class="text-slate-body">{{ $item['name'] }}{{ $item['qty'] > 1 ? ' x' . $item['qty'] : '' }}</span>
                                                        <span class="font-semibold text-slate-dark tabular-nums shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="text-slate-muted">Tidak ada rincian item tambahan.</p>
                                        @endif

                                        @if ($invoice['latest_payment'])
                                            <div class="pt-2 border-t border-dashed border-stone-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-muted">
                                                <span>Ref Transaksi: <strong class="text-slate-dark">{{ $invoice['latest_payment']['transaction_id'] }}</strong></span>
                                                <span>Metode: <strong class="text-slate-dark">{{ $invoice['latest_payment']['method_label'] }}</strong> ({{ $invoice['latest_payment']['status_label'] }})</span>
                                            </div>
                                        @endif
                                    </div>
                                </details>

                                <div class="pt-2 border-t border-stone-100 flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-[11px] text-slate-muted">
                                        @if ($invoice['status'] === 'paid')
                                            Pembayaran telah terverifikasi di sistem Escrow Artsy ID.
                                        @elseif (!empty($invoice['is_approved_merged']))
                                            Biaya add-on dinamis telah disetujui dan digabung ke invoice pelunasan akhir.
                                        @elseif (!empty($invoice['is_dynamic']) && $invoice['status'] === 'unpaid')
                                            Setujui atau tolak biaya tambahan ini melalui halaman Detail Pesanan.
                                        @elseif ($invoice['can_pay'])
                                            Klik bayar untuk membuka jendela pembayaran aman Midtrans Snap.
                                        @elseif (!empty($invoice['can_reissue_final']))
                                            Batas waktu tagihan pelunasan berakhir. Terbitkan ulang tagihan untuk melanjutkan pembayaran.
                                        @else
                                            Tagihan ini sudah tidak aktif untuk pembayaran baru.
                                        @endif
                                    </span>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ $invoice['order_url'] }}"
                                            class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 px-3.5 py-2 text-xs font-bold font-heading text-slate-dark transition">
                                            <span>Detail Pesanan</span>
                                            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                        </a>

                                        @if ($invoice['can_view_receipt'])
                                            <a href="{{ $invoice['receipt_url'] }}"
                                                class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white hover:bg-pastel-50 px-3.5 py-2 text-xs font-bold font-heading text-slate-dark transition">
                                                <i class="fa-solid fa-file-invoice text-[11px]" aria-hidden="true"></i>
                                                <span>Lihat Kwitansi</span>
                                            </a>
                                        @endif

                                        @if ($invoice['can_sync'] && $midtrans['is_configured'])
                                            <button type="button"
                                                data-sync-url="{{ $invoice['sync_url'] }}"
                                                data-invoice-number="{{ $invoice['invoice_number'] }}"
                                                class="js-sync-payment-btn min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 px-3.5 py-2 text-xs font-bold font-heading text-slate-dark transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                <i class="fa-solid fa-rotate text-[11px]" aria-hidden="true"></i>
                                                <span>Cek Status</span>
                                            </button>
                                        @endif

                                        @if ($invoice['can_pay'])
                                            <button type="button"
                                                data-pay-url="{{ $invoice['pay_url'] }}"
                                                data-sync-url="{{ $invoice['sync_url'] }}"
                                                data-invoice-number="{{ $invoice['invoice_number'] }}"
                                                {{ ! $midtrans['is_configured'] ? 'disabled title="Konfigurasi Midtrans belum aktif"' : '' }}
                                                class="js-pay-invoice-btn min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 px-4 py-2 text-xs font-bold font-heading text-slate-dark shadow-2xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                <i class="fa-solid fa-shield-halved text-[11px]" aria-hidden="true"></i>
                                                <span>{{ $invoice['pay_cta_label'] }}</span>
                                            </button>
                                        @elseif (!empty($invoice['can_reissue_final']))
                                            <form action="{{ $invoice['reissue_url'] }}" method="POST" class="js-lock-on-submit" data-busy-text="Menerbitkan...">
                                                @csrf
                                                <button type="submit"
                                                    class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 px-4 py-2 text-xs font-bold font-heading text-slate-dark shadow-2xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                    <i class="fa-solid fa-file-circle-plus text-[11px]" aria-hidden="true"></i>
                                                    <span>Terbitkan Ulang Pelunasan</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                    <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                </div>
                                <h2 class="font-heading font-bold text-base text-slate-dark">
                                    {{ $hasActiveFilters ? 'Tidak Ada Invoice yang Cocok' : 'Belum Ada Tagihan Invoice' }}
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                    {{ $hasActiveFilters ? 'Coba ubah filter status atau kata kunci pencarian Anda.' : 'Tagihan DP akan otomatis terbit setelah pesanan instant dibuat atau permintaan komisi custom Anda diterima artist.' }}
                                </p>
                                <div class="pt-2">
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('user.invoices.index') }}" class="btn-secondary min-h-11 text-xs">Atur Ulang Filter</a>
                                    @else
                                        <a href="{{ route('katalog') }}" class="btn-primary min-h-11 text-xs">Jelajahi Katalog Komisi</a>
                                    @endif
                                </div>
                            </div>
                        @endforelse
                    </div>

                    @if ($pagination['has_pages'])
                        <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-stone-200/80">
                            <span class="text-xs text-slate-muted">
                                Menampilkan <strong class="text-slate-dark tabular-nums">{{ $pagination['showing_count'] }}</strong> dari
                                <strong class="text-slate-dark tabular-nums">{{ $pagination['total'] }}</strong> tagihan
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
    </div>

    @if ($midtrans['is_configured'])
        <script src="{{ $midtrans['snap_js_url'] }}" data-client-key="{{ $midtrans['client_key'] }}"></script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
            const feedbackBanner = document.getElementById('payment-feedback-banner');
            const feedbackText = document.getElementById('payment-feedback-text');
            const feedbackIcon = document.getElementById('payment-feedback-icon');

            function showFeedback(message, tone) {
                if (!feedbackBanner || !feedbackText || !feedbackIcon) return;
                feedbackBanner.classList.remove(
                    'hidden',
                    'bg-status-success-bg', 'border-status-success-border', 'text-status-success-text',
                    'bg-status-danger-bg', 'border-status-danger-border', 'text-status-danger-text',
                    'bg-pastel-50', 'border-pastel-300', 'text-amber-900'
                );
                feedbackBanner.classList.add('flex');

                if (tone === 'success') {
                    feedbackBanner.classList.add('bg-status-success-bg', 'border-status-success-border', 'text-status-success-text');
                    feedbackIcon.className = 'fa-solid fa-circle-check shrink-0';
                } else if (tone === 'error') {
                    feedbackBanner.classList.add('bg-status-danger-bg', 'border-status-danger-border', 'text-status-danger-text');
                    feedbackIcon.className = 'fa-solid fa-circle-exclamation shrink-0';
                } else {
                    feedbackBanner.classList.add('bg-pastel-50', 'border-pastel-300', 'text-amber-900');
                    feedbackIcon.className = 'fa-solid fa-circle-info shrink-0';
                }

                feedbackText.textContent = message;
            }

            function extractErrorMessage(data, fallback) {
                if (data && typeof data.message === 'string' && data.message.trim() !== '') {
                    return data.message;
                }
                if (data && data.errors && typeof data.errors === 'object') {
                    const firstKey = Object.keys(data.errors)[0];
                    if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                        return String(data.errors[firstKey][0]);
                    }
                }
                return fallback;
            }

            async function postJson(url) {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({}),
                });
                const data = await response.json().catch(function () { return {}; });
                return { ok: response.ok, data: data };
            }

            function waitMs(ms) {
                return new Promise(function (resolve) {
                    window.setTimeout(resolve, ms);
                });
            }

            async function syncAndNotify(syncUrl, options) {
                const opts = options || {};
                if (!syncUrl) return 'error';

                try {
                    let res = await postJson(syncUrl);
                    let status = res.ok && res.data && res.data.status ? String(res.data.status) : '';

                    if (res.ok && opts.retryOnceIfPending && (status === 'pending' || status === 'unpaid')) {
                        await waitMs(1200);
                        res = await postJson(syncUrl);
                        status = res.ok && res.data && res.data.status ? String(res.data.status) : '';
                    }

                    if (!res.ok) {
                        showFeedback(extractErrorMessage(res.data, 'Gagal memperbarui status pembayaran.'), 'error');
                        return 'error';
                    }

                    if (status === 'settlement' || status === 'paid' || status === 'settled' || status === 'already_settled') {
                        showFeedback(res.data.message || 'Pembayaran berhasil terverifikasi lunas.', 'success');
                        window.setTimeout(function () { window.location.reload(); }, 800);
                        return 'settled';
                    }

                    if (status === 'expire' || status === 'expired' || status === 'cancel' || status === 'deny') {
                        showFeedback(res.data.message || 'Sesi pembayaran sudah tidak aktif.', status === 'deny' ? 'error' : 'info');
                        window.setTimeout(function () { window.location.reload(); }, 900);
                        return 'terminal';
                    }

                    if (opts.silentIfPending && (status === 'pending' || status === 'unpaid')) {
                        showFeedback('Jendela pembayaran ditutup. Jika Anda sudah membayar, klik Cek Status atau muat ulang halaman.', 'info');
                        return 'pending';
                    }

                    showFeedback(res.data.message || 'Status pembayaran masih menunggu penyelesaian.', 'info');
                    return 'pending';
                } catch (_err) {
                    showFeedback('Terjadi gangguan jaringan saat memeriksa status pembayaran.', 'error');
                    return 'error';
                }
            }

            function restoreButton(btn) {
                if (!btn) return;
                const defaultLabel = btn.getAttribute('data-default-label');
                const labelSpan = btn.querySelector('span');
                btn.disabled = false;
                if (labelSpan && defaultLabel !== null) {
                    labelSpan.textContent = defaultLabel;
                }
            }

            document.querySelectorAll('.js-pay-invoice-btn').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    const payUrl = btn.getAttribute('data-pay-url');
                    const syncUrl = btn.getAttribute('data-sync-url');
                    if (!payUrl || btn.disabled) return;

                    const labelSpan = btn.querySelector('span');
                    if (!btn.hasAttribute('data-default-label') && labelSpan) {
                        btn.setAttribute('data-default-label', labelSpan.textContent);
                    }

                    btn.disabled = true;
                    if (labelSpan) labelSpan.textContent = 'Menyiapkan Pembayaran...';

                    try {
                        const res = await postJson(payUrl);
                        if (!res.ok) {
                            showFeedback(extractErrorMessage(res.data, 'Gagal menyiapkan sesi pembayaran Midtrans.'), 'error');
                            restoreButton(btn);
                            return;
                        }

                        if (res.data.already_paid) {
                            showFeedback(res.data.message || 'Pembayaran invoice ini sudah terverifikasi lunas.', 'success');
                            if (labelSpan) labelSpan.textContent = 'Sudah Lunas';
                            window.setTimeout(function () { window.location.reload(); }, 700);
                            return;
                        }

                        if (!res.data.snap_token) {
                            showFeedback('Token pembayaran Midtrans tidak tersedia.', 'error');
                            restoreButton(btn);
                            return;
                        }

                        if (!window.snap || typeof window.snap.pay !== 'function') {
                            showFeedback('Skrip Midtrans Snap belum siap dimuat di browser. Coba muat ulang halaman.', 'error');
                            restoreButton(btn);
                            return;
                        }

                        if (labelSpan) labelSpan.textContent = 'Menunggu Pembayaran...';

                        window.snap.pay(res.data.snap_token, {
                            onSuccess: async function () {
                                if (labelSpan) labelSpan.textContent = 'Memverifikasi Pembayaran...';
                                const outcome = await syncAndNotify(syncUrl, { retryOnceIfPending: true });
                                if (outcome !== 'settled') {
                                    restoreButton(btn);
                                }
                            },
                            onPending: async function () {
                                const outcome = await syncAndNotify(syncUrl);
                                if (outcome !== 'settled') {
                                    restoreButton(btn);
                                }
                            },
                            onError: async function () {
                                const outcome = await syncAndNotify(syncUrl, { silentIfPending: false });
                                if (outcome !== 'settled' && outcome !== 'terminal') {
                                    showFeedback('Proses pembayaran tidak dapat diselesaikan di Midtrans.', 'error');
                                    restoreButton(btn);
                                }
                            },
                            onClose: async function () {
                                if (labelSpan) labelSpan.textContent = 'Memeriksa Status...';
                                const outcome = await syncAndNotify(syncUrl, { silentIfPending: true });
                                if (outcome !== 'settled' && outcome !== 'terminal') {
                                    restoreButton(btn);
                                }
                            }
                        });
                    } catch (_err) {
                        showFeedback('Gagal menghubungi server pembayaran.', 'error');
                        restoreButton(btn);
                    }
                });
            });

            document.querySelectorAll('.js-sync-payment-btn').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    const syncUrl = btn.getAttribute('data-sync-url');
                    if (!syncUrl || btn.disabled) return;

                    const labelSpan = btn.querySelector('span');
                    if (!btn.hasAttribute('data-default-label') && labelSpan) {
                        btn.setAttribute('data-default-label', labelSpan.textContent);
                    }

                    btn.disabled = true;
                    if (labelSpan) labelSpan.textContent = 'Memeriksa...';

                    const outcome = await syncAndNotify(syncUrl);
                    if (outcome !== 'settled' && outcome !== 'terminal') {
                        restoreButton(btn);
                    }
                });
            });

            document.querySelectorAll('.js-lock-on-submit').forEach(function (form) {
                const btn = form.querySelector('button[type="submit"]');
                if (!btn) return;
                const label = btn.querySelector('span');
                const defaultText = label ? label.textContent : '';
                const busyText = form.getAttribute('data-busy-text') || 'Memproses...';
                let isSubmitting = false;

                form.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    btn.disabled = true;
                    if (label) label.textContent = busyText;
                });

                window.addEventListener('pageshow', function () {
                    isSubmitting = false;
                    btn.disabled = false;
                    if (label) label.textContent = defaultText;
                });
            });

            window.addEventListener('pageshow', function () {
                document.querySelectorAll('.js-pay-invoice-btn[data-default-label], .js-sync-payment-btn[data-default-label]').forEach(function (btn) {
                    restoreButton(btn);
                });
            });
        });
    </script>
@endsection
