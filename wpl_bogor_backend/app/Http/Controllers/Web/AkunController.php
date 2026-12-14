<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AkunService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function edit(Request $request, AkunService $akunService): View
    {
        return view('publik.akun.edit', [
            'pengguna' => $request->user(),
            'punyaPemesananAktif' => $akunService->punyaPemesananAktif($request->user()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $pengguna = $request->user();
        $emailBerubah = strcasecmp((string) $request->input('email'), $pengguna->email) !== 0;

        $aturan = [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($pengguna->id),
            ],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
        ];

        if ($emailBerubah) {
            $aturan['current_password'] = ['required', 'string', 'current_password'];
        }

        $data = $request->validate($aturan, [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'current_password.required' => 'Kata sandi saat ini wajib diisi untuk mengubah email.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ]);

        $pengguna->nama = $data['nama'];
        $pengguna->email = $data['email'];
        $pengguna->nomor_telepon = $data['nomor_telepon'] ?? null;
        $pengguna->save();

        return redirect()
            ->route('akun.edit')
            ->with('sukses', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request, AkunService $akunService): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $pengguna = $request->user();
        $pengguna->password = $data['password'];
        $pengguna->save();

        $akunService->cabutTokenLain($pengguna);

        return redirect()
            ->route('akun.edit')
            ->with('sukses', 'Kata sandi berhasil diperbarui.');
    }

    public function destroy(Request $request, AkunService $akunService): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'current_password'],
            'setuju' => ['accepted'],
        ], [
            'password.required' => 'Kata sandi wajib diisi untuk menghapus akun.',
            'password.current_password' => 'Kata sandi tidak cocok.',
            'setuju.accepted' => 'Anda harus menyetujui penghapusan akun.',
        ]);

        $akunService->hapus($request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('beranda')
            ->with('sukses', 'Akun Anda telah dihapus.');
    }
}
