<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PemesananController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\TarifFasilitasController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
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
});
