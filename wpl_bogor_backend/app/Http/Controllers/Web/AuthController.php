<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function masuk(): View
    {
        return view('publik.auth.masuk');
    }

    public function simpanMasuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'aktif' => true,
        ], $request->boolean('ingat'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        if (Auth::user()?->role !== Role::Pengunjung) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun admin harus masuk melalui dashboard admin.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(route('pemesanan-saya.index'))
            ->with('sukses', 'Selamat datang, '.Auth::user()?->nama.'.');
    }

    public function daftar(): View
    {
        return view('publik.auth.daftar');
    }

    public function simpanDaftar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = new User;
        $user->nama = $data['nama'];
        $user->email = $data['email'];
        $user->nomor_telepon = $data['nomor_telepon'] ?? null;
        $user->password = $data['password'];
        $user->role = Role::Pengunjung;
        $user->aktif = true;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('pemesanan-saya.create'))
            ->with('sukses', 'Akun berhasil dibuat. Silakan ajukan kunjungan WPL Anda.');
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('beranda')
            ->with('sukses', 'Anda telah keluar dari akun.');
    }
}
