@extends('layouts.app', ['title' => 'Pengawasan Semua Pesanan - Admin Artsy ID'])

@section('content')
    <div class="flex h-dvh overflow-clip bg-bg-light text-slate-body font-sans">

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
                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-6">
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">
                            Semua Pesanan &amp; Refund Manual
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Pantau seluruh transaksi komisi Client dan Artist, mediasi chat dan progres, hentikan pesanan bermasalah, dan proses transfer refund Escrow.
                        </p>
                    </div>

                    @if (session('success'))
                        <div class="p-4 rounded-xl border text-xs sm:text-sm bg-status-success-bg border-status-success-border text-status-success-text">
                            <i class="fa-solid fa-circle-check mr-1.5" aria-hidden="true"></i>{{ session('success') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-4 rounded-xl border text-xs sm:text-sm bg-status-danger-bg border-status-danger-border text-status-danger-text">
                            <i class="fa-solid fa-circle-xmark mr-1.5" aria-hidden="true"></i>{{ $errors->first() }}
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-white rounded-2xl border {{ $stats['needs_refund_count'] > 0 ? 'border-rose-300' : 'border-stone-200/90' }} shadow-2xs p-5 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-xs text-slate-muted font-medium block">Antrean Refund Manual</span>
                                <p class="mt-1 text-2xl font-black font-heading {{ $stats['needs_refund_count'] > 0 ? 'text-status-danger-text' : 'text-slate-dark' }} tabular-nums">
                                    Rp {{ number_format($stats['needs_refund_amount'], 0, ',', '.') }}
                                </p>
                                <span class="mt-1.5 inline-block text-[11px] text-slate-muted">
                                    {{ $stats['needs_refund_count'] }} pesanan perlu transfer refund
                                </span>
                            </div>
                            @if ($stats['needs_refund_count'] > 0)
                                <a href="{{ route('admin.orders.index', ['status' => 'needs_refund']) }}"
                                    class="min-h-10 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs font-bold font-heading text-status-danger-text hover:bg-rose-100 transition shrink-0">
                                    Lihat Antrean
                                </a>
                            @endif
                        </div>

                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5">
                            <span class="text-xs text-slate-muted font-medium block">Total Dana Sudah Di-Refund</span>
                            <p class="mt-1 text-2xl font-black font-heading text-sky-900 tabular-nums">
                                Rp {{ number_format($stats['refunded_total'], 0, ',', '.') }}
                            </p>
                            <span class="mt-1.5 inline-block text-[11px] text-slate-muted">
                                {{ $stats['refunded_count'] }} kali pengembalian dana selesai
                            </span>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-4 sm:p-5 space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($filterTabs as $tab)
                                <a href="{{ $tab['url'] }}"
                                    class="px-3.5 py-2 rounded-xl text-xs font-heading transition border {{ $tab['active'] ? 'bg-pastel-200 text-slate-dark border-pastel-300 font-bold shadow-xs' : 'bg-white text-slate-body border-stone-200 hover:bg-stone-50 font-medium' }}">
                                    <span>{{ $tab['label'] }}</span>
                                    <span class="ml-1 px-1.5 py-0.5 rounded-md text-[10px] tabular-nums {{ $tab['active'] ? 'bg-white/90 text-slate-dark' : 'bg-stone-100 text-slate-muted' }}">
                                        {{ $tab['count'] }}
                                    </span>
                                </a>
                            @endforeach
                        </div>

                        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-center gap-2.5">
                            @if ($filters['status'] !== 'all')
                                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                            @endif
                            <div class="relative flex-1 min-w-60">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
                                </span>
                                <input type="search" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari nomor order, nama/email client atau artist, judul paket..."
                                    aria-label="Cari pesanan"
                                    class="w-full pl-9 pr-4 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark placeholder:text-slate-400 focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">
                            </div>
                            <button type="submit" class="btn-primary min-h-11 sm:min-h-10 px-5 text-xs cursor-pointer">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('admin.orders.index') }}" class="btn-secondary min-h-11 sm:min-h-10 px-4 text-xs">
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    @if (! empty($orders))
                        <div class="hidden lg:block bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-stone-200 bg-bg-light text-[11px] font-bold font-heading uppercase tracking-wider text-slate-muted">
                                            <th scope="col" class="py-3.5 px-5">Pesanan</th>
                                            <th scope="col" class="py-3.5 px-4">Client &amp; Artist</th>
                                            <th scope="col" class="py-3.5 px-4">Nilai &amp; Escrow</th>
                                            <th scope="col" class="py-3.5 px-4">Status &amp; Deadline</th>
                                            <th scope="col" class="py-3.5 px-5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100">
                                        @foreach ($orders as $order)
                                            @php
                                                $toneClass = match ($order['status_tone']) {
                                                    'emerald' => 'bg-status-success-bg text-status-success-text border-status-success-border',
                                                    'rose' => 'bg-status-danger-bg text-status-danger-text border-status-danger-border',
                                                    'sky' => 'bg-sky-50 text-sky-900 border-sky-200',
                                                    'amber' => 'bg-pastel-100 text-amber-900 border-pastel-300',
                                                    default => 'bg-stone-100 text-slate-dark border-stone-200',
                                                };
                                                $isReadyToRefund = $order['needs_refund'] && $order['has_refund_account'];
                                            @endphp
                                            <tr class="hover:bg-pastel-50/40 transition {{ $order['needs_refund'] ? 'bg-rose-50/30' : '' }}">
                                                <td class="py-4 px-5 align-top">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-mono font-bold text-slate-dark">#{{ $order['order_number'] }}</span>
                                                        <span class="px-2 py-0.5 rounded-md bg-stone-100 text-slate-body text-[10px] font-bold">
                                                            {{ $order['request_type_label'] }}
                                                        </span>
                                                    </div>
                                                    <p class="font-heading font-bold text-sm text-slate-dark mt-1">
                                                        {{ $order['menu_title'] }}
                                                    </p>
                                                    <span class="text-[11px] text-slate-muted block mt-0.5">
                                                        {{ $order['category_name'] }} · {{ $order['created_at_label'] }}
                                                    </span>
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-1.5">
                                                    <div>
                                                        <span class="text-[10px] uppercase font-bold text-slate-muted block">Client</span>
                                                        <strong class="text-slate-dark">{{ $order['client_name'] }}</strong>
                                                        <span class="block text-[11px] text-slate-muted">{{ $order['client_email'] }}</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[10px] uppercase font-bold text-slate-muted block">Artist</span>
                                                        <strong class="text-slate-dark">{{ $order['artist_name'] }}</strong>
                                                    </div>
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-1">
                                                    <span class="font-heading font-extrabold text-sm text-slate-dark tabular-nums block">
                                                        Rp {{ number_format($order['total_amount'], 0, ',', '.') }}
                                                    </span>
                                                    <span class="text-[11px] text-slate-muted block tabular-nums">
                                                        Escrow lunas: <strong class="text-slate-dark">Rp {{ number_format($order['paid_total'], 0, ',', '.') }}</strong>
                                                    </span>
                                                    @if ($order['needs_refund'])
                                                        <span class="text-[11px] text-status-danger-text font-bold block tabular-nums">
                                                            Wajib refund: Rp {{ number_format($order['refundable_amount'], 0, ',', '.') }}
                                                        </span>
                                                    @elseif ($order['status'] === 'refunded' && $order['refund_amount'] > 0)
                                                        <span class="text-[11px] text-sky-900 font-bold block tabular-nums">
                                                            Direfund: Rp {{ number_format($order['refund_amount'], 0, ',', '.') }}
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-1.5">
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[11px] font-bold font-heading {{ $toneClass }}">
                                                        {{ $order['status_label'] }}
                                                    </span>
                                                    @if ($order['needs_refund'])
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full {{ $order['has_refund_account'] ? 'bg-status-danger-bg border border-status-danger-border text-status-danger-text' : 'bg-amber-50 border border-amber-200 text-amber-900' }} text-[10px] font-bold font-heading">
                                                            <i class="fa-solid fa-rotate-left text-[9px]" aria-hidden="true"></i>
                                                            <span>{{ $order['has_refund_account'] ? 'Siap Refund' : 'Menunggu Rekening Client' }}</span>
                                                        </span>
                                                    @endif
                                                    @if ($order['is_overdue'])
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold font-heading">
                                                            <i class="fa-solid fa-clock text-[9px]" aria-hidden="true"></i>
                                                            <span>Lewat Deadline</span>
                                                        </span>
                                                    @endif
                                                    <span class="text-[11px] text-slate-muted block">
                                                        Estimasi selesai: {{ $order['deadline_label'] }}
                                                    </span>
                                                </td>

                                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                                    <a href="{{ $order['detail_url'] }}"
                                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl {{ $isReadyToRefund ? 'bg-pastel-200 hover:bg-pastel-300 border border-pastel-300' : 'bg-white hover:bg-stone-50 border border-stone-200' }} text-slate-dark font-bold text-xs font-heading transition">
                                                        <span>{{ $isReadyToRefund ? 'Detail & Proses Refund' : 'Detail & Mediasi' }}</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($orders as $order)
                                @php
                                    $toneClass = match ($order['status_tone']) {
                                        'emerald' => 'bg-status-success-bg text-status-success-text border-status-success-border',
                                        'rose' => 'bg-status-danger-bg text-status-danger-text border-status-danger-border',
                                        'sky' => 'bg-sky-50 text-sky-900 border-sky-200',
                                        'amber' => 'bg-pastel-100 text-amber-900 border-pastel-300',
                                        default => 'bg-stone-100 text-slate-dark border-stone-200',
                                    };
                                    $isReadyToRefund = $order['needs_refund'] && $order['has_refund_account'];
                                @endphp
                                <article class="bg-white rounded-2xl border {{ $isReadyToRefund ? 'border-rose-300' : ($order['needs_refund'] ? 'border-amber-300' : 'border-stone-200/90') }} shadow-2xs p-4 sm:p-5 space-y-3 text-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="font-mono font-bold text-slate-dark">#{{ $order['order_number'] }}</span>
                                            <h3 class="font-heading font-bold text-sm text-slate-dark mt-0.5 truncate">{{ $order['menu_title'] }}</h3>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-bold font-heading shrink-0 {{ $toneClass }}">
                                            {{ $order['status_label'] }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($order['needs_refund'])
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full {{ $order['has_refund_account'] ? 'bg-status-danger-bg border border-status-danger-border text-status-danger-text' : 'bg-amber-50 border border-amber-200 text-amber-900' }} text-[10px] font-bold font-heading">
                                                {{ $order['has_refund_account'] ? 'Siap Refund Rp ' . number_format($order['refundable_amount'], 0, ',', '.') : 'Menunggu Rekening Client (Rp ' . number_format($order['refundable_amount'], 0, ',', '.') . ')' }}
                                            </span>
                                        @endif
                                        @if ($order['is_overdue'])
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold font-heading">
                                                Lewat Deadline
                                            </span>
                                        @endif
                                    </div>

                                    <div class="p-3 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                                        <p class="text-slate-body">Client: <strong class="text-slate-dark">{{ $order['client_name'] }}</strong></p>
                                        <p class="text-slate-body">Artist: <strong class="text-slate-dark">{{ $order['artist_name'] }}</strong></p>
                                        <p class="text-slate-muted">Deadline: {{ $order['deadline_label'] }}</p>
                                    </div>

                                    <div class="flex items-center justify-between gap-3 pt-2 border-t border-stone-100">
                                        <div>
                                            <span class="text-[10px] text-slate-muted block">Total Pesanan</span>
                                            <strong class="font-heading text-sm text-slate-dark tabular-nums">Rp {{ number_format($order['total_amount'], 0, ',', '.') }}</strong>
                                        </div>
                                        <a href="{{ $order['detail_url'] }}"
                                            class="min-h-11 inline-flex items-center justify-center px-4 py-2 rounded-xl {{ $isReadyToRefund ? 'bg-pastel-200 hover:bg-pastel-300 border border-pastel-300' : 'bg-white hover:bg-stone-50 border border-stone-200' }} text-slate-dark font-bold text-xs font-heading transition">
                                            {{ $isReadyToRefund ? 'Proses Refund' : 'Detail & Mediasi' }}
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
                            </div>
                            <h2 class="font-heading font-bold text-base text-slate-dark">
                                {{ $hasActiveFilters ? 'Tidak Ada Pesanan yang Cocok' : 'Belum Ada Pesanan Komisi' }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                {{ $hasActiveFilters
                                    ? 'Ubah filter status atau kata kunci pencarian untuk melihat pesanan lainnya.'
                                    : 'Seluruh pesanan komisi yang masuk di Artsy ID akan tampil di sini.' }}
                            </p>
                            @if ($hasActiveFilters)
                                <div class="pt-2">
                                    <a href="{{ route('admin.orders.index') }}" class="btn-secondary min-h-11 text-xs">Tampilkan Semua Pesanan</a>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($pagination['has_pages'])
                        <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-stone-200/80">
                            <span class="text-xs text-slate-muted">
                                Menampilkan <strong class="text-slate-dark tabular-nums">{{ $pagination['showing_count'] }}</strong> dari
                                <strong class="text-slate-dark tabular-nums">{{ $pagination['total'] }}</strong> pesanan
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
@endsection
