@extends('layouts.app', ['title' => 'Pencairan Dana Artist - Admin Artsy ID'])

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

                    @if (session('success'))
                        <div role="status"
                            class="p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-medium flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-circle-check text-base shrink-0" aria-hidden="true"></i>
                                <span>{{ session('success') }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi"
                                class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg hover:bg-emerald-100 flex items-center justify-center transition">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert"
                            class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-medium flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-triangle-exclamation text-base shrink-0" aria-hidden="true"></i>
                                <span>{{ $errors->first() }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan"
                                class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg hover:bg-rose-100 flex items-center justify-center transition">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                    @endif

                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6">
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Pencairan Dana (Payout)</h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Proses transfer manual dana escrow penuh ke rekening bank artist setelah pesanan selesai dan pelunasan terverifikasi.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-white p-5 rounded-2xl border border-stone-200/90 shadow-2xs flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-xs text-slate-muted font-medium block">Antrean Menunggu Transfer</span>
                                <span class="text-xl sm:text-2xl font-black font-heading {{ $stats['pending_count'] > 0 ? 'text-amber-800' : 'text-slate-dark' }} mt-1 block tabular-nums truncate">
                                    Rp {{ number_format($stats['pending_amount'], 0, ',', '.') }}
                                </span>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="text-[11px] text-slate-muted">{{ $stats['pending_count'] }} antrean menunggu</span>
                                    @if ($stats['missing_bank_pending_count'] > 0)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text">
                                            {{ $stats['missing_bank_pending_count'] }} rekening belum lengkap
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="w-11 h-11 rounded-xl bg-pastel-100 border border-pastel-300 text-amber-900 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-hourglass-half text-base" aria-hidden="true"></i>
                            </div>
                        </div>

                        <div class="bg-white p-5 rounded-2xl border border-stone-200/90 shadow-2xs flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-xs text-slate-muted font-medium block">Total Sudah Ditransfer</span>
                                <span class="text-xl sm:text-2xl font-black font-heading text-emerald-800 mt-1 block tabular-nums truncate">
                                    Rp {{ number_format($stats['processed_amount'], 0, ',', '.') }}
                                </span>
                                <span class="text-[11px] text-slate-muted block mt-1">{{ $stats['processed_count'] }} payout selesai</span>
                            </div>
                            <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-money-bill-transfer text-base" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                            @foreach ($filterTabs as $tab)
                                <a href="{{ $tab['url'] }}"
                                    class="min-h-11 sm:min-h-10 px-3.5 py-2 rounded-xl text-xs font-heading font-bold transition whitespace-nowrap inline-flex items-center gap-1.5 {{ $tab['active'] ? 'bg-pastel-200 text-slate-dark border border-pastel-300 shadow-xs' : 'text-slate-muted hover:text-slate-dark hover:bg-stone-50' }}">
                                    <span>{{ $tab['label'] }}</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $tab['active'] ? 'bg-white text-slate-dark' : 'bg-stone-100 text-slate-muted' }}">{{ $tab['count'] }}</span>
                                </a>
                            @endforeach
                        </div>

                        <form action="{{ route('admin.payouts.index') }}" method="GET" class="flex items-center gap-2">
                            @if ($filters['status'] !== 'all')
                                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                            @endif
                            <label for="payout-search-input" class="sr-only">Cari nomor order, nama artist, email, atau rekening bank</label>
                            <div class="relative flex-1 lg:w-72">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-muted" aria-hidden="true"></i>
                                <input type="text" id="payout-search-input" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari order, artist, bank, rekening..."
                                    class="w-full min-h-11 sm:min-h-10 pl-9 pr-3.5 py-2 rounded-xl text-xs bg-bg-light border border-stone-200 focus:outline-none focus:border-amber-500 focus:bg-white transition text-slate-dark placeholder:text-slate-muted">
                            </div>
                            <button type="submit"
                                class="cursor-pointer min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs font-heading transition">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('admin.payouts.index') }}" aria-label="Reset filter" title="Reset filter"
                                    class="min-h-11 min-w-11 sm:min-h-10 sm:min-w-10 px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-dark text-xs font-bold font-heading inline-flex items-center justify-center transition">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </a>
                            @endif
                        </form>
                    </div>

                    @if (count($payouts) > 0)
                        <!-- Tabel Desktop -->
                        <div class="hidden lg:block bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="border-b border-stone-200 bg-bg-light text-[11px] font-bold font-heading uppercase tracking-wider text-slate-muted">
                                            <th scope="col" class="py-3.5 px-5">Kode &amp; Pesanan</th>
                                            <th scope="col" class="py-3.5 px-4">Artist &amp; Rekening Bank</th>
                                            <th scope="col" class="py-3.5 px-4">Nominal Escrow</th>
                                            <th scope="col" class="py-3.5 px-4">Status &amp; Waktu</th>
                                            <th scope="col" class="py-3.5 px-5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100 text-xs">
                                        @foreach ($payouts as $payout)
                                            <tr class="hover:bg-pastel-50/40 transition">
                                                <td class="py-4 px-5 align-top space-y-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-heading font-bold text-sm text-slate-dark">{{ $payout['payout_code'] }}</span>
                                                        <span class="px-2 py-0.5 rounded-full bg-pastel-100 border border-pastel-300 text-amber-900 text-[10px] font-bold font-heading">
                                                            {{ $payout['stage_label'] }}
                                                        </span>
                                                    </div>
                                                    <p class="font-semibold text-slate-dark">#{{ $payout['order_number'] }} · {{ $payout['menu_title'] }}</p>
                                                    <p class="text-[11px] text-slate-muted">Client: {{ $payout['client_name'] }} · Status Order: {{ $payout['order_status_label'] }}</p>
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-1.5">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-heading font-bold text-slate-dark">{{ $payout['artist_name'] }}</span>
                                                        @if ($payout['artist_is_blocked'])
                                                            <span class="px-2 py-0.5 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[10px] font-bold">
                                                                Akun Diblokir
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-muted">{{ $payout['artist_email'] }}</p>
                                                    @if ($payout['has_complete_bank'])
                                                        <div class="inline-flex flex-wrap items-center gap-1.5 px-2.5 py-1 rounded-lg bg-stone-50 border border-stone-200 text-[11px] text-slate-dark">
                                                            <span class="font-bold">{{ $payout['bank_name'] }}</span>
                                                            <span>·</span>
                                                            <span class="font-mono font-semibold">{{ $payout['account_number'] }}</span>
                                                            <span class="text-slate-muted">a.n {{ $payout['account_holder'] }}</span>
                                                        </div>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[11px] font-bold">
                                                            <i class="fa-solid fa-triangle-exclamation text-[10px]" aria-hidden="true"></i>
                                                            <span>Rekening Belum Lengkap</span>
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="py-4 px-4 align-top whitespace-nowrap space-y-1">
                                                    <span class="font-heading font-black text-sm text-slate-dark tabular-nums block">
                                                        Rp {{ number_format($payout['amount'] - ($payout['amount'] * 0.10), 0, ',', '.') }}
                                                    </span>
                                                    <span class="text-[11px] text-slate-muted block tabular-nums">
                                                        Escrow Lunas: Rp {{ number_format($payout['paid_invoices_total'], 0, ',', '.') }}
                                                    </span>
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-1">
                                                    @if ($payout['status_tone'] === 'emerald')
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border bg-status-success-bg border-status-success-border text-status-success-text text-[11px] font-bold font-heading">
                                                            <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                                            <span>{{ $payout['status_label'] }}</span>
                                                        </span>
                                                        @if ($payout['processed_at_label'])
                                                            <p class="text-[11px] text-slate-muted">Transfer: {{ $payout['processed_at_label'] }}</p>
                                                        @endif
                                                        @if ($payout['processed_by_name'])
                                                            <p class="text-[11px] text-slate-muted">Oleh: {{ $payout['processed_by_name'] }}</p>
                                                        @endif
                                                    @else
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border bg-amber-100 border-amber-300 text-amber-900 text-[11px] font-bold font-heading">
                                                            <i class="fa-solid fa-clock text-[10px]" aria-hidden="true"></i>
                                                            <span>{{ $payout['status_label'] }}</span>
                                                        </span>
                                                        <p class="text-[11px] text-slate-muted">Antre: {{ $payout['created_at_label'] }}</p>
                                                    @endif
                                                </td>

                                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                                    @if ($payout['status'] === 'pending')
                                                        @if ($payout['can_process'])
                                                            <button type="button"
                                                                data-payout-id="{{ $payout['id'] }}"
                                                                data-payout-code="{{ $payout['payout_code'] }}"
                                                                data-order-number="{{ $payout['order_number'] }}"
                                                                data-artist-name="{{ $payout['artist_name'] }}"
                                                                data-bank-summary="{{ $payout['bank_name'] }} · {{ $payout['account_number'] }} a.n {{ $payout['account_holder'] }}"
                                                                data-amount-label="Rp {{ number_format($payout['amount'], 0, ',', '.') }}"
                                                                data-process-url="{{ $payout['process_url'] }}"
                                                                class="js-open-process-modal cursor-pointer min-h-10 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs font-heading shadow-2xs transition">
                                                                <i class="fa-solid fa-paper-plane text-[11px]" aria-hidden="true"></i>
                                                                <span>Proses Transfer</span>
                                                            </button>
                                                        @else
                                                            <span class="inline-block max-w-44 whitespace-normal text-right text-[11px] font-semibold text-status-danger-text bg-status-danger-bg border border-status-danger-border rounded-xl px-3 py-1.5">
                                                                {{ $payout['blocked_process_reason'] }}
                                                            </span>
                                                        @endif
                                                    @elseif ($payout['has_proof'])
                                                        <button type="button"
                                                            data-proof-url="{{ $payout['proof_url'] }}"
                                                            data-proof-title="Bukti Transfer {{ $payout['payout_code'] }}"
                                                            data-proof-is-pdf="{{ $payout['proof_is_pdf'] ? '1' : '0' }}"
                                                            class="js-open-proof-modal cursor-pointer min-h-10 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-slate-dark font-bold text-xs font-heading transition">
                                                            <i class="fa-solid fa-receipt text-[11px]" aria-hidden="true"></i>
                                                            <span>Lihat Bukti Transfer</span>
                                                        </button>
                                                    @else
                                                        <span class="text-[11px] text-slate-muted">Selesai</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Kartu Mobile & Tablet -->
                        <div class="lg:hidden space-y-4">
                            @foreach ($payouts as $payout)
                                <article class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-4">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h2 class="text-sm font-black font-heading text-slate-dark">{{ $payout['payout_code'] }}</h2>
                                                <span class="px-2 py-0.5 rounded-full bg-pastel-100 border border-pastel-300 text-amber-900 text-[10px] font-bold font-heading">
                                                    {{ $payout['stage_label'] }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-muted mt-1">#{{ $payout['order_number'] }} · {{ $payout['menu_title'] }}</p>
                                        </div>
                                        @if ($payout['status_tone'] === 'emerald')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border bg-status-success-bg border-status-success-border text-status-success-text text-[11px] font-bold font-heading">
                                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $payout['status_label'] }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border bg-amber-100 border-amber-300 text-amber-900 text-[11px] font-bold font-heading">
                                                <i class="fa-solid fa-clock text-[10px]" aria-hidden="true"></i>
                                                <span>{{ $payout['status_label'] }}</span>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200/80 space-y-2 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-muted">Nominal Payout</span>
                                            <strong class="text-sm font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($payout['amount'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-muted">Artist</span>
                                            <span class="font-bold text-slate-dark">{{ $payout['artist_name'] }}</span>
                                        </div>
                                        <div>
                                            <span class="text-slate-muted block mb-1">Rekening Tujuan</span>
                                            @if ($payout['has_complete_bank'])
                                                <p class="font-semibold text-slate-dark">
                                                    {{ $payout['bank_name'] }} · {{ $payout['account_number'] }} a.n {{ $payout['account_holder'] }}
                                                </p>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[11px] font-bold">
                                                    Rekening Belum Lengkap
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-stone-100 text-[11px] text-slate-muted">
                                        @if ($payout['status'] === 'processed' && $payout['processed_at_label'])
                                            <span>Ditransfer: {{ $payout['processed_at_label'] }}</span>
                                        @else
                                            <span>Masuk antrean: {{ $payout['created_at_label'] }}</span>
                                        @endif

                                        @if ($payout['status'] === 'pending')
                                            @if ($payout['can_process'])
                                                <button type="button"
                                                    data-payout-id="{{ $payout['id'] }}"
                                                    data-payout-code="{{ $payout['payout_code'] }}"
                                                    data-order-number="{{ $payout['order_number'] }}"
                                                    data-artist-name="{{ $payout['artist_name'] }}"
                                                    data-bank-summary="{{ $payout['bank_name'] }} · {{ $payout['account_number'] }} a.n {{ $payout['account_holder'] }}"
                                                    data-amount-label="Rp {{ number_format($payout['amount'], 0, ',', '.') }}"
                                                    data-process-url="{{ $payout['process_url'] }}"
                                                    class="js-open-process-modal cursor-pointer min-h-11 w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs font-heading transition">
                                                    <i class="fa-solid fa-paper-plane text-[11px]" aria-hidden="true"></i>
                                                    <span>Proses Transfer</span>
                                                </button>
                                            @else
                                                <span class="w-full text-xs font-semibold text-status-danger-text bg-status-danger-bg border border-status-danger-border rounded-xl px-3 py-2">
                                                    {{ $payout['blocked_process_reason'] }}
                                                </span>
                                            @endif
                                        @elseif ($payout['has_proof'])
                                            <button type="button"
                                                data-proof-url="{{ $payout['proof_url'] }}"
                                                data-proof-title="Bukti Transfer {{ $payout['payout_code'] }}"
                                                data-proof-is-pdf="{{ $payout['proof_is_pdf'] ? '1' : '0' }}"
                                                class="js-open-proof-modal cursor-pointer min-h-11 w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-slate-dark font-bold text-xs font-heading transition">
                                                <i class="fa-solid fa-receipt text-[11px]" aria-hidden="true"></i>
                                                <span>Lihat Bukti Transfer</span>
                                            </button>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                <i class="fa-solid fa-money-bill-transfer" aria-hidden="true"></i>
                            </div>
                            <h2 class="font-heading font-bold text-base text-slate-dark">
                                {{ $hasActiveFilters ? 'Tidak Ada Payout yang Cocok' : 'Belum Ada Antrean Pencairan Dana' }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                {{ $hasActiveFilters
                                    ? 'Ubah filter status atau kata kunci pencarian untuk melihat daftar pencairan dana lainnya.'
                                    : 'Antrean pencairan dana akan otomatis muncul setelah client menyelesaikan pelunasan akhir pada pesanannya.' }}
                            </p>
                            @if ($hasActiveFilters)
                                <div class="pt-2">
                                    <a href="{{ route('admin.payouts.index') }}" class="btn-secondary min-h-11 text-xs">Tampilkan Semua Payout</a>
                                </div>
                            @endif
                        </div>
                    @endif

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
    </div>

    <!-- Modal Proses Transfer Payout -->
    <div id="process-payout-modal"
        data-auto-open-payout="{{ old('payout_id') }}"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/60 backdrop-blur-xs"
        role="dialog" aria-modal="true" aria-labelledby="process-payout-modal-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-xl max-w-lg w-full p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="process-payout-modal-title" class="text-base sm:text-lg font-bold font-heading text-slate-dark">Proses Transfer Pencairan Dana</h3>
                    <p id="process-payout-subtitle" class="text-xs text-slate-muted mt-0.5">Unggah bukti transfer bank ke rekening artist.</p>
                </div>
                <button type="button" id="close-process-modal-btn" aria-label="Tutup modal proses payout"
                    class="cursor-pointer min-w-11 min-h-11 sm:min-w-9 sm:min-h-9 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-slate-dark flex items-center justify-center">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-4 rounded-xl bg-pastel-100 border border-pastel-300 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-amber-900 font-semibold">Nominal Transfer</span>
                    <strong id="process-payout-amount" class="text-base font-black font-heading text-slate-dark tabular-nums">Rp 0</strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-amber-900 font-semibold">Artist Penerima</span>
                    <strong id="process-payout-artist" class="text-slate-dark">-</strong>
                </div>
                <div class="pt-1.5 border-t border-pastel-300/80">
                    <span class="text-[11px] text-amber-900 block">Rekening Bank Tujuan</span>
                    <strong id="process-payout-bank" class="text-slate-dark block mt-0.5">-</strong>
                </div>
            </div>

            <form id="process-payout-form" action="#" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="payout_id" id="process-payout-id-input" value="{{ old('payout_id') }}">

                <div>
                    <label for="proof-of-transfer-input" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                        Bukti Transfer (JPG, PNG, WEBP, atau PDF, maks. 5 MB) <span class="text-status-danger-text">*</span>
                    </label>
                    <input type="file" id="proof-of-transfer-input" name="proof_of_transfer"
                        accept=".jpg,.jpeg,.png,.webp,.pdf" required
                        class="w-full min-h-11 rounded-xl border border-stone-200 bg-bg-light px-3 py-2 text-xs text-slate-dark file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-pastel-200 file:text-slate-dark file:font-bold file:font-heading file:cursor-pointer">
                    @error('proof_of_transfer')
                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-stone-100">
                    <button type="button" id="cancel-process-modal-btn"
                        class="cursor-pointer min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body">
                        Batal
                    </button>
                    <button type="submit" id="submit-process-modal-btn"
                        class="cursor-pointer min-h-11 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark disabled:opacity-60 disabled:cursor-not-allowed">
                        <span id="submit-process-modal-label">Konfirmasi Sudah Ditransfer</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Pratinjau Bukti Transfer -->
    <div id="proof-preview-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="proof-preview-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-xl max-w-3xl w-full p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h3 id="proof-preview-title" class="text-sm sm:text-base font-bold font-heading text-slate-dark truncate">Bukti Transfer</h3>
                <button type="button" id="close-proof-preview-btn" aria-label="Tutup pratinjau bukti transfer"
                    class="cursor-pointer min-h-11 sm:min-h-9 px-3 py-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-dark">
                    Tutup
                </button>
            </div>

            <div id="proof-image-wrap" class="rounded-xl overflow-hidden border border-stone-200 bg-stone-50">
                <img id="proof-preview-img" src="" alt="Bukti transfer pencairan dana" class="w-full max-h-[70vh] object-contain mx-auto">
            </div>

            <div id="proof-pdf-wrap" class="hidden p-8 rounded-xl border border-stone-200 bg-stone-50 text-center space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-900 flex items-center justify-center mx-auto text-xl">
                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                </div>
                <p class="text-xs sm:text-sm font-bold font-heading text-slate-dark">Bukti Transfer Berformat PDF</p>
                <p class="text-xs text-slate-muted">Klik tombol di bawah untuk membuka atau mengunduh dokumen bukti transfer di tab baru.</p>
            </div>

            <div class="flex justify-end">
                <a id="proof-open-tab-link" href="#" target="_blank" rel="noopener noreferrer"
                    class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading transition">
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                    <span>Buka di Tab Baru</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const processModal = document.getElementById('process-payout-modal');
            const processForm = document.getElementById('process-payout-form');
            const processSubtitle = document.getElementById('process-payout-subtitle');
            const processAmount = document.getElementById('process-payout-amount');
            const processArtist = document.getElementById('process-payout-artist');
            const processBank = document.getElementById('process-payout-bank');
            const processIdInput = document.getElementById('process-payout-id-input');
            const proofFileInput = document.getElementById('proof-of-transfer-input');
            const closeProcessBtn = document.getElementById('close-process-modal-btn');
            const cancelProcessBtn = document.getElementById('cancel-process-modal-btn');
            const submitProcessBtn = document.getElementById('submit-process-modal-btn');
            const submitProcessLabel = document.getElementById('submit-process-modal-label');
            const defaultSubmitLabel = submitProcessLabel ? submitProcessLabel.textContent : 'Konfirmasi Sudah Ditransfer';

            const proofModal = document.getElementById('proof-preview-modal');
            const proofTitle = document.getElementById('proof-preview-title');
            const proofImgWrap = document.getElementById('proof-image-wrap');
            const proofPdfWrap = document.getElementById('proof-pdf-wrap');
            const proofImg = document.getElementById('proof-preview-img');
            const proofTabLink = document.getElementById('proof-open-tab-link');
            const closeProofBtn = document.getElementById('close-proof-preview-btn');

            let activeModal = null;
            let lastFocusedElement = null;
            let isSubmitting = false;

            function openModal(modalEl, focusTarget) {
                if (!modalEl) return;
                lastFocusedElement = document.activeElement;
                activeModal = modalEl;
                modalEl.classList.remove('hidden');
                modalEl.classList.add('flex');
                if (focusTarget && typeof focusTarget.focus === 'function') {
                    focusTarget.focus();
                }
            }

            function closeModal(modalEl) {
                if (!modalEl) return;
                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
                if (activeModal === modalEl) {
                    activeModal = null;
                }
                if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                    lastFocusedElement.focus();
                }
            }

            function openProcessModalForButton(btn) {
                if (!processModal || !processForm || !btn) return;
                const payoutId = btn.getAttribute('data-payout-id') || '';
                const payoutCode = btn.getAttribute('data-payout-code') || '';
                const orderNumber = btn.getAttribute('data-order-number') || '';
                const artistName = btn.getAttribute('data-artist-name') || '';
                const bankSummary = btn.getAttribute('data-bank-summary') || '-';
                const totalAmount = parseInt(btn.getAttribute('data-amount-label'));
                const amountLabel = totalAmount - (totalAmount * 0.10) || 'Rp 0';
                const processUrl = btn.getAttribute('data-process-url') || '#';

                processForm.setAttribute('action', processUrl);
                if (processIdInput) processIdInput.value = payoutId;
                if (processSubtitle) processSubtitle.textContent = payoutCode + ' · Pesanan #' + orderNumber;
                if (processAmount) processAmount.textContent = amountLabel;
                if (processArtist) processArtist.textContent = artistName;
                if (processBank) processBank.textContent = bankSummary;

                openModal(processModal, proofFileInput || closeProcessBtn);
            }

            document.querySelectorAll('.js-open-process-modal').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openProcessModalForButton(btn);
                });
            });

            if (closeProcessBtn && processModal) {
                closeProcessBtn.addEventListener('click', function () { closeModal(processModal); });
            }
            if (cancelProcessBtn && processModal) {
                cancelProcessBtn.addEventListener('click', function () { closeModal(processModal); });
            }
            if (processModal) {
                processModal.addEventListener('click', function (e) { if (e.target === processModal) closeModal(processModal); });

                const autoOpenPayoutId = processModal.getAttribute('data-auto-open-payout');
                if (autoOpenPayoutId) {
                    const targetBtn = document.querySelector('.js-open-process-modal[data-payout-id="' + autoOpenPayoutId + '"]');
                    if (targetBtn) {
                        openProcessModalForButton(targetBtn);
                    }
                }
            }

            if (processForm && submitProcessBtn) {
                processForm.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    submitProcessBtn.disabled = true;
                    if (submitProcessLabel) submitProcessLabel.textContent = 'Memproses Transfer...';
                });
            }

            document.querySelectorAll('.js-open-proof-modal').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!proofModal) return;
                    const proofUrl = btn.getAttribute('data-proof-url') || '#';
                    const isPdf = btn.getAttribute('data-proof-is-pdf') === '1';

                    if (proofTitle) proofTitle.textContent = btn.getAttribute('data-proof-title') || 'Bukti Transfer';
                    if (proofTabLink) proofTabLink.setAttribute('href', proofUrl);

                    if (isPdf) {
                        if (proofImgWrap) proofImgWrap.classList.add('hidden');
                        if (proofPdfWrap) proofPdfWrap.classList.remove('hidden');
                        if (proofImg) proofImg.setAttribute('src', '');
                    } else {
                        if (proofPdfWrap) proofPdfWrap.classList.add('hidden');
                        if (proofImgWrap) proofImgWrap.classList.remove('hidden');
                        if (proofImg) proofImg.setAttribute('src', proofUrl);
                    }

                    openModal(proofModal, closeProofBtn);
                });
            });

            if (closeProofBtn && proofModal) {
                closeProofBtn.addEventListener('click', function () { closeModal(proofModal); });
                proofModal.addEventListener('click', function (e) { if (e.target === proofModal) closeModal(proofModal); });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && activeModal) {
                    closeModal(activeModal);
                }
            });

            window.addEventListener('pageshow', function () {
                isSubmitting = false;
                if (submitProcessBtn) submitProcessBtn.disabled = false;
                if (submitProcessLabel) submitProcessLabel.textContent = defaultSubmitLabel;
            });
        });
    </script>
@endsection
