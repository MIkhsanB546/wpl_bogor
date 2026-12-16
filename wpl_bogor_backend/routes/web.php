<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PemesananController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\TarifFasilitasController;
use App\Http\Controllers\Web\AkunController;
use App\Http\Controllers\Web\AuthController as AuthPengunjungController;
use App\Http\Controllers\Web\BerandaController;
use App\Http\Controllers\Web\PemesananSayaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthPengunjungController::class, 'masuk'])->name('masuk');
    Route::post('masuk', [AuthPengunjungController::class, 'simpanMasuk'])
        ->middleware('throttle:5,1')
        ->name('masuk.store');
    Route::get('daftar', [AuthPengunjungController::class, 'daftar'])->name('daftar');
    Route::post('daftar', [AuthPengunjungController::class, 'simpanDaftar'])
        ->middleware('throttle:5,1')
        ->name('daftar.store');
});

Route::post('keluar', [AuthPengunjungController::class, 'keluar'])
    ->middleware('auth')
    ->name('keluar');

Route::middleware(['auth', 'role:pengunjung'])
    ->prefix('akun')
    ->name('akun.')
    ->group(function () {
        Route::get('/', [AkunController::class, 'edit'])->name('edit');
        Route::put('/', [AkunController::class, 'update'])->name('update');
        Route::put('kata-sandi', [AkunController::class, 'updatePassword'])->name('password');
        Route::delete('/', [AkunController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'role:pengunjung'])
    ->prefix('pemesanan')
    ->name('pemesanan-saya.')
    ->group(function () {
        Route::get('/', [PemesananSayaController::class, 'index'])->name('index');
        Route::get('baru', [PemesananSayaController::class, 'create'])->name('create');
        Route::post('/', [PemesananSayaController::class, 'store'])->name('store');
        Route::get('{pemesanan}', [PemesananSayaController::class, 'show'])->name('show');
        Route::post('{pemesanan}/batalkan', [PemesananSayaController::class, 'batalkan'])->name('batalkan');
        Route::post('{pemesanan}/alternatif/{alternatif}/terima', [PemesananSayaController::class, 'terimaAlternatif'])
            ->name('alternatif.terima');
        Route::post('{pemesanan}/alternatif/tolak', [PemesananSayaController::class, 'tolakAlternatif'])
            ->name('alternatif.tolak');
    });

Route::prefix('backend')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('login.store');
    });

    Route::middleware(['auth', 'role:admin,super_admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        Route::get('fasilitas/{fasilitas}/tarif/create', [TarifFasilitasController::class, 'create'])
            ->name('fasilitas.tarif.create');
        Route::post('fasilitas/{fasilitas}/tarif', [TarifFasilitasController::class, 'store'])
            ->name('fasilitas.tarif.store');
        Route::get('fasilitas/{fasilitas}/tarif/{tarif}/edit', [TarifFasilitasController::class, 'edit'])
            ->name('fasilitas.tarif.edit');
        Route::put('fasilitas/{fasilitas}/tarif/{tarif}', [TarifFasilitasController::class, 'update'])
            ->name('fasilitas.tarif.update');
        Route::delete('fasilitas/{fasilitas}/tarif/{tarif}', [TarifFasilitasController::class, 'destroy'])
            ->name('fasilitas.tarif.destroy');

        Route::resource('fasilitas', FasilitasController::class)
            ->parameters(['fasilitas' => 'fasilitas'])
            ->except('show');

        Route::get('pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan.edit');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

        Route::get('pemesanan', [PemesananController::class, 'index'])->name('pemesanan.index');
        Route::get('pemesanan/{pemesanan}/edit', [PemesananController::class, 'edit'])->name('pemesanan.edit');
        Route::put('pemesanan/{pemesanan}', [PemesananController::class, 'update'])->name('pemesanan.update');
        Route::get('pemesanan/{pemesanan}', [PemesananController::class, 'show'])->name('pemesanan.show');
        Route::post('pemesanan/{pemesanan}/setujui', [PemesananController::class, 'setujui'])
            ->name('pemesanan.setujui');
        Route::post('pemesanan/{pemesanan}/tolak', [PemesananController::class, 'tolak'])
            ->name('pemesanan.tolak');
        Route::post('pemesanan/{pemesanan}/alternatif', [PemesananController::class, 'tawarkanAlternatif'])
            ->name('pemesanan.alternatif');
        Route::post('pemesanan/{pemesanan}/pembayaran', [PemesananController::class, 'catatPembayaran'])
            ->name('pemesanan.pembayaran');
        Route::post('pemesanan/{pemesanan}/selesai', [PemesananController::class, 'selesaikan'])
            ->name('pemesanan.selesai');

        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
        Route::get('laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
    });

    Route::middleware(['auth', 'role:super_admin'])
        ->prefix('pengguna')
        ->name('pengguna.')
        ->group(function () {
            Route::get('/', [PenggunaController::class, 'index'])->name('index');
            Route::get('baru', [PenggunaController::class, 'create'])->name('create');
            Route::post('/', [PenggunaController::class, 'store'])->name('store');
            Route::get('{pengguna}/edit', [PenggunaController::class, 'edit'])->name('edit');
            Route::put('{pengguna}', [PenggunaController::class, 'update'])->name('update');
            Route::post('{pengguna}/status', [PenggunaController::class, 'ubahStatus'])->name('status');
        });
});
