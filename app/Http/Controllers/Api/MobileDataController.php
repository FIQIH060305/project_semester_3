<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\CoachNotifikasi;
use App\Models\CoachReview;
use App\Models\CoachUser;
use App\Models\JadwalOlahraga;
use App\Models\JenisOlahraga;
use App\Models\KontenEdukasi;
use App\Models\Notifikasi;
use App\Models\RekomendasiMakanan;
use App\Models\RekomendasiOlahraga;
use App\Models\RiwayatBeratBadan;
use App\Models\RiwayatOlahraga;
use App\Models\Target;
use App\Support\Antropometri;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MobileDataController extends Controller
{
    private function resolveFotoUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        return str_starts_with($path, 'http')
            ? $path
            : asset('storage/' . ltrim($path, '/'));
    }

    /**
     * Helper: Format profil publik Coach (tanpa mengekspos KTP/Ijazah/Sertifikat privat)
     */
    private function formatPublicCoach(Coach $coach, ?string $statusHubungan = null, ?int $relasiId = null): array
    {
        $totalUlasan = $coach->reviews()->count();
        $avgRating = $totalUlasan > 0
            ? round((float) $coach->reviews()->avg('rating'), 1)
            : 0.0;

        return [
            'id'                   => $coach->id,
            'nama'                 => $coach->nama,
            'jenis_kelamin'        => $coach->jenis_kelamin,
            'usia'                 => $coach->usia,
            'no_hp'                => $coach->no_hp,
            'alamat'               => $coach->alamat,
            'spesialisasi'         => $coach->spesialisasi ?? 'Pelatih Olahraga Kebugaran',
            'spesialisasi_list'    => $coach->spesialisasi_list,
            'pendidikan_terakhir'  => $coach->pendidikan_terakhir,
            'lama_pengalaman'      => $coach->lama_pengalaman,
            'deskripsi_pengalaman' => $coach->deskripsi_pengalaman ?? $coach->bio ?? 'Siap mendampingi program latihan dan target kebugaranmu secara terarah.',
            'bio'                  => $coach->deskripsi_pengalaman ?? $coach->bio ?? 'Siap mendampingi program latihan dan target kebugaranmu secara terarah.',
            'foto_profil'          => $coach->foto_profil_url,
            'has_sertifikat'       => !empty($coach->file_sertifikat),
            'jumlah_peserta'       => $coach->activeClients()->count(),
            'jumlah_klien'         => $coach->activeClients()->count(),
            'total_selesai'        => $coach->completedClients()->count(),
            'rating_rata_rata'     => $avgRating,
            'total_ulasan'         => $totalUlasan,
            'status_hubungan'      => $statusHubungan,
            'relasi_id'            => $relasiId,
        ];
    }

    /**
     * Helper: Format 1 item ulasan Coach
     */
    private function formatReviewItem(CoachReview $rev, int $currentUserId): array
    {
        return [
            'id'             => $rev->id,
            'coach_id'       => $rev->coach_id,
            'coach_user_id'  => $rev->coach_user_id,
            'user_id'        => $rev->user_id,
            'nama_peserta'   => $rev->user?->nama_lengkap ?? 'Peserta GERAK',
            'foto_peserta'   => $this->resolveFotoUrl($rev->user?->foto_profil),
            'rating'         => (int) $rev->rating,
            'ulasan'         => $rev->ulasan,
            'balasan_admin'  => $rev->balasan_admin,
            'dibalas_pada'   => $rev->dibalas_pada?->toIso8601String(),
            'created_at'     => $rev->created_at?->toIso8601String(),
            'updated_at'     => $rev->updated_at?->toIso8601String(),
            'tanggal_label'  => $rev->created_at?->translatedFormat('d M Y'),
            'is_mine'        => (int) $rev->user_id === $currentUserId,
        ];
    }

    /**
     * Helper: Simpan/perbarui 1 catatan berat badan per tanggal (anti-duplikat)
     */
    private function upsertBeratHarian($akun, float $berat, float $tinggi, string $tanggalStr): RiwayatBeratBadan
    {
        $bmi = Antropometri::imt($berat, $tinggi);

        $existingRows = RiwayatBeratBadan::where('id_akun', $akun->id_akun)
            ->whereDate('tanggal_pencatatan', $tanggalStr)
            ->orderByDesc('id_log_berat')
            ->get();

        if ($existingRows->isNotEmpty()) {
            $primary = $existingRows->first();
            $primary->update([
                'berat_badan' => round($berat, 2),
                'bmi'         => $bmi,
            ]);

            if ($existingRows->count() > 1) {
                $duplicateIds = $existingRows->skip(1)->pluck('id_log_berat');
                RiwayatBeratBadan::whereIn('id_log_berat', $duplicateIds)->delete();
            }

            return $primary->fresh();
        }

        return RiwayatBeratBadan::create([
            'id_akun'            => $akun->id_akun,
            'berat_badan'        => round($berat, 2),
            'bmi'                => $bmi,
            'tanggal_pencatatan' => $tanggalStr,
        ]);
    }

    /**
     * 1. DATA DASBOR & STATISTIK 7 HARI TERAKHIR
     */
    public function dashboard(Request $request)
    {
        $akun = $request->user();
        $target = $akun->targetAktif;

        $beratTerakhir = $akun->riwayatBeratBadan()
            ->latest('tanggal_pencatatan')
            ->latest('id_log_berat')
            ->first();

        $beratSekarang = $beratTerakhir
            ? (float) $beratTerakhir->berat_badan
            : (float) $akun->berat_badan_awal;

        $totalLangkahHariIni = (int) $akun->riwayatOlahraga()
            ->whereDate('tanggal_waktu', today())
            ->sum('jumlah_langkah');

        $totalJarakHariIni = round((float) $akun->riwayatOlahraga()
            ->whereDate('tanggal_waktu', today())
            ->sum('jarak_km'), 2);

        $totalKaloriHariIni = round((float) $akun->riwayatOlahraga()
            ->whereDate('tanggal_waktu', today())
            ->sum('kalori_terbakar'), 1);

        $progresTarget = 0;
        $sudahTurun = 0;
        if ($target) {
            $totalHarusTurun = $target->berat_awal - $target->berat_target;
            $sudahTurun = round($target->berat_awal - $beratSekarang, 1);
            if ($totalHarusTurun > 0) {
                $progresTarget = max(0, min(100, (int) round(($sudahTurun / $totalHarusTurun) * 100)));
            }
        }

        $totalSesiBulanIni = $akun->riwayatOlahraga()
            ->whereMonth('tanggal_waktu', now()->month)
            ->whereYear('tanggal_waktu', now()->year)
            ->count();

        $grafik7Hari = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = today()->subDays($i);
            $grafik7Hari[] = [
                'hari'     => $tanggal->translatedFormat('D'),
                'tanggal'  => $tanggal->toDateString(),
                'jarak_km' => round((float) $akun->riwayatOlahraga()->whereDate('tanggal_waktu', $tanggal)->sum('jarak_km'), 2),
                'kalori'   => round((float) $akun->riwayatOlahraga()->whereDate('tanggal_waktu', $tanggal)->sum('kalori_terbakar'), 1),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id_akun'        => $akun->id_akun,
                    'nama_lengkap'   => $akun->nama_lengkap,
                    'email'          => $akun->email,
                    'tinggi_badan'   => (float) $akun->tinggi_badan,
                    'berat_sekarang' => $beratSekarang,
                    'foto_profil'    => $this->resolveFotoUrl($akun->foto_profil),
                ],
                'target' => $target ? [
                    'berat_awal'     => (float) $target->berat_awal,
                    'berat_target'   => (float) $target->berat_target,
                    'progres_persen' => $progresTarget,
                    'sudah_turun'    => $sudahTurun,
                ] : null,
                'hari_ini' => [
                    'langkah'  => $totalLangkahHariIni,
                    'jarak_km' => $totalJarakHariIni,
                    'kalori'   => $totalKaloriHariIni,
                ],
                'total_sesi_bulan_ini' => $totalSesiBulanIni,
                'grafik_7_hari'        => $grafik7Hari,
            ],
        ]);
    }

    /**
     * 1B. PEMANTAUAN PROGRES BERAT BADAN MINGGUAN (SENIN - MINGGU)
     */
    public function beratBadanMingguan(Request $request)
    {
        $akun = $request->user();
        $tz = 'Asia/Jakarta';
        $nowLocal = Carbon::now($tz);

        $weekOffset = (int) $request->query('week_offset', 0);
        if ($weekOffset > 0) {
            $weekOffset = 0;
        }

        $startOfWeek = $nowLocal->copy()
            ->startOfWeek(Carbon::MONDAY)
            ->addWeeks($weekOffset)
            ->startOfDay();
        $endOfWeek = $startOfWeek->copy()
            ->endOfWeek(Carbon::SUNDAY)
            ->endOfDay();

        $startDateStr = $startOfWeek->toDateString();
        $endDateStr   = $endOfWeek->toDateString();

        $totalSemuaCatatan = RiwayatBeratBadan::where('id_akun', $akun->id_akun)->count();

        $catatanSebelumMinggu = RiwayatBeratBadan::where('id_akun', $akun->id_akun)
            ->whereDate('tanggal_pencatatan', '<', $startDateStr)
            ->orderByDesc('tanggal_pencatatan')
            ->orderByDesc('id_log_berat')
            ->first();

        $baselineSebelumMinggu = $catatanSebelumMinggu
            ? (float) $catatanSebelumMinggu->berat_badan
            : null;

        $catatanMingguIni = RiwayatBeratBadan::where('id_akun', $akun->id_akun)
            ->whereDate('tanggal_pencatatan', '>=', $startDateStr)
            ->whereDate('tanggal_pencatatan', '<=', $endDateStr)
            ->orderBy('tanggal_pencatatan')
            ->orderByDesc('id_log_berat')
            ->get()
            ->unique(function ($item) {
                return Carbon::parse($item->tanggal_pencatatan)->toDateString();
            })
            ->keyBy(function ($item) {
                return Carbon::parse($item->tanggal_pencatatan)->toDateString();
            });

        $aktivitasMingguIni = RiwayatOlahraga::where('id_akun', $akun->id_akun)
            ->whereDate('tanggal_waktu', '>=', $startDateStr)
            ->whereDate('tanggal_waktu', '<=', $endDateStr)
            ->get()
            ->groupBy(function ($item) {
                return Carbon::parse($item->tanggal_waktu)->toDateString();
            });

        $namaHariPendek = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $namaHariLengkap = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        $lastValidWeight = $baselineSebelumMinggu;
        $beratAwalMinggu = $baselineSebelumMinggu;
        $beratTerakhirMinggu = null;
        $jumlahHariDitimbang = 0;

        $totalLangkahMinggu = 0;
        $totalJarakMinggu = 0.0;
        $totalKaloriMinggu = 0.0;
        $totalDurasiDetikMinggu = 0;
        $hariAktifOlahraga = 0;

        $hariList = [];

        for ($i = 0; $i < 7; $i++) {
            $currentDay = $startOfWeek->copy()->addDays($i);
            $dateStr = $currentDay->toDateString();
            $isToday = $dateStr === $nowLocal->toDateString();
            $isFuture = $currentDay->gt($nowLocal->copy()->endOfDay());

            $logsAktivitas = $aktivitasMingguIni->get($dateStr, collect());
            $langkahHari = (int) $logsAktivitas->sum('jumlah_langkah');
            $jarakHari = round((float) $logsAktivitas->sum('jarak_km'), 2);
            $kaloriHari = round((float) $logsAktivitas->sum('kalori_terbakar'), 1);
            $sesiHari = $logsAktivitas->count();

            $detikHari = 0;
            foreach ($logsAktivitas as $act) {
                $parts = explode(':', (string) ($act->durasi_waktu ?? '00:00:00'));
                $detikHari += ((int) ($parts[0] ?? 0) * 3600)
                    + ((int) ($parts[1] ?? 0) * 60)
                    + (int) ($parts[2] ?? 0);
            }

            if ($sesiHari > 0 || $langkahHari > 0) {
                $hariAktifOlahraga++;
            }

            $totalLangkahMinggu += $langkahHari;
            $totalJarakMinggu += $jarakHari;
            $totalKaloriMinggu += $kaloriHari;
            $totalDurasiDetikMinggu += $detikHari;

            $recordBerat = $catatanMingguIni->get($dateStr);
            $beratHari = null;
            $selisihKg = null;
            $selisihGram = null;
            $arah = 'kosong';

            if ($recordBerat) {
                $beratHari = round((float) $recordBerat->berat_badan, 2);
                $jumlahHariDitimbang++;

                if ($beratAwalMinggu === null) {
                    $beratAwalMinggu = $beratHari;
                }

                if ($lastValidWeight !== null) {
                    $selisihKg = round($beratHari - $lastValidWeight, 3);
                    $selisihGram = (int) round($selisihKg * 1000);
                    if ($selisihGram < 0) {
                        $arah = 'turun';
                    } elseif ($selisihGram > 0) {
                        $arah = 'naik';
                    } else {
                        $arah = 'tetap';
                    }
                } else {
                    $selisihKg = 0.0;
                    $selisihGram = 0;
                    $arah = 'awal';
                }

                $lastValidWeight = $beratHari;
                $beratTerakhirMinggu = $beratHari;
            }

            $hariList[] = [
                'hari_pendek'  => $namaHariPendek[$i],
                'hari_lengkap' => $namaHariLengkap[$i],
                'tanggal'      => $dateStr,
                'tanggal_label'=> $currentDay->translatedFormat('d M'),
                'is_today'     => $isToday,
                'is_future'    => $isFuture,
                'berat_badan'  => $beratHari,
                'selisih_kg'   => $selisihKg,
                'selisih_gram' => $selisihGram,
                'arah'         => $arah,
                'aktivitas'    => [
                    'langkah'      => $langkahHari,
                    'jarak_km'     => $jarakHari,
                    'kalori'       => $kaloriHari,
                    'durasi_menit' => (int) round($detikHari / 60),
                    'jumlah_sesi'  => $sesiHari,
                ],
            ];
        }

        if ($beratTerakhirMinggu === null) {
            $beratTerakhirMinggu = $beratAwalMinggu;
        }

        $totalPerubahanKg = 0.0;
        $totalPerubahanGram = 0;
        $arahMingguan = 'tetap';

        if ($beratAwalMinggu !== null && $beratTerakhirMinggu !== null && $jumlahHariDitimbang > 0) {
            $totalPerubahanKg = round($beratTerakhirMinggu - $beratAwalMinggu, 3);
            $totalPerubahanGram = (int) round($totalPerubahanKg * 1000);
            if ($totalPerubahanGram < 0) {
                $arahMingguan = 'turun';
            } elseif ($totalPerubahanGram > 0) {
                $arahMingguan = 'naik';
            }
        }

        $earliestRecord = RiwayatBeratBadan::where('id_akun', $akun->id_akun)
            ->orderBy('tanggal_pencatatan')
            ->first();

        $riwayatMingguan = [];
        $earliestWeekStart = $earliestRecord
            ? Carbon::parse($earliestRecord->tanggal_pencatatan, $tz)->startOfWeek(Carbon::MONDAY)->startOfDay()
            : $nowLocal->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();

        for ($w = 0; $w >= -7; $w--) {
            $wStart = $nowLocal->copy()->startOfWeek(Carbon::MONDAY)->addWeeks($w)->startOfDay();
            $wEnd   = $wStart->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

            if ($w < 0 && $wEnd->lt($earliestWeekStart)) {
                break;
            }

            $wStartStr = $wStart->toDateString();
            $wEndStr   = $wEnd->toDateString();

            $prevW = RiwayatBeratBadan::where('id_akun', $akun->id_akun)
                ->whereDate('tanggal_pencatatan', '<', $wStartStr)
                ->orderByDesc('tanggal_pencatatan')
                ->orderByDesc('id_log_berat')
                ->first();

            $logsW = RiwayatBeratBadan::where('id_akun', $akun->id_akun)
                ->whereDate('tanggal_pencatatan', '>=', $wStartStr)
                ->whereDate('tanggal_pencatatan', '<=', $wEndStr)
                ->orderBy('tanggal_pencatatan')
                ->orderBy('id_log_berat')
                ->get();

            $wAwal = $prevW
                ? (float) $prevW->berat_badan
                : ($logsW->isNotEmpty() ? (float) $logsW->first()->berat_badan : null);

            $wAkhir = $logsW->isNotEmpty()
                ? (float) $logsW->last()->berat_badan
                : $wAwal;

            $wDiffKg = ($wAwal !== null && $wAkhir !== null && $logsW->isNotEmpty())
                ? round($wAkhir - $wAwal, 3)
                : 0.0;
            $wDiffGram = (int) round($wDiffKg * 1000);
            $wArah = $wDiffGram < 0 ? 'turun' : ($wDiffGram > 0 ? 'naik' : 'tetap');

            $riwayatMingguan[] = [
                'week_offset'    => $w,
                'label_periode'  => $wStart->translatedFormat('d M') . ' - ' . $wEnd->translatedFormat('d M Y'),
                'is_current'     => $w === 0,
                'berat_awal'     => $wAwal,
                'berat_akhir'    => $wAkhir,
                'perubahan_kg'   => $wDiffKg,
                'perubahan_gram' => $wDiffGram,
                'arah'           => $wArah,
                'hari_ditimbang' => $logsW->unique(fn ($r) => Carbon::parse($r->tanggal_pencatatan)->toDateString())->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'week_offset'           => $weekOffset,
                'periode_label'         => $startOfWeek->translatedFormat('d M') . ' - ' . $endOfWeek->translatedFormat('d M Y'),
                'tanggal_mulai'         => $startDateStr,
                'tanggal_selesai'       => $endDateStr,
                'is_current_week'       => $weekOffset === 0,
                'has_any_history'       => $totalSemuaCatatan > 0,
                'jumlah_hari_ditimbang' => $jumlahHariDitimbang,
                'berat_awal_minggu'     => $beratAwalMinggu,
                'berat_terakhir_minggu' => $beratTerakhirMinggu,
                'total_perubahan_kg'    => $totalPerubahanKg,
                'total_perubahan_gram'  => $totalPerubahanGram,
                'arah_mingguan'         => $arahMingguan,
                'hari_list'             => $hariList,
                'aktivitas_mingguan'    => [
                    'total_langkah'      => $totalLangkahMinggu,
                    'total_jarak_km'     => round($totalJarakMinggu, 2),
                    'total_kalori'       => round($totalKaloriMinggu, 1),
                    'total_durasi_menit' => (int) round($totalDurasiDetikMinggu / 60),
                    'hari_aktif'         => $hariAktifOlahraga,
                ],
                'riwayat_mingguan'      => $riwayatMingguan,
            ],
        ]);
    }

    /**
     * 1C. CATAT / PERBARUI BERAT BADAN HARIAN (ANTI DUPLIKAT TANGGAL SAMA)
     */
    public function storeBeratBadan(Request $request)
    {
        $akun = $request->user();
        $tz = 'Asia/Jakarta';
        $todayLocal = Carbon::now($tz)->toDateString();

        $validated = $request->validate([
            'berat_badan'        => ['required', 'numeric', 'min:30', 'max:250'],
            'tanggal_pencatatan' => ['nullable', 'date', 'before_or_equal:' . $todayLocal],
        ]);

        $berat = round((float) $validated['berat_badan'], 2);
        $tanggalStr = !empty($validated['tanggal_pencatatan'])
            ? Carbon::parse($validated['tanggal_pencatatan'])->toDateString()
            : $todayLocal;

        $tinggi = (float) ($akun->tinggi_badan ?: 170);

        $record = $this->upsertBeratHarian($akun, $berat, $tinggi, $tanggalStr);

        if (empty($akun->berat_badan_awal) || (float) $akun->berat_badan_awal <= 0) {
            $akun->update(['berat_badan_awal' => $berat]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berat badan tanggal ' . Carbon::parse($tanggalStr)->translatedFormat('d M Y') . ' berhasil disimpan!',
            'data'    => $record,
        ]);
    }

    /**
     * 2. AMBIL RIWAYAT OLAHRAGA PESERTA
     */
    public function indexAktivitas(Request $request)
    {
        $akun = $request->user();

        $riwayat = RiwayatOlahraga::with('jenisOlahraga')
            ->where('id_akun', $akun->id_akun)
            ->orderByDesc('tanggal_waktu')
            ->get()
            ->map(function ($item) {
                $parts = explode(':', (string) ($item->durasi_waktu ?? '00:00:00'));
                $detik = ((int) ($parts[0] ?? 0) * 3600)
                    + ((int) ($parts[1] ?? 0) * 60)
                    + (int) ($parts[2] ?? 0);

                return [
                    'id_aktivitas'    => $item->id_riwayat,
                    'id_riwayat'      => $item->id_riwayat,
                    'jenis_olahraga'  => $item->jenisOlahraga->nama_jenis ?? 'Berlari',
                    'jarak_km'        => (float) $item->jarak_km,
                    'durasi_detik'    => max(1, $detik),
                    'durasi_waktu'    => $item->durasi_waktu,
                    'jumlah_langkah'  => (int) $item->jumlah_langkah,
                    'kalori_terbakar' => (float) $item->kalori_terbakar,
                    'created_at'      => $item->tanggal_waktu,
                    'tanggal_waktu'   => $item->tanggal_waktu,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $riwayat,
        ]);
    }

    /**
     * 3. SIMPAN HASIL PELACAKAN OLAHRAGA DARI MOBILE KE DATABASE
     */
    public function storeAktivitas(Request $request)
    {
        $akun = $request->user();

        $validated = $request->validate([
            'jenis_olahraga'  => ['nullable', 'string'],
            'jarak_km'        => ['required', 'numeric', 'min:0'],
            'durasi_detik'    => ['required', 'integer', 'min:1'],
            'jumlah_langkah'  => ['required', 'integer', 'min:0'],
            'kalori_terbakar' => ['required', 'numeric', 'min:0'],
            'id_jadwal'       => ['nullable', 'integer'],
        ]);

        $namaJenis = $validated['jenis_olahraga'] ?? 'Lari';
        $jenis = JenisOlahraga::where('nama_jenis', 'like', "%{$namaJenis}%")->first()
            ?? JenisOlahraga::first();

        if (!$jenis) {
            $jenis = JenisOlahraga::create([
                'nama_jenis' => 'Lari',
                'met'        => 8.0,
            ]);
        }

        $durasiFormat = gmdate('H:i:s', (int) $validated['durasi_detik']);

        $riwayat = RiwayatOlahraga::create([
            'id_akun'         => $akun->id_akun,
            'id_jenis'        => $jenis->id_jenis,
            'id_jadwal'       => $validated['id_jadwal'] ?? null,
            'jarak_km'        => round((float) $validated['jarak_km'], 2),
            'durasi_waktu'    => $durasiFormat,
            'jumlah_langkah'  => (int) $validated['jumlah_langkah'],
            'kalori_terbakar' => round((float) $validated['kalori_terbakar'], 1),
            'tanggal_waktu'   => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sesi olahraga berhasil disimpan ke server!',
            'data'    => $riwayat,
        ], 201);
    }

    /**
     * 4. UPDATE PROFIL, FOTO PROFIL & CATAT RIWAYAT BERAT BADAN BARU
     */
    public function updateProfile(Request $request)
    {
        $akun = $request->user();

        $validated = $request->validate([
            'nama_lengkap' => ['nullable', 'string', 'max:100'],
            'tinggi_badan' => ['required', 'numeric', 'min:140', 'max:200'],
            'berat_badan'  => ['required', 'numeric', 'min:30', 'max:250'],
            'berat_target' => ['required', 'numeric', 'lt:berat_badan'],
            'foto_profil'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'hapus_foto'   => ['nullable', 'boolean'],
        ]);

        $tinggi = (float) $validated['tinggi_badan'];
        $berat  = (float) $validated['berat_badan'];
        $target = (float) $validated['berat_target'];

        try {
            Antropometri::pastikanTargetWajar($tinggi, $berat, $target, 'berat_target');
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $updateData = ['tinggi_badan' => $tinggi];
        if (!empty($validated['nama_lengkap'])) {
            $updateData['nama_lengkap'] = $validated['nama_lengkap'];
        }

        if ($request->hasFile('foto_profil')) {
            if (!empty($akun->foto_profil) && Storage::disk('public')->exists($akun->foto_profil)) {
                Storage::disk('public')->delete($akun->foto_profil);
            }
            $storedPath = $request->file('foto_profil')->store('foto_profil', 'public');
            $updateData['foto_profil'] = $storedPath;
        } elseif ($request->boolean('hapus_foto')) {
            if (!empty($akun->foto_profil) && Storage::disk('public')->exists($akun->foto_profil)) {
                Storage::disk('public')->delete($akun->foto_profil);
            }
            $updateData['foto_profil'] = null;
        }

        $akun->update($updateData);

        $todayStr = Carbon::now('Asia/Jakarta')->toDateString();
        $this->upsertBeratHarian($akun, $berat, $tinggi, $todayStr);

        $targetAktif = $akun->targetAktif;
        if ($targetAktif) {
            $targetAktif->update(['berat_target' => $target]);
        } else {
            Target::create([
                'id_akun'       => $akun->id_akun,
                'berat_awal'    => $berat,
                'berat_target'  => $target,
                'tanggal_mulai' => today(),
                'status'        => 'aktif',
            ]);
        }

        $freshAkun = $akun->fresh();

        return response()->json([
            'success' => true,
            'message' => 'Profil & foto berhasil diperbarui!',
            'user'    => [
                'id_akun'        => $freshAkun->id_akun,
                'nama_lengkap'   => $freshAkun->nama_lengkap,
                'email'          => $freshAkun->email,
                'jenis_kelamin'  => $freshAkun->jenis_kelamin,
                'usia'           => $freshAkun->usia,
                'tinggi_badan'   => (float) $freshAkun->tinggi_badan,
                'berat_sekarang' => $berat,
                'foto_profil'    => $this->resolveFotoUrl($freshAkun->foto_profil),
                'target_aktif'   => $freshAkun->targetAktif,
            ],
        ]);
    }

    /**
     * 5. JADWAL OLAHRAGA (GET, POST, TOGGLE SELESAI, DELETE)
     */
    public function jadwal(Request $request)
    {
        $tz = 'Asia/Jakarta';
        $todayStr = Carbon::now($tz)->toDateString();

        JadwalOlahraga::where('id_akun', $request->user()->id_akun)
            ->where('status', 'selesai')
            ->whereDate('tanggal_tugas', '<', $todayStr)
            ->whereNull('id_rekomendasi_olahraga')
            ->each(function ($oldItem) {
                $oldItem->notifikasi()->delete();
                $oldItem->delete();
            });

        $jadwal = JadwalOlahraga::with(['jenisOlahraga', 'coach', 'rekomendasiOlahraga'])
            ->where('id_akun', $request->user()->id_akun)
            ->where(function ($q) use ($todayStr) {
                $q->where('status', '!=', 'selesai')
                  ->orWhereDate('tanggal_tugas', '>=', $todayStr);
            })
            ->orderBy('tanggal_tugas')
            ->get()
            ->map(function ($item) {
                $rekom = $item->rekomendasiOlahraga;
                $isCoach = ($item->sumber ?? 'user') === 'coach' || !empty($item->id_coach);
                $statusRespons = $rekom?->status_respons ?? 'diterima';

                $statusPersetujuan = match ($statusRespons) {
                    'menunggu' => 'pending',
                    'ditolak'  => 'rejected',
                    default    => 'accepted',
                };

                return [
                    'id_jadwal'          => $item->id_jadwal,
                    'tugas'              => $item->tugas,
                    'jenis_olahraga'     => $item->jenisOlahraga->nama_jenis ?? 'Umum',
                    'sumber'             => $item->sumber ?? 'user',
                    'dari_coach'         => $isCoach,
                    'coach_id'           => $item->id_coach,
                    'rekomendasi_id'     => $item->id_rekomendasi_olahraga,
                    'tanggal_tugas'      => $item->tanggal_tugas,
                    'waktu_latihan'      => $rekom?->waktu ?? '07:00',
                    'status'             => $item->status ?? 'belum',
                    'selesai'            => strtolower((string) $item->status) === 'selesai',
                    'nama_coach'         => $item->coach?->nama ?? $rekom?->coach?->nama,
                    'coach_nama'         => $item->coach?->nama ?? $rekom?->coach?->nama,
                    'pelatih_nama'       => $item->coach?->nama ?? $rekom?->coach?->nama,
                    'durasi_menit'       => $rekom?->durasi,
                    'intensitas'         => $rekom?->intensitas,
                    'target'             => $rekom?->target,
                    'catatan_coach'      => $rekom?->catatan,
                    'status_persetujuan' => $statusPersetujuan,
                    'alasan_penolakan'   => $rekom?->catatan_peserta,
                    'detail_coach'       => $rekom ? [
                        'id'              => $rekom->id,
                        'nama_olahraga'   => $rekom->nama_olahraga,
                        'deskripsi'       => $rekom->deskripsi,
                        'waktu'           => $rekom->waktu,
                        'durasi'          => $rekom->durasi,
                        'intensitas'      => $rekom->intensitas,
                        'target'          => $rekom->target,
                        'catatan'         => $rekom->catatan,
                        'status_respons'  => $statusRespons,
                        'catatan_peserta' => $rekom->catatan_peserta,
                    ] : null,
                ];
            });

        return response()->json(['success' => true, 'data' => $jadwal]);
    }

    public function storeJadwal(Request $request)
    {
        $akun = $request->user();

        $validated = $request->validate([
            'tugas'          => ['required', 'string', 'max:255'],
            'jenis_olahraga' => ['nullable', 'string', 'max:100'],
            'tanggal_tugas'  => ['required', 'date'],
        ]);

        $namaJenis = $validated['jenis_olahraga'] ?? 'Lari';
        $jenis = JenisOlahraga::where('nama_jenis', 'like', "%{$namaJenis}%")->first()
            ?? JenisOlahraga::first();

        if (!$jenis) {
            $jenis = JenisOlahraga::create([
                'nama_jenis' => 'Lari',
                'met'        => 8.0,
            ]);
        }

        $jadwal = JadwalOlahraga::create([
            'id_akun'       => $akun->id_akun,
            'id_jenis'      => $jenis->id_jenis,
            'id_admin'      => null,
            'sumber'        => 'user',
            'tugas'         => $validated['tugas'],
            'tanggal_tugas' => $validated['tanggal_tugas'],
            'status'        => 'belum',
        ]);

        Notifikasi::create([
            'id_jadwal'     => $jadwal->id_jadwal,
            'pesan'         => 'Jadwal latihan baru: ' . $jadwal->tugas . ' pada ' . $jadwal->tanggal_tugas,
            'waktu_kirim'   => now(),
            'status_dibaca' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal olahraga berhasil ditambahkan!',
            'data'    => $jadwal->load('jenisOlahraga'),
        ], 201);
    }

    public function toggleJadwal(Request $request, $id)
    {
        $jadwal = JadwalOlahraga::where('id_akun', $request->user()->id_akun)
            ->where('id_jadwal', $id)
            ->firstOrFail();

        $sudahSelesai = strtolower((string) $jadwal->status) === 'selesai';
        $jadwal->status = $sudahSelesai ? 'belum' : 'selesai';
        $jadwal->save();

        if ($jadwal->id_rekomendasi_olahraga) {
            RekomendasiOlahraga::where('id', $jadwal->id_rekomendasi_olahraga)
                ->update(['status' => $jadwal->status]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status jadwal diperbarui.',
            'status'  => $jadwal->status,
            'selesai' => !$sudahSelesai,
        ]);
    }

    public function destroyJadwal(Request $request, $id)
    {
        $akun = $request->user();
        $jadwal = JadwalOlahraga::where('id_akun', $akun->id_akun)
            ->where('id_jadwal', $id)
            ->first();

        if (!$jadwal) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak ditemukan di database.',
            ], 404);
        }

        if (!empty($jadwal->id_rekomendasi_olahraga)) {
            RekomendasiOlahraga::where('id', $jadwal->id_rekomendasi_olahraga)
                ->where('user_id', $akun->id_akun)
                ->delete();
        }

        $jadwal->notifikasi()->delete();
        $jadwal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dihapus permanen dari database.',
        ]);
    }

    /**
     * 6. KONTEN EDUKASI & NOTIFIKASI
     */
    public function edukasi()
    {
        $konten = KontenEdukasi::published()
            ->orderByDesc('tanggal_publish')
            ->orderByDesc('id_konten')
            ->get()
            ->map(function ($item) {
                $thumbUrl = null;
                if (!empty($item->thumbnail)) {
                    $thumbUrl = str_starts_with($item->thumbnail, 'http')
                        ? $item->thumbnail
                        : asset('storage/' . ltrim($item->thumbnail, '/'));
                }

                return [
                    'id_konten'         => $item->id_konten,
                    'tipe_konten'       => $item->tipe_konten ?? 'video',
                    'judul'             => $item->judul,
                    'deskripsi'         => $item->deskripsi,
                    'url_video_youtube' => $item->url_video_youtube,
                    'thumbnail'         => $thumbUrl,
                    'konten_teks'       => $item->konten_teks,
                    'kategori'          => $item->kategori ?? 'Olahraga',
                    'tanggal_publish'   => $item->tanggal_publish?->toDateString(),
                ];
            });

        return response()->json(['success' => true, 'data' => $konten]);
    }

    public function notifikasi(Request $request)
    {
        $akunId = $request->user()->id_akun;
        $notif = Notifikasi::with('jadwal')
            ->whereHas('jadwal', function ($q) use ($akunId) {
                $q->where('id_akun', $akunId);
            })
            ->latest('waktu_kirim')
            ->get()
            ->map(function ($item) {
                return [
                    'id_notifikasi' => $item->id_notifikasi,
                    'id_jadwal'     => $item->id_jadwal,
                    'judul'         => $item->jadwal->tugas ?? 'Pengingat Latihan GERAK',
                    'pesan'         => $item->pesan,
                    'waktu_kirim'   => $item->waktu_kirim?->toIso8601String(),
                    'status_dibaca' => (bool) $item->status_dibaca,
                ];
            });

        return response()->json(['success' => true, 'data' => $notif]);
    }

    public function tandaiNotifikasiDibaca(Request $request)
    {
        $akunId = $request->user()->id_akun;
        Notifikasi::whereHas('jadwal', function ($q) use ($akunId) {
            $q->where('id_akun', $akunId);
        })->update(['status_dibaca' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }

    /**
     * 7. DAFTAR PELATIH TERVERIFIKASI & PROFIL PUBLIK LENGKAP
     */
    public function coachesForUser(Request $request)
    {
        $akun = $request->user();

        $activeOrPending = CoachUser::where('user_id', $akun->id_akun)
            ->whereIn('status', ['pending', 'active'])
            ->orderByDesc('id')
            ->get()
            ->keyBy('coach_id');

        $coaches = Coach::with('akun')
            ->where('status_verifikasi', 'approved')
            ->whereHas('akun', fn ($q) => $q->where('status_akun', 'aktif'))
            ->get()
            ->map(function ($coach) use ($activeOrPending) {
                $rel = $activeOrPending->get($coach->id);
                return $this->formatPublicCoach($coach, $rel?->status, $rel?->id);
            });

        return response()->json([
            'success' => true,
            'data'    => $coaches,
        ]);
    }

    /**
     * 7B. DETAIL PROFIL PUBLIK COACH + RINGKASAN & DAFTAR ULASAN
     */
    public function detailCoach(Request $request, $coachId)
    {
        $akun = $request->user();

        $coach = Coach::with('akun')
            ->where('id', $coachId)
            ->where('status_verifikasi', 'approved')
            ->firstOrFail();

        $activeRel = CoachUser::where('coach_id', $coach->id)
            ->where('user_id', $akun->id_akun)
            ->whereIn('status', ['pending', 'active'])
            ->latest('id')
            ->first();

        $completedPrograms = CoachUser::with('review')
            ->where('coach_id', $coach->id)
            ->where('user_id', $akun->id_akun)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($p) => [
                'relasi_id'    => $p->id,
                'status'       => $p->status,
                'completed_at' => $p->completed_at?->toIso8601String(),
                'tanggal_label'=> $p->completed_at?->translatedFormat('d M Y'),
                'sudah_diulas' => $p->review !== null,
                'ulasan'       => $p->review ? $this->formatReviewItem($p->review, (int) $akun->id_akun) : null,
            ]);

        $reviews = CoachReview::with('user')
            ->where('coach_id', $coach->id)
            ->latest()
            ->get()
            ->map(fn ($rev) => $this->formatReviewItem($rev, (int) $akun->id_akun));

        return response()->json([
            'success' => true,
            'data'    => [
                'coach'              => $this->formatPublicCoach($coach, $activeRel?->status, $activeRel?->id),
                'completed_programs' => $completedPrograms,
                'reviews'            => $reviews,
            ],
        ]);
    }

    /**
     * 7C. SEMUA ULASAN PELATIH + RINCIAN DISTRIBUSI BINTANG
     */
    public function ulasanCoach(Request $request, $coachId)
    {
        $akun = $request->user();

        $coach = Coach::where('id', $coachId)
            ->where('status_verifikasi', 'approved')
            ->firstOrFail();

        $allReviews = CoachReview::with('user')
            ->where('coach_id', $coach->id)
            ->latest()
            ->get();

        $total = $allReviews->count();
        $avg = $total > 0 ? round((float) $allReviews->avg('rating'), 1) : 0.0;

        $distribusi = [];
        for ($b = 5; $b >= 1; $b--) {
            $distribusi[(string) $b] = $allReviews->where('rating', $b)->count();
        }

        $unreviewedCompletedProgram = CoachUser::where('coach_id', $coach->id)
            ->where('user_id', $akun->id_akun)
            ->where('status', 'completed')
            ->doesntHave('review')
            ->orderByDesc('completed_at')
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'coach_id'                      => $coach->id,
                'coach_nama'                    => $coach->nama,
                'rating_rata_rata'              => $avg,
                'total_ulasan'                  => $total,
                'distribusi'                    => $distribusi,
                'unreviewed_completed_relasi_id'=> $unreviewedCompletedProgram?->id,
                'reviews'                       => $allReviews
                    ->map(fn ($r) => $this->formatReviewItem($r, (int) $akun->id_akun))
                    ->values(),
            ],
        ]);
    }

    /**
     * 8. AJUKAN / HUBUNGKAN DIRI DENGAN PELATIH (Mendukung pengajuan ulang setelah program selesai)
     */
    public function requestCoach(Request $request, $coachId)
    {
        $akun = $request->user();

        $coach = Coach::where('id', $coachId)
            ->where('status_verifikasi', 'approved')
            ->firstOrFail();

        $ongoing = CoachUser::where('coach_id', $coach->id)
            ->where('user_id', $akun->id_akun)
            ->whereIn('status', ['pending', 'active'])
            ->latest('id')
            ->first();

        if ($ongoing) {
            if ($ongoing->status === 'active') {
                return response()->json([
                    'success' => true,
                    'message' => "Kamu sedang menjalani program pendampingan aktif bersama Pelatih {$coach->nama}.",
                ]);
            }

            $ongoing->update([
                'catatan_pengajuan' => $request->input('catatan', $ongoing->catatan_pengajuan ?? 'Ingin bergabung sebagai peserta latihan dalam program pendampingan.'),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Permintaan pendampinganmu kepada Pelatih {$coach->nama} sudah tercatat dan menunggu persetujuan.",
            ]);
        }

        CoachUser::create([
            'coach_id'          => $coach->id,
            'user_id'           => $akun->id_akun,
            'status'            => 'pending',
            'catatan_pengajuan' => $request->input('catatan', 'Ingin bergabung sebagai peserta latihan dalam program pendampingan.'),
        ]);

        CoachNotifikasi::create([
            'coach_id' => $coach->id,
            'judul'    => 'Permintaan Peserta Baru',
            'pesan'    => "{$akun->nama_lengkap} mengajukan permintaan pendampingan latihan.",
            'tipe'     => 'peserta',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Permintaan pendampingan berhasil dikirim ke Pelatih {$coach->nama}!",
        ]);
    }

    /**
     * 8B. PESERTA MENYELESAIKAN PROGRAM PENDAMPINGAN ("Program Selesai")
     */
    public function selesaikanProgram(Request $request, $relasiId)
    {
        $akun = $request->user();

        $relasi = CoachUser::with('coach')
            ->where('id', $relasiId)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        if ($relasi->status === 'completed') {
            return response()->json([
                'success' => true,
                'message' => 'Program pendampingan ini sudah ditandai selesai.',
                'data'    => $relasi,
            ]);
        }

        if ($relasi->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya program pendampingan yang sedang aktif yang dapat diselesaikan.',
            ], 422);
        }

        $relasi->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        if ($relasi->coach) {
            CoachNotifikasi::create([
                'coach_id' => $relasi->coach->id,
                'judul'    => 'Program Pendampingan Selesai',
                'pesan'    => "{$akun->nama_lengkap} telah menandai program pendampingan selesai.",
                'tipe'     => 'peserta',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Program pendampingan telah selesai! Sekarang kamu dapat memberikan rating dan ulasan untuk pelatihmu.',
            'data'    => [
                'relasi_id'    => $relasi->id,
                'coach_id'     => $relasi->coach_id,
                'status'       => $relasi->status,
                'completed_at' => $relasi->completed_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * 8C. TAMBAH RATING & ULASAN UNTUK PROGRAM YANG SUDAH SELESAI
     */
    public function storeUlasanProgram(Request $request, $relasiId)
    {
        $akun = $request->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Silakan pilih rating 1 sampai 5 bintang.',
            'rating.min'      => 'Rating minimal 1 bintang.',
            'rating.max'      => 'Rating maksimal 5 bintang.',
        ]);

        $relasi = CoachUser::with('coach')
            ->where('id', $relasiId)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        if ($relasi->status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Ulasan hanya dapat dikirim setelah program pendampingan ditandai selesai.',
            ], 422);
        }

        $sudahAda = CoachReview::where('coach_user_id', $relasi->id)->exists();
        if ($sudahAda) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu sudah memberikan ulasan untuk program pendampingan ini. Gunakan fitur edit jika ingin mengubahnya.',
            ], 422);
        }

        $review = CoachReview::create([
            'coach_user_id' => $relasi->id,
            'coach_id'      => $relasi->coach_id,
            'user_id'       => $akun->id_akun,
            'rating'        => (int) $validated['rating'],
            'ulasan'        => isset($validated['ulasan']) && trim($validated['ulasan']) !== ''
                ? trim($validated['ulasan'])
                : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih! Rating dan ulasanmu untuk Pelatih berhasil dikirim.',
            'data'    => $this->formatReviewItem($review->load('user'), (int) $akun->id_akun),
        ], 201);
    }

    /**
     * 8D. EDIT RATING & ULASAN MILIK SENDIRI (Memperbarui record yang ada)
     */
    public function updateUlasan(Request $request, $ulasanId)
    {
        $akun = $request->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Silakan pilih rating 1 sampai 5 bintang.',
            'rating.min'      => 'Rating minimal 1 bintang.',
            'rating.max'      => 'Rating maksimal 5 bintang.',
        ]);

        $review = CoachReview::where('id', $ulasanId)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        $review->update([
            'rating' => (int) $validated['rating'],
            'ulasan' => isset($validated['ulasan']) && trim($validated['ulasan']) !== ''
                ? trim($validated['ulasan'])
                : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil diperbarui.',
            'data'    => $this->formatReviewItem($review->fresh()->load('user'), (int) $akun->id_akun),
        ]);
    }

    /**
     * 8E. HAPUS ULASAN MILIK SENDIRI
     */
    public function destroyUlasan(Request $request, $ulasanId)
    {
        $akun = $request->user();

        $review = CoachReview::where('id', $ulasanId)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil dihapus.',
        ]);
    }

    /**
     * 9. REKOMENDASI JADWAL OLAHRAGA, NUTRISI, PROGRAM AKTIF & RIWAYAT PROGRAM SELESAI
     */
    public function rekomendasiDariCoach(Request $request)
    {
        $akun = $request->user();

        $ongoingRel = CoachUser::with('coach.akun')
            ->where('user_id', $akun->id_akun)
            ->whereIn('status', ['active', 'pending'])
            ->orderByRaw("FIELD(status, 'active', 'pending')")
            ->latest('id')
            ->first();

        $riwayatProgram = CoachUser::with(['coach.akun', 'review'])
            ->where('user_id', $akun->id_akun)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($rel) use ($akun) {
                return [
                    'relasi_id'     => $rel->id,
                    'status'        => $rel->status,
                    'completed_at'  => $rel->completed_at?->toIso8601String(),
                    'tanggal_label' => $rel->completed_at?->translatedFormat('d M Y'),
                    'coach'         => $rel->coach ? $this->formatPublicCoach($rel->coach, 'completed', $rel->id) : null,
                    'sudah_diulas'  => $rel->review !== null,
                    'ulasan'        => $rel->review ? $this->formatReviewItem($rel->review, (int) $akun->id_akun) : null,
                ];
            });

        $makanan = RekomendasiMakanan::with('coach')
            ->where('user_id', $akun->id_akun)
            ->latest()
            ->get()
            ->map(fn ($m) => [
                'id'             => $m->id,
                'coach_nama'     => $m->coach->nama ?? 'Pelatih GERAK',
                'nama_makanan'   => $m->nama_makanan,
                'kategori'       => $m->kategori,
                'deskripsi'      => $m->deskripsi,
                'kalori'         => $m->kalori,
                'protein'        => $m->protein,
                'karbohidrat'    => $m->karbohidrat,
                'lemak'          => $m->lemak,
                'waktu_konsumsi' => $m->waktu_konsumsi,
                'catatan'        => $m->catatan,
                'created_at'     => $m->created_at?->toIso8601String(),
            ]);

        $olahraga = RekomendasiOlahraga::with('coach')
            ->where('user_id', $akun->id_akun)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($o) => [
                'id'              => $o->id,
                'coach_nama'      => $o->coach->nama ?? 'Pelatih GERAK',
                'pelatih_nama'    => $o->coach->nama ?? 'Pelatih GERAK',
                'nama_olahraga'   => $o->nama_olahraga,
                'deskripsi'       => $o->deskripsi,
                'tanggal'         => $o->tanggal?->toDateString(),
                'waktu'           => $o->waktu,
                'durasi'          => $o->durasi,
                'intensitas'      => $o->intensitas,
                'target'          => $o->target,
                'catatan'         => $o->catatan,
                'status'          => $o->status,
                'status_respons'  => $o->status_respons ?? 'menunggu',
                'catatan_peserta' => $o->catatan_peserta,
                'direspons_pada'  => $o->direspons_pada?->toIso8601String(),
            ]);

        $coachPayload = $ongoingRel?->coach
            ? $this->formatPublicCoach($ongoingRel->coach, $ongoingRel->status, $ongoingRel->id)
            : null;

        return response()->json([
            'success' => true,
            'data'    => [
                'program_aktif'        => $ongoingRel ? [
                    'relasi_id' => $ongoingRel->id,
                    'status'    => $ongoingRel->status,
                    'coach'     => $coachPayload,
                ] : null,
                'coach_aktif'          => $coachPayload,
                'riwayat_program'      => $riwayatProgram,
                'rekomendasi_makanan'  => $makanan,
                'rekomendasi_olahraga' => $olahraga,
            ],
        ]);
    }

    /**
     * 10. PESERTA MENERIMA / MENOLAK REKOMENDASI JADWAL OLAHRAGA DARI PELATIH
     */
    public function responsRekomendasiOlahraga(Request $request, $id)
    {
        $akun = $request->user();

        $rawAksi = strtolower((string) $request->input('aksi', $request->input('status', '')));
        $aksi = match ($rawAksi) {
            'terima', 'accepted', 'approve' => 'terima',
            'tolak', 'rejected', 'reject'   => 'tolak',
            default                         => '',
        };

        if (!in_array($aksi, ['terima', 'tolak'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Aksi respons tidak valid.',
            ], 422);
        }

        $catatanPeserta = $request->input('catatan_peserta') ?? $request->input('alasan_penolakan');

        $rekom = RekomendasiOlahraga::where('id', $id)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        $statusRespons = $aksi === 'terima' ? 'diterima' : 'ditolak';

        if (Schema::hasColumn('rekomendasi_olahraga', 'status_respons')) {
            $rekom->status_respons = $statusRespons;
            $rekom->catatan_peserta = $catatanPeserta;
            $rekom->direspons_pada = now();
        }
        $rekom->save();

        $jadwal = JadwalOlahraga::where('id_rekomendasi_olahraga', $rekom->id)->first();
        if ($jadwal && $aksi === 'tolak') {
            $jadwal->notifikasi()->delete();
            $jadwal->delete();
        }

        try {
            $tglStr = $rekom->tanggal instanceof Carbon
                ? $rekom->tanggal->toDateString()
                : (string) $rekom->tanggal;

            CoachNotifikasi::create([
                'coach_id'      => $rekom->coach_id,
                'judul'         => $aksi === 'terima'
                    ? 'Rekomendasi Jadwal Diterima Peserta'
                    : 'Rekomendasi Jadwal Ditolak Peserta',
                'pesan'         => "{$akun->nama_lengkap} " . ($aksi === 'terima' ? 'menerima' : 'menolak') . " jadwal {$rekom->nama_olahraga} ({$tglStr})."
                    . (!empty($catatanPeserta) ? " Catatan: {$catatanPeserta}" : ''),
                'status_dibaca' => false,
            ]);
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => $aksi === 'terima'
                ? 'Jadwal latihan dari Pelatih telah kamu terima!'
                : 'Jadwal latihan ditolak dan pemberitahuan dikirim ke Pelatih.',
            'data'    => $rekom->fresh(),
        ]);
    }
}