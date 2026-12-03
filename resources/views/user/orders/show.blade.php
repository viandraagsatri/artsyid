@extends('layouts.app', ['title' => 'Detail Pesanan #' . $orderDetail['order_number'] . ' - Artsy ID'])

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
                <div>
                    <a href="{{ route('user.orders.index') }}"
                        class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-stone-200 hover:bg-stone-50 text-xs font-bold text-slate-dark font-heading transition">
                        <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                        <span>Kembali ke Pesanan Saya</span>
                    </a>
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

                <!-- Banner Status Pesanan -->
                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-lg sm:text-xl font-black font-heading text-slate-dark">Pesanan #{{ $orderDetail['order_number'] }}</h1>
                                @if ($orderDetail['status_tone'] === 'emerald')
                                    <span class="rounded-full bg-status-success-bg border border-status-success-border text-status-success-text px-3 py-1 text-xs font-bold font-heading">{{ $orderDetail['status_label'] }}</span>
                                @elseif ($orderDetail['status_tone'] === 'rose')
                                    <span class="rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text px-3 py-1 text-xs font-bold font-heading">{{ $orderDetail['status_label'] }}</span>
                                @elseif ($orderDetail['status_tone'] === 'sky')
                                    <span class="rounded-full bg-status-info-bg border border-status-info-border text-status-info-text px-3 py-1 text-xs font-bold font-heading">{{ $orderDetail['status_label'] }}</span>
                                @elseif ($orderDetail['status_tone'] === 'amber')
                                    <span class="rounded-full bg-amber-100 border border-amber-300 text-amber-900 px-3 py-1 text-xs font-bold font-heading">{{ $orderDetail['status_label'] }}</span>
                                @else
                                    <span class="rounded-full bg-stone-100 border border-stone-200 text-slate-muted px-3 py-1 text-xs font-bold font-heading">{{ $orderDetail['status_label'] }}</span>
                                @endif
                                <span class="rounded-full bg-stone-100 text-slate-body px-2.5 py-0.5 text-[11px] font-semibold">{{ $orderDetail['request_type_label'] }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-body mt-2">{{ $orderDetail['status_description'] }}</p>
                            <p class="text-[11px] text-slate-muted mt-1">
                                Dibuat: {{ $orderDetail['created_at_label'] }} · Estimasi Selesai: <strong class="text-slate-dark">{{ $orderDetail['deadline_label'] }}</strong>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($orderDetail['has_unpaid_invoice'])
                                <a href="{{ $orderDetail['invoices_url'] }}"
                                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-xs transition">
                                    <i class="fa-solid fa-receipt text-xs" aria-hidden="true"></i>
                                    <span>Bayar / Lihat Tagihan</span>
                                </a>
                            @endif

                            @if ($orderDetail['status'] === 'completed')
                                <a href="{{ $orderDetail['completed_url'] }}"
                                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 text-xs font-bold font-heading text-emerald-900 transition">
                                    <i class="fa-solid fa-cloud-arrow-down text-xs" aria-hidden="true"></i>
                                    <span>Karya Selesai</span>
                                </a>
                            @endif

                            @if ($orderDetail['can_cancel'])
                                <button type="button" id="open-cancel-modal-btn"
                                    class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border text-xs font-bold font-heading text-status-danger-text transition cursor-pointer">
                                    <i class="fa-solid fa-ban text-xs" aria-hidden="true"></i>
                                    <span>Batalkan Pesanan</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($orderDetail['rejection_reason'])
                        <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger-text">
                            <strong>Alasan Penolakan Artist:</strong> {{ $orderDetail['rejection_reason'] }}
                        </div>
                    @endif

                    @if ($orderDetail['admin_cancel_reason'])
                        <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger-text space-y-1">
                            <p>
                                <strong>Dibatalkan Administrator{{ $orderDetail['cancelled_at_label'] ? ' (' . $orderDetail['cancelled_at_label'] . ')' : '' }}:</strong>
                                {{ $orderDetail['admin_cancel_reason'] }}
                            </p>
                        </div>
                    @endif

                    @if ($orderDetail['can_submit_refund_account'])
                        <div id="refund-account-section" class="p-4 sm:p-5 rounded-2xl bg-pastel-50 border border-pastel-300 text-xs space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="space-y-1">
                                    <h2 class="text-sm font-bold font-heading text-slate-dark flex items-center gap-1.5">
                                        <i class="fa-solid fa-building-columns text-amber-800" aria-hidden="true"></i>
                                        <span>Data Rekening / E-Wallet Tujuan Refund</span>
                                    </h2>
                                    <p class="text-slate-body leading-relaxed">
                                        Saldo Escrow sebesar <strong class="text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['refundable_amount'], 0, ',', '.') }}</strong> siap dikembalikan oleh Administrator. Lengkapi tujuan transfer agar proses refund dapat dilakukan.
                                    </p>
                                </div>
                                @if ($orderDetail['has_refund_account'])
                                    <span class="px-2.5 py-1 rounded-full bg-status-success-bg border border-status-success-border text-status-success-text text-[11px] font-bold font-heading shrink-0">
                                        Sudah Dikirim ({{ $orderDetail['refund_account_submitted_at_label'] ?? '-' }})
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[11px] font-bold font-heading shrink-0">
                                        Belum Diisi
                                    </span>
                                @endif
                            </div>

                            @if ($errors->has('refund_account'))
                                <div class="p-3 rounded-xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs">
                                    {{ $errors->first('refund_account') }}
                                </div>
                            @endif

                            <form method="POST" action="{{ $orderDetail['refund_account_url'] }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                @csrf
                                <div>
                                    <label for="refund_bank_name" class="block text-[11px] font-bold font-heading text-slate-dark mb-1">
                                        Bank / E-Wallet <span class="text-status-danger-text">*</span>
                                    </label>
                                    <input type="text" id="refund_bank_name" name="refund_bank_name"
                                        value="{{ old('refund_bank_name', $orderDetail['refund_bank_name']) }}"
                                        placeholder="Contoh: BCA, BRI, Mandiri, GoPay, DANA"
                                        required maxlength="100"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200 @error('refund_bank_name') border-status-danger-text @enderror">
                                    @error('refund_bank_name')
                                        <p class="mt-1 text-[11px] text-status-danger-text">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="refund_account_number" class="block text-[11px] font-bold font-heading text-slate-dark mb-1">
                                        Nomor Rekening / No. HP <span class="text-status-danger-text">*</span>
                                    </label>
                                    <input type="text" id="refund_account_number" name="refund_account_number"
                                        value="{{ old('refund_account_number', $orderDetail['refund_account_number']) }}"
                                        inputmode="numeric" placeholder="Hanya angka (6-30 digit)"
                                        required maxlength="30"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white rounded-xl border border-stone-200 text-slate-dark font-mono focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200 @error('refund_account_number') border-status-danger-text @enderror">
                                    @error('refund_account_number')
                                        <p class="mt-1 text-[11px] text-status-danger-text">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="refund_account_holder" class="block text-[11px] font-bold font-heading text-slate-dark mb-1">
                                        Atas Nama Pemilik <span class="text-status-danger-text">*</span>
                                    </label>
                                    <input type="text" id="refund_account_holder" name="refund_account_holder"
                                        value="{{ old('refund_account_holder', $orderDetail['refund_account_holder']) }}"
                                        placeholder="Sesuai buku tabungan / e-wallet"
                                        required maxlength="255"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200 @error('refund_account_holder') border-status-danger-text @enderror">
                                    @error('refund_account_holder')
                                        <p class="mt-1 text-[11px] text-status-danger-text">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-3 flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <span class="text-[11px] text-slate-muted">
                                        Selama refund belum diproses Admin, Anda masih dapat memperbarui rekening tujuan di sini.
                                    </span>
                                    <button type="submit" class="btn-primary min-h-11 sm:min-h-10 px-5 text-xs cursor-pointer">
                                        {{ $orderDetail['has_refund_account'] ? 'Perbarui Rekening Refund' : 'Kirim Rekening Tujuan Refund' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif

                    @if ($orderDetail['status'] === 'refunded' && $orderDetail['refund_amount'] > 0)
                        <div class="p-4 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-950 flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <p class="font-bold font-heading text-sky-900">
                                    <i class="fa-solid fa-rotate-left mr-1.5" aria-hidden="true"></i>
                                    Dana Escrow Dikembalikan (Refund): Rp {{ number_format($orderDetail['refund_amount'], 0, ',', '.') }}
                                </p>
                                <p class="text-sky-900">
                                    Diproses pada {{ $orderDetail['refunded_at_label'] ?? '-' }}{{ $orderDetail['refund_notes'] ? ' · Catatan: ' . $orderDetail['refund_notes'] : '' }}
                                </p>
                                @if ($orderDetail['has_refund_account'])
                                    <p class="text-sky-900">
                                        Tujuan Transfer: <strong>{{ $orderDetail['refund_bank_name'] }} · {{ $orderDetail['refund_account_number'] }}</strong> a.n <strong>{{ $orderDetail['refund_account_holder'] }}</strong>
                                    </p>
                                @endif
                            </div>
                            @if ($orderDetail['has_refund_proof'])
                                <a href="{{ $orderDetail['refund_proof_url'] }}" target="_blank" rel="noopener noreferrer"
                                    class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-sky-100 border border-sky-300 text-xs font-bold font-heading text-sky-900 transition shrink-0">
                                    <i class="fa-solid fa-receipt text-[11px]" aria-hidden="true"></i>
                                    <span>{{ $orderDetail['refund_proof_is_pdf'] ? 'Lihat Bukti Refund (PDF)' : 'Lihat Bukti Refund' }}</span>
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($orderDetail['has_pending_dynamic_invoice'])
                        <div class="p-3.5 rounded-xl bg-pastel-50 border border-pastel-300 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
                            <span><strong>Perhatian:</strong> Artist mengajukan biaya tambahan (Dynamic Invoice) yang menunggu persetujuan Anda di bawah.</span>
                            <a href="#dynamic-invoices-section" class="font-bold underline hover:text-slate-dark">Tinjau Pengajuan</a>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <div class="lg:col-span-8 space-y-6">
                        <!-- Informasi Paket & Brief Konsep -->
                        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-stone-100">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                        {{ $orderDetail['category_name'] }}
                                    </span>
                                    <h2 class="text-base sm:text-lg font-bold font-heading text-slate-dark mt-2">
                                        <a href="{{ $orderDetail['menu_url'] }}" class="hover:text-amber-700 transition">{{ $orderDetail['menu_title'] }}</a>
                                    </h2>
                                </div>

                                <div class="flex items-center gap-2.5 shrink-0">
                                    @if ($orderDetail['artist_avatar_url'])
                                        <img src="{{ $orderDetail['artist_avatar_url'] }}" alt="{{ $orderDetail['artist_name'] }}" class="w-9 h-9 rounded-full object-cover border border-pastel-300">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-pastel-200 text-slate-dark font-bold text-xs flex items-center justify-center font-heading">
                                            {{ $orderDetail['artist_initial'] }}
                                        </div>
                                    @endif
                                    <div>
                                        <span class="text-[10px] text-slate-muted block">Artist</span>
                                        <strong class="text-xs font-heading text-slate-dark">{{ $orderDetail['artist_name'] }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                    <span class="text-[10px] text-slate-muted block">Jumlah Karakter</span>
                                    <strong class="text-slate-dark font-heading">{{ $orderDetail['character_count'] }} Karakter</strong>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                    <span class="text-[10px] text-slate-muted block">Nuansa / Vibes</span>
                                    <strong class="text-slate-dark font-heading">{{ $orderDetail['vibes'] ?: '-' }}</strong>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                    <span class="text-[10px] text-slate-muted block">Background</span>
                                    <strong class="text-slate-dark font-heading">{{ $orderDetail['background_type'] ?: '-' }}</strong>
                                </div>
                                <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70">
                                    <span class="text-[10px] text-slate-muted block">Kuota Revisi</span>
                                    <strong class="text-slate-dark font-heading">{{ $orderDetail['max_revision'] }}x Total</strong>
                                </div>
                            </div>

                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-muted font-heading mb-2">Deskripsi Konsep Pesanan</h3>
                                <p class="text-xs sm:text-sm text-slate-body leading-relaxed whitespace-pre-line bg-stone-50 p-4 rounded-xl border border-stone-200/70">{{ $orderDetail['concept_description'] }}</p>
                            </div>
                        </section>

                        <!-- Linimasa 4 Tahap -->
                        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-base font-bold font-heading text-slate-dark">Linimasa Progres 4 Tahap</h2>
                                    <p class="text-xs text-slate-muted mt-0.5">Pratinjau progres ber-watermark aman hingga seluruh tahap disetujui dan pelunasan selesai.</p>
                                </div>
                                <span class="px-3 py-1 rounded-full bg-stone-100 border border-stone-200 text-[11px] font-bold font-heading text-slate-dark shrink-0">
                                    Revisi Terpakai: {{ $revisionSummary['used'] }}/{{ $revisionSummary['max'] }} (Sisa {{ $revisionSummary['remaining'] }})
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($tracks as $track)
                                    <div class="rounded-2xl border p-4 space-y-3 {{ $track['tone'] === 'emerald' ? 'border-emerald-200 bg-emerald-50/50' : ($track['tone'] === 'amber' ? 'border-amber-300 bg-pastel-50/70' : ($track['tone'] === 'sky' ? 'border-sky-200 bg-sky-50/50' : 'border-stone-200 bg-stone-50/70')) }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <span class="text-[10px] font-bold uppercase text-slate-muted block">Tahap {{ $track['step'] }}</span>
                                                <p class="text-sm font-bold font-heading text-slate-dark mt-0.5">{{ $track['name'] }}</p>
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
                                                {{ $track['is_locked'] ? 'Menunggu persetujuan tahap sebelumnya.' : 'Belum ada unggahan draf dari artist.' }}
                                            </div>
                                        @endif

                                        @if ($track['notes'])
                                            <p class="text-[11px] text-slate-body bg-white p-2.5 rounded-xl border border-stone-200/70">
                                                <strong class="text-slate-dark">Catatan Artist:</strong> {{ $track['notes'] }}
                                            </p>
                                        @endif

                                        @if ($track['approved_at_label'])
                                            <p class="text-[11px] text-emerald-800 font-medium">
                                                <i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>
                                                Disetujui pada {{ $track['approved_at_label'] }}
                                            </p>
                                        @endif

                                        @if ($track['can_client_respond'])
                                            <div class="pt-2 border-t border-stone-200/80 space-y-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if ($track['can_approve'])
                                                        <button type="button"
                                                            data-approve-url="{{ $track['approve_url'] }}"
                                                            data-stage-name="{{ $track['name'] }}"
                                                            data-step-order="{{ $track['step'] }}"
                                                            class="js-open-approve-btn min-h-11 flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-2xs transition cursor-pointer">
                                                            <i class="fa-solid fa-check text-[11px]" aria-hidden="true"></i>
                                                            <span>Setujui Tahap</span>
                                                        </button>
                                                    @else
                                                        <button type="button" disabled
                                                            class="min-h-11 flex-1 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-stone-100 border border-stone-200 text-xs font-bold font-heading text-slate-400 cursor-not-allowed">
                                                            <i class="fa-solid fa-lock text-[11px]" aria-hidden="true"></i>
                                                            <span>Setujui Tahap</span>
                                                        </button>
                                                    @endif

                                                    @if ($track['can_request_revision'])
                                                        <button type="button"
                                                            data-revision-url="{{ $track['revision_url'] }}"
                                                            data-stage-name="{{ $track['name'] }}"
                                                            class="js-open-revision-btn min-h-11 inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-sky-50 border border-sky-200 text-xs font-bold font-heading text-sky-900 transition cursor-pointer">
                                                            <i class="fa-solid fa-pen-to-square text-[11px]" aria-hidden="true"></i>
                                                            <span>Ajukan Revisi</span>
                                                        </button>
                                                    @endif
                                                </div>

                                                @if ($track['blocked_approve_reason'])
                                                    <p class="text-[11px] text-amber-900 bg-pastel-100 border border-pastel-300 rounded-lg p-2">{{ $track['blocked_approve_reason'] }}</p>
                                                @endif

                                                @if (! $track['can_request_revision'])
                                                    <p class="text-[11px] text-slate-muted">Kuota revisi pesanan ({{ $revisionSummary['max'] }}x) sudah terpakai habis.</p>
                                                @endif
                                            </div>
                                        @endif

                                        @if (count($track['revisions']) > 0)
                                            <div class="space-y-1.5 pt-2 border-t border-stone-200/70">
                                                <span class="text-[10px] font-bold uppercase text-slate-muted block">Riwayat Revisi ({{ count($track['revisions']) }})</span>
                                                @foreach ($track['revisions'] as $rev)
                                                    <div class="p-2.5 rounded-xl bg-white border border-stone-200 text-[11px]">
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

                        @if (count($dynamicInvoices) > 0)
                            <!-- Pengajuan Biaya Tambahan (Dynamic Invoice) -->
                            <section id="dynamic-invoices-section" class="scroll-mt-6 bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <div>
                                    <h2 class="text-base font-bold font-heading text-slate-dark">Pengajuan Biaya Tambahan (Dynamic Invoice)</h2>
                                    <p class="text-xs text-slate-muted mt-0.5">Biaya tambahan yang Anda setujui otomatis diakumulasikan ke invoice pelunasan akhir setelah tahap Rendering selesai.</p>
                                </div>

                                <div class="space-y-3">
                                    @foreach ($dynamicInvoices as $dyn)
                                        <div class="p-4 rounded-2xl border {{ $dyn['is_pending'] ? 'border-amber-300 bg-pastel-50/70' : 'border-stone-200 bg-stone-50/60' }} space-y-3">
                                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <strong class="text-sm font-bold font-heading text-slate-dark">{{ $dyn['title'] }}</strong>
                                                        @if ($dyn['status_tone'] === 'sky')
                                                            <span class="px-2.5 py-0.5 rounded-full bg-status-info-bg border border-status-info-border text-status-info-text text-[10px] font-bold">{{ $dyn['status_label'] }}</span>
                                                        @elseif ($dyn['status_tone'] === 'amber')
                                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold">{{ $dyn['status_label'] }}</span>
                                                        @else
                                                            <span class="px-2.5 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-slate-muted text-[10px] font-bold">{{ $dyn['status_label'] }}</span>
                                                        @endif
                                                    </div>
                                                    <p class="text-[11px] text-slate-muted mt-1">
                                                        {{ $dyn['invoice_number'] }} · {{ $dyn['qty'] }}x Rp {{ number_format($dyn['unit_price'], 0, ',', '.') }} · Diajukan {{ $dyn['created_at_label'] }}
                                                    </p>
                                                </div>
                                                <strong class="text-base font-black font-heading text-slate-dark tabular-nums shrink-0">Rp {{ number_format($dyn['amount'], 0, ',', '.') }}</strong>
                                            </div>

                                            @if ($dyn['can_approve'] || $dyn['can_reject'])
                                                <div class="pt-2 border-t border-amber-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                    <span class="text-[11px] text-amber-900">
                                                        Jika disetujui, tagihan pelunasan akhir menjadi <strong>Rp {{ number_format($orderDetail['final_amount'] + $dyn['amount'], 0, ',', '.') }}</strong>.
                                                    </span>
                                                    <div class="js-action-group flex flex-wrap items-center gap-2">
                                                        <form action="{{ $dyn['reject_url'] }}" method="POST" class="js-lock-on-submit" data-busy-text="Menolak...">
                                                            @csrf
                                                            <button type="submit"
                                                                class="min-h-11 sm:min-h-9 px-3.5 py-2 rounded-xl bg-white hover:bg-rose-50 border border-status-danger-border text-xs font-bold font-heading text-status-danger-text transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                                <span>Tolak</span>
                                                            </button>
                                                        </form>
                                                        <form action="{{ $dyn['approve_url'] }}" method="POST" class="js-lock-on-submit" data-busy-text="Menyetujui...">
                                                            @csrf
                                                            <button type="submit"
                                                                class="min-h-11 sm:min-h-9 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-2xs transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                                                                <span>Setujui &amp; Gabung ke Pelunasan</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        <!-- Diskusi Pesanan (Chat) -->
                        <section id="order-chat" class="scroll-mt-6 bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                            <div class="pb-3 border-b border-stone-100">
                                <h2 class="text-base font-bold font-heading text-slate-dark">Diskusi Pesanan dengan Artist</h2>
                                <p class="text-xs text-slate-muted mt-0.5">Komunikasikan detail revisi atau permintaan tambahan langsung dengan artist secara tercatat.</p>
                            </div>

                            <div class="js-chat-scroll-box space-y-3 max-h-96 overflow-y-auto pr-1">
                                @forelse ($chats as $chat)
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
                                        Belum ada percakapan untuk pesanan ini.
                                    </p>
                                @endforelse
                            </div>

                            @if ($orderDetail['can_chat'])
                                <form action="{{ $orderDetail['chat_store_url'] }}" method="POST" enctype="multipart/form-data" class="pt-3 border-t border-stone-100 space-y-3 js-lock-on-submit" data-busy-text="Mengirim...">
                                    @csrf
                                    <input type="hidden" name="redirect_to" value="order">
                                    <div>
                                        <label for="client_chat_message" class="sr-only">Tulis pesan ke artist</label>
                                        <textarea id="client_chat_message" name="message" rows="2" maxlength="2000"
                                            placeholder="Tulis pesan untuk artist..."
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

                        <!-- Referensi Client -->
                        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                            <h2 class="text-base font-bold font-heading text-slate-dark">Lampiran Gambar Referensi ({{ count($references) }})</h2>
                            @if (count($references) > 0)
                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                    @foreach ($references as $ref)
                                        <a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer"
                                            class="group block rounded-xl border border-stone-200 overflow-hidden bg-stone-100 hover:border-pastel-400 transition">
                                            <div class="aspect-square overflow-hidden">
                                                <img src="{{ $ref['url'] }}" alt="{{ $ref['label'] }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                            </div>
                                            <span class="block px-2.5 py-1.5 text-[11px] font-medium text-slate-dark bg-white truncate">{{ $ref['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-muted p-4 rounded-xl bg-stone-50 border border-dashed border-stone-200">
                                    Tidak ada gambar referensi yang dilampirkan pada pesanan ini.
                                </p>
                            @endif
                        </section>
                    </div>

                    <!-- Sidebar Kanan: Rincian Biaya & Invoice -->
                    <aside class="lg:col-span-4 space-y-6">
                        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                            <h2 class="text-base font-bold font-heading text-slate-dark pb-3 border-b border-stone-100">Rincian Biaya &amp; Add-ons</h2>

                            @if (count($addons) > 0)
                                <div class="space-y-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-muted font-heading block">Add-ons Dipilih</span>
                                    @foreach ($addons as $addon)
                                        <div class="flex items-center justify-between gap-2 text-xs p-2.5 rounded-xl bg-stone-50 border border-stone-200/70">
                                            <span class="text-slate-dark font-medium">{{ $addon['title'] }} ({{ $addon['qty'] }}x)</span>
                                            <span class="font-bold text-slate-dark tabular-nums shrink-0">Rp {{ number_format($addon['subtotal'], 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="space-y-2 text-xs pt-2">
                                <div class="flex items-center justify-between text-slate-muted">
                                    <span>Harga Dasar</span>
                                    <span class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['base_amount'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-muted">
                                    <span>Total Add-ons</span>
                                    <span class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['addons_amount'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-dashed border-stone-200 text-sm">
                                    <span class="font-bold font-heading text-slate-dark">Total Komisi</span>
                                    <span class="font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['total_amount'], 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-pastel-100 border border-pastel-300 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-amber-900">Tagihan DP ({{ $orderDetail['dp_percentage'] }}%)</span>
                                    <strong class="text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['dp_amount'], 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex items-center justify-between text-slate-body">
                                    <span>Sisa Pelunasan</span>
                                    <span class="font-semibold tabular-nums">Rp {{ number_format($orderDetail['final_amount'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </section>

                        <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                            <h2 class="text-base font-bold font-heading text-slate-dark pb-3 border-b border-stone-100">Riwayat Tagihan (Invoice)</h2>

                            @if (count($invoices) > 0)
                                <div class="space-y-3">
                                    @foreach ($invoices as $inv)
                                        <div class="p-3.5 rounded-xl border border-stone-200 bg-bg-light/60 space-y-2">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <span class="text-xs font-bold font-heading text-slate-dark block">{{ $inv['invoice_number'] }}</span>
                                                    <span class="text-[11px] text-slate-muted">{{ $inv['type_label'] }}</span>
                                                </div>
                                                @if ($inv['status_tone'] === 'emerald')
                                                    <span class="px-2 py-0.5 rounded-full bg-status-success-bg border border-status-success-border text-status-success-text text-[10px] font-bold">{{ $inv['status_label'] }}</span>
                                                @elseif ($inv['status_tone'] === 'rose')
                                                    <span class="px-2 py-0.5 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[10px] font-bold">{{ $inv['status_label'] }}</span>
                                                @elseif ($inv['status_tone'] === 'amber')
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold">{{ $inv['status_label'] }}</span>
                                                @elseif ($inv['status_tone'] === 'sky')
                                                    <span class="px-2 py-0.5 rounded-full bg-status-info-bg border border-status-info-border text-status-info-text text-[10px] font-bold">{{ $inv['status_label'] }}</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-stone-100 border border-stone-200 text-slate-muted text-[10px] font-bold">{{ $inv['status_label'] }}</span>
                                                @endif
                                            </div>
                                            <p class="text-sm font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($inv['amount'], 0, ',', '.') }}</p>
                                            @if (count($inv['items']) > 0)
                                                <ul class="space-y-1 pt-1.5 border-t border-stone-200/70">
                                                    @foreach ($inv['items'] as $invItem)
                                                        <li class="flex items-start justify-between gap-2 text-[11px] text-slate-body">
                                                            <span class="min-w-0 wrap-break-word">{{ $invItem['name'] }}{{ $invItem['qty'] > 1 ? ' x' . $invItem['qty'] : '' }}</span>
                                                            <span class="shrink-0 font-semibold tabular-nums text-slate-dark">Rp {{ number_format($invItem['subtotal'], 0, ',', '.') }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            <p class="text-[11px] text-slate-muted">
                                                @if (!empty($inv['paid_at_label']))
                                                    Dibayar: {{ $inv['paid_at_label'] }}
                                                @elseif (!empty($inv['approved_at_label']))
                                                    Disetujui: {{ $inv['approved_at_label'] }} · Digabung ke pelunasan
                                                @elseif ($inv['status'] === 'cancelled')
                                                    Status: Ditutup / Dibatalkan
                                                @else
                                                    Jatuh tempo: {{ $inv['due_date_label'] }}
                                                @endif
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-muted p-4 rounded-xl bg-stone-50 border border-dashed border-stone-200">
                                    Invoice DP otomatis diterbitkan setelah artist menyetujui permintaan komisi ini.
                                </p>
                            @endif
                        </section>

                        @if (!empty($orderDetail['review']))
                            <section class="bg-white rounded-2xl border border-emerald-200/90 shadow-xs p-5 sm:p-6 space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark">Ulasan Anda</h2>
                                    <span class="px-2.5 py-0.5 rounded-full bg-status-success-bg border border-status-success-border text-status-success-text text-[10px] font-bold font-heading">
                                        {{ $orderDetail['review']['rating'] }}/5
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="flex items-center gap-0.5 text-amber-500 text-xs" aria-label="Rating {{ $orderDetail['review']['rating'] }} dari 5">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <i class="{{ $star <= $orderDetail['review']['rating'] ? 'fa-solid' : 'fa-regular text-stone-300' }} fa-star" aria-hidden="true"></i>
                                        @endfor
                                    </div>
                                    @if ($orderDetail['review']['tip_amount'] > 0)
                                        <span class="text-[10px] font-bold text-amber-900 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                            + Tip Rp {{ number_format($orderDetail['review']['tip_amount'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>

                                @if ($orderDetail['review']['comment'] !== '')
                                    <p class="text-xs text-slate-body leading-relaxed bg-stone-50 p-3 rounded-xl border border-stone-200/70">{{ $orderDetail['review']['comment'] }}</p>
                                @endif

                                <p class="text-[11px] text-slate-muted">Dikirim pada {{ $orderDetail['review']['created_at_label'] }}</p>
                            </section>
                        @endif

                        @if ($orderDetail['can_report_artist'])
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-3 text-xs">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b border-stone-100">
                                    <h2 class="text-sm font-bold font-heading text-slate-dark">Bantuan &amp; Pelaporan Sengketa</h2>
                                    @if ($orderDetail['has_open_report'])
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-bold font-heading">
                                            {{ $orderDetail['latest_report_status_label'] ?? 'Laporan Aktif' }}
                                        </span>
                                    @endif
                                </div>
                                @if ($orderDetail['has_open_report'])
                                    <p class="text-slate-body leading-relaxed">
                                        Anda sudah mengirim laporan sengketa untuk pesanan ini. Pantau perkembangan tindak lanjut Administrator di halaman Laporan Saya.
                                    </p>
                                    <a href="{{ $orderDetail['reports_index_url'] }}"
                                        class="w-full min-h-11 inline-flex items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 px-4 py-2 text-xs font-bold font-heading text-slate-dark transition">
                                        <i class="fa-solid fa-flag text-[11px]" aria-hidden="true"></i>
                                        <span>Lihat Status Laporan</span>
                                    </a>
                                @else
                                    <p class="text-slate-body leading-relaxed">
                                        Menemukan kendala serius, artist tidak merespons, atau pelanggaran ToS pada pesanan ini?
                                    </p>
                                    <button type="button" id="open-report-modal-btn"
                                        class="w-full min-h-11 inline-flex items-center justify-center gap-1.5 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border px-4 py-2 text-xs font-bold font-heading text-status-danger-text transition cursor-pointer">
                                        <i class="fa-solid fa-flag text-[11px]" aria-hidden="true"></i>
                                        <span>Laporkan Artist</span>
                                    </button>
                                @endif
                            </section>
                        @endif
                    </aside>
                </div>
            </main>
            </div>
        </div>
    </div>

    @if ($orderDetail['can_cancel'])
        <div id="cancel-order-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-lg max-w-md w-full p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-status-danger-bg text-status-danger-text flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 id="cancel-modal-title" class="text-base font-bold font-heading text-slate-dark">Batalkan Pesanan Ini?</h3>
                        <p class="text-xs text-slate-body mt-1 leading-relaxed">
                            Pesanan <strong>#{{ $orderDetail['order_number'] }}</strong> akan dibatalkan, tagihan DP yang belum dibayar akan ditutup, dan slot paket komisi akan dikembalikan.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                    <button type="button" id="close-cancel-modal-btn"
                        class="min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body cursor-pointer">
                        Tidak, Kembali
                    </button>

                    <form action="{{ $orderDetail['cancel_url'] }}" method="POST" class="js-lock-on-submit" data-busy-text="Membatalkan...">
                        @csrf
                        <button type="submit"
                            class="min-h-11 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold font-heading cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <span>Ya, Batalkan Pesanan</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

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
            <p class="text-[11px] text-slate-muted text-center">Pratinjau ini dilindungi watermark Artsy ID. Berkas asli bebas watermark tersedia setelah pelunasan.</p>
        </div>
    </div>

    <!-- Modal Setujui Tahap -->
    <div id="approve-track-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="approve-track-modal-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-lg max-w-md w-full p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="approve-track-modal-title" class="text-base font-bold font-heading text-slate-dark">Setujui Tahap Ini?</h3>
                    <p id="approve-track-modal-desc" class="text-xs text-slate-body mt-1 leading-relaxed">
                        Dengan menyetujui tahap ini, pengerjaan akan dilanjutkan ke tahap berikutnya.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                <button type="button" id="close-approve-track-btn"
                    class="min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body cursor-pointer">
                    Batal
                </button>
                <form id="approve-track-form" action="#" method="POST">
                    @csrf
                    <button type="submit" id="submit-approve-track-btn"
                        class="min-h-11 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                        <span id="submit-approve-track-label">Ya, Setujui Tahap</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ajukan Revisi -->
    <div id="revision-track-modal" data-auto-open="{{ $errors->has('revision_notes') ? '1' : '0' }}"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="revision-track-modal-title">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-lg max-w-md w-full p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="revision-track-modal-title" class="text-base font-bold font-heading text-slate-dark">Ajukan Revisi Tahap</h3>
                    <p class="text-xs text-slate-body mt-1 leading-relaxed">
                        Sisa kuota revisi pesanan ini: <strong>{{ $revisionSummary['remaining'] }}x</strong> dari total {{ $revisionSummary['max'] }}x revisi.
                    </p>
                </div>
            </div>

            <form id="revision-track-form" action="#" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="revision_notes" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                        Catatan Perubahan untuk Artist <span class="text-status-danger-text">*</span>
                    </label>
                    <textarea id="revision_notes" name="revision_notes" rows="4" minlength="10" maxlength="1500" required
                        placeholder="Jelaskan bagian gambar yang ingin direvisi secara spesifik (minimal 10 karakter)..."
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">{{ old('revision_notes') }}</textarea>
                    @error('revision_notes')
                        <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="button" id="close-revision-track-btn"
                        class="min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="submit-revision-track-btn"
                        class="min-h-11 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                        <span id="submit-revision-track-label">Kirim Permintaan Revisi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($orderDetail['can_report_artist'] && ! $orderDetail['has_open_report'])
        <div id="report-artist-modal"
            data-auto-open="{{ $errors->hasAny(['reason', 'description', 'evidence', 'report']) ? '1' : '0' }}"
            class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/50 backdrop-blur-xs"
            role="dialog" aria-modal="true" aria-labelledby="report-modal-title">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-lg max-w-lg w-full max-h-[92vh] overflow-y-auto p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-stone-100">
                    <div>
                        <h3 id="report-modal-title" class="text-base font-bold font-heading text-slate-dark">
                            Laporkan Artist #{{ $orderDetail['order_number'] }}
                        </h3>
                        <p class="text-xs text-slate-muted mt-0.5">
                            Target: <strong class="text-slate-dark">{{ $orderDetail['artist_name'] }}</strong>
                        </p>
                    </div>
                    <button type="button" id="close-report-modal-btn" aria-label="Tutup dialog"
                        class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ $orderDetail['report_store_url'] }}" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="order_id" value="{{ $orderDetail['id'] }}">
                    <input type="hidden" name="artist_id" value="{{ $orderDetail['artist_id'] }}">
                    <input type="hidden" name="_from_order" value="1">

                    <div>
                        <label for="order_report_reason" class="block font-bold font-heading text-slate-dark mb-1">
                            Alasan Pelaporan <span class="text-status-danger-text">*</span>
                        </label>
                        <select id="order_report_reason" name="reason" required
                            class="w-full px-3.5 py-2.5 bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">
                            <option value="">Pilih kategori pelanggaran</option>
                            @foreach ($orderDetail['report_reason_options'] as $opt)
                                <option value="{{ $opt }}" {{ old('reason') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        @error('reason')
                            <p class="mt-1 text-[11px] text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="order_report_description" class="block font-bold font-heading text-slate-dark mb-1">
                            Kronologi Lengkap <span class="text-status-danger-text">*</span>
                        </label>
                        <textarea id="order_report_description" name="description" rows="4" required minlength="20" maxlength="2000"
                            placeholder="Jelaskan kronologi kejadian (minimal 20 karakter)..."
                            class="w-full px-3.5 py-2.5 bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-[11px] text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="order_report_evidence" class="block font-bold font-heading text-slate-dark mb-1">
                            Bukti Lampiran (Opsional)
                        </label>
                        <input type="file" id="order_report_evidence" name="evidence" accept=".jpg,.jpeg,.png,.webp,.pdf"
                            class="w-full text-xs text-slate-body file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border file:border-pastel-300 file:bg-pastel-100 file:text-slate-dark file:font-bold file:font-heading file:cursor-pointer border border-stone-200 rounded-xl p-1 bg-bg-light">
                        <p class="mt-1 text-[10px] text-slate-muted">Format JPG, PNG, WEBP, atau PDF (Maks. 5 MB).</p>
                        @error('evidence')
                            <p class="mt-1 text-[11px] text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                        <button type="button" id="cancel-report-modal-btn"
                            class="min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="min-h-11 px-4 py-2 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border text-xs font-bold font-heading text-status-danger-text cursor-pointer">
                            Kirim Laporan ke Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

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

            let activeModal = null;
            let lastFocused = null;

            function openModal(modalEl, focusEl) {
                if (!modalEl) return;
                lastFocused = document.activeElement;
                activeModal = modalEl;
                modalEl.classList.remove('hidden');
                modalEl.classList.add('flex');
                if (focusEl && typeof focusEl.focus === 'function') focusEl.focus();
            }

            function closeModal(modalEl) {
                if (!modalEl) return;
                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
                if (activeModal === modalEl) activeModal = null;
                if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
            }

            const cancelModal = document.getElementById('cancel-order-modal');
            const openCancelBtn = document.getElementById('open-cancel-modal-btn');
            const closeCancelBtn = document.getElementById('close-cancel-modal-btn');
            if (openCancelBtn && cancelModal && closeCancelBtn) {
                openCancelBtn.addEventListener('click', function () { openModal(cancelModal, closeCancelBtn); });
                closeCancelBtn.addEventListener('click', function () { closeModal(cancelModal); });
                cancelModal.addEventListener('click', function (e) { if (e.target === cancelModal) closeModal(cancelModal); });
            }

            const reportModal = document.getElementById('report-artist-modal');
            const openReportBtn = document.getElementById('open-report-modal-btn');
            const closeReportBtn = document.getElementById('close-report-modal-btn');
            const cancelReportBtn = document.getElementById('cancel-report-modal-btn');
            const reportReasonEl = document.getElementById('order_report_reason');
            if (openReportBtn && reportModal) {
                openReportBtn.addEventListener('click', function () { openModal(reportModal, reportReasonEl || closeReportBtn); });
                if (closeReportBtn) closeReportBtn.addEventListener('click', function () { closeModal(reportModal); });
                if (cancelReportBtn) cancelReportBtn.addEventListener('click', function () { closeModal(reportModal); });
                reportModal.addEventListener('click', function (e) { if (e.target === reportModal) closeModal(reportModal); });
                if (reportModal.getAttribute('data-auto-open') === '1') {
                    openModal(reportModal, reportReasonEl || closeReportBtn);
                }
            }

            const previewModal = document.getElementById('preview-lightbox-modal');
            const previewImg = document.getElementById('preview-lightbox-img');
            const previewTitle = document.getElementById('preview-lightbox-title');
            const closePreviewBtn = document.getElementById('close-preview-lightbox-btn');
            document.querySelectorAll('.js-open-preview-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!previewModal || !previewImg) return;
                    previewImg.src = btn.getAttribute('data-preview-src') || '';
                    if (previewTitle) previewTitle.textContent = btn.getAttribute('data-preview-title') || 'Pratinjau Ber-Watermark';
                    openModal(previewModal, closePreviewBtn);
                });
            });
            if (closePreviewBtn && previewModal) {
                closePreviewBtn.addEventListener('click', function () { closeModal(previewModal); });
                previewModal.addEventListener('click', function (e) { if (e.target === previewModal) closeModal(previewModal); });
            }

            const approveModal = document.getElementById('approve-track-modal');
            const approveForm = document.getElementById('approve-track-form');
            const approveTitle = document.getElementById('approve-track-modal-title');
            const approveDesc = document.getElementById('approve-track-modal-desc');
            const approveCloseBtn = document.getElementById('close-approve-track-btn');
            const approveSubmitBtn = document.getElementById('submit-approve-track-btn');
            const approveSubmitLabel = document.getElementById('submit-approve-track-label');
            const defaultApproveLabel = approveSubmitLabel ? approveSubmitLabel.textContent : '';

            document.querySelectorAll('.js-open-approve-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!approveModal || !approveForm) return;
                    const stageName = btn.getAttribute('data-stage-name') || 'ini';
                    const stepOrder = parseInt(btn.getAttribute('data-step-order') || '1', 10);
                    approveForm.setAttribute('action', btn.getAttribute('data-approve-url') || '#');
                    if (approveTitle) approveTitle.textContent = 'Setujui Tahap ' + stageName + '?';
                    if (approveDesc) {
                        approveDesc.textContent = stepOrder === 4
                            ? 'Tahap Rendering akan ditandai selesai dan sistem langsung menerbitkan invoice pelunasan akhir untuk Anda.'
                            : 'Tahap ' + stageName + ' akan disetujui dan artist dapat melanjutkan ke tahap berikutnya.';
                    }
                    openModal(approveModal, approveCloseBtn);
                });
            });
            if (approveCloseBtn && approveModal) {
                approveCloseBtn.addEventListener('click', function () { closeModal(approveModal); });
                approveModal.addEventListener('click', function (e) { if (e.target === approveModal) closeModal(approveModal); });
            }
            if (approveForm && approveSubmitBtn) {
                let isApproveSubmitting = false;
                approveForm.addEventListener('submit', function (e) {
                    if (isApproveSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isApproveSubmitting = true;
                    approveSubmitBtn.disabled = true;
                    if (approveSubmitLabel) approveSubmitLabel.textContent = 'Memproses...';
                });
                window.addEventListener('pageshow', function () {
                    isApproveSubmitting = false;
                });
            }

            const revModal = document.getElementById('revision-track-modal');
            const revForm = document.getElementById('revision-track-form');
            const revTitle = document.getElementById('revision-track-modal-title');
            const revNotes = document.getElementById('revision_notes');
            const revCloseBtn = document.getElementById('close-revision-track-btn');
            const revSubmitBtn = document.getElementById('submit-revision-track-btn');
            const revSubmitLabel = document.getElementById('submit-revision-track-label');
            const defaultRevLabel = revSubmitLabel ? revSubmitLabel.textContent : '';

            function wireAndOpenRevisionModal(btn) {
                if (!revModal || !revForm || !btn) return;
                const stageName = btn.getAttribute('data-stage-name') || 'ini';
                revForm.setAttribute('action', btn.getAttribute('data-revision-url') || '#');
                if (revTitle) revTitle.textContent = 'Ajukan Revisi Tahap ' + stageName;
                openModal(revModal, revNotes || revCloseBtn);
            }

            const firstRevisionBtn = document.querySelector('.js-open-revision-btn');
            document.querySelectorAll('.js-open-revision-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    wireAndOpenRevisionModal(btn);
                });
            });
            if (revCloseBtn && revModal) {
                revCloseBtn.addEventListener('click', function () { closeModal(revModal); });
                revModal.addEventListener('click', function (e) { if (e.target === revModal) closeModal(revModal); });
            }
            if (revModal && revModal.getAttribute('data-auto-open') === '1' && firstRevisionBtn) {
                wireAndOpenRevisionModal(firstRevisionBtn);
            }
            if (revForm && revSubmitBtn) {
                let isRevSubmitting = false;
                revForm.addEventListener('submit', function (e) {
                    if (isRevSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isRevSubmitting = true;
                    revSubmitBtn.disabled = true;
                    if (revSubmitLabel) revSubmitLabel.textContent = 'Mengirim...';
                });
                window.addEventListener('pageshow', function () {
                    isRevSubmitting = false;
                });
            }

            document.querySelectorAll('.js-lock-on-submit').forEach(function (form) {
                const btn = form.querySelector('button[type="submit"]');
                if (!btn) return;
                const label = btn.querySelector('span');
                const defaultText = label ? label.textContent : '';
                const busyText = form.getAttribute('data-busy-text') || 'Memproses...';
                const actionGroup = form.closest('.js-action-group');
                let isSubmitting = false;

                form.addEventListener('submit', function (e) {
                    if (isSubmitting || (actionGroup && actionGroup.getAttribute('data-group-submitting') === '1')) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    if (actionGroup) {
                        actionGroup.setAttribute('data-group-submitting', '1');
                        actionGroup.querySelectorAll('button[type="submit"]').forEach(function (siblingBtn) {
                            siblingBtn.disabled = true;
                        });
                    }
                    btn.disabled = true;
                    if (label) label.textContent = busyText;
                });

                window.addEventListener('pageshow', function () {
                    isSubmitting = false;
                    btn.disabled = false;
                    if (label) label.textContent = defaultText;
                    if (actionGroup) {
                        actionGroup.removeAttribute('data-group-submitting');
                        actionGroup.querySelectorAll('button[type="submit"]').forEach(function (siblingBtn) {
                            siblingBtn.disabled = false;
                        });
                    }
                });
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && activeModal) {
                    closeModal(activeModal);
                }
            });

            window.addEventListener('pageshow', function () {
                if (approveSubmitBtn) approveSubmitBtn.disabled = false;
                if (approveSubmitLabel) approveSubmitLabel.textContent = defaultApproveLabel;
                if (revSubmitBtn) revSubmitBtn.disabled = false;
                if (revSubmitLabel) revSubmitLabel.textContent = defaultRevLabel;
            });
        });
    </script>
@endsection
