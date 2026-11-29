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

<!-- SECTION RATING & ULASAN PELATIH PENDAMPING -->
<div class="bg-brand-card border border-brand-border rounded-2xl sm:rounded-3xl p-5 sm:p-6 mb-5 sm:mb-6">
    <div class="mb-4">
        <h3 class="font-bold text-gray-800 text-sm sm:text-base">Penilaian &amp; Ulasan Pelatih Pendamping</h3>
        <p class="text-xs text-gray-400 mt-0.5">Berikan rating maksimal 5 bintang dan ulasan untuk pelatih yang mendampingimu</p>
    </div>

    @forelse ($pelatihPendamping as $pelatih)
        @php
            $existingReview = $ulasanSaya->get($pelatih->id);
            $currentRating = $existingReview ? (int) $existingReview->rating : 5;
        @endphp
        <div class="border border-brand-border rounded-2xl p-4 sm:p-5 mb-4 last:mb-0 bg-brand-bg/40">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <p class="text-sm font-extrabold text-gray-800">{{ $pelatih->nama }}</p>
                    <p class="text-xs text-gray-500">{{ $pelatih->spesialisasi ?? 'Pelatih Kebugaran & Latihan' }}</p>
                </div>
                @if ($existingReview)
                    <span class="self-start sm:self-auto px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                        Sudah Dinilai ({{ $existingReview->rating }} ★)
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('user.ulasan.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="coach_id" value="{{ $pelatih->id }}">

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Rating (1 - 5 Bintang)</label>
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
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Ulasan Pengalaman Latihan</label>
                    <textarea name="ulasan" rows="2"
                              placeholder="Ceritakan bagaimana pelatih membantumu dalam menyusun jadwal & program latihan..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-white text-xs focus:outline-none focus:border-brand">{{ old('ulasan', $existingReview?->ulasan) }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-brand text-white text-xs font-bold hover:bg-brand-dark transition">
                        {{ $existingReview ? 'Perbarui Ulasan' : 'Kirim Rating & Ulasan' }}
                    </button>
                </div>
            </form>

            @if ($existingReview && $existingReview->balasan_admin)
                <div class="mt-4 p-3.5 sm:p-4 rounded-xl bg-white border border-brand/20">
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
    @empty
        <div class="text-center py-6 px-3 border border-dashed border-brand-border rounded-2xl">
            <p class="text-sm font-semibold text-gray-600">Kamu belum terhubung dengan Pelatih pendamping</p>
            <p class="text-xs text-gray-400 mt-1">Ajukan pendampingan pelatih melalui aplikasi mobile GERAK untuk mendapatkan rekomendasi jadwal olahraga dan memberikan ulasan.</p>
        </div>
    @endforelse
</div>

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