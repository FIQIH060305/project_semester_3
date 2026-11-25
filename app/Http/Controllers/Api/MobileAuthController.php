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
            'foto_profil'      => $this->resolveFotoUrl($akun->foto_profil),
            'target_aktif'     => $akun->targetAktif,
            'coach_profile'    => $coach ? [
                'id'                => $coach->id,
                'nama'              => $coach->nama,
                'tempat_lahir'      => $coach->tempat_lahir,
                'tanggal_lahir'     => $coach->tanggal_lahir?->toDateString(),
                'usia'              => $coach->usia,
                'no_hp'             => $coach->no_hp,
                'spesialisasi'      => $coach->spesialisasi,
                'bio'               => $coach->bio,
                'status_verifikasi' => $coach->status_verifikasi,
                'alasan_penolakan'  => $coach->alasan_penolakan,
                'verified_at'       => $coach->verified_at?->toIso8601String(),
            ] : null,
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
     * 2B. REGISTRASI COACH / PELATIH DARI MOBILE (Status awal: pending)
     */
    public function registerCoach(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap'          => ['required', 'string', 'max:100', 'regex:/^[\pL\s\.\',-]+$/u'],
            'tempat_lahir'          => ['required', 'string', 'max:100'],
            'tanggal_lahir'         => ['required', 'date', 'before:-17 years', 'after:1945-01-01'],
            'no_hp'                 => ['required', 'string', 'regex:/^(08|\+628|628)[0-9]{8,12}$/'],
            'email'                 => ['required', 'email', 'max:100', 'unique:akun,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'spesialisasi'          => ['nullable', 'string', 'max:120'],
            'bio'                   => ['nullable', 'string', 'max:500'],
        ], [
            'nama_lengkap.required'  => 'Nama lengkap wajib diisi.',
            'nama_lengkap.regex'     => 'Nama lengkap hanya boleh berisi huruf dan tanda baca nama.',
            'tempat_lahir.required'  => 'Tempat lahir wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before'   => 'Usia minimal pendaftaran Coach adalah 17 tahun.',
            'no_hp.required'         => 'Nomor HP wajib diisi.',
            'no_hp.regex'            => 'Format Nomor HP tidak valid (gunakan awalan 08 atau +628).',
            'email.required'         => 'Email wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email sudah terdaftar di sistem GERAK.',
            'password.required'      => 'Password wajib diisi.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
        ]);

        $akun = DB::transaction(function () use ($validated) {
            $akun = Akun::create([
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'email'        => strtolower(trim($validated['email'])),
                'password'     => Hash::make($validated['password']),
                'role'         => 'coach',
                'status_akun'  => 'aktif',
            ]);

            $coach = Coach::create([
                'user_id'           => $akun->id_akun,
                'nama'              => trim($validated['nama_lengkap']),
                'tempat_lahir'      => trim($validated['tempat_lahir']),
                'tanggal_lahir'     => $validated['tanggal_lahir'],
                'no_hp'             => trim($validated['no_hp']),
                'spesialisasi'      => $validated['spesialisasi'] ?? 'Pelatih Kebugaran & Penurunan Berat Badan',
                'bio'               => $validated['bio'] ?? null,
                'status_verifikasi' => 'pending',
            ]);

            CoachNotifikasi::create([
                'coach_id' => $coach->id,
                'judul'    => 'Pendaftaran Coach Diterima',
                'pesan'    => 'Data pendaftaranmu sedang ditinjau oleh Admin GERAK. Kamu akan mendapatkan akses dashboard setelah disetujui.',
                'tipe'     => 'verifikasi',
            ]);

            return $akun;
        });

        $token = $akun->createToken('gerak-mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran Coach berhasil dikirim! Akunmu sedang menunggu verifikasi Admin.',
            'token'   => $token,
            'user'    => $this->formatUserPayload($akun),
        ], 201);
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