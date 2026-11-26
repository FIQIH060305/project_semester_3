<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Coach;
use App\Models\CoachReview;
use App\Models\KontenEdukasi;
use App\Models\RiwayatOlahraga;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalPengguna   = Akun::where('role', 'user')->count();
        $totalAkunAktif  = Akun::where('role', 'user')->where('status_akun', 'aktif')->count();

        $totalCoach      = Coach::count();
        $coachPending    = Coach::where('status_verifikasi', 'pending')->count();
        $coachApproved   = Coach::where('status_verifikasi', 'approved')->count();

        $totalKonten     = KontenEdukasi::count();
        $kontenPerTipe   = KontenEdukasi::selectRaw('tipe_konten, count(*) as total')
            ->groupBy('tipe_konten')->pluck('total', 'tipe_konten');

        $totalRiwayat    = RiwayatOlahraga::count();

        $totalUlasan     = 0;
        $rataRating      = 0.0;
        $belumDibalas    = 0;
        $ulasanTerbaru   = collect();

        if (Schema::hasTable('coach_reviews')) {
            $totalUlasan   = CoachReview::count();
            $rataRating    = $totalUlasan > 0 ? round((float) CoachReview::avg('rating'), 1) : 0.0;
            $belumDibalas  = CoachReview::whereNull('balasan_admin')->count();
            $ulasanTerbaru = CoachReview::with(['coach', 'user'])
                ->latest()
                ->take(5)
                ->get();
        }

        return view('admin.dashboard', compact(
            'totalPengguna',
            'totalAkunAktif',
            'totalCoach',
            'coachPending',
            'coachApproved',
            'totalKonten',
            'kontenPerTipe',
            'totalRiwayat',
            'totalUlasan',
            'rataRating',
            'belumDibalas',
            'ulasanTerbaru'
        ));
    }
}