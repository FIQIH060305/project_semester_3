<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Rekapan Aktivitas Bulanan - {{ $namaBulanTahun }}</title>
<style>
    @page {
        margin: 22mm 16mm 20mm 16mm;
    }
    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 10pt;
        color: #1E293B;
        line-height: 1.45;
        margin: 0;
        padding: 0;
    }
    /* Header Biru Langit GERAK */
    .header-box {
        background-color: #EFF6FF;
        border: 1.5px solid #BFDBFE;
        border-top: 5px solid #0284C7;
        border-radius: 8px;
        padding: 14px 18px;
        margin-bottom: 16px;
    }
    .header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .logo-img {
        height: 46px;
        width: auto;
    }
    .brand-fallback {
        font-size: 18pt;
        font-weight: bold;
        color: #0284C7;
        letter-spacing: 1px;
    }
    .report-title {
        font-size: 14pt;
        font-weight: bold;
        color: #0369A1;
        margin: 0 0 3px 0;
        text-align: right;
    }
    .report-subtitle {
        font-size: 9pt;
        color: #475569;
        margin: 0;
        text-align: right;
    }

    /* Section Title */
    .section-title {
        font-size: 10.5pt;
        font-weight: bold;
        color: #0369A1;
        background-color: #E0F2FE;
        border-left: 4px solid #0284C7;
        padding: 6px 10px;
        margin: 14px 0 8px 0;
        page-break-after: avoid;
    }

    /* Info Pengguna */
    .info-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        background-color: #FFFFFF;
        border: 1px solid #E2E8F0;
    }
    .info-table td {
        padding: 6px 10px;
        border-bottom: 1px solid #F1F5F9;
        font-size: 9.5pt;
    }
    .info-label {
        width: 24%;
        color: #64748B;
        font-weight: bold;
    }
    .info-val {
        width: 26%;
        color: #0F172A;
    }

    /* Kartu Statistik Berat Badan */
    .weight-wrapper {
        border: 1.5px solid #BAE6FD;
        background-color: #F0F9FF;
        border-radius: 6px;
        padding: 10px 12px;
        margin-bottom: 12px;
        page-break-inside: avoid;
    }
    .weight-grid {
        width: 100%;
        border-collapse: collapse;
    }
    .weight-card {
        width: 25%;
        background-color: #FFFFFF;
        border: 1px solid #E0F2FE;
        padding: 8px 10px;
        vertical-align: top;
    }
    .w-label {
        font-size: 8pt;
        color: #64748B;
        text-transform: uppercase;
        font-weight: bold;
        margin-bottom: 3px;
    }
    .w-value {
        font-size: 12pt;
        font-weight: bold;
        color: #0F172A;
    }
    .w-sub {
        font-size: 7.8pt;
        color: #64748B;
        margin-top: 2px;
    }
    .badge-turun {
        color: #15803D;
    }
    .badge-naik {
        color: #B91C1C;
    }
    .badge-tetap {
        color: #0369A1;
    }

    /* Kartu Statistik Aktivitas */
    .stat-grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        page-break-inside: avoid;
    }
    .stat-cell {
        width: 20%;
        background-color: #FFFFFF;
        border: 1px solid #CBD5E1;
        padding: 8px 6px;
        text-align: center;
    }
    .stat-num {
        font-size: 11.5pt;
        font-weight: bold;
        color: #0284C7;
    }
    .stat-lbl {
        font-size: 7.8pt;
        color: #475569;
        margin-top: 2px;
    }
    .avg-bar {
        background-color: #F8FAFC;
        border: 1px dashed #93C5FD;
        padding: 6px 10px;
        font-size: 8.8pt;
        color: #334155;
        margin-bottom: 12px;
    }

    /* Tabel Riwayat Aktivitas */
    table.data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
    }
    table.data-table thead {
        display: table-header-group;
    }
    table.data-table tr {
        page-break-inside: avoid;
    }
    table.data-table th {
        background-color: #0284C7;
        color: #FFFFFF;
        font-size: 8.8pt;
        font-weight: bold;
        text-align: left;
        padding: 7px 8px;
        border: 1px solid #0284C7;
    }
    table.data-table td {
        font-size: 8.8pt;
        padding: 6px 8px;
        border: 1px solid #CBD5E1;
        color: #1E293B;
    }
    table.data-table tbody tr:nth-child(even) {
        background-color: #F8FAFC;
    }
    .text-right {
        text-align: right;
    }
    .text-center {
        text-align: center;
    }
    .empty-box {
        border: 1px solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 14px;
        text-align: center;
        color: #64748B;
        font-size: 9.2pt;
    }
