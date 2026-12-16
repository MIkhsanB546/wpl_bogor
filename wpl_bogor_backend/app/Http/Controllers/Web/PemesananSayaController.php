<?php

namespace App\Http\Controllers\Web;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BuatPemesananRequest;
use App\Models\AlternatifJadwal;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PengaturanSistem;
use App\Services\PemesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PemesananSayaController extends Controller
{
    public function index(Request $request, PemesananService $pemesananService): View
    {
        $pemesananService->selesaikanOtomatis();

        $status = StatusPemesanan::tryFrom((string) $request->query('status', ''));

        $daftar = Pemesanan::query()
            ->where('pengguna_id', $request->user()->getKey())
            ->with(['fasilitas', 'pembayaran'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(6)
            ->withQueryString();

        $jumlahPerStatus = Pemesanan::query()
            ->where('pengguna_id', $request->user()->getKey())
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return view('publik.pemesanan.index', [
            'daftar' => $daftar,
            'status' => $status,
            'jumlahPerStatus' => $jumlahPerStatus,
        ]);
    }

    public function create(): View
    {
        $fasilitas = Fasilitas::query()
            ->where('aktif', true)
            ->with(['tarifAktif' => fn ($query) => $query->orderBy('urutan')])
            ->orderBy('urutan')
            ->get();

        return view('publik.pemesanan.create', [
            'fasilitas' => $fasilitas,
            'hargaSnack' => PengaturanSistem::hargaSnack(),
        ]);
    }

    public function store(BuatPemesananRequest $request, PemesananService $pemesananService): RedirectResponse
    {
        $pemesanan = $pemesananService->buat($request->user(), $request->validated());

        return redirect()
            ->route('pemesanan-saya.show', $pemesanan)
            ->with('sukses', 'Pemesanan '.$pemesanan->kode_pemesanan.' berhasil diajukan dan menunggu persetujuan admin.');
    }

    public function show(Pemesanan $pemesanan, PemesananService $pemesananService): View
    {
        Gate::authorize('view', $pemesanan);

        $pemesananService->selesaikanOtomatis();
        $pemesanan->refresh();

        $pemesanan->load([
            'fasilitas',
            'riwayat.pengguna',
            'alternatifJadwal',
            'pembayaran.dicatatOleh',
            'dikonfirmasiOleh',
        ]);

        return view('publik.pemesanan.show', compact('pemesanan'));
    }

    public function batalkan(Request $request, Pemesanan $pemesanan, PemesananService $pemesananService): RedirectResponse
    {
        Gate::authorize('batalkan', $pemesanan);

        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $pemesananService->batalkan($pemesanan, $request->user(), $data['alasan'] ?? null);

        return back()->with('sukses', 'Pemesanan berhasil dibatalkan.');
    }

    public function terimaAlternatif(
        Pemesanan $pemesanan,
        AlternatifJadwal $alternatif,
        PemesananService $pemesananService,
    ): RedirectResponse {
        Gate::authorize('konfirmasiAlternatif', $pemesanan);
        abort_unless($alternatif->pemesanan_id === $pemesanan->getKey(), 404);

        $pemesananService->terimaAlternatif($pemesanan, $alternatif, auth()->user());

        return back()->with('sukses', 'Jadwal alternatif diterima. Pemesanan kembali menunggu persetujuan admin.');
    }

    public function tolakAlternatif(Request $request, Pemesanan $pemesanan, PemesananService $pemesananService): RedirectResponse
    {
        Gate::authorize('konfirmasiAlternatif', $pemesanan);

        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $pemesananService->tolakSemuaAlternatif($pemesanan, $request->user(), $data['alasan'] ?? null);

        return back()->with('sukses', 'Semua alternatif jadwal ditolak. Pemesanan menunggu persetujuan admin.');
    }
}
