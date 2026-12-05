<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CoachNotifikasi;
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

        // 4. Program pendampingan aktif/pending & riwayat program selesai beserta ulasan
        $programBerjalan = CoachUser::with([
                'coach' => function ($q) {
                    $q->with(['akun', 'reviews.user'])
                      ->withCount('reviews')
                      ->withAvg('reviews', 'rating');
                },
            ])
            ->where('user_id', $akun->id_akun)
            ->whereIn('status', ['active', 'pending'])
            ->orderByRaw("FIELD(status, 'active', 'pending')")
            ->latest('id')
            ->get()
            ->filter(fn ($rel) => $rel->coach !== null)
            ->values();

        $programSelesai = CoachUser::with([
                'coach' => function ($q) {
                    $q->with(['akun', 'reviews.user'])
                      ->withCount('reviews')
                      ->withAvg('reviews', 'rating');
                },
                'review',
            ])
            ->where('user_id', $akun->id_akun)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn ($rel) => $rel->coach !== null)
            ->map(function ($rel) use ($akun) {
                // Kompatibilitas ulasan lama sebelum migrasi coach_user_id
                if (!$rel->review && Schema::hasTable('coach_reviews')) {
                    $legacy = CoachReview::where('coach_id', $rel->coach_id)
                        ->where('user_id', $akun->id_akun)
                        ->whereNull('coach_user_id')
                        ->first();
                    if ($legacy) {
                        $legacy->update(['coach_user_id' => $rel->id]);
                        $rel->setRelation('review', $legacy);
                    }
                }
                return $rel;
            })
            ->values();

        return view('user.dashboard', compact(
            'akun', 'target', 'beratTerakhir',
            'totalLangkahHariIni', 'totalJarakHariIni', 'totalKaloriHariIni',
            'notifikasiBelumDibaca',
            'progresTarget', 'sudahTurun', 'totalSesiBulanIni',
            'labels7Hari', 'data7Hari',
            'programBerjalan', 'programSelesai'
        ));
    }

    /**
     * Peserta menandai program pendampingan aktif sebagai selesai
     */
    public function selesaikanProgram($relasiId)
    {
        $akun = Auth::guard('web')->user();

        $relasi = CoachUser::with('coach')
            ->where('id', $relasiId)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        if ($relasi->status !== 'active') {
            return redirect()->back()
                ->with('error', 'Hanya program pendampingan yang sedang aktif yang dapat diselesaikan.');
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

        return redirect()->back()
            ->with('success', 'Program pendampingan telah selesai! Sekarang kamu dapat memberikan rating dan ulasan untuk pelatihmu.');
    }

    /**
     * Simpan rating & ulasan baru untuk program pendampingan yang sudah selesai
     */
    public function storeUlasanPelatih(Request $request)
    {
        $akun = Auth::guard('web')->user();

        $validated = $request->validate([
            'coach_user_id' => ['required', 'integer', 'exists:coach_user,id'],
            'rating'        => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan'        => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Silakan pilih rating 1 sampai 5 bintang.',
            'rating.min'      => 'Rating minimal 1 bintang.',
            'rating.max'      => 'Rating maksimal 5 bintang.',
        ]);

        $relasi = CoachUser::where('id', $validated['coach_user_id'])
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        if ($relasi->status !== 'completed') {
            return redirect()->back()
                ->with('error', 'Ulasan hanya dapat dikirim setelah program pendampingan ditandai selesai.');
        }

        $existing = CoachReview::where('coach_user_id', $relasi->id)->first();
        if ($existing) {
            $existing->update([
                'rating' => (int) $validated['rating'],
                'ulasan' => isset($validated['ulasan']) && trim($validated['ulasan']) !== ''
                    ? trim($validated['ulasan'])
                    : null,
            ]);

            return redirect()->back()
                ->with('success', 'Rating dan ulasanmu untuk Pelatih berhasil diperbarui.');
        }

        CoachReview::create([
            'coach_user_id' => $relasi->id,
            'coach_id'      => $relasi->coach_id,
            'user_id'       => $akun->id_akun,
            'rating'        => (int) $validated['rating'],
            'ulasan'        => isset($validated['ulasan']) && trim($validated['ulasan']) !== ''
                ? trim($validated['ulasan'])
                : null,
        ]);

        return redirect()->back()
            ->with('success', 'Terima kasih! Rating dan ulasanmu untuk Pelatih berhasil dikirim.');
    }

    /**
     * Edit rating & ulasan milik sendiri
     */
    public function updateUlasanPelatih(Request $request, $ulasanId)
    {
        $akun = Auth::guard('web')->user();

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

        return redirect()->back()
            ->with('success', 'Ulasan berhasil diperbarui.');
    }

    /**
     * Hapus ulasan milik sendiri
     */
    public function destroyUlasanPelatih($ulasanId)
    {
        $akun = Auth::guard('web')->user();

        $review = CoachReview::where('id', $ulasanId)
            ->where('user_id', $akun->id_akun)
            ->firstOrFail();

        $review->delete();

        return redirect()->back()
            ->with('success', 'Ulasan berhasil dihapus.');
    }
}