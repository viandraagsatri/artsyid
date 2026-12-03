@extends('layouts.app', ['title' => 'Laporan Sengketa & Artist - Client Artsy ID'])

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
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">Laporan Saya &amp; Pusat Sengketa</h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Laporkan Artist yang melanggar ketentuan, melewati batas waktu tanpa kabar, atau meminta transaksi di luar Escrow Artsy ID.
                        </p>
                    </div>

                    @if (session('success'))
                        <div class="p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-medium flex items-center gap-3">
                            <i class="fa-solid fa-circle-check shrink-0" aria-hidden="true"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-medium flex items-center gap-3">
                            <i class="fa-solid fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <section id="form-laporan" class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 space-y-5">
                        <div class="border-b border-stone-100 pb-3">
                            <h2 class="text-base sm:text-lg font-bold font-heading text-slate-dark flex items-center gap-2">
                                <i class="fa-solid fa-flag text-rose-700 text-sm" aria-hidden="true"></i>
                                <span>Ajukan Laporan Artist Bermasalah</span>
                            </h2>
                            <p class="text-xs text-slate-muted mt-0.5">
                                Laporan dan bukti lampiran Anda bersifat rahasia dan hanya ditinjau oleh Administrator untuk melindungi ekosistem Artsy ID.
                            </p>
                        </div>

                        @if ($preselectedArtist)
                            <div class="p-3.5 rounded-xl bg-pastel-50 border border-pastel-300 flex items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($preselectedArtist['avatar_url'])
                                        <img src="{{ $preselectedArtist['avatar_url'] }}" alt="{{ $preselectedArtist['name'] }}" class="w-9 h-9 rounded-full object-cover border border-pastel-300 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-pastel-200 text-slate-dark font-bold flex items-center justify-center font-heading shrink-0">
                                            {{ $preselectedArtist['initial'] }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <span class="text-[10px] uppercase font-bold text-amber-900 block">Target Artist Dipilih</span>
                                        <strong class="text-slate-dark font-heading">{{ $preselectedArtist['name'] }}</strong>
                                    </div>
                                </div>
                                @if ($preselectedArtist['has_open_general_report'])
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold font-heading shrink-0">
                                        Laporan Umum Aktif Tersedia
                                    </span>
                                @endif
                            </div>
                        @endif

                        @if (empty($reportableOrders) && empty($reportableArtists))
                            <p class="text-xs text-slate-muted p-4 rounded-xl bg-stone-50 border border-dashed border-stone-200">
                                Belum ada akun Artist aktif yang tersedia untuk dilaporkan.
                            </p>
                        @else
                            @php
                                $selectedOrderOld = old('order_id', $preselectedOrderId);
                                $selectedArtistOld = old('artist_id', $preselectedArtist['id'] ?? '');
                            @endphp
                            <form method="POST" action="{{ route('user.reports.store') }}" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="order_id" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Pesanan Terkait (Opsional)
                                        </label>
                                        <select id="order_id" name="order_id"
                                            class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">
                                            <option value="" data-artist-id="">Laporan Umum (Tidak Terikat Pesanan)</option>
                                            @foreach ($reportableOrders as $ord)
                                                <option value="{{ $ord['id'] }}"
                                                    data-artist-id="{{ $ord['artist_id'] }}"
                                                    {{ (string) $selectedOrderOld === (string) $ord['id'] ? 'selected' : '' }}>
                                                    #{{ $ord['order_number'] }} · {{ $ord['menu_title'] }} ({{ $ord['artist_name'] }}){{ $ord['has_open_report'] ? ' [Laporan Aktif]' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('order_id')
                                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="artist_id" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Artist Terlapor <span class="text-status-danger-text">*</span>
                                        </label>
                                        <select id="artist_id" name="artist_id"
                                            class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">
                                            <option value="">Pilih Artist yang Ingin Dilaporkan</option>
                                            @foreach ($reportableArtists as $art)
                                                <option value="{{ $art['id'] }}"
                                                    {{ (string) $selectedArtistOld === (string) $art['id'] ? 'selected' : '' }}>
                                                    {{ $art['name'] }}{{ $art['is_blocked'] ? ' (Sudah Diblokir)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('artist_id')
                                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="reason" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Alasan Utama Pelaporan <span class="text-status-danger-text">*</span>
                                        </label>
                                        <select id="reason" name="reason" required
                                            class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">
                                            <option value="">Pilih kategori pelanggaran</option>
                                            @foreach ($reasonOptions as $opt)
                                                <option value="{{ $opt }}" {{ old('reason') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                        @error('reason')
                                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label for="evidence" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                            Bukti Lampiran (Opsional)
                                        </label>
                                        <input type="file" id="evidence" name="evidence" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                            class="w-full text-xs text-slate-body file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-pastel-300 file:bg-pastel-100 file:text-slate-dark file:font-bold file:font-heading file:cursor-pointer border border-stone-200 rounded-xl p-1 bg-bg-light">
                                        <p class="mt-1 text-[11px] text-slate-muted">Screenshot chat / bukti karya (JPG, PNG, WEBP, PDF maks. 5 MB).</p>
                                        @error('evidence')
                                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div>
                                    <label for="description" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                                        Kronologi Lengkap Kejadian <span class="text-status-danger-text">*</span>
                                    </label>
                                    <textarea id="description" name="description" rows="4" required minlength="20" maxlength="2000"
                                        placeholder="Jelaskan kronologi masalah, tanggal kejadian, serta poin pelanggaran agar Administrator dapat memeriksa dengan akurat..."
                                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">{{ old('description') }}</textarea>
                                    @error('description')
                                        <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex justify-end pt-2 border-t border-stone-100">
                                    <button type="submit" class="btn-primary min-h-11 sm:min-h-10 px-5 text-xs cursor-pointer">
                                        <i class="fa-solid fa-paper-plane mr-1.5" aria-hidden="true"></i>
                                        <span>Kirim Laporan ke Admin</span>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </section>

                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($filterTabs as $tab)
                                <a href="{{ $tab['url'] }}"
                                    class="min-h-11 sm:min-h-10 inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-heading transition {{ $tab['active'] ? 'border-pastel-300 bg-pastel-200 text-slate-dark font-bold shadow-xs' : 'border-stone-200 bg-white text-slate-body hover:bg-pastel-50 font-medium' }}">
                                    <span>{{ $tab['label'] }}</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $tab['active'] ? 'bg-white text-slate-dark' : 'bg-stone-100 text-slate-dark' }}">{{ $tab['count'] }}</span>
                                </a>
                            @endforeach
                        </div>

                        <form action="{{ route('user.reports.index') }}" method="GET" class="flex items-center gap-2 w-full lg:w-auto">
                            @if ($filters['status'] !== 'all')
                                <input type="hidden" name="status" value="{{ $filters['status'] }}">
                            @endif
                            <div class="relative flex items-center grow lg:w-72">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5" aria-hidden="true"></i>
                                <input type="search" name="search" value="{{ $filters['search'] }}"
                                    placeholder="Cari alasan, artist, no. order..."
                                    aria-label="Cari riwayat laporan"
                                    class="w-full min-h-11 rounded-xl border border-stone-200 bg-white pl-9 pr-3 py-2 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                            </div>
                            <button type="submit"
                                class="min-h-11 px-4 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark transition cursor-pointer shrink-0">
                                Cari
                            </button>
                            @if ($hasActiveFilters)
                                <a href="{{ route('user.reports.index') }}"
                                    class="min-h-11 inline-flex items-center px-3 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-semibold text-slate-muted hover:text-slate-dark transition shrink-0">
                                    Reset
                                </a>
                            @endif
                        </form>
                    </div>

                    <div class="space-y-4">
                        @forelse ($reports as $report)
                            @php
                                $toneClass = match ($report['status_tone']) {
                                    'emerald' => 'bg-status-success-bg border-status-success-border text-status-success-text',
                                    'sky' => 'bg-status-info-bg border-status-info-border text-status-info-text',
                                    'amber' => 'bg-amber-100 border-amber-300 text-amber-900',
                                    default => 'bg-stone-100 border-stone-200 text-slate-muted',
                                };
                            @endphp
                            <article class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-4 text-xs">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($report['artist_avatar_url'])
                                            <img src="{{ $report['artist_avatar_url'] }}" alt="{{ $report['artist_name'] }}" class="w-10 h-10 rounded-full object-cover border border-pastel-300 shrink-0">
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-pastel-200 text-slate-dark font-bold text-xs flex items-center justify-center font-heading shrink-0">
                                                {{ $report['artist_initial'] }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono font-bold text-slate-dark">#{{ $report['report_code'] }}</span>
                                                @if ($report['order_number'])
                                                    <a href="{{ $report['order_detail_url'] }}" class="px-2 py-0.5 rounded bg-pastel-100 border border-pastel-300 text-[10px] font-bold font-mono text-amber-900 hover:underline">
                                                        #{{ $report['order_number'] }}
                                                    </a>
                                                @else
                                                    <span class="px-2 py-0.5 rounded bg-stone-100 border border-stone-200 text-[10px] font-semibold text-slate-muted">Laporan Umum</span>
                                                @endif
                                                @if ($report['artist_is_blocked'])
                                                    <span class="px-2 py-0.5 rounded bg-status-danger-bg border border-status-danger-border text-[10px] font-bold text-status-danger-text">Artist Diblokir</span>
                                                @endif
                                            </div>
                                            <p class="font-heading font-bold text-sm text-slate-dark mt-1">{{ $report['reason'] }}</p>
                                            <p class="text-[11px] text-slate-muted">
                                                Artist: <strong class="text-slate-dark">{{ $report['artist_name'] }}</strong> &bull; {{ $report['created_at_label'] }}
                                            </p>
                                        </div>
                                    </div>

                                    <span class="inline-flex items-center px-3 py-1 rounded-full border text-[11px] font-bold font-heading shrink-0 {{ $toneClass }}">
                                        {{ $report['status_label'] }}
                                    </span>
                                </div>

                                <p class="text-slate-body leading-relaxed bg-bg-light p-3.5 rounded-xl border border-stone-100 whitespace-pre-line">{{ $report['description'] }}</p>

                                @if ($report['admin_notes'])
                                    <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-950 space-y-1">
                                        <strong class="font-heading block text-sky-900">
                                            Catatan Penanganan Administrator{{ $report['handled_at_label'] ? ' (' . $report['handled_at_label'] . ')' : '' }}
                                        </strong>
                                        <p class="leading-relaxed whitespace-pre-line">{{ $report['admin_notes'] }}</p>
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-stone-100">
                                    <div class="flex flex-wrap items-center gap-3">
                                        @if ($report['has_evidence'])
                                            <a href="{{ $report['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                                                class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-xs font-bold font-heading text-slate-dark transition">
                                                <i class="fa-solid fa-paperclip text-[11px]" aria-hidden="true"></i>
                                                <span>{{ $report['evidence_is_pdf'] ? 'Lihat Bukti Lampiran (PDF)' : 'Lihat Bukti Lampiran' }}</span>
                                            </a>
                                        @endif
                                        @if ($report['order_detail_url'])
                                            <a href="{{ $report['order_detail_url'] }}"
                                                class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-xs font-bold font-heading text-slate-dark transition">
                                                <span>Lihat Detail Pesanan</span>
                                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                                <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                </div>
                                <h2 class="font-heading font-bold text-base text-slate-dark">
                                    {{ $hasActiveFilters ? 'Tidak Ada Laporan yang Cocok' : 'Belum Ada Laporan yang Anda Kirim' }}
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                    {{ $hasActiveFilters
                                        ? 'Coba ubah filter status atau kata kunci pencarian Anda.'
                                        : 'Jika menemukan kendala serius atau pelanggaran selama komisi berlangsung, gunakan formulir di atas untuk melapor ke Administrator.' }}
                                </p>
                            </div>
                        @endforelse
                    </div>

                    @if ($pagination['has_pages'])
                        <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-stone-200/80">
                            <span class="text-xs text-slate-muted">
                                Menampilkan <strong class="text-slate-dark tabular-nums">{{ $pagination['showing_count'] }}</strong> dari
                                <strong class="text-slate-dark tabular-nums">{{ $pagination['total'] }}</strong> laporan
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

    <script>
        (function () {
            var orderSelect = document.getElementById('order_id');
            var artistSelect = document.getElementById('artist_id');
            if (!orderSelect || !artistSelect) return;

            orderSelect.addEventListener('change', function () {
                var selectedOption = orderSelect.options[orderSelect.selectedIndex];
                var artistId = selectedOption ? (selectedOption.getAttribute('data-artist-id') || '') : '';
                if (artistId !== '') {
                    artistSelect.value = artistId;
                }
            });

            artistSelect.addEventListener('change', function () {
                if (orderSelect.value === '') return;
                var selectedOrderOpt = orderSelect.options[orderSelect.selectedIndex];
                var boundArtistId = selectedOrderOpt ? (selectedOrderOpt.getAttribute('data-artist-id') || '') : '';
                if (boundArtistId !== '' && artistSelect.value !== boundArtistId) {
                    orderSelect.value = '';
                }
            });
        })();
    </script>
@endsection
