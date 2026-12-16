<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TarifFasilitasRequest;
use App\Models\Fasilitas;
use App\Models\TarifFasilitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TarifFasilitasController extends Controller
{
    public function create(Fasilitas $fasilitas): View
    {
        return view('admin.fasilitas.tarif.create', compact('fasilitas'));
    }

    public function store(TarifFasilitasRequest $request, Fasilitas $fasilitas): RedirectResponse
    {
        $fasilitas->tarif()->create($request->validated());

        return redirect()
            ->route('admin.fasilitas.edit', $fasilitas)
            ->with('status', 'Tarif berhasil ditambahkan.');
    }

    public function edit(Fasilitas $fasilitas, TarifFasilitas $tarif): View
    {
        abort_unless($tarif->fasilitas_id === $fasilitas->getKey(), 404);

        return view('admin.fasilitas.tarif.edit', compact('fasilitas', 'tarif'));
    }

    public function update(TarifFasilitasRequest $request, Fasilitas $fasilitas, TarifFasilitas $tarif): RedirectResponse
    {
        abort_unless($tarif->fasilitas_id === $fasilitas->getKey(), 404);

        $tarif->update($request->validated());

        return redirect()
            ->route('admin.fasilitas.edit', $fasilitas)
            ->with('status', 'Tarif berhasil diperbarui.');
    }

    public function destroy(Fasilitas $fasilitas, TarifFasilitas $tarif): RedirectResponse
    {
        abort_unless($tarif->fasilitas_id === $fasilitas->getKey(), 404);

        $tarif->delete();

        return redirect()
            ->route('admin.fasilitas.edit', $fasilitas)
            ->with('status', 'Tarif berhasil dihapus.');
    }
}
