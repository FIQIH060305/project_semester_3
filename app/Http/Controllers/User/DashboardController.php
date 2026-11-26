<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CoachReview;
use App\Models\CoachUser;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $akun = Auth::guard('web')->user();

        $target = $akun->targetAktif;

        $beratTerakhir = $akun->riwayatBeratBadan()
            ->latest('tanggal_pencatatan')->first();

        $totalLangkahHariIni = $akun->riwayatOlahraga()
            ->whereDate('tanggal_waktu', today())->sum('jumlah_langkah');

        $totalJarakHariIni = $akun->riwayatOlahraga()
            ->whereDate('tanggal_waktu', today())->sum('jarak_km');

        $totalKaloriHariIni = $akun->riwayatOlahraga()
            ->whereDate('tanggal_waktu', today())->sum('kalori_terbakar');

        $notifikasiBelumDibaca = Notifikasi::whereHas('jadwal', function ($q) use ($akun) {
                $q->where('id_akun', $akun->id_akun);
            })
            ->where('status_dibaca', false)
            ->latest('waktu_kirim')
            ->get();

        // 1. Progres menuju target berat badan (0-100%)
        $progresTarget = 0;
        $sudahTurun = 0;
        if ($target && $beratTerakhir) {
            $totalHarusTurun = $target->berat_awal - $target->berat_target;
            $sudahTurun = round($target->berat_awal - $beratTerakhir->berat_badan, 1);

            if ($totalHarusTurun > 0) {
                $progresTarget = max(0, min(100, round($sudahTurun / $totalHarusTurun * 100)));
            }
        }

        // 2. Jumlah sesi olahraga bulan ini
        $totalSesiBulanIni = $akun->riwayatOlahraga()
            ->whereMonth('tanggal_waktu', now()->month)
            ->whereYear('tanggal_waktu', now()->year)
            ->count();

        // 3. Data grafik jarak 7 hari terakhir
        $labels7Hari = [];
        $data7Hari = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = today()->subDays($i);
            $labels7Hari[] = $tanggal->translatedFormat('D');
            $data7Hari[] = round(
                $akun->riwayatOlahraga()->whereDate('tanggal_waktu', $tanggal)->sum('jarak_km'),
                2
            );
        }

        // 4. Pelatih yang mendampingi peserta & Ulasan + Balasan Admin
        $pelatihPendamping = CoachUser::with('coach')
            ->where('user_id', $akun->id_akun)
            ->where('status', 'active')
            ->get()
            ->pluck('coach')
            ->filter()
            ->unique('id')
            ->values();

        $ulasanSaya = Schema::hasTable('coach_reviews')
            ? CoachReview::with('coach')
                ->where('user_id', $akun->id_akun)
                ->latest()
                ->get()
                ->keyBy('coach_id')
            : collect();

        return view('user.dashboard', compact(
            'akun', 'target', 'beratTerakhir',
            'totalLangkahHariIni', 'totalJarakHariIni', 'totalKaloriHariIni',
            'notifikasiBelumDibaca',
            'progresTarget', 'sudahTurun', 'totalSesiBulanIni',
            'labels7Hari', 'data7Hari',
            'pelatihPendamping', 'ulasanSaya'
        ));
    }

    public function storeUlasanPelatih(Request $request)
    {
        $akun = Auth::guard('web')->user();

        $validated = $request->validate([
            'coach_id' => ['required', 'integer', 'exists:coaches,id'],
            'rating'   => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan'   => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Silakan pilih rating 1 sampai 5 bintang.',
            'rating.min'      => 'Rating minimal 1 bintang.',
            'rating.max'      => 'Rating maksimal 5 bintang.',
        ]);

        // Pastikan peserta hanya bisa menilai pelatih yang mendampinginya secara aktif
        $terhubung = CoachUser::where('user_id', $akun->id_akun)
            ->where('coach_id', $validated['coach_id'])
            ->where('status', 'active')
            ->exists();

        if (!$terhubung) {
            return redirect()->back()
                ->with('error', 'Kamu hanya dapat memberikan ulasan kepada Pelatih yang mendampingimu.');
        }

        CoachReview::updateOrCreate(
            [
                'coach_id' => $validated['coach_id'],
                'user_id'  => $akun->id_akun,
            ],
            [
                'rating' => (int) $validated['rating'],
                'ulasan' => isset($validated['ulasan']) ? trim($validated['ulasan']) : null,
            ]
        );

        return redirect()->back()
            ->with('success', 'Terima kasih! Rating dan ulasanmu untuk Pelatih berhasil disimpan.');
    }
}