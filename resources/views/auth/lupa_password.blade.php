@extends('layouts.app', ['title' => 'Lupa Password - Artsy ID'])

@section('content')
<div class="body relative flex bg-background min-h-screen w-full justify-center items-center overflow-hidden p-4">
    <div class="w-100 h-100 bg-pink-500 absolute -top-50 -right-50 rounded-full blur-3xl opacity-10"></div>
    <div class="w-100 h-100 bg-pink-500 absolute -bottom-50 -left-50 rounded-full blur-3xl opacity-10"></div>

    <div class="flex bg-card w-full max-w-md h-fit justify-center items-center flex-col p-6 sm:p-10 rounded-4xl gap-8 shadow-md relative z-10">
        @if (session('success'))
            <div role="status" class="w-full px-4 py-3 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-medium text-center">
                {{ session('success') }}
            </div>
        @endif

        @if (! $isVerified)
            <div id="form-verifikasi" class="flex flex-col w-full gap-6">
                <div class="flex flex-col gap-2 justify-center items-center mb-2">
                    <h1 class="text-teks font-semibold text-xl">Lupa Password</h1>
                    <p class="text-sm text-center font-medium teks-isi opacity-70">
                        Masukkan email dan kirim permintaan kode verifikasi.
                    </p>
                </div>

                <div class="flex flex-col gap-5">
                    <form action="{{ route('lupa-password.send-code') }}" method="POST" class="flex flex-col gap-1.5">
                        @csrf
                        <div class="flex flex-col sm:flex-row gap-3 w-full">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                    <i class="fa-solid fa-envelope text-base text-teks" aria-hidden="true"></i>
                                </div>
                                <input type="email" id="reset-email" name="email" value="{{ old('email', $resetEmail) }}" required autocomplete="email"
                                    class="w-full pl-11 pr-3 bg-amber-50 py-3 rounded-2xl border border-teks focus:outline-none focus:border-teks placeholder:font-heading placeholder:text-sm placeholder:text-teks placeholder:opacity-50 placeholder:font-medium"
                                    placeholder="Masukkan email terdaftar">
                            </div>

                            <button type="submit" class="btn-primary shrink-0 cursor-pointer">
                                Kirim Kode
                            </button>
                        </div>
                        @error('email')
                            <p class="text-xs text-red-600 pl-2">{{ $message }}</p>
                        @enderror
                    </form>

                    <form action="{{ route('lupa-password.verify-code') }}" method="POST" class="flex flex-col gap-5">
                        @csrf
                        <input type="hidden" name="email" id="verify-email" value="{{ old('email', $resetEmail) }}">

                        <div>
                            <div class="relative w-full">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                    <i class="fa-solid fa-shield-halved text-base text-teks" aria-hidden="true"></i>
                                </div>
                                <input type="text" name="code" value="{{ old('code') }}" required inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                                    class="w-full pl-11 pr-3 bg-amber-50 py-3 rounded-2xl border border-teks focus:outline-none focus:border-teks placeholder:font-heading placeholder:text-sm placeholder:text-teks placeholder:opacity-50 placeholder:font-medium tracking-widest"
                                    placeholder="Masukkan 6 digit kode dari email">
                            </div>
                            @error('code')
                                <p class="text-xs text-red-600 mt-1.5 pl-2">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="btn-primary mt-2 cursor-pointer">Verifikasi Kode</button>

                        <div class="flex w-full gap-1 justify-center mt-1">
                            <a href="{{ route('login') }}" class="text-sm font-medium teks-isi hover:text-teks transition-colors">Kembali ke Login</a>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div id="form-reset-password" class="flex flex-col w-full gap-6">
                <div class="flex flex-col gap-2 justify-center items-center mb-2">
                    <h1 class="text-teks font-semibold text-xl">Buat Password Baru</h1>
                    <p class="text-sm text-center font-medium teks-isi opacity-70">
                        Atur ulang password baru untuk akun<br><strong class="text-teks">{{ $resetEmail }}</strong>
                    </p>
                </div>

                <form action="{{ route('lupa-password.reset') }}" method="POST" class="flex flex-col gap-5">
                    @csrf
                    <div class="flex flex-col gap-5">
                        <div>
                            <div class="relative w-full">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                    <i class="fa-solid fa-lock text-base text-teks" aria-hidden="true"></i>
                                </div>
                                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                                    class="w-full pl-11 pr-12 bg-amber-50 py-3 rounded-2xl border border-teks focus:outline-none focus:border-teks placeholder:font-heading placeholder:text-sm placeholder:text-teks placeholder:opacity-50 placeholder:font-medium"
                                    placeholder="Password baru (min. 8 karakter)">
                                <button type="button" data-toggle="password" aria-label="Tampilkan password baru"
                                    class="absolute inset-y-0 right-4 flex items-center pl-2 cursor-pointer">
                                    <i class="fa-solid fa-eye text-base text-teks" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="text-xs text-red-600 mt-1.5 pl-2">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                <i class="fa-solid fa-lock text-base text-teks" aria-hidden="true"></i>
                            </div>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                                class="w-full pl-11 pr-12 bg-amber-50 py-3 rounded-2xl border border-teks focus:outline-none focus:border-teks placeholder:font-heading placeholder:text-sm placeholder:text-teks placeholder:opacity-50 placeholder:font-medium"
                                placeholder="Konfirmasi password baru">
                            <button type="button" data-toggle="password_confirmation" aria-label="Tampilkan konfirmasi password baru"
                                class="absolute inset-y-0 right-4 flex items-center pl-2 cursor-pointer">
                                <i class="fa-solid fa-eye text-base text-teks" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary mt-2 cursor-pointer">Simpan Password</button>

                    <div class="flex flex-wrap items-center justify-center gap-4 text-sm font-medium mt-1">
                        <a href="{{ route('lupa-password', ['ulang' => 1]) }}" class="teks-isi hover:text-teks transition-colors">Ganti email / ulangi</a>
                        <span class="text-teks/40">|</span>
                        <a href="{{ route('login') }}" class="teks-isi hover:text-teks transition-colors">Kembali ke Login</a>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>

<script>
    const resetEmailInput = document.getElementById('reset-email');
    const verifyEmailInput = document.getElementById('verify-email');
    if (resetEmailInput && verifyEmailInput) {
        resetEmailInput.addEventListener('input', function () {
            verifyEmailInput.value = resetEmailInput.value;
        });
    }

    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.toggle);
            const icon = btn.querySelector('i');
            if (!input || !icon) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !show);
            icon.classList.toggle('fa-eye-slash', show);
        });
    });
</script>
@endsection
