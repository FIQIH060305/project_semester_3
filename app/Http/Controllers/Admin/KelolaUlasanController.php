<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\CoachReview;
use Illuminate\Http\Request;

class KelolaUlasanController extends Controller
{
    public function index(Request $request)
    {
        $coachId = $request->query('coach_id');
        $rating  = $request->query('rating');
        $status  = $request->query('status'); // semua | belum_dibalas | sudah_dibalas

        // Ringkasan rating per Pelatih yang sudah approved
        $ringkasanPelatih = Coach::where('status_verifikasi', 'approved')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('reviews_avg_rating')
            ->get();

        $query = CoachReview::with(['coach.akun', 'user'])->latest();

        if (!empty($coachId)) {
            $query->where('coach_id', $coachId);
        }

        if (in_array((int) $rating, [1, 2, 3, 4, 5], true)) {
            $query->where('rating', (int) $rating);
        }

        if ($status === 'belum_dibalas') {
            $query->whereNull('balasan_admin');
        } elseif ($status === 'sudah_dibalas') {
            $query->whereNotNull('balasan_admin');
        }

        $reviews = $query->get();

        $statistik = [
            'total'         => CoachReview::count(),
            'rata_rata'     => CoachReview::count() > 0 ? round((float) CoachReview::avg('rating'), 1) : 0.0,
            'belum_dibalas' => CoachReview::whereNull('balasan_admin')->count(),
            'bintang_5'     => CoachReview::where('rating', 5)->count(),
        ];

        return view('admin.ulasan.index', compact(
            'reviews',
            'ringkasanPelatih',
            'statistik',
            'coachId',
            'rating',
            'status'
        ));
    }

    public function reply(Request $request, $id)
    {
        $validated = $request->validate([
            'balasan_admin' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'balasan_admin.required' => 'Isi balasan admin tidak boleh kosong.',
            'balasan_admin.min'      => 'Balasan admin minimal 3 karakter.',
        ]);

        $review = CoachReview::findOrFail($id);
        $review->update([
            'balasan_admin' => trim($validated['balasan_admin']),
            'dibalas_pada'  => now(),
        ]);

        return redirect()->back()
            ->with('success', 'Balasan admin berhasil dikirim dan kini dapat dilihat oleh peserta.');
    }

    public function destroy($id)
    {
        $review = CoachReview::findOrFail($id);
        $review->delete();

        return redirect()->back()
            ->with('success', 'Ulasan berhasil dihapus.');
    }
}