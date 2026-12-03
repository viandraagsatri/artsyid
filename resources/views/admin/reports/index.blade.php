@extends('layouts.app', ['title' => 'Laporan Sengketa & Pelanggaran - Admin Artsy ID'])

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
                            Laporan Sengketa &amp; Artist Bermasalah
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Tinjau pengaduan Client, verifikasi bukti lampiran, pantau artist yang dilaporkan lebih dari 3 pembeli berbeda, dan ambil tindakan penertiban atau pemblokiran akun.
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

                    @if ($stats['active_high_risk_artists_count'] > 0)
                        <div class="p-4 rounded-2xl border border-status-danger-border bg-status-danger-bg flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-status-danger-text">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-white border border-status-danger-border text-status-danger-text flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <strong class="font-heading block text-sm">
                                        {{ $stats['active_high_risk_artists_count'] }} Artist Rawan Dilaporkan Lebih dari 3 Pembeli Berbeda
                                    </strong>
                                    <p class="mt-0.5 leading-relaxed">
                                        Sesuai kebijakan keamanan Artsy ID, segera audit riwayat transaksi dan pertimbangkan pemblokiran permanen apabila terbukti melanggar.
                                    </p>
                                </div>
                            </div>
                            <a href="{{ route('admin.reports.index', ['status' => 'high_risk']) }}"
                                class="min-h-11 sm:min-h-9 inline-flex items-center justify-center px-4 py-2 rounded-xl bg-white border border-status-danger-border font-bold font-heading text-status-danger-text hover:bg-rose-50 transition shrink-0">
                                Filter Artist Rawan
                            </a>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5">
                            <span class="text-xs text-slate-muted font-medium block">Perlu Tindakan Admin</span>
                            <p class="mt-1 text-2xl font-black font-heading {{ $stats['open_count'] > 0 ? 'text-amber-800' : 'text-slate-dark' }} tabular-nums">{{ $stats['open_count'] }}</p>
                            <span class="mt-1.5 inline-block text-[11px] text-slate-muted">
                                {{ $stats['pending_count'] }} menunggu &bull; {{ $stats['investigating_count'] }} investigasi
                            </span>
                        </div>

                        <div class="bg-white rounded-2xl border {{ $stats['active_high_risk_artists_count'] > 0 ? 'border-rose-300' : 'border-stone-200/90' }} shadow-2xs p-5">
                            <span class="text-xs text-slate-muted font-medium block">Artist Rawan (&gt; 3 Pelapor)</span>
                            <p class="mt-1 text-2xl font-black font-heading {{ $stats['active_high_risk_artists_count'] > 0 ? 'text-status-danger-text' : 'text-slate-dark' }} tabular-nums">{{ $stats['high_risk_artists_count'] }}</p>
                            <span class="mt-1.5 inline-block text-[11px] {{ $stats['active_high_risk_artists_count'] > 0 ? 'text-status-danger-text font-semibold' : 'text-slate-muted' }}">
                                @if ($stats['active_high_risk_artists_count'] > 0)
                                    {{ $stats['active_high_risk_artists_count'] }} masih aktif (belum diblokir)
                                @elseif ($stats['high_risk_artists_count'] > 0)
                                    Seluruh artist rawan telah diblokir
                                @else
                                    Pelapor berbeda (non-ditolak)
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-4">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach ($filterTabs as $tab)
                                    <a href="{{ $tab['url'] }}"
                                        class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-heading transition {{ $tab['active'] ? 'border-pastel-300 bg-pastel-200 text-slate-dark font-bold shadow-xs' : 'border-stone-200 bg-white text-slate-body hover:bg-pastel-50 font-medium' }}">
                                        <span>{{ $tab['label'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $tab['active'] ? 'bg-white text-slate-dark' : 'bg-stone-100 text-slate-dark' }}">{{ $tab['count'] }}</span>
                                    </a>
                                @endforeach
                            </div>

                            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex items-center gap-2 w-full lg:w-auto">
                                @if ($filters['status'] !== 'all')
                                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                @endif
                                <div class="relative flex items-center grow lg:w-72">
                                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3.5" aria-hidden="true"></i>
                                    <input type="search" name="search" value="{{ $filters['search'] }}"
                                        placeholder="Cari RPT, order, pelapor, artist..."
                                        aria-label="Cari laporan sengketa"
                                        class="w-full min-h-11 sm:min-h-9 rounded-xl border border-stone-200 bg-bg-light pl-9 pr-3 py-2 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">
                                </div>
                                <button type="submit"
                                    class="min-h-11 sm:min-h-9 px-4 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark transition cursor-pointer shrink-0">
                                    Cari
                                </button>
                                @if ($hasActiveFilters)
                                    <a href="{{ route('admin.reports.index') }}"
                                        class="min-h-11 sm:min-h-9 inline-flex items-center px-3 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-semibold text-slate-muted hover:text-slate-dark transition shrink-0">
                                        Reset
                                    </a>
                                @endif
                            </form>
                        </div>
                    </div>

                    @if (count($reports) > 0)
                        <div class="hidden lg:block bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="border-b border-stone-200 bg-bg-light text-[11px] font-bold font-heading uppercase tracking-wider text-slate-muted">
                                            <th scope="col" class="py-3.5 px-5">Laporan &amp; Kronologi</th>
                                            <th scope="col" class="py-3.5 px-4">Pelapor &amp; Artist Terlapor</th>
                                            <th scope="col" class="py-3.5 px-4">Pesanan &amp; Bukti</th>
                                            <th scope="col" class="py-3.5 px-4">Status Penanganan</th>
                                            <th scope="col" class="py-3.5 px-5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100 text-xs">
                                        @foreach ($reports as $report)
                                            @php
                                                $toneClass = match ($report['status_tone']) {
                                                    'emerald' => 'bg-status-success-bg text-status-success-text border-status-success-border',
                                                    'sky' => 'bg-sky-50 text-sky-900 border-sky-200',
                                                    'amber' => 'bg-pastel-100 text-amber-900 border-pastel-300',
                                                    default => 'bg-stone-100 text-slate-dark border-stone-200',
                                                };
                                                $payloadJson = json_encode($report['modal_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                            @endphp
                                            <tr class="hover:bg-pastel-50/40 transition {{ $report['is_high_risk'] ? 'bg-rose-50/30' : '' }}">
                                                <td class="py-4 px-5 align-top max-w-sm">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-mono font-bold text-slate-dark">#{{ $report['report_code'] }}</span>
                                                        <span class="text-[11px] text-slate-muted">{{ $report['created_at_label'] }}</span>
                                                    </div>
                                                    <p class="font-heading font-bold text-sm text-slate-dark mt-1">
                                                        {{ $report['reason'] }}
                                                    </p>
                                                    <p class="text-[11px] text-slate-body mt-1 leading-relaxed">
                                                        {{ $report['description_excerpt'] }}
                                                    </p>
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-2">
                                                    <div>
                                                        <span class="text-[10px] uppercase font-bold text-slate-muted block">Pelapor</span>
                                                        <strong class="text-slate-dark">{{ $report['reporter_name'] }}</strong>
                                                        <span class="block text-[11px] text-slate-muted">{{ $report['reporter_email'] }}</span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[10px] uppercase font-bold text-slate-muted block">Artist Terlapor</span>
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <strong class="text-slate-dark">{{ $report['artist_name'] }}</strong>
                                                            @if ($report['artist_is_blocked'])
                                                                <span class="px-2 py-0.5 rounded bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[10px] font-bold">Diblokir</span>
                                                            @endif
                                                        </div>
                                                        <span class="block text-[11px] text-slate-muted">{{ $report['artist_email'] }}</span>
                                                        @if ($report['is_high_risk'])
                                                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[10px] font-bold font-heading">
                                                                <i class="fa-solid fa-triangle-exclamation text-[9px]" aria-hidden="true"></i>
                                                                <span>Rawan: {{ $report['unique_reporters_count'] }} Pelapor Berbeda</span>
                                                            </span>
                                                        @elseif ($report['unique_reporters_count'] > 0)
                                                            <span class="inline-block mt-1 text-[10px] text-slate-muted">
                                                                Total valid: {{ $report['total_valid_reports_count'] }} laporan ({{ $report['unique_reporters_count'] }} pelapor)
                                                            </span>
                                                        @endif
                                                    </div>
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-2">
                                                    @if ($report['order_number'])
                                                        <div>
                                                            <span class="text-[10px] uppercase font-bold text-slate-muted block">Pesanan Terkait</span>
                                                            <a href="{{ $report['order_mediation_url'] }}"
                                                                class="font-mono font-bold text-amber-800 hover:underline">
                                                                #{{ $report['order_number'] }}
                                                            </a>
                                                        </div>
                                                    @else
                                                        <span class="inline-block px-2 py-0.5 rounded bg-stone-100 border border-stone-200 text-[10px] font-semibold text-slate-muted">
                                                            Laporan Umum Akun
                                                        </span>
                                                    @endif

                                                    @if ($report['has_evidence'])
                                                        <div>
                                                            <a href="{{ $report['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                                                                class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-900 hover:underline">
                                                                <i class="fa-solid fa-paperclip text-[10px]" aria-hidden="true"></i>
                                                                <span>{{ $report['evidence_is_pdf'] ? 'Lihat Bukti (PDF)' : 'Lihat Bukti Gambar' }}</span>
                                                            </a>
                                                        </div>
                                                    @else
                                                        <span class="block text-[11px] text-slate-muted">Tanpa lampiran</span>
                                                    @endif
                                                </td>

                                                <td class="py-4 px-4 align-top space-y-1.5">
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[11px] font-bold font-heading {{ $toneClass }}">
                                                        {{ $report['status_label'] }}
                                                    </span>
                                                    @if ($report['handled_at_label'])
                                                        <span class="block text-[11px] text-slate-muted">
                                                            Diperbarui: {{ $report['handled_at_label'] }}
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="py-4 px-5 align-top text-right whitespace-nowrap">
                                                    <button type="button"
                                                        data-report-id="{{ $report['id'] }}"
                                                        data-report-payload="{{ $payloadJson }}"
                                                        class="js-open-handle-report-modal cursor-pointer inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl {{ $report['is_open'] ? 'bg-pastel-200 hover:bg-pastel-300 border border-pastel-300' : 'bg-white hover:bg-stone-50 border border-stone-200' }} text-slate-dark font-bold text-xs font-heading transition">
                                                        <span>{{ $report['is_open'] ? 'Tinjau & Tindaklanjuti' : 'Lihat Detail' }}</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($reports as $report)
                                @php
                                    $toneClass = match ($report['status_tone']) {
                                        'emerald' => 'bg-status-success-bg text-status-success-text border-status-success-border',
                                        'sky' => 'bg-sky-50 text-sky-900 border-sky-200',
                                        'amber' => 'bg-pastel-100 text-amber-900 border-pastel-300',
                                        default => 'bg-stone-100 text-slate-dark border-stone-200',
                                    };
                                    $payloadJson = json_encode($report['modal_payload'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                @endphp
                                <article class="bg-white rounded-2xl border {{ $report['is_high_risk'] ? 'border-rose-300' : 'border-stone-200/90' }} shadow-2xs p-4 sm:p-5 space-y-3 text-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="font-mono font-bold text-slate-dark">#{{ $report['report_code'] }}</span>
                                            <h3 class="font-heading font-bold text-sm text-slate-dark mt-0.5">{{ $report['reason'] }}</h3>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-bold font-heading shrink-0 {{ $toneClass }}">
                                            {{ $report['status_label'] }}
                                        </span>
                                    </div>

                                    @if ($report['is_high_risk'] || $report['artist_is_blocked'])
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($report['is_high_risk'])
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[10px] font-bold font-heading">
                                                    Rawan: {{ $report['unique_reporters_count'] }} Pelapor Berbeda
                                                </span>
                                            @endif
                                            @if ($report['artist_is_blocked'])
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-slate-dark text-[10px] font-bold font-heading">
                                                    Artist Diblokir
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    <p class="text-slate-body leading-relaxed">{{ $report['description_excerpt'] }}</p>

                                    <div class="p-3 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                                        <p class="text-slate-body">Pelapor: <strong class="text-slate-dark">{{ $report['reporter_name'] }}</strong></p>
                                        <p class="text-slate-body">Artist: <strong class="text-slate-dark">{{ $report['artist_name'] }}</strong></p>
                                        <p class="text-slate-muted">Waktu: {{ $report['created_at_label'] }}</p>
                                    </div>

                                    <div class="flex items-center justify-between gap-3 pt-2 border-t border-stone-100">
                                        <div class="flex items-center gap-3">
                                            @if ($report['order_mediation_url'])
                                                <a href="{{ $report['order_mediation_url'] }}" class="font-mono font-bold text-amber-800 hover:underline">
                                                    #{{ $report['order_number'] }}
                                                </a>
                                            @endif
                                            @if ($report['has_evidence'])
                                                <a href="{{ $report['evidence_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-sky-900 hover:underline">
                                                    Bukti
                                                </a>
                                            @endif
                                        </div>
                                        <button type="button"
                                            data-report-id="{{ $report['id'] }}"
                                            data-report-payload="{{ $payloadJson }}"
                                            class="js-open-handle-report-modal cursor-pointer min-h-11 inline-flex items-center justify-center px-4 py-2 rounded-xl {{ $report['is_open'] ? 'bg-pastel-200 hover:bg-pastel-300 border border-pastel-300' : 'bg-white hover:bg-stone-50 border border-stone-200' }} text-slate-dark font-bold text-xs font-heading transition">
                                            {{ $report['is_open'] ? 'Tinjau' : 'Detail' }}
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-10 text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center mx-auto text-xl">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                            </div>
                            <h2 class="font-heading font-bold text-base text-slate-dark">
                                {{ $hasActiveFilters ? 'Tidak Ada Laporan yang Cocok' : 'Belum Ada Laporan Sengketa Masuk' }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-muted max-w-md mx-auto">
                                {{ $hasActiveFilters
                                    ? 'Ubah filter status atau kata kunci pencarian untuk melihat laporan lainnya.'
                                    : 'Semua pengaduan sengketa atau pelaporan terhadap Artist akan tampil di halaman ini.' }}
                            </p>
                            @if ($hasActiveFilters)
                                <div class="pt-2">
                                    <a href="{{ route('admin.reports.index') }}" class="btn-secondary min-h-11 text-xs">Tampilkan Semua Laporan</a>
                                </div>
                            @endif
                        </div>
                    @endif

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

    <div id="handleReportModal" role="dialog" aria-modal="true" aria-labelledby="handle-report-modal-title"
        class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-dark/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full max-w-2xl max-h-[92vh] overflow-y-auto p-6 space-y-4">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-stone-100">
                <div>
                    <h3 id="handle-report-modal-title" class="text-base font-bold font-heading text-slate-dark">
                        Detail Laporan Sengketa
                    </h3>
                    <p id="handle-report-meta" class="text-[11px] text-slate-muted mt-0.5">-</p>
                </div>
                <button type="button" data-close-modal="handleReportModal" aria-label="Tutup dialog"
                    class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div id="modal-high-risk-banner" class="hidden p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger-text space-y-1">
                <strong class="font-heading block">Peringatan Artist Rawan Pelanggaran (&gt; 3 Pembeli Berbeda)</strong>
                <p id="modal-high-risk-text"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3.5 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                    <span class="text-[10px] uppercase font-bold text-slate-muted block">Pelapor (Client)</span>
                    <strong id="modal-reporter-name" class="text-slate-dark block">-</strong>
                    <span id="modal-reporter-email" class="text-slate-muted block">-</span>
                </div>
                <div class="p-3.5 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                    <span class="text-[10px] uppercase font-bold text-slate-muted block">Artist Terlapor</span>
                    <strong id="modal-artist-name" class="text-slate-dark block">-</strong>
                    <span id="modal-artist-email" class="text-slate-muted block">-</span>
                    <a id="modal-artist-users-link" href="#" class="inline-block text-[11px] font-bold text-amber-800 hover:underline pt-0.5">
                        Lihat Profil &amp; Riwayat di Kelola Pengguna
                    </a>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-bg-light border border-stone-200/80 space-y-2 text-xs">
                <span class="text-[10px] uppercase font-bold text-slate-muted block">Alasan &amp; Kronologi Pelapor</span>
                <p id="modal-report-reason" class="font-heading font-bold text-sm text-slate-dark">-</p>
                <p id="modal-report-description" class="text-slate-body whitespace-pre-line leading-relaxed">-</p>

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-stone-200/70">
                    <a id="modal-order-link" href="#"
                        class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-stone-50 border border-stone-200 text-xs font-bold font-heading text-slate-dark">
                        <i class="fa-solid fa-boxes-stacked text-[11px]" aria-hidden="true"></i>
                        <span id="modal-order-link-label">Buka Mediasi Pesanan</span>
                    </a>
                    <a id="modal-evidence-link" href="#" target="_blank" rel="noopener noreferrer"
                        class="hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-xs font-bold font-heading text-sky-900">
                        <i class="fa-solid fa-paperclip text-[11px]" aria-hidden="true"></i>
                        <span id="modal-evidence-link-label">Lihat Bukti Lampiran</span>
                    </a>
                </div>
            </div>

            <div id="modal-readonly-resolution" class="hidden p-4 rounded-xl bg-stone-50 border border-stone-200 text-xs space-y-1.5">
                <strong class="font-heading text-slate-dark block">Hasil Penanganan Administrator</strong>
                <p id="modal-readonly-meta" class="text-slate-muted">-</p>
                <p id="modal-readonly-notes" class="text-slate-body whitespace-pre-line leading-relaxed">-</p>
            </div>

            <form id="handleReportForm" method="POST" action="#" class="hidden space-y-4 pt-2 border-t border-stone-100">
                @csrf
                <input type="hidden" name="_report_id" id="handle-report-id" value="{{ old('_report_id') }}">

                @if ($errors->any())
                    <div class="js-modal-field-error p-3 rounded-xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs">
                        <i class="fa-solid fa-circle-xmark mr-1.5" aria-hidden="true"></i>{{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label for="report_status" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                        Keputusan &amp; Status Tindak Lanjut <span class="text-status-danger-text">*</span>
                    </label>
                    <select id="report_status" name="status" required
                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">
                        <option value="investigating">Sedang Diinvestigasi (Perlu Audit Lanjutan)</option>
                        <option value="resolved">Selesai Ditindaklanjuti (Terbukti Valid)</option>
                        <option value="dismissed">Ditolak / Tidak Terbukti</option>
                    </select>
                    @error('status')
                        <p class="js-modal-field-error mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin_notes" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                        Catatan Resolusi Administrator <span class="text-status-danger-text">*</span>
                    </label>
                    <textarea id="admin_notes" name="admin_notes" rows="3" required minlength="10" maxlength="2000"
                        placeholder="Tuliskan hasil pemeriksaan chat, bukti transaksi, dan keputusan penanganan (minimal 10 karakter)..."
                        class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">{{ old('admin_notes') }}</textarea>
                    @error('admin_notes')
                        <p class="js-modal-field-error mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div id="block-artist-box" class="hidden p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border space-y-2.5 text-xs">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" id="block_artist" name="block_artist" value="1"
                            class="mt-0.5 rounded border-rose-300 text-rose-700 focus:ring-rose-500">
                        <span class="text-status-danger-text leading-relaxed">
                            <strong class="font-heading block">Sekaligus blokir akun Artist ini dari platform Artsy ID</strong>
                            Sesi aktif Artist akan langsung diputus dan seluruh paket komisinya disembunyikan dari katalog publik.
                        </span>
                    </label>
                    @error('block_artist')
                        <p class="js-modal-field-error mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                    @enderror

                    <div id="block-reason-wrapper" class="hidden space-y-1">
                        <label for="block_reason" class="block text-[11px] font-bold font-heading text-status-danger-text">
                            Alasan Pemblokiran Akun (Opsional, minimal 10 karakter jika diisi)
                        </label>
                        <textarea id="block_reason" name="block_reason" rows="2" maxlength="500"
                            placeholder="Kosongkan untuk memakai catatan resolusi di atas secara otomatis..."
                            class="w-full px-3 py-2 text-xs bg-white rounded-xl border border-rose-200 text-slate-dark focus:outline-none focus:border-rose-400">{{ old('block_reason') }}</textarea>
                        @error('block_reason')
                            <p class="js-modal-field-error mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-stone-100">
                    <button type="button" data-close-modal="handleReportModal" class="btn-secondary min-h-11 sm:min-h-10 text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary min-h-11 sm:min-h-10 px-5 text-xs cursor-pointer">
                        Simpan Tindak Lanjut
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('handleReportModal');
            var form = document.getElementById('handleReportForm');
            var readonlyBox = document.getElementById('modal-readonly-resolution');
            var statusSelect = document.getElementById('report_status');
            var adminNotesInput = document.getElementById('admin_notes');
            var reportIdInput = document.getElementById('handle-report-id');
            var blockArtistBox = document.getElementById('block-artist-box');
            var blockArtistCheckbox = document.getElementById('block_artist');
            var blockReasonWrapper = document.getElementById('block-reason-wrapper');
            var blockReasonInput = document.getElementById('block_reason');
            var currentCanBlock = false;

            function syncBlockVisibility() {
                if (!blockArtistBox || !statusSelect || !blockArtistCheckbox || !blockReasonWrapper) return;

                var showBox = currentCanBlock && statusSelect.value === 'resolved';
                if (showBox) {
                    blockArtistBox.classList.remove('hidden');
                } else {
                    blockArtistBox.classList.add('hidden');
                    blockArtistCheckbox.checked = false;
                }

                if (showBox && blockArtistCheckbox.checked) {
                    blockReasonWrapper.classList.remove('hidden');
                } else {
                    blockReasonWrapper.classList.add('hidden');
                }
            }

            function openWithPayload(payload, preserveOld) {
                if (!modal || !payload) return;

                document.getElementById('handle-report-modal-title').textContent =
                    'Laporan #' + (payload.report_code || '') + ' (' + (payload.status_label || '') + ')';
                document.getElementById('handle-report-meta').textContent =
                    'Masuk pada ' + (payload.created_at_label || '-');

                document.getElementById('modal-reporter-name').textContent = payload.reporter_name || '-';
                document.getElementById('modal-reporter-email').textContent = payload.reporter_email || '-';
                document.getElementById('modal-artist-name').textContent =
                    (payload.artist_name || '-') + (payload.artist_is_blocked ? ' (Diblokir)' : '');
                document.getElementById('modal-artist-email').textContent = payload.artist_email || '-';
                document.getElementById('modal-artist-users-link').setAttribute('href', payload.artist_users_url || '#');

                document.getElementById('modal-report-reason').textContent = payload.reason || '-';
                document.getElementById('modal-report-description').textContent = payload.description || '-';

                var highRiskBanner = document.getElementById('modal-high-risk-banner');
                var highRiskText = document.getElementById('modal-high-risk-text');
                if (payload.is_high_risk) {
                    highRiskText.textContent =
                        'Artist ini tercatat memiliki ' + payload.unique_reporters_count + ' pelapor berbeda (' + payload.total_valid_reports_count + ' laporan valid). Pertimbangkan pemblokiran akun apabila terbukti bersalah.';
                    highRiskBanner.classList.remove('hidden');
                } else {
                    highRiskBanner.classList.add('hidden');
                }

                var orderLink = document.getElementById('modal-order-link');
                var orderLabel = document.getElementById('modal-order-link-label');
                if (payload.order_mediation_url) {
                    orderLink.setAttribute('href', payload.order_mediation_url);
                    orderLabel.textContent = 'Buka Mediasi #' + (payload.order_number || '');
                    orderLink.classList.remove('hidden');
                } else {
                    orderLink.classList.add('hidden');
                }

                var evLink = document.getElementById('modal-evidence-link');
                var evLabel = document.getElementById('modal-evidence-link-label');
                if (payload.has_evidence && payload.evidence_url) {
                    evLink.setAttribute('href', payload.evidence_url);
                    evLabel.textContent = payload.evidence_is_pdf ? 'Lihat Bukti Lampiran (PDF)' : 'Lihat Bukti Lampiran';
                    evLink.classList.remove('hidden');
                } else {
                    evLink.classList.add('hidden');
                }

                if (payload.is_open) {
                    form.setAttribute('action', payload.handle_url || '#');
                    reportIdInput.value = String(payload.id || '');
                    currentCanBlock = Boolean(payload.artist_can_block);

                    if (!preserveOld) {
                        statusSelect.value = payload.status === 'investigating' ? 'resolved' : 'investigating';
                        adminNotesInput.value = payload.admin_notes || '';
                        blockArtistCheckbox.checked = false;
                        if (blockReasonInput) blockReasonInput.value = '';
                        form.querySelectorAll('.js-modal-field-error').forEach(function (el) {
                            el.classList.add('hidden');
                        });
                    } else {
                        var oldStatus = @json(old('status'));
                        if (oldStatus) statusSelect.value = oldStatus;
                        blockArtistCheckbox.checked = @json((bool) old('block_artist'));
                        form.querySelectorAll('.js-modal-field-error').forEach(function (el) {
                            el.classList.remove('hidden');
                        });
                    }

                    syncBlockVisibility();
                    form.classList.remove('hidden');
                    readonlyBox.classList.add('hidden');
                } else {
                    form.classList.add('hidden');
                    document.getElementById('modal-readonly-meta').textContent =
                        'Ditangani oleh ' + (payload.handled_by_name || 'Administrator') + ' pada ' + (payload.handled_at_label || '-');
                    document.getElementById('modal-readonly-notes').textContent = payload.admin_notes || '-';
                    readonlyBox.classList.remove('hidden');
                }

                modal.classList.remove('hidden');
            }

            function closeModal() {
                if (modal) modal.classList.add('hidden');
            }

            if (statusSelect) {
                statusSelect.addEventListener('change', syncBlockVisibility);
            }
            if (blockArtistCheckbox) {
                blockArtistCheckbox.addEventListener('change', syncBlockVisibility);
            }

            document.querySelectorAll('.js-open-handle-report-modal').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    try {
                        var payload = JSON.parse(btn.getAttribute('data-report-payload') || '{}');
                        openWithPayload(payload, false);
                    } catch (e) {
                        // Abaikan payload tidak valid
                    }
                });
            });

            document.addEventListener('click', function (event) {
                var closeTrigger = event.target.closest('[data-close-modal="handleReportModal"]');
                if (closeTrigger || event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });

            @if ($errors->any() && old('_report_id'))
                var oldReportBtn = document.querySelector('.js-open-handle-report-modal[data-report-id="{{ (int) old('_report_id') }}"]');
                if (oldReportBtn) {
                    try {
                        openWithPayload(JSON.parse(oldReportBtn.getAttribute('data-report-payload') || '{}'), true);
                    } catch (e) {
                        // Abaikan payload tidak valid
                    }
                }
            @endif
        })();
    </script>
@endsection
