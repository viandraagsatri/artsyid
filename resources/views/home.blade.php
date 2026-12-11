@extends('layouts.app')

@section('content')
    @include('layouts.header')
    <main class="bg-bg-light min-h-screen text-slate-body font-sans">
        <section class="relative overflow-hidden bg-linear-to-b from-pastel-100/70 via-stone-50 to-bg-light border-b border-stone-200/60 pt-12 pb-16 lg:pt-16 lg:pb-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="max-w-3xl mx-auto text-center">
                
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black font-heading text-slate-dark tracking-tight leading-[1.2]">
                        Layanan Pemesanan Karya Seni Digital Bersama Artsy<span class="text-amber-500">.ID</span>
                    </h1>

                    <p class="mt-4 text-sm sm:text-base text-slate-body leading-relaxed max-w-2xl mx-auto">
                        Temukan ilustrator, modeler Live2D, dan kreator 3D lokal pilihanmu. Pembayaran ditahan aman di rekening Escrow sampai karya akhir kamu setujui.
                    </p>

                    <div class="mt-8 max-w-2xl mx-auto">
                        <form action="{{ route('katalog') }}" method="GET" class="relative flex flex-col sm:flex-row items-stretch p-2 bg-white rounded-2xl sm:rounded-full border border-stone-200 shadow-sm hover:border-pastel-400 focus-within:border-pastel-400 focus-within:ring-2 focus-within:ring-pastel-200 transition-all gap-2">
                            <div class="flex items-center grow pl-3 gap-3">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-sm" aria-hidden="true"></i>
                                <input 
                                    type="text" 
                                    id="search-input"
                                    name="search" 
                                    placeholder="Cari gaya anime, Live2D, Vtuber, atau nama artist..." 
                                    class="w-full py-2.5 text-xs sm:text-sm text-slate-dark placeholder-slate-400 bg-transparent focus:outline-none"
                                />
                            </div>
                            <button type="submit" class="px-6 py-3 rounded-xl sm:rounded-full bg-pastel-200 hover:bg-pastel-300 text-slate-dark font-bold text-xs sm:text-sm font-heading shadow-xs transition hover:shadow-sm shrink-0 cursor-pointer">
                                Cari Komisi
                            </button>
                        </form>

                        @if (count($popularCategories) > 0)
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs text-slate-muted">
                                <span class="font-medium text-slate-dark font-heading">Populer:</span>
                                @foreach ($popularCategories as $popCat)
                                    <a href="{{ $popCat['katalog_url'] }}" class="px-2.5 py-1 rounded-lg bg-white border border-stone-200 hover:border-pastel-400 hover:bg-pastel-50 transition">{{ $popCat['name'] }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="py-16 bg-white border-b border-stone-200/70" data-purpose="escrow-process-explanation">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mx-auto text-center mb-12">
                    <h2 class="text-2xl sm:text-3xl font-extrabold font-heading text-slate-dark">
                        Cara Kerja Komisi di Artsy<span class="text-amber-500">.ID</span>
                    </h2>
                    <p class="text-slate-muted text-xs sm:text-sm mt-2 leading-relaxed">
                        Semua pesanan melewati 4 tahap yang jelas agar pembeli dan artist sama-sama aman.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="relative bg-stone-50 p-6 rounded-2xl border border-stone-200 flex flex-col justify-between group hover:border-pastel-400 hover:shadow-xs transition">
                        <div>
                            <div class="w-10 h-10 rounded-xl bg-pastel-200 text-slate-dark font-black font-heading flex items-center justify-center text-sm mb-4">
                                01
                            </div>
                            <h3 class="text-sm font-bold text-slate-dark mb-2 font-heading">Ajukan Pesanan &amp; Bayar DP</h3>
                            <p class="text-xs text-slate-muted leading-relaxed">
                                Isi brief pesanan lalu bayar tagihan DP sesuai ketentuan paket lewat Midtrans. Dana ditahan di sistem sebelum artist mulai menggambar.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-stone-200 text-[11px] font-semibold text-emerald-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-lock text-xs" aria-hidden="true"></i>
                            Dana ditahan aman di Escrow
                        </div>
                    </div>

                    <div class="relative bg-stone-50 p-6 rounded-2xl border border-stone-200 flex flex-col justify-between group hover:border-pastel-400 hover:shadow-xs transition">
                        <div>
                            <div class="w-10 h-10 rounded-xl bg-pastel-200 text-slate-dark font-black font-heading flex items-center justify-center text-sm mb-4">
                                02
                            </div>
                            <h3 class="text-sm font-bold text-slate-dark mb-2 font-heading">Sketsa &amp; Pratinjau Watermark</h3>
                            <p class="text-xs text-slate-muted leading-relaxed">
                                Artist mengunggah draf sketsa dan line art. Setiap pratinjau otomatis dipasangi watermark agar karya tidak bisa disalahgunakan.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-stone-200 text-[11px] font-semibold text-amber-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-stamp text-xs" aria-hidden="true"></i>
                            Pratinjau ber-watermark otomatis
                        </div>
                    </div>

                    <div class="relative bg-stone-50 p-6 rounded-2xl border border-stone-200 flex flex-col justify-between group hover:border-pastel-400 hover:shadow-xs transition">
                        <div>
                            <div class="w-10 h-10 rounded-xl bg-pastel-200 text-slate-dark font-black font-heading flex items-center justify-center text-sm mb-4">
                                03
                            </div>
                            <h3 class="text-sm font-bold text-slate-dark mb-2 font-heading">Revisi &amp; Tambahan Resmi</h3>
                            <p class="text-xs text-slate-muted leading-relaxed">
                                Tinjau tiap tahap dan ajukan revisi sesuai kuota paket. Bila ada permintaan ekstra di tengah jalan, artist dapat mengirim tagihan tambahan resmi.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-stone-200 text-[11px] font-semibold text-sky-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-money-bill-transfer text-xs" aria-hidden="true"></i>
                            Revisi &amp; tagihan tambahan tercatat
                        </div>
                    </div>

                    <div class="relative bg-stone-50 p-6 rounded-2xl border border-stone-200 flex flex-col justify-between group hover:border-pastel-400 hover:shadow-xs transition">
                        <div>
                            <div class="w-10 h-10 rounded-xl bg-pastel-200 text-slate-dark font-black font-heading flex items-center justify-center text-sm mb-4">
                                04
                            </div>
                            <h3 class="text-sm font-bold text-slate-dark mb-2 font-heading">Pelunasan &amp; Unduh File Asli</h3>
                            <p class="text-xs text-slate-muted leading-relaxed">
                                Setelah hasil rendering disetujui dan pelunasan selesai, file asli tanpa watermark langsung bisa diunduh dan dana penuh diteruskan ke artist.
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-stone-200 text-[11px] font-semibold text-indigo-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-cloud-arrow-down text-xs" aria-hidden="true"></i>
                            File bersih siap diunduh
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="kategori" class="py-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" data-purpose="category-navigation">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold font-heading text-slate-dark tracking-tight">
                        Eksplorasi Kategori Seni
                    </h2>
                    <p class="text-xs text-slate-muted mt-1">Pilih kategori spesifik yang sesuai dengan kebutuhan Anda</p>
                </div>
                <a href="{{ route('katalog') }}" class="text-xs font-bold text-slate-dark hover:text-amber-600 flex items-center gap-1.5 transition font-heading">
                    <span>Lihat Semua Layanan</span>
                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                </a>
            </div>

            <div class="flex items-center gap-3 overflow-x-auto pb-3 pt-1 hide-scrollbar">
                @foreach ($categories as $cat)
                    <a href="{{ $cat['home_url'] }}"
                        class="shrink-0 flex items-center gap-2.5 px-4 py-2.5 rounded-xl border text-xs sm:text-sm font-heading transition {{ $cat['active'] ? 'bg-pastel-200 text-slate-dark border-pastel-300 font-bold shadow-xs hover:bg-pastel-300' : 'bg-white text-slate-body border-stone-200 hover:border-pastel-400 hover:bg-pastel-50 font-medium' }}">
                        <i class="fa-solid {{ match($cat['slug']) { '' => 'fa-fire text-amber-600', 'ilustrasi-karakter' => 'fa-paint-brush text-rose-500', 'avatar-chibi-2d' => 'fa-face-smile-wink text-blue-500', 'model-live2d-vtuber' => 'fa-user-astronaut text-purple-600', 'emote-badge' => 'fa-icons text-emerald-600', default => 'fa-palette text-amber-500' } }} text-sm" aria-hidden="true"></i>
                        <span>{{ $cat['name'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section id="katalog" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" data-purpose="commission-marketplace-feed">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-6 border-b border-stone-200/80 gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold font-heading text-slate-dark">
                        Katalog Komisi Terverifikasi
                    </h2>
                    <p class="text-xs text-slate-muted mt-0.5">Semua layanan dilindungi oleh Escrow &amp; Watermark Progres</p>
                </div>

                <form action="{{ route('home') }}#katalog" method="GET" class="flex items-center gap-3">
                    @if ($activeCategory !== '')
                        <input type="hidden" name="category" value="{{ $activeCategory }}">
                    @endif
                    <label for="home-sort-select" class="text-xs text-slate-muted font-medium hidden sm:inline">Urutkan:</label>
                    <select id="home-sort-select" name="sort" onchange="this.form.submit()" class="text-xs font-semibold text-slate-dark bg-white border border-stone-200 rounded-xl py-2 px-3 focus:outline-none focus:ring-1 focus:ring-pastel-300 cursor-pointer">
                        @foreach ($sortOptions as $opt)
                            <option value="{{ $opt['value'] }}" {{ $opt['selected'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mt-6">
                @forelse ($menuCards as $card)
                    <article class="bg-white rounded-2xl overflow-hidden border border-stone-200/90 shadow-xs hover:shadow-md transition-all duration-200 flex flex-col group">
                        <a href="{{ $card['detail_url'] }}" class="relative aspect-4/3 bg-stone-100 overflow-hidden block">
                            @if ($card['thumbnail_url'])
                                <img
                                    src="{{ $card['thumbnail_url'] }}"
                                    alt="{{ $card['title'] }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                />
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-slate-muted gap-1.5">
                                    <i class="fa-regular fa-image text-2xl" aria-hidden="true"></i>
                                    <span class="text-[11px] font-medium">Sampel belum tersedia</span>
                                </div>
                            @endif
                            <span class="absolute top-3 left-3 {{ $card['is_open_slot'] ? 'bg-emerald-600/90' : 'bg-amber-600/90' }} text-white font-bold text-[10px] px-2.5 py-0.5 rounded-full uppercase tracking-wider backdrop-blur-xs font-heading">
                                {{ $card['is_open_slot'] ? 'Buka Slot' : 'Slot Penuh' }}
                            </span>
                            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded bg-slate-dark/80 text-white text-[10px] font-sans backdrop-blur-xs">
                                <i class="fa-solid fa-clock text-[9px] mr-1" aria-hidden="true"></i>{{ $card['estimated_days'] }} Hari Kerja
                            </span>
                        </a>

                        <div class="p-4 flex flex-col grow justify-between bg-white">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    @if ($card['artist_avatar_url'])
                                        <img src="{{ $card['artist_avatar_url'] }}" alt="{{ $card['artist_name'] }}" class="w-6 h-6 rounded-full object-cover ring-1 ring-pastel-300 shrink-0">
                                    @else
                                        <div class="w-6 h-6 rounded-full bg-pastel-300 text-slate-dark font-bold text-[10px] flex items-center justify-center font-heading shrink-0">
                                            {{ $card['artist_initial'] }}
                                        </div>
                                    @endif
                                    <span class="text-xs font-semibold text-slate-dark truncate">{{ $card['artist_name'] }}</span>
                                    <i class="fa-solid fa-circle-check text-amber-500 text-[11px] shrink-0" title="Artis Terverifikasi"></i>
                                </div>

                                <h3 class="text-sm font-bold text-slate-dark group-hover:text-amber-700 line-clamp-2 transition-colors font-heading">
                                    <a href="{{ $card['detail_url'] }}">{{ $card['title'] }}</a>
                                </h3>

                                <div class="flex items-center gap-1.5 mt-2 text-xs text-slate-body">
                                    @if ($card['avg_rating_formatted'] !== null)
                                        <i class="fa-solid fa-star text-amber-400 text-xs" aria-hidden="true"></i>
                                        <span class="font-bold text-slate-dark">{{ $card['avg_rating_formatted'] }}</span>
                                        <span class="text-slate-muted text-[11px]">({{ $card['reviews_count'] }} ulasan)</span>
                                    @else
                                        <i class="fa-regular fa-star text-slate-400 text-xs" aria-hidden="true"></i>
                                        <span class="text-slate-muted text-[11px]">Belum ada ulasan</span>
                                        @if ($card['completed_orders_count'] > 0)
                                            <span class="text-slate-muted text-[11px]">• {{ $card['completed_orders_count'] }} pesanan</span>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <div class="pt-3 mt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] text-slate-muted block">Mulai dari</span>
                                    <span class="text-sm font-extrabold text-slate-dark font-heading tabular-nums">Rp {{ number_format($card['base_price'], 0, ',', '.') }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-800 border border-emerald-200/80 px-2 py-0.5 rounded text-[10px] font-bold shrink-0">
                                    <i class="fa-solid fa-shield-halved text-[9px]" aria-hidden="true"></i>
                                    {{ $card['dp_short_label'] }}
                                </span>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white rounded-2xl border border-stone-200/90 p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-900 flex items-center justify-center mx-auto text-lg">
                            <i class="fa-solid fa-palette" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-sm sm:text-base font-bold font-heading text-slate-dark">
                            Belum Ada Paket Komisi pada Kategori Ini
                        </h3>
                        <p class="text-xs text-slate-muted max-w-md mx-auto">
                            Pilih kategori lain atau lihat seluruh katalog layanan yang tersedia di Artsy ID.
                        </p>
                        @if ($activeCategory !== '')
                            <a href="{{ route('home') }}#katalog" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 text-slate-dark font-bold text-xs font-heading transition">
                                Tampilkan Semua Kategori
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="mt-12 text-center">
                <a href="{{ route('katalog') }}" class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-white hover:bg-pastel-100 text-slate-dark border border-stone-300 font-bold text-xs sm:text-sm font-heading shadow-xs transition hover:shadow-sm">
                    <span>Jelajahi Semua Layanan ({{ $totalPublicMenus }} Paket)</span>
                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        </section>

        <section id="keunggulan" class="py-16 bg-white border-t border-stone-200/80" data-purpose="platform-benefits">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mx-auto text-center mb-12">
                    <h2 class="text-2xl sm:text-3xl font-extrabold font-heading text-slate-dark">
                        Transaksi aman dan terpercaya
                    </h2>
                    <p class="text-slate-muted text-xs sm:text-sm mt-2 leading-relaxed">
                        Perlindungan untuk pembeli dan artist selama proses komisi berlangsung.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="bg-linear-to-br from-stone-50 to-white p-8 rounded-2xl border border-stone-200 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold font-heading mb-4">
                                <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                                Untuk Klien (Pembeli)
                            </div>
                            <h3 class="text-xl font-bold font-heading text-slate-dark mb-4">
                                Pesan Tanpa Cemas Uang Melayang
                            </h3>
                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-body">
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Pembayaran DP dan pelunasan ditahan aman di Escrow sampai karya akhir kamu setujui.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Progres pengerjaan dapat dipantau bertahap dari Sketsa, Line Art, Coloring, hingga Rendering.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Seluruh karya adalah buatan tangan seniman asli yang terverifikasi lewat draf sketsa bertahap.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Tersedia ulasan pembeli dan pelaporan sengketa yang ditinjau langsung oleh Admin.</span>
                                </li>
                            </ul>
                        </div>
                        <div class="mt-8 pt-4 border-t border-stone-200">
                            <a href="{{ route('katalog') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-dark hover:text-amber-700 font-heading">
                                <span>Lihat Katalog Komisi</span>
                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>

                    <div class="bg-linear-to-br from-pastel-50 to-white p-8 rounded-2xl border border-pastel-200 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-bold font-heading mb-4">
                                <i class="fa-solid fa-palette" aria-hidden="true"></i>
                                Untuk Artist (Kreator)
                            </div>
                            <h3 class="text-xl font-bold font-heading text-slate-dark mb-4">
                                Berkarya Tanpa Khawatir, Bayaran Terjamin
                            </h3>
                            <ul class="space-y-3.5 text-xs sm:text-sm text-slate-body">
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Dana komisi (DP, pelunasan, dan add-on) dicairkan penuh oleh admin setelah klien menyelesaikan pelunasan.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Setiap draf progres yang diunggah otomatis dipasangi watermark agar tidak bisa dicuri sebelum lunas.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Jika klien meminta tambahan di tengah jalan, kamu bisa menerbitkan tagihan tambahan resmi dengan mudah.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                    </div>
                                    <span>Dana hasil komisi dapat dicairkan langsung ke rekening bank lokal maupun e-wallet.</span>
                                </li>
                            </ul>
                        </div>
                        <div class="mt-8 pt-4 border-t border-pastel-200">
                            @auth
                                @if (auth()->user()->role === 'user')
                                    <a href="{{ route('register.artist') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-dark hover:text-amber-700 font-heading">
                                        <span>Daftar Jadi Artist</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-dark hover:text-amber-700 font-heading">
                                        <span>Buka Dashboard</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-dark hover:text-amber-700 font-heading">
                                    <span>Daftar Jadi Artist</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="faq" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16" data-purpose="faq-section">
            <div class="text-center mb-10">
                <h2 class="text-2xl sm:text-3xl font-extrabold font-heading text-slate-dark tracking-tight">
                    Hal yang Sering Ditanyakan
                </h2>
                <p class="text-slate-muted text-xs sm:text-sm mt-2 max-w-xl mx-auto leading-relaxed">
                    Jawaban seputar pembayaran bertahap, pratinjau ber-watermark, dan perlindungan karya di Artsy ID.
                </p>
            </div>

            <div class="space-y-4">
                <details class="group bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:border-pastel-400 transition-all duration-200 overflow-hidden" open>
                    <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-heading font-bold text-slate-dark text-sm sm:text-base focus:outline-none">
                        <span>Bagaimana cara kerja pembayaran Escrow di Artsy ID?</span>
                        <div class="w-8 h-8 rounded-full bg-stone-100 group-open:bg-pastel-200 text-slate-600 group-open:text-slate-dark flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 text-xs sm:text-sm text-slate-muted leading-relaxed font-sans border-t border-stone-100">
                        Pembayaran di Artsy ID dibagi menjadi dua tahap melalui Midtrans. Saat artist menerima pesananmu, sistem menerbitkan tagihan DP sesuai persentase paket. Dana ditampung aman di rekening Escrow dan <strong>tidak langsung diteruskan ke artist</strong>. Tagihan pelunasan baru terbit setelah kamu menyetujui hasil rendering akhir.
                    </div>
                </details>

                <details class="group bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:border-pastel-400 transition-all duration-200 overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-heading font-bold text-slate-dark text-sm sm:text-base focus:outline-none">
                        <span>Kapan artist menerima pencairan dana komisi?</span>
                        <div class="w-8 h-8 rounded-full bg-stone-100 group-open:bg-pastel-200 text-slate-600 group-open:text-slate-dark flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 text-xs sm:text-sm text-slate-muted leading-relaxed font-sans border-t border-stone-100">
                        Seluruh dana komisi (DP, pelunasan, maupun tambahan add-on yang disetujui) ditahan di Escrow selama pengerjaan dan dicairkan <strong>penuh satu kali di akhir</strong> oleh Admin ke rekening bank artist setelah karya selesai dan dilunasi.
                    </div>
                </details>

                <details class="group bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:border-pastel-400 transition-all duration-200 overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-heading font-bold text-slate-dark text-sm sm:text-base focus:outline-none">
                        <span>Bagaimana sistem melindungi karya dari pencurian selama proses pengerjaan?</span>
                        <div class="w-8 h-8 rounded-full bg-stone-100 group-open:bg-pastel-200 text-slate-600 group-open:text-slate-dark flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 text-xs sm:text-sm text-slate-muted leading-relaxed font-sans border-t border-stone-100">
                        Setiap draf yang diunggah artist (Sketsa, Line Art, Coloring, dan Rendering) otomatis dipasangi watermark diagonal <em>"ARTSY ID - PREVIEW ONLY"</em> oleh sistem. Klien hanya bisa melihat pratinjau ber-watermark tersebut, sementara berkas asli tanpa watermark baru terbuka setelah pelunasan terverifikasi.
                    </div>
                </details>

                <details class="group bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:border-pastel-400 transition-all duration-200 overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-heading font-bold text-slate-dark text-sm sm:text-base focus:outline-none">
                        <span>Bagaimana jika klien meminta tambahan di tengah jalan?</span>
                        <div class="w-8 h-8 rounded-full bg-stone-100 group-open:bg-pastel-200 text-slate-600 group-open:text-slate-dark flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 text-xs sm:text-sm text-slate-muted leading-relaxed font-sans border-t border-stone-100">
                        Artist dapat membuat tagihan tambahan resmi (<em>Dynamic Invoice</em>) jika klien meminta elemen ekstra seperti aksesori rumit atau karakter tambahan. Setelah klien menyetujui rinciannya, nominal tersebut otomatis digabung ke tagihan pelunasan akhir.
                    </div>
                </details>

                <details class="group bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:border-pastel-400 transition-all duration-200 overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-heading font-bold text-slate-dark text-sm sm:text-base focus:outline-none">
                        <span>Apakah Artsy ID mengizinkan karya yang dibuat dengan Generative AI?</span>
                        <div class="w-8 h-8 rounded-full bg-stone-100 group-open:bg-pastel-200 text-slate-600 group-open:text-slate-dark flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 text-xs sm:text-sm text-slate-muted leading-relaxed font-sans border-t border-stone-100">
                        <strong>Tidak.</strong> Seluruh karya di Artsy ID wajib 100% buatan tangan seniman manusia, diverifikasi melalui kewajiban unggah progres dari sketsa mentah hingga rendering akhir. Akun yang terbukti memakai Generative AI akan diblokir permanen oleh Admin.
                    </div>
                </details>

                <details class="group bg-white rounded-2xl border border-stone-200/90 shadow-xs hover:border-pastel-400 transition-all duration-200 overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer list-none [&::-webkit-details-marker]:hidden font-heading font-bold text-slate-dark text-sm sm:text-base focus:outline-none">
                        <span>Bagaimana jika terjadi sengketa atau pesanan bermasalah?</span>
                        <div class="w-8 h-8 rounded-full bg-stone-100 group-open:bg-pastel-200 text-slate-600 group-open:text-slate-dark flex items-center justify-center shrink-0 transition-transform duration-200 group-open:rotate-180">
                            <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 text-xs sm:text-sm text-slate-muted leading-relaxed font-sans border-t border-stone-100">
                        Klien dapat melaporkan kendala disertai bukti melalui halaman Laporan Saya. Karena dana masih tertahan di Escrow, Admin dapat memeriksa riwayat chat serta progres pengerjaan dan memproses pengembalian dana (refund) apabila artist terbukti melanggar kesepakatan.
                    </div>
                </details>
            </div>

            <div class="mt-8 text-center p-6 bg-stone-50 rounded-2xl border border-stone-200/80">
                <p class="text-xs sm:text-sm text-slate-dark font-medium">
                    Masih punya pertanyaan lain seputar sistem komisi atau pendaftaran artist?
                </p>
                <div class="mt-3 flex items-center justify-center gap-3">
                    <a href="mailto:966raflisaputra@gmail.com" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 text-slate-dark font-bold text-xs font-heading shadow-xs transition">
                        <span>Hubungi Admin</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                   
                </div>
            </div>
        </section>
    </main>
    @include('layouts.footer')
@endsection