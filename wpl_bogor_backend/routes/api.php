<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FasilitasController;
use App\Http\Controllers\Api\V1\PemesananController;
use App\Http\Controllers\Api\V1\PengaturanController;
use App\Http\Controllers\Api\V1\ProfilController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/fasilitas', [FasilitasController::class, 'index']);
    Route::get('/pengaturan/kontak', [PengaturanController::class, 'kontak']);

    Route::post('/auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/profil', [ProfilController::class, 'show']);
        Route::put('/profil', [ProfilController::class, 'update']);
        Route::put('/profil/kata-sandi', [ProfilController::class, 'updatePassword']);
        Route::delete('/profil', [ProfilController::class, 'destroy']);

        Route::get('/pemesanan', [PemesananController::class, 'index']);
        Route::post('/pemesanan', [PemesananController::class, 'store']);
        Route::get('/pemesanan/{pemesanan}', [PemesananController::class, 'show']);
        Route::post('/pemesanan/{pemesanan}/batalkan', [PemesananController::class, 'batalkan']);
        Route::post('/pemesanan/{pemesanan}/alternatif/{alternatif}/terima', [PemesananController::class, 'terimaAlternatif']);
        Route::post('/pemesanan/{pemesanan}/alternatif/tolak', [PemesananController::class, 'tolakAlternatif']);
    });
});
