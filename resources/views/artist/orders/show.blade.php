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
                        <a href="{{ $orderDetail['index_url'] }}"
                            class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-stone-200 hover:bg-stone-50 text-xs font-bold text-slate-dark font-heading transition">
                            <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                            <span>Kembali ke Pesanan Masuk</span>
                        </a>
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
                                @if ($orderDetail['can_review'])
                                    <button type="button" id="open-accept-modal-btn"
                                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-xs transition cursor-pointer">
                                        <i class="fa-solid fa-check text-xs" aria-hidden="true"></i>
                                        <span>Terima Pesanan</span>
                                    </button>
                                    <button type="button" id="open-reject-modal-btn"
                                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-status-danger-bg hover:bg-rose-100 border border-status-danger-border text-xs font-bold font-heading text-status-danger-text transition cursor-pointer">
                                        <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                                        <span>Tolak Pesanan</span>
                                    </button>
                                @endif

                                @if ($orderDetail['show_tracker_cta'])
                                    <a href="{{ $orderDetail['tracker_url'] }}"
                                        class="min-h-11 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold font-heading text-slate-dark shadow-xs transition">
                                        <i class="fa-solid fa-stamp text-xs" aria-hidden="true"></i>
                                        <span>Kelola Progres</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if ($orderDetail['rejection_reason'])
                            <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger-text">
                                <strong>Alasan Penolakan Anda:</strong> {{ $orderDetail['rejection_reason'] }}
                            </div>
                        @endif

                        @if ($orderDetail['admin_cancel_reason'])
                            <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger-text">
                                <strong>Dibatalkan Administrator{{ $orderDetail['cancelled_at_label'] ? ' (' . $orderDetail['cancelled_at_label'] . ')' : '' }}:</strong>
                                {{ $orderDetail['admin_cancel_reason'] }}
                            </div>
                        @endif

                        @if ($orderDetail['status'] === 'refunded' && $orderDetail['refund_amount'] > 0)
                            <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-950">
                                <strong>Dana Escrow Dikembalikan ke Client:</strong>
                                Rp {{ number_format($orderDetail['refund_amount'], 0, ',', '.') }} pada {{ $orderDetail['refunded_at_label'] ?? '-' }}.
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-8 space-y-6">
                            <!-- Detail Brief & Spesifikasi Client -->
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-stone-100">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                            {{ $orderDetail['category_name'] }}
                                        </span>
                                        <h2 class="text-base sm:text-lg font-bold font-heading text-slate-dark mt-2">
                                            {{ $orderDetail['menu_title'] }}
                                        </h2>
                                    </div>

                                    <div class="flex items-center gap-2.5 shrink-0">
                                        @if ($orderDetail['client_avatar_url'])
                                            <img src="{{ $orderDetail['client_avatar_url'] }}" alt="{{ $orderDetail['client_name'] }}" class="w-9 h-9 rounded-full object-cover border border-pastel-300">
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-pastel-200 text-slate-dark font-bold text-xs flex items-center justify-center font-heading">
                                                {{ $orderDetail['client_initial'] }}
                                            </div>
                                        @endif
                                        <div>
                                            <span class="text-[10px] text-slate-muted block">Client Pemesan</span>
                                            <strong class="text-xs font-heading text-slate-dark">{{ $orderDetail['client_name'] }}</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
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
                                        <span class="text-[10px] text-slate-muted block">Estimasi Pengerjaan</span>
                                        <strong class="text-slate-dark font-heading">{{ $orderDetail['estimated_days'] }} Hari</strong>
                                    </div>
                                    <div class="p-3 rounded-xl bg-stone-50 border border-stone-200/70 col-span-2 sm:col-span-1">
                                        <span class="text-[10px] text-slate-muted block">Kuota Revisi</span>
                                        <strong class="text-slate-dark font-heading">{{ $orderDetail['max_revision'] }}x Total</strong>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-muted font-heading mb-2">Deskripsi Konsep Client</h3>
                                    <p class="text-xs sm:text-sm text-slate-body leading-relaxed whitespace-pre-line bg-stone-50 p-4 rounded-xl border border-stone-200/70">{{ $orderDetail['concept_description'] }}</p>
                                </div>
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
                                        Client tidak melampirkan gambar referensi pada pesanan ini.
                                    </p>
                                @endif
                            </section>

                            <!-- Linimasa Progres 4 Tahap -->
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h2 class="text-base font-bold font-heading text-slate-dark">Linimasa Progres 4 Tahap</h2>
                                        <p class="text-xs text-slate-muted mt-0.5">Unggah dan kelola draf setiap tahap melalui halaman Progres Pengerjaan setelah DP client terverifikasi.</p>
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
                                                            class="w-full h-40 object-cover">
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
                                            @endif

                                            @if ($track['notes'])
                                                <p class="text-[11px] text-slate-body bg-white p-2.5 rounded-xl border border-stone-200/70">{{ $track['notes'] }}</p>
                                            @endif

                                            @if (count($track['revisions']) > 0)
                                                <div class="space-y-1.5 pt-2 border-t border-stone-200/70">
                                                    <span class="text-[10px] font-bold uppercase text-slate-muted block">Catatan Revisi Client</span>
                                                    @foreach ($track['revisions'] as $rev)
                                                        <div class="p-2 rounded-lg bg-white border border-stone-200 text-[11px] text-slate-dark">
                                                            {{ $rev['notes'] }}
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </section>

                            @if (count($dynamicInvoices) > 0)
                                <section id="dynamic-invoices-section" class="scroll-mt-6 bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h2 class="text-base font-bold font-heading text-slate-dark">Pengajuan Add-on Dinamis ({{ count($dynamicInvoices) }})</h2>
                                        @if ($orderDetail['show_tracker_cta'])
                                            <a href="{{ $orderDetail['tracker_url'] }}" class="text-xs font-bold font-heading text-amber-800 hover:text-slate-dark underline">Kelola Progres</a>
                                        @endif
                                    </div>
                                    <div class="space-y-2">
                                        @foreach ($dynamicInvoices as $dyn)
                                            <div class="p-3 rounded-xl border border-stone-200 bg-stone-50/70 flex items-center justify-between gap-3 text-xs">
                                                <div>
                                                    <strong class="text-slate-dark">{{ $dyn['title'] }}</strong>
                                                    <span class="text-[11px] text-slate-muted block">{{ $dyn['invoice_number'] }} · {{ $dyn['status_label'] }}</span>
                                                </div>
                                                <strong class="text-slate-dark font-heading tabular-nums shrink-0">Rp {{ number_format($dyn['amount'], 0, ',', '.') }}</strong>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            <!-- Diskusi Pesanan (Chat) -->
                            <section id="order-chat" class="scroll-mt-6 bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <div class="pb-3 border-b border-stone-100">
                                    <h2 class="text-base font-bold font-heading text-slate-dark">Diskusi Pesanan dengan Client</h2>
                                    <p class="text-xs text-slate-muted mt-0.5">Gunakan ruang chat ini untuk konfirmasi konsep atau negosiasi add-on secara tercatat.</p>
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
                                            <label for="artist_chat_message" class="sr-only">Tulis pesan ke client</label>
                                            <textarea id="artist_chat_message" name="message" rows="2" maxlength="2000"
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

                        <!-- Sidebar Kanan: Rincian Harga & Riwayat Tagihan -->
                        <aside class="lg:col-span-4 space-y-6">
                            <section class="bg-white rounded-2xl border border-stone-200/90 shadow-xs p-5 sm:p-6 space-y-4">
                                <h2 class="text-base font-bold font-heading text-slate-dark pb-3 border-b border-stone-100">Rincian Harga Komisi</h2>

                                @if (count($addons) > 0)
                                    <div class="space-y-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-muted font-heading block">Add-ons Dipilih Client</span>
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
                                        <span>Harga Dasar Paket</span>
                                        <span class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['base_amount'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-muted">
                                        <span>Total Add-ons</span>
                                        <span class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['addons_amount'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-muted">
                                        <span>Biaya Admin</span>
                                        <span class="font-semibold text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['total_amount'] * 0.10, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between pt-2 border-t border-dashed border-stone-200 text-xs">
                                        <span class="font-normal text-slate-dark">Total Tagihan</span>
                                        <span class="font-normal text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['total_amount'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-bold font-heading text-slate-dark">Total Komisi</span>
                                        <span class="font-black font-heading text-slate-dark tabular-nums">Rp {{ number_format($orderDetail['total_amount'] - ($orderDetail['total_amount'] * 0.10), 0, ',', '.') }}</span>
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
                                        Invoice DP {{ $orderDetail['dp_percentage'] }}% otomatis diterbitkan ke client setelah Anda menerima pesanan ini.
                                    </p>
                                @endif
                            </section>

                            @if (!empty($orderDetail['review']))
                                <section class="bg-white rounded-2xl border border-emerald-200/90 shadow-xs p-5 sm:p-6 space-y-3">
                                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                                        <h2 class="text-base font-bold font-heading text-slate-dark">Ulasan &amp; Rating Client</h2>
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
                        </aside>
                    </div>
                </main>
            </div>
        </div>
    </div>

    @if ($orderDetail['can_review'])
        <!-- Modal Terima Pesanan -->
        <div id="accept-order-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="accept-modal-title">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-lg max-w-md w-full p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-pastel-100 border border-pastel-300 text-amber-800 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 id="accept-modal-title" class="text-base font-bold font-heading text-slate-dark">Terima Permintaan Komisi Ini?</h3>
                        <p class="text-xs text-slate-body mt-1 leading-relaxed">
                            Status pesanan <strong>#{{ $orderDetail['order_number'] }}</strong> akan berubah menjadi <strong>Menunggu Pembayaran DP</strong> dan sistem langsung menerbitkan tagihan <strong>DP {{ $orderDetail['dp_percentage'] }}%</strong> (<strong>Rp {{ number_format($orderDetail['dp_amount'], 0, ',', '.') }}</strong>) ke client.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                    <button type="button" id="close-accept-modal-btn"
                        class="min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body cursor-pointer">
                        Batal
                    </button>

                    <form action="{{ $orderDetail['accept_url'] }}" method="POST" id="accept-order-form">
                        @csrf
                        <button type="submit" id="submit-accept-btn"
                            class="min-h-11 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <span id="submit-accept-btn-label">Ya, Terima &amp; Terbitkan DP</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Tolak Pesanan -->
        <div id="reject-order-modal" data-auto-open="{{ $errors->has('rejection_reason') ? '1' : '0' }}"
            class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-dark/50 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="reject-modal-title">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-lg max-w-md w-full p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-status-danger-bg text-status-danger-text flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 id="reject-modal-title" class="text-base font-bold font-heading text-slate-dark">Tolak Permintaan Komisi?</h3>
                        <p class="text-xs text-slate-body mt-1 leading-relaxed">
                            Pesanan <strong>#{{ $orderDetail['order_number'] }}</strong> akan ditandai ditolak dan slot paket komisi Anda akan dikembalikan (+1).
                        </p>
                    </div>
                </div>

                <form action="{{ $orderDetail['reject_url'] }}" method="POST" id="reject-order-form" class="space-y-4">
                    @csrf
                    <div>
                        <label for="rejection_reason" class="block text-xs font-bold font-heading text-slate-dark mb-1.5">
                            Alasan Penolakan <span class="text-status-danger-text">*</span>
                        </label>
                        <textarea id="rejection_reason" name="rejection_reason" rows="4" minlength="10" maxlength="1000" required
                            placeholder="Jelaskan alasan penolakan minimal 10 karakter agar client memahami pertimbangan Anda..."
                            class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-xs text-slate-dark placeholder:text-slate-400 focus:border-pastel-400 focus:outline-none focus:ring-2 focus:ring-pastel-200">{{ old('rejection_reason') }}</textarea>
                        @error('rejection_reason')
                            <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                        <button type="button" id="close-reject-modal-btn"
                            class="min-h-11 px-4 py-2 rounded-xl border border-stone-200 bg-white hover:bg-stone-50 text-xs font-bold font-heading text-slate-body cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" id="submit-reject-btn"
                            class="min-h-11 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold font-heading cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <span id="submit-reject-btn-label">Konfirmasi Tolak Pesanan</span>
                        </button>
                    </div>
                </form>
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
            <p class="text-[11px] text-slate-muted text-center">Pratinjau ber-watermark sesuai tampilan yang diterima client pada tahap ini.</p>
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

            const acceptOpenBtn = document.getElementById('open-accept-modal-btn');
            const acceptCloseBtn = document.getElementById('close-accept-modal-btn');
            const acceptModal = document.getElementById('accept-order-modal');
            const acceptForm = document.getElementById('accept-order-form');
            const acceptSubmitBtn = document.getElementById('submit-accept-btn');
            const acceptSubmitLabel = document.getElementById('submit-accept-btn-label');

            const rejectOpenBtn = document.getElementById('open-reject-modal-btn');
            const rejectCloseBtn = document.getElementById('close-reject-modal-btn');
            const rejectModal = document.getElementById('reject-order-modal');
            const rejectTextarea = document.getElementById('rejection_reason');
            const rejectForm = document.getElementById('reject-order-form');
            const rejectSubmitBtn = document.getElementById('submit-reject-btn');
            const rejectSubmitLabel = document.getElementById('submit-reject-btn-label');

            const previewModal = document.getElementById('preview-lightbox-modal');
            const previewImg = document.getElementById('preview-lightbox-img');
            const previewTitle = document.getElementById('preview-lightbox-title');
            const closePreviewBtn = document.getElementById('close-preview-lightbox-btn');

            const defaultAcceptLabel = acceptSubmitLabel ? acceptSubmitLabel.textContent : '';
            const defaultRejectLabel = rejectSubmitLabel ? rejectSubmitLabel.textContent : '';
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

            function closeModal(modalEl, fallbackBtn) {
                if (!modalEl) return;
                modalEl.classList.add('hidden');
                modalEl.classList.remove('flex');
                if (activeModal === modalEl) {
                    activeModal = null;
                }
                if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                    lastFocusedElement.focus();
                } else if (fallbackBtn && typeof fallbackBtn.focus === 'function') {
                    fallbackBtn.focus();
                }
            }

            if (acceptOpenBtn && acceptModal) {
                acceptOpenBtn.addEventListener('click', function () {
                    openModal(acceptModal, acceptCloseBtn);
                });
            }
            if (acceptCloseBtn && acceptModal) {
                acceptCloseBtn.addEventListener('click', function () {
                    closeModal(acceptModal, acceptOpenBtn);
                });
            }
            if (acceptModal) {
                acceptModal.addEventListener('click', function (e) {
                    if (e.target === acceptModal) {
                        closeModal(acceptModal, acceptOpenBtn);
                    }
                });
            }

            if (rejectOpenBtn && rejectModal) {
                rejectOpenBtn.addEventListener('click', function () {
                    openModal(rejectModal, rejectTextarea || rejectCloseBtn);
                });
            }
            if (rejectCloseBtn && rejectModal) {
                rejectCloseBtn.addEventListener('click', function () {
                    closeModal(rejectModal, rejectOpenBtn);
                });
            }
            if (rejectModal) {
                rejectModal.addEventListener('click', function (e) {
                    if (e.target === rejectModal) {
                        closeModal(rejectModal, rejectOpenBtn);
                    }
                });
                if (rejectModal.getAttribute('data-auto-open') === '1') {
                    openModal(rejectModal, rejectTextarea || rejectCloseBtn);
                }
            }

            document.querySelectorAll('.js-open-preview-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!previewModal || !previewImg) return;
                    previewImg.src = btn.getAttribute('data-preview-src') || '';
                    if (previewTitle) previewTitle.textContent = btn.getAttribute('data-preview-title') || 'Pratinjau Ber-Watermark';
                    openModal(previewModal, closePreviewBtn);
                });
            });
            if (closePreviewBtn && previewModal) {
                closePreviewBtn.addEventListener('click', function () {
                    closeModal(previewModal, null);
                });
                previewModal.addEventListener('click', function (e) {
                    if (e.target === previewModal) {
                        closeModal(previewModal, null);
                    }
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && activeModal) {
                    const fallback = activeModal === acceptModal
                        ? acceptOpenBtn
                        : (activeModal === rejectModal ? rejectOpenBtn : null);
                    closeModal(activeModal, fallback);
                }
            });

            function lockFormSubmit(formEl, btnEl, labelEl, busyText) {
                if (!formEl || !btnEl) return;
                formEl.addEventListener('submit', function (e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    btnEl.disabled = true;
                    if (labelEl) {
                        labelEl.textContent = busyText;
                    }
                });
            }

            lockFormSubmit(acceptForm, acceptSubmitBtn, acceptSubmitLabel, 'Memproses...');
            lockFormSubmit(rejectForm, rejectSubmitBtn, rejectSubmitLabel, 'Memproses...');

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

            window.addEventListener('pageshow', function () {
                isSubmitting = false;
                if (acceptSubmitBtn) acceptSubmitBtn.disabled = false;
                if (acceptSubmitLabel) acceptSubmitLabel.textContent = defaultAcceptLabel;
                if (rejectSubmitBtn) rejectSubmitBtn.disabled = false;
                if (rejectSubmitLabel) rejectSubmitLabel.textContent = defaultRejectLabel;
            });
        });
    </script>
@endsection
