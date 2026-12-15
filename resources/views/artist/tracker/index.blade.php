@extends('layouts.app', ['title' => 'Progres Pengerjaan & Watermark - Artsy ID'])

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
                    <!-- Bagian header -->
                    <div class="bg-white rounded-2xl border border-stone-200/90 p-5 sm:p-6 shadow-2xs">
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Progres Pengerjaan &amp; Watermark</h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Unggah draf 4 tahap secara berurutan. Setiap pratinjau client otomatis diberi watermark diagonal sebelum pelunasan.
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

                    <!-- Ringkasan progres -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-1">
                            <span class="text-xs font-medium text-slate-muted block">Perlu Unggah / Revisi</span>
                            <p class="text-2xl font-black font-heading text-slate-dark tabular-nums">{{ $summary['needs_action_count'] }}</p>
                            <span class="text-[11px] text-slate-muted block">Pesanan siap dikerjakan atau diperbaiki</span>
                        </div>

                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-1">
                            <span class="text-xs font-medium text-slate-muted block">Menunggu Tinjauan Client</span>
                            <p class="text-2xl font-black font-heading text-slate-dark tabular-nums">{{ $summary['in_review_count'] }}</p>
                            <span class="text-[11px] text-slate-muted block">Draf ber-watermark sedang diperiksa client</span>
                        </div>

                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-1">
                            <span class="text-xs font-medium text-slate-muted block">Menunggu Pelunasan Akhir</span>
                            <p class="text-2xl font-black font-heading text-slate-dark tabular-nums">{{ $summary['awaiting_final_count'] }}</p>
                            <span class="text-[11px] text-slate-muted block">Tahap Rendering telah disetujui client</span>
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

                        <form action="{{ route('artist.tracker.index') }}" method="GET" class="flex items-center gap-2 w-full xl:w-auto">
                            @if ($filters['filter'] !== 'all')
                                <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
                            @endif
                            <div class="relative flex items-center grow xl:w-72">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5" aria-hidden="true"></i>
                                <input type="search" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari nomor order, paket, client..."
                                    aria-label="Cari pesanan di tracker"
                                    class="w-full min-h-11 rounded-xl border border-stone-200 bg-white pl-9 pr-3 py-2 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                            </div>
                            <button type="submit"
                                class="min-h-11 px-4 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark transition cursor-pointer shrink-0">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('artist.tracker.index') }}"
                                    class="min-h-11 inline-flex items-center px-3 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-semibold text-slate-muted hover:text-slate-dark transition shrink-0">
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    @if ($workspace)
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                            <!-- Kolom Kiri: Antrean Pesanan Aktif -->
                            <aside class="xl:col-span-4 space-y-3">
                                <div class="flex items-center justify-between px-1">
                                    <h2 class="text-sm font-bold font-heading text-slate-dark">Antrean Pengerjaan ({{ count($orders) }})</h2>
                                    <span class="text-[11px] text-slate-muted">Pilih pesanan</span>
                                </div>

                                @forelse ($orders as $item)
                                    <a href="{{ $item['select_url'] }}"
                                        class="block rounded-2xl border p-4 transition space-y-2.5 {{ $item['selected'] ? 'border-amber-400 bg-pastel-50/70 shadow-xs' : 'border-stone-200/90 bg-white hover:border-pastel-300' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="text-[11px] font-bold font-heading text-slate-muted block">#{{ $item['order_number'] }}</span>
                                                <h3 class="text-sm font-bold font-heading text-slate-dark truncate">{{ $item['menu_title'] }}</h3>
                                            </div>
                                            @if ($item['status_tone'] === 'amber')
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold shrink-0">{{ $item['status_label'] }}</span>
                                            @elseif ($item['status_tone'] === 'sky')
                                                <span class="px-2 py-0.5 rounded-full bg-status-info-bg border border-status-info-border text-status-info-text text-[10px] font-bold shrink-0">{{ $item['status_label'] }}</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-slate-muted text-[10px] font-bold shrink-0">{{ $item['status_label'] }}</span>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between gap-2 text-xs text-slate-body">
                                            <span class="truncate">Client: <strong class="text-slate-dark">{{ $item['client_name'] }}</strong></span>
                                            <span class="text-[11px] font-semibold text-slate-muted shrink-0">{{ $item['approved_count'] }}/4 Tahap</span>
                                        </div>

                                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-stone-200/70 text-[11px] text-slate-muted">
                                            <span class="truncate font-medium text-slate-dark">{{ $item['current_stage_label'] }}</span>
                                            <span class="shrink-0">Revisi {{ $item['revision_used'] }}/{{ $item['max_revision'] }}</span>
                                        </div>
                                    </a>
                                @empty
                                    <div class="bg-white rounded-2xl border border-stone-200/90 p-5 text-xs text-slate-muted">
                                        Tidak ada pesanan pada tab filter ini, menampilkan pesanan yang dipilih.
                                    </div>
                                @endforelse
                            </aside>

                            <!-- Kolom kanan: progres pesanan terpilih -->
                            <div class="xl:col-span-8 space-y-6">
                                <!-- Info pesanan dan brief -->
                                <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-xs font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                                    {{ $workspace['order']['category_name'] }}
                                                </span>
                                                <span class="text-xs font-bold text-slate-muted">#{{ $workspace['order']['order_number'] }}</span>
                                                @if ($workspace['order']['status_tone'] === 'amber')
                                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold font-heading">{{ $workspace['order']['status_label'] }}</span>
                                                @elseif ($workspace['order']['status_tone'] === 'sky')
                                                    <span class="px-2.5 py-0.5 rounded-full bg-status-info-bg border border-status-info-border text-status-info-text text-[10px] font-bold font-heading">{{ $workspace['order']['status_label'] }}</span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-slate-muted text-[10px] font-bold font-heading">{{ $workspace['order']['status_label'] }}</span>
                                                @endif
                                            </div>
                                            <h2 class="text-lg font-black font-heading text-slate-dark mt-2">{{ $workspace['order']['menu_title'] }}</h2>
                                            <p class="text-xs text-slate-body mt-1">{{ $workspace['order']['status_description'] }}</p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            <span class="px-3 py-1.5 rounded-xl bg-stone-100 text-xs font-bold font-heading text-slate-dark">
                                                Kuota Revisi: {{ $workspace['revisionSummary']['used'] }}/{{ $workspace['revisionSummary']['max'] }}
                                            </span>
                                            <a href="{{ $workspace['order']['detail_url'] }}"
                                                class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-dark transition">
                                                <span>Detail Order</span>
                                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                            <span class="text-[10px] text-slate-muted block">Client</span>
                                            <strong class="text-slate-dark font-heading">{{ $workspace['order']['client_name'] }}</strong>
                                        </div>
                                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                            <span class="text-[10px] text-slate-muted block">Batas Estimasi</span>
                                            <strong class="text-slate-dark font-heading">{{ $workspace['order']['deadline_label'] }}</strong>
                                        </div>
                                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                            <span class="text-[10px] text-slate-muted block">Total Tagihan</span>
                                            <strong class="text-slate-dark font-heading tabular-nums">Rp {{ number_format($workspace['order']['total_amount'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                            <span class="text-[10px] text-slate-muted block">Potongan Admin</span>
                                            <strong class="text-slate-dark font-heading tabular-nums">Rp {{ number_format($workspace['order']['total_potongan'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="p-3 rounded-xl bg-pastel-100/70 border border-pastel-300">
                                            <span class="text-[10px] text-amber-900 block">Sisa Pelunasan</span>
                                            <strong class="text-slate-dark font-heading tabular-nums">Rp {{ number_format($workspace['order']['final_amount'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                            <span class="text-[10px] text-slate-muted block">Total Komisi</span>
                                            <strong class="text-slate-dark font-heading tabular-nums">Rp {{ number_format($workspace['order']['total_amount'] - $workspace['order']['total_potongan'], 0, ',', '.') }}</strong>
                                        </div>
                                    </div>

                                    <details class="rounded-xl border border-stone-200/80 bg-stone-50/70">
                                        <summary class="min-h-11 sm:min-h-9 px-4 py-2 flex items-center justify-between text-xs font-bold font-heading text-slate-dark cursor-pointer select-none">
                                            <span>Lihat Brief Konsep, Add-ons, &amp; Referensi ({{ count($workspace['order']['references']) }})</span>
                                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-muted" aria-hidden="true"></i>
                                        </summary>
                                        <div class="px-4 pb-4 pt-2 border-t border-stone-200/70 space-y-4 text-xs">
                                            <p class="text-slate-body whitespace-pre-line bg-white p-3.5 rounded-xl border border-stone-200/80">{{ $workspace['order']['concept_description'] }}</p>

                                            <div class="flex flex-wrap gap-3 text-[11px] text-slate-muted">
                                                <span>Karakter: <strong class="text-slate-dark">{{ $workspace['order']['character_count'] }}</strong></span>
                                                <span>Vibes: <strong class="text-slate-dark">{{ $workspace['order']['vibes'] ?: '-' }}</strong></span>
                                                <span>Background: <strong class="text-slate-dark">{{ $workspace['order']['background_type'] ?: '-' }}</strong></span>
                                            </div>

                                            @if (count($workspace['order']['addons']) > 0)
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($workspace['order']['addons'] as $addon)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-stone-200 text-[11px] text-slate-dark font-medium">
                                                            <span>{{ $addon['title'] }} ({{ $addon['qty'] }}x)</span>
                                                            @if ($addon['is_dynamic'])
                                                                <span class="text-[9px] font-bold uppercase text-sky-800 bg-sky-50 px-1.5 py-0.5 rounded">Dinamis</span>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if (count($workspace['order']['references']) > 0)
                                                <div class="grid grid-cols-3 sm:grid-cols-5 gap-2.5">
                                                    @foreach ($workspace['order']['references'] as $ref)
                                                        <a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer"
                                                            class="block rounded-xl border border-stone-200 overflow-hidden bg-white hover:border-pastel-400 transition">
                                                            <div class="aspect-square overflow-hidden">
                                                                <img src="{{ $ref['url'] }}" alt="{{ $ref['label'] }}" class="w-full h-full object-cover">
                                                            </div>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </details>
                                </section>

                                <!-- Form unggah progres tahap aktif -->
                                @if ($workspace['activeUploadTrack'])
                                    <section class="bg-white rounded-2xl border border-amber-300 shadow-xs p-5 sm:p-6 space-y-4">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                                    {{ $workspace['activeUploadTrack']['status'] === 'revision' ? 'Unggah Perbaikan Revisi' : 'Tahap Pengerjaan Aktif' }}
                                                </span>
                                                <h3 class="text-base font-bold font-heading text-slate-dark mt-1.5">
                                                    Unggah Tahap {{ $workspace['activeUploadTrack']['step'] }}: {{ $workspace['activeUploadTrack']['name'] }}
                                                </h3>
                                            </div>
                                        </div>

                                        @if ($workspace['activeUploadTrack']['step'] === 4)
                                            <div class="p-3.5 rounded-xl bg-status-info-bg border border-status-info-border text-status-info-text text-xs leading-relaxed">
                                                <strong>Tahap Final (Rendering):</strong> Berkas resolusi penuh yang Anda unggah di tahap ini disimpan aman di penyimpanan privat Escrow untuk client setelah pelunasan. Sistem otomatis membuatkan salinan pratinjau ber-watermark <strong>ARTSY ID - PREVIEW ONLY</strong> untuk tinjauan client.
                                            </div>
                                        @else
                                            <div class="p-3.5 rounded-xl bg-pastel-50 border border-pastel-300 text-amber-900 text-xs leading-relaxed">
                                                <strong>Proteksi Watermark Otomatis:</strong> Sistem akan memasang watermark diagonal <strong>ARTSY ID - PREVIEW ONLY</strong> secara otomatis sebelum pratinjau ditampilkan ke client.
                                            </div>
                                        @endif

                                        @if (count($workspace['activeUploadTrack']['revisions']) > 0)
                                            <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 space-y-1.5 text-xs">
                                                <span class="font-bold font-heading text-sky-900 block">Catatan Revisi Terbaru Client:</span>
                                                <p class="text-slate-dark whitespace-pre-line">{{ $workspace['activeUploadTrack']['revisions'][0]['notes'] }}</p>
                                                <span class="text-[10px] text-slate-muted block">Dikirim {{ $workspace['activeUploadTrack']['revisions'][0]['created_at_label'] }}</span>
                                            </div>
                                        @endif

                                        <form action="{{ $workspace['activeUploadTrack']['upload_url'] }}" method="POST" enctype="multipart/form-data" id="upload-draft-form" class="space-y-4">
                                            @csrf
                                            <div>
                                                <label for="draft_image" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                                    Pilih Gambar Draf ({{ $workspace['activeUploadTrack']['step'] === 4 ? 'Karya Final Resolusi Penuh' : 'Draf Progres' }}) <span class="text-status-danger-text">*</span>
                                                </label>
                                                <input type="file" id="draft_image" name="draft_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required
                                                    class="block w-full text-xs text-slate-body file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border file:border-pastel-300 file:text-xs file:font-bold file:font-heading file:bg-pastel-100 file:text-slate-dark hover:file:bg-pastel-200 cursor-pointer border border-stone-200 rounded-xl p-1.5 bg-stone-50">
                                                <p id="draft-file-selected-name" class="text-[11px] text-slate-muted mt-1">Format JPG, JPEG, PNG, atau WebP (maksimal 10 MB).</p>
                                                @error('draft_image')
                                                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <div>
                                                <label for="track_notes" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                                    Catatan untuk Client (Opsional)
                                                </label>
                                                <textarea id="track_notes" name="notes" rows="2" maxlength="1000"
                                                    placeholder="Contoh: Sketsa pose dan proporsi utama sudah disesuaikan dengan referensi..."
                                                    class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">{{ old('notes') }}</textarea>
                                                @error('notes')
                                                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>

                                            <button type="submit" id="submit-draft-btn"
                                                class="min-h-11 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                <i class="fa-solid fa-cloud-arrow-up text-xs" aria-hidden="true"></i>
                                                <span id="submit-draft-btn-label">Kirim Draf Tahap {{ $workspace['activeUploadTrack']['name'] }}</span>
                                            </button>
                                        </form>
                                    </section>
                                @elseif ($workspace['order']['status'] === 'review')
                                    <div class="p-4 rounded-2xl bg-pastel-50 border border-pastel-300 text-amber-900 text-xs sm:text-sm flex items-start gap-3">
                                        <i class="fa-solid fa-hourglass-half shrink-0 mt-0.5" aria-hidden="true"></i>
                                        <span>Draf progres saat ini sedang menunggu persetujuan atau catatan revisi dari client sebelum tahap berikutnya terbuka.</span>
                                    </div>
                                @elseif ($workspace['order']['status'] === 'awaiting_final_payment')
                                    <div class="p-4 rounded-2xl bg-status-info-bg border border-status-info-border text-status-info-text text-xs sm:text-sm flex items-start gap-3">
                                        <i class="fa-solid fa-receipt shrink-0 mt-0.5" aria-hidden="true"></i>
                                        <span>Seluruh 4 tahap progres telah disetujui client. Pesanan menunggu pelunasan akhir oleh client melalui Midtrans.</span>
                                    </div>
                                @endif

                                <!-- Linimasa 4 Tahap & Pratinjau Watermark -->
                                <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-base font-bold font-heading text-slate-dark">Linimasa Progres 4 Tahap</h3>
                                            <p class="text-xs text-slate-muted mt-0.5">Pratinjau ber-watermark yang dilihat client pada setiap tahap pengerjaan.</p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        @foreach ($workspace['tracks'] as $track)
                                            <div class="rounded-2xl border p-4 space-y-3 {{ $track['tone'] === 'emerald' ? 'border-emerald-200 bg-emerald-50/50' : ($track['tone'] === 'amber' ? 'border-amber-300 bg-pastel-50/70' : ($track['tone'] === 'sky' ? 'border-sky-200 bg-sky-50/50' : 'border-stone-200 bg-stone-50/70')) }}">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div>
                                                        <span class="text-[10px] font-bold uppercase text-slate-muted block">Tahap {{ $track['step'] }}</span>
                                                        <h4 class="text-sm font-bold font-heading text-slate-dark">{{ $track['name'] }}</h4>
                                                    </div>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold font-heading border {{ $track['tone'] === 'emerald' ? 'bg-status-success-bg border-status-success-border text-status-success-text' : ($track['tone'] === 'amber' ? 'bg-amber-100 border-amber-300 text-amber-900' : ($track['tone'] === 'sky' ? 'bg-status-info-bg border-status-info-border text-status-info-text' : 'bg-white border-stone-200 text-slate-muted')) }}">
                                                        {{ $track['status_label'] }}
                                                    </span>
                                                </div>

                                                @if ($track['has_preview'])
                                                    <div class="space-y-2">
                                                        <div class="rounded-xl overflow-hidden border border-stone-200 bg-white select-none">
                                                            <img src="{{ $track['preview_url'] }}" alt="Pratinjau ber-watermark {{ $track['name'] }}"
                                                                draggable="false" oncontextmenu="return false;"
                                                                class="w-full h-44 object-cover">
                                                        </div>
                                                        <button type="button"
                                                            data-preview-src="{{ $track['preview_url'] }}"
                                                            data-preview-title="Pratinjau Tahap {{ $track['step'] }}: {{ $track['name'] }}"
                                                            class="js-open-preview-btn min-h-11 sm:min-h-9 w-full inline-flex items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 px-3 py-1.5 text-[11px] font-bold font-heading text-slate-dark transition cursor-pointer">
                                                            <i class="fa-solid fa-magnifying-glass-plus text-[11px]" aria-hidden="true"></i>
                                                            <span>Perbesar Pratinjau Ber-Watermark</span>
                                                        </button>
                                                    </div>
                                                @elseif ($track['is_processing_watermark'])
                                                    <div class="p-3 rounded-xl bg-white border border-amber-200 text-[11px] text-amber-900 flex items-center gap-2">
                                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                                        <span>Pratinjau ber-watermark sedang disiapkan, muat ulang halaman beberapa saat lagi.</span>
                                                    </div>
                                                @else
                                                    <div class="p-3 rounded-xl bg-white/80 border border-dashed border-stone-200 text-[11px] text-slate-muted">
                                                        {{ $track['is_locked'] ? 'Terkunci hingga tahap sebelumnya disetujui client.' : 'Belum ada draf yang diunggah pada tahap ini.' }}
                                                    </div>
                                                @endif

                                                @if ($track['notes'])
                                                    <p class="text-[11px] text-slate-body bg-white/90 p-2.5 rounded-xl border border-stone-200/70">
                                                        <strong class="text-slate-dark">Catatan Anda:</strong> {{ $track['notes'] }}
                                                    </p>
                                                @endif

                                                @if ($track['has_final_file'])
                                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-800">
                                                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                                                        <span>File final resolusi penuh tersimpan aman di Escrow</span>
                                                    </span>
                                                @endif

                                                @if (count($track['revisions']) > 0)
                                                    <div class="space-y-1.5 pt-1 border-t border-stone-200/70">
                                                        <span class="text-[10px] font-bold uppercase text-slate-muted block">Riwayat Revisi ({{ count($track['revisions']) }})</span>
                                                        @foreach ($track['revisions'] as $rev)
                                                            <div class="p-2 rounded-lg bg-white border border-stone-200 text-[11px]">
                                                                <div class="flex items-center justify-between gap-2 text-[10px] text-slate-muted">
                                                                    <span>{{ $rev['status_label'] }}</span>
                                                                    <span>{{ $rev['created_at_label'] }}</span>
                                                                </div>
                                                                <p class="text-slate-dark mt-1">{{ $rev['notes'] }}</p>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </section>

                                <!-- Pengajuan biaya tambahan -->
                                <section id="dynamic-invoices-section" class="scroll-mt-6 bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-5">
                                    <div>
                                        <h3 class="text-base font-bold font-heading text-slate-dark">Pengajuan Add-on Dinamis (Dynamic Invoice)</h3>
                                        <p class="text-xs text-slate-muted mt-0.5">
                                            Jika client meminta tambahan di tengah pengerjaan (mis. detail background atau karakter ekstra), ajukan biayanya di sini. Biaya yang disetujui client otomatis masuk ke tagihan pelunasan akhir.
                                        </p>
                                    </div>

                                    @if ($workspace['canCreateDynamicInvoice'])
                                        <form action="{{ $workspace['dynamicInvoiceStoreUrl'] }}" method="POST" id="dynamic-invoice-form" class="p-4 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-4">
                                            @csrf
                                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                                <div class="sm:col-span-6">
                                                    <label for="dynamic_title" class="block text-xs font-bold font-heading text-slate-dark mb-1">Deskripsi Tambahan <span class="text-status-danger-text">*</span></label>
                                                    <input type="text" id="dynamic_title" name="title" value="{{ old('title') }}" minlength="3" maxlength="150" required
                                                        placeholder="Contoh: Tambah Background Kota Malam"
                                                        class="w-full min-h-11 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs text-slate-dark focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                                    @error('title')
                                                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                                    @enderror
                                                </div>

                                                <div class="sm:col-span-2">
                                                    <label for="dynamic_qty" class="block text-xs font-bold font-heading text-slate-dark mb-1">Qty <span class="text-status-danger-text">*</span></label>
                                                    <input type="number" id="dynamic_qty" name="qty" value="{{ old('qty', 1) }}" min="1" max="10" required
                                                        class="w-full min-h-11 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-slate-dark tabular-nums focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                                </div>

                                                <div class="sm:col-span-4">
                                                    <label for="dynamic_price" class="block text-xs font-bold font-heading text-slate-dark mb-1">Harga Satuan (Rp) <span class="text-status-danger-text">*</span></label>
                                                    <input type="number" id="dynamic_price" name="price" value="{{ old('price') }}" min="1000" max="100000000" step="1000" required
                                                        placeholder="50000"
                                                        class="w-full min-h-11 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs text-slate-dark tabular-nums focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                                    @error('price')
                                                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                                <span class="text-xs text-slate-body">
                                                    Subtotal Pengajuan: <strong id="dynamic-subtotal-preview" class="text-slate-dark font-heading tabular-nums">Rp 0</strong>
                                                </span>

                                                <button type="submit" id="submit-dynamic-btn"
                                                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-2xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                                                    <span id="submit-dynamic-btn-label">Ajukan Biaya Tambahan</span>
                                                </button>
                                            </div>
                                        </form>
                                    @endif

                                    @if (count($workspace['dynamicInvoices']) > 0)
                                        <div class="space-y-2.5">
                                            @foreach ($workspace['dynamicInvoices'] as $dyn)
                                                <div class="p-3.5 rounded-xl border border-stone-200 bg-bg-light/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                    <div class="space-y-0.5 min-w-0">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <strong class="text-xs font-heading text-slate-dark">{{ $dyn['title'] }}</strong>
                                                            @if ($dyn['status_tone'] === 'sky')
                                                                <span class="px-2 py-0.5 rounded-full bg-status-info-bg border border-status-info-border text-status-info-text text-[10px] font-bold">{{ $dyn['status_label'] }}</span>
                                                            @elseif ($dyn['status_tone'] === 'amber')
                                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold">{{ $dyn['status_label'] }}</span>
                                                            @else
                                                                <span class="px-2 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-slate-muted text-[10px] font-bold">{{ $dyn['status_label'] }}</span>
                                                            @endif
                                                        </div>
                                                        <p class="text-[11px] text-slate-muted">
                                                            {{ $dyn['invoice_number'] }} · {{ $dyn['qty'] }}x Rp {{ number_format($dyn['unit_price'], 0, ',', '.') }} · Diajukan {{ $dyn['created_at_label'] }}
                                                        </p>
                                                    </div>

                                                    <div class="flex items-center gap-3 shrink-0">
                                                        <strong class="text-sm font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($dyn['amount'], 0, ',', '.') }}</strong>
                                                        @if ($dyn['can_cancel'])
                                                            <form action="{{ $dyn['cancel_url'] }}" method="POST" class="js-lock-on-submit" data-busy-text="Membatalkan...">
                                                                @csrf
                                                                <button type="submit"
                                                                    class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border text-[11px] font-bold font-heading text-status-danger-text cursor-pointer transition disabled:opacity-60 disabled:cursor-not-allowed">
                                                                    <span>Batalkan</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-muted">Belum ada pengajuan biaya tambahan untuk pesanan ini.</p>
                                    @endif
                                </section>

                                <!-- Chat internal pesanan -->
                                <section id="order-chat" class="scroll-mt-6 bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                                        <div>
                                            <h3 class="text-base font-bold font-heading text-slate-dark">Diskusi Pesanan dengan Client</h3>
                                            <p class="text-xs text-slate-muted mt-0.5">Gunakan ruang chat ini untuk konfirmasi detail konsep atau negosiasi add-on secara tercatat.</p>
                                        </div>
                                    </div>

                                    <div class="js-chat-scroll-box space-y-3 max-h-96 overflow-y-auto pr-1">
                                        @forelse ($workspace['chats'] as $chat)
                                            <div class="flex flex-col {{ $chat['is_mine'] ? 'items-end' : 'items-start' }}">
                                                <div class="max-w-md w-full sm:w-auto rounded-2xl border p-3.5 space-y-2 {{ $chat['is_mine'] ? 'bg-pastel-100/80 border-pastel-300' : 'bg-stone-50 border-stone-200' }}">
                                                    <div class="flex items-center justify-between gap-3 text-[10px] text-slate-muted">
                                                        <strong class="text-slate-dark font-heading">{{ $chat['sender_name'] }} ({{ $chat['sender_role_label'] }})</strong>
                                                        <span>{{ $chat['created_at_label'] }}</span>
                                                    </div>
                                                    <p class="text-xs text-slate-dark whitespace-pre-line wrap-break-word leading-relaxed">{{ $chat['message'] }}</p>
                                                    @if ($chat['has_attachment'])
                                                        <a href="{{ $chat['attachment_url'] }}" target="_blank" rel="noopener noreferrer" class="block rounded-xl overflow-hidden border border-stone-200 bg-white">
                                                            <img src="{{ $chat['attachment_url'] }}" alt="Lampiran chat" class="max-h-48 w-auto object-contain">
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <p class="text-xs text-slate-muted p-4 rounded-xl bg-stone-50 border border-dashed border-stone-200 text-center">
                                                Belum ada percakapan untuk pesanan ini. Mulai diskusikan detail progres bersama client.
                                            </p>
                                        @endforelse
                                    </div>

                                    @if ($workspace['canChat'])
                                        <form action="{{ $workspace['chatStoreUrl'] }}" method="POST" enctype="multipart/form-data" class="pt-3 border-t border-stone-100 space-y-3 js-lock-on-submit" data-busy-text="Mengirim...">
                                            @csrf
                                            <input type="hidden" name="redirect_to" value="tracker">
                                            <div>
                                                <label for="tracker_chat_message" class="sr-only">Tulis pesan ke client</label>
                                                <textarea id="tracker_chat_message" name="message" rows="2" maxlength="2000"
                                                    placeholder="Tulis pesan untuk client..."
                                                    class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">{{ old('message') }}</textarea>
                                                @error('message')
                                                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                <div class="min-w-0">
                                                    <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                                        aria-label="Lampirkan gambar di chat"
                                                        class="text-xs text-slate-body file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border file:border-stone-200 file:text-[11px] file:font-bold file:bg-stone-50 file:text-slate-dark cursor-pointer">
                                                    @error('attachment')
                                                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                                <button type="submit"
                                                    class="min-h-11 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark transition cursor-pointer shrink-0 disabled:opacity-60 disabled:cursor-not-allowed">
                                                    <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
                                                    <span>Kirim Pesan</span>
                                                </button>
                                            </div>
                                        </form>
                                    @else
                                        <p class="text-[11px] text-slate-muted pt-2 border-t border-stone-100">Chat ditutup karena status pesanan sudah berakhir.</p>
                                    @endif
                                </section>
                            </div>
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                <i class="fa-solid fa-stamp" aria-hidden="true"></i>
                            </div>
                            <h2 class="font-heading font-bold text-base text-slate-dark">
                                {{ $hasActiveFilters ? 'Tidak Ada Pesanan Aktif yang Cocok' : 'Belum Ada Pesanan Berjalan' }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                {{ $hasActiveFilters ? 'Coba atur ulang filter status atau kata kunci pencarian Anda.' : 'Pesanan muncul di halaman ini setelah client menyelesaikan pembayaran DP dan dana aman di Escrow.' }}
                            </p>
                            <div class="pt-2">
                                @if ($hasActiveFilters)
                                    <a href="{{ route('artist.tracker.index') }}" class="btn-secondary min-h-11 text-xs">Atur Ulang Filter</a>
                                @else
                                    <a href="{{ route('artist.orders.index') }}" class="btn-primary min-h-11 text-xs">Lihat Pesanan Masuk</a>
                                @endif
                            </div>
                        </div>
                    @endif
                </main>
            </div>
        </div>
    </div>

    <!-- Modal Pratinjau Ber-Watermark -->
    <div id="preview-lightbox-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="preview-lightbox-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-xl max-w-3xl w-full p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h3 id="preview-lightbox-title" class="text-sm font-bold font-heading text-slate-dark">Pratinjau Ber-Watermark</h3>
                <button type="button" id="close-preview-lightbox-btn"
                    class="min-h-11 sm:min-h-9 px-3 py-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-dark cursor-pointer">
                    Tutup
                </button>
            </div>
            <div class="rounded-xl overflow-hidden border border-stone-200 bg-stone-50 select-none">
                <img id="preview-lightbox-img" src="" alt="Pratinjau karya ber-watermark" draggable="false" oncontextmenu="return false;" class="w-full max-h-[72vh] object-contain mx-auto">
            </div>
            <p class="text-[11px] text-slate-muted text-center">Pratinjau ini adalah gambar ber-watermark yang dilihat client pada tahap pengerjaan ini.</p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mainScrollContainer = document.getElementById('main-scroll-container');

            function scrollChatListToBottom() {
                document.querySelectorAll('.js-chat-scroll-box').forEach(function (box) {
                    box.scrollTop = box.scrollHeight;
                });
            }

            function alignHashInsideMainScroll() {
                const hash = window.location.hash;
                if (!hash || !mainScrollContainer) return;
                if (hash !== '#order-chat' && hash !== '#dynamic-invoices-section') return;

                const target = document.querySelector(hash);
                if (!target) return;

                window.scrollTo(0, 0);
                let ancestor = mainScrollContainer.parentElement;
                while (ancestor) {
                    if (ancestor.scrollTop) ancestor.scrollTop = 0;
                    ancestor = ancestor.parentElement;
                }

                const containerRect = mainScrollContainer.getBoundingClientRect();
                const targetRect = target.getBoundingClientRect();
                const topOffset = mainScrollContainer.scrollTop + (targetRect.top - containerRect.top) - 20;
                mainScrollContainer.scrollTo({ top: Math.max(0, topOffset), behavior: 'smooth' });
            }

            scrollChatListToBottom();
            window.requestAnimationFrame(alignHashInsideMainScroll);
            window.addEventListener('hashchange', alignHashInsideMainScroll);

            const draftInput = document.getElementById('draft_image');
            const draftNameEl = document.getElementById('draft-file-selected-name');
            if (draftInput && draftNameEl) {
                draftInput.addEventListener('change', function () {
                    const file = draftInput.files && draftInput.files[0];
                    draftNameEl.textContent = file
                        ? 'File dipilih: ' + file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)'
                        : 'Format JPG, JPEG, PNG, atau WebP (maksimal 10 MB).';
                });
            }

            const qtyInput = document.getElementById('dynamic_qty');
            const priceInput = document.getElementById('dynamic_price');
            const subtotalEl = document.getElementById('dynamic-subtotal-preview');
            function updateDynamicSubtotal() {
                if (!qtyInput || !priceInput || !subtotalEl) return;
                const qty = Math.max(0, parseInt(qtyInput.value || '0', 10) || 0);
                const price = Math.max(0, parseInt(priceInput.value || '0', 10) || 0);
                subtotalEl.textContent = 'Rp ' + (qty * price).toLocaleString('id-ID');
            }
            if (qtyInput && priceInput && subtotalEl) {
                qtyInput.addEventListener('input', updateDynamicSubtotal);
                priceInput.addEventListener('input', updateDynamicSubtotal);
                updateDynamicSubtotal();
            }

            const previewModal = document.getElementById('preview-lightbox-modal');
            const previewImg = document.getElementById('preview-lightbox-img');
            const previewTitle = document.getElementById('preview-lightbox-title');
            const closePreviewBtn = document.getElementById('close-preview-lightbox-btn');
            let lastFocused = null;

            function closePreviewModal() {
                if (!previewModal) return;
                previewModal.classList.add('hidden');
                previewModal.classList.remove('flex');
                if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
            }

            document.querySelectorAll('.js-open-preview-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!previewModal || !previewImg) return;
                    lastFocused = document.activeElement;
                    previewImg.src = btn.getAttribute('data-preview-src') || '';
                    if (previewTitle) previewTitle.textContent = btn.getAttribute('data-preview-title') || 'Pratinjau Ber-Watermark';
                    previewModal.classList.remove('hidden');
                    previewModal.classList.add('flex');
                    if (closePreviewBtn) closePreviewBtn.focus();
                });
            });

            if (closePreviewBtn && previewModal) {
                closePreviewBtn.addEventListener('click', closePreviewModal);
                previewModal.addEventListener('click', function (e) { if (e.target === previewModal) closePreviewModal(); });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && previewModal && !previewModal.classList.contains('hidden')) {
                    closePreviewModal();
                }
            });

            function bindSubmitLock(formId, btnId, labelId, busyText) {
                const form = document.getElementById(formId);
                const btn = document.getElementById(btnId);
                const label = document.getElementById(labelId);
                if (!form || !btn) return;
                const defaultText = label ? label.textContent : '';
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
            }

            bindSubmitLock('upload-draft-form', 'submit-draft-btn', 'submit-draft-btn-label', 'Mengunggah...');
            bindSubmitLock('dynamic-invoice-form', 'submit-dynamic-btn', 'submit-dynamic-btn-label', 'Mengirim...');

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
        });
    </script>
@endsection
