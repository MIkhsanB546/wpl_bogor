<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'jumlahUser' => User::count(),
            'jumlahAdmin' => User::whereIn('role', [
                Role::Admin->value,
                Role::SuperAdmin->value,
            ])->count(),
            'jumlahFasilitas' => Fasilitas::count(),
            'jumlahFasilitasAktif' => Fasilitas::where('aktif', true)->count(),
            'jumlahPemesanan' => Pemesanan::count(),
            'jumlahMenungguPersetujuan' => Pemesanan::where(
                'status',
                StatusPemesanan::MenungguPersetujuan,
            )->count(),
        ]);
    }
}
