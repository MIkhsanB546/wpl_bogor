<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'jumlahPengguna' => Pengguna::count(),
            'jumlahAdmin' => Pengguna::whereIn('peran', [
                Peran::Admin->value,
                Peran::SuperAdmin->value,
            ])->count(),
        ]);
    }
}
