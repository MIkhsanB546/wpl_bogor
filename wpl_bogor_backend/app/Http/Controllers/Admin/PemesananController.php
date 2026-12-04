<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CatatPembayaranRequest;
use App\Http\Requests\Admin\SelesaikanPemesananRequest;
use App\Http\Requests\Admin\SetujuiPemesananRequest;
use App\Http\Requests\Admin\TawarkanAlternatifRequest;
use App\Http\Requests\Admin\TolakPemesananRequest;
use App\Models\Pemesanan;
use App\Services\PemesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PemesananController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pemesanan::query()->with(['pengguna', 'pembayaran'])->latest();

        $status = StatusPemesanan::tryFrom((string) $request->query('status', ''));

        if ($status) {
            $query->where('status', $status);
        }

        if ($request->filled('q')) {
            $kataKunci = '%'.$request->string('q').'%';

            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('kode_pemesanan', 'like', $kataKunci)
                    ->orWhere('nama_kelompok', 'like', $kataKunci);
            });
        }

        $pemesanan = $query->paginate(10)->withQueryString();

        return view('admin.pemesanan.index', [
            'pemesanan' => $pemesanan,
            'status' => $status,
        ]);
    }

    public function show(Pemesanan $pemesanan): View
    {
        $pemesanan->load([
            'pengguna',
            'fasilitas',
            'riwayat.pengguna',
            'alternatifJadwal',
            'pembayaran.dicatatOleh',
        ]);

        return view('admin.pemesanan.show', compact('pemesanan'));
    }

    public function tawarkanAlternatif(
        TawarkanAlternatifRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): RedirectResponse {
        Gate::authorize('tawarkanAlternatif', $pemesanan);

        $service->tawarkanAlternatif(
            $pemesanan,
            $request->user(),
            $request->validated('tanggal'),
            $request->validated('catatan'),
        );

        return back()->with('status', 'Alternatif jadwal berhasil ditawarkan.');
    }

    public function catatPembayaran(
        CatatPembayaranRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): RedirectResponse {
        Gate::authorize('catatPembayaran', $pemesanan);

        $service->catatPembayaran($pemesanan, $request->user(), $request->validated('catatan'));

        return back()->with('status', 'Pembayaran berhasil dicatat. Pemesanan telah lunas.');
    }

    public function selesaikan(
        SelesaikanPemesananRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): RedirectResponse {
        Gate::authorize('selesaikan', $pemesanan);

        $service->selesaikan($pemesanan, $request->user(), $request->validated('catatan'));

        return back()->with('status', 'Kunjungan berhasil ditandai selesai.');
    }

    public function setujui(
        SetujuiPemesananRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): RedirectResponse {
        Gate::authorize('setujui', $pemesanan);

        $service->setujui($pemesanan, $request->user(), $request->validated('catatan'));

        return back()->with('status', 'Pemesanan berhasil disetujui.');
    }

    public function tolak(
        TolakPemesananRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): RedirectResponse {
        Gate::authorize('tolak', $pemesanan);

        $service->tolak($pemesanan, $request->user(), $request->validated('alasan'));

        return back()->with('status', 'Pemesanan berhasil ditolak.');
    }
}
