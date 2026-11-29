<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RekapController extends Controller
{
    /**
     * Kumpulkan seluruh data & statistik rekapan berdasarkan akun yang login, bulan, dan tahun.
     */
    private function buildRekapData($akun, int $bulan, int $tahun): array
    {
        $tz = 'Asia/Jakarta';
        Carbon::setLocale('id');

        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min((int) Carbon::now($tz)->year + 1, $tahun));

        $periodeCarbon = Carbon::createFromDate($tahun, $bulan, 1, $tz);
        $namaBulanTahun = $periodeCarbon->translatedFormat('F Y');
        $tanggalCetak = Carbon::now($tz)->translatedFormat('d F Y, H:i') . ' WIB';

        // 1. Ambil aktivitas olahraga sesuai bulan & tahun pilihan user
        $riwayatBulanIni = $akun->riwayatOlahraga()
            ->with('jenisOlahraga')
            ->whereMonth('tanggal_waktu', $bulan)
            ->whereYear('tanggal_waktu', $tahun)
            ->orderByDesc('tanggal_waktu')
            ->get();

        $totalSesi = $riwayatBulanIni->count();
        $totalJarak = round((float) $riwayatBulanIni->sum('jarak_km'), 2);
        $totalKalori = round((float) $riwayatBulanIni->sum('kalori_terbakar'), 1);
        $totalLangkah = (int) $riwayatBulanIni->sum('jumlah_langkah');

        // Hitung total durasi dalam detik -> format jam & menit
        $totalDurasiDetik = 0;
        foreach ($riwayatBulanIni as $item) {
            $parts = explode(':', (string) ($item->durasi_waktu ?? '00:00:00'));
            $totalDurasiDetik += ((int) ($parts[0] ?? 0) * 3600)
                + ((int) ($parts[1] ?? 0) * 60)
                + (int) ($parts[2] ?? 0);
        }

        $jam = intdiv($totalDurasiDetik, 3600);
        $menit = intdiv($totalDurasiDetik % 3600, 60);
        $detik = $totalDurasiDetik % 60;
        $totalDurasiFormat = $jam > 0
            ? sprintf('%d jam %d mnt', $jam, $menit)
            : ($menit > 0 ? sprintf('%d mnt %d dtk', $menit, $detik) : sprintf('%d dtk', $detik));

        // Rata-rata aktivitas per minggu dalam bulan tersebut
        $jumlahMingguDalamBulan = max(1, round($periodeCarbon->daysInMonth / 7, 1));
        $rataSesiPerMinggu = $totalSesi > 0 ? round($totalSesi / $jumlahMingguDalamBulan, 1) : 0;
        $rataJarakPerMinggu = $totalSesi > 0 ? round($totalJarak / $jumlahMingguDalamBulan, 2) : 0;
        $rataKaloriPerMinggu = $totalSesi > 0 ? round($totalKalori / $jumlahMingguDalamBulan, 1) : 0;

        // 2. Ambil catatan berat badan pada bulan & tahun yang dipilih (urutan kronologis awal -> akhir)
        $catatanBeratBulanIni = $akun->riwayatBeratBadan()
            ->whereMonth('tanggal_pencatatan', $bulan)
            ->whereYear('tanggal_pencatatan', $tahun)
            ->orderBy('tanggal_pencatatan', 'asc')
            ->orderBy('id_log_berat', 'asc')
            ->get();

        $statistikBerat = [
            'tersedia'         => false,
            'jumlah_catatan'   => $catatanBeratBulanIni->count(),
            'berat_awal'       => null,
            'tanggal_awal'     => null,
            'berat_akhir'      => null,
            'tanggal_akhir'    => null,
            'selisih_kg'       => 0.0,
            'selisih_gram'     => 0,
            'persentase'       => 0.0,
            'status'           => 'tetap', // 'turun' | 'naik' | 'tetap'
            'label_perubahan'  => 'Tidak ada perubahan berat badan',
        ];

        if ($catatanBeratBulanIni->isNotEmpty()) {
            $firstLog = $catatanBeratBulanIni->first();
            $lastLog = $catatanBeratBulanIni->last();

            $beratAwal = round((float) $firstLog->berat_badan, 2);
            $beratAkhir = round((float) $lastLog->berat_badan, 2);

            $deltaKg = round($beratAkhir - $beratAwal, 2); // negatif = turun, positif = naik
            $absKg = abs($deltaKg);
            $absGram = (int) round($absKg * 1000);
            $persen = $beratAwal > 0 ? round(($absKg / $beratAwal) * 100, 2) : 0.0;

            if ($deltaKg < 0) {
                $status = 'turun';
                $label = 'Turun ' . number_format($absKg, 2, ',', '.') . ' kg (' . number_format($absGram, 0, ',', '.') . ' gram)';
            } elseif ($deltaKg > 0) {
                $status = 'naik';
                $label = 'Naik ' . number_format($absKg, 2, ',', '.') . ' kg (' . number_format($absGram, 0, ',', '.') . ' gram)';
            } else {
                $status = 'tetap';
                $label = 'Berat badan stabil (0,00 kg)';
            }

            $statistikBerat = [
                'tersedia'         => true,
                'jumlah_catatan'   => $catatanBeratBulanIni->count(),
                'berat_awal'       => $beratAwal,
                'tanggal_awal'     => Carbon::parse($firstLog->tanggal_pencatatan)->translatedFormat('d M Y'),
                'berat_akhir'      => $beratAkhir,
                'tanggal_akhir'    => Carbon::parse($lastLog->tanggal_pencatatan)->translatedFormat('d M Y'),
                'selisih_kg'       => $absKg,
                'selisih_gram'     => $absGram,
                'persentase'       => $persen,
                'status'           => $status,
                'label_perubahan'  => $label,
            ];
        }

        // Daftar tahun tersedia (dari tahun akun dibuat sampai tahun sekarang)
        $tahunAwal = $akun->created_at ? (int) Carbon::parse($akun->created_at)->year : (int) Carbon::now($tz)->year;
        $tahunSekarang = (int) Carbon::now($tz)->year;
        $daftarTahun = range($tahunSekarang, min($tahunAwal, $tahunSekarang - 2));

        return [
            'akun'                 => $akun,
            'bulan'                => $bulan,
            'tahun'                => $tahun,
            'namaBulanTahun'       => $namaBulanTahun,
            'tanggalCetak'         => $tanggalCetak,
            'daftarTahun'          => $daftarTahun,
            'riwayatBulanIni'      => $riwayatBulanIni,
            'totalSesi'            => $totalSesi,
            'totalJarak'           => $totalJarak,
            'totalKalori'          => $totalKalori,
            'totalLangkah'         => $totalLangkah,
            'totalDurasiFormat'    => $totalDurasiFormat,
            'rataSesiPerMinggu'    => $rataSesiPerMinggu,
            'rataJarakPerMinggu'   => $rataJarakPerMinggu,
            'rataKaloriPerMinggu'  => $rataKaloriPerMinggu,
            'statistikBerat'       => $statistikBerat,
            'catatanBeratBulanIni' => $catatanBeratBulanIni,
        ];
    }

    public function index(Request $request)
    {
        $akun = Auth::guard('web')->user();
        $tz = 'Asia/Jakarta';

        $bulan = (int) $request->input('bulan', Carbon::now($tz)->month);
        $tahun = (int) $request->input('tahun', Carbon::now($tz)->year);

        $data = $this->buildRekapData($akun, $bulan, $tahun);

        return view('user.rekap.index', $data);
    }

    public function unduhPdf(Request $request)
    {
        $akun = Auth::guard('web')->user();
        $tz = 'Asia/Jakarta';

        $bulan = (int) $request->input('bulan', Carbon::now($tz)->month);
        $tahun = (int) $request->input('tahun', Carbon::now($tz)->year);

        $data = $this->buildRekapData($akun, $bulan, $tahun);

        // Konversi logo ke base64 agar selalu tampil stabil di DomPDF
        $logoPath = public_path('assets/images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $mime = mime_content_type($logoPath) ?: 'image/png';
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
        }
        $data['logoBase64'] = $logoBase64;

        $namaSlug = preg_replace('/[^A-Za-z0-9\-]/', '_', strtolower($akun->nama_lengkap ?? 'peserta'));
        $bulanSlug = str_pad((string) $data['bulan'], 2, '0', STR_PAD_LEFT);
        $fileName = "Rekapan_Aktivitas_GERAK_{$namaSlug}_{$data['tahun']}-{$bulanSlug}.pdf";

        $pdf = Pdf::loadView('user.rekap.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => true,
                'defaultFont'          => 'DejaVu Sans',
            ]);

        return $pdf->download($fileName);
    }
}