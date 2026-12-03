@extends('layouts.app', ['title' => 'Pesanan Masuk - Artsy ID'])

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
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Pesanan Masuk</h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Tinjau request komisi custom (terima atau tolak), pantau pembayaran DP client, dan kelola pesanan yang sedang berjalan.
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

                        <form action="{{ route('artist.orders.index') }}" method="GET" class="flex items-center gap-2 w-full xl:w-auto">
                            @if ($filters['filter'] !== 'all')
                                <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
                            @endif
                            <div class="relative flex items-center grow xl:w-72">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5" aria-hidden="true"></i>
                                <input type="search" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari client, nomor order, paket..."
                                    aria-label="Cari pesanan masuk"
                                    class="w-full min-h-11 rounded-xl border border-stone-200 bg-white pl-9 pr-3 py-2 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                            </div>
                            <button type="submit"
                                class="min-h-11 px-4 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark transition cursor-pointer shrink-0">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('artist.orders.index') }}"
                                    class="min-h-11 inline-flex items-center px-3 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-semibold text-slate-muted hover:text-slate-dark transition shrink-0">
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    <div class="space-y-4">
                        @forelse ($orders as $order)
                            <article class="bg-white rounded-2xl border {{ $order['needs_attention'] ? 'border-amber-300' : 'border-stone-200/90' }} p-5 shadow-xs space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($order['client_avatar_url'])
                                            <img src="{{ $order['client_avatar_url'] }}" alt="{{ $order['client_name'] }}" class="w-10 h-10 rounded-full object-cover border border-pastel-300 shrink-0">
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-pastel-200 text-slate-dark font-bold text-xs flex items-center justify-center font-heading shrink-0">
                                                {{ $order['client_initial'] }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h2 class="text-sm font-bold font-heading text-slate-dark truncate">{{ $order['client_name'] }}</h2>
                                                <span class="px-2 py-0.5 rounded-full bg-stone-100 text-slate-body text-[10px] font-semibold">{{ $order['request_type_label'] }}</span>
                                            </div>
                                            <p class="text-[11px] text-slate-muted mt-0.5">
                                                #{{ $order['order_number'] }} · Diajukan {{ $order['created_at_label'] }} · Estimasi selesai {{ $order['deadline_label'] }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2.5 sm:justify-end">
                                        @if ($order['status_tone'] === 'emerald')
                                            <span class="rounded-full bg-status-success-bg border border-status-success-border text-status-success-text px-3 py-1 text-[11px] font-bold font-heading">{{ $order['status_label'] }}</span>
                                        @elseif ($order['status_tone'] === 'rose')
                                            <span class="rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text px-3 py-1 text-[11px] font-bold font-heading">{{ $order['status_label'] }}</span>
                                        @elseif ($order['status_tone'] === 'sky')
                                            <span class="rounded-full bg-status-info-bg border border-status-info-border text-status-info-text px-3 py-1 text-[11px] font-bold font-heading">{{ $order['status_label'] }}</span>
                                        @elseif ($order['status_tone'] === 'amber')
                                            <span class="rounded-full bg-amber-100 border border-amber-300 text-amber-900 px-3 py-1 text-[11px] font-bold font-heading">{{ $order['status_label'] }}</span>
                                        @else
                                            <span class="rounded-full bg-stone-100 border border-stone-200 text-slate-muted px-3 py-1 text-[11px] font-bold font-heading">{{ $order['status_label'] }}</span>
                                        @endif

                                        <div class="text-right">
                                            <strong class="text-sm font-extrabold font-heading text-slate-dark tabular-nums block">Rp {{ number_format($order['total_amount'], 0, ',', '.') }}</strong>
                                            <span class="text-[10px] text-slate-muted tabular-nums">DP {{ $order['dp_percentage'] }}%: Rp {{ number_format($order['dp_amount'], 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-xl bg-stone-50 border border-stone-200/70 px-4 py-3 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-bold font-heading text-slate-dark">{{ $order['menu_title'] }}</p>
                                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-muted">
                                            <span>{{ $order['character_count'] }} Karakter</span>
                                            <span>·</span>
                                            <span>{{ $order['addons_count'] }} Add-on</span>
                                            <span>·</span>
                                            <span>{{ $order['references_count'] }} Referensi</span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-body leading-relaxed">{{ $order['concept_excerpt'] }}</p>
                                    @if (count($order['addon_tags']) > 0)
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            @foreach ($order['addon_tags'] as $tag)
                                                <span class="px-2 py-0.5 rounded-lg bg-white border border-stone-200 text-[11px] text-slate-dark font-medium">
                                                    {{ $tag['title'] }} ({{ $tag['qty'] }}x)
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div>
                                    <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-muted font-heading">Linimasa Progres 4 Tahap</p>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        @foreach ($order['tracks'] as $track)
                                            <div class="rounded-xl border px-3 py-2.5 {{ $track['tone'] === 'emerald' ? 'border-emerald-200 bg-emerald-50/70' : ($track['tone'] === 'amber' ? 'border-amber-300 bg-pastel-100/80' : ($track['tone'] === 'sky' ? 'border-sky-200 bg-sky-50/70' : 'border-stone-200 bg-stone-50')) }}">
                                                <p class="text-xs font-bold font-heading text-slate-dark">{{ $track['step'] }}. {{ $track['name'] }}</p>
                                                <p class="text-[10px] mt-0.5 {{ $track['tone'] === 'emerald' ? 'text-emerald-800 font-semibold' : ($track['tone'] === 'amber' ? 'text-amber-900 font-semibold' : ($track['tone'] === 'sky' ? 'text-sky-800 font-semibold' : 'text-slate-muted')) }}">
                                                    {{ $track['status_label'] }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                @if ($order['notice'])
                                    <div class="rounded-xl px-3.5 py-2.5 text-xs border {{ $order['status_tone'] === 'rose' ? 'bg-status-danger-bg border-status-danger-border text-status-danger-text' : ($order['status_tone'] === 'stone' ? 'bg-stone-100 border-stone-200 text-slate-body' : 'bg-pastel-50 border-pastel-300 text-amber-900') }}">
                                        {{ $order['notice'] }}
                                    </div>
                                @endif

                                <div class="pt-2 border-t border-stone-100 flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-[11px] text-slate-muted">Buka detail untuk memeriksa brief lengkap, referensi, add-on, dan tagihan.</span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($order['can_review'])
                                            <a href="{{ $order['detail_url'] }}"
                                                class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 px-3.5 py-2 text-xs font-bold font-heading text-slate-dark shadow-2xs transition">
                                                <i class="fa-solid fa-clipboard-check text-[11px]" aria-hidden="true"></i>
                                                <span>Tinjau &amp; Konfirmasi</span>
                                            </a>
                                        @else
                                            <a href="{{ $order['detail_url'] }}"
                                                class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 px-3.5 py-2 text-xs font-bold font-heading text-slate-dark transition">
                                                <span>Detail Pesanan</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        @endif

                                        @if ($order['show_tracker_cta'])
                                            <a href="{{ $order['tracker_url'] }}"
                                                class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 px-3.5 py-2 text-xs font-bold font-heading text-slate-dark transition">
                                                <i class="fa-solid fa-stamp text-[11px]" aria-hidden="true"></i>
                                                <span>Kelola Progres</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                    <i class="fa-solid fa-inbox" aria-hidden="true"></i>
                                </div>
                                <h2 class="font-heading font-bold text-base text-slate-dark">
                                    {{ $hasActiveFilters ? 'Tidak Ada Pesanan yang Cocok' : 'Belum Ada Pesanan Masuk' }}
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                    {{ $hasActiveFilters ? 'Coba ubah filter status atau kata kunci pencarian Anda.' : 'Pesanan dari client yang memilih paket menu komisi Anda akan tampil di halaman ini untuk ditinjau dan dikonfirmasi.' }}
                                </p>
                                <div class="pt-2">
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('artist.orders.index') }}" class="btn-secondary min-h-11 text-xs">Atur Ulang Filter</a>
                                    @else
                                        <a href="{{ route('artist.menus.index') }}" class="btn-primary min-h-11 text-xs">Kelola Paket Komisi</a>
                                    @endif
                                </div>
                            </div>
                        @endforelse
                    </div>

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
