<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FasilitasRequest;
use App\Models\Fasilitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FasilitasController extends Controller
{
    public function index(): View
    {
        $fasilitas = Fasilitas::query()
            ->withCount('tarif')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->paginate(10);

        return view('admin.fasilitas.index', compact('fasilitas'));
    }

    public function create(): View
    {
        return view('admin.fasilitas.create');
    }

    public function store(FasilitasRequest $request): RedirectResponse
    {
        Fasilitas::create($request->validated());

        return redirect()
            ->route('admin.fasilitas.index')
            ->with('status', 'Fasilitas berhasil ditambahkan.');
    }

    public function edit(Fasilitas $fasilitas): View
    {
        $fasilitas->load([
            'tarif' => fn ($query) => $query->orderBy('urutan')->orderBy('nama'),
        ]);

        return view('admin.fasilitas.edit', compact('fasilitas'));
    }

    public function update(FasilitasRequest $request, Fasilitas $fasilitas): RedirectResponse
    {
        $fasilitas->update($request->validated());

        return redirect()
            ->route('admin.fasilitas.edit', $fasilitas)
            ->with('status', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(Fasilitas $fasilitas): RedirectResponse
    {
        $fasilitas->delete();

        return redirect()
            ->route('admin.fasilitas.index')
            ->with('status', 'Fasilitas berhasil dihapus.');
    }
}
