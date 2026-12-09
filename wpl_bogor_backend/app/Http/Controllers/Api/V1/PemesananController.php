<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BatalkanPemesananRequest;
use App\Http\Requests\Api\BuatPemesananRequest;
use App\Http\Requests\Api\TolakAlternatifRequest;
use App\Http\Resources\PemesananResource;
use App\Models\AlternatifJadwal;
use App\Models\Pemesanan;
use App\Services\PemesananService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PemesananController extends Controller
{
    public function index(Request $request, PemesananService $service): JsonResponse
    {
        $service->selesaikanOtomatis();

        $request->validate([
            'status' => ['nullable', Rule::enum(StatusPemesanan::class)],
        ]);

        $query = Pemesanan::query()
            ->where('pengguna_id', $request->user()->id)
            ->with('fasilitas')
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        $pemesanan = $query->paginate(10)->withQueryString();

        return ApiResponse::success(
            PemesananResource::collection($pemesanan->items())->resolve(),
            'OK',
            200,
            [
                'current_page' => $pemesanan->currentPage(),
                'last_page' => $pemesanan->lastPage(),
                'per_page' => $pemesanan->perPage(),
                'total' => $pemesanan->total(),
            ],
        );
    }

    public function store(BuatPemesananRequest $request, PemesananService $service): JsonResponse
    {
        $pemesanan = $service->buat($request->user(), $request->validated());

        return ApiResponse::success(
            new PemesananResource($pemesanan),
            'Pemesanan berhasil dibuat.',
            201,
        );
    }

    public function show(Request $request, Pemesanan $pemesanan, PemesananService $service): JsonResponse
    {
        Gate::authorize('view', $pemesanan);

        $service->selesaikanOtomatis();
        $pemesanan->refresh();

        $pemesanan->load([
            'fasilitas',
            'riwayat.pengguna',
            'alternatifJadwal',
            'pembayaran.dicatatOleh',
            'dikonfirmasiOleh',
        ]);

        return ApiResponse::success(new PemesananResource($pemesanan));
    }

    public function terimaAlternatif(
        Request $request,
        Pemesanan $pemesanan,
        AlternatifJadwal $alternatif,
        PemesananService $service,
    ): JsonResponse {
        Gate::authorize('konfirmasiAlternatif', $pemesanan);
        abort_unless($alternatif->pemesanan_id === $pemesanan->id, 404);

        $pemesanan = $service->terimaAlternatif($pemesanan, $alternatif, $request->user());

        return ApiResponse::success(
            new PemesananResource($pemesanan),
            'Alternatif jadwal diterima. Pemesanan menunggu persetujuan admin.',
        );
    }

    public function tolakAlternatif(
        TolakAlternatifRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): JsonResponse {
        Gate::authorize('konfirmasiAlternatif', $pemesanan);

        $pemesanan = $service->tolakSemuaAlternatif(
            $pemesanan,
            $request->user(),
            $request->validated('alasan'),
        );

        return ApiResponse::success(
            new PemesananResource($pemesanan),
            'Semua alternatif jadwal ditolak. Pemesanan menunggu persetujuan admin.',
        );
    }

    public function batalkan(
        BatalkanPemesananRequest $request,
        Pemesanan $pemesanan,
        PemesananService $service,
    ): JsonResponse {
        Gate::authorize('batalkan', $pemesanan);

        $pemesanan = $service->batalkan($pemesanan, $request->user(), $request->validated('alasan'));

        return ApiResponse::success(
            new PemesananResource($pemesanan),
            'Pemesanan berhasil dibatalkan.',
        );
    }
}
