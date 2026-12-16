<?php

namespace App\Http\Requests\Admin;

use App\Models\Pemesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UbahPemesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pemesanan = $this->route('pemesanan');

        return $pemesanan instanceof Pemesanan
            && (bool) $this->user()?->can('ubah', $pemesanan);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_kelompok' => ['required', 'string', 'max:150'],
            'jenis_kelompok' => ['required', 'string', 'max:100'],
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
            'jumlah_anak' => ['required', 'integer', 'min:0', 'max:1000'],
            'jumlah_dewasa' => ['required', 'integer', 'min:0', 'max:1000'],
            'jumlah_snack' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'catatan_perubahan' => ['nullable', 'string', 'max:1000'],
            'fasilitas' => ['required', 'array', 'min:1'],
            'fasilitas.*.fasilitas_id' => ['required', 'integer', 'distinct', 'exists:fasilitas,id_fasilitas'],
            'fasilitas.*.tarif_fasilitas_id' => ['nullable', 'integer', 'exists:tarif_fasilitas,id_tarif_fasilitas'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $total = (int) $this->input('jumlah_anak', 0) + (int) $this->input('jumlah_dewasa', 0);

                if ($total < 1) {
                    $validator->errors()->add('jumlah_peserta', 'Jumlah peserta minimal 1 orang.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kelompok.required' => 'Nama kelompok wajib diisi.',
            'jenis_kelompok.required' => 'Jenis kelompok wajib diisi.',
            'tanggal_kunjungan.required' => 'Tanggal kunjungan wajib diisi.',
            'tanggal_kunjungan.date' => 'Format tanggal kunjungan tidak valid.',
            'tanggal_kunjungan.after_or_equal' => 'Tanggal kunjungan tidak boleh di masa lalu.',
            'jumlah_anak.required' => 'Jumlah anak wajib diisi.',
            'jumlah_anak.integer' => 'Jumlah anak harus berupa angka.',
            'jumlah_dewasa.required' => 'Jumlah dewasa wajib diisi.',
            'jumlah_dewasa.integer' => 'Jumlah dewasa harus berupa angka.',
            'jumlah_snack.integer' => 'Jumlah snack harus berupa angka.',
            'catatan.max' => 'Catatan maksimal 2000 karakter.',
            'catatan_perubahan.max' => 'Catatan perubahan maksimal 1000 karakter.',
            'fasilitas.required' => 'Pilih minimal satu fasilitas.',
            'fasilitas.min' => 'Pilih minimal satu fasilitas.',
            'fasilitas.*.fasilitas_id.required' => 'Fasilitas wajib dipilih.',
            'fasilitas.*.fasilitas_id.exists' => 'Fasilitas tidak ditemukan.',
            'fasilitas.*.fasilitas_id.distinct' => 'Fasilitas tidak boleh dipilih lebih dari sekali.',
            'fasilitas.*.tarif_fasilitas_id.exists' => 'Tarif fasilitas tidak ditemukan.',
        ];
    }
}
