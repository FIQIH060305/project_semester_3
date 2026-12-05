<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Coach;
use App\Models\CoachNotifikasi;
use App\Models\Target;
use App\Support\Antropometri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MobileAuthController extends Controller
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

    private function normalizeSpesialisasiInput(Request $request): array
    {
        $raw = $request->input('spesialisasi');
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    return array_values(array_unique(array_filter(array_map('trim', $decoded))));
                }
            }
            return array_values(array_unique(array_filter(array_map('trim', explode(',', $trimmed)))));
        }

        if (is_array($raw)) {
            return array_values(array_unique(array_filter(array_map('trim', $raw))));
        }

        return [];
    }

    private function formatCoachPayload(Coach $coach): array
    {
        return [
            'id'                   => $coach->id,
            'nama'                 => $coach->nama,
            'jenis_kelamin'        => $coach->jenis_kelamin,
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
            'bio'                  => $coach->bio ?? $coach->deskripsi_pengalaman,
            'foto_profil'          => $coach->foto_profil_url,
            'has_ktp'              => !empty($coach->foto_ktp),
            'has_ijazah'           => !empty($coach->file_ijazah),
            'has_sertifikat'       => !empty($coach->file_sertifikat),
            'status_verifikasi'    => $coach->status_verifikasi,
            'alasan_penolakan'     => $coach->alasan_penolakan,
            'verified_at'          => $coach->verified_at?->toIso8601String(),
        ];
    }

    private function formatUserPayload(Akun $akun): array
    {
        $akun->loadMissing(['targetAktif', 'coachProfile']);
        $coach = $akun->coachProfile;

        return [
            'id_akun'          => $akun->id_akun,
            'role'             => $akun->role ?? 'user',
            'nama_lengkap'     => $akun->nama_lengkap,
            'email'            => $akun->email,
            'jenis_kelamin'    => $akun->jenis_kelamin,
            'usia'             => $akun->usia,
            'tinggi_badan'     => $akun->tinggi_badan,
            'berat_badan_awal' => $akun->berat_badan_awal,
            'foto_profil'      => $coach?->foto_profil_url ?? $this->resolveFotoUrl($akun->foto_profil),
            'target_aktif'     => $akun->targetAktif,
            'coach_profile'    => $coach ? $this->formatCoachPayload($coach) : null,
        ];
    }

    /**
     * 1. LOGIN MOBILE (User & Coach)
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $akun = Akun::with(['targetAktif', 'coachProfile'])
            ->where('email', $request->email)
            ->first();

        if (!$akun || !Hash::check($request->password, $akun->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah. Silakan periksa kembali.',
            ], 401);
        }

        if ($akun->status_akun !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun kamu sedang dinonaktifkan/diblokir. Silakan hubungi admin.',
            ], 403);
        }

        $token = $akun->createToken('gerak-mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'token'   => $token,
            'user'    => $this->formatUserPayload($akun),
        ]);
    }

    /**
     * 2A. REGISTRASI PENGGUNA (USER) DARI MOBILE
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap'  => ['required', 'string', 'max:100', 'regex:/^[\pL\s]+$/u'],
            'email'         => ['required', 'email', 'max:100', 'unique:akun,email'],
            'password'      => ['required', 'string', 'min:8'],
            'usia'          => ['required', 'integer', 'min:19', 'max:65'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tinggi_badan'  => ['required', 'numeric', 'min:140', 'max:200'],
            'berat_badan'   => ['required', 'numeric', 'min:30', 'max:250'],
            'target_berat'  => ['required', 'numeric', 'lt:berat_badan'],
        ]);

        try {
            Antropometri::pastikanTargetWajar(
                (float) $validated['tinggi_badan'],
                (float) $validated['berat_badan'],
                (float) $validated['target_berat'],
                'target_berat'
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $akun = Akun::create([
            'nama_lengkap'     => $validated['nama_lengkap'],
            'email'            => $validated['email'],
            'password'         => Hash::make($validated['password']),
            'role'             => 'user',
            'jenis_kelamin'    => $validated['jenis_kelamin'],
            'usia'             => $validated['usia'],
            'tinggi_badan'     => $validated['tinggi_badan'],
            'berat_badan_awal' => $validated['berat_badan'],
            'status_akun'      => 'aktif',
        ]);

        Target::create([
            'id_akun'       => $akun->id_akun,
            'berat_awal'    => $validated['berat_badan'],
            'berat_target'  => $validated['target_berat'],
            'tanggal_mulai' => today(),
            'status'        => 'aktif',
        ]);

        $token = $akun->createToken('gerak-mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil dibuat!',
            'token'   => $token,
            'user'    => $this->formatUserPayload($akun),
        ], 201);
    }

    /**
     * 2B. REGISTRASI COACH / PELATIH DARI MOBILE (Form Rekrutmen + Dokumen <= 2MB)
     */
    public function registerCoach(Request $request)
    {
        $spesialisasiList = $this->normalizeSpesialisasiInput($request);
        $request->merge(['spesialisasi_array' => $spesialisasiList]);

        $validated = $request->validate([
            'nama_lengkap'          => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\',-]+$/u'],
            'jenis_kelamin'         => ['required', 'in:L,P'],
            'tempat_lahir'          => ['required', 'string', 'max:100'],
            'tanggal_lahir'         => ['required', 'date', 'before:-17 years', 'after:1945-01-01'],
            'no_hp'                 => ['required', 'string', 'regex:/^(08|\+628|628)[0-9]{8,12}$/'],
            'alamat'                => ['required', 'string', 'min:8', 'max:500'],
            'email'                 => ['required', 'email', 'max:100', 'unique:akun,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'spesialisasi_array'    => ['required', 'array', 'min:1'],
            'spesialisasi_array.*'  => ['string', Rule::in(Coach::OPSI_SPESIALISASI)],
            'pendidikan_terakhir'   => ['required', 'string', 'max:120'],
            'lama_pengalaman'       => ['required', 'string', 'max:60'],
            'deskripsi_pengalaman'  => ['required', 'string', 'min:10', 'max:1000'],
            'foto_ktp'              => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'file_ijazah'           => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'foto_profil'           => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'file_sertifikat'       => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'nama_lengkap.required'          => 'Nama lengkap wajib diisi.',
            'nama_lengkap.regex'             => 'Nama lengkap hanya boleh berisi huruf dan tanda baca nama.',
            'jenis_kelamin.required'         => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in'               => 'Jenis kelamin harus Laki-laki atau Perempuan.',
            'tempat_lahir.required'          => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required'         => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before'           => 'Usia minimal pendaftaran Pelatih adalah 17 tahun.',
            'no_hp.required'                 => 'Nomor HP wajib diisi.',
            'no_hp.regex'                    => 'Format Nomor HP tidak valid (gunakan awalan 08 atau +628).',
            'alamat.required'                => 'Alamat lengkap wajib diisi.',
            'alamat.min'                     => 'Alamat lengkap terlalu singkat (minimal 8 karakter).',
            'email.required'                 => 'Email wajib diisi.',
            'email.email'                    => 'Format email tidak valid.',
            'email.unique'                   => 'Email sudah terdaftar di sistem GERAK.',
            'password.required'              => 'Password wajib diisi.',
            'password.min'                   => 'Password minimal 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak cocok.',
            'spesialisasi_array.required'    => 'Pilih minimal 1 spesialisasi kepelatihan.',
            'spesialisasi_array.min'         => 'Pilih minimal 1 spesialisasi kepelatihan.',
            'spesialisasi_array.*.in'        => 'Pilihan spesialisasi tidak valid.',
            'pendidikan_terakhir.required'   => 'Pendidikan terakhir wajib diisi.',
            'lama_pengalaman.required'       => 'Lama pengalaman melatih wajib diisi.',
            'deskripsi_pengalaman.required'  => 'Deskripsi pengalaman wajib diisi.',
            'deskripsi_pengalaman.min'       => 'Deskripsi pengalaman minimal 10 karakter.',
            'foto_ktp.required'              => 'Foto KTP wajib diunggah.',
            'foto_ktp.mimes'                 => 'Foto KTP harus berformat JPG, JPEG, atau PNG.',
            'foto_ktp.max'                   => 'Ukuran Foto KTP maksimal 2 MB.',
            'file_ijazah.required'           => 'Foto/Scan Ijazah terakhir wajib diunggah.',
            'file_ijazah.mimes'              => 'File Ijazah harus berformat JPG, JPEG, atau PNG.',
            'file_ijazah.max'                => 'Ukuran file Ijazah maksimal 2 MB.',
            'foto_profil.required'           => 'Foto profil wajah pelatih wajib diunggah.',
            'foto_profil.mimes'              => 'Foto profil harus berformat JPG, JPEG, atau PNG.',
            'foto_profil.max'                => 'Ukuran foto profil maksimal 2 MB.',
            'file_sertifikat.mimes'          => 'File Sertifikat harus berformat JPG, JPEG, atau PNG.',
            'file_sertifikat.max'            => 'Ukuran file Sertifikat maksimal 2 MB.',
        ]);

        // Simpan file dokumen & foto
        $pathProfil     = $request->file('foto_profil')->store('coach_profiles', 'public');
        $pathKtp        = $request->file('foto_ktp')->store('coach_documents/ktp', 'local');
        $pathIjazah     = $request->file('file_ijazah')->store('coach_documents/ijazah', 'local');
        $pathSertifikat = $request->hasFile('file_sertifikat')
            ? $request->file('file_sertifikat')->store('coach_documents/sertifikat', 'local')
            : null;

        try {
            $akun = DB::transaction(function () use ($validated, $pathProfil, $pathKtp, $pathIjazah, $pathSertifikat) {
                $akun = Akun::create([
                    'nama_lengkap'  => trim($validated['nama_lengkap']),
                    'email'         => strtolower(trim($validated['email'])),
                    'password'      => Hash::make($validated['password']),
                    'role'          => 'coach',
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'foto_profil'   => $pathProfil,
                    'status_akun'   => 'aktif',
                ]);

                $spesialisasiStr = implode(', ', $validated['spesialisasi_array']);
                $deskripsiPengalaman = trim($validated['deskripsi_pengalaman']);

                $coach = Coach::create([
                    'user_id'              => $akun->id_akun,
                    'nama'                 => trim($validated['nama_lengkap']),
                    'jenis_kelamin'        => $validated['jenis_kelamin'],
                    'tempat_lahir'         => trim($validated['tempat_lahir']),
                    'tanggal_lahir'        => $validated['tanggal_lahir'],
                    'no_hp'                => trim($validated['no_hp']),
                    'alamat'               => trim($validated['alamat']),
                    'spesialisasi'         => $spesialisasiStr,
                    'pendidikan_terakhir'  => trim($validated['pendidikan_terakhir']),
                    'lama_pengalaman'      => trim($validated['lama_pengalaman']),
                    'deskripsi_pengalaman' => $deskripsiPengalaman,
                    'bio'                  => $deskripsiPengalaman,
                    'foto_profil'          => $pathProfil,
                    'foto_ktp'             => $pathKtp,
                    'file_ijazah'          => $pathIjazah,
                    'file_sertifikat'      => $pathSertifikat,
                    'status_verifikasi'    => 'pending',
                ]);

                CoachNotifikasi::create([
                    'coach_id' => $coach->id,
                    'judul'    => 'Pendaftaran Pelatih Diterima',
                    'pesan'    => 'Berkas pendaftaran & dokumen kualifikasimu sedang ditinjau oleh Admin GERAK.',
                    'tipe'     => 'verifikasi',
                ]);

                return $akun;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($pathProfil);
            Storage::disk('local')->delete(array_filter([$pathKtp, $pathIjazah, $pathSertifikat]));
            throw $e;
        }

        $token = $akun->createToken('gerak-mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran Pelatih berhasil dikirim! Berkasmu sedang menunggu verifikasi Admin.',
            'token'   => $token,
            'user'    => $this->formatUserPayload($akun),
        ], 201);
    }

    /**
     * 2C. PENGAJUAN ULANG PENDAFTARAN PELATIH (Jika status sebelumnya Rejected)
     */
    public function resubmitCoach(Request $request)
    {
        $akun = $request->user();
        if (!$akun || !$akun->isCoach() || !$akun->coachProfile) {
            return response()->json([
                'success' => false,
                'message' => 'Profil Pelatih tidak ditemukan.',
            ], 403);
        }

        $coach = $akun->coachProfile;
        if ($coach->status_verifikasi === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Pelatih kamu sudah disetujui.',
            ], 400);
        }

        $spesialisasiList = $this->normalizeSpesialisasiInput($request);
        $request->merge(['spesialisasi_array' => $spesialisasiList]);

        $validated = $request->validate([
            'nama_lengkap'          => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\',-]+$/u'],
            'jenis_kelamin'         => ['required', 'in:L,P'],
            'tempat_lahir'          => ['required', 'string', 'max:100'],
            'tanggal_lahir'         => ['required', 'date', 'before:-17 years', 'after:1945-01-01'],
            'no_hp'                 => ['required', 'string', 'regex:/^(08|\+628|628)[0-9]{8,12}$/'],
            'alamat'                => ['required', 'string', 'min:8', 'max:500'],
            'spesialisasi_array'    => ['required', 'array', 'min:1'],
            'spesialisasi_array.*'  => ['string', Rule::in(Coach::OPSI_SPESIALISASI)],
            'pendidikan_terakhir'   => ['required', 'string', 'max:120'],
            'lama_pengalaman'       => ['required', 'string', 'max:60'],
            'deskripsi_pengalaman'  => ['required', 'string', 'min:10', 'max:1000'],
            'foto_ktp'              => [$coach->foto_ktp ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'file_ijazah'           => [$coach->file_ijazah ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'foto_profil'           => [$coach->foto_profil ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'file_sertifikat'       => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'foto_ktp.max'          => 'Ukuran Foto KTP maksimal 2 MB.',
            'file_ijazah.max'       => 'Ukuran file Ijazah maksimal 2 MB.',
            'foto_profil.max'       => 'Ukuran foto profil maksimal 2 MB.',
            'file_sertifikat.max'   => 'Ukuran file Sertifikat maksimal 2 MB.',
        ]);

        if ($request->hasFile('foto_profil')) {
            if ($coach->foto_profil) {
                Storage::disk('public')->delete($coach->foto_profil);
            }
            $coach->foto_profil = $request->file('foto_profil')->store('coach_profiles', 'public');
            $akun->foto_profil = $coach->foto_profil;
        }

        if ($request->hasFile('foto_ktp')) {
            if ($coach->foto_ktp) {
                Storage::disk('local')->delete($coach->foto_ktp);
            }
            $coach->foto_ktp = $request->file('foto_ktp')->store('coach_documents/ktp', 'local');
        }

        if ($request->hasFile('file_ijazah')) {
            if ($coach->file_ijazah) {
                Storage::disk('local')->delete($coach->file_ijazah);
            }
            $coach->file_ijazah = $request->file('file_ijazah')->store('coach_documents/ijazah', 'local');
        }

        if ($request->hasFile('file_sertifikat')) {
            if ($coach->file_sertifikat) {
                Storage::disk('local')->delete($coach->file_sertifikat);
            }
            $coach->file_sertifikat = $request->file('file_sertifikat')->store('coach_documents/sertifikat', 'local');
        }

        $akun->nama_lengkap  = trim($validated['nama_lengkap']);
        $akun->jenis_kelamin = $validated['jenis_kelamin'];
        $akun->save();

        $deskripsiPengalaman = trim($validated['deskripsi_pengalaman']);
        $coach->fill([
            'nama'                 => trim($validated['nama_lengkap']),
            'jenis_kelamin'        => $validated['jenis_kelamin'],
            'tempat_lahir'         => trim($validated['tempat_lahir']),
            'tanggal_lahir'        => $validated['tanggal_lahir'],
            'no_hp'                => trim($validated['no_hp']),
            'alamat'               => trim($validated['alamat']),
            'spesialisasi'         => implode(', ', $validated['spesialisasi_array']),
            'pendidikan_terakhir'  => trim($validated['pendidikan_terakhir']),
            'lama_pengalaman'      => trim($validated['lama_pengalaman']),
            'deskripsi_pengalaman' => $deskripsiPengalaman,
            'bio'                  => $deskripsiPengalaman,
            'status_verifikasi'    => 'pending',
            'alasan_penolakan'     => null,
        ]);
        $coach->save();

        CoachNotifikasi::create([
            'coach_id' => $coach->id,
            'judul'    => 'Pengajuan Ulang Verifikasi Dikirim',
            'pesan'    => 'Perbaikan data & dokumen pendaftaranmu telah dikirim ulang dan menunggu peninjauan Admin GERAK.',
            'tipe'     => 'verifikasi',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perbaikan data & dokumen berhasil diajukan ulang! Menunggu verifikasi Admin.',
            'user'    => $this->formatUserPayload($akun->fresh()),
        ]);
    }

    /**
     * 2D. AKSES AMAN DOKUMEN MILIK COACH SENDIRI (untuk pratinjau pengajuan ulang)
     */
    public function downloadOwnDocument(Request $request, string $jenis)
    {
        $akun = $request->user();
        $coach = $akun?->coachProfile;
        if (!$coach) {
            abort(403, 'Akses ditolak.');
        }

        $map = [
            'ktp'        => ['disk' => 'local', 'path' => $coach->foto_ktp],
            'ijazah'     => ['disk' => 'local', 'path' => $coach->file_ijazah],
            'sertifikat' => ['disk' => 'local', 'path' => $coach->file_sertifikat],
            'profil'     => ['disk' => 'public', 'path' => $coach->foto_profil],
        ];

        if (!isset($map[$jenis]) || empty($map[$jenis]['path'])) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        $disk = $map[$jenis]['disk'];
        $path = $map[$jenis]['path'];

        if (!Storage::disk($disk)->exists($path)) {
            abort(404, 'File dokumen tidak tersedia di server.');
        }

        return Storage::disk($disk)->response($path);
    }

    /**
     * 3. CEK STATUS VERIFIKASI COACH TERBARU
     */
    public function verificationStatus(Request $request)
    {
        $akun = $request->user();
        if (!$akun || !$akun->isCoach()) {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint ini khusus akun Coach.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'user'    => $this->formatUserPayload($akun),
        ]);
    }

    /**
     * 4. KIRIM KODE OTP RESET PASSWORD KE EMAIL
     */
    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $akun = Akun::where('email', $request->email)->first();

        if (!$akun) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar pada sistem GERAK.',
            ], 404);
        }

        if ($akun->status_akun !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun kamu sedang diblokir. Tidak dapat mereset password.',
            ], 403);
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token'      => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        try {
            Mail::raw(
                "Halo {$akun->nama_lengkap},\n\n" .
                "Kami menerima permintaan untuk mengatur ulang kata sandi akun GERAK kamu.\n" .
                "Gunakan kode verifikasi (OTP) berikut di aplikasi:\n\n" .
                "KODE OTP: {$otp}\n\n" .
                "Kode ini berlaku selama 15 menit. Demi keamanan, jangan bagikan kode ini kepada siapa pun.\n" .
                "Jika kamu tidak merasa meminta reset password, abaikan email ini.\n\n" .
                "Salam sehat,\nTim GERAK",
                function ($message) use ($request) {
                    $message->to($request->email)
                            ->subject('Kode Verifikasi Reset Password - GERAK');
                }
            );
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email verifikasi. Periksa konfigurasi SMTP server.',
                'error'   => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kode verifikasi 6 digit telah dikirim ke email ' . $request->email,
        ]);
    }

    /**
     * 5. VERIFIKASI OTP & SIMPAN PASSWORD BARU
     */
    public function resetPasswordWithOtp(Request $request)
    {
        $request->validate([
            'email'              => ['required', 'email'],
            'otp'                => ['required', 'digits:6'],
            'password'           => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'otp.required'       => 'Kode verifikasi wajib diisi.',
            'otp.digits'         => 'Kode verifikasi harus 6 digit angka.',
            'password.required'  => 'Password baru wajib diisi.',
            'password.min'       => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record || !Hash::check($request->otp, $record->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode verifikasi salah atau tidak valid.',
            ], 400);
        }

        if (now()->diffInMinutes($record->created_at) > 15) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'Kode verifikasi sudah kedaluwarsa (lebih dari 15 menit). Silakan minta kode baru.',
            ], 400);
        }

        Akun::where('email', $request->email)->update([
            'password' => Hash::make($request->password),
        ]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        $akun = Akun::where('email', $request->email)->first();
        if ($akun) {
            $akun->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui! Silakan masuk menggunakan password barumu.',
        ]);
    }
}