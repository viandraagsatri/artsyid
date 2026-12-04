@extends('layouts.app', ['title' => 'Galeri Portofolio - Artist Artsy ID'])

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

                @if (session('success'))
                    <div role="status" class="p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="fa-solid fa-circle-check text-base shrink-0" aria-hidden="true"></i>
                            <span class="wrap-break-word">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi"
                            class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg hover:bg-emerald-100 font-bold flex items-center justify-center transition shrink-0">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="fa-solid fa-triangle-exclamation text-base shrink-0" aria-hidden="true"></i>
                            <span class="wrap-break-word">{{ $errors->first() }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan"
                            class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg hover:bg-red-100 font-bold flex items-center justify-center transition shrink-0">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                @endif

                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">
                            Galeri Portofolio
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-1">
                            Kelola galeri karya portofolio Anda untuk ditampilkan pada profil publik dan etalase artist.
                        </p>
                    </div>
                </div>
                <div class="flex w-full flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                    <div class="flex flex-wrap gap-3 sm:gap-5 items-center">
                        <span class="text-xl font-bold font-heading text-slate-dark">Daftar Portofolio</span>
                        <div class="bg-status-success-bg rounded-full border border-status-success-border h-fit py-2 px-3 flex items-center justify-center">
                            <span class="text-status-success-text text-xs font-bold"> {{ $portofolios->count() }} karya telah diupload</span>
                        </div>
                    </div>
                    <a href="{{ route('artist.portfolios.form_create_portofolio') }}" class="btn-primary w-fit">+ Unggah Portofolio Baru</a>
                </div>
                <div class="flex flex-col gap-6">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @forelse ($portofolios as $karya)
                            <div class="flex flex-col bg-bg-light h-fit rounded-2xl border border-slate-muted p-3 gap-3">
                                <img src="{{ $karya->image_url }}" alt="{{ $karya->title }}" class="h-36 object-cover rounded-2xl">
                                <div class="flex flex-col ">
                                    <span class="font-heading text-base font-bold text-teks line-clamp-1 wrap-break-word">{{$karya->title}}</span>
                                    <span class="text-xs font-bold text-slate-muted">Diupload: {{ $karya->created_at?->locale('id')->translatedFormat('d F Y') ?? '-' }}</span>
                                </div>
                                <div class="flex flex-row gap-3">
                                    <form action="{{ route('artist.portfolios.destroy', $karya->id) }}" method="POST" class="w-fit" onsubmit="return confirm('Yakin ingin menghapus karya ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="w-fit bg-red-700 text-bg-light text-xs font-semibold h-fit py-3 px-4 rounded-xl duration-200 ease-in-out hover:bg-red-900 hover:-translate-y-px transition-all cursor-pointer">Hapus</button>
                                    </form>
                                    <button type="button"
                                        onclick="openDetailModal(this)"
                                        data-id="{{ $karya->id }}"
                                        data-title="{{ $karya->title }}"
                                        data-description="{{ $karya->description ?? '' }}"
                                        data-image="{{ $karya->image_url }}"
                                        data-date="{{ $karya->created_at?->locale('id')->translatedFormat('d F Y') ?? '-' }}"
                                        data-update-url="{{ route('artist.portfolios.update', $karya->id) }}"
                                        class="w-full bg-pastel-100 text-teks border border-pastel-500 text-xs font-bold h-fit py-3 px-2 rounded-xl duration-200 ease-in-out hover:bg-pastel-300 hover:-translate-y-px transition-all cursor-pointer">
                                        Lihat Detail
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full flex flex-col w-full justify-center items-center pt-10 gap-5">
                                <span>Kamu belum upload portofolio apapun</span>
                                <img src="{{ asset('images/cry_chibi.png') }}" alt="" class="w-20">
                            </div>
                        @endforelse
                    </div>

                    <!-- view dan update -->
                    <div id="portfolioModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/50 backdrop-blur-xs p-4">
                        <div class="bg-bg-light border border-slate-muted rounded-2xl w-full max-w-lg p-6 pt-14 relative max-h-[90vh] overflow-y-auto">
                            
                            <button type="button" onclick="closeDetailModal()" class="absolute top-2 right-6 text-slate-muted hover:text-slate-dark font-bold text-lg px-3 py-1 rounded-lg bg-amber-50 border border-amber-200 hover:bg-amber-200 transition-all cursor-pointer">
                                ×
                            </button>

                            <div id="viewMode" class="flex flex-col gap-4">
                                <img id="modalImage" src="" alt="" class="w-full max-h-72 object-contain rounded-2xl bg-white border border-slate-muted">
                                
                                <div class="flex flex-col gap-1">
                                    <h2 id="modalTitle" class="font-heading text-xl font-bold text-slate-dark"></h2>
                                    <span id="modalDate" class="text-xs font-bold text-slate-muted"></span>
                                    <p id="modalDescription" class="text-sm text-teks mt-2 whitespace-pre-line"></p>
                                </div>

                                <div class="flex flex-row justify-end gap-3 pt-2">
                                    <button type="button" onclick="closeDetailModal()" class="bg-white text-slate-dark border border-slate-muted text-xs font-bold py-2.5 px-4 rounded-xl hover:bg-slate-100 cursor-pointer">
                                        Tutup
                                    </button>
                                    <button type="button" onclick="switchToEditMode()" class="bg-pastel-100 text-teks border border-pastel-500 text-xs font-bold py-2.5 px-5 rounded-xl hover:bg-pastel-300 cursor-pointer">
                                        Edit
                                    </button>
                                </div>
                            </div>

                            <form id="editMode" action="" method="POST" enctype="multipart/form-data" class="hidden flex-col gap-4">
                                @csrf
                                @method('PUT')

                                <h2 class="font-heading text-lg font-bold text-slate-dark">Edit Portofolio</h2>

                                <div class="flex flex-col gap-1">
                                    <label class="text-xs font-bold text-slate-dark">Judul Karya</label>
                                    <input type="text" id="editTitle" name="title" required class="rounded-xl border border-slate-muted px-3 py-2 text-sm bg-white">
                                </div>

                                <div class="flex flex-col gap-1">
                                    <label class="text-xs font-bold text-slate-dark">Ganti Gambar (Opsional)</label>
                                    <input type="file" id="editImage" name="image_url" accept="image/png, image/jpeg, image/jpg, image/webp" class="text-xs">
                                    <p class="text-[11px] text-slate-muted">Format: JPG, JPEG, PNG, atau WEBP (Maks. 2MB)</p>
                                </div>

                                <div class="flex flex-col gap-1">
                                    <label class="text-xs font-bold text-slate-dark">Deskripsi</label>
                                    <textarea id="editDescription" name="description" rows="3" class="rounded-xl border border-slate-muted px-3 py-2 text-sm bg-white"></textarea>
                                </div>

                                <div class="flex flex-row justify-end gap-3 pt-2">
                                    <button type="button" onclick="switchToViewMode()" class="bg-white text-slate-dark border border-slate-muted text-xs font-bold py-2.5 px-4 rounded-xl cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit" class="bg-pastel-100 text-teks border border-pastel-500 text-xs font-bold py-2.5 px-5 rounded-xl hover:bg-pastel-300 cursor-pointer">
                                        Simpan
                                    </button>
                                </div>
                            </form>

                        </div>
                    </div>

                    <script>
                        const modal = document.getElementById('portfolioModal');
                        const viewMode = document.getElementById('viewMode');
                        const editMode = document.getElementById('editMode');
                        const editImage = document.getElementById('editImage');

                        function openDetailModal(btn) {
                            document.getElementById('modalImage').src = btn.dataset.image;
                            document.getElementById('modalTitle').textContent = btn.dataset.title;
                            document.getElementById('modalDate').textContent = 'Diupload: ' + btn.dataset.date;
                            document.getElementById('modalDescription').textContent = btn.dataset.description || 'Tidak ada deskripsi.';

                            editMode.action = btn.dataset.updateUrl;
                            document.getElementById('editTitle').value = btn.dataset.title;
                            document.getElementById('editDescription').value = btn.dataset.description;
                            if (editImage) editImage.value = '';

                            switchToViewMode();
                            modal.classList.remove('hidden');
                            modal.classList.add('flex');
                        }

                        function closeDetailModal() {
                            modal.classList.add('hidden');
                            modal.classList.remove('flex');
                        }

                        function switchToEditMode() {
                            viewMode.classList.add('hidden');
                            editMode.classList.remove('hidden');
                            editMode.classList.add('flex');
                        }

                        function switchToViewMode() {
                            if (editImage) editImage.value = '';
                            editMode.classList.add('hidden');
                            editMode.classList.remove('flex');
                            viewMode.classList.remove('hidden');
                        }

                        modal.addEventListener('click', function (e) {
                            if (e.target === modal) closeDetailModal();
                        });

                        document.addEventListener('keydown', function (e) {
                            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                                closeDetailModal();
                            }
                        });
                    </script>

                </div>
            </main>
        </div>
    </div>
@endsection
