@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('subtitle', 'Ringkasan manajemen peserta, verifikasi pelatih, konten edukasi, dan ulasan')

@section('content')

<!-- Grid Statistik Utama (2x2 di HP, 4 kolom di Desktop) -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 mb-6 sm:mb-8">

    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Total Peserta</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-brand mt-1.5 sm:mt-2">{{ number_format($totalPengguna) }}</h2>
        <p class="text-[10px] sm:text-[11px] text-gray-400 mt-1.5 sm:mt-2 font-medium">{{ number_format($totalAkunAktif) }} Akun Aktif</p>
    </div>

    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Pelatih</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-emerald-600 mt-1.5 sm:mt-2">{{ number_format($totalCoach) }}</h2>
        <p class="text-[10px] sm:text-[11px] text-gray-400 mt-1.5 sm:mt-2 font-medium leading-snug">
            {{ $coachApproved }} Disetujui • <span class="text-amber-600 font-bold">{{ $coachPending }} Pending</span>
        </p>
    </div>

    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Konten Edukasi</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-purple mt-1.5 sm:mt-2">{{ number_format($totalKonten) }}</h2>
        <p class="text-[10px] sm:text-[11px] text-gray-400 mt-1.5 sm:mt-2 font-medium leading-snug">
            Video ({{ $kontenPerTipe['video_olahraga'] ?? 0 }}), Resep ({{ $kontenPerTipe['video_resep'] ?? 0 }}), Artikel ({{ $kontenPerTipe['artikel'] ?? 0 }})
        </p>
    </div>

    <div class="bg-white border border-brand-border p-4 sm:p-5 rounded-2xl shadow-sm">
        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase tracking-wider">Rating Pelatih</span>
        <div class="flex items-baseline gap-1.5 mt-1.5 sm:mt-2">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-brand-warm">{{ number_format($rataRating, 1) }}</h2>
            <span class="text-xs sm:text-sm font-bold text-amber-500">★ / 5.0</span>
        </div>
        <p class="text-[10px] sm:text-[11px] text-gray-400 mt-1.5 sm:mt-2 font-medium leading-snug">
            {{ number_format($totalUlasan) }} Ulasan ({{ $belumDibalas }} Belum Dibalas)
        </p>
    </div>

</div>

<!-- Shortcut Navigasi Cepat -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 mb-6 sm:mb-8">

    <a href="{{ route('admin.users.index') }}" class="p-5 sm:p-6 rounded-2xl bg-white border border-brand-border hover:border-brand hover:shadow-md transition group flex flex-col justify-between">
        <div>
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-brand/10 text-brand flex items-center justify-center mb-3 sm:mb-4 font-bold text-lg sm:text-xl">👥</div>
            <h2 class="text-sm sm:text-base font-bold text-gray-800 group-hover:text-brand transition">Kelola Akun Peserta</h2>
            <p class="text-xs text-gray-400 mt-1.5 sm:mt-2 leading-relaxed">Lihat profil peserta terdaftar, serta aktifkan atau nonaktifkan akun.</p>
        </div>
        <span class="mt-4 sm:mt-6 text-xs font-bold text-brand flex items-center gap-1">Buka Manajemen Peserta &rarr;</span>
    </a>

    <a href="{{ route('admin.coaches.index') }}" class="p-5 sm:p-6 rounded-2xl bg-white border border-brand-border hover:border-emerald-500 hover:shadow-md transition group flex flex-col justify-between">
        <div>
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3 sm:mb-4 font-bold text-lg sm:text-xl">🏅</div>
            <h2 class="text-sm sm:text-base font-bold text-gray-800 group-hover:text-emerald-600 transition">Verifikasi &amp; Daftar Pelatih</h2>
            <p class="text-xs text-gray-400 mt-1.5 sm:mt-2 leading-relaxed">Setujui pendaftaran pelatih baru dan pantau seluruh pelatih aktif.</p>
        </div>
        <span class="mt-4 sm:mt-6 text-xs font-bold text-emerald-600 flex items-center gap-1">Buka Manajemen Pelatih &rarr;</span>
    </a>

    <a href="{{ route('admin.ulasan.index') }}" class="p-5 sm:p-6 rounded-2xl bg-white border border-brand-border hover:border-brand-warm hover:shadow-md transition group flex flex-col justify-between">
        <div>
            <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-brand-warm/10 text-brand-warm flex items-center justify-center mb-3 sm:mb-4 font-bold text-lg sm:text-xl">⭐</div>
            <h2 class="text-sm sm:text-base font-bold text-gray-800 group-hover:text-brand-warm transition">Rating &amp; Ulasan Pelatih</h2>
            <p class="text-xs text-gray-400 mt-1.5 sm:mt-2 leading-relaxed">Evaluasi kinerja pelatih dari rating peserta dan berikan balasan resmi.</p>
        </div>
        <span class="mt-4 sm:mt-6 text-xs font-bold text-brand-warm flex items-center gap-1">Kelola Ulasan Pelatih &rarr;</span>
    </a>

</div>

<!-- Preview Ulasan Terbaru -->
<div class="bg-white border border-brand-border rounded-2xl p-4 sm:p-6 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
            <h3 class="text-sm sm:text-base font-extrabold text-gray-800">Ulasan Peserta Terbaru</h3>
            <p class="text-xs text-gray-400">Penilaian terbaru peserta terhadap pendampingan pelatih</p>
        </div>
        <a href="{{ route('admin.ulasan.index') }}" class="text-xs font-bold text-brand hover:underline">Lihat Semua &amp; Balas &rarr;</a>
    </div>

    @forelse ($ulasanTerbaru as $rev)
        <div class="py-3.5 border-b border-brand-border last:border-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <span class="text-xs font-extrabold text-gray-800">{{ $rev->user->nama_lengkap ?? 'Peserta' }}</span>
                    <span class="text-[11px] text-gray-400">untuk</span>
                    <span class="text-xs font-bold text-brand">{{ $rev->coach->nama ?? 'Pelatih' }}</span>
                    <span class="text-xs font-extrabold text-amber-500">
                        {{ str_repeat('★', $rev->rating) }}{{ str_repeat('☆', 5 - $rev->rating) }}
                    </span>
                </div>
                <p class="text-xs text-gray-600 mt-1 leading-relaxed">{{ $rev->ulasan ?: 'Memberikan rating tanpa komentar tambahan.' }}</p>
            </div>
            <div class="shrink-0">
                @if ($rev->balasan_admin)
                    <span class="inline-block px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">Sudah Dibalas</span>
                @else
                    <a href="{{ route('admin.ulasan.index', ['status' => 'belum_dibalas']) }}"
                       class="inline-block px-3 py-1.5 rounded-xl bg-brand/10 text-brand text-[11px] font-bold hover:bg-brand hover:text-white transition">
                        Balas Ulasan
                    </a>
                @endif
            </div>
        </div>
    @empty
        <p class="text-xs text-gray-400 text-center py-6">Belum ada rating atau ulasan dari peserta.</p>
    @endforelse
</div>

@endsection