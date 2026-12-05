<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileCoachController;
use App\Http\Controllers\Api\MobileDataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Endpoint Publik Autentikasi Mobile
Route::post('/mobile/login', [MobileAuthController::class, 'login']);
Route::post('/mobile/register', [MobileAuthController::class, 'register']);
Route::post('/mobile/register-coach', [MobileAuthController::class, 'registerCoach']);
Route::post('/mobile/forgot-password', [MobileAuthController::class, 'sendResetOtp']);
Route::post('/mobile/reset-password', [MobileAuthController::class, 'resetPasswordWithOtp']);

// Endpoint Terproteksi Token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/mobile/profile', function (Request $request) {
        return response()->json([
            'success' => true,
            'user'    => $request->user()->load(['targetAktif', 'coachProfile']),
        ]);
    });

    // Cek status verifikasi, pengajuan ulang & dokumen milik Coach (dapat diakses saat pending/rejected)
    Route::get('/mobile/coach/verification-status', [MobileAuthController::class, 'verificationStatus']);
    Route::post('/mobile/coach/resubmit', [MobileAuthController::class, 'resubmitCoach']);
    Route::get('/mobile/coach/dokumen/{jenis}', [MobileAuthController::class, 'downloadOwnDocument']);

    // ── ENDPOINT PESERTA (USER) ────────────────────────────────────
    Route::get('/mobile/dashboard', [MobileDataController::class, 'dashboard']);
    Route::get('/mobile/aktivitas', [MobileDataController::class, 'indexAktivitas']);
    Route::post('/mobile/aktivitas', [MobileDataController::class, 'storeAktivitas']);
    Route::post('/mobile/profile/update', [MobileDataController::class, 'updateProfile']);

    Route::get('/mobile/berat-badan/mingguan', [MobileDataController::class, 'beratBadanMingguan']);
    Route::post('/mobile/berat-badan/catat', [MobileDataController::class, 'storeBeratBadan']);

    Route::get('/mobile/jadwal', [MobileDataController::class, 'jadwal']);
    Route::post('/mobile/jadwal', [MobileDataController::class, 'storeJadwal']);
    Route::patch('/mobile/jadwal/{id}/toggle', [MobileDataController::class, 'toggleJadwal']);
    Route::delete('/mobile/jadwal/{id}', [MobileDataController::class, 'destroyJadwal']);

    Route::get('/mobile/edukasi', [MobileDataController::class, 'edukasi']);
    Route::get('/mobile/notifikasi', [MobileDataController::class, 'notifikasi']);
    Route::post('/mobile/notifikasi/baca', [MobileDataController::class, 'tandaiNotifikasiDibaca']);

    // Pendampingan Pelatih, Profil Publik, Program Selesai & Ulasan di sisi Peserta
    Route::get('/mobile/coaches', [MobileDataController::class, 'coachesForUser']);
    Route::get('/mobile/coaches/{coachId}', [MobileDataController::class, 'detailCoach']);
    Route::get('/mobile/coaches/{coachId}/ulasan', [MobileDataController::class, 'ulasanCoach']);
    Route::post('/mobile/coaches/{coachId}/request', [MobileDataController::class, 'requestCoach']);
    Route::post('/mobile/program/{relasiId}/selesai', [MobileDataController::class, 'selesaikanProgram']);
    Route::post('/mobile/program/{relasiId}/ulasan', [MobileDataController::class, 'storeUlasanProgram']);
    Route::put('/mobile/ulasan/{ulasanId}', [MobileDataController::class, 'updateUlasan']);
    Route::delete('/mobile/ulasan/{ulasanId}', [MobileDataController::class, 'destroyUlasan']);

    Route::get('/mobile/rekomendasi-coach', [MobileDataController::class, 'rekomendasiDariCoach']);
    Route::post('/mobile/rekomendasi-olahraga/{id}/respons', [MobileDataController::class, 'responsRekomendasiOlahraga']);

    // ── ENDPOINT KHUSUS PELATIH TERVERIFIKASI (APPROVED) ───────────
    Route::prefix('mobile/coach')->middleware('coach.approved')->group(function () {
        Route::get('/dashboard', [MobileCoachController::class, 'dashboard']);
        Route::get('/klien', [MobileCoachController::class, 'indexKlien']);
        Route::get('/klien/{userId}', [MobileCoachController::class, 'detailKlien']);
        Route::post('/klien/{relasiId}/respond', [MobileCoachController::class, 'respondPermintaanKlien']);

        // CRUD Rekomendasi Jadwal Olahraga
        Route::get('/rekomendasi-olahraga', [MobileCoachController::class, 'indexRekomendasiOlahraga']);
        Route::post('/rekomendasi-olahraga', [MobileCoachController::class, 'storeRekomendasiOlahraga']);
        Route::put('/rekomendasi-olahraga/{id}', [MobileCoachController::class, 'updateRekomendasiOlahraga']);
        Route::delete('/rekomendasi-olahraga/{id}', [MobileCoachController::class, 'destroyRekomendasiOlahraga']);

        // CRUD Rekomendasi Makanan Diet
        Route::get('/rekomendasi-makanan', [MobileCoachController::class, 'indexRekomendasiMakanan']);
        Route::post('/rekomendasi-makanan', [MobileCoachController::class, 'storeRekomendasiMakanan']);
        Route::put('/rekomendasi-makanan/{id}', [MobileCoachController::class, 'updateRekomendasiMakanan']);
        Route::delete('/rekomendasi-makanan/{id}', [MobileCoachController::class, 'destroyRekomendasiMakanan']);

        // Notifikasi & Profil Pelatih
        Route::get('/notifikasi', [MobileCoachController::class, 'notifikasi']);
        Route::post('/notifikasi/baca', [MobileCoachController::class, 'tandaiNotifikasiDibaca']);
        Route::post('/profile/update', [MobileCoachController::class, 'updateProfile']);
    });
});