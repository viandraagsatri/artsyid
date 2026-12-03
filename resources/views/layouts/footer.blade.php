<footer class="bg-stone-100 border-t border-stone-200 text-slate-body pt-12 pb-8" data-purpose="site-footer">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-10 border-b border-stone-200">
            <div class="lg:col-span-2 flex flex-col gap-3">
                <a class="flex items-center gap-2.5 group w-fit" href="{{ route('home') }}">
                    <img src="{{ asset('images/logo-artsy.png') }}" alt="Artsy ID Logo"
                        class="h-10 w-auto object-contain transition-transform group-hover:scale-105" />
                    <span
                        class="text-xl font-extrabold font-heading text-slate-dark tracking-tight leading-none">Artsy<span
                            class="text-amber-500">.ID</span></span>
                </a>
                <p class="text-xs text-slate-muted max-w-sm leading-relaxed">
                    Marketplace komisi seni digital di Indonesia dengan pembayaran bertahap lewat rekening Escrow dan pratinjau ber-watermark di setiap tahap pengerjaan.
                </p>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-dark mb-3.5 font-heading">Eksplorasi</h4>
                <ul class="space-y-2.5 text-xs text-slate-muted font-sans">
                    <li><a class="hover:text-slate-dark hover:underline transition" href="{{ route('katalog') }}">Katalog Komisi</a></li>
                    <li><a class="hover:text-slate-dark hover:underline transition" href="/#kategori">Kategori Seni</a></li>
                    <li><a class="hover:text-slate-dark hover:underline transition" href="/#katalog">Layanan Terbaru</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-dark mb-3.5 font-heading">Untuk Artist</h4>
                <ul class="space-y-2.5 text-xs text-slate-muted font-sans">
                    <li>
                        @auth
                            @if (auth()->user()->role === 'user')
                                <a class="hover:text-slate-dark hover:underline transition" href="{{ route('register.artist') }}">Daftar Jadi Artist</a>
                            @else
                                <a class="hover:text-slate-dark hover:underline transition" href="{{ route('dashboard') }}">Buka Dashboard</a>
                            @endif
                        @else
                            <a class="hover:text-slate-dark hover:underline transition" href="{{ route('register') }}">Daftar Jadi Artist</a>
                        @endauth
                    </li>
                    <li><a class="hover:text-slate-dark hover:underline transition" href="/#cara-kerja">Cara Kerja</a></li>
                    <li><a class="hover:text-slate-dark hover:underline transition" href="/#keunggulan">Keunggulan</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-dark mb-3.5 font-heading">Bantuan</h4>
                <ul class="space-y-2.5 text-xs text-slate-muted font-sans">
                    <li><a class="hover:text-slate-dark hover:underline transition" href="/#cara-kerja">Sistem Escrow</a></li>
                    <li><a class="hover:text-slate-dark hover:underline transition" href="/#faq">Pertanyaan Umum</a></li>
                    <li>
                        @auth
                            <a class="hover:text-slate-dark hover:underline transition" href="{{ route('dashboard') }}">Dashboard Akun</a>
                        @else
                            <a class="hover:text-slate-dark hover:underline transition" href="{{ route('login') }}">Masuk ke Akun</a>
                        @endauth
                    </li>
                </ul>
            </div>
        </div>

        <div class="pt-6 text-xs text-slate-muted">
            <p>© {{ date('Y') }} Artsy ID. Platform komisi seni digital Indonesia.</p>
        </div>
    </div>
</footer>