</style>
</head>
<body>

    <!-- HEADER LAPORAN -->
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 35%; vertical-align: middle;">
                    @if (!empty($logoBase64))
                        <img src="{{ $logoBase64 }}" alt="Logo GERAK" class="logo-img">
                    @else
                        <div class="brand-fallback">GERAK</div>
                    @endif
                </td>
                <td style="width: 65%; vertical-align: middle;">
                    <h1 class="report-title">LAPORAN REKAPAN AKTIVITAS BULANAN</h1>
                    <p class="report-subtitle">Sistem Pemantauan Kebugaran &amp; Manajemen Berat Badan GERAK</p>
                </td>
            </tr>
        </table>
    </div>

    <!-- A. INFORMASI PENGGUNA -->
    <div class="section-title">A. INFORMASI PENGGUNA</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Nama Pengguna</td>
            <td class="info-val">{{ $akun->nama_lengkap ?? '-' }}</td>
            <td class="info-label">Periode Rekapan</td>
            <td class="info-val"><strong>{{ $namaBulanTahun }}</strong></td>
        </tr>
        <tr>
            <td class="info-label">Email</td>
            <td class="info-val">{{ $akun->email ?? '-' }}</td>
            <td class="info-label">Tanggal Laporan</td>
            <td class="info-val">{{ $tanggalCetak }}</td>
        </tr>
    </table>

    <!-- B. STATISTIK PENURUNAN / PERUBAHAN BERAT BADAN -->
    <div class="section-title">B. STATISTIK PERKEMBANGAN BERAT BADAN ({{ strtoupper($namaBulanTahun) }})</div>
    @if ($statistikBerat['tersedia'])
        <div class="weight-wrapper">
            <table class="weight-grid">
                <tr>
                    <td class="weight-card">
                        <div class="w-label">Berat Awal Bulan</div>
                        <div class="w-value">{{ number_format($statistikBerat['berat_awal'], 2, ',', '.') }} kg</div>
                        <div class="w-sub">Tercatat: {{ $statistikBerat['tanggal_awal'] }}</div>
                    </td>
                    <td class="weight-card">
                        <div class="w-label">Berat Akhir Bulan</div>
                        <div class="w-value">{{ number_format($statistikBerat['berat_akhir'], 2, ',', '.') }} kg</div>
                        <div class="w-sub">Tercatat: {{ $statistikBerat['tanggal_akhir'] }}</div>
                    </td>
                    <td class="weight-card">
                        <div class="w-label">
                            @if ($statistikBerat['status'] === 'turun')
                                Total Penurunan
                            @elseif ($statistikBerat['status'] === 'naik')
                                Total Kenaikan
                            @else
                                Perubahan Berat
                            @endif
                        </div>
                        <div class="w-value {{ $statistikBerat['status'] === 'turun' ? 'badge-turun' : ($statistikBerat['status'] === 'naik' ? 'badge-naik' : 'badge-tetap') }}">
                            @if ($statistikBerat['status'] === 'turun')
                                -{{ number_format($statistikBerat['selisih_kg'], 2, ',', '.') }} kg
                            @elseif ($statistikBerat['status'] === 'naik')
                                +{{ number_format($statistikBerat['selisih_kg'], 2, ',', '.') }} kg
                            @else
                                0,00 kg
                            @endif
                        </div>
                        <div class="w-sub">({{ number_format($statistikBerat['selisih_gram'], 0, ',', '.') }} gram)</div>
                    </td>
                    <td class="weight-card">
                        <div class="w-label">Persentase</div>
                        <div class="w-value {{ $statistikBerat['status'] === 'turun' ? 'badge-turun' : ($statistikBerat['status'] === 'naik' ? 'badge-naik' : 'badge-tetap') }}">
                            {{ number_format($statistikBerat['persentase'], 2, ',', '.') }}%
                        </div>
                        <div class="w-sub">
                            @if ($statistikBerat['status'] === 'turun')
                                Penurunan berat badan
                            @elseif ($statistikBerat['status'] === 'naik')
                                Kenaikan berat badan
                            @else
                                Berat badan stabil
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    @else
        <div class="empty-box" style="margin-bottom: 12px;">
            Data catatan berat badan belum tersedia pada bulan {{ $namaBulanTahun }}.
        </div>
    @endif

    <!-- C. STATISTIK AKTIVITAS OLAHRAGA -->
    <div class="section-title">C. STATISTIK AKTIVITAS OLAHRAGA</div>
    <table class="stat-grid">
        <tr>
            <td class="stat-cell">
                <div class="stat-num">{{ number_format($totalSesi, 0, ',', '.') }}</div>
                <div class="stat-lbl">Total Sesi Latihan</div>
            </td>
            <td class="stat-cell">
                <div class="stat-num">{{ number_format($totalJarak, 2, ',', '.') }} km</div>
                <div class="stat-lbl">Total Jarak Tempuh</div>
            </td>
            <td class="stat-cell">
                <div class="stat-num">{{ $totalDurasiFormat }}</div>
                <div class="stat-lbl">Total Durasi</div>
            </td>
            <td class="stat-cell">
                <div class="stat-num">{{ number_format($totalLangkah, 0, ',', '.') }}</div>
                <div class="stat-lbl">Total Langkah Kaki</div>
            </td>
            <td class="stat-cell">
                <div class="stat-num">{{ number_format($totalKalori, 1, ',', '.') }} kkal</div>
                <div class="stat-lbl">Kalori Terbakar</div>
            </td>
        </tr>
    </table>

    @if ($totalSesi > 0)
        <div class="avg-bar">
            <strong>Rata-rata Aktivitas per Minggu:</strong>
            {{ number_format($rataSesiPerMinggu, 1, ',', '.') }} sesi/minggu &bull;
            {{ number_format($rataJarakPerMinggu, 2, ',', '.') }} km/minggu &bull;
            {{ number_format($rataKaloriPerMinggu, 1, ',', '.') }} kkal/minggu
        </div>
    @endif

    <!-- D. TABEL RIWAYAT AKTIVITAS -->
    <div class="section-title">D. RINCIAN RIWAYAT AKTIVITAS ({{ strtoupper($namaBulanTahun) }})</div>
    @if ($riwayatBulanIni->isNotEmpty())
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;" class="text-center">No</th>
                    <th style="width: 22%;">Tanggal &amp; Waktu</th>
                    <th style="width: 19%;">Jenis Olahraga</th>
                    <th style="width: 14%;" class="text-center">Durasi</th>
                    <th style="width: 13%;" class="text-right">Jarak (km)</th>
                    <th style="width: 14%;" class="text-right">Langkah</th>
                    <th style="width: 13%;" class="text-right">Kalori</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($riwayatBulanIni as $index => $r)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($r->tanggal_waktu)->translatedFormat('d M Y, H:i') }}</td>
                        <td>{{ $r->jenisOlahraga->nama_jenis ?? 'Berlari' }}</td>
                        <td class="text-center">{{ $r->durasi_waktu ?? '00:00:00' }}</td>
                        <td class="text-right">{{ number_format((float) $r->jarak_km, 2, ',', '.') }}</td>
                        <td class="text-right">{{ number_format((int) $r->jumlah_langkah, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format((float) $r->kalori_terbakar, 1, ',', '.') }} kkal</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty-box">
            Belum ada catatan aktivitas olahraga pada bulan {{ $namaBulanTahun }}.
        </div>
    @endif

    <!-- NOMOR HALAMAN OTOMATIS (DOMPDF PHP SCRIPT) -->
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Laporan Rekapan GERAK - {{ $namaBulanTahun }}   |   Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $size = 8;
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $width = $fontMetrics->get_text_width($text, $font, $size);
            $x = ($pdf->get_width() - $width) / 2;
            $y = $pdf->get_height() - 28;
            $pdf->page_text($x, $y, $text, $font, $size, array(0.39, 0.45, 0.55));
        }
    </script>

</body>
</html>