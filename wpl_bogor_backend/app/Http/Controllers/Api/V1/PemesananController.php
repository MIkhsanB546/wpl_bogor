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
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as DocumentedResponse;
use Dedoc\Scramble\Attributes\WithRelations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PemesananController extends Controller
{
    /**
     * Daftar pemesanan pengunjung.
     *
     * Menampilkan pemesanan milik pengguna yang sedang login, terbaru lebih
     * dulu, dengan paginasi 10 item per halaman. Parameter `status` dapat
     * dipakai untuk memfilter. Pemesanan yang sudah disetujui, lunas, dan
     * tanggal kunjungannya telah lewat otomatis ditandai selesai saat dibaca.
     *
     * @response array{success: true, message: string, data: array<int, PemesananResource>, meta: array{current_page: int, last_page: int, per_page: int, total: int}}
     */
    #[QueryParameter('status', description: 'Filter status pemesanan.', example: 'menunggu_persetujuan')]
    #[WithRelations(class: PemesananResource::class, relations: ['fasilitas'])]
    public function index(Request $request, PemesananService $service): JsonResponse
    {
        $service->selesaikanOtomatis();

        $request->validate([
            'status' => ['nullable', Rule::enum(StatusPemesanan::class)],
        ]);

        $query = Pemesanan::query()
            ->where('pengguna_id', $request->user()->getKey())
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

    /**
     * Buat pemesanan kunjungan.
     *
     * Membuat pemesanan baru dengan status menunggu persetujuan. Biaya
     * fasilitas dihitung per peserta dan harga tarif disalin (snapshot) saat
     * pemesanan dibuat. Jika `jumlah_snack` tidak diisi, nilainya mengikuti
     * `jumlah_anak`. Total harga = biaya fasilitas + subtotal snack.
     */
    #[DocumentedResponse(
        status: 201,
        description: 'Pemesanan berhasil dibuat.',
        type: 'array{success: true, message: string, data: PemesananResource}',
    )]
    #[WithRelations(class: PemesananResource::class, relations: ['fasilitas', 'riwayat.pengguna', 'pembayaran'])]
    public function store(BuatPemesananRequest $request, PemesananService $service): JsonResponse
    {
        $pemesanan = $service->buat($request->user(), $request->validated());

        return ApiResponse::success(
            new PemesananResource($pemesanan),
            'Pemesanan berhasil dibuat.',
            201,
        );
    }

    /**
     * Detail pemesanan.
     *
     * Mengembalikan detail pemesanan beserta fasilitas, riwayat status,
     * alternatif jadwal, dan pembayaran. Pengunjung hanya dapat melihat
     * pemesanan miliknya; selain itu dikembalikan 403.
     *
     * @response array{success: true, message: string, data: PemesananResource}
     */
    #[WithRelations(class: PemesananResource::class, relations: ['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran.dicatatOleh', 'dikonfirmasiOleh'])]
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

    /**
     * Terima salah satu alternatif jadwal.
     *
     * Hanya dapat dilakukan saat status pemesanan menunggu konfirmasi
     * alternatif. Tanggal kunjungan diubah ke tanggal yang dipilih, alternatif
     * lain ditolak, dan status kembali menjadi menunggu persetujuan admin.
     *
     * @response array{success: true, message: string, data: PemesananResource}
     */
    #[PathParameter('alternatif', description: 'ID alternatif jadwal yang ditawarkan untuk pemesanan ini.')]
    #[WithRelations(class: PemesananResource::class, relations: ['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran'])]
    public function terimaAlternatif(
        Request $request,
        Pemesanan $pemesanan,
        AlternatifJadwal $alternatif,
        PemesananService $service,
    ): JsonResponse {
        Gate::authorize('konfirmasiAlternatif', $pemesanan);
        abort_unless($alternatif->pemesanan_id === $pemesanan->getKey(), 404);

        $pemesanan = $service->terimaAlternatif($pemesanan, $alternatif, $request->user());

        return ApiResponse::success(
            new PemesananResource($pemesanan),
            'Alternatif jadwal diterima. Pemesanan menunggu persetujuan admin.',
        );
    }

    /**
     * Tolak semua alternatif jadwal.
     *
     * Menolak seluruh alternatif yang masih ditawarkan dan mengembalikan status
     * pemesanan menjadi menunggu persetujuan admin. Alasan opsional maksimal
     * 500 karakter disimpan pada riwayat.
     *
     * @response array{success: true, message: string, data: PemesananResource}
     */
    #[WithRelations(class: PemesananResource::class, relations: ['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran'])]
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

    /**
     * Batalkan pemesanan.
     *
     * Hanya dapat dilakukan selama status masih menunggu persetujuan atau
     * menunggu konfirmasi alternatif. Alternatif yang masih ditawarkan ikut
     * ditandai ditolak dan status berubah menjadi dibatalkan.
     *
     * @response array{success: true, message: string, data: PemesananResource}
     */
    #[WithRelations(class: PemesananResource::class, relations: ['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran'])]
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
