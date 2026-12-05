<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\CoachNotifikasi;
use App\Models\CoachReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KelolaCoachController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));

        $query = Coach::with('akun')
            ->withCount(['activeClients', 'rekomendasiOlahraga', 'rekomendasiMakanan', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->orderByRaw("FIELD(status_verifikasi, 'pending', 'approved', 'rejected')")
            ->latest();

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status_verifikasi', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%")
                  ->orWhere('spesialisasi', 'like', "%{$search}%")
                  ->orWhere('pendidikan_terakhir', 'like', "%{$search}%")
                  ->orWhereHas('akun', fn ($u) => $u->where('email', 'like', "%{$search}%"));
            });
        }

        $coaches = $query->get();

        $counts = [
            'semua'    => Coach::count(),
            'pending'  => Coach::where('status_verifikasi', 'pending')->count(),
            'approved' => Coach::where('status_verifikasi', 'approved')->count(),
            'rejected' => Coach::where('status_verifikasi', 'rejected')->count(),
        ];

        return view('admin.coaches.index', compact('coaches', 'counts', 'status', 'search'));
    }

    public function show($id)
    {
        $coach = Coach::with([
                'akun',
                'clients.user.targetAktif',
                'rekomendasiOlahraga.user',
                'rekomendasiMakanan.user',
                'reviews.user',
            ])
            ->withCount(['activeClients', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->findOrFail($id);

        return view('admin.coaches.show', compact('coach'));
    }

    /**
     * Pratinjau atau unduh dokumen verifikasi privat Coach (KTP, Ijazah, Sertifikat)
     */
    public function dokumen($id, $jenis)
    {
        $coach = Coach::findOrFail($id);

        $mapKolom = [
            'ktp'        => 'file_ktp',
            'ijazah'     => 'file_ijazah',
            'sertifikat' => 'file_sertifikat',
        ];

        if (!isset($mapKolom[$jenis])) {
            abort(404, 'Jenis dokumen tidak valid.');
        }

        $kolom = $mapKolom[$jenis];
        $path = $coach->{$kolom};

        if (empty($path)) {
            abort(404, 'Dokumen tidak ditemukan atau belum diunggah.');
        }

        if (Storage::disk('local')->exists($path)) {
            return response()->file(Storage::disk('local')->path($path));
        }

        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path));
        }

        abort(404, 'File dokumen tidak tersedia di penyimpanan server.');
    }

    public function approve($id)
    {
        $coach = Coach::with('akun')->findOrFail($id);

        $coach->update([
            'status_verifikasi' => 'approved',
            'alasan_penolakan'  => null,
            'verified_at'       => now(),
        ]);

        if ($coach->akun && $coach->akun->status_akun !== 'aktif') {
            $coach->akun->update(['status_akun' => 'aktif']);
        }

        CoachNotifikasi::create([
            'coach_id' => $coach->id,
            'judul'    => 'Pendaftaran Coach Disetujui!',
            'pesan'    => 'Selamat! Akun Coach GERAK kamu telah diverifikasi oleh Admin. Kamu sekarang dapat mengakses Dashboard Coach dan mulai mendampingi pengguna.',
            'tipe'     => 'verifikasi',
        ]);

        return redirect()->back()
            ->with('success', "Pendaftaran Coach {$coach->nama} berhasil disetujui.");
    }

    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi agar calon Coach mengetahui kekurangannya.',
            'alasan_penolakan.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $coach = Coach::findOrFail($id);

        $coach->update([
            'status_verifikasi' => 'rejected',
            'alasan_penolakan'  => trim($validated['alasan_penolakan']),
            'verified_at'       => null,
        ]);

        CoachNotifikasi::create([
            'coach_id' => $coach->id,
            'judul'    => 'Pendaftaran Coach Ditolak',
            'pesan'    => 'Mohon maaf, pendaftaran Coach kamu ditolak oleh Admin. Alasan: ' . trim($validated['alasan_penolakan']),
            'tipe'     => 'verifikasi',
        ]);

        return redirect()->back()
            ->with('success', "Pendaftaran Coach {$coach->nama} telah ditolak beserta alasan penolakan.");
    }

    public function toggleStatus($id)
    {
        $coach = Coach::with('akun')->findOrFail($id);
        $akun = $coach->akun;

        if (!$akun) {
            return redirect()->back()->with('error', 'Data akun Coach tidak ditemukan.');
        }

        $akun->status_akun = $akun->status_akun === 'aktif' ? 'blokir' : 'aktif';
        $akun->save();

        if ($akun->status_akun === 'blokir') {
            $akun->tokens()->delete();
            CoachNotifikasi::create([
                'coach_id' => $coach->id,
                'judul'    => 'Akun Coach Dinonaktifkan',
                'pesan'    => 'Akun Coach kamu dinonaktifkan sementara oleh Admin GERAK.',
                'tipe'     => 'sistem',
            ]);
        } else {
            CoachNotifikasi::create([
                'coach_id' => $coach->id,
                'judul'    => 'Akun Coach Diaktifkan Kembali',
                'pesan'    => 'Akun Coach kamu telah diaktifkan kembali oleh Admin GERAK.',
                'tipe'     => 'sistem',
            ]);
        }

        $label = $akun->status_akun === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->back()
            ->with('success', "Akun Coach {$coach->nama} berhasil {$label}.");
    }

    /**
     * Admin membalas ulasan peserta untuk Coach
     */
    public function replyReview(Request $request, $reviewId)
    {
        $validated = $request->validate([
            'balasan_admin' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'balasan_admin.required' => 'Teks balasan wajib diisi.',
            'balasan_admin.min'      => 'Balasan minimal 3 karakter.',
        ]);

        $review = CoachReview::findOrFail($reviewId);
        $review->update([
            'balasan_admin' => trim($validated['balasan_admin']),
            'dibalas_pada'  => now(),
        ]);

        return redirect()->back()
            ->with('success', 'Balasan Admin pada ulasan peserta berhasil disimpan.');
    }

    /**
     * Admin menghapus ulasan peserta yang tidak pantas
     */
    public function destroyReview($reviewId)
    {
        $review = CoachReview::findOrFail($reviewId);
        $review->delete();

        return redirect()->back()
            ->with('success', 'Ulasan peserta berhasil dihapus.');
    }
}