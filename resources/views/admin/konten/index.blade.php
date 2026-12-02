@extends('layouts.admin')

@section('title', 'Kelola Konten Edukasi')
@section('subtitle', 'Kelola video olahraga, resep makanan sehat, dan artikel kesehatan')

@section('content')
<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    @keyframes modalPop {
        0% { opacity: 0; transform: scale(0.95) translateY(8px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }
    .animate-modal-pop {
        animation: modalPop 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes shakeField {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-4px); }
        75% { transform: translateX(4px); }
    }
    .animate-shake {
        animation: shakeField 0.25s ease-in-out;
    }
</style>

@if (session('success'))
    <div class="mb-5 p-3.5 sm:p-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-xs sm:text-sm font-semibold flex items-center gap-2.5 shadow-sm">
        <svg class="w-5 h-5 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        <span>{{ session('success') }}</span>
    </div>
@endif

<!-- Kontainer Utama Full-Width -->
<div class="bg-white border border-brand-border rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm">

    <!-- Baris Atas: Judul Daftar, Ringkasan & Tombol Tambah Konten di Pojok Kanan -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 sm:pb-5 border-b border-brand-border">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-base sm:text-lg font-extrabold text-gray-800">Daftar Konten Edukasi</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-brand/10 text-brand text-[11px] font-extrabold">
                    Total: {{ $kontenList->count() }} Konten
                </span>
            </div>
            <p class="text-[11px] sm:text-xs text-gray-400 mt-0.5">
                Cari berdasarkan judul atau filter tipe konten untuk pengelolaan lebih cepat.
            </p>
        </div>

        <button type="button" onclick="openCreateModal()"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl sm:rounded-2xl bg-brand hover:bg-brand-dark text-white text-xs sm:text-sm font-bold shadow-md shadow-brand/25 transition active:scale-95 shrink-0">
            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Konten</span>
        </button>
    </div>

    <!-- Baris Pencarian & Filter Kategori -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 my-4 sm:my-5">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 lg:pb-0">
            <button type="button" data-filter="all" onclick="setFilterTipe('all', this)"
                    class="filter-pill active px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition bg-brand text-white shadow-sm shadow-brand/20">
                Semua ({{ $kontenList->count() }})
            </button>
            <button type="button" data-filter="video_olahraga" onclick="setFilterTipe('video_olahraga', this)"
                    class="filter-pill px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition bg-brand-bg text-gray-600 hover:bg-brand/10 hover:text-brand">
                Video Olahraga ({{ $kontenList->where('tipe_konten', 'video_olahraga')->count() }})
            </button>
            <button type="button" data-filter="video_resep" onclick="setFilterTipe('video_resep', this)"
                    class="filter-pill px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition bg-brand-bg text-gray-600 hover:bg-brand/10 hover:text-brand">
                Video Resep ({{ $kontenList->where('tipe_konten', 'video_resep')->count() }})
            </button>
            <button type="button" data-filter="artikel" onclick="setFilterTipe('artikel', this)"
                    class="filter-pill px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition bg-brand-bg text-gray-600 hover:bg-brand/10 hover:text-brand">
                Artikel ({{ $kontenList->where('tipe_konten', 'artikel')->count() }})
            </button>
        </div>

        <div class="relative w-full lg:w-80 shrink-0">
            <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" id="searchKonten" oninput="applyFilterAndPagination(true)"
                   placeholder="Cari judul atau kategori konten..."
                   class="w-full bg-brand-bg border border-brand-border rounded-xl pl-10 pr-9 py-2.5 text-xs font-semibold text-gray-800 placeholder-gray-400 focus:outline-none focus:border-brand focus:bg-white transition">
            <button type="button" id="clearSearchBtn" onclick="resetSearch()"
                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 p-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Grid Daftar Konten -->
    @if ($kontenList->isNotEmpty())
        <div id="kontenGrid" class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
            @foreach ($kontenList as $konten)
                @php
                    $ytThumbnail = null;
                    if ($konten->url_video_youtube && in_array($konten->tipe_konten, ['video_olahraga', 'video_resep'])) {
                        preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $konten->url_video_youtube, $matches);
                        if (isset($matches[1])) {
                            $ytThumbnail = 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg';
                        }
                    }
                    $searchIndex = strtolower($konten->judul . ' ' . ($konten->kategori ?? '') . ' ' . str_replace('_', ' ', $konten->tipe_konten));
                @endphp

                <div data-konten-card
                     data-tipe="{{ $konten->tipe_konten }}"
                     data-search="{{ $searchIndex }}"
                     class="flex flex-col justify-between gap-3 p-3.5 sm:p-4 rounded-2xl border border-brand-border hover:border-brand/40 hover:shadow-md transition-all duration-200 bg-white">

                    <div class="flex items-start gap-3 sm:gap-3.5 min-w-0">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-brand-bg border border-brand-border flex items-center justify-center overflow-hidden shrink-0">
                            @if ($ytThumbnail)
                                <img src="{{ $ytThumbnail }}" alt="{{ $konten->judul }}" class="w-full h-full object-cover">
                            @elseif ($konten->thumbnail)
                                <img src="{{ asset('storage/' . $konten->thumbnail) }}" alt="{{ $konten->judul }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-gray-400 text-[10px] font-bold uppercase text-center px-1">No Image</span>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                <span class="inline-block text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full bg-brand/10 text-brand">
                                    {{ str_replace('_', ' ', $konten->tipe_konten) }}
                                </span>
                                @if($konten->tanggal_publish)
                                    @php
                                        $isMasaDepan = \Carbon\Carbon::parse($konten->tanggal_publish)->isAfter(today());
                                    @endphp
                                    <span class="text-[10px] font-semibold {{ $isMasaDepan ? 'text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md' : 'text-gray-400' }}">
                                        {{ $isMasaDepan ? 'Terjadwal: ' : 'Publish: ' }}{{ \Carbon\Carbon::parse($konten->tanggal_publish)->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs sm:text-sm font-bold text-gray-800 line-clamp-2 leading-snug" title="{{ $konten->judul }}">
                                {{ $konten->judul }}
                            </p>

                            @if($konten->kategori)
                                <p class="text-[11px] text-gray-400 truncate mt-1">
                                    Kategori: <span class="font-semibold text-gray-500">{{ $konten->kategori }}</span>
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2.5 border-t border-brand-border/80">
                        <a href="{{ route('admin.konten.edit', $konten->id_konten) }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-brand hover:bg-brand-dark text-white text-xs font-bold shadow-sm shadow-brand/20 transition active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit
                        </a>

                        <form id="deleteForm-{{ $konten->id_konten }}" action="{{ route('admin.konten.destroy', $konten->id_konten) }}" method="POST" class="w-full">
                            @csrf
                            <button type="button" onclick="openDeleteModal('{{ $konten->id_konten }}', '{{ addslashes($konten->judul) }}')"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-red-500 hover:bg-red-600 text-white text-xs font-bold shadow-sm shadow-red-500/20 transition active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="emptyFilterState" class="hidden text-center py-12 border border-dashed border-brand-border rounded-2xl px-4">
            <p class="text-xs sm:text-sm font-bold text-gray-600">Konten tidak ditemukan</p>
            <p class="text-[11px] sm:text-xs text-gray-400 mt-1">Coba gunakan kata kunci lain atau ubah filter tipe konten.</p>
            <button type="button" onclick="resetAllFilters()"
                    class="mt-3.5 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand/10 hover:bg-brand/20 text-brand text-xs font-bold transition">
                Reset Pencarian & Filter
            </button>
        </div>

        <div id="paginationBar" class="mt-5 pt-4 border-t border-brand-border flex flex-col sm:flex-row items-center justify-between gap-3">
            <p id="paginationInfo" class="text-[11px] sm:text-xs font-semibold text-gray-400 text-center sm:text-left"></p>
            <div id="paginationControls" class="flex items-center gap-1.5 flex-wrap justify-center"></div>
        </div>
    @else
        <div class="text-center py-12 border border-dashed border-brand-border rounded-2xl px-4">
            <p class="text-xs sm:text-sm font-bold text-gray-500">Belum ada konten tersimpan.</p>
            <p class="text-[11px] sm:text-xs text-gray-400 mt-1">Klik tombol <span class="font-bold text-brand">+ Tambah Konten</span> di pojok kanan atas untuk membuat konten baru.</p>
        </div>
    @endif
</div>

<!-- MODAL CARD: TAMBAH KONTEN BARU -->
<div id="createModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-3 sm:p-5">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-brand-border animate-modal-pop overflow-hidden">

        <!-- Header Modal -->
        <div class="flex items-center justify-between px-5 sm:px-6 py-4 border-b border-brand-border bg-white shrink-0">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-gray-800">Tambah Konten Baru</h3>
                <p class="text-[11px] text-gray-400">Lengkapi detail video latihan, resep sehat, atau artikel.</p>
            </div>
            <button type="button" onclick="closeCreateModal()"
                    class="w-8 h-8 rounded-xl bg-brand-bg hover:bg-gray-200 text-gray-500 flex items-center justify-center transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Isi Form Modal -->
        <div id="createModalBody" class="p-5 sm:p-6 overflow-y-auto flex-1">
            <!-- Alert Ringkasan Human Error (Muncul jika ada isian yang belum valid) -->
            <div id="formErrorBanner" class="{{ $errors->any() ? '' : 'hidden' }} mb-4 p-3.5 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                <svg class="w-4 h-4 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <div class="flex-1">
                    <p class="font-extrabold text-red-700">Periksa kembali data yang Anda masukkan:</p>
                    <p id="formErrorSummary" class="text-[11px] text-red-600 mt-0.5">
                        @if ($errors->any())
                            {{ $errors->first() }}
                        @else
                            Beberapa kolom wajib belum diisi atau formatnya belum sesuai.
                        @endif
                    </p>
                </div>
            </div>

            <!-- novalidate mematikan bubble English bawaan browser -->
            <form id="createKontenForm" action="{{ route('admin.konten.store') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                    <div>
                        <label for="tipeKonten" class="block text-xs font-bold text-gray-700 mb-1.5">
                            Tipe Konten <span class="text-red-500">*</span>
                        </label>
                        <select name="tipe_konten" id="tipeKonten"
                                class="w-full bg-brand-bg border border-brand-border rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">
                            <option value="video_olahraga" {{ old('tipe_konten') == 'video_olahraga' ? 'selected' : '' }}>Video Olahraga</option>
                            <option value="video_resep" {{ old('tipe_konten') == 'video_resep' ? 'selected' : '' }}>Video Resep Makanan Sehat</option>
                            <option value="artikel" {{ old('tipe_konten') == 'artikel' ? 'selected' : '' }}>Artikel Kesehatan</option>
                        </select>
                        <p id="err-tipeKonten" class="hidden text-[11px] font-semibold text-red-600 mt-1 flex items-center gap-1"></p>
                    </div>

                    <div>
                        <label for="tanggalPublish" class="block text-xs font-bold text-gray-700 mb-1.5">
                            Tanggal Publish <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="tanggal_publish" id="tanggalPublish"
                               value="{{ old('tanggal_publish', date('Y-m-d')) }}"
                               min="{{ date('Y-m-d') }}"
                               class="w-full bg-brand-bg border @error('tanggal_publish') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">
                        <p id="err-tanggalPublish" class="@error('tanggal_publish') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                            @error('tanggal_publish') {{ $message }} @enderror
                        </p>
                    </div>
                </div>
                <p class="text-[10px] text-gray-400 -mt-2.5">Tanggal publish minimal hari ini atau tanggal setelahnya.</p>

                <!-- Judul Konten -->
                <div>
                    <label for="judulKonten" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Judul Konten <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="judulKonten" name="judul" value="{{ old('judul') }}" maxlength="150"
                           placeholder="Contoh: Panduan Pemanasan Sebelum Lari 5K"
                           class="w-full bg-brand-bg border @error('judul') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">
                    <p id="err-judulKonten" class="@error('judul') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                        @error('judul') {{ $message }} @enderror
                    </p>
                </div>

                <!-- Kategori -->
                <div>
                    <label for="kategoriKonten" class="block text-xs font-bold text-gray-700 mb-1.5">Kategori (Opsional)</label>
                    <input type="text" id="kategoriKonten" name="kategori" value="{{ old('kategori') }}" maxlength="50"
                           placeholder="Contoh: Pemanasan, Rendah Kalori"
                           class="w-full bg-brand-bg border @error('kategori') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">
                    <p id="err-kategoriKonten" class="@error('kategori') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                        @error('kategori') {{ $message }} @enderror
                    </p>
                </div>

                <!-- Deskripsi Singkat -->
                <div>
                    <label for="deskripsiKonten" class="block text-xs font-bold text-gray-700 mb-1.5">Deskripsi Singkat</label>
                    <textarea id="deskripsiKonten" name="deskripsi" rows="2" placeholder="Ringkasan singkat konten..."
                              class="w-full bg-brand-bg border @error('deskripsi') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">{{ old('deskripsi') }}</textarea>
                    <p id="err-deskripsiKonten" class="@error('deskripsi') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                        @error('deskripsi') {{ $message }} @enderror
                    </p>
                    <p class="text-[10px] text-gray-400 mt-1">Muncul pada kartu preview sebelum dibuka.</p>
                </div>

                <!-- Field khusus Video YouTube -->
                <div id="fieldYoutube">
                    <label for="ytInput" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Link Video YouTube <span class="text-red-500">*</span>
                    </label>
                    <input type="url" id="ytInput" name="url_video_youtube" value="{{ old('url_video_youtube') }}"
                           placeholder="https://youtube.com/watch?v=... atau https://youtu.be/..."
                           class="w-full bg-brand-bg border @error('url_video_youtube') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">
                    <p id="err-ytInput" class="@error('url_video_youtube') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                        @error('url_video_youtube') {{ $message }} @enderror
                    </p>
                    <div id="ytPreviewWrap" class="mt-3 hidden">
                        <iframe id="ytPreview" class="w-full aspect-video rounded-xl border border-brand-border" src="" allowfullscreen></iframe>
                    </div>
                </div>

                <!-- Field khusus Artikel -->
                <div id="fieldArtikel" class="hidden">
                    <label for="kontenTeksInput" class="block text-xs font-bold text-gray-700 mb-1.5">
                        Isi Artikel Lengkap <span class="text-red-500">*</span>
                    </label>
                    <textarea id="kontenTeksInput" name="konten_teks" rows="6" placeholder="Tuliskan materi artikel kesehatan lengkap di sini..."
                              class="w-full bg-brand-bg border @error('konten_teks') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3.5 py-2.5 text-xs font-semibold text-gray-800 focus:outline-none focus:border-brand focus:bg-white transition">{{ old('konten_teks') }}</textarea>
                    <p id="err-kontenTeksInput" class="@error('konten_teks') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                        @error('konten_teks') {{ $message }} @enderror
                    </p>
                    <p class="text-[10px] text-gray-400 mt-1">Pembaca dapat membaca artikel langsung di dalam aplikasi.</p>
                </div>

                <!-- Field Thumbnail Gambar (Hanya untuk Artikel) -->
                <div id="fieldThumbnail" class="hidden">
                    <label for="thumbnailInput" class="block text-xs font-bold text-gray-700 mb-1.5">Thumbnail Gambar Artikel (Opsional)</label>
                    <input type="file" id="thumbnailInput" name="thumbnail" accept="image/jpeg,image/png,image/jpg"
                           class="w-full bg-brand-bg border @error('thumbnail') border-red-400 bg-red-50/40 @else border-brand-border @enderror rounded-xl px-3 py-2 text-xs font-semibold text-gray-600 focus:outline-none focus:border-brand transition">
                    <p id="err-thumbnailInput" class="@error('thumbnail') block @else hidden @enderror text-[11px] font-semibold text-red-600 mt-1">
                        @error('thumbnail') {{ $message }} @enderror
                    </p>
                    <p class="text-[10px] text-gray-400 mt-1">Format JPG, JPEG, atau PNG dengan ukuran maksimal 2 MB.</p>
                </div>
            </form>
        </div>

        <!-- Footer Modal -->
        <div class="px-5 sm:px-6 py-3.5 border-t border-brand-border bg-gray-50/70 flex items-center justify-end gap-2.5 shrink-0">
            <button type="button" onclick="closeCreateModal()"
                    class="px-4 py-2.5 rounded-xl border border-brand-border bg-white hover:bg-gray-100 text-gray-600 font-bold text-xs transition">
                Batal
            </button>
            <button type="submit" form="createKontenForm"
                    class="px-5 py-2.5 bg-brand hover:bg-brand-dark text-white font-bold text-xs rounded-xl shadow-md shadow-brand/20 transition active:scale-95">
                Simpan Konten
            </button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div id="deleteModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl text-center animate-modal-pop">
        <div class="w-14 h-14 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
        </div>
        <h3 class="text-base font-extrabold text-gray-800 mb-2">Hapus Konten Ini?</h3>
        <p class="text-sm text-gray-500 mb-6">
            Konten <span id="deleteModalJudul" class="font-semibold text-gray-700"></span> akan dihapus permanen dan tidak bisa dikembalikan.
        </p>
        <div class="flex gap-3">
            <button type="button" onclick="closeDeleteModal()"
                    class="flex-1 py-3 rounded-xl border border-brand-border text-gray-600 font-bold text-sm hover:bg-gray-50 transition">
                Batal
            </button>
            <button type="button" onclick="confirmDelete()"
                    class="flex-1 py-3 rounded-xl bg-red-500 hover:bg-red-600 text-white font-bold text-sm transition">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
// ═══════════════════════════════════════════════════════════════
// 1. MODAL TAMBAH KONTEN BARU
// ═══════════════════════════════════════════════════════════════
const createModal = document.getElementById('createModal');

function openCreateModal() {
    createModal.classList.remove('hidden');
    createModal.classList.add('flex');
    document.body.classList.add('overflow-hidden');
}

function closeCreateModal() {
    createModal.classList.add('hidden');
    createModal.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
}

createModal.addEventListener('click', function (e) {
    if (e.target === this) closeCreateModal();
});

// ═══════════════════════════════════════════════════════════════
// 2. TOGGLE FIELD & VALIDASI HUMAN ERROR YANG JELAS
// ═══════════════════════════════════════════════════════════════
const tipeSelect = document.getElementById('tipeKonten');
const fieldYoutube = document.getElementById('fieldYoutube');
const fieldArtikel = document.getElementById('fieldArtikel');
const fieldThumbnail = document.getElementById('fieldThumbnail');

function setFieldError(inputId, message) {
    const inputEl = document.getElementById(inputId);
    const errEl = document.getElementById('err-' + inputId);
    if (!inputEl || !errEl) return;

    if (message) {
        inputEl.classList.remove('border-brand-border', 'bg-brand-bg');
        inputEl.classList.add('border-red-400', 'bg-red-50/40', 'animate-shake');
        errEl.textContent = '⚠ ' + message;
        errEl.classList.remove('hidden');
        setTimeout(() => inputEl.classList.remove('animate-shake'), 300);
    } else {
        inputEl.classList.remove('border-red-400', 'bg-red-50/40', 'animate-shake');
        inputEl.classList.add('border-brand-border', 'bg-brand-bg');
        errEl.textContent = '';
        errEl.classList.add('hidden');
    }
}

function clearAllFormErrors() {
    ['tipeKonten', 'tanggalPublish', 'judulKonten', 'kategoriKonten', 'deskripsiKonten', 'ytInput', 'kontenTeksInput', 'thumbnailInput']
        .forEach(id => setFieldError(id, ''));
    document.getElementById('formErrorBanner')?.classList.add('hidden');
}

function toggleFields() {
    if (tipeSelect.value === 'artikel') {
        fieldYoutube.classList.add('hidden');
        fieldArtikel.classList.remove('hidden');
        fieldThumbnail.classList.remove('hidden');
        setFieldError('ytInput', '');
    } else {
        fieldYoutube.classList.remove('hidden');
        fieldArtikel.classList.add('hidden');
        fieldThumbnail.classList.add('hidden');
        setFieldError('kontenTeksInput', '');
        setFieldError('thumbnailInput', '');
    }
}
tipeSelect.addEventListener('change', toggleFields);
toggleFields();

function extractYoutubeId(url) {
    const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
    return match ? match[1] : null;
}

function updateYtPreview() {
    const url = document.getElementById('ytInput').value.trim();
    const videoId = extractYoutubeId(url);
    const wrap = document.getElementById('ytPreviewWrap');
    const iframe = document.getElementById('ytPreview');

    if (videoId) {
        iframe.src = 'https://www.youtube.com/embed/' + videoId;
        wrap.classList.remove('hidden');
    } else {
        wrap.classList.add('hidden');
        iframe.src = '';
    }
}
document.getElementById('ytInput').addEventListener('input', () => {
    updateYtPreview();
    setFieldError('ytInput', '');
});
updateYtPreview();

// Hapus highlight merah secara otomatis saat admin mulai memperbaiki isian
['tanggalPublish', 'judulKonten', 'kategoriKonten', 'deskripsiKonten', 'kontenTeksInput', 'thumbnailInput'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
        el.addEventListener('input', () => setFieldError(id, ''));
        el.addEventListener('change', () => setFieldError(id, ''));
    }
});

// Validasi lengkap sebelum form dikirim
document.getElementById('createKontenForm').addEventListener('submit', function (e) {
    clearAllFormErrors();
    let firstInvalidEl = null;
    let errorCount = 0;

    function flagError(inputId, msg) {
        setFieldError(inputId, msg);
        errorCount++;
        if (!firstInvalidEl) {
            firstInvalidEl = document.getElementById(inputId);
        }
    }

    const tipe = tipeSelect.value;
    const tanggalVal = document.getElementById('tanggalPublish').value;
    const judulVal = document.getElementById('judulKonten').value.trim();
    const kategoriVal = document.getElementById('kategoriKonten').value.trim();

    // 1. Validasi Tanggal Publish
    if (!tanggalVal) {
        flagError('tanggalPublish', 'Tanggal publish wajib dipilih.');
    } else {
        const todayStr = new Date().toISOString().split('T')[0];
        if (tanggalVal < todayStr) {
            flagError('tanggalPublish', 'Tanggal publish tidak boleh sebelum hari ini.');
        }
    }

    // 2. Validasi Judul Konten
    if (!judulVal) {
        flagError('judulKonten', 'Judul konten wajib diisi agar materi mudah dikenali peserta.');
    } else if (judulVal.length < 5) {
        flagError('judulKonten', 'Judul konten terlalu singkat (minimal 5 karakter).');
    } else if (judulVal.length > 150) {
        flagError('judulKonten', 'Judul konten terlalu panjang (maksimal 150 karakter).');
    }

    // 3. Validasi Kategori (Jika diisi)
    if (kategoriVal.length > 50) {
        flagError('kategoriKonten', 'Nama kategori maksimal 50 karakter.');
    }

    // 4. Validasi Kondisional Berdasarkan Tipe Konten
    if (tipe === 'video_olahraga' || tipe === 'video_resep') {
        const ytVal = document.getElementById('ytInput').value.trim();
        if (!ytVal) {
            flagError('ytInput', 'Link video YouTube wajib diisi untuk konten video.');
        } else if (!extractYoutubeId(ytVal)) {
            flagError('ytInput', 'Link YouTube tidak valid. Contoh yang benar: https://youtube.com/watch?v=dQw4w9WgXcQ');
        }
    } else if (tipe === 'artikel') {
        const artikelVal = document.getElementById('kontenTeksInput').value.trim();
        if (!artikelVal) {
            flagError('kontenTeksInput', 'Isi artikel lengkap wajib ditulis sebelum menyimpan.');
        } else if (artikelVal.length < 20) {
            flagError('kontenTeksInput', 'Isi artikel terlalu singkat (minimal 20 karakter).');
        }

        const thumbInput = document.getElementById('thumbnailInput');
        if (thumbInput && thumbInput.files && thumbInput.files.length > 0) {
            const file = thumbInput.files[0];
            const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
            const maxSizeBytes = 2 * 1024 * 1024; // 2 MB

            if (!allowedTypes.includes(file.type)) {
                flagError('thumbnailInput', 'Format gambar harus JPG, JPEG, atau PNG.');
            } else if (file.size > maxSizeBytes) {
                flagError('thumbnailInput', 'Ukuran file gambar melebihi 2 MB. Pilih gambar yang lebih kecil.');
            }
        }
    }

    if (errorCount > 0) {
        e.preventDefault();
        const banner = document.getElementById('formErrorBanner');
        const summary = document.getElementById('formErrorSummary');
        if (banner && summary) {
            summary.textContent = `Terdapat ${errorCount} kolom yang perlu diperbaiki (ditandai warna merah di bawah).`;
            banner.classList.remove('hidden');
        }
        if (firstInvalidEl) {
            firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalidEl.focus({ preventScroll: true });
        }
    }
});

@if ($errors->any())
    openCreateModal();
@endif

// ═══════════════════════════════════════════════════════════════
// 3. FILTER TIPE, PENCARIAN INSTAN & PAGINASI DAFTAR KONTEN
// ═══════════════════════════════════════════════════════════════
const ITEMS_PER_PAGE = 6;
let currentFilterTipe = 'all';
let currentPage = 1;

function setFilterTipe(tipe, btnEl) {
    currentFilterTipe = tipe;
    document.querySelectorAll('.filter-pill').forEach(btn => {
        btn.classList.remove('bg-brand', 'text-white', 'shadow-sm', 'shadow-brand/20');
        btn.classList.add('bg-brand-bg', 'text-gray-600');
    });
    btnEl.classList.remove('bg-brand-bg', 'text-gray-600');
    btnEl.classList.add('bg-brand', 'text-white', 'shadow-sm', 'shadow-brand/20');

    applyFilterAndPagination(true);
}

function resetSearch() {
    const input = document.getElementById('searchKonten');
    if (input) input.value = '';
    applyFilterAndPagination(true);
}

function resetAllFilters() {
    const input = document.getElementById('searchKonten');
    if (input) input.value = '';
    const allPill = document.querySelector('.filter-pill[data-filter="all"]');
    if (allPill) {
        setFilterTipe('all', allPill);
    } else {
        applyFilterAndPagination(true);
    }
}

function applyFilterAndPagination(resetPage = false) {
    const cards = Array.from(document.querySelectorAll('[data-konten-card]'));
    if (cards.length === 0) return;

    if (resetPage) currentPage = 1;

    const searchInput = document.getElementById('searchKonten');
    const clearBtn = document.getElementById('clearSearchBtn');
    const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();

    if (clearBtn) {
        clearBtn.classList.toggle('hidden', keyword.length === 0);
    }

    const matchedCards = cards.filter(card => {
        const tipe = card.getAttribute('data-tipe');
        const text = card.getAttribute('data-search') || '';
        const matchTipe = currentFilterTipe === 'all' || tipe === currentFilterTipe;
        const matchText = keyword === '' || text.includes(keyword);
        return matchTipe && matchText;
    });

    const totalMatched = matchedCards.length;
    const totalPages = Math.max(1, Math.ceil(totalMatched / ITEMS_PER_PAGE));
    if (currentPage > totalPages) currentPage = totalPages;

    const startIdx = (currentPage - 1) * ITEMS_PER_PAGE;
    const endIdx = startIdx + ITEMS_PER_PAGE;

    cards.forEach(card => card.classList.add('hidden'));
    matchedCards.slice(startIdx, endIdx).forEach(card => card.classList.remove('hidden'));

    const emptyState = document.getElementById('emptyFilterState');
    const paginationBar = document.getElementById('paginationBar');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationControls = document.getElementById('paginationControls');

    if (totalMatched === 0) {
        emptyState?.classList.remove('hidden');
        paginationBar?.classList.add('hidden');
        return;
    }

    emptyState?.classList.add('hidden');
    paginationBar?.classList.remove('hidden');

    const showingFrom = startIdx + 1;
    const showingTo = Math.min(endIdx, totalMatched);
    if (paginationInfo) {
        paginationInfo.textContent = `Menampilkan ${showingFrom}–${showingTo} dari ${totalMatched} konten`;
    }

    if (paginationControls) {
        paginationControls.innerHTML = '';
        if (totalPages > 1) {
            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.textContent = '‹';
            prevBtn.disabled = currentPage === 1;
            prevBtn.className = `px-3 py-1.5 rounded-xl text-xs font-bold border transition ${
                currentPage === 1
                    ? 'border-gray-200 text-gray-300 cursor-not-allowed'
                    : 'border-brand-border text-gray-700 hover:bg-brand-bg'
            }`;
            prevBtn.onclick = () => { currentPage--; applyFilterAndPagination(false); };
            paginationControls.appendChild(prevBtn);

            for (let p = 1; p <= totalPages; p++) {
                const pageBtn = document.createElement('button');
                pageBtn.type = 'button';
                pageBtn.textContent = p;
                pageBtn.className = `w-8 h-8 rounded-xl text-xs font-bold transition ${
                    p === currentPage
                        ? 'bg-brand text-white shadow-sm shadow-brand/20'
                        : 'bg-brand-bg text-gray-600 hover:bg-brand/10 hover:text-brand'
                }`;
                pageBtn.onclick = () => { currentPage = p; applyFilterAndPagination(false); };
                paginationControls.appendChild(pageBtn);
            }

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.textContent = '›';
            nextBtn.disabled = currentPage === totalPages;
            nextBtn.className = `px-3 py-1.5 rounded-xl text-xs font-bold border transition ${
                currentPage === totalPages
                    ? 'border-gray-200 text-gray-300 cursor-not-allowed'
                    : 'border-brand-border text-gray-700 hover:bg-brand-bg'
            }`;
            nextBtn.onclick = () => { currentPage++; applyFilterAndPagination(false); };
            paginationControls.appendChild(nextBtn);
        }
    }
}

document.addEventListener('DOMContentLoaded', () => applyFilterAndPagination(true));

// ═══════════════════════════════════════════════════════════════
// 4. MODAL KONFIRMASI HAPUS
// ═══════════════════════════════════════════════════════════════
let formIdToDelete = null;

function openDeleteModal(id, judul) {
    formIdToDelete = id;
    document.getElementById('deleteModalJudul').textContent = '"' + judul + '"';
    document.getElementById('deleteModal').classList.remove('hidden');
    document.getElementById('deleteModal').classList.add('flex');
}

function closeDeleteModal() {
    formIdToDelete = null;
    document.getElementById('deleteModal').classList.add('hidden');
    document.getElementById('deleteModal').classList.remove('flex');
}

function confirmDelete() {
    if (formIdToDelete) {
        document.getElementById('deleteForm-' + formIdToDelete).submit();
    }
}

document.getElementById('deleteModal').addEventListener('click', function (e) {
    if (e.target === this) closeDeleteModal();
});
</script>
@endsection