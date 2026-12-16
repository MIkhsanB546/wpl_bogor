<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengaturanRequest;
use App\Models\PengaturanSistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function edit(): View
    {
        return view('admin.pengaturan.edit', [
            'kontak' => [
                'whatsapp' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_WHATSAPP, ''),
                'email' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_EMAIL, ''),
                'instagram' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_INSTAGRAM, ''),
            ],
            'hargaSnack' => PengaturanSistem::hargaSnack(),
        ]);
    }

    public function update(PengaturanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        PengaturanSistem::simpan(PengaturanSistem::KONTAK_WHATSAPP, $data['kontak_whatsapp'] ?? null);
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_EMAIL, $data['kontak_email'] ?? null);
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_INSTAGRAM, $data['kontak_instagram'] ?? null);
        PengaturanSistem::simpan(
            PengaturanSistem::HARGA_SNACK,
            (string) (int) ($data['harga_snack'] ?? 0),
            'Harga snack per porsi. Kosong atau 0 berarti gratis.',
        );

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('status', 'Pengaturan berhasil disimpan.');
    }
}
