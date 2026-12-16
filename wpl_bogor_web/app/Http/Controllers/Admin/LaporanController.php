<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Exports\LaporanPemesananExport;
use App\Http\Controllers\Controller;
use App\Models\Pemesanan;
use App\Services\PemesananService;
use App\Support\PemesananSorter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function index(Request $request, PemesananService $pemesananService): View
    {
        $pemesananService->selesaikanOtomatis();

        $filter = $this->filter($request);
        $pemesanan = $this->query($filter)->get();

        return view('admin.laporan.index', [
            'filter' => $filter,
            'pemesanan' => $pemesanan,
            'ringkasan' => $this->ringkasan($filter),
        ]);
    }

    public function pdf(Request $request, PemesananService $pemesananService): Response
    {
        $pemesananService->selesaikanOtomatis();

        $filter = $this->filter($request);
        $pemesanan = $this->query($filter)->get();

        $pdf = Pdf::loadView('admin.laporan.pdf', [
            'filter' => $filter,
            'pemesanan' => $pemesanan,
            'ringkasan' => $this->ringkasan($filter),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($this->namaBerkas($filter, 'pdf'));
    }

    public function excel(Request $request, PemesananService $pemesananService): BinaryFileResponse
    {
        $pemesananService->selesaikanOtomatis();

        $filter = $this->filter($request);
        $pemesanan = $this->query($filter)->get();

        return Excel::download(
            new LaporanPemesananExport($pemesanan),
            $this->namaBerkas($filter, 'xlsx'),
        );
    }

    /**
     * @return array<string, string|null>
     */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'status' => ['nullable', Rule::enum(StatusPemesanan::class)],
            'status_pembayaran' => ['nullable', Rule::enum(StatusPembayaran::class)],
            'sort' => ['nullable', 'string', Rule::in(PemesananSorter::nilaiValid())],
        ]);

        $data['dari'] ??= now()->startOfMonth()->toDateString();
        $data['sampai'] ??= now()->endOfMonth()->toDateString();
        $data['sort'] = PemesananSorter::resolve($data['sort'] ?? null)['nilai'];

        return $data;
    }

    /**
     * @param  array<string, string|null>  $filter
     */
    private function query(array $filter): Builder
    {
        $query = Pemesanan::query()
            ->with(['pengguna', 'pembayaran.dicatatOleh', 'dikonfirmasiOleh'])
            ->when($filter['dari'] ?? null, fn (Builder $query, string $nilai) => $query->whereDate('tanggal_kunjungan', '>=', $nilai))
            ->when($filter['sampai'] ?? null, fn (Builder $query, string $nilai) => $query->whereDate('tanggal_kunjungan', '<=', $nilai))
            ->when($filter['status'] ?? null, fn (Builder $query, string $nilai) => $query->where('status', $nilai))
            ->when($filter['status_pembayaran'] ?? null, fn (Builder $query, string $nilai) => $query->where('status_pembayaran', $nilai));

        return PemesananSorter::terapkan(
            $query,
            PemesananSorter::resolve($filter['sort'] ?? null),
        );
    }

    /**
     * @param  array<string, string|null>  $filter
     * @return array<string, int>
     */
    private function ringkasan(array $filter): array
    {
        $query = $this->query($filter);

        return [
            'jumlah_pemesanan' => (clone $query)->count(),
            'jumlah_peserta' => (int) (clone $query)->sum('jumlah_peserta'),
            'total_pendapatan' => (int) (clone $query)
                ->where('status_pembayaran', StatusPembayaran::Lunas->value)
                ->sum('total_harga'),
            'belum_dibayar' => (clone $query)
                ->where('status_pembayaran', StatusPembayaran::BelumDibayar->value)
                ->count(),
        ];
    }

    /**
     * @param  array<string, string|null>  $filter
     */
    private function namaBerkas(array $filter, string $ekstensi): string
    {
        return sprintf(
            'laporan-pemesanan-%s-sampai-%s.%s',
            $filter['dari'],
            $filter['sampai'],
            $ekstensi,
        );
    }
}
