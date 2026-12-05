@extends('layouts.app-user')
@section('title', 'Beranda')

@section('content')

@if (session('success'))
    <div class="mb-4 sm:mb-5 p-3.5 sm:p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-bold">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 sm:mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-bold">
        {{ session('error') }}
    </div>
@endif

@if ($notifikasiBelumDibaca->count())
    <div class="space-y-2 mb-4 sm:mb-5">
        @foreach ($notifikasiBelumDibaca as $notif)
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-stat-amberBg border border-stat-amber/30 rounded-2xl p-3.5 sm:p-4">
                <p class="text-xs sm:text-sm text-gray-700 leading-relaxed">{{ $notif->pesan }}</p>
                <form action="{{ route('user.notifikasi.read', $notif->id_notifikasi) }}" method="POST" class="self-end sm:self-auto shrink-0">
                    @csrf
                    <button class="text-xs font-bold text-brand hover:underline">Tandai dibaca</button>
                </form>
            </div>
        @endforeach
    </div>
@endif

@php
    $jamSekarang = (int) \Carbon\Carbon::now('Asia/Jakarta')->format('H');
    $namaDepan = explode(' ', trim($akun->nama_lengkap ?? 'Sobat GERAK'))[0];

    if ($jamSekarang >= 4 && $jamSekarang < 11) {
        $badgeWaktu = '☀️ Aktivitas Pagi';
        $judulSapaan = "Selamat Pagi, {$namaDepan}! Awali Hari dengan GERAK.";
        $saranAktivitas = 'Minum segelas air putih, lakukan pemanasan 5 menit, lalu mulai jalan cepat atau lari pagi untuk membakar kalori sejak awal hari.';
    } elseif ($jamSekarang >= 11 && $jamSekarang < 15) {
        $badgeWaktu = '🌤️ Aktivitas Siang';
        $judulSapaan = "Selamat Siang, {$namaDepan}! Jaga Energi & Pola Makan.";
        $saranAktivitas = 'Penuhi kebutuhan cairan tubuh, pilih menu makan siang bergizi seimbang tinggi protein, dan lakukan peregangan ringan di sela aktivitas.';
    } elseif ($jamSekarang >= 15 && $jamSekarang < 18) {
        $badgeWaktu = '🌅 Aktivitas Sore';
        $judulSapaan = "Selamat Sore, {$namaDepan}! Waktunya Latihan Fisik.";
        $saranAktivitas = 'Sore hari adalah waktu ideal untuk meningkatkan intensitas latihan kardio atau menyelesaikan target langkah harianmu.';
    } else {
        $badgeWaktu = '🌙 Waktu Pemulihan';
        $judulSapaan = "Selamat Malam, {$namaDepan}! Saatnya Istirahat & Evaluasi.";
        $saranAktivitas = 'Hindari makan berat menjelang tidur, lakukan pendinginan ringan, dan pastikan tidur 7–8 jam agar pemulihan otot maksimal.';
    }
@endphp

<div class="bg-gradient-to-r from-brand to-brand-dark rounded-2xl sm:rounded-3xl p-5 sm:p-8 text-white mb-5 sm:mb-6 shadow-sm">
    <div class="flex flex-wrap items-center gap-2 mb-2.5 sm:mb-3">
        <span class="inline-block bg-white/20 text-[11px] sm:text-xs font-bold px-3 py-1 rounded-full">{{ $badgeWaktu }}</span>
        @if ($target)
            <span class="inline-block bg-sky-300/25 text-[11px] sm:text-xs font-bold px-3 py-1 rounded-full">Target berat: {{ $target->berat_target }} kg</span>
        @endif
    </div>
    <h1 class="text-lg sm:text-2xl font-extrabold mb-1.5 leading-snug">{{ $judulSapaan }}</h1>
    <p class="text-white/90 text-xs sm:text-sm leading-relaxed">
        {{ $saranAktivitas }}
        @if (!$target)
            <span class="block mt-1 text-white/80 text-[11px] sm:text-xs">Atur target berat badanmu melalui aplikasi mobile GERAK untuk memantau progres otomatis.</span>
        @endif
    </p>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
    <div class="bg-stat-greenBg rounded-2xl p-4 sm:p-5">
        <div class="flex items-center gap-1.5 sm:gap-2 mb-1.5 sm:mb-2">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-stat-green shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M13 3a3 3 0 100 6 3 3 0 000-6zM6 21l3-9 4 3 3-6"/></svg>
            <span class="text-[11px] sm:text-xs font-bold text-gray-700 truncate">Langkah harian</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold text-gray-800">{{ number_format($totalLangkahHariIni) }}</p>
    </div>

    <div class="bg-stat-roseBg rounded-2xl p-4 sm:p-5">
        <div class="flex items-center gap-1.5 sm:gap-2 mb-1.5 sm:mb-2">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-stat-rose shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            <span class="text-[11px] sm:text-xs font-bold text-gray-700 truncate">Jarak tempuh</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold text-gray-800">
            {{ number_format($totalJarakHariIni, 2) }} <span class="text-xs sm:text-sm font-normal">km</span>
        </p>
    </div>

    <div class="bg-stat-amberBg rounded-2xl p-4 sm:p-5">
        <div class="flex items-center gap-1.5 sm:gap-2 mb-1.5 sm:mb-2">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-stat-amber shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
            <span class="text-[11px] sm:text-xs font-bold text-gray-700 truncate">Kalori terbakar</span>
        </div>
        <p class="text-xl sm:text-2xl font-extrabold text-gray-800">
            {{ number_format($totalKaloriHariIni) }} <span class="text-xs sm:text-sm font-normal">kkal</span>
        </p>
    </div>

    <div class="bg-stat-roseBg rounded-2xl p-4 sm:p-5">
        <div class="flex items-center gap-1.5 sm:gap-2 mb-1.5 sm:mb-2">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-stat-rose shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-3v2m0 16.5V21"/></svg>
            <span class="text-[11px] sm:text-xs font-bold text-gray-700 truncate">Berat dan BMI</span>
        </div>
        @if ($beratTerakhir)
            <p class="text-base sm:text-lg font-extrabold text-gray-800 leading-tight">
                {{ $beratTerakhir->berat_badan }} kg
                <span class="block sm:inline text-xs sm:text-sm font-normal text-gray-600">(BMI {{ $beratTerakhir->bmi }})</span>
            </p>
        @else
            <p class="text-xs sm:text-sm font-semibold text-gray-500">Belum ada data</p>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-5 sm:mb-6">
    <!-- Progres Target Berat Badan -->
    <div class="bg-white border border-brand-border rounded-2xl sm:rounded-3xl p-5 sm:p-6">
        <h3 class="font-bold text-gray-800 text-sm sm:text-base mb-3 sm:mb-4">Progres Target</h3>

        @if ($target && $beratTerakhir)
            <div class="flex items-end justify-between mb-2">
                <p class="text-2xl sm:text-3xl font-extrabold text-brand">{{ $progresTarget }}%</p>
                <p class="text-xs text-gray-400">
                    {{ $sudahTurun > 0 ? 'Turun ' . $sudahTurun . ' kg' : 'Belum ada penurunan' }}
                </p>
            </div>
            <div class="w-full h-3 bg-gray-100 rounded-full overflow-hidden mb-3">
                <div class="h-full bg-gradient-to-r from-brand to-stat-green rounded-full transition-all"
                     style="width: {{ $progresTarget }}%"></div>
            </div>
            <p class="text-xs text-gray-400">
                {{ $target->berat_awal }} kg &rarr; {{ $beratTerakhir->berat_badan }} kg &rarr; target {{ $target->berat_target }} kg
            </p>
        @else
            <p class="text-xs sm:text-sm text-gray-400 py-3 sm:py-4">
                Belum ada data berat badan. Catat berat badanmu melalui aplikasi mobile GERAK.
            </p>
        @endif

        <div class="mt-4 sm:mt-5 pt-3.5 sm:pt-4 border-t border-brand-border flex items-center justify-between">
            <span class="text-xs font-semibold text-gray-500">Sesi olahraga bulan ini</span>
            <span class="text-base sm:text-lg font-extrabold text-gray-800">{{ $totalSesiBulanIni }}x</span>
        </div>
    </div>

    <!-- Grafik Jarak 7 Hari Terakhir -->
    <div class="lg:col-span-2 bg-white border border-brand-border rounded-2xl sm:rounded-3xl p-5 sm:p-6">
        <h3 class="font-bold text-gray-800 text-sm sm:text-base mb-3 sm:mb-4">Jarak Tempuh 7 Hari Terakhir</h3>
        <div class="h-44 sm:h-48">
            <canvas id="chart7Hari"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('chart7Hari'), {
        type: 'bar',
        data: {
            labels: @json($labels7Hari),
            datasets: [{
                label: 'Jarak (km)',
                data: @json($data7Hari),
                backgroundColor: '#2F6FED',
                borderRadius: 8,
                maxBarThickness: 36,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => v + ' km' } },
                x: { grid: { display: false } }
            }
        }
    });
