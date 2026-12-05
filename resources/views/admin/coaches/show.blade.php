@extends('layouts.admin')

@section('title', 'Detail Informasi Coach')
@section('subtitle', 'Verifikasi identitas, kualifikasi dokumen, status akun, dan ulasan Coach')

@section('content')
<div class="mb-5">
    <a href="{{ route('admin.coaches.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-brand hover:underline">
        ← Kembali ke Daftar Coach
    </a>
</div>

@if (session('success'))
    <div class="mb-6 p-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
        {{ $errors->first() }}
    </div>
@endif

@php
    $avgRating = $coach->reviews_count > 0 ? number_format((float) $coach->reviews_avg_rating, 1) : '0.0';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kolom Kiri: Biodata, Kualifikasi, Dokumen & Ulasan Coach -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white border border-brand-border rounded-3xl p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-brand-border pb-5">
                <div class="flex items-start gap-4">
                    @if ($coach->foto_profil_url)
                        <img src="{{ $coach->foto_profil_url }}" alt="{{ $coach->nama }}"
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border border-brand-border shrink-0">
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-brand/10 text-brand flex items-center justify-center font-extrabold text-xl shrink-0">
                            {{ strtoupper(substr($coach->nama, 0, 1)) }}
                        </div>
                    @endif

                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-extrabold text-gray-800">{{ $coach->nama }}</h2>
                            @if (!empty($coach->file_sertifikat))
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700">✓ Tersertifikasi</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $coach->akun->email ?? '-' }}</p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            @foreach ($coach->spesialisasi_list ?: ['Pelatih Kebugaran & Diet'] as $sp)
                                <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-brand text-[11px] font-bold">{{ $sp }}</span>
                            @endforeach
                        </div>
                        <p class="text-xs font-bold text-amber-600 mt-2">
                            ★ {{ $avgRating }} / 5.0 ({{ $coach->reviews_count }} ulasan) • {{ $coach->active_clients_count }} Klien Aktif
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if ($coach->status_verifikasi === 'approved')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">Approved</span>
                    @elseif ($coach->status_verifikasi === 'rejected')
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-600">Rejected</span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Pending Verifikasi</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div class="p-3.5 rounded-2xl bg-brand-bg">
                    <p class="text-gray-400 font-semibold">Tempat, Tanggal Lahir</p>
                    <p class="text-gray-800 font-bold mt-1">
                        {{ $coach->tempat_lahir ?: '-' }},
                        {{ $coach->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}
                        @if ($coach->usia)
                            ({{ $coach->usia }} thn)
                        @endif
                    </p>
                </div>
                <div class="p-3.5 rounded-2xl bg-brand-bg">
                    <p class="text-gray-400 font-semibold">Jenis Kelamin &amp; No. HP</p>
                    <p class="text-gray-800 font-bold mt-1">
                        {{ $coach->jenis_kelamin === 'L' ? 'Laki-laki' : ($coach->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}
                        • {{ $coach->no_hp ?: '-' }}
                    </p>
                </div>
                <div class="p-3.5 rounded-2xl bg-brand-bg">
                    <p class="text-gray-400 font-semibold">Pendidikan Terakhir</p>
                    <p class="text-gray-800 font-bold mt-1">{{ $coach->pendidikan_terakhir ?: '-' }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-brand-bg">
                    <p class="text-gray-400 font-semibold">Lama Pengalaman Melatih</p>
                    <p class="text-gray-800 font-bold mt-1">{{ $coach->lama_pengalaman ?: '-' }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-brand-bg">
                    <p class="text-gray-400 font-semibold">Tanggal Pendaftaran</p>
                    <p class="text-gray-800 font-bold mt-1">{{ $coach->created_at?->translatedFormat('d M Y, H:i') }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-brand-bg">
                    <p class="text-gray-400 font-semibold">Waktu Verifikasi</p>
                    <p class="text-gray-800 font-bold mt-1">{{ $coach->verified_at ? $coach->verified_at->translatedFormat('d M Y, H:i') : 'Belum diverifikasi' }}</p>
                </div>
            </div>

            @if ($coach->deskripsi_pengalaman || $coach->bio)
                <div class="p-4 rounded-2xl bg-brand-bg text-xs space-y-2">
                    <p class="text-gray-400 font-semibold">Deskripsi Pengalaman &amp; Metode Melatih</p>
                    <p class="text-gray-700 leading-relaxed">{{ $coach->deskripsi_pengalaman ?: $coach->bio }}</p>
                </div>
            @endif

            @if ($coach->status_verifikasi === 'rejected' && $coach->alasan_penolakan)
                <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-700">
                    <p class="font-extrabold">Alasan Penolakan Sebelumnya:</p>
                    <p class="mt-1">{{ $coach->alasan_penolakan }}</p>
                </div>
            @endif
        </div>

        <!-- Kartu Dokumen Verifikasi Kualifikasi (Privat) -->
        <div class="bg-white border border-brand-border rounded-3xl p-6 space-y-4">
            <div>
                <h3 class="text-sm font-extrabold text-gray-800">Dokumen Verifikasi Kualifikasi</h3>
                <p class="text-xs text-gray-400 mt-0.5">Periksa keaslian identitas dan dokumen kualifikasi pelatih sebelum menyetujui pendaftaran.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 text-xs">
                <!-- KTP -->
                <div class="p-4 rounded-2xl border border-brand-border bg-brand-bg/50 flex flex-col justify-between gap-3">
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded-md bg-rose-50 text-rose-600 text-[10px] font-extrabold mb-1.5">Wajib</span>
                        <p class="font-extrabold text-gray-800">Kartu Tanda Penduduk (KTP)</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">{{ !empty($coach->file_ktp) ? 'File terlampir' : 'Belum diunggah' }}</p>
                    </div>
                    @if (!empty($coach->file_ktp))
                        <a href="{{ route('admin.coaches.dokumen', ['id' => $coach->id, 'jenis' => 'ktp']) }}"
                           target="_blank"
                           class="w-full text-center py-2 px-3 rounded-xl bg-brand text-white font-bold hover:bg-brand-dark transition">
                            Lihat Dokumen KTP ↗
                        </a>
                    @else
                        <span class="w-full text-center py-2 px-3 rounded-xl bg-gray-100 text-gray-400 font-bold">Tidak Ada File</span>
                    @endif
                </div>

                <!-- Ijazah -->
                <div class="p-4 rounded-2xl border border-brand-border bg-brand-bg/50 flex flex-col justify-between gap-3">
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded-md bg-rose-50 text-rose-600 text-[10px] font-extrabold mb-1.5">Wajib</span>
                        <p class="font-extrabold text-gray-800">Ijazah Pendidikan Terakhir</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">{{ !empty($coach->file_ijazah) ? 'File terlampir' : 'Belum diunggah' }}</p>
                    </div>
                    @if (!empty($coach->file_ijazah))
                        <a href="{{ route('admin.coaches.dokumen', ['id' => $coach->id, 'jenis' => 'ijazah']) }}"
                           target="_blank"
                           class="w-full text-center py-2 px-3 rounded-xl bg-brand text-white font-bold hover:bg-brand-dark transition">
                            Lihat Dokumen Ijazah ↗
                        </a>
                    @else
                        <span class="w-full text-center py-2 px-3 rounded-xl bg-gray-100 text-gray-400 font-bold">Tidak Ada File</span>
                    @endif
                </div>

                <!-- Sertifikat -->
                <div class="p-4 rounded-2xl border border-brand-border bg-brand-bg/50 flex flex-col justify-between gap-3">
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 text-[10px] font-extrabold mb-1.5">Opsional</span>
                        <p class="font-extrabold text-gray-800">Sertifikat / Lisensi Pelatih</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">{{ !empty($coach->file_sertifikat) ? 'File terlampir' : 'Tidak melampirkan' }}</p>
                    </div>
                    @if (!empty($coach->file_sertifikat))
                        <a href="{{ route('admin.coaches.dokumen', ['id' => $coach->id, 'jenis' => 'sertifikat']) }}"
                           target="_blank"
                           class="w-full text-center py-2 px-3 rounded-xl bg-sky-600 text-white font-bold hover:bg-sky-700 transition">
                            Lihat Sertifikat ↗
                        </a>
                    @else
                        <span class="w-full text-center py-2 px-3 rounded-xl bg-gray-100 text-gray-400 font-bold">Tidak Dilampirkan</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kartu Daftar Ulasan & Balasan Admin -->
        <div class="bg-white border border-brand-border rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-extrabold text-gray-800">Ulasan &amp; Penilaian Peserta ({{ $coach->reviews->count() }})</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Rata-rata rating: <span class="font-bold text-amber-600">★ {{ $avgRating }} / 5.0</span></p>
                </div>
            </div>

            @forelse ($coach->reviews->sortByDesc('created_at') as $rev)
                <div class="p-4 rounded-2xl border border-brand-border bg-brand-bg/40 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-extrabold text-gray-800">{{ $rev->user?->nama_lengkap ?? 'Peserta GERAK' }}</span>
                            <span class="text-amber-500 font-extrabold ml-2">
                                {{ str_repeat('★', (int) $rev->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $rev->rating)) }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] text-gray-400">{{ $rev->created_at?->translatedFormat('d M Y, H:i') }}</span>
                            <form method="POST"
                                  action="{{ route('admin.coaches.reviews.destroy', $rev->id) }}"
                                  onsubmit="return confirm('Hapus ulasan peserta ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 font-bold hover:bg-red-100 transition">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <p class="text-gray-700 leading-relaxed">{{ $rev->ulasan ?: 'Memberikan penilaian bintang tanpa catatan tambahan.' }}</p>

                    <form method="POST" action="{{ route('admin.coaches.reviews.reply', $rev->id) }}" class="flex flex-col sm:flex-row gap-2 pt-2 border-t border-brand-border/70">
                        @csrf
                        <input type="text"
                               name="balasan_admin"
                               value="{{ $rev->balasan_admin }}"
                               placeholder="Tulis balasan resmi Admin GERAK untuk ulasan ini..."
                               class="flex-1 px-3 py-2 rounded-xl border border-brand-border bg-white text-xs focus:outline-none focus:border-brand">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand text-white font-bold hover:bg-brand-dark transition shrink-0">
                            {{ $rev->balasan_admin ? 'Perbarui Balasan' : 'Balas Ulasan' }}
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-gray-400 text-center py-6 border border-dashed border-brand-border rounded-2xl">
                    Belum ada ulasan dari peserta untuk Coach ini.
                </p>
            @endforelse
        </div>
    </div>

    <!-- Kolom Kanan: Panel Keputusan Admin -->
    <div class="bg-white border border-brand-border rounded-3xl p-6 space-y-5 h-fit">
        <h3 class="text-sm font-extrabold text-gray-800">Keputusan &amp; Kontrol Akun</h3>

        <form action="{{ route('admin.coaches.approve', $coach->id) }}" method="POST">
            @csrf
            <button type="submit" class="w-full py-2.5 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-extrabold transition">
                ✓ Approve Pendaftaran Coach
            </button>
        </form>

        <form action="{{ route('admin.coaches.reject', $coach->id) }}" method="POST" class="space-y-2.5 pt-2 border-t border-brand-border">
            @csrf
            <label class="block text-xs font-bold text-gray-700">Tolak Pendaftaran (Wajib Alasan)</label>
            <textarea name="alasan_penolakan" rows="3" required
                      placeholder="Tuliskan alasan penolakan pendaftaran..."
                      class="w-full rounded-2xl border border-brand-border p-3 text-xs focus:outline-none focus:border-red-400">{{ old('alasan_penolakan') }}</textarea>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white text-xs font-extrabold transition">
                ✕ Reject Pendaftaran Coach
            </button>
        </form>

        <div class="pt-3 border-t border-brand-border">
            <form action="{{ route('admin.coaches.toggle', $coach->id) }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-xl border border-brand-border text-xs font-bold text-gray-700 hover:border-brand hover:text-brand transition">
                    {{ ($coach->akun->status_akun ?? 'aktif') === 'aktif' ? 'Nonaktifkan Akun Coach' : 'Aktifkan Kembali Akun Coach' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection