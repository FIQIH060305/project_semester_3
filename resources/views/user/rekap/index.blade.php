@extends('layouts.app-user')
@section('title', 'Rekapan Aktivitas')

@section('content')
@php
    $selectedBulan = $bulan ?? (int) request('bulan', now()->month);
    $selectedTahun = $tahun ?? (int) request('tahun', now()->year);
@endphp

<!-- Notifikasi Toast Unduh PDF (Responsif di HP & Desktop) -->
<div id="pdfToast" class="fixed bottom-20 md:bottom-5 left-4 right-4 sm:left-auto sm:right-5 z-50 hidden sm:max-w-sm rounded-2xl border px-4 py-3.5 shadow-lg transition-all">
    <div class="flex items-start gap-3">
        <span id="pdfToastIcon" class="text-lg leading-none mt-0.5">✅</span>
        <div class="flex-1 min-w-0">
            <p id="pdfToastTitle" class="text-sm font-extrabold"></p>
            <p id="pdfToastMsg" class="text-xs mt-0.5 break-words"></p>
        </div>
        <button type="button" onclick="hidePdfToast()" class="text-xs font-bold opacity-60 hover:opacity-100 shrink-0">✕</button>
    </div>
</div>

<!-- Header & Filter Bulan / Tahun -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between mb-5 sm:mb-6 gap-3 sm:gap-4">
    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-gray-800 leading-snug">
            Rekapan <span class="bg-gradient-to-r from-brand to-sky-400 bg-clip-text text-transparent">Aktivitas</span> &amp; Berat Badan
        </h1>
        <p class="text-xs text-gray-500 mt-1">Periode terpilih: <span class="font-bold text-gray-700">{{ $namaBulanTahun }}</span></p>
    </div>

    <form method="GET" action="{{ route('user.rekap.index') }}" class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
        <select name="bulan" onchange="this.form.submit()" class="w-full sm:w-auto bg-white border border-brand-border rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 focus:outline-none focus:border-brand">
            @foreach (range(1, 12) as $b)
                <option value="{{ $b }}" {{ $b == $selectedBulan ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::create()->month($b)->translatedFormat('F') }}
                </option>
            @endforeach
        </select>

        <select name="tahun" onchange="this.form.submit()" class="w-full sm:w-auto bg-white border border-brand-border rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 focus:outline-none focus:border-brand">
            @foreach ($daftarTahun ?? range(now()->year, now()->year - 2) as $t)
                <option value="{{ $t }}" {{ $t == $selectedTahun ? 'selected' : '' }}>
                    Tahun {{ $t }}
                </option>
            @endforeach
        </select>
    </form>
</div>

<!-- Blok Statistik Perkembangan Berat Badan Bulanan -->
<div class="bg-gradient-to-r from-sky-50 to-blue-50 border border-sky-200 rounded-2xl sm:rounded-3xl p-4 sm:p-6 mb-5 sm:mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
            <span class="inline-block text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-sky-700 bg-sky-100 px-3 py-1 rounded-full">
                Perkembangan Berat Badan
            </span>
            <h2 class="text-sm sm:text-base font-extrabold text-gray-800 mt-1.5">Ringkasan Berat Badan Bulan {{ $namaBulanTahun }}</h2>
        </div>
        @if (!empty($statistikBerat['tersedia']))
            <span class="text-[11px] sm:text-xs font-semibold text-gray-500">
                Berdasarkan {{ $statistikBerat['jumlah_catatan'] }} catatan berat badan
            </span>
        @endif
    </div>

    @if (!empty($statistikBerat['tersedia']))
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-sky-100">
                <p class="text-[10px] sm:text-xs font-bold text-gray-500">BERAT AWAL BULAN</p>
                <p class="text-lg sm:text-2xl font-extrabold text-gray-800 mt-1">
                    {{ number_format($statistikBerat['berat_awal'], 2, ',', '.') }} <span class="text-xs sm:text-sm font-semibold text-gray-500">kg</span>
                </p>
                <p class="text-[10px] sm:text-[11px] text-gray-400 mt-1 truncate">Tercatat {{ $statistikBerat['tanggal_awal'] }}</p>
            </div>

            <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-sky-100">
                <p class="text-[10px] sm:text-xs font-bold text-gray-500">BERAT AKHIR BULAN</p>
                <p class="text-lg sm:text-2xl font-extrabold text-gray-800 mt-1">
                    {{ number_format($statistikBerat['berat_akhir'], 2, ',', '.') }} <span class="text-xs sm:text-sm font-semibold text-gray-500">kg</span>
                </p>
                <p class="text-[10px] sm:text-[11px] text-gray-400 mt-1 truncate">Tercatat {{ $statistikBerat['tanggal_akhir'] }}</p>
            </div>

            <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-sky-100">
                <p class="text-[10px] sm:text-xs font-bold text-gray-500">
                    @if ($statistikBerat['status'] === 'turun')
                        TOTAL PENURUNAN
                    @elseif ($statistikBerat['status'] === 'naik')
                        TOTAL KENAIKAN
                    @else
                        PERUBAHAN BERAT
                    @endif
                </p>
                <p class="text-lg sm:text-2xl font-extrabold mt-1 {{ $statistikBerat['status'] === 'turun' ? 'text-green-600' : ($statistikBerat['status'] === 'naik' ? 'text-red-600' : 'text-brand') }}">
                    @if ($statistikBerat['status'] === 'turun')
                        -{{ number_format($statistikBerat['selisih_kg'], 2, ',', '.') }} <span class="text-xs sm:text-sm font-semibold">kg</span>
                    @elseif ($statistikBerat['status'] === 'naik')
                        +{{ number_format($statistikBerat['selisih_kg'], 2, ',', '.') }} <span class="text-xs sm:text-sm font-semibold">kg</span>
                    @else
                        0,00 <span class="text-xs sm:text-sm font-semibold">kg</span>
                    @endif
                </p>
                <p class="text-[10px] sm:text-[11px] text-gray-500 mt-1">({{ number_format($statistikBerat['selisih_gram'], 0, ',', '.') }} gram)</p>
            </div>

            <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-sky-100">
                <p class="text-[10px] sm:text-xs font-bold text-gray-500">PERSENTASE</p>
                <p class="text-lg sm:text-2xl font-extrabold mt-1 {{ $statistikBerat['status'] === 'turun' ? 'text-green-600' : ($statistikBerat['status'] === 'naik' ? 'text-red-600' : 'text-brand') }}">
                    {{ number_format($statistikBerat['persentase'], 2, ',', '.') }}%
                </p>
                <p class="text-[10px] sm:text-[11px] text-gray-500 mt-1 truncate">
                    @if ($statistikBerat['status'] === 'turun')
                        Penurunan berat
                    @elseif ($statistikBerat['status'] === 'naik')
                        Kenaikan berat
                    @else
                        Berat stabil
                    @endif
                </p>
            </div>
        </div>
    @else
        <div class="bg-white/80 border border-sky-100 rounded-2xl p-4 sm:p-5 text-center">
            <p class="text-xs sm:text-sm font-semibold text-gray-600">Data berat badan belum tersedia pada bulan {{ $namaBulanTahun }}.</p>
            <p class="text-[11px] sm:text-xs text-gray-400 mt-1">Catat berat badan secara berkala di aplikasi mobile GERAK untuk melihat statistik bulanan.</p>
        </div>
    @endif
</div>

<!-- Kartu Statistik Aktivitas Olahraga -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 mb-5 sm:mb-6">
    <div class="bg-white border border-brand-border rounded-2xl p-4 sm:p-5">
        <span class="text-[10px] sm:text-xs font-bold text-gray-500">TOTAL SESI</span>
        <p class="text-xl sm:text-2xl font-extrabold text-brand mt-1.5 sm:mt-2">{{ number_format($totalSesi ?? 0) }} <span class="text-xs font-semibold text-gray-500">sesi</span></p>
    </div>
    <div class="bg-stat-greenBg rounded-2xl p-4 sm:p-5">
        <span class="text-[10px] sm:text-xs font-bold text-gray-600">TOTAL LANGKAH</span>
        <p class="text-xl sm:text-2xl font-extrabold text-gray-800 mt-1.5 sm:mt-2">{{ number_format($totalLangkah ?? 0, 0, ',', '.') }}</p>
    </div>
    <div class="bg-stat-roseBg rounded-2xl p-4 sm:p-5">
        <span class="text-[10px] sm:text-xs font-bold text-gray-600">TOTAL JARAK</span>
        <p class="text-xl sm:text-2xl font-extrabold text-gray-800 mt-1.5 sm:mt-2">{{ number_format($totalJarak ?? 0, 2, ',', '.') }} <span class="text-xs sm:text-sm font-normal">km</span></p>
    </div>
    <div class="bg-sky-100 rounded-2xl p-4 sm:p-5">
        <span class="text-[10px] sm:text-xs font-bold text-sky-800">TOTAL DURASI</span>
        <p class="text-lg sm:text-xl font-extrabold text-gray-800 mt-1.5 sm:mt-2">{{ $totalDurasiFormat ?? '0 dtk' }}</p>
    </div>
    <div class="col-span-2 sm:col-span-1 bg-stat-amberBg rounded-2xl p-4 sm:p-5">
        <span class="text-[10px] sm:text-xs font-bold text-gray-600">KALORI TERBAKAR</span>
        <p class="text-xl sm:text-2xl font-extrabold text-gray-800 mt-1.5 sm:mt-2">{{ number_format($totalKalori ?? 0, 1, ',', '.') }} <span class="text-xs sm:text-sm font-normal">kkal</span></p>
    </div>
