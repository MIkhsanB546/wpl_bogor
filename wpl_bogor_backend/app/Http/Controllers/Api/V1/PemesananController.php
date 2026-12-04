<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BatalkanPemesananRequest;
use App\Http\Requests\Api\BuatPemesananRequest;
use App\Http\Resources\PemesananResource;
use App\Models\Pemesanan;
use App\Services\PemesananService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PemesananController extends Controller
{
    public function index(Request $request): JsonResponse
    {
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

    public function show(Request $request, Pemesanan $pemesanan): JsonResponse
    {
        Gate::authorize('view', $pemesanan);

        $pemesanan->load(['fasilitas', 'riwayat.pengguna']);

        return ApiResponse::success(new PemesananResource($pemesanan));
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
