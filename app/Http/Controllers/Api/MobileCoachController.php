<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Coach;
use App\Models\CoachNotifikasi;
use App\Models\CoachUser;
use App\Models\JadwalOlahraga;
use App\Models\JenisOlahraga;
use App\Models\Notifikasi;
use App\Models\RekomendasiMakanan;
use App\Models\RekomendasiOlahraga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MobileCoachController extends Controller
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

    private function findCoachByAkun($akun): ?Coach
    {
        if (!$akun) {
            return null;
        }

        $query = Coach::query();
        if (Schema::hasColumn('coaches', 'id_akun')) {
            $query->where('id_akun', $akun->id_akun);
        } elseif (Schema::hasColumn('coaches', 'user_id')) {
            $query->where('user_id', $akun->id_akun);
        } elseif (Schema::hasColumn('coaches', 'akun_id')) {
            $query->where('akun_id', $akun->id_akun);
        } else {
            $query->where('email', $akun->email);
        }

        return $query->first();
    }

    private function getCoach(Request $request): Coach
    {
        $coach = $request->attributes->get('coach');
        if ($coach instanceof Coach) {
            return $coach;
        }

        $coach = $this->findCoachByAkun($request->user());
        if ($coach) {
            return $coach;
        }

        abort(403, 'Profil Pelatih tidak ditemukan untuk akun ini.');
    }

    private function ensureActiveParticipant(Coach $coach, int $userId): bool
    {
        return CoachUser::where('coach_id', $coach->id)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->exists();
    }

    private function formatParticipantSummary(Akun $user, ?CoachUser $rel = null): array
    {
        $target = method_exists($user, 'targetAktif') ? $user->targetAktif : null;

        $beratTerakhir = null;
        if (method_exists($user, 'riwayatBeratBadan')) {
            try {
                $beratTerakhir = $user->riwayatBeratBadan()
                    ->latest('tanggal_pencatatan')
                    ->first();
            } catch (\Throwable $e) {
                $beratTerakhir = null;
            }
        }

        $totalSesi = 0;
        $sesiTerakhir = null;
        if (method_exists($user, 'riwayatOlahraga')) {
            try {
                $totalSesi = $user->riwayatOlahraga()->count();
                $sesiTerakhir = $user->riwayatOlahraga()
                    ->with('jenisOlahraga')
                    ->latest('tanggal_waktu')
                    ->first();
            } catch (\Throwable $e) {
                $totalSesi = 0;
            }
        }

        $beratSekarang = $beratTerakhir
            ? (float) $beratTerakhir->berat_badan
            : (float) ($user->berat_badan_awal ?? 0);

        $progresPersen = 0;
        if ($target && ($target->berat_awal - $target->berat_target) > 0) {
            $turun = $target->berat_awal - $beratSekarang;
            $progresPersen = max(0, min(100, (int) round(($turun / ($target->berat_awal - $target->berat_target)) * 100)));
        }

        return [
            'relasi_id'          => $rel?->id,
            'status_hubungan'    => $rel?->status ?? 'active',
            'status_latihan'     => $totalSesi > 0 ? 'Aktif Berlatih' : 'Belum Mulai',
            'aktivitas_terakhir' => $sesiTerakhir
                ? (($sesiTerakhir->jenisOlahraga->nama_jenis ?? 'Latihan') . ' • ' . $sesiTerakhir->jarak_km . ' km')
                : 'Belum ada catatan latihan',
            'catatan_pengajuan'  => $rel?->catatan_pengajuan ?? $rel?->catatan ?? null,
            'tanggal_terhubung'  => $rel?->updated_at?->toDateString(),
            'id_akun'            => $user->id_akun,
            'nama_lengkap'       => $user->nama_lengkap,
            'email'              => $user->email,
            'jenis_kelamin'      => $user->jenis_kelamin,
            'usia'               => $user->usia,
            'tinggi_badan'       => (float) ($user->tinggi_badan ?? 0),
            'berat_awal'         => (float) ($target?->berat_awal ?? $user->berat_badan_awal ?? 0),
            'berat_sekarang'     => $beratSekarang,
            'berat_target'       => (float) ($target?->berat_target ?? 0),
            'progres_persen'     => $progresPersen,
            'total_sesi'         => $totalSesi,
            'foto_profil'        => $this->resolveFotoUrl($user->foto_profil),
        ];
    }

    /**
     * 1. DASHBOARD PELATIH
     */
    public function dashboard(Request $request)
    {
        $akun = $request->user();
        $coach = $this->getCoach($request);

        $activeRels = CoachUser::where('coach_id', $coach->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();

        $pendingCount = CoachUser::where('coach_id', $coach->id)
            ->where('status', 'pending')
            ->count();

        $completedCount = CoachUser::where('coach_id', $coach->id)
            ->where('status', 'completed')
            ->count();

        $totalRekomOlahraga = RekomendasiOlahraga::where('coach_id', $coach->id)->count();

        $menungguResponsCount = Schema::hasColumn('rekomendasi_olahraga', 'status_respons')
            ? RekomendasiOlahraga::where('coach_id', $coach->id)
                ->where('status_respons', 'menunggu')
                ->count()
            : RekomendasiOlahraga::where('coach_id', $coach->id)
                ->where('status', 'belum')
                ->count();

        $unreadNotif = 0;
        try {
            $unreadNotif = CoachNotifikasi::where('coach_id', $coach->id)
                ->where('status_dibaca', false)
                ->count();
        } catch (\Throwable $e) {}

        $activeUserIds = $activeRels->pluck('user_id')->all();

        $pesertaList = $activeRels
            ->map(function ($r) {
                $user = Akun::where('id_akun', $r->user_id)->first();
                return $user ? $this->formatParticipantSummary($user, $r) : null;
            })
            ->filter()
            ->values();

        $aktivitasTerbaru = collect();
        if (!empty($activeUserIds) && Schema::hasTable('riwayat_olahraga')) {
            try {
                $aktivitasTerbaru = DB::table('riwayat_olahraga')
                    ->join('akun', 'riwayat_olahraga.id_akun', '=', 'akun.id_akun')
                    ->leftJoin('jenis_olahraga', 'riwayat_olahraga.id_jenis', '=', 'jenis_olahraga.id_jenis')
                    ->whereIn('riwayat_olahraga.id_akun', $activeUserIds)
                    ->orderByDesc('riwayat_olahraga.tanggal_waktu')
                    ->limit(5)
                    ->select(
                        'riwayat_olahraga.id_riwayat',
                        'akun.id_akun as user_id',
                        'akun.nama_lengkap as nama_peserta',
                        'jenis_olahraga.nama_jenis as jenis_olahraga',
                        'riwayat_olahraga.jarak_km',
                        'riwayat_olahraga.durasi_waktu',
                        'riwayat_olahraga.kalori_terbakar',
                        'riwayat_olahraga.tanggal_waktu'
                    )
                    ->get();
            } catch (\Throwable $e) {
                $aktivitasTerbaru = collect();
            }
        }

        $totalUlasan = $coach->reviews()->count();
        $ratingRataRata = $totalUlasan > 0 ? round((float) $coach->reviews()->avg('rating'), 1) : 0.0;

        return response()->json([
            'success' => true,
            'data' => [
                'coach' => [
                    'id'                   => $coach->id,
                    'id_akun'              => $akun->id_akun,
                    'nama'                 => $coach->nama,
                    'jenis_kelamin'        => $coach->jenis_kelamin,
                    'email'                => $akun->email,
                    'tempat_lahir'         => $coach->tempat_lahir,
                    'tanggal_lahir'        => $coach->tanggal_lahir?->toDateString(),
                    'usia'                 => $coach->usia,
                    'no_hp'                => $coach->no_hp,
                    'alamat'               => $coach->alamat,
                    'spesialisasi'         => $coach->spesialisasi,
                    'spesialisasi_list'    => $coach->spesialisasi_list,
                    'pendidikan_terakhir'  => $coach->pendidikan_terakhir,
                    'lama_pengalaman'      => $coach->lama_pengalaman,
                    'deskripsi_pengalaman' => $coach->deskripsi_pengalaman ?? $coach->bio,
                    'bio'                  => $coach->deskripsi_pengalaman ?? $coach->bio,
                    'status_verifikasi'    => $coach->status_verifikasi,
                    'foto_profil'          => $coach->foto_profil_url,
                    'rating_rata_rata'     => $ratingRataRata,
                    'total_ulasan'         => $totalUlasan,
                ],
                'statistik' => [
                    'jumlah_peserta_aktif'    => $pesertaList->count(),
                    'jumlah_klien_aktif'      => $pesertaList->count(),
                    'program_selesai'         => $completedCount,
                    'permintaan_pending'      => $pendingCount,
                    'total_rekom_olahraga'    => $totalRekomOlahraga,
                    'menunggu_respons'        => $menungguResponsCount,
                    'notifikasi_belum_dibaca' => $unreadNotif,
                ],
                'aktivitas_terbaru' => $aktivitasTerbaru,
                'peserta_terhubung' => $pesertaList,
                'klien_terhubung'   => $pesertaList,
            ],
        ]);
    }

    /**
     * 2. DAFTAR PESERTA LATIHAN YANG TERHUBUNG & PERMINTAAN PENDAMPINGAN
     */
    public function indexKlien(Request $request)
    {
        $coach = $this->getCoach($request);

        $aktif = CoachUser::where('coach_id', $coach->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get()
            ->map(function ($r) {
                $user = Akun::where('id_akun', $r->user_id)->first();
                return $user ? $this->formatParticipantSummary($user, $r) : null;
            })
            ->filter()
            ->values();

        $pending = CoachUser::where('coach_id', $coach->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get()
            ->map(function ($r) {
                $user = Akun::where('id_akun', $r->user_id)->first();
                return $user ? $this->formatParticipantSummary($user, $r) : null;
            })
            ->filter()
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'aktif'   => $aktif,
                'pending' => $pending,
            ],
        ]);
    }

    /**
     * 2B. TERIMA / TOLAK PERMINTAAN PENDAMPINGAN DARI PESERTA
     */
    public function respondPermintaanKlien(Request $request, $relasiId)
    {
        $coach = $this->getCoach($request);

        $validated = $request->validate([
            'aksi' => ['required', 'in:approve,reject'],
        ]);

        $relasi = CoachUser::where('coach_id', $coach->id)
            ->where('id', $relasiId)
            ->firstOrFail();

        $user = Akun::where('id_akun', $relasi->user_id)->first();

        $relasi->status = $validated['aksi'] === 'approve' ? 'active' : 'rejected';
        $relasi->save();

        return response()->json([
            'success' => true,
            'message' => $validated['aksi'] === 'approve'
                ? 'Permintaan pendampingan ' . ($user?->nama_lengkap ?? 'Peserta') . ' telah disetujui!'
                : 'Permintaan pendampingan peserta ditolak.',
        ]);
    }

    /**
     * 2C. DETAIL PROFIL & PERKEMBANGAN LATIHAN PESERTA
     */
    public function detailKlien(Request $request, $userId)
    {
        $coach = $this->getCoach($request);

        $relasi = CoachUser::where('coach_id', $coach->id)
            ->where('user_id', $userId)
            ->whereIn('status', ['active', 'pending', 'completed'])
            ->latest('id')
            ->firstOrFail();

        $user = Akun::where('id_akun', $relasi->user_id)->firstOrFail();

        $riwayatOlahraga = collect();
        if (method_exists($user, 'riwayatOlahraga')) {
            try {
                $riwayatOlahraga = $user->riwayatOlahraga()
                    ->with('jenisOlahraga')
                    ->latest('tanggal_waktu')
                    ->take(10)
                    ->get()
                    ->map(fn ($r) => [
                        'id_riwayat'      => $r->id_riwayat,
                        'jenis_olahraga'  => $r->jenisOlahraga->nama_jenis ?? 'Berlari',
                        'jarak_km'        => (float) $r->jarak_km,
                        'durasi_waktu'    => $r->durasi_waktu,
                        'jumlah_langkah'  => (int) $r->jumlah_langkah,
                        'kalori_terbakar' => (float) $r->kalori_terbakar,
                        'tanggal_waktu'   => $r->tanggal_waktu,
                    ]);
            } catch (\Throwable $e) {}
        }

        $riwayatBerat = collect();
        if (method_exists($user, 'riwayatBeratBadan')) {
            try {
                $riwayatBerat = $user->riwayatBeratBadan()
                    ->orderByDesc('tanggal_pencatatan')
                    ->take(10)
                    ->get()
                    ->map(fn ($b) => [
                        'tanggal'     => $b->tanggal_pencatatan,
                        'berat_badan' => (float) $b->berat_badan,
                        'bmi'         => (float) $b->bmi,
                    ]);
            } catch (\Throwable $e) {}
        }

        $rekomOlahraga = RekomendasiOlahraga::where('coach_id', $coach->id)
            ->where('user_id', $user->id_akun)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'profil'               => $this->formatParticipantSummary($user, $relasi),
                'riwayat_olahraga'     => $riwayatOlahraga,
                'riwayat_berat'        => $riwayatBerat,
                'rekomendasi_olahraga' => $rekomOlahraga,
            ],
        ]);
    }

    /**
     * 3. REKOMENDASI JADWAL OLAHRAGA (INDEX, STORE, UPDATE, DESTROY)
     */
    public function indexRekomendasiOlahraga(Request $request)
    {
        $coach = $this->getCoach($request);

        $query = RekomendasiOlahraga::where('coach_id', $coach->id)
            ->orderByDesc('id');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        $items = $query->get()->map(function ($item) {
            $namaUser = Akun::where('id_akun', $item->user_id)->value('nama_lengkap') ?? 'Peserta';
            return [
                'id'              => $item->id,
                'coach_id'        => $item->coach_id,
                'user_id'         => $item->user_id,
                'nama_peserta'    => $namaUser,
                'nama_user'       => $namaUser,
                'nama_olahraga'   => $item->nama_olahraga,
                'deskripsi'       => $item->deskripsi,
                'tanggal'         => $item->tanggal?->toDateString() ?? $item->tanggal,
                'waktu'           => $item->waktu,
                'durasi'          => $item->durasi,
                'intensitas'      => $item->intensitas,
                'target'          => $item->target,
                'catatan'         => $item->catatan,
                'status'          => $item->status,
                'status_respons'  => $item->status_respons ?? 'menunggu',
                'catatan_peserta' => $item->catatan_peserta,
                'direspons_pada'  => $item->direspons_pada?->toIso8601String(),
                'created_at'      => $item->created_at?->toIso8601String(),
            ];
        });

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function storeRekomendasiOlahraga(Request $request)
    {
        $coach = $this->getCoach($request);

        $validated = $request->validate([
            'user_id'       => ['required', 'integer', 'exists:akun,id_akun'],
            'nama_olahraga' => ['required', 'string', 'max:150'],
            'deskripsi'     => ['nullable', 'string', 'max:1000'],
            'tanggal'       => ['required', 'date'],
            'waktu'         => ['required', 'string', 'max:10'],
            'durasi'        => ['required', 'integer', 'min:1', 'max:300'],
            'intensitas'    => ['required', 'in:Ringan,Sedang,Berat'],
            'target'        => ['nullable', 'string', 'max:200'],
            'catatan'       => ['nullable', 'string', 'max:1000'],
        ]);

        if (!$this->ensureActiveParticipant($coach, (int) $validated['user_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta belum terhubung aktif dengan Pelatih ini.',
            ], 403);
        }

        $rekom = DB::transaction(function () use ($coach, $validated) {
            $payload = [
                'coach_id'      => $coach->id,
                'user_id'       => $validated['user_id'],
                'nama_olahraga' => $validated['nama_olahraga'],
                'deskripsi'     => $validated['deskripsi'] ?? null,
                'tanggal'       => $validated['tanggal'],
                'waktu'         => $validated['waktu'],
                'durasi'        => $validated['durasi'],
                'intensitas'    => $validated['intensitas'],
                'target'        => $validated['target'] ?? "{$validated['nama_olahraga']} {$validated['durasi']} menit",
                'catatan'       => $validated['catatan'] ?? null,
                'status'        => 'belum',
            ];

            if (Schema::hasColumn('rekomendasi_olahraga', 'status_respons')) {
                $payload['status_respons'] = 'menunggu';
            }

            $rekom = RekomendasiOlahraga::create($payload);

            $jenis = JenisOlahraga::where('nama_jenis', 'like', "%{$validated['nama_olahraga']}%")->first()
                ?? JenisOlahraga::first()
                ?? JenisOlahraga::create(['nama_jenis' => 'Lari', 'met' => 6.0]);

            $labelTugas = "{$validated['nama_olahraga']} ({$validated['durasi']} menit • {$validated['intensitas']})";

            $jadwal = JadwalOlahraga::create([
                'id_akun'                 => $validated['user_id'],
                'id_jenis'                => $jenis->id_jenis,
                'id_admin'                => null,
                'id_coach'                => $coach->id,
                'id_rekomendasi_olahraga' => $rekom->id,
                'sumber'                  => 'coach',
                'tugas'                   => $labelTugas,
                'tanggal_tugas'           => $validated['tanggal'],
                'status'                  => 'belum',
            ]);

            Notifikasi::create([
                'id_jadwal'     => $jadwal->id_jadwal,
                'pesan'         => "Rekomendasi jadwal olahraga baru dari Pelatih {$coach->nama}: {$labelTugas} pukul {$validated['waktu']}. Silakan konfirmasi jadwal.",
                'waktu_kirim'   => now(),
                'status_dibaca' => false,
            ]);

            return $rekom;
        });

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi jadwal olahraga berhasil dikirim ke peserta!',
            'data'    => $rekom,
        ], 201);
    }

    public function updateRekomendasiOlahraga(Request $request, $id)
    {
        $coach = $this->getCoach($request);

        $rekom = RekomendasiOlahraga::where('coach_id', $coach->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'nama_olahraga' => ['required', 'string', 'max:150'],
            'deskripsi'     => ['nullable', 'string', 'max:1000'],
            'tanggal'       => ['required', 'date'],
            'waktu'         => ['required', 'string', 'max:10'],
            'durasi'        => ['required', 'integer', 'min:1', 'max:300'],
            'intensitas'    => ['required', 'in:Ringan,Sedang,Berat'],
            'target'        => ['nullable', 'string', 'max:200'],
            'catatan'       => ['nullable', 'string', 'max:1000'],
        ]);

        if (Schema::hasColumn('rekomendasi_olahraga', 'status_respons') && $rekom->status_respons === 'ditolak') {
            $validated['status_respons'] = 'menunggu';
            $validated['catatan_peserta'] = null;
        }

        $rekom->update($validated);

        $jadwal = JadwalOlahraga::where('id_rekomendasi_olahraga', $rekom->id)->first();
        if ($jadwal) {
            $jadwal->update([
                'tugas'         => "{$validated['nama_olahraga']} ({$validated['durasi']} menit • {$validated['intensitas']})",
                'tanggal_tugas' => $validated['tanggal'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi jadwal olahraga berhasil diperbarui.',
            'data'    => $rekom->fresh(),
        ]);
    }

    public function destroyRekomendasiOlahraga(Request $request, $id)
    {
        $coach = $this->getCoach($request);

        $rekom = RekomendasiOlahraga::where('coach_id', $coach->id)
            ->where('id', $id)
            ->firstOrFail();

        $jadwal = JadwalOlahraga::where('id_rekomendasi_olahraga', $rekom->id)->first();
        if ($jadwal) {
            $jadwal->notifikasi()->delete();
            $jadwal->delete();
        }

        $rekom->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi jadwal olahraga berhasil dihapus.',
        ]);
    }

    /**
     * 4. REKOMENDASI MAKANAN DIET (INDEX, STORE, UPDATE, DESTROY)
     */
    public function indexRekomendasiMakanan(Request $request)
    {
        $coach = $this->getCoach($request);

        $query = RekomendasiMakanan::where('coach_id', $coach->id)
            ->orderByDesc('id');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        $items = $query->get()->map(function ($item) {
            $namaUser = Akun::where('id_akun', $item->user_id)->value('nama_lengkap') ?? 'Peserta';
            return [
                'id'             => $item->id,
                'coach_id'       => $item->coach_id,
                'user_id'        => $item->user_id,
                'nama_peserta'   => $namaUser,
                'nama_user'      => $namaUser,
                'nama_makanan'   => $item->nama_makanan,
                'kategori'       => $item->kategori,
                'deskripsi'      => $item->deskripsi,
                'kalori'         => $item->kalori,
                'protein'        => $item->protein,
                'karbohidrat'    => $item->karbohidrat,
                'lemak'          => $item->lemak,
                'waktu_konsumsi' => $item->waktu_konsumsi,
                'catatan'        => $item->catatan,
                'created_at'     => $item->created_at?->toIso8601String(),
            ];
        });

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function storeRekomendasiMakanan(Request $request)
    {
        $coach = $this->getCoach($request);

        $validated = $request->validate([
            'user_id'        => ['required', 'integer', 'exists:akun,id_akun'],
            'nama_makanan'   => ['required', 'string', 'max:150'],
            'kategori'       => ['required', 'in:Sarapan,Makan Siang,Makan Malam,Camilan'],
            'deskripsi'      => ['nullable', 'string', 'max:1000'],
            'kalori'         => ['required', 'integer', 'min:0', 'max:5000'],
            'protein'        => ['required', 'numeric', 'min:0', 'max:500'],
            'karbohidrat'    => ['required', 'numeric', 'min:0', 'max:500'],
            'lemak'          => ['required', 'numeric', 'min:0', 'max:500'],
            'waktu_konsumsi' => ['nullable', 'string', 'max:20'],
            'catatan'        => ['nullable', 'string', 'max:1000'],
        ]);

        if (!$this->ensureActiveParticipant($coach, (int) $validated['user_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta belum terhubung aktif dengan Pelatih ini.',
            ], 403);
        }

        $makanan = RekomendasiMakanan::create([
            'coach_id'       => $coach->id,
            'user_id'        => $validated['user_id'],
            'nama_makanan'   => $validated['nama_makanan'],
            'kategori'       => $validated['kategori'],
            'deskripsi'      => $validated['deskripsi'] ?? null,
            'kalori'         => $validated['kalori'],
            'protein'        => $validated['protein'],
            'karbohidrat'    => $validated['karbohidrat'],
            'lemak'          => $validated['lemak'],
            'waktu_konsumsi' => $validated['waktu_konsumsi'] ?? null,
            'catatan'        => $validated['catatan'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi nutrisi berhasil ditambahkan!',
            'data'    => $makanan,
        ], 201);
    }

    public function updateRekomendasiMakanan(Request $request, $id)
    {
        $coach = $this->getCoach($request);

        $makanan = RekomendasiMakanan::where('coach_id', $coach->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'nama_makanan'   => ['required', 'string', 'max:150'],
            'kategori'       => ['required', 'in:Sarapan,Makan Siang,Makan Malam,Camilan'],
            'deskripsi'      => ['nullable', 'string', 'max:1000'],
            'kalori'         => ['required', 'integer', 'min:0', 'max:5000'],
            'protein'        => ['required', 'numeric', 'min:0', 'max:500'],
            'karbohidrat'    => ['required', 'numeric', 'min:0', 'max:500'],
            'lemak'          => ['required', 'numeric', 'min:0', 'max:500'],
            'waktu_konsumsi' => ['nullable', 'string', 'max:20'],
            'catatan'        => ['nullable', 'string', 'max:1000'],
        ]);

        $makanan->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi nutrisi berhasil diperbarui.',
            'data'    => $makanan->fresh(),
        ]);
    }

    public function destroyRekomendasiMakanan(Request $request, $id)
    {
        $coach = $this->getCoach($request);

        $makanan = RekomendasiMakanan::where('coach_id', $coach->id)
            ->where('id', $id)
            ->firstOrFail();

        $makanan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi nutrisi berhasil dihapus.',
        ]);
    }

    /**
     * 5. NOTIFIKASI & PROFIL PELATIH
     */
    public function notifikasi(Request $request)
    {
        $coach = $this->getCoach($request);
        $list = CoachNotifikasi::where('coach_id', $coach->id)
            ->orderByDesc('id')
            ->get();

        return response()->json(['success' => true, 'data' => $list]);
    }

    public function tandaiNotifikasiDibaca(Request $request)
    {
        $coach = $this->getCoach($request);
        CoachNotifikasi::where('coach_id', $coach->id)
            ->update(['status_dibaca' => true]);

        return response()->json(['success' => true]);
    }

    public function updateProfile(Request $request)
    {
        $akun = $request->user();
        $coach = $this->getCoach($request);

        $rawSpes = $request->input('spesialisasi');
        if (is_string($rawSpes) && str_starts_with(trim($rawSpes), '[')) {
            $decoded = json_decode($rawSpes, true);
            if (is_array($decoded)) {
                $request->merge(['spesialisasi_array' => $decoded]);
            }
        } elseif (is_array($rawSpes)) {
            $request->merge(['spesialisasi_array' => $rawSpes]);
        }

        $validated = $request->validate([
            'nama'                 => ['required', 'string', 'max:100'],
            'jenis_kelamin'        => ['nullable', 'in:L,P'],
            'tempat_lahir'         => ['required', 'string', 'max:100'],
            'tanggal_lahir'        => ['required', 'date', 'before:-17 years'],
            'no_hp'                => ['required', 'string', 'regex:/^(08|\+628|628)[0-9]{8,12}$/'],
            'alamat'               => ['nullable', 'string', 'max:500'],
            'spesialisasi'         => ['nullable'],
            'spesialisasi_array'   => ['nullable', 'array'],
            'spesialisasi_array.*' => ['string', Rule::in(Coach::OPSI_SPESIALISASI)],
            'pendidikan_terakhir'  => ['nullable', 'string', 'max:120'],
            'lama_pengalaman'      => ['nullable', 'string', 'max:60'],
            'deskripsi_pengalaman' => ['nullable', 'string', 'max:1000'],
            'bio'                  => ['nullable', 'string', 'max:1000'],
            'foto_profil'          => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if ($request->hasFile('foto_profil')) {
            if (!empty($coach->foto_profil) && Storage::disk('public')->exists($coach->foto_profil)) {
                Storage::disk('public')->delete($coach->foto_profil);
            }
            $storedPath = $request->file('foto_profil')->store('coach_profiles', 'public');
            $coach->foto_profil = $storedPath;
            $akun->foto_profil = $storedPath;
        }

        $akun->nama_lengkap = $validated['nama'];
        if (!empty($validated['jenis_kelamin'])) {
            $akun->jenis_kelamin = $validated['jenis_kelamin'];
        }
        $akun->save();

        $spesialisasiStr = !empty($validated['spesialisasi_array'])
            ? implode(', ', $validated['spesialisasi_array'])
            : (is_string($validated['spesialisasi'] ?? null) ? $validated['spesialisasi'] : $coach->spesialisasi);

        $deskripsi = $validated['deskripsi_pengalaman'] ?? $validated['bio'] ?? $coach->deskripsi_pengalaman;

        $coach->update([
            'nama'                 => $validated['nama'],
            'jenis_kelamin'        => $validated['jenis_kelamin'] ?? $coach->jenis_kelamin,
            'tempat_lahir'         => $validated['tempat_lahir'],
            'tanggal_lahir'        => $validated['tanggal_lahir'],
            'no_hp'                => $validated['no_hp'],
            'alamat'               => $validated['alamat'] ?? $coach->alamat,
            'spesialisasi'         => $spesialisasiStr,
            'pendidikan_terakhir'  => $validated['pendidikan_terakhir'] ?? $coach->pendidikan_terakhir,
            'lama_pengalaman'      => $validated['lama_pengalaman'] ?? $coach->lama_pengalaman,
            'deskripsi_pengalaman' => $deskripsi,
            'bio'                  => $deskripsi,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil Pelatih berhasil diperbarui!',
            'coach'   => $coach->fresh(),
        ]);
    }
}