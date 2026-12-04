@extends('layouts.app', ['title' => 'Kelola Kategori - Admin Artsy ID'])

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

            <main class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

                @if (session('success'))
                    <div role="status"
                        class="p-4 rounded-2xl bg-status-success-bg border border-status-success-border text-status-success-text text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="fa-solid fa-circle-check text-base shrink-0" aria-hidden="true"></i>
                            <span class="wrap-break-word">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi"
                            class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg text-status-success-text hover:bg-emerald-100 font-bold flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark shrink-0">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                @endif

                @if ($errors->getBag('default')->any())
                    <div role="alert"
                        class="p-4 rounded-2xl bg-status-danger-bg border border-status-danger-border text-status-danger-text text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="fa-solid fa-triangle-exclamation text-base shrink-0" aria-hidden="true"></i>
                            <span class="wrap-break-word">{{ $errors->getBag('default')->first() }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup peringatan"
                            class="cursor-pointer min-w-11 min-h-11 sm:min-w-8 sm:min-h-8 rounded-lg text-status-danger-text hover:bg-red-100 font-bold flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark shrink-0">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                @endif

                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black font-heading text-slate-dark">
                            Kelola Kategori
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-muted mt-0.5">
                            Atur kategori seni untuk etalase katalog publik dan pilihan paket menu komisi Artist.
                        </p>
                    </div>

                    <button type="button" data-open-create
                        class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2.5 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs sm:text-sm font-heading shadow-xs inline-flex items-center justify-center gap-2 transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                        <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                        <span>Tambah Kategori</span>
                    </button>
                </div>

                <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-4 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                            <a href="{{ route('admin.categories.index', ['usage' => 'all', 'search' => $search]) }}"
                                class="min-h-10 px-3.5 py-2 rounded-xl text-xs font-heading font-bold transition whitespace-nowrap flex items-center {{ $usage === 'all' ? 'bg-pastel-200 text-slate-dark border border-pastel-300 shadow-xs' : 'text-slate-muted hover:text-slate-dark hover:bg-stone-50' }}">
                                Semua Kategori ({{ $stats['total'] }})
                            </a>
                            <a href="{{ route('admin.categories.index', ['usage' => 'used', 'search' => $search]) }}"
                                class="min-h-10 px-3.5 py-2 rounded-xl text-xs font-heading font-bold transition whitespace-nowrap flex items-center {{ $usage === 'used' ? 'bg-pastel-200 text-slate-dark border border-pastel-300 shadow-xs' : 'text-slate-muted hover:text-slate-dark hover:bg-stone-50' }}">
                                Dipakai Paket ({{ $stats['used'] }})
                            </a>
                            <a href="{{ route('admin.categories.index', ['usage' => 'unused', 'search' => $search]) }}"
                                class="min-h-10 px-3.5 py-2 rounded-xl text-xs font-heading font-bold transition whitespace-nowrap flex items-center {{ $usage === 'unused' ? 'bg-pastel-200 text-slate-dark border border-pastel-300 shadow-xs' : 'text-slate-muted hover:text-slate-dark hover:bg-stone-50' }}">
                                Belum Dipakai ({{ $stats['unused'] }})
                            </a>
                        </div>

                        <form action="{{ route('admin.categories.index') }}" method="GET" class="flex items-center gap-2">
                            <input type="hidden" name="usage" value="{{ $usage }}">
                            <label for="category-search" class="sr-only">Cari kategori berdasarkan nama atau slug</label>
                            <div class="relative flex-1 lg:w-72">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-muted" aria-hidden="true"></i>
                                <input type="text" id="category-search" name="search" value="{{ $search }}" placeholder="Cari nama atau slug kategori..."
                                    class="w-full min-h-11 sm:min-h-0 pl-9 pr-3.5 py-2 rounded-xl text-xs bg-bg-light border border-stone-200 focus:outline-none focus:border-amber-500 focus:bg-white transition text-slate-dark placeholder:text-slate-muted">
                            </div>
                            <button type="submit"
                                class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark font-bold text-xs font-heading transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                                Cari
                            </button>
                            @if ($search !== '')
                                <a href="{{ route('admin.categories.index', ['usage' => $usage]) }}"
                                    aria-label="Reset pencarian"
                                    title="Reset pencarian"
                                    class="min-h-11 min-w-11 sm:min-h-0 sm:min-w-0 px-3 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-dark text-xs font-bold font-heading flex items-center justify-center transition">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </a>
                            @endif
                        </form>
                    </div>
                </div>

                @if ($categories->isEmpty())
                    <div class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-12 text-center space-y-3">
                        <div class="w-14 h-14 rounded-full bg-pastel-100 text-amber-900 flex items-center justify-center mx-auto text-2xl">
                            <i class="fa-solid fa-tags" aria-hidden="true"></i>
                        </div>
                        <h2 class="font-heading font-bold text-base text-slate-dark">Tidak Ada Kategori Ditemukan</h2>
                        <p class="text-xs text-slate-muted max-w-md mx-auto leading-relaxed">
                            @if ($search !== '')
                                Tidak ada kategori yang cocok dengan pencarian "{{ $search }}".
                            @elseif ($usage !== 'all')
                                Belum ada kategori yang memenuhi filter yang dipilih saat ini.
                            @else
                                Belum ada kategori seni terdaftar di sistem saat ini. Tambahkan kategori pertama agar Artist dapat menggunakannya pada paket komisi.
                            @endif
                        </p>
                        @if ($search !== '' || $usage !== 'all')
                            <a href="{{ route('admin.categories.index') }}"
                                class="inline-flex items-center justify-center min-h-11 sm:min-h-0 mt-2 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading transition">
                                Tampilkan Semua Kategori
                            </a>
                        @else
                            <button type="button" data-open-create
                                class="cursor-pointer inline-flex items-center justify-center min-h-11 sm:min-h-0 mt-2 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading transition">
                                Tambah Kategori Pertama
                            </button>
                        @endif
                    </div>
                @else
                    <div class="hidden lg:block bg-white rounded-2xl border border-stone-200/90 shadow-2xs overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-stone-200 bg-bg-light text-[11px] font-bold font-heading uppercase tracking-wider text-slate-muted">
                                        <th scope="col" class="py-3.5 px-5">Kategori</th>
                                        <th scope="col" class="py-3.5 px-4">Slug URL</th>
                                        <th scope="col" class="py-3.5 px-4">Paket Komisi</th>
                                        <th scope="col" class="py-3.5 px-4">Status</th>
                                        <th scope="col" class="py-3.5 px-4">Ditambahkan</th>
                                        <th scope="col" class="py-3.5 px-5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100 text-xs">
                                    @foreach ($categories as $category)
                                        @php
                                            $payload = $service->buildCategoryModalPayload($category);
                                            $payloadJson = json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                                        @endphp
                                        <tr class="hover:bg-pastel-50/40 transition">
                                            <td class="py-4 px-5">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-9 h-9 rounded-xl bg-pastel-100 border border-pastel-300 text-amber-900 flex items-center justify-center text-xs shrink-0">
                                                        <i class="fa-solid fa-tag" aria-hidden="true"></i>
                                                    </div>
                                                    <span class="font-heading font-bold text-sm text-slate-dark wrap-break-word">
                                                        {{ $payload['name'] }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4">
                                                <code class="px-2.5 py-1 rounded-lg bg-stone-100 border border-stone-200 text-[11px] text-slate-body">
                                                    {{ $payload['slug'] }}
                                                </code>
                                            </td>
                                            <td class="py-4 px-4 tabular-nums">
                                                <span class="font-bold text-slate-dark">{{ $payload['commission_menus_count'] }} paket</span>
                                                <span class="text-slate-muted block text-[11px]">{{ $payload['active_menus_count'] }} aktif di katalog</span>
                                            </td>
                                            <td class="py-4 px-4">
                                                @if ($payload['commission_menus_count'] > 0)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success-bg text-status-success-text border border-status-success-border text-[11px] font-bold font-heading">
                                                        <i class="fa-solid fa-circle-check text-[9px]" aria-hidden="true"></i>
                                                        <span>Digunakan</span>
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-100 text-slate-body border border-stone-200 text-[11px] font-bold font-heading">
                                                        <span>Belum Dipakai</span>
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-4 text-slate-muted whitespace-nowrap">
                                                {{ $payload['created_at_label'] }}
                                            </td>
                                            <td class="py-4 px-5 text-right">
                                                <div class="inline-flex items-center justify-end gap-1.5">
                                                    <button type="button" data-action="edit" data-category="{{ $payloadJson }}"
                                                        class="cursor-pointer px-3 py-1.5 rounded-xl bg-pastel-100 hover:bg-pastel-200 text-slate-dark border border-pastel-300 font-bold text-[11px] font-heading transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                                                        Edit
                                                    </button>
                                                    @if ($payload['can_delete'])
                                                        <button type="button" data-action="delete" data-category="{{ $payloadJson }}"
                                                            class="cursor-pointer px-3 py-1.5 rounded-xl bg-status-danger-bg hover:bg-red-100 text-status-danger-text border border-status-danger-border font-bold text-[11px] font-heading transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                                                            Hapus
                                                        </button>
                                                    @else
                                                        <button type="button" disabled
                                                            title="Kategori tidak dapat dihapus karena masih digunakan oleh {{ $payload['commission_menus_count'] }} paket komisi"
                                                            class="cursor-not-allowed px-3 py-1.5 rounded-xl bg-stone-100 text-slate-muted border border-stone-200 font-bold text-[11px] font-heading opacity-75">
                                                            Terkunci
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="lg:hidden space-y-3">
                        @foreach ($categories as $category)
                            @php
                                $payload = $service->buildCategoryModalPayload($category);
                                $payloadJson = json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                            @endphp
                            <article class="bg-white rounded-2xl border border-stone-200/90 shadow-2xs p-4 space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="font-heading font-bold text-sm text-slate-dark wrap-break-word">
                                            {{ $payload['name'] }}
                                        </h2>
                                        <code class="inline-block mt-1 px-2 py-0.5 rounded-md bg-stone-100 border border-stone-200 text-[11px] text-slate-body">
                                            {{ $payload['slug'] }}
                                        </code>
                                    </div>
                                    @if ($payload['commission_menus_count'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-status-success-bg text-status-success-text border border-status-success-border text-[10px] font-bold font-heading shrink-0">
                                            <span>Digunakan</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-stone-100 text-slate-body border border-stone-200 text-[10px] font-bold font-heading shrink-0">
                                            <span>Belum Dipakai</span>
                                        </span>
                                    @endif
                                </div>

                                <div class="p-3 rounded-xl bg-bg-light border border-stone-100 text-xs text-slate-body flex items-center justify-between gap-2">
                                    <span class="tabular-nums">{{ $payload['commission_menus_count'] }} paket ({{ $payload['active_menus_count'] }} aktif)</span>
                                    <span class="text-slate-muted">{{ $payload['created_at_label'] }}</span>
                                </div>

                                <div class="flex items-center gap-2 pt-2 border-t border-stone-100">
                                    <button type="button" data-action="edit" data-category="{{ $payloadJson }}"
                                        class="cursor-pointer flex-1 min-h-11 px-3 py-2 rounded-xl bg-pastel-100 hover:bg-pastel-200 text-slate-dark border border-pastel-300 font-bold text-xs font-heading transition">
                                        Edit
                                    </button>
                                    @if ($payload['can_delete'])
                                        <button type="button" data-action="delete" data-category="{{ $payloadJson }}"
                                            class="cursor-pointer flex-1 min-h-11 px-3 py-2 rounded-xl bg-status-danger-bg hover:bg-red-100 text-status-danger-text border border-status-danger-border font-bold text-xs font-heading transition">
                                            Hapus
                                        </button>
                                    @else
                                        <button type="button" disabled
                                            class="cursor-not-allowed flex-1 min-h-11 px-3 py-2 rounded-xl bg-stone-100 text-slate-muted border border-stone-200 font-bold text-xs font-heading opacity-75">
                                            Terkunci ({{ $payload['commission_menus_count'] }} paket)
                                        </button>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($categories->hasPages())
                        <div class="pt-2">
                            {{ $categories->links() }}
                        </div>
                    @endif
                @endif

            </main>
        </div>
    </div>

    <div id="createCategoryModal" role="dialog" aria-modal="true" aria-labelledby="create-modal-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full max-w-md p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-stone-200">
                <div>
                    <h2 id="create-modal-title" class="font-heading font-bold text-base text-slate-dark">Tambah Kategori Baru</h2>
                    <p class="text-xs text-slate-muted">Kategori langsung tersedia di katalog dan form Artist</p>
                </div>
                <button type="button" data-close-modal="createCategoryModal" aria-label="Tutup dialog tambah kategori"
                    class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="create-category-name" class="block text-xs font-semibold text-slate-dark mb-1">
                        Nama Kategori <span class="text-red-700">*</span>
                    </label>
                    <input type="text" id="create-category-name" name="name"
                        value="{{ $errors->getBag('categoryStore')->any() ? old('name') : '' }}"
                        required minlength="2" maxlength="100"
                        placeholder="Contoh: Pixel Art & Retro"
                        class="w-full text-xs p-3 rounded-xl bg-bg-light border border-stone-200 focus:outline-none focus:border-amber-500 focus:bg-white text-slate-dark placeholder:text-slate-muted">
                    @if ($errors->getBag('categoryStore')->has('name'))
                        <p class="text-xs font-medium text-status-danger-text mt-1.5">{{ $errors->getBag('categoryStore')->first('name') }}</p>
                    @endif
                    <p class="text-[11px] text-slate-muted mt-1.5">
                        Pratinjau slug: <code id="create-slug-preview" class="px-1.5 py-0.5 rounded bg-stone-100 text-slate-dark">-</code>
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                    <button type="button" data-close-modal="createCategoryModal"
                        class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-dark text-xs font-bold font-heading transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading shadow-xs transition">
                        Simpan Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="editCategoryModal" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full max-w-md p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-stone-200">
                <div>
                    <h2 id="edit-modal-title" class="font-heading font-bold text-base text-slate-dark">Edit Kategori</h2>
                    <p class="text-xs text-slate-muted">Slug URL ikut diperbarui mengikuti nama kategori</p>
                </div>
                <button type="button" data-close-modal="editCategoryModal" aria-label="Tutup dialog edit kategori"
                    class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <form id="editCategoryForm"
                action="{{ $errors->getBag('categoryUpdate')->any() ? old('_edit_action_url') : '' }}"
                method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit-action-url-input" name="_edit_action_url"
                    value="{{ $errors->getBag('categoryUpdate')->any() ? old('_edit_action_url') : '' }}">

                <div>
                    <label for="edit-category-name" class="block text-xs font-semibold text-slate-dark mb-1">
                        Nama Kategori <span class="text-red-700">*</span>
                    </label>
                    <input type="text" id="edit-category-name" name="name"
                        value="{{ $errors->getBag('categoryUpdate')->any() ? old('name') : '' }}"
                        required minlength="2" maxlength="100"
                        class="w-full text-xs p-3 rounded-xl bg-bg-light border border-stone-200 focus:outline-none focus:border-amber-500 focus:bg-white text-slate-dark placeholder:text-slate-muted">
                    @if ($errors->getBag('categoryUpdate')->has('name'))
                        <p class="text-xs font-medium text-status-danger-text mt-1.5">{{ $errors->getBag('categoryUpdate')->first('name') }}</p>
                    @endif
                    <p class="text-[11px] text-slate-muted mt-1.5">
                        Pratinjau slug: <code id="edit-slug-preview" class="px-1.5 py-0.5 rounded bg-stone-100 text-slate-dark">-</code>
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                    <button type="button" data-close-modal="editCategoryModal"
                        class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-dark text-xs font-bold font-heading transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-pastel-200 hover:bg-pastel-300 border border-pastel-300 text-slate-dark text-xs font-bold font-heading shadow-xs transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="deleteCategoryModal" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-dark/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-2xl w-full max-w-md p-6 space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-stone-200">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-status-danger-bg border border-status-danger-border text-status-danger-text flex items-center justify-center text-base shrink-0">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 id="delete-modal-title" class="font-heading font-bold text-base text-slate-dark">Hapus Kategori?</h2>
                        <p id="delete-category-label" class="text-xs text-slate-muted">Nama Kategori</p>
                    </div>
                </div>
                <button type="button" data-close-modal="deleteCategoryModal" aria-label="Tutup dialog hapus kategori"
                    class="cursor-pointer w-9 h-9 rounded-full bg-stone-100 hover:bg-stone-200 text-slate-dark flex items-center justify-center font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-dark">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <p class="text-xs text-slate-body leading-relaxed">
                Kategori yang belum terhubung ke paket menu komisi apa pun akan dihapus permanen dari daftar kategori.
            </p>

            <form id="deleteCategoryForm" action="" method="POST" class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                @csrf
                @method('DELETE')
                <button type="button" data-close-modal="deleteCategoryModal"
                    class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-dark text-xs font-bold font-heading transition">
                    Batal
                </button>
                <button type="submit"
                    class="cursor-pointer min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-status-danger-bg hover:bg-red-100 border border-status-danger-border text-status-danger-text text-xs font-bold font-heading transition">
                    Ya, Hapus Kategori
                </button>
            </form>
        </div>
    </div>

    <script>
        (function () {
            let activeModalId = null;
            let lastTriggerEl = null;

            function toSlug(value) {
                const slug = String(value || '')
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/[\s_-]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                return slug || '-';
            }

            function openModal(id, triggerEl) {
                if (activeModalId && activeModalId !== id) {
                    closeModal(activeModalId, false);
                }
                const modal = document.getElementById(id);
                if (!modal) return;
                activeModalId = id;
                lastTriggerEl = triggerEl || document.activeElement;
                modal.classList.remove('hidden');
                modal.classList.add('flex');

                const firstFocusable = modal.querySelector('input:not([type="hidden"]):not(:disabled), button');
                if (firstFocusable) firstFocusable.focus();
            }

            function closeModal(id, restoreFocus = true) {
                const modal = document.getElementById(id);
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                if (activeModalId === id) {
                    activeModalId = null;
                }
                if (restoreFocus && lastTriggerEl && typeof lastTriggerEl.focus === 'function') {
                    lastTriggerEl.focus();
                    lastTriggerEl = null;
                }
            }

            const createInput = document.getElementById('create-category-name');
            const createPreview = document.getElementById('create-slug-preview');
            if (createInput && createPreview) {
                const syncCreateSlug = function () {
                    createPreview.textContent = toSlug(createInput.value);
                };
                createInput.addEventListener('input', syncCreateSlug);
                syncCreateSlug();
            }

            const editInput = document.getElementById('edit-category-name');
            const editPreview = document.getElementById('edit-slug-preview');
            if (editInput && editPreview) {
                const syncEditSlug = function () {
                    editPreview.textContent = toSlug(editInput.value);
                };
                editInput.addEventListener('input', syncEditSlug);
                syncEditSlug();
            }

            document.addEventListener('click', function (event) {
                const createBtn = event.target.closest('[data-open-create]');
                if (createBtn) {
                    if (createInput) {
                        createInput.value = '';
                        if (createPreview) createPreview.textContent = '-';
                    }
                    openModal('createCategoryModal', createBtn);
                    return;
                }

                const actionBtn = event.target.closest('[data-action]');
                if (actionBtn) {
                    const data = JSON.parse(actionBtn.dataset.category);
                    if (actionBtn.dataset.action === 'edit') {
                        document.getElementById('editCategoryForm').action = data.update_url;
                        document.getElementById('edit-action-url-input').value = data.update_url;
                        editInput.value = data.name;
                        if (editPreview) editPreview.textContent = toSlug(data.name);
                        openModal('editCategoryModal', actionBtn);
                    } else if (actionBtn.dataset.action === 'delete') {
                        document.getElementById('deleteCategoryForm').action = data.delete_url;
                        document.getElementById('delete-category-label').textContent = data.name + ' (' + data.slug + ')';
                        openModal('deleteCategoryModal', actionBtn);
                    }
                    return;
                }

                const closeBtn = event.target.closest('[data-close-modal]');
                if (closeBtn) {
                    closeModal(closeBtn.dataset.closeModal);
                    return;
                }

                if (activeModalId && event.target.id === activeModalId) {
                    closeModal(activeModalId);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && activeModalId) {
                    closeModal(activeModalId);
                }
            });

            @if ($errors->getBag('categoryStore')->any())
                openModal('createCategoryModal');
            @elseif ($errors->getBag('categoryUpdate')->any() && old('_edit_action_url'))
                openModal('editCategoryModal');
            @endif
        })();
    </script>
@endsection
