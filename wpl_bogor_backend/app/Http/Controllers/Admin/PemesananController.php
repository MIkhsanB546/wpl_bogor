<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CatatPembayaranRequest;
use App\Http\Requests\Admin\SelesaikanPemesananRequest;
use App\Http\Requests\Admin\SetujuiPemesananRequest;
use App\Http\Requests\Admin\TawarkanAlternatifRequest;
use App\Http\Requests\Admin\TolakPemesananRequest;
use App\Models\Pemesanan;
use App\Services\PemesananService;
use App\Support\PemesananSorter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PemesananController extends Controller
{
    public function index(Request $request, PemesananService $pemesananService): View
    {
        $pemesananService->selesaikanOtomatis();

        $sort = PemesananSorter::resolve($request->query('sort'));

        $query = Pemesanan::query()
            ->with(['pengguna', 'pembayaran', 'dikonfirmasiOleh']);

        $status = StatusPemesanan::tryFrom((string) $request->query('status', ''));
        $statusPembayaran = StatusPembayaran::tryFrom(
            (string) $request->query('status_pembayaran', ''),
        );

        if ($status) {
            $query->where('status', $status);
        }

        if ($statusPembayaran) {
            $query->where('status_pembayaran', $statusPembayaran);
        }

        if ($request->filled('q')) {
            $kataKunci = '%'.$request->string('q').'%';

            $query->where(function ($sub) use ($kataKunci) {
                $sub->where('kode_pemesanan', 'like', $kataKunci)
                    ->orWhere('nama_kelompok', 'like', $kataKunci)
                    ->orWhereHas('pengguna', function ($pengguna) use ($kataKunci) {
                        $pengguna->where('nama', 'like', $kataKunci)
                            ->orWhere('email', 'like', $kataKunci);
                    });
            });
        }

        PemesananSorter::terapkan($query, $sort);

        $pemesanan = $query->paginate(10)->withQueryString();

        return view('admin.pemesanan.index', [
            'pemesanan' => $pemesanan,
            'status' => $status,
            'statusPembayaran' => $statusPembayaran,
            'sort' => $sort,
        ]);
    }

    public function show(Pemesanan $pemesanan, PemesananService $pemesananService): View
    {
        $pemesananService->selesaikanOtomatis();
        $pemesanan->refresh();

        $pemesanan->load([
            'pengguna',
            'fasilitas',
            'riwayat.pengguna',
            'alternatifJadwal',
            'pembayaran.dicatatOleh',
            'dikonfirmasiOleh',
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
