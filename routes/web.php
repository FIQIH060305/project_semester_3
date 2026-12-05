<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\KelolaCoachController;
use App\Http\Controllers\Admin\KelolaKontenController;
use App\Http\Controllers\Admin\KelolaUlasanController;
use App\Http\Controllers\Admin\KelolaUserController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\EdukasiController;
use App\Http\Controllers\User\NotifikasiController;
use App\Http\Controllers\User\RekapController;
use Illuminate\Support\Facades\Route;

// --- Landing Page Utama GERAK ---
Route::get('/', fn () => view('landing'))->name('landing');

// --- Auth Peserta ---
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/logout', fn () => redirect()->route('landing'));

// --- Auth Register ---
Route::get('/daftar', [LoginController::class, 'showRegister'])->name('register');
Route::post('/daftar', [LoginController::class, 'register'])->name('register.submit');
Route::get('/lengkapi-profil', [LoginController::class, 'showCompleteProfile'])->name('complete-profile');
Route::post('/lengkapi-profil', [LoginController::class, 'completeProfile'])->name('complete-profile.submit');

// --- Auth Admin ---
Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
Route::get('/admin/logout', fn () => redirect()->route('landing'));

// --- Web Peserta (dikunci, wajib login) ---
Route::prefix('user')->name('user.')->middleware('is.user')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Program Selesai & Ulasan Pelatih
    Route::post('/program/{relasiId}/selesai', [DashboardController::class, 'selesaikanProgram'])->name('program.selesai');
    Route::post('/ulasan-pelatih', [DashboardController::class, 'storeUlasanPelatih'])->name('ulasan.store');
    Route::put('/ulasan-pelatih/{ulasanId}', [DashboardController::class, 'updateUlasanPelatih'])->name('ulasan.update');
    Route::delete('/ulasan-pelatih/{ulasanId}', [DashboardController::class, 'destroyUlasanPelatih'])->name('ulasan.destroy');

    Route::get('/edukasi', [EdukasiController::class, 'index'])->name('edukasi.index');
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
    Route::get('/rekap/unduh-pdf', [RekapController::class, 'unduhPdf'])->name('rekap.pdf');
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/{id}/dibaca', [NotifikasiController::class, 'markAsRead'])->name('notifikasi.read');
});

// --- Web Admin (dikunci, wajib login, guard khusus admin) ---
Route::prefix('admin')->name('admin.')->middleware('is.admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [KelolaUserController::class, 'index'])->name('users.index');
    Route::post('/users/{id}/toggle-status', [KelolaUserController::class, 'toggleStatus'])->name('users.toggle');

    Route::get('/konten', [KelolaKontenController::class, 'index'])->name('konten.index');
    Route::post('/konten', [KelolaKontenController::class, 'store'])->name('konten.store');
    Route::get('/konten/{id}/edit', [KelolaKontenController::class, 'edit'])->name('konten.edit');
    Route::put('/konten/{id}', [KelolaKontenController::class, 'update'])->name('konten.update');
    Route::post('/konten/{id}/hapus', [KelolaKontenController::class, 'destroy'])->name('konten.destroy');

    // Rating & Ulasan Pelatih
    Route::get('/ulasan-pelatih', [KelolaUlasanController::class, 'index'])->name('ulasan.index');
    Route::post('/ulasan-pelatih/{id}/balas', [KelolaUlasanController::class, 'reply'])->name('ulasan.reply');
    Route::post('/ulasan-pelatih/{id}/hapus', [KelolaUlasanController::class, 'destroy'])->name('ulasan.destroy');

    // Kelola, Dokumen & Verifikasi Pelatih
    Route::get('/coaches', [KelolaCoachController::class, 'index'])->name('coaches.index');
    Route::get('/coaches/{id}', [KelolaCoachController::class, 'show'])->name('coaches.show');
    Route::get('/coaches/{id}/dokumen/{jenis}', [KelolaCoachController::class, 'dokumen'])->name('coaches.dokumen');
    Route::post('/coaches/{id}/approve', [KelolaCoachController::class, 'approve'])->name('coaches.approve');
    Route::post('/coaches/{id}/reject', [KelolaCoachController::class, 'reject'])->name('coaches.reject');
    Route::post('/coaches/{id}/toggle-status', [KelolaCoachController::class, 'toggleStatus'])->name('coaches.toggle');
    Route::post('/coaches/reviews/{reviewId}/reply', [KelolaCoachController::class, 'replyReview'])->name('coaches.reviews.reply');
    Route::delete('/coaches/reviews/{reviewId}', [KelolaCoachController::class, 'destroyReview'])->name('coaches.reviews.destroy');
});