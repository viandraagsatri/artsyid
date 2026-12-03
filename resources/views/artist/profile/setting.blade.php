@extends('layouts.profile_layout')

@section('profile_content')
<div class="flex flex-col gap-10 pt-5">
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <span class="font-semibold font-heading text-base">Edit Profile</span>
            <p class="text-sm text-slate-muted">Ubah informasi yang ditampilkan di profil kamu</p>
        </div>
        <button type="button" onclick="openEditModal()" class="btn-primary cursor-pointer">
            Edit Profile
        </button>
    </div>

    @if ($user->role === 'artist')
        <div class="w-full h-0.5 bg-slate-dark/20 rounded-2xl"></div>

        <div class="flex flex-wrap justify-between items-start gap-4">
            <div class="space-y-1">
                <span class="font-semibold font-heading text-base">Rekening Pencairan &amp; Syarat Ketentuan (ToS)</span>
                @if ($artistProfile)
                    <p class="text-sm text-slate-body">
                        Bank: <strong>{{ $artistProfile->bank_name }}</strong> ({{ $artistProfile->account_number }} a.n {{ $artistProfile->account_holder }})
                    </p>
                @else
                    <p class="text-sm text-status-danger-text font-medium">Rekening pencairan dan ToS belum dilengkapi.</p>
                @endif
            </div>
            <button type="button" onclick="openArtistProfileModal()" class="btn-primary cursor-pointer">
                Edit Rekening &amp; ToS
            </button>
        </div>
    @endif

    <div class="w-full h-0.5 bg-slate-dark/20 rounded-2xl"></div>

    <details class="group rounded-2xl transition-all" @if ($errors->hasAny(['current_password', 'password', 'password_confirmation'])) open @endif>
        <summary class="flex justify-between items-center cursor-pointer list-none select-none">
            <div>
                <span class="font-semibold font-heading text-base">Keamanan Akun</span>
                <p class="text-sm text-slate-muted">Update informasi secara berkala untuk keamanan akun yang lebih baik</p>
            </div>
            <svg class="w-5 h-5 text-slate-400 transition-transform duration-300 group-open:rotate-180 shrink-0"
                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </summary>
        <div class="bg-slate-dark/5 rounded-lg p-4 space-y-5 mt-4">
            <div class="flex flex-col gap-6">
                <div>
                    <p class="font-semibold text-slate-dark">Email</p>
                    <input type="email" value="{{ $user->email }}" readonly disabled class="mt-1 w-full max-w-sm bg-white/70 border border-stone-200 rounded-lg px-3 py-1.5 text-sm text-slate-dark">
                </div>
                <div class="flex flex-wrap justify-between items-end gap-4">
                    <div>
                        <p class="font-semibold text-slate-dark">Password</p>
                        <input type="password" value="•••••••••••" readonly disabled class="mt-1 bg-white/70 border border-stone-200 rounded-lg px-3 py-1.5 text-sm text-slate-muted">
                    </div>
                    <button type="button" onclick="openUbahPwModal()" class="btn-primary hover:bg-pastel-300 cursor-pointer">
                        Update Password
                    </button>
                </div>
            </div>
        </div>
    </details>

    <form action="{{ route('logout') }}" method="POST"
        onsubmit="if (this.dataset.submitting) { return false; } this.dataset.submitting = '1'; const btn = this.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; }">
        @csrf
        <button type="submit" class="w-full inline-block px-4 py-2 text-sm text-center font-medium text-red-600 bg-red-500/10 border border-red-500 rounded-4xl hover:bg-red-500/20 transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
            Keluar
        </button>
    </form>
</div>

<!-- modal edit profile -->
<div id="editProfileModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/50 backdrop-blur-xs p-4">
    <div class="bg-bg-light w-full max-w-lg rounded-2xl p-6 shadow-2xl relative text-slate-dark max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center pb-3 mb-4 border-b border-slate-dark/20">
            <h3 class="font-heading font-bold text-lg">Edit Profil</h3>
            <button onclick="closeEditModal()" type="button" class="text-slate-dark/80 hover:text-slate-dark text-xl font-bold cursor-pointer">
                &times;
            </button>
        </div>

        <form action="{{ route('setting.updateProfile') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Nama Tampilan</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
                @error('name')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Bio</label>
                <textarea placeholder="Tambah bio...." name="bio" rows="3" class="min-h-11 resize-none field-sizing-content w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">{{ old('bio', $user->bio ?? '') }}</textarea>
                @error('bio')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-dark/20">
                <button type="button" onclick="closeEditModal()" class="px-5 py-2 bg-slate-dark/15 hover:bg-slate-dark text-slate-dark/70 hover:text-white rounded-full font-semibold text-sm transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="btn-primary cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@if ($user->role === 'artist')
<!-- modal edit rekening & ToS artist -->
<div id="editArtistProfileModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/50 backdrop-blur-xs p-4">
    <div class="bg-bg-light w-full max-w-lg rounded-2xl p-6 shadow-2xl relative text-slate-dark max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center pb-3 mb-4 border-b border-slate-dark/20">
            <h3 class="font-heading font-bold text-lg">Edit Rekening &amp; ToS</h3>
            <button onclick="closeArtistProfileModal()" type="button" class="text-slate-dark/80 hover:text-slate-dark text-xl font-bold cursor-pointer">
                &times;
            </button>
        </div>

        <form action="{{ route('setting.updateArtistProfile') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Nama Bank</label>
                <input type="text" name="bank_name" value="{{ old('bank_name', $artistProfile->bank_name ?? '') }}" required placeholder="Contoh: BCA / BRI / Mandiri" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
                @error('bank_name')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Nomor Rekening</label>
                <input type="text" name="account_number" value="{{ old('account_number', $artistProfile->account_number ?? '') }}" required placeholder="6-25 digit angka" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
                @error('account_number')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Nama Pemilik Rekening</label>
                <input type="text" name="account_holder" value="{{ old('account_holder', $artistProfile->account_holder ?? '') }}" required class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
                @error('account_holder')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Daftar Bisa Digambar <span class="text-xs font-normal text-slate-muted">(satu poin per baris)</span></label>
                <textarea name="tos_bisa" rows="3" required placeholder="Original Character&#10;Fanart Anime" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">{{ old('tos_bisa', $tosText['tos_bisa'] ?? '') }}</textarea>
                @error('tos_bisa')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Daftar Tidak Menerima <span class="text-xs font-normal text-slate-muted">(satu poin per baris)</span></label>
                <textarea name="tos_tidak" rows="3" required placeholder="NSFW / Gore&#10;Mecha rumit" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">{{ old('tos_tidak', $tosText['tos_tidak'] ?? '') }}</textarea>
                @error('tos_tidak')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-dark/20">
                <button type="button" onclick="closeArtistProfileModal()" class="px-5 py-2 bg-slate-dark/15 hover:bg-slate-dark text-slate-dark/70 hover:text-white rounded-full font-semibold text-sm transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="btn-primary cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- ubah pw modal -->
<div id="editPwModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/50 backdrop-blur-xs p-4">
    <div class="bg-bg-light w-full max-w-lg rounded-2xl p-6 shadow-2xl relative text-slate-dark max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center border-b border-slate-dark/20 pb-3 mb-4">
            <h3 class="font-heading font-bold text-lg">Ubah Password</h3>
            <button onclick="closeUbahPwModal()" type="button" class="text-slate-dark/80 hover:text-slate-dark text-xl font-bold cursor-pointer">
                &times;
            </button>
        </div>

        <form action="{{ route('setting.updatePassword') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Password Lama</label>
                <input type="password" name="current_password" required placeholder="Masukkan password lama" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
                @error('current_password')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Password Baru</label>
                <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
                @error('password')
                    <p class="text-xs text-status-danger-text mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1 text-slate-dark">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirmation" required minlength="8" placeholder="Ketik ulang password baru" class="w-full bg-slate-dark/15 rounded-xl px-4 py-2 text-slate-dark focus:outline-none">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-slate-dark/20">
                <button type="button" onclick="closeUbahPwModal()" class="px-5 py-2 bg-slate-dark/15 hover:bg-slate-dark text-slate-dark/70 hover:text-white rounded-full font-semibold text-sm transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="btn-primary cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function showProfileModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function hideProfileModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function openEditModal() { showProfileModal('editProfileModal'); }
    function closeEditModal() { hideProfileModal('editProfileModal'); }
    function openArtistProfileModal() { showProfileModal('editArtistProfileModal'); }
    function closeArtistProfileModal() { hideProfileModal('editArtistProfileModal'); }
    function openUbahPwModal() { showProfileModal('editPwModal'); }
    function closeUbahPwModal() { hideProfileModal('editPwModal'); }

    ['editProfileModal', 'editArtistProfileModal', 'editPwModal'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('click', function (e) {
                if (e.target === el) hideProfileModal(id);
            });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeEditModal();
            closeArtistProfileModal();
            closeUbahPwModal();
        }
    });

    @if ($errors->hasAny(['name', 'bio']))
        openEditModal();
    @elseif ($errors->hasAny(['bank_name', 'account_number', 'account_holder', 'tos_bisa', 'tos_tidak']))
        openArtistProfileModal();
    @elseif ($errors->hasAny(['current_password', 'password', 'password_confirmation']))
        openUbahPwModal();
    @endif
</script>
@endsection
