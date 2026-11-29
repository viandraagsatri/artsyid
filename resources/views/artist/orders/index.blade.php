@extends('layouts.app')

@section('content')
    <div class="flex h-screen overflow-hidden bg-bg-light text-slate-body font-sans">

        <div id="sidebar-backdrop"
            class="fixed inset-0 bg-slate-dark/50 backdrop-blur-xs z-20 hidden lg:hidden transition-opacity duration-200">
        </div>

        <div id="sidebar-drawer"
            class="fixed inset-y-0 left-0 z-30 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0">
            @include('layouts.sidebar')
        </div>

        <div class="flex-1 flex flex-col h-screen overflow-y-auto min-w-0">
            @include('layouts.header')
            <main class="p-4 sm:p-6 lg:p-8 space-y-8 max-w-7xl w-full mx-auto">
                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-6">
                    <h2 class="text-xl font-bold font-heading text-slate-dark">Pesanan Masuk</h2>
                    <p class="text-xs text-slate-muted mt-1">Tinjau request komisi custom (terima/tolak), dan pantau daftar pesanan yang sedang berjalan.</p>
                </div>
                
                <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-filter="pending" class="rounded-xl border border-slate-dark bg-slate-dark px-3.5 py-2.5 text-xs font-bold text-white sm:text-sm">
                            Perlu Konfirmasi ({{ $pendingCount }})
                        </button>
                        <button type="button" data-filter="progress" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-muted sm:text-sm">
                            Sedang Dikerjakan ({{ $progressCount }})
                        </button>
                        <button type="button" data-filter="payment" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-muted sm:text-sm">
                            Menunggu Pelunasan ({{ $paymentCount }})
                        </button>
                        <button type="button" data-filter="completed" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-slate-muted sm:text-sm">
                            Selesai ({{ $completedCount }})
                        </button>
                    </div>

                    <input 
                        type="text" 
                        placeholder="Cari client atau nomor pesanan..." aria-label="Cari client atau nomor pesanan" 
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-dark outline-none placeholder:text-slate-400 focus:border-amber-400 sm:w-64 sm:text-sm"
                    />
                </div>
                
                @forelse ($orders as $order)
                    <div class="bg-white rounded-2xl border p-5">
                        <h3 class="font-bold text-slate-dark">{{ $order->client?->name ?? 'Client' }}</h3>
                        <p class="text-xs text-slate-muted">Nomor: {{ $order->order_number }}</p>
                        <h4 class="mt-4 font-bold">{{ $order->commissionMenu?->title ?? 'Paket Komisi' }}</h4>
                        <p class="text-sm">{{ $order->concept_description }}</p>
                        <p class="mt-3 font-bold">Total: Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                        <p class="text-xs">DP: Rp {{ number_format($order->dp_amount, 0, ',', '.') }}</p>

                        @foreach ($order->addons as $addon)
                            <span class="text-xs">{{ $addon->title }} ({{ $addon->qty }}x)</span>
                        @endforeach
                    </div>

                @empty
                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-8 text-center space-y-3">
                        <div class="w-12 h-12 rounded-full bg-pastel-100 text-amber-700 flex items-center justify-center mx-auto text-xl">
                            <i class="fa-solid fa-inbox"></i>
                        </div>
                        <h4 class="font-heading font-bold text-sm text-slate-dark">Belum ada pesanan yang masuk</h4>
                        <p class="text-xs text-slate-muted max-w-sm mx-auto">
                            Pesanan akan muncul di sini setelah ada request komisi yang masuk dari client.
                        </p>
                    </div>
                @endforelse

                <div id="emptyOrders"
                    class="hidden min-h-[45vh] w-full flex-col items-center justify-center px-4 text-center">
                    <h2 class="text-3xl sm:text-4xl font-extrabold font-heading text-slate-dark tracking-tight">Belum ada pesanan yang cocok</h2>
                    <p class="mt-4 text-base sm:text-xl text-slate-muted leading-relaxed">Ubah kata kunci pencarian atau pilih kategori pesanan lainnya.</p>
                </div>
            </main>
        </div>
    </div>
@endsection