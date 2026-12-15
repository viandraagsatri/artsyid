@extends('layouts.app', ['title' => 'Detail Pesanan #' . $orderDetail['order_number'] . ' - Admin Artsy ID'])

@section('content')
    @php
        $statusToneClass = match ($orderDetail['status_tone']) {
            'emerald' => 'bg-status-success-bg text-status-success-text border-status-success-border',
            'rose' => 'bg-status-danger-bg text-status-danger-text border-status-danger-border',
            'sky' => 'bg-sky-50 text-sky-900 border-sky-200',
            'amber' => 'bg-pastel-100 text-amber-900 border-pastel-300',
            default => 'bg-stone-100 text-slate-dark border-stone-200',
        };

        $openCancelModal = $errors->has('cancel_reason');
        $openRefundModal = $errors->has('refund_proof') || $errors->has('refund_notes') || $errors->has('refund');
    @endphp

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
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <a href="{{ $orderDetail['index_url'] }}"
                            class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-stone-200 hover:bg-stone-50 text-xs font-bold font-heading text-slate-dark transition">
                            <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                            <span>Kembali ke Semua Pesanan</span>
                        </a>
                        <span class="text-xs text-slate-muted">Mode Pengawasan Admin (Chat hanya baca)</span>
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

                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 space-y-4">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark font-mono">
                                        #{{ $orderDetail['order_number'] }}
                                    </h1>
                                    <span class="px-3 py-1 rounded-full border text-xs font-bold font-heading {{ $statusToneClass }}">
                                        {{ $orderDetail['status_label'] }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-md bg-stone-100 text-slate-dark text-[11px] font-bold font-heading">
                                        {{ $orderDetail['request_type_label'] }}
                                    </span>
                                    @if ($orderDetail['is_overdue'])
                                        <span class="px-2.5 py-1 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-bold font-heading">
                                            <i class="fa-solid fa-clock mr-1" aria-hidden="true"></i>Lewat Deadline
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-muted mt-1.5">
                                    Dibuat: {{ $orderDetail['created_at_label'] }} &bull; Estimasi Selesai: <strong class="text-slate-dark">{{ $orderDetail['deadline_label'] }}</strong>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                @if ($orderDetail['can_cancel'])
                                    <button type="button" id="open-cancel-order-modal"
                                        class="cursor-pointer min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border text-xs font-bold font-heading text-status-danger-text transition">
                                        <i class="fa-solid fa-ban text-xs" aria-hidden="true"></i>
                                        <span>Batalkan Pesanan</span>
                                    </button>
                                @endif

                                @if ($orderDetail['can_refund'])
                                    <button type="button" id="open-refund-order-modal"
                                        class="cursor-pointer min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-xs transition">
                                        <i class="fa-solid fa-rotate-left text-xs" aria-hidden="true"></i>
                                        <span>Proses Refund Manual (Rp {{ number_format($orderDetail['refundable_amount'], 0, ',', '.') }})</span>
                                    </button>
                                @elseif ($orderDetail['needs_refund'] && ! $orderDetail['has_refund_account'])
                                    <span class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold font-heading text-amber-900">
                                        <i class="fa-regular fa-clock text-xs" aria-hidden="true"></i>
                                        <span>Menunggu Rekening Refund Client</span>
                                    </span>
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
                                    <strong>Dibatalkan oleh Administrator{{ $orderDetail['cancelled_by_name'] ? ' (' . $orderDetail['cancelled_by_name'] . ')' : '' }}{{ $orderDetail['cancelled_at_label'] ? ' pada ' . $orderDetail['cancelled_at_label'] : '' }}:</strong>
                                    {{ $orderDetail['admin_cancel_reason'] }}
                                </p>
                            </div>
                        @endif

                        @if ($orderDetail['needs_refund'])
                            @if ($orderDetail['has_refund_account'])
                                <div class="p-4 rounded-xl bg-pastel-50 border border-pastel-300 text-xs text-slate-dark space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <strong class="font-heading text-amber-950">
                                            <i class="fa-solid fa-building-columns mr-1.5" aria-hidden="true"></i>
                                            Rekening / E-Wallet Tujuan Refund Client Siap Ditransfer (Rp {{ number_format($orderDetail['refundable_amount'], 0, ',', '.') }})
                                        </strong>
                                        <span class="text-[11px] text-slate-muted">Dikirim: {{ $orderDetail['refund_account_submitted_at_label'] ?? '-' }}</span>
                                    </div>
                                    <p class="text-slate-body">
                                        Bank / E-Wallet: <strong class="text-slate-dark">{{ $orderDetail['refund_bank_name'] }}</strong>
                                        &bull; Nomor: <strong class="font-mono text-slate-dark">{{ $orderDetail['refund_account_number'] }}</strong>
                                        &bull; a.n <strong class="text-slate-dark">{{ $orderDetail['refund_account_holder'] }}</strong>
                                    </p>
                                </div>
                            @else
                                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
                                    <strong class="font-heading block">Menunggu Client Mengisi Rekening Tujuan Refund (Rp {{ number_format($orderDetail['refundable_amount'], 0, ',', '.') }})</strong>
                                    <p>{{ $orderDetail['refund_blocked_reason'] }}</p>
                                </div>
                            @endif
                        @endif

                        @if ($orderDetail['status'] === 'refunded' && $orderDetail['refund_amount'] > 0)
                            <div class="p-4 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-950 flex flex-wrap items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <p class="font-bold font-heading text-sky-900">
                                        <i class="fa-solid fa-circle-check mr-1.5" aria-hidden="true"></i>
                                        Refund Selesai Diproses: Rp {{ number_format($orderDetail['refund_amount'], 0, ',', '.') }}
                                    </p>
                                    <p>
                                        Oleh: <strong>{{ $orderDetail['refunded_by_name'] ?? 'Administrator' }}</strong> pada {{ $orderDetail['refunded_at_label'] ?? '-' }}
                                        @if ($orderDetail['refund_notes'])
                                            &bull; Catatan: {{ $orderDetail['refund_notes'] }}
                                        @endif
                                    </p>
                                    @if ($orderDetail['has_refund_account'])
                                        <p>
                                            Tujuan Transfer: <strong>{{ $orderDetail['refund_bank_name'] }} · {{ $orderDetail['refund_account_number'] }}</strong> a.n <strong>{{ $orderDetail['refund_account_holder'] }}</strong>
                                        </p>
                                    @endif
                                </div>
                                @if ($orderDetail['has_refund_proof'])
                                    <a href="{{ $orderDetail['refund_proof_url'] }}" target="_blank" rel="noopener noreferrer"
                                        class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-sky-100 border border-sky-300 text-xs font-bold font-heading text-sky-900 transition">
                                        <i class="fa-solid fa-receipt text-[11px]" aria-hidden="true"></i>
                                        <span>{{ $orderDetail['refund_proof_is_pdf'] ? 'Lihat Bukti Refund (PDF)' : 'Lihat Bukti Refund' }}</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-8 space-y-6">
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 space-y-4">
                                <div class="pb-3 border-b border-stone-100">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                        {{ $orderDetail['category_name'] }}
                                    </span>
                                    <h2 class="text-base sm:text-lg font-bold font-heading text-slate-dark mt-2">
                                        {{ $orderDetail['menu_title'] }}
                                    </h2>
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
                                        <strong class="text-slate-dark font-heading">{{ $revisionSummary['used'] }} / {{ $revisionSummary['max'] }} Terpakai</strong>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <span class="text-xs font-bold font-heading text-slate-dark block">Deskripsi Brief Client</span>
                                    <p class="text-xs sm:text-sm text-slate-body leading-relaxed whitespace-pre-line bg-bg-light p-4 rounded-xl border border-stone-100">
                                        {{ $orderDetail['concept_description'] }}
                                    </p>
                                </div>

                                @if (! empty($addons))
                                    <div class="space-y-2">
                                        <span class="text-xs font-bold font-heading text-slate-dark block">Opsi Tambahan (Add-ons)</span>
                                        <div class="divide-y divide-stone-100 border border-stone-200 rounded-xl overflow-hidden text-xs">
                                            @foreach ($addons as $addon)
                                                <div class="px-4 py-2.5 flex items-center justify-between gap-2 bg-white">
                                                    <div>
                                                        <span class="font-semibold text-slate-dark">{{ $addon['title'] }}</span>
                                                        <span class="text-slate-muted ml-1">(x{{ $addon['qty'] }})</span>
                                                        @if ($addon['is_dynamic'])
                                                            <span class="ml-1.5 px-2 py-0.5 rounded bg-sky-50 text-sky-900 border border-sky-200 text-[10px] font-bold">Dinamis</span>
                                                        @endif
                                                    </div>
                                                    <strong class="text-slate-dark tabular-nums">Rp {{ number_format($addon['subtotal'], 0, ',', '.') }}</strong>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if (! empty($references))
                                    <div class="space-y-2">
                                        <span class="text-xs font-bold font-heading text-slate-dark block">Gambar Referensi Client</span>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                            @foreach ($references as $ref)
                                                <a href="{{ $ref['url'] }}" target="_blank" rel="noopener noreferrer"
                                                    class="group block rounded-xl overflow-hidden border border-stone-200 bg-stone-50">
                                                    <img src="{{ $ref['url'] }}" alt="{{ $ref['label'] }}" class="w-full h-28 object-cover group-hover:opacity-90 transition">
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </section>

                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 space-y-4">
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark">Linimasa 4 Tahap Progress Tracker</h2>
                                    <span class="text-xs text-slate-muted">Revisi: {{ $revisionSummary['used'] }}/{{ $revisionSummary['max'] }}</span>
                                </div>

                                <div class="space-y-3">
                                    @foreach ($tracks as $track)
                                        @php
                                            $trackTone = match ($track['tone']) {
                                                'emerald' => 'bg-status-success-bg text-status-success-text border-status-success-border',
                                                'amber' => 'bg-pastel-100 text-amber-900 border-pastel-300',
                                                'sky' => 'bg-sky-50 text-sky-900 border-sky-200',
                                                default => 'bg-stone-100 text-slate-muted border-stone-200',
                                            };
                                        @endphp
                                        <div class="p-4 rounded-xl border border-stone-200 bg-bg-light space-y-3 text-xs">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <strong class="font-heading text-sm text-slate-dark">Tahap {{ $track['step'] }}: {{ $track['name'] }}</strong>
                                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold font-heading {{ $trackTone }}">
                                                    {{ $track['status_label'] }}
                                                </span>
                                            </div>

                                            @if ($track['notes'])
                                                <p class="text-slate-body"><strong>Catatan Artist:</strong> {{ $track['notes'] }}</p>
                                            @endif

                                            @if ($track['has_preview'])
                                                <div class="space-y-1.5">
                                                    <a href="{{ $track['preview_url'] }}" target="_blank" rel="noopener noreferrer"
                                                        class="inline-block rounded-xl overflow-hidden border border-stone-200 bg-white">
                                                        <img src="{{ $track['preview_url'] }}" alt="Preview Tahap {{ $track['step'] }}" class="max-h-56 w-auto object-contain">
                                                    </a>
                                                </div>
                                            @endif

                                            @if (! empty($track['revisions']))
                                                <div class="space-y-1.5 pt-2 border-t border-stone-200/80">
                                                    <span class="font-bold text-slate-dark block">Riwayat Catatan Revisi Client:</span>
                                                    @foreach ($track['revisions'] as $rev)
                                                        <div class="p-2.5 rounded-lg bg-white border border-stone-200 flex items-start justify-between gap-2">
                                                            <p class="text-slate-body">{{ $rev['notes'] }}</p>
                                                            <span class="text-[10px] text-slate-muted shrink-0">{{ $rev['created_at_label'] }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </section>

                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 space-y-4">
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark">Log Chat Client &amp; Artist (Mediasi)</h2>
                                    <span class="text-[11px] text-slate-muted">{{ count($chats) }} pesan</span>
                                </div>

                                @if (empty($chats))
                                    <p class="text-xs text-slate-muted py-4 text-center">Belum ada riwayat percakapan pada pesanan ini.</p>
                                @else
                                    <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                                        @foreach ($chats as $chat)
                                            <div class="p-3.5 rounded-xl border border-stone-200 bg-bg-light space-y-1.5 text-xs">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2">
                                                        <strong class="font-heading text-slate-dark">{{ $chat['sender_name'] }}</strong>
                                                        <span class="px-2 py-0.5 rounded bg-white border border-stone-200 text-[10px] font-bold text-slate-muted">
                                                            {{ $chat['sender_role_label'] }}
                                                        </span>
                                                    </div>
                                                    <span class="text-[10px] text-slate-muted">{{ $chat['created_at_label'] }}</span>
                                                </div>
                                                <p class="text-slate-body whitespace-pre-line leading-relaxed">{{ $chat['message'] }}</p>
                                                @if ($chat['has_attachment'])
                                                    <a href="{{ $chat['attachment_url'] }}" target="_blank" rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-800 hover:underline pt-1">
                                                        <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                                        <span>Lihat Lampiran Gambar</span>
                                                    </a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        </div>

                        <div class="lg:col-span-4 space-y-6">
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-4 text-xs">
                                <h2 class="text-sm font-bold font-heading text-slate-dark pb-2 border-b border-stone-100">Pihak Terlibat</h2>
                                <div class="p-3.5 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                                    <span class="text-[10px] uppercase font-bold text-slate-muted block">Client (Pembeli)</span>
                                    <strong class="text-sm font-heading text-slate-dark block">{{ $orderDetail['client_name'] }}</strong>
                                    <span class="text-slate-muted block">{{ $orderDetail['client_email'] }}</span>
                                    @if ($orderDetail['client_is_blocked'])
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-status-danger-bg text-status-danger-text text-[10px] font-bold">Akun Diblokir</span>
                                    @endif
                                </div>
                                <div class="p-3.5 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                                    <span class="text-[10px] uppercase font-bold text-slate-muted block">Artist (Kreator)</span>
                                    <strong class="text-sm font-heading text-slate-dark block">{{ $orderDetail['artist_name'] }}</strong>
                                    <span class="text-slate-muted block">{{ $orderDetail['artist_email'] }}</span>
                                    @if ($orderDetail['artist_is_blocked'])
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-status-danger-bg text-status-danger-text text-[10px] font-bold">Akun Diblokir</span>
                                    @endif
                                </div>
                            </section>

                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-3 text-xs">
                                <h2 class="text-sm font-bold font-heading text-slate-dark pb-2 border-b border-stone-100">Ringkasan Keuangan Escrow</h2>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-muted">Total Nilai Pesanan</span>
                                    <strong class="text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['total_amount'], 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-muted">Rencana DP ({{ $orderDetail['dp_percentage'] }}%)</span>
                                    <span class="text-slate-dark font-semibold tabular-nums">Rp {{ number_format($orderDetail['dp_amount'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-muted">Total Escrow Lunas Masuk</span>
                                    <strong class="text-emerald-800 tabular-nums">Rp {{ number_format($orderDetail['paid_total'], 0, ',', '.') }}</strong>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-slate-muted">Payout Artist Diproses</span>
                                    <span class="text-slate-dark font-semibold tabular-nums">Rp {{ number_format($orderDetail['processed_payout_total'], 0, ',', '.') }}</span>
                                </div>
                                <div class="pt-2 border-t border-stone-100 flex justify-between gap-2">
                                    <span class="font-bold text-slate-dark">Saldo Tersisa / Refund</span>
                                    <strong class="font-heading text-sm text-slate-dark tabular-nums">
                                        Rp {{ number_format($orderDetail['status'] === 'refunded' ? $orderDetail['refund_amount'] : $orderDetail['refundable_amount'], 0, ',', '.') }}
                                    </strong>
                                </div>
                            </section>

                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-3 text-xs">
                                <h2 class="text-sm font-bold font-heading text-slate-dark pb-2 border-b border-stone-100">Riwayat Invoice ({{ count($invoices) }})</h2>
                                @forelse ($invoices as $inv)
                                    <div class="p-3 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <strong class="font-mono text-slate-dark">{{ $inv['invoice_number'] }}</strong>
                                            <span class="px-2 py-0.5 rounded bg-white border border-stone-200 text-[10px] font-bold text-slate-dark">{{ $inv['status_label'] }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-muted">{{ $inv['type_label'] }}</span>
                                            <strong class="text-slate-dark tabular-nums">Rp {{ number_format($inv['amount'], 0, ',', '.') }}</strong>
                                        </div>
                                        @if ($inv['paid_at_label'])
                                            <span class="text-[10px] text-slate-muted block">Dibayar: {{ $inv['paid_at_label'] }}</span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-slate-muted">Belum ada invoice diterbitkan.</p>
                                @endforelse
                            </section>

                            @if (! empty($payouts))
                                <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-3 text-xs">
                                    <h2 class="text-sm font-bold font-heading text-slate-dark pb-2 border-b border-stone-100">Antrean / Riwayat Payout</h2>
                                    @foreach ($payouts as $payout)
                                        <div class="p-3 rounded-xl bg-bg-light border border-stone-100 space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <strong class="text-slate-dark">{{ $payout['stage_label'] }}</strong>
                                                <span class="px-2 py-0.5 rounded bg-white border border-stone-200 text-[10px] font-bold">{{ $payout['status_label'] }}</span>
                                            </div>
                                            <strong class="text-slate-dark tabular-nums block">Rp {{ number_format($payout['amount'] - $payout['potongan'], 0, ',', '.') }}</strong>
                                            @if ($payout['processed_at_label'])
                                                <span class="text-[11px] text-slate-muted block">
                                                    Diproses: {{ $payout['processed_at_label'] }}{{ $payout['processed_by_name'] ? ' oleh ' . $payout['processed_by_name'] : '' }}
                                                </span>
                                            @endif
                                            @if ($payout['has_proof'])
                                                <a href="{{ $payout['proof_url'] }}" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-800 hover:underline pt-0.5">
                                                    <i class="fa-solid fa-receipt text-[10px]" aria-hidden="true"></i>
                                                    <span>{{ $payout['proof_is_pdf'] ? 'Lihat Bukti Transfer (PDF)' : 'Lihat Bukti Transfer' }}</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </section>
                            @endif

                            @if (! empty($reports))
                                <section class="bg-white rounded-2xl border border-rose-300 shadow-2xs p-5 space-y-3 text-xs">
                                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-stone-100">
                                        <h2 class="text-sm font-bold font-heading text-slate-dark">Laporan Sengketa Pesanan Ini</h2>
                                        <span class="px-2 py-0.5 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text text-[10px] font-bold">
                                            {{ count($reports) }}
                                        </span>
                                    </div>
                                    <div class="space-y-2.5">
                                        @foreach ($reports as $rep)
                                            <div class="p-3 rounded-xl bg-bg-light border border-stone-100 space-y-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-mono font-bold text-slate-dark">#{{ $rep['report_code'] }}</span>
                                                    <span class="px-2 py-0.5 rounded bg-white border border-stone-200 text-[10px] font-bold">{{ $rep['status_label'] }}</span>
                                                </div>
                                                <p class="font-semibold text-slate-dark">{{ $rep['reason'] }}</p>
                                                <span class="text-[11px] text-slate-muted block">
                                                    Pelapor: {{ $rep['reporter_name'] }} &bull; {{ $rep['created_at_label'] }}
                                                </span>
                                                <a href="{{ $rep['admin_reports_url'] }}"
                                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-800 hover:underline pt-0.5">
                                                    <span>Tinjau di Laporan Sengketa</span>
                                                    <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                                                </a>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            @if ($orderDetail['review'])
                                <section class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 space-y-2 text-xs">
                                    <h2 class="text-sm font-bold font-heading text-slate-dark pb-2 border-b border-stone-100">Ulasan Client</h2>
                                    <p class="font-bold text-amber-800">Rating: {{ $orderDetail['review']['rating'] }}/5</p>
                                    @if ($orderDetail['review']['comment'] !== '')
                                        <p class="text-slate-body italic">"{{ $orderDetail['review']['comment'] }}"</p>
                                    @endif
                                    @if ($orderDetail['review']['tip_amount'] > 0)
                                        <p class="text-emerald-800 font-bold tabular-nums">Tip: Rp {{ number_format($orderDetail['review']['tip_amount'], 0, ',', '.') }}</p>
                                    @endif
                                </section>
                            @endif
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    @if ($orderDetail['can_cancel'])
        <div id="cancelOrderModal" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title"
            class="fixed inset-0 z-50 {{ $openCancelModal ? '' : 'hidden' }} flex items-center justify-center bg-slate-dark/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-stone-100">
                    <h3 id="cancel-modal-title" class="text-base font-bold font-heading text-slate-dark">
                        Batalkan Pesanan #{{ $orderDetail['order_number'] }}
                    </h3>
                    <button type="button" data-close-modal="cancelOrderModal" aria-label="Tutup dialog"
                        class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ $orderDetail['cancel_url'] }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-body leading-relaxed">
                        @if ($orderDetail['paid_total'] > 0)
                            Pesanan ini memiliki dana Escrow lunas sebesar <strong>Rp {{ number_format($orderDetail['paid_total'], 0, ',', '.') }}</strong>. Setelah dibatalkan, pesanan otomatis masuk antrean <strong>Refund Manual</strong> untuk ditransfer balik ke Client.
                        @else
                            Pesanan ini belum memiliki pembayaran lunas. Seluruh tagihan belum dibayar akan dibatalkan dan slot paket dikembalikan.
                        @endif
                    </p>

                    <div>
                        <label for="cancel_reason" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                            Alasan Pembatalan Administrator <span class="text-status-danger-text">*</span>
                        </label>
                        <textarea id="cancel_reason" name="cancel_reason" rows="4" required minlength="10" maxlength="1000"
                            placeholder="Contoh: Artist melewati batas deadline dan tidak merespons mediasi dalam 2x24 jam."
                            class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">{{ old('cancel_reason') }}</textarea>
                        @error('cancel_reason')
                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-stone-100">
                        <button type="button" data-close-modal="cancelOrderModal" class="btn-secondary min-h-11 sm:min-h-10 text-xs cursor-pointer">
                            Tutup
                        </button>
                        <button type="submit"
                            class="cursor-pointer min-h-11 sm:min-h-10 px-4 py-2 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border text-xs font-bold font-heading text-status-danger-text transition">
                            Konfirmasi Batalkan Pesanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($orderDetail['can_refund'])
        <div id="refundOrderModal" role="dialog" aria-modal="true" aria-labelledby="refund-modal-title"
            class="fixed inset-0 z-50 {{ $openRefundModal ? '' : 'hidden' }} flex items-center justify-center bg-slate-dark/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-stone-100">
                    <h3 id="refund-modal-title" class="text-base font-bold font-heading text-slate-dark">
                        Proses Refund Manual #{{ $orderDetail['order_number'] }}
                    </h3>
                    <button type="button" data-close-modal="refundOrderModal" aria-label="Tutup dialog"
                        class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form method="POST" action="{{ $orderDetail['refund_url'] }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="p-3.5 rounded-xl bg-pastel-50 border border-pastel-300 text-xs space-y-1.5">
                        <span class="text-slate-muted block">Nominal Wajib Ditransfer ke Client ({{ $orderDetail['client_name'] }})</span>
                        <strong class="text-lg font-black font-heading text-slate-dark tabular-nums block">
                            Rp {{ number_format($orderDetail['refundable_amount'], 0, ',', '.') }}
                        </strong>
                        <p class="text-slate-dark pt-1 border-t border-pastel-300/70">
                            Tujuan: <strong>{{ $orderDetail['refund_bank_name'] }}</strong> &bull;
                            <strong class="font-mono">{{ $orderDetail['refund_account_number'] }}</strong> &bull;
                            a.n <strong>{{ $orderDetail['refund_account_holder'] }}</strong>
                        </p>
                    </div>

                    <div>
                        <label for="refund_proof" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                            Bukti Transfer Pengembalian Dana <span class="text-status-danger-text">*</span>
                        </label>
                        <input type="file" id="refund_proof" name="refund_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                            class="w-full text-xs text-slate-body file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-pastel-300 file:bg-pastel-100 file:text-slate-dark file:font-bold file:font-heading file:cursor-pointer border border-stone-200 rounded-xl p-1.5 bg-bg-light">
                        <p class="mt-1 text-[11px] text-slate-muted">Format JPG, JPEG, PNG, WEBP, atau PDF (Maks. 5 MB).</p>
                        @error('refund_proof')
                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="refund_notes" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                            Catatan &amp; Referensi Transfer <span class="text-status-danger-text">*</span>
                        </label>
                        <textarea id="refund_notes" name="refund_notes" rows="3" required minlength="5" maxlength="1000"
                            placeholder="Contoh: Transfer refund via BCA No. Ref 99881122 ke rekening Client."
                            class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-bg-light rounded-xl border border-stone-200 text-slate-dark focus:outline-none focus:border-pastel-400 focus:ring-2 focus:ring-pastel-200">{{ old('refund_notes') }}</textarea>
                        @error('refund_notes')
                            <p class="mt-1 text-xs text-status-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-stone-100">
                        <button type="button" data-close-modal="refundOrderModal" class="btn-secondary min-h-11 sm:min-h-10 text-xs cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary min-h-11 sm:min-h-10 px-5 text-xs cursor-pointer">
                            Simpan Bukti &amp; Selesaikan Refund
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            function openModal(id) {
                var el = document.getElementById(id);
                if (el) el.classList.remove('hidden');
            }

            function closeModal(id) {
                var el = document.getElementById(id);
                if (el) el.classList.add('hidden');
            }

            var cancelBtn = document.getElementById('open-cancel-order-modal');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', function () {
                    openModal('cancelOrderModal');
                });
            }

            var refundBtn = document.getElementById('open-refund-order-modal');
            if (refundBtn) {
                refundBtn.addEventListener('click', function () {
                    openModal('refundOrderModal');
                });
            }

            document.addEventListener('click', function (event) {
                var closeTrigger = event.target.closest('[data-close-modal]');
                if (closeTrigger) {
                    closeModal(closeTrigger.getAttribute('data-close-modal'));
                    return;
                }

                if (event.target.id === 'cancelOrderModal' || event.target.id === 'refundOrderModal') {
                    closeModal(event.target.id);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeModal('cancelOrderModal');
                    closeModal('refundOrderModal');
                }
            });
        })();
    </script>
@endsection