</script>

<!-- SECTION PENDAMPINGAN PELATIH, PROGRAM SELESAI & ULASAN -->
<div class="bg-brand-card border border-brand-border rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6">
    <div class="mb-4">
        <h3 class="font-bold text-gray-800 text-sm sm:text-base">Program Pendampingan &amp; Ulasan Pelatih</h3>
        <p class="text-xs text-gray-400 mt-0.5">Kelola status program pendampingan aktif, lihat profil lengkap pelatih, serta berikan atau perbarui ulasan setelah program selesai.</p>
    </div>

    {{-- 1. PROGRAM PENDAMPINGAN BERJALAN (AKTIF / MENUNGGU) --}}
    @if ($programBerjalan->isNotEmpty())
        <div class="mb-5">
            <p class="text-xs font-extrabold uppercase tracking-wider text-brand mb-2.5">Pendampingan Saat Ini</p>
            <div class="space-y-3">
                @foreach ($programBerjalan as $rel)
                    @php
                        $pelatih = $rel->coach;
                        $avgRating = $pelatih->reviews_count > 0 ? number_format((float) $pelatih->reviews_avg_rating, 1) : '0.0';
                    @endphp
                    <div class="border border-brand-border rounded-2xl p-4 sm:p-5 bg-white">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3.5 min-w-0">
                                @if ($pelatih->foto_profil_url)
                                    <img src="{{ $pelatih->foto_profil_url }}" alt="{{ $pelatih->nama }}"
                                         class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border border-brand-border shrink-0">
                                @else
                                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-brand/10 text-brand flex items-center justify-center font-extrabold text-base shrink-0">
                                        {{ strtoupper(substr($pelatih->nama, 0, 1)) }}
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-extrabold text-gray-800">{{ $pelatih->nama }}</p>
                                        @if ($rel->status === 'active')
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">Aktif Mendampingi</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold">Menunggu Persetujuan</span>
                                        @endif
                                        @if (!empty($pelatih->file_sertifikat))
                                            <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold">✓ Tersertifikasi</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        {{ implode(' • ', $pelatih->spesialisasi_list ?: ['Pelatih Olahraga Kebugaran']) }}
                                    </p>
                                    <div class="flex flex-wrap items-center gap-3 mt-1.5 text-[11px] text-gray-500">
                                        <span class="font-bold text-amber-600">★ {{ $avgRating }} ({{ $pelatih->reviews_count }} ulasan)</span>
                                        @if ($pelatih->lama_pengalaman)
                                            <span>• Pengalaman {{ $pelatih->lama_pengalaman }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        onclick="bukaModalCoach('modal-coach-{{ $pelatih->id }}')"
                                        class="px-3.5 py-2 rounded-xl border border-brand-border bg-brand-bg text-gray-700 text-xs font-bold hover:bg-gray-100 transition">
                                    Profil &amp; Ulasan
                                </button>

                                @if ($rel->status === 'active')
                                    <form method="POST"
                                          action="{{ route('user.program.selesai', $rel->id) }}"
                                          onsubmit="return confirm('Tandai program pendampingan bersama Pelatih {{ addslashes($pelatih->nama) }} sebagai selesai? Setelah selesai, kamu dapat memberikan rating dan ulasan.')">
                                        @csrf
                                        <button type="submit"
                                                class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                                            ✓ Program Selesai
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- 2. RIWAYAT PROGRAM SELESAI & FORMULIR RATING/ULASAN --}}
    @if ($programSelesai->isNotEmpty())
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-gray-600 mb-2.5">Riwayat Program Selesai &amp; Penilaian</p>
            <div class="space-y-4">
                @foreach ($programSelesai as $rel)
                    @php
                        $pelatih = $rel->coach;
                        $existingReview = $rel->review;
                        $currentRating = $existingReview ? (int) $existingReview->rating : 5;
                        $avgRating = $pelatih->reviews_count > 0 ? number_format((float) $pelatih->reviews_avg_rating, 1) : '0.0';
                    @endphp
                    <div class="border border-brand-border rounded-2xl p-4 sm:p-5 bg-brand-bg/40">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 mb-3.5">
                            <div class="flex items-center gap-3">
                                @if ($pelatih->foto_profil_url)
                                    <img src="{{ $pelatih->foto_profil_url }}" alt="{{ $pelatih->nama }}"
                                         class="w-11 h-11 rounded-2xl object-cover border border-brand-border shrink-0">
                                @else
                                    <div class="w-11 h-11 rounded-2xl bg-brand/10 text-brand flex items-center justify-center font-extrabold text-sm shrink-0">
                                        {{ strtoupper(substr($pelatih->nama, 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-extrabold text-gray-800">{{ $pelatih->nama }}</p>
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[11px] font-bold">
                                            Selesai {{ $rel->completed_at ? $rel->completed_at->translatedFormat('d M Y') : '' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        {{ implode(' • ', $pelatih->spesialisasi_list ?: ['Pelatih Olahraga Kebugaran']) }}
                                        • <span class="font-bold text-amber-600">★ {{ $avgRating }} ({{ $pelatih->reviews_count }})</span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 self-start sm:self-auto">
                                <button type="button"
                                        onclick="bukaModalCoach('modal-coach-{{ $pelatih->id }}')"
                                        class="px-3 py-1.5 rounded-xl border border-brand-border bg-white text-gray-700 text-xs font-bold hover:bg-gray-50 transition">
                                    Lihat Profil &amp; Ulasan
                                </button>
                                @if ($existingReview)
                                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                                        Dinilai {{ $existingReview->rating }} ★
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if ($existingReview)
                            {{-- Tampilan Ulasan Tersimpan + Tombol Edit & Hapus --}}
                            <div id="review-display-{{ $existingReview->id }}" class="bg-white border border-brand-border rounded-xl p-3.5 sm:p-4">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <div class="text-amber-500 text-xs font-extrabold">
                                        @for ($s = 1; $s <= 5; $s++)
                                            {{ $s <= $existingReview->rating ? '★' : '☆' }}
                                        @endfor
                                        <span class="text-gray-500 font-semibold ml-1">({{ $existingReview->rating }}/5)</span>
                                    </div>
                                    <span class="text-[11px] text-gray-400">
                                        {{ $existingReview->updated_at?->translatedFormat('d M Y, H:i') }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-700 leading-relaxed">
                                    {{ $existingReview->ulasan ?: 'Tidak ada catatan teks ulasan.' }}
                                </p>

                                <div class="flex flex-wrap items-center justify-end gap-2 mt-3 pt-2.5 border-t border-brand-border/70">
                                    <button type="button"
                                            onclick="toggleEditUlasan({{ $existingReview->id }}, true)"
                                            class="px-3.5 py-1.5 rounded-lg bg-brand/10 text-brand text-xs font-bold hover:bg-brand/20 transition">
                                        Edit Ulasan
                                    </button>
                                    <form method="POST"
                                          action="{{ route('user.ulasan.destroy', $existingReview->id) }}"
                                          onsubmit="return confirm('Hapus ulasan ini? Rating rata-rata pelatih akan otomatis diperbarui.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3.5 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100 transition">
                                            Hapus Ulasan
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- Form Edit Ulasan (Tersembunyi secara default) --}}
                            <form id="review-edit-{{ $existingReview->id }}"
                                  method="POST"
                                  action="{{ route('user.ulasan.update', $existingReview->id) }}"
                                  class="hidden space-y-3 bg-white border border-brand/30 rounded-xl p-3.5 sm:p-4">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Ubah Rating (1 - 5 Bintang)</label>
                                    <div class="grid grid-cols-5 sm:flex sm:flex-wrap gap-1.5 sm:gap-2">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="rating" value="{{ $star }}" class="peer sr-only" {{ $currentRating === $star ? 'checked' : '' }}>
                                                <span class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2 sm:px-3.5 py-2 rounded-xl border border-brand-border bg-white text-xs font-bold text-gray-600 peer-checked:bg-amber-400 peer-checked:text-white peer-checked:border-amber-400 transition">
                                                    {{ $star }} ★
                                                </span>
                                            </label>
                                        @endfor
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Ubah Ulasan</label>
                                    <textarea name="ulasan" rows="2"
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-white text-xs focus:outline-none focus:border-brand">{{ $existingReview->ulasan }}</textarea>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <button type="button"
                                            onclick="toggleEditUlasan({{ $existingReview->id }}, false)"
                                            class="px-4 py-2 rounded-xl border border-brand-border text-gray-600 text-xs font-bold hover:bg-gray-50 transition">
                                        Batal
                                    </button>
                                    <button type="submit"
                                            class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-dark transition">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        @else
                            {{-- Form Kirim Ulasan Baru --}}
                            <form method="POST" action="{{ route('user.ulasan.store') }}" class="space-y-3">
                                @csrf
                                <input type="hidden" name="coach_user_id" value="{{ $rel->id }}">

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Rating (1 - 5 Bintang)</label>
                                    <div class="grid grid-cols-5 sm:flex sm:flex-wrap gap-1.5 sm:gap-2">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="rating" value="{{ $star }}" class="peer sr-only" {{ $star === 5 ? 'checked' : '' }}>
                                                <span class="w-full sm:w-auto inline-flex items-center justify-center gap-1 px-2 sm:px-3.5 py-2 rounded-xl border border-brand-border bg-white text-xs font-bold text-gray-600 peer-checked:bg-amber-400 peer-checked:text-white peer-checked:border-amber-400 transition">
                                                    {{ $star }} ★
                                                </span>
                                            </label>
                                        @endfor
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Ulasan Pengalaman Latihan</label>
                                    <textarea name="ulasan" rows="2"
                                              placeholder="Ceritakan bagaimana pelatih membantumu selama program pendampingan..."
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-white text-xs focus:outline-none focus:border-brand"></textarea>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-dark transition">
                                        Kirim Rating &amp; Ulasan
                                    </button>
                                </div>
                            </form>
                        @endif

                        @if ($existingReview && $existingReview->balasan_admin)
                            <div class="mt-3 p-3.5 sm:p-4 rounded-xl bg-white border border-brand/20">
                                <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                                    <span class="text-xs font-extrabold text-brand">Balasan dari Admin GERAK</span>
                                    @if ($existingReview->dibalas_pada)
                                        <span class="text-[11px] text-gray-400">{{ $existingReview->dibalas_pada->translatedFormat('d M Y, H:i') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-700 leading-relaxed">{{ $existingReview->balasan_admin }}</p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($programBerjalan->isEmpty() && $programSelesai->isEmpty())
        <div class="text-center py-6 px-3 border border-dashed border-brand-border rounded-2xl">
            <p class="text-sm font-semibold text-gray-600">Kamu belum memiliki riwayat pendampingan Pelatih</p>
            <p class="text-xs text-gray-400 mt-1">Ajukan pendampingan pelatih melalui aplikasi mobile GERAK untuk mendapatkan rekomendasi jadwal olahraga, menyelesaikan program, dan memberikan ulasan.</p>
        </div>
    @endif
</div>

{{-- MODAL DETAIL PROFIL PUBLIK PELATIH & DAFTAR SEMUA ULASAN --}}
@php
    $uniqueCoaches = $programBerjalan->pluck('coach')
        ->merge($programSelesai->pluck('coach'))
        ->filter()
        ->unique('id');
@endphp

@foreach ($uniqueCoaches as $modalCoach)
    @php
        $modalAvg = $modalCoach->reviews_count > 0 ? number_format((float) $modalCoach->reviews_avg_rating, 1) : '0.0';
    @endphp
    <div id="modal-coach-{{ $modalCoach->id }}"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 overflow-y-auto"
         onclick="if (event.target === this) tutupModalCoach('modal-coach-{{ $modalCoach->id }}')">
        <div class="bg-white rounded-3xl max-w-xl w-full max-h-[88vh] overflow-y-auto p-5 sm:p-6 shadow-xl border border-brand-border">
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-brand-border">
                <div class="flex items-center gap-3.5">
                    @if ($modalCoach->foto_profil_url)
                        <img src="{{ $modalCoach->foto_profil_url }}" alt="{{ $modalCoach->nama }}"
                             class="w-16 h-16 rounded-2xl object-cover border border-brand-border shrink-0">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-brand/10 text-brand flex items-center justify-center font-extrabold text-xl shrink-0">
                            {{ strtoupper(substr($modalCoach->nama, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="text-base font-extrabold text-gray-800">{{ $modalCoach->nama }}</h4>
                            @if (!empty($modalCoach->file_sertifikat))
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold">✓ Tersertifikasi</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $modalCoach->jenis_kelamin === 'L' ? 'Laki-laki' : ($modalCoach->jenis_kelamin === 'P' ? 'Perempuan' : 'Pelatih GERAK') }}
                            @if ($modalCoach->usia)
                                • {{ $modalCoach->usia }} tahun
                            @endif
                        </p>
                        <p class="text-xs font-bold text-amber-600 mt-1">
                            ★ {{ $modalAvg }} / 5.0 ({{ $modalCoach->reviews_count }} ulasan peserta)
                        </p>
                    </div>
                </div>
                <button type="button"
                        onclick="tutupModalCoach('modal-coach-{{ $modalCoach->id }}')"
                        class="p-2 rounded-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700 text-sm font-bold">
                    ✕
                </button>
            </div>

            <div class="py-4 space-y-3 border-b border-brand-border text-xs">
                <div>
                    <p class="font-bold text-gray-500 mb-1">Spesialisasi Kepelatihan</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($modalCoach->spesialisasi_list ?: ['Pelatih Olahraga Kebugaran'] as $sp)
                            <span class="px-2.5 py-1 rounded-lg bg-brand/10 text-brand font-bold">{{ $sp }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl bg-brand-bg">
                        <p class="text-gray-400 font-semibold">Pendidikan Terakhir</p>
                        <p class="font-bold text-gray-800 mt-0.5">{{ $modalCoach->pendidikan_terakhir ?: '-' }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-brand-bg">
                        <p class="text-gray-400 font-semibold">Lama Pengalaman</p>
                        <p class="font-bold text-gray-800 mt-0.5">{{ $modalCoach->lama_pengalaman ?: '-' }}</p>
                    </div>
                </div>

                <div>
                    <p class="font-bold text-gray-500 mb-1">Pengalaman &amp; Metode Melatih</p>
                    <p class="text-gray-700 leading-relaxed bg-brand-bg p-3 rounded-xl">
                        {{ $modalCoach->deskripsi_pengalaman ?: ($modalCoach->bio ?: 'Pelatih terverifikasi GERAK.') }}
                    </p>
                </div>
            </div>

            <div class="pt-4">
                <h5 class="text-xs font-extrabold uppercase tracking-wider text-gray-600 mb-3">
                    Ulasan Peserta ({{ $modalCoach->reviews->count() }})
                </h5>

                @forelse ($modalCoach->reviews->sortByDesc('created_at') as $rev)
                    <div class="p-3.5 rounded-2xl border border-brand-border bg-brand-bg/50 mb-2.5 last:mb-0">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-xs font-bold text-gray-800">{{ $rev->user?->nama_lengkap ?? 'Peserta GERAK' }}</span>
                            <span class="text-xs font-extrabold text-amber-500">
                                {{ str_repeat('★', (int) $rev->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $rev->rating)) }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed">{{ $rev->ulasan ?: 'Memberikan penilaian bintang tanpa catatan tambahan.' }}</p>
                        <p class="text-[10px] text-gray-400 mt-1">{{ $rev->created_at?->translatedFormat('d M Y') }}</p>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 text-center py-4">Belum ada ulasan untuk pelatih ini.</p>
                @endforelse
            </div>
        </div>
    </div>
@endforeach

<script>
    function bukaModalCoach(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function tutupModalCoach(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function toggleEditUlasan(reviewId, isEditing) {
        const displayEl = document.getElementById('review-display-' + reviewId);
        const editEl = document.getElementById('review-edit-' + reviewId);
        if (!displayEl || !editEl) return;
        if (isEditing) {
            displayEl.classList.add('hidden');
            editEl.classList.remove('hidden');
        } else {
            editEl.classList.add('hidden');
            displayEl.classList.remove('hidden');
        }
    }
</script>

<div class="bg-brand-card border border-brand-border rounded-2xl sm:rounded-3xl p-5 sm:p-6">
    <div class="flex items-center justify-between gap-2 mb-4">
        <h3 class="font-bold text-gray-800 text-sm sm:text-base">Riwayat aktifitas terakhir</h3>
        <a href="{{ route('user.rekap.index') }}" data-smooth-nav class="text-xs sm:text-sm font-bold text-brand hover:underline shrink-0">Lihat semua rekap</a>
    </div>
    @php $riwayatTerakhir = $akun->riwayatOlahraga()->latest('tanggal_waktu')->take(5)->get(); @endphp
    @forelse ($riwayatTerakhir as $r)
        <div class="flex items-center justify-between gap-3 py-3 border-b border-brand-border last:border-0">
            <div class="min-w-0">
                <p class="text-sm font-bold text-gray-800">{{ $r->jarak_km }} km</p>
                <p class="text-xs text-gray-400 truncate">{{ \Carbon\Carbon::parse($r->tanggal_waktu)->translatedFormat('d M Y, H:i') }}</p>
            </div>
            <span class="text-xs font-bold bg-stat-amberBg text-stat-amber px-3 py-1 rounded-full shrink-0">{{ $r->kalori_terbakar }} kkal</span>
        </div>
    @empty
        <p class="text-sm text-gray-400 text-center py-8">Belum ada riwayat olahraga</p>
    @endforelse
</div>
@endsection