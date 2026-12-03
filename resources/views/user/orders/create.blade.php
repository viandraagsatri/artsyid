@extends('layouts.app', ['title' => 'Buat Pesanan Komisi - Artsy ID'])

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
                <nav class="flex items-center gap-2 text-xs text-slate-muted flex-wrap" aria-label="Breadcrumb">
                    <a href="{{ route('katalog') }}" class="hover:text-slate-dark transition">Katalog Komisi</a>
                    <span class="text-stone-300">/</span>
                    <a href="{{ $menuSummary['detail_url'] }}" class="hover:text-slate-dark transition truncate max-w-48">{{ $menuSummary['title'] }}</a>
                    <span class="text-stone-300">/</span>
                    <span class="font-semibold text-slate-dark">Formulir Pesanan</span>
                </nav>

                <div class="bg-white rounded-2xl border border-stone-200/90 p-5 sm:p-6 shadow-2xs">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">
                            Ajukan Pesanan Komisi
                        </h1>
                        @if ($menuSummary['request_type'] === 'instant')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-bold font-heading text-emerald-800">
                                Order Instant
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-pastel-100 border border-pastel-300 text-[11px] font-bold font-heading text-amber-900">
                                Custom Request
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-slate-muted mt-1">
                        Lengkapi brief konsep dan referensi untuk paket <strong class="text-slate-dark">{{ $menuSummary['title'] }}</strong> bersama <strong class="text-slate-dark">{{ $menuSummary['artist_name'] }}</strong>.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs space-y-1.5" role="alert">
                        <div class="font-bold font-heading flex items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                            <span>Periksa kembali formulir pesanan Anda:</span>
                        </div>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('user.orders.store') }}" method="POST" enctype="multipart/form-data" id="create-order-form">
                    @csrf
                    <input type="hidden" name="commission_menu_id" value="{{ $menuSummary['id'] }}">

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-8 space-y-6">
                            <!-- Detail Brief & Konsep -->
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-5">
                                <div class="pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-pastel-200 text-slate-dark text-xs font-black flex items-center justify-center">1</span>
                                        <span>Detail Brief &amp; Konsep Karya</span>
                                    </h2>
                                    <p class="text-xs text-slate-muted mt-1">Jelaskan detail pose, ekspresi, pakaian, dan komposisi yang Anda inginkan.</p>
                                </div>

                                <div>
                                    <label for="concept_description" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                        Deskripsi Konsep Lengkap <span class="text-status-danger-text">*</span>
                                    </label>
                                    <textarea id="concept_description" name="concept_description" rows="5" required minlength="20" maxlength="3000"
                                        placeholder="Contoh: Karakter wanita rambut perak pendek berjaket pastel kuning, pose tersenyum sambil memegang kamera analog, pencahayaan sore hangat..."
                                        class="w-full rounded-xl border border-stone-200 bg-bg-light px-4 py-3 text-xs sm:text-sm text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-pastel-200">{{ $formValues['concept_description'] }}</textarea>
                                    <div class="flex items-center justify-between mt-1 text-[11px] text-slate-muted">
                                        <span>Minimal 20 karakter agar artist memahami detail pesanan Anda.</span>
                                        <span>Maks. 3.000 karakter</span>
                                    </div>
                                    @error('concept_description')
                                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label for="vibes" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Nuansa / Vibes
                                        </label>
                                        <input type="text" id="vibes" name="vibes" maxlength="255"
                                            value="{{ $formValues['vibes'] }}"
                                            placeholder="Ceria, Pastel, Cozy"
                                            class="w-full min-h-11 rounded-xl border border-stone-200 bg-bg-light px-3.5 py-2.5 text-xs sm:text-sm text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                        @error('vibes')
                                            <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="background_type" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Tipe Background
                                        </label>
                                        <input type="text" id="background_type" name="background_type" maxlength="100"
                                            value="{{ $formValues['background_type'] }}"
                                            placeholder="Transparan / Polos / Interior"
                                            class="w-full min-h-11 rounded-xl border border-stone-200 bg-bg-light px-3.5 py-2.5 text-xs sm:text-sm text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                        @error('background_type')
                                            <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="character_count" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Jumlah Karakter <span class="text-status-danger-text">*</span>
                                        </label>
                                        <input type="number" id="character_count" name="character_count" required min="1" max="20"
                                            value="{{ $formValues['character_count'] }}"
                                            class="w-full min-h-11 rounded-xl border border-stone-200 bg-bg-light px-3.5 py-2.5 text-xs sm:text-sm text-slate-dark tabular-nums focus:border-pastel-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                        @error('character_count')
                                            <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </section>

                            <!-- Add-ons Opsional -->
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <div class="pb-3 border-b border-stone-100 flex items-center justify-between gap-2">
                                    <div>
                                        <h2 class="text-base font-bold font-heading text-slate-dark flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-pastel-200 text-slate-dark text-xs font-black flex items-center justify-center">2</span>
                                            <span>Add-ons Tambahan Paket</span>
                                        </h2>
                                        <p class="text-xs text-slate-muted mt-1">Centang add-on yang dibutuhkan; biaya otomatis dihitung ke total dan DP pesanan.</p>
                                    </div>
                                </div>

                                @if (count($addons) > 0)
                                    <div class="space-y-3" id="order-addons-list">
                                        @foreach ($addons as $addon)
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl border border-stone-200 hover:border-pastel-400 bg-bg-light/50 transition">
                                                <label class="flex items-start gap-3 cursor-pointer grow min-w-0 select-none">
                                                    <input type="checkbox"
                                                        name="selected_addons[]"
                                                        value="{{ $addon['id'] }}"
                                                        data-addon-id="{{ $addon['id'] }}"
                                                        data-price="{{ $addon['price'] }}"
                                                        {{ $addon['checked'] ? 'checked' : '' }}
                                                        class="order-addon-checkbox mt-1 w-4 h-4 rounded accent-amber-500 focus:ring-amber-400 cursor-pointer">
                                                    <div class="min-w-0">
                                                        <span class="text-xs sm:text-sm font-bold text-slate-dark font-heading block">{{ $addon['title'] }}</span>
                                                        @if ($addon['description'] !== '')
                                                            <span class="text-[11px] text-slate-muted block mt-0.5">{{ $addon['description'] }}</span>
                                                        @endif
                                                        <span class="text-xs font-bold text-amber-800 mt-1 inline-block tabular-nums">+Rp {{ number_format($addon['price'], 0, ',', '.') }} / item</span>
                                                    </div>
                                                </label>

                                                <div class="flex flex-col items-start sm:items-end gap-1 shrink-0 pl-7 sm:pl-0">
                                                    <div class="flex items-center gap-2">
                                                        <label for="addon-qty-{{ $addon['id'] }}" class="text-[11px] text-slate-muted font-medium">Jumlah:</label>
                                                        <input type="number"
                                                            id="addon-qty-{{ $addon['id'] }}"
                                                            name="addon_qty[{{ $addon['id'] }}]"
                                                            value="{{ $addon['qty'] }}"
                                                            min="1" max="10"
                                                            data-qty-for="{{ $addon['id'] }}"
                                                            class="order-addon-qty w-16 min-h-10 rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-center text-xs font-bold text-slate-dark tabular-nums focus:border-pastel-400 focus:outline-none">
                                                    </div>
                                                    @error('addon_qty.' . $addon['id'])
                                                        <p class="text-[11px] text-status-danger-text">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs text-slate-muted p-4 rounded-xl border border-dashed border-stone-200 bg-stone-50">
                                        Paket komisi ini tidak memiliki opsi add-on tambahan.
                                    </p>
                                @endif
                            </section>

                            <!-- Unggah Referensi -->
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <div class="pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-pastel-200 text-slate-dark text-xs font-black flex items-center justify-center">3</span>
                                        <span>Lampiran Gambar Referensi (Opsional)</span>
                                    </h2>
                                    <p class="text-xs text-slate-muted mt-1">Unggah referensi karakter, palet warna, atau pose (maks. 5 file JPG/PNG/WEBP, masing-masing maks. 5 MB).</p>
                                </div>

                                <div>
                                    <label for="order-references" class="relative block">
                                        <span class="sr-only">Pilih berkas gambar referensi</span>
                                        <input type="file" id="order-references" name="references[]" multiple accept=".jpg,.jpeg,.png,.webp"
                                            class="block w-full text-xs text-slate-body file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border file:border-pastel-300 file:text-xs file:font-bold file:font-heading file:bg-pastel-200 file:text-slate-dark hover:file:bg-pastel-300 file:cursor-pointer cursor-pointer border border-dashed border-stone-300 rounded-xl p-3 bg-stone-50/70">
                                    </label>
                                    @error('references')
                                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                    @enderror
                                    @error('references.*')
                                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                    @enderror
                                    <p id="references-limit-warning" class="hidden text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 mt-2" role="status"></p>
                                </div>

                                <div id="references-preview-grid" class="hidden grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3"></div>
                            </section>

                            <!-- Syarat & Ketentuan Artist -->
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <div class="pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-pastel-200 text-slate-dark text-xs font-black flex items-center justify-center">4</span>
                                        <span>Ketentuan &amp; Persetujuan ToS Artist</span>
                                    </h2>
                                </div>

                                @if (count($tos['can_draw']) > 0 || count($tos['cannot_draw']) > 0)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200/80">
                                            <h3 class="text-xs font-bold font-heading text-emerald-900 mb-2 flex items-center gap-1.5">
                                                <i class="fa-solid fa-circle-check text-emerald-600" aria-hidden="true"></i>
                                                Bisa Digambar
                                            </h3>
                                            @if (count($tos['can_draw']) > 0)
                                                <ul class="space-y-1 text-xs text-emerald-800">
                                                    @foreach ($tos['can_draw'] as $item)
                                                        <li>• {{ $item }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-xs text-emerald-800">Belum ada rincian spesifik.</p>
                                            @endif
                                        </div>

                                        <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200/80">
                                            <h3 class="text-xs font-bold font-heading text-rose-900 mb-2 flex items-center gap-1.5">
                                                <i class="fa-solid fa-circle-xmark text-rose-600" aria-hidden="true"></i>
                                                Tidak Menerima
                                            </h3>
                                            @if (count($tos['cannot_draw']) > 0)
                                                <ul class="space-y-1 text-xs text-rose-800">
                                                    @foreach ($tos['cannot_draw'] as $item)
                                                        <li>• {{ $item }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-xs text-rose-800">Belum ada pantangan khusus.</p>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <p class="text-xs text-slate-muted p-4 rounded-xl bg-stone-50 border border-stone-200/80">
                                        Artist belum mencantumkan daftar Terms of Service terpisah. Pastikan brief Anda mengikuti aturan umum Artsy ID (bebas konten terlarang dan Generative AI).
                                    </p>
                                @endif

                                <label class="flex items-start gap-3 p-3.5 rounded-xl bg-pastel-50 border border-pastel-300 cursor-pointer select-none">
                                    <input type="checkbox" name="agree_tos" value="1" required
                                        {{ $formValues['agree_tos'] ? 'checked' : '' }}
                                        class="mt-0.5 w-4 h-4 rounded accent-amber-500 focus:ring-amber-400 cursor-pointer">
                                    <span class="text-xs text-slate-dark leading-relaxed">
                                        Saya telah membaca ketentuan paket, menyetujui Terms of Service artist, dan memahami mekanisme pembayaran bertahap Escrow serta draf ber-watermark selama pengerjaan.
                                    </span>
                                </label>
                                @error('agree_tos')
                                    <p class="text-xs text-status-danger-text">{{ $message }}</p>
                                @enderror
                            </section>
                        </div>

                        <!-- Ringkasan Paket & Kalkulator Escrow -->
                        <aside class="lg:col-span-4 lg:sticky lg:top-6 space-y-4">
                            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-sm p-5 sm:p-6 space-y-5">
                                <div class="flex items-start gap-3.5 pb-4 border-b border-stone-100">
                                    <div class="w-16 h-16 rounded-xl bg-stone-100 overflow-hidden shrink-0 border border-stone-200 flex items-center justify-center">
                                        @if ($menuSummary['thumbnail_url'])
                                            <img src="{{ $menuSummary['thumbnail_url'] }}" alt="{{ $menuSummary['title'] }}" class="w-full h-full object-cover">
                                        @else
                                            <i class="fa-regular fa-image text-slate-muted text-lg" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2 py-0.5 rounded-full">
                                            {{ $menuSummary['category_name'] }}
                                        </span>
                                        <h3 class="text-sm font-bold font-heading text-slate-dark mt-1.5 line-clamp-2">{{ $menuSummary['title'] }}</h3>
                                        <p class="text-xs text-slate-muted mt-0.5">oleh <strong class="text-slate-dark">{{ $menuSummary['artist_name'] }}</strong></p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200/70">
                                        <span class="text-[10px] text-slate-muted block">Estimasi</span>
                                        <strong class="text-slate-dark font-heading">{{ $menuSummary['estimated_days'] }} Hari</strong>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200/70">
                                        <span class="text-[10px] text-slate-muted block">Revisi</span>
                                        <strong class="text-slate-dark font-heading">{{ $menuSummary['max_revision'] }}x Total</strong>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200/70">
                                        <span class="text-[10px] text-slate-muted block">Sisa Slot</span>
                                        <strong class="text-emerald-700 font-heading">{{ $menuSummary['available_slots'] }} Slot</strong>
                                    </div>
                                </div>

                                <div class="space-y-2.5 pt-2 border-t border-stone-100 text-xs">
                                    <div class="flex items-center justify-between text-slate-muted">
                                        <span>Harga Dasar Paket</span>
                                        <span class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($priceSummary['base_price'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-muted">
                                        <span>Tambahan Add-ons</span>
                                        <span id="order-calc-addons" class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($priceSummary['addons_amount'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between pt-2.5 border-t border-dashed border-stone-200 text-sm">
                                        <span class="font-bold font-heading text-slate-dark">Total Estimasi</span>
                                        <span id="order-calc-total" class="font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($priceSummary['total_amount'], 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="p-3.5 rounded-xl bg-pastel-100 border border-pastel-300 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold uppercase font-heading text-amber-900">Tagihan DP ({{ $priceSummary['dp_percentage'] }}%)</span>
                                        <span id="order-calc-dp" class="text-base font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($priceSummary['dp_amount'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-body">
                                        <span>Sisa Pelunasan Akhir</span>
                                        <span id="order-calc-final" class="font-semibold tabular-nums">Rp {{ number_format($priceSummary['final_amount'], 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <button type="submit" id="submit-order-btn"
                                    class="w-full min-h-11 py-3 px-4 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs sm:text-sm font-heading shadow-xs hover:shadow-sm transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                    <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                                    <span id="submit-order-btn-label">{{ $menuSummary['request_type'] === 'instant' ? 'Buat Pesanan & Terbitkan DP' : 'Kirim Request Komisi' }}</span>
                                </button>

                                <p class="text-[11px] text-center text-slate-muted leading-relaxed">
                                    @if ($menuSummary['request_type'] === 'instant')
                                        Pesanan Instant langsung berstatus Menunggu Pembayaran DP tanpa antrean review artist.
                                    @else
                                        Artist akan meninjau brief Anda terlebih dahulu sebelum tagihan DP diterbitkan.
                                    @endif
                                </p>
                            </div>
                        </aside>
                    </div>
                </form>
            </main>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const calculatorConfig = @json($calculatorConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
            const addonCheckboxes = document.querySelectorAll('.order-addon-checkbox');
            const addonQtyInputs = document.querySelectorAll('.order-addon-qty');
            const calcAddonsEl = document.getElementById('order-calc-addons');
            const calcTotalEl = document.getElementById('order-calc-total');
            const calcDpEl = document.getElementById('order-calc-dp');
            const calcFinalEl = document.getElementById('order-calc-final');
            const referenceInput = document.getElementById('order-references');
            const referenceWarning = document.getElementById('references-limit-warning');
            const previewGrid = document.getElementById('references-preview-grid');
            const orderForm = document.getElementById('create-order-form');
            const submitBtn = document.getElementById('submit-order-btn');
            const submitBtnLabel = document.getElementById('submit-order-btn-label');
            const defaultSubmitLabel = submitBtnLabel ? submitBtnLabel.textContent : '';
            let isSubmitting = false;

            function formatRupiah(amount) {
                return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
            }

            function recalculateOrderTotal() {
                const basePrice = Number(calculatorConfig.basePrice || 0);
                const dpPercentage = calculatorConfig.dpPercentage !== undefined && calculatorConfig.dpPercentage !== null
                    ? Number(calculatorConfig.dpPercentage)
                    : 50;

                let addonsTotal = 0;
                addonCheckboxes.forEach(function (cb) {
                    const addonId = cb.getAttribute('data-addon-id');
                    const qtyInput = document.querySelector('.order-addon-qty[data-qty-for="' + addonId + '"]');
                    let qty = qtyInput ? parseInt(qtyInput.value || '1', 10) : 1;
                    if (Number.isNaN(qty) || qty < 1) qty = 1;
                    if (qty > 10) qty = 10;

                    if (qtyInput) {
                        qtyInput.disabled = !cb.checked;
                        qtyInput.classList.toggle('opacity-50', !cb.checked);
                    }

                    if (cb.checked) {
                        const unitPrice = parseInt(cb.getAttribute('data-price') || '0', 10);
                        addonsTotal += unitPrice * qty;
                    }
                });

                const grandTotal = basePrice + addonsTotal;
                const dpAmount = Math.round((grandTotal * dpPercentage) / 100);
                const finalAmount = grandTotal - dpAmount;

                if (calcAddonsEl) calcAddonsEl.textContent = formatRupiah(addonsTotal);
                if (calcTotalEl) calcTotalEl.textContent = formatRupiah(grandTotal);
                if (calcDpEl) calcDpEl.textContent = formatRupiah(dpAmount);
                if (calcFinalEl) calcFinalEl.textContent = formatRupiah(finalAmount);
            }

            addonCheckboxes.forEach(function (cb) {
                cb.addEventListener('change', recalculateOrderTotal);
            });

            addonQtyInputs.forEach(function (input) {
                input.addEventListener('input', recalculateOrderTotal);
                input.addEventListener('change', recalculateOrderTotal);
            });

            if (referenceInput && previewGrid) {
                referenceInput.addEventListener('change', function () {
                    while (previewGrid.firstChild) {
                        previewGrid.removeChild(previewGrid.firstChild);
                    }

                    const allFiles = Array.from(referenceInput.files || []);
                    if (referenceWarning) {
                        if (allFiles.length > 5) {
                            referenceWarning.textContent = 'Anda memilih ' + allFiles.length + ' file. Maksimal hanya 5 file referensi yang dapat dikirim.';
                            referenceWarning.classList.remove('hidden');
                        } else {
                            referenceWarning.textContent = '';
                            referenceWarning.classList.add('hidden');
                        }
                    }

                    const files = allFiles.slice(0, 5);
                    if (files.length === 0) {
                        previewGrid.classList.add('hidden');
                        previewGrid.classList.remove('grid');
                        return;
                    }

                    previewGrid.classList.remove('hidden');
                    previewGrid.classList.add('grid');

                    files.forEach(function (file) {
                        const card = document.createElement('div');
                        card.className = 'rounded-xl border border-stone-200 bg-stone-50 overflow-hidden';

                        const imgWrap = document.createElement('div');
                        imgWrap.className = 'aspect-square bg-stone-100 overflow-hidden';

                        const img = document.createElement('img');
                        img.className = 'w-full h-full object-cover';
                        img.alt = file.name;
                        const objectUrl = URL.createObjectURL(file);
                        img.src = objectUrl;
                        img.addEventListener('load', function () {
                            URL.revokeObjectURL(objectUrl);
                        });

                        const caption = document.createElement('p');
                        caption.className = 'px-2 py-1.5 text-[10px] text-slate-muted truncate';
                        caption.textContent = file.name;

                        imgWrap.appendChild(img);
                        card.appendChild(imgWrap);
                        card.appendChild(caption);
                        previewGrid.appendChild(card);
                    });
                });
            }

            if (orderForm && submitBtn) {
                orderForm.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }

                    isSubmitting = true;
                    submitBtn.disabled = true;
                    if (submitBtnLabel) {
                        submitBtnLabel.textContent = 'Memproses Pesanan...';
                    }
                });
            }

            recalculateOrderTotal();
            window.addEventListener('pageshow', function () {
                isSubmitting = false;
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
                if (submitBtnLabel) {
                    submitBtnLabel.textContent = defaultSubmitLabel;
                }
                recalculateOrderTotal();
            });
        });
    </script>
@endsection