</div>

@if (($totalSesi ?? 0) > 0)
    <div class="bg-white border border-brand-border rounded-2xl px-4 sm:px-5 py-3 mb-5 sm:mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-gray-600">
        <span class="font-bold text-gray-800">Rata-rata Aktivitas per Minggu:</span>
        <div class="flex flex-wrap gap-3 sm:gap-4">
            <span><strong>{{ number_format($rataSesiPerMinggu, 1, ',', '.') }}</strong> sesi/minggu</span>
            <span><strong>{{ number_format($rataJarakPerMinggu, 2, ',', '.') }}</strong> km/minggu</span>
            <span><strong>{{ number_format($rataKaloriPerMinggu, 1, ',', '.') }}</strong> kkal/minggu</span>
        </div>
    </div>
@endif

<!-- Riwayat Aktivitas & Tombol Unduh PDF -->
<div class="bg-white border border-brand-border rounded-2xl sm:rounded-3xl p-4 sm:p-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <div>
            <h3 class="font-extrabold text-gray-800 text-sm sm:text-base">Riwayat Aktivitas ({{ $namaBulanTahun }})</h3>
            <p class="text-xs text-gray-400 mt-0.5">Menampilkan seluruh sesi latihan yang tercatat pada periode terpilih</p>
        </div>

        <button type="button" id="btnUnduhPdf"
                onclick="downloadRekapPdf('{{ route('user.rekap.pdf', ['bulan' => $selectedBulan, 'tahun' => $selectedTahun]) }}')"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-brand hover:bg-brand-dark disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-bold px-4 py-3 sm:py-2.5 rounded-xl transition shadow-sm">
            <svg id="iconDownloadPdf" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
            </svg>
            <svg id="spinnerDownloadPdf" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span id="labelDownloadPdf">Unduh Riwayat (PDF)</span>
        </button>
    </div>

    @if (($riwayatBulanIni ?? collect())->isNotEmpty())
        <!-- Tampilan Kartu Rapi Khusus Layar HP (< 768px) -->
        <div class="md:hidden space-y-3">
            @foreach ($riwayatBulanIni as $r)
                <div class="border border-brand-border rounded-2xl p-3.5 bg-brand-bg/30">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-sky-100 text-brand">
                            {{ $r->jenisOlahraga->nama_jenis ?? 'Berlari' }}
                        </span>
                        <span class="text-xs font-bold bg-stat-amberBg text-stat-amber px-2.5 py-1 rounded-full">
                            {{ number_format((float) $r->kalori_terbakar, 1, ',', '.') }} kkal
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mb-2.5">
                        {{ \Carbon\Carbon::parse($r->tanggal_waktu)->translatedFormat('d M Y, H:i') }}
                    </p>
                    <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-brand-border text-center">
                        <div>
                            <p class="text-[10px] text-gray-400 font-semibold">Jarak</p>
                            <p class="text-xs font-extrabold text-gray-800">{{ number_format((float) $r->jarak_km, 2, ',', '.') }} km</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-400 font-semibold">Durasi</p>
                            <p class="text-xs font-extrabold text-gray-800">{{ $r->durasi_waktu ?? '00:00:00' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-400 font-semibold">Langkah</p>
                            <p class="text-xs font-extrabold text-gray-800">{{ number_format((int) $r->jumlah_langkah, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Tampilan Tabel Lengkap untuk Tablet & Laptop (>= 768px) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-brand-border text-[11px] font-extrabold uppercase text-gray-500 bg-brand-bg">
                        <th class="py-3 px-4 rounded-tl-xl">Tanggal &amp; Waktu</th>
                        <th class="py-3 px-4">Jenis Olahraga</th>
                        <th class="py-3 px-4">Durasi</th>
                        <th class="py-3 px-4 text-right">Jarak</th>
                        <th class="py-3 px-4 text-right">Langkah</th>
                        <th class="py-3 px-4 text-right rounded-tr-xl">Kalori</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border text-sm">
                    @foreach ($riwayatBulanIni as $r)
                        <tr class="hover:bg-brand-bg/50 transition">
                            <td class="py-3.5 px-4 font-semibold text-gray-800 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($r->tanggal_waktu)->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-sky-50 text-brand">
                                    {{ $r->jenisOlahraga->nama_jenis ?? 'Berlari' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-gray-700 font-medium whitespace-nowrap">
                                {{ $r->durasi_waktu ?? '00:00:00' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-gray-800 whitespace-nowrap">
                                {{ number_format((float) $r->jarak_km, 2, ',', '.') }} km
                            </td>
                            <td class="py-3.5 px-4 text-right text-gray-700 whitespace-nowrap">
                                {{ number_format((int) $r->jumlah_langkah, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <span class="text-xs font-bold bg-stat-amberBg text-stat-amber px-3 py-1 rounded-full">
                                    {{ number_format((float) $r->kalori_terbakar, 1, ',', '.') }} kkal
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="text-center py-10">
            <p class="text-sm font-semibold text-gray-500">Belum ada aktivitas olahraga pada bulan {{ $namaBulanTahun }}.</p>
            <p class="text-xs text-gray-400 mt-1">Pilih bulan lain pada filter di atas atau mulai sesi latihan di aplikasi mobile GERAK.</p>
        </div>
    @endif
</div>

<script>
    function showPdfToast(isSuccess, title, message) {
        const toast = document.getElementById('pdfToast');
        const icon = document.getElementById('pdfToastIcon');
        const titleEl = document.getElementById('pdfToastTitle');
        const msgEl = document.getElementById('pdfToastMsg');

        toast.className = 'fixed bottom-20 md:bottom-5 left-4 right-4 sm:left-auto sm:right-5 z-50 sm:max-w-sm rounded-2xl border px-4 py-3.5 shadow-lg transition-all ' +
            (isSuccess
                ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                : 'bg-red-50 border-red-200 text-red-900');

        icon.textContent = isSuccess ? '✅' : '❌';
        titleEl.textContent = title;
        msgEl.textContent = message;

        toast.classList.remove('hidden');
        clearTimeout(window._pdfToastTimer);
        window._pdfToastTimer = setTimeout(hidePdfToast, 5000);
    }

    function hidePdfToast() {
        document.getElementById('pdfToast').classList.add('hidden');
    }

    async function downloadRekapPdf(url) {
        const btn = document.getElementById('btnUnduhPdf');
        const icon = document.getElementById('iconDownloadPdf');
        const spinner = document.getElementById('spinnerDownloadPdf');
        const label = document.getElementById('labelDownloadPdf');

        btn.disabled = true;
        icon.classList.add('hidden');
        spinner.classList.remove('hidden');
        label.textContent = 'Membuat PDF...';

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Server gagal membuat file PDF (' + response.status + ')');
            }

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/pdf')) {
                throw new Error('Format file yang diterima bukan PDF.');
            }

            const blob = await response.blob();
            let filename = 'Rekapan_Aktivitas_GERAK_{{ $selectedTahun }}-{{ str_pad((string) $selectedBulan, 2, "0", STR_PAD_LEFT) }}.pdf';

            const disposition = response.headers.get('Content-Disposition');
            if (disposition && disposition.includes('filename=')) {
                const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                if (match && match[1]) {
                    filename = match[1].replace(/['"]/g, '');
                }
            }

            const blobUrl = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(blobUrl);

            showPdfToast(true, 'PDF Berhasil Diunduh', 'Laporan rekapan {{ $namaBulanTahun }} tersimpan ke perangkat Anda.');
        } catch (err) {
            showPdfToast(false, 'Gagal Mengunduh PDF', err.message || 'Terjadi kesalahan saat membuat laporan PDF.');
        } finally {
            btn.disabled = false;
            spinner.classList.add('hidden');
            icon.classList.remove('hidden');
            label.textContent = 'Unduh Riwayat (PDF)';
        }
    }
</script>
@endsection