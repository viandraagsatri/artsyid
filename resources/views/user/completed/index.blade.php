@extends('layouts.app', ['title' => 'Karya Selesai & Ulasan - Artsy ID'])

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
                                <i class="fa-solid fa-circle-exclamation text-base shrink-0" aria-hidden="true"></i>
                                <span>{{ $errors->first() }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan"
                                class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg hover:bg-rose-100 flex items-center justify-center transition">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                    @endif

                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Karya Selesai &amp; Ulasan</h1>
                            <p class="text-xs sm:text-sm text-slate-muted mt-1">
                                Unduh berkas asli beresolusi penuh tanpa watermark untuk komisi yang telah lunas, lalu kirim rating dan ulasan bagi artist.
                            </p>
                        </div>
                        <div class="px-4 py-2.5 rounded-xl bg-pastel-50 border border-pastel-300 shrink-0 sm:text-right">
                            <span class="text-[11px] font-medium text-slate-muted block">Total Apresiasi Tip Dicatat</span>
                            <span class="text-base sm:text-lg font-black font-heading text-slate-dark tabular-nums">
                                Rp {{ number_format($stats['total_tips'], 0, ',', '.') }}
                            </span>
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

                        <form action="{{ route('user.completed.index') }}" method="GET" class="flex items-center gap-2">
                            @if ($filters['filter'] !== 'all')
                                <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
                            @endif
                            <label for="completed-search-input" class="sr-only">Cari nomor pesanan, paket komisi, atau nama artist</label>
                            <div class="relative flex-1 lg:w-72">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-muted" aria-hidden="true"></i>
                                <input type="text" id="completed-search-input" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari nomor order, paket, artist..."
                                    class="w-full min-h-11 sm:min-h-10 pl-9 pr-3.5 py-2 rounded-xl text-xs bg-bg-light border border-stone-200 focus:outline-none focus:border-amber-500 focus:bg-white transition text-slate-dark placeholder:text-slate-muted">
                            </div>
                            <button type="submit"
                                class="cursor-pointer min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs font-heading transition">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('user.completed.index') }}" aria-label="Reset filter" title="Reset filter"
                                    class="min-h-11 min-w-11 sm:min-h-10 sm:min-w-10 px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-dark text-xs font-bold font-heading inline-flex items-center justify-center transition">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </a>
                            @endif
                        </form>
                    </div>

                    @if (count($artworks) > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach ($artworks as $work)
                                <article class="bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col justify-between">
                                    <div>
                                        <div class="relative aspect-4/3 bg-stone-100 border-b border-stone-200/80 overflow-hidden">
                                            @if ($work['has_final_file'])
                                                <img src="{{ $work['final_preview_url'] }}"
                                                    alt="Karya final pesanan {{ $work['order_number'] }}"
                                                    class="w-full h-full object-cover">
                                                <button type="button"
                                                    data-preview-url="{{ $work['final_preview_url'] }}"
                                                    data-download-url="{{ $work['final_download_url'] }}"
                                                    data-preview-title="Karya Final #{{ $work['order_number'] }} - {{ $work['menu_title'] }}"
                                                    class="js-open-final-lightbox cursor-pointer absolute bottom-3 right-3 min-h-11 sm:min-h-9 px-3 py-1.5 rounded-xl bg-white/95 hover:bg-white border border-stone-200 text-slate-dark text-xs font-bold font-heading shadow-sm inline-flex items-center gap-1.5 transition">
                                                    <i class="fa-solid fa-expand text-[11px]" aria-hidden="true"></i>
                                                    <span>Pratinjau Penuh</span>
                                                </button>
                                            @else
                                                <div class="w-full h-full flex flex-col items-center justify-center p-6 text-center text-slate-muted space-y-2">
                                                    <i class="fa-regular fa-image text-3xl" aria-hidden="true"></i>
                                                    <p class="text-xs font-medium max-w-xs">
                                                        Berkas final beresolusi penuh belum tersedia di penyimpanan saat ini.
                                                    </p>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="p-5 sm:p-6 space-y-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[11px] font-bold font-heading px-2.5 py-0.5 rounded-full bg-pastel-100 border border-pastel-300 text-amber-900">
                                                        {{ $work['category_name'] }}
                                                    </span>
                                                    <span class="text-xs font-semibold text-slate-muted">#{{ $work['order_number'] }}</span>
                                                </div>
                                                <span class="text-[11px] font-bold font-heading px-2.5 py-0.5 rounded-full bg-status-success-bg border border-status-success-border text-status-success-text">
                                                    Lunas &amp; Selesai
                                                </span>
                                            </div>

                                            <div>
                                                <h2 class="text-base sm:text-lg font-bold font-heading text-slate-dark">
                                                    <a href="{{ $work['menu_url'] }}" class="hover:text-amber-700 transition">{{ $work['menu_title'] }}</a>
                                                </h2>
                                                <div class="flex items-center gap-2.5 mt-2.5">
                                                    @if ($work['artist_avatar_url'])
                                                        <img src="{{ $work['artist_avatar_url'] }}" alt="{{ $work['artist_name'] }}" class="w-8 h-8 rounded-full object-cover border border-pastel-300 shrink-0">
                                                    @else
                                                        <div class="w-8 h-8 rounded-full bg-pastel-200 text-slate-dark font-bold text-xs flex items-center justify-center font-heading shrink-0">
                                                            {{ $work['artist_initial'] }}
                                                        </div>
                                                    @endif
                                                    <div class="min-w-0">
                                                        <p class="text-xs font-bold text-slate-dark truncate">{{ $work['artist_name'] }}</p>
                                                        <p class="text-[11px] text-slate-muted">Selesai: {{ $work['completed_at_label'] }}</p>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                <div>
                                                    <span class="text-[11px] text-slate-muted block">Total Nilai Komisi</span>
                                                    <strong class="font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($work['total_amount'], 0, ',', '.') }}</strong>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="{{ $work['order_detail_url'] }}"
                                                        class="min-h-11 sm:min-h-9 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white hover:bg-stone-100 border border-stone-200 text-xs font-semibold text-slate-dark transition">
                                                        <span>Detail Order</span>
                                                    </a>
                                                    @if ($work['receipt_url'])
                                                        <a href="{{ $work['receipt_url'] }}"
                                                            class="min-h-11 sm:min-h-9 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white hover:bg-stone-100 border border-stone-200 text-xs font-semibold text-slate-dark transition">
                                                            <span>Kwitansi</span>
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>

                                            @if ($work['review'])
                                                <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <div class="flex items-center gap-1 text-amber-500 text-xs" aria-label="Rating {{ $work['review']['rating'] }} dari 5">
                                                            @for ($star = 1; $star <= 5; $star++)
                                                                <i class="{{ $star <= $work['review']['rating'] ? 'fa-solid' : 'fa-regular text-stone-300' }} fa-star" aria-hidden="true"></i>
                                                            @endfor
                                                            <span class="ml-1 font-bold font-heading text-slate-dark">{{ $work['review']['rating'] }}/5</span>
                                                        </div>
                                                        @if ($work['review']['tip_amount'] > 0)
                                                            <span class="text-[10px] font-bold font-heading text-amber-900 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                                                + Tip Rp {{ number_format($work['review']['tip_amount'], 0, ',', '.') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if ($work['review']['comment'] !== '')
                                                        <p class="text-xs text-slate-body leading-relaxed">{{ $work['review']['comment'] }}</p>
                                                    @endif
                                                    <p class="text-[10px] text-emerald-900/80">Ulasan terkirim pada {{ $work['review']['created_at_label'] }}</p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-3 border-t border-stone-100 flex flex-wrap items-center gap-2.5">
                                        @if ($work['has_final_file'])
                                            <a href="{{ $work['final_download_url'] }}"
                                                class="min-h-11 flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading shadow-2xs transition">
                                                <i class="fa-solid fa-download text-xs" aria-hidden="true"></i>
                                                <span>Unduh Karya Asli ({{ $work['final_file_ext'] }} · {{ $work['final_file_size_label'] }})</span>
                                            </a>
                                        @else
                                            <button type="button" disabled
                                                class="min-h-11 flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-stone-100 border border-stone-200 text-slate-400 text-xs font-bold font-heading cursor-not-allowed">
                                                <i class="fa-solid fa-file-circle-xmark text-xs" aria-hidden="true"></i>
                                                <span>Berkas Final Belum Tersedia</span>
                                            </button>
                                        @endif

                                        @if ($work['can_review'])
                                            <button type="button"
                                                data-order-id="{{ $work['id'] }}"
                                                data-order-number="{{ $work['order_number'] }}"
                                                data-menu-title="{{ $work['menu_title'] }}"
                                                data-artist-name="{{ $work['artist_name'] }}"
                                                data-review-url="{{ $work['review_store_url'] }}"
                                                class="js-open-review-btn cursor-pointer min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-pastel-100 border border-stone-200 hover:border-pastel-300 text-slate-dark text-xs font-bold font-heading transition">
                                                <i class="fa-solid fa-star text-amber-500 text-xs" aria-hidden="true"></i>
                                                <span>Beri Rating &amp; Ulasan</span>
                                            </button>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                <i class="fa-solid fa-cloud-arrow-down" aria-hidden="true"></i>
                            </div>
                            <h2 class="font-heading font-bold text-base text-slate-dark">
                                {{ $hasActiveFilters ? 'Tidak Ada Karya yang Cocok' : 'Belum Ada Karya Selesai' }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                {{ $hasActiveFilters
                                    ? 'Ubah filter ulasan atau kata kunci pencarian untuk melihat karya selesai Anda lainnya.'
                                    : 'Berkas karya asli tanpa watermark akan muncul di halaman ini secara otomatis setelah Anda menyelesaikan pelunasan akhir.' }}
                            </p>
                            <div class="pt-2">
                                @if ($hasActiveFilters)
                                    <a href="{{ route('user.completed.index') }}" class="btn-secondary min-h-11 text-xs">Tampilkan Semua Karya</a>
                                @else
                                    <a href="{{ route('user.orders.index') }}" class="btn-primary min-h-11 text-xs">Lihat Pesanan Saya</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($pagination['has_pages'])
                        <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-stone-200/80">
                            <span class="text-xs text-slate-muted">
                                Menampilkan <strong class="text-slate-dark tabular-nums">{{ $pagination['showing_count'] }}</strong> dari
                                <strong class="text-slate-dark tabular-nums">{{ $pagination['total'] }}</strong> karya selesai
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

    <!-- Modal Pratinjau Karya Final -->
    <div id="final-preview-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="final-preview-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-xl max-w-4xl w-full p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h3 id="final-preview-title" class="text-sm sm:text-base font-bold font-heading text-slate-dark truncate">Pratinjau Karya Final</h3>
                <button type="button" id="close-final-preview-btn" aria-label="Tutup pratinjau karya"
                    class="cursor-pointer min-h-11 sm:min-h-9 px-3 py-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-dark">
                    Tutup
                </button>
            </div>
            <div class="rounded-xl overflow-hidden border border-stone-200 bg-stone-50">
                <img id="final-preview-img" src="" alt="Pratinjau karya final tanpa watermark" class="w-full max-h-[72vh] object-contain mx-auto">
            </div>
            <div class="flex justify-end">
                <a id="final-preview-download-link" href="#"
                    class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading transition">
                    <i class="fa-solid fa-download text-xs" aria-hidden="true"></i>
                    <span>Unduh Berkas Asli</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Modal Rating, Ulasan & Tip -->
    <div id="review-modal"
        data-auto-open-order="{{ old('review_order_id') }}"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/60 backdrop-blur-xs"
        role="dialog" aria-modal="true" aria-labelledby="review-modal-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-xl max-w-lg w-full p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="review-modal-title" class="text-base sm:text-lg font-bold font-heading text-slate-dark">Beri Rating &amp; Ulasan</h3>
                    <p id="review-modal-subtitle" class="text-xs text-slate-muted mt-0.5">Pesanan selesai</p>
                </div>
                <button type="button" id="close-review-modal-btn" aria-label="Tutup form ulasan"
                    class="cursor-pointer min-w-11 min-h-11 sm:min-w-9 sm:min-h-9 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-slate-dark flex items-center justify-center">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <form id="review-modal-form" action="#" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="review_order_id" id="review-order-id-input" value="{{ old('review_order_id') }}">
                <input type="hidden" name="rating" id="review-rating-input" value="{{ old('rating', 5) }}">

                <div>
                    <span class="block text-xs font-bold font-heading text-slate-dark mb-2">
                        Rating Kepuasan <span class="text-status-danger-text">*</span>
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex items-center gap-1.5" role="group" aria-label="Pilih rating bintang 1 sampai 5">
                            @for ($star = 1; $star <= 5; $star++)
                                <button type="button"
                                    data-star-value="{{ $star }}"
                                    aria-label="{{ $star }} bintang"
                                    aria-pressed="false"
                                    class="js-star-btn cursor-pointer min-w-11 min-h-11 rounded-xl border border-stone-200 bg-bg-light hover:bg-pastel-100 flex items-center justify-center text-lg transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                                    <i class="fa-solid fa-star text-stone-300" aria-hidden="true"></i>
                                </button>
                            @endfor
                        </div>
                        <span id="review-rating-label" class="text-xs font-bold font-heading text-amber-900 bg-pastel-100 border border-pastel-300 px-3 py-1.5 rounded-full">
                            5/5 - Sangat Puas
                        </span>
                    </div>
                    @error('rating')
                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="review-comment-input" class="block text-xs font-bold font-heading text-slate-dark">
                            Ulasan Tertulis (Opsional)
                        </label>
                        <span id="review-comment-counter" class="text-[11px] text-slate-muted tabular-nums">0/1000</span>
                    </div>
                    <textarea id="review-comment-input" name="comment" rows="3" maxlength="1000"
                        placeholder="Bagikan pengalaman Anda mengenai komunikasi artist, hasil gambar, atau ketepatan waktu..."
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs text-slate-dark placeholder:text-slate-muted focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-pastel-200">{{ old('comment') }}</textarea>
                    @error('comment')
                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="review-tip-input" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                        Apresiasi Tip Sukarela (Rp, Opsional)
                    </label>
                    <input type="number" id="review-tip-input" name="tip_amount" min="0" max="100000000" step="1000"
                        value="{{ old('tip_amount', 0) }}"
                        class="w-full min-h-11 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs text-slate-dark focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-pastel-200 tabular-nums">
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <button type="button" data-tip-value="0" class="js-tip-preset cursor-pointer min-h-9 px-3 py-1 rounded-lg bg-stone-100 hover:bg-stone-200 text-[11px] font-bold font-heading text-slate-dark transition">Tanpa Tip</button>
                        <button type="button" data-tip-value="10000" class="js-tip-preset cursor-pointer min-h-9 px-3 py-1 rounded-lg bg-pastel-100 hover:bg-pastel-200 border border-pastel-300 text-[11px] font-bold font-heading text-slate-dark transition">+ Rp 10.000</button>
                        <button type="button" data-tip-value="25000" class="js-tip-preset cursor-pointer min-h-9 px-3 py-1 rounded-lg bg-pastel-100 hover:bg-pastel-200 border border-pastel-300 text-[11px] font-bold font-heading text-slate-dark transition">+ Rp 25.000</button>
                        <button type="button" data-tip-value="50000" class="js-tip-preset cursor-pointer min-h-9 px-3 py-1 rounded-lg bg-pastel-100 hover:bg-pastel-200 border border-pastel-300 text-[11px] font-bold font-heading text-slate-dark transition">+ Rp 50.000</button>
                    </div>
                    <p class="text-[11px] text-slate-muted mt-1.5 leading-relaxed">
                        Nominal tip dicatat sebagai apresiasi sukarela pada ulasan pesanan Anda dan tidak memicu penagihan pembayaran otomatis.
                    </p>
                    @error('tip_amount')
                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-stone-100">
                    <button type="button" id="cancel-review-modal-btn"
                        class="cursor-pointer min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body">
                        Batal
                    </button>
                    <button type="submit" id="submit-review-modal-btn"
                        class="cursor-pointer min-h-11 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark disabled:opacity-60 disabled:cursor-not-allowed">
                        <span id="submit-review-modal-label">Kirim Ulasan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const lightboxModal = document.getElementById('final-preview-modal');
            const lightboxImg = document.getElementById('final-preview-img');
            const lightboxTitle = document.getElementById('final-preview-title');
            const lightboxDownload = document.getElementById('final-preview-download-link');
            const closeLightboxBtn = document.getElementById('close-final-preview-btn');

            const reviewModal = document.getElementById('review-modal');
            const reviewForm = document.getElementById('review-modal-form');
            const reviewOrderIdInput = document.getElementById('review-order-id-input');
            const reviewSubtitle = document.getElementById('review-modal-subtitle');
            const ratingInput = document.getElementById('review-rating-input');
            const ratingLabel = document.getElementById('review-rating-label');
            const starButtons = document.querySelectorAll('.js-star-btn');
            const commentInput = document.getElementById('review-comment-input');
            const commentCounter = document.getElementById('review-comment-counter');
            const tipInput = document.getElementById('review-tip-input');
            const tipPresetButtons = document.querySelectorAll('.js-tip-preset');
            const closeReviewBtn = document.getElementById('close-review-modal-btn');
            const cancelReviewBtn = document.getElementById('cancel-review-modal-btn');
            const submitReviewBtn = document.getElementById('submit-review-modal-btn');
            const submitReviewLabel = document.getElementById('submit-review-modal-label');
            const defaultSubmitLabel = submitReviewLabel ? submitReviewLabel.textContent : 'Kirim Ulasan';

            const ratingLabels = {
                1: '1/5 - Sangat Kurang',
                2: '2/5 - Kurang Memuaskan',
                3: '3/5 - Cukup Baik',
                4: '4/5 - Puas',
                5: '5/5 - Sangat Puas'
            };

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

            function renderRatingStars(value) {
                const numeric = Math.max(1, Math.min(5, parseInt(value, 10) || 5));
                if (ratingInput) ratingInput.value = String(numeric);
                if (ratingLabel) ratingLabel.textContent = ratingLabels[numeric] || (numeric + '/5');

                starButtons.forEach(function (btn) {
                    const btnValue = parseInt(btn.getAttribute('data-star-value') || '0', 10);
                    const icon = btn.querySelector('i');
                    const active = btnValue <= numeric;
                    btn.setAttribute('aria-pressed', btnValue === numeric ? 'true' : 'false');
                    btn.classList.toggle('border-amber-400', active);
                    btn.classList.toggle('bg-pastel-100', active);
                    btn.classList.toggle('border-stone-200', !active);
                    btn.classList.toggle('bg-bg-light', !active);
                    if (icon) {
                        icon.classList.toggle('text-amber-500', active);
                        icon.classList.toggle('text-stone-300', !active);
                    }
                });
            }

            function updateCommentCounter() {
                if (!commentInput || !commentCounter) return;
                commentCounter.textContent = commentInput.value.length + '/1000';
            }

            function openReviewForButton(btn) {
                if (!reviewModal || !reviewForm || !btn) return;
                const orderId = btn.getAttribute('data-order-id') || '';
                const orderNumber = btn.getAttribute('data-order-number') || '';
                const menuTitle = btn.getAttribute('data-menu-title') || '';
                const artistName = btn.getAttribute('data-artist-name') || '';
                const reviewUrl = btn.getAttribute('data-review-url') || '#';

                reviewForm.setAttribute('action', reviewUrl);
                if (reviewOrderIdInput) reviewOrderIdInput.value = orderId;
                if (reviewSubtitle) {
                    reviewSubtitle.textContent = '#' + orderNumber + ' - ' + menuTitle + ' oleh ' + artistName;
                }
                openModal(reviewModal, commentInput || closeReviewBtn);
            }

            document.querySelectorAll('.js-open-final-lightbox').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!lightboxModal || !lightboxImg) return;
                    lightboxImg.setAttribute('src', btn.getAttribute('data-preview-url') || '');
                    if (lightboxTitle) lightboxTitle.textContent = btn.getAttribute('data-preview-title') || 'Pratinjau Karya Final';
                    if (lightboxDownload) lightboxDownload.setAttribute('href', btn.getAttribute('data-download-url') || '#');
                    openModal(lightboxModal, closeLightboxBtn);
                });
            });

            if (closeLightboxBtn && lightboxModal) {
                closeLightboxBtn.addEventListener('click', function () { closeModal(lightboxModal); });
                lightboxModal.addEventListener('click', function (e) { if (e.target === lightboxModal) closeModal(lightboxModal); });
            }

            document.querySelectorAll('.js-open-review-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openReviewForButton(btn);
                });
            });

            starButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    renderRatingStars(btn.getAttribute('data-star-value'));
                });
            });

            tipPresetButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (tipInput) {
                        tipInput.value = btn.getAttribute('data-tip-value') || '0';
                    }
                });
            });

            if (commentInput) {
                commentInput.addEventListener('input', updateCommentCounter);
                updateCommentCounter();
            }

            renderRatingStars(ratingInput ? ratingInput.value : 5);

            if (closeReviewBtn && reviewModal) {
                closeReviewBtn.addEventListener('click', function () { closeModal(reviewModal); });
            }
            if (cancelReviewBtn && reviewModal) {
                cancelReviewBtn.addEventListener('click', function () { closeModal(reviewModal); });
            }
            if (reviewModal) {
                reviewModal.addEventListener('click', function (e) { if (e.target === reviewModal) closeModal(reviewModal); });

                const autoOpenOrderId = reviewModal.getAttribute('data-auto-open-order');
                if (autoOpenOrderId) {
                    const targetBtn = document.querySelector('.js-open-review-btn[data-order-id="' + autoOpenOrderId + '"]');
                    if (targetBtn) {
                        openReviewForButton(targetBtn);
                    }
                }
            }

            if (reviewForm && submitReviewBtn) {
                reviewForm.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    submitReviewBtn.disabled = true;
                    if (submitReviewLabel) submitReviewLabel.textContent = 'Mengirim Ulasan...';
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && activeModal) {
                    closeModal(activeModal);
                }
            });

            window.addEventListener('pageshow', function () {
                isSubmitting = false;
                if (submitReviewBtn) submitReviewBtn.disabled = false;
                if (submitReviewLabel) submitReviewLabel.textContent = defaultSubmitLabel;
            });
        });
    </script>
@endsection
