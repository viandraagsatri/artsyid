@extends('layouts.app', ['title' => 'Kwitansi ' . $receipt['invoice_number'] . ' - Artsy ID'])

@section('content')
    <div class="relative flex h-dvh overflow-clip bg-bg-light text-slate-body font-sans print:h-auto print:overflow-visible print:bg-white">

        <div id="sidebar-backdrop"
            class="fixed inset-0 bg-slate-dark/50 backdrop-blur-xs z-20 hidden lg:hidden transition-opacity duration-200 print:hidden">
        </div>

        <div id="sidebar-drawer"
            class="fixed inset-y-0 left-0 z-30 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0 print:hidden">
            @include('layouts.sidebar')
        </div>

        <div class="flex-1 flex flex-col h-dvh overflow-clip min-w-0 print:h-auto print:overflow-visible">
            <div class="print:hidden">
                @include('layouts.header')
            </div>

            <div id="main-scroll-container" class="flex-1 overflow-y-auto print:overflow-visible">
                <main class="p-4 sm:p-6 lg:p-8 max-w-3xl w-full mx-auto space-y-6 pb-16">
                    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
                        <a href="{{ $receipt['back_url'] }}"
                            class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-stone-200 hover:bg-stone-50 text-xs font-bold text-slate-dark font-heading transition">
                            <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                            <span>Kembali ke Tagihan</span>
                        </a>

                        <div class="flex items-center gap-2">
                            <a href="{{ $receipt['order_url'] }}"
                                class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-stone-200 hover:bg-stone-50 text-xs font-bold text-slate-dark font-heading transition">
                                <span>Detail Pesanan</span>
                            </a>
                            <button type="button" onclick="window.print()"
                                class="min-h-11 sm:min-h-9 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-xs font-bold text-slate-dark font-heading transition cursor-pointer">
                                <i class="fa-solid fa-print text-[11px]" aria-hidden="true"></i>
                                <span>Cetak / Simpan PDF</span>
                            </button>
                        </div>
                    </div>

                    <article class="bg-white rounded-2xl border border-stone-200 shadow-xs p-6 sm:p-8 space-y-6 print:border-stone-300 print:shadow-none">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-stone-200">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800 bg-pastel-100 border border-pastel-300 px-2.5 py-0.5 rounded-full">
                                    Kwitansi Pembayaran Escrow
                                </span>
                                <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark mt-2">
                                    {{ $receipt['invoice_number'] }}
                                </h1>
                                <p class="text-xs text-slate-muted mt-0.5">
                                    Jenis Tagihan: <strong class="text-slate-dark">{{ $receipt['type_label'] }}</strong> · Order #{{ $receipt['order_number'] }}
                                </p>
                            </div>

                            <div class="sm:text-right space-y-1">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-status-success-bg border border-status-success-border text-status-success-text text-xs font-bold font-heading">
                                    <i class="fa-solid fa-circle-check text-[11px]" aria-hidden="true"></i>
                                    <span>LUNAS</span>
                                </span>
                                <p class="text-[11px] text-slate-muted">{{ $receipt['paid_at_label'] }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                            <div class="p-4 rounded-xl bg-stone-50 border border-stone-200/70 space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-muted font-heading block">Dibayar Oleh (Client)</span>
                                <p class="font-bold text-slate-dark text-sm">{{ $receipt['client_name'] }}</p>
                                <p class="text-slate-muted">{{ $receipt['client_email'] }}</p>
                            </div>
                            <div class="p-4 rounded-xl bg-stone-50 border border-stone-200/70 space-y-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-muted font-heading block">Detail Pesanan &amp; Artist</span>
                                <p class="font-bold text-slate-dark text-sm">{{ $receipt['menu_title'] }}</p>
                                <p class="text-slate-muted">Artist: {{ $receipt['artist_name'] }}</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-stone-200 text-[11px] uppercase tracking-wider text-slate-muted font-heading">
                                        <th class="py-2.5 pr-3">Deskripsi Item</th>
                                        <th class="py-2.5 px-3 text-center">Jumlah</th>
                                        <th class="py-2.5 px-3 text-right">Harga</th>
                                        <th class="py-2.5 pl-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    @forelse ($receipt['items'] as $item)
                                        <tr>
                                            <td class="py-3 pr-3 font-medium text-slate-dark">{{ $item['name'] }}</td>
                                            <td class="py-3 px-3 text-center tabular-nums">{{ $item['qty'] }}</td>
                                            <td class="py-3 px-3 text-right tabular-nums">Rp {{ number_format($item['price'], 0, ',', '.') }}</td>
                                            <td class="py-3 pl-3 text-right font-bold text-slate-dark tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="py-3 pr-3 font-medium text-slate-dark">{{ $receipt['type_label'] }} - #{{ $receipt['order_number'] }}</td>
                                            <td class="py-3 px-3 text-center tabular-nums">1</td>
                                            <td class="py-3 px-3 text-right tabular-nums">Rp {{ number_format($receipt['amount'], 0, ',', '.') }}</td>
                                            <td class="py-3 pl-3 text-right font-bold text-slate-dark tabular-nums">Rp {{ number_format($receipt['amount'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="border-t-2 border-stone-200">
                                        <td colspan="3" class="pt-3 pr-3 text-right font-bold font-heading text-slate-dark text-sm">Total Dibayarkan</td>
                                        <td class="pt-3 pl-3 text-right font-black font-heading text-slate-dark text-base tabular-nums">
                                            Rp {{ number_format($receipt['amount'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="p-4 rounded-xl bg-pastel-50 border border-pastel-300 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-[10px] text-slate-muted block">Referensi Transaksi</span>
                                <strong class="text-slate-dark">{{ $receipt['payment_reference'] }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-muted block">Metode Pembayaran</span>
                                <strong class="text-slate-dark">{{ $receipt['payment_method_label'] }}</strong>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-muted block">Status Verifikasi</span>
                                <strong class="text-status-success-text">{{ $receipt['payment_status_label'] }}</strong>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-muted leading-relaxed">
                            Kwitansi ini diterbitkan secara sah oleh sistem Escrow Artsy ID sebagai bukti pembayaran bertahap yang tercatat resmi di platform.
                        </p>
                    </article>
                </main>
            </div>
        </div>
    </div>
@endsection
