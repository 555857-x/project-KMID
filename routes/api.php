<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BeritaController;
use App\Http\Controllers\Api\KontenController;
use App\Http\Controllers\Api\OprecController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API untuk aplikasi Android KMID Mobile
|--------------------------------------------------------------------------
| Semua rute di file ini otomatis berawalan /api (lihat bootstrap/app.php).
| Auth pakai token Laravel Sanctum: header "Authorization: Bearer <token>".
*/

Route::prefix('v1')->group(function () {
    // ---------- Auth (publik) ----------
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('/auth/register/verify', [AuthController::class, 'verifyRegister'])->middleware('throttle:10,1');
    Route::post('/auth/forgot', [AuthController::class, 'forgot'])->middleware('throttle:6,1');
    Route::post('/auth/forgot/verify', [AuthController::class, 'verifyForgot'])->middleware('throttle:10,1');
    Route::post('/auth/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
    Route::post('/auth/otp/resend', [AuthController::class, 'resend'])->middleware('throttle:6,1');

    // ---------- Konten publik ----------
    Route::get('/berita', [BeritaController::class, 'index']);
    Route::get('/berita/{slug}', [BeritaController::class, 'show']);
    Route::get('/information', [KontenController::class, 'information']);
    Route::get('/activities', [KontenController::class, 'activities']);
    Route::get('/impact', [KontenController::class, 'impact']);
    Route::get('/kepengurusan', [KontenController::class, 'kepengurusan']);
    Route::get('/pendaftaran/pengaturan', [KontenController::class, 'pengaturanPendaftaran']);
    Route::get('/divisi', [KontenController::class, 'divisi']);

    // ---------- Butuh login (token Sanctum) ----------
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/oprec', [OprecController::class, 'show']);
        Route::post('/oprec', [OprecController::class, 'store']);
        Route::delete('/oprec', [OprecController::class, 'destroy']);
        Route::post('/oprec/jadwal', [OprecController::class, 'pilihJadwal']);
        Route::post('/oprec/surat-komitmen', [OprecController::class, 'uploadSuratKomitmen']);
    });
});
