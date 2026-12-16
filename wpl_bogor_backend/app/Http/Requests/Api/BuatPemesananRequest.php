<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BuatPemesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /** Nama kelompok, sekolah, instansi, atau komunitas pengunjung. */
            'nama_kelompok' => ['required', 'string', 'max:150'],
            /** Jenis kelompok, misalnya Sekolah, Keluarga, atau Komunitas. */
            'jenis_kelompok' => ['required', 'string', 'max:100'],
            /** Tanggal kunjungan (YYYY-MM-DD), tidak boleh sebelum hari ini. */
            'tanggal_kunjungan' => ['required', 'date', 'after_or_equal:today'],
            /** Jumlah peserta anak-anak. */
            'jumlah_anak' => ['required', 'integer', 'min:0', 'max:1000'],
            /** Jumlah peserta dewasa. */
            'jumlah_dewasa' => ['required', 'integer', 'min:0', 'max:1000'],
            /** Jumlah porsi snack; jika kosong mengikuti jumlah anak. */
            'jumlah_snack' => ['nullable', 'integer', 'min:0', 'max:1000'],
            /** Catatan tambahan untuk admin (opsional). */
            'catatan' => ['nullable', 'string', 'max:2000'],
            /** Fasilitas yang dipilih; minimal satu dan tidak boleh duplikat. */
            'fasilitas' => ['required', 'array', 'min:1'],
            /** ID fasilitas aktif yang dipilih. */
            'fasilitas.*.fasilitas_id' => ['required', 'integer', 'distinct', 'exists:fasilitas,id_fasilitas'],
            /** ID tarif fasilitas; wajib untuk fasilitas berbayar. */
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
            'fasilitas.required' => 'Pilih minimal satu fasilitas.',
            'fasilitas.min' => 'Pilih minimal satu fasilitas.',
            'fasilitas.*.fasilitas_id.required' => 'Fasilitas wajib dipilih.',
            'fasilitas.*.fasilitas_id.exists' => 'Fasilitas tidak ditemukan.',
            'fasilitas.*.fasilitas_id.distinct' => 'Fasilitas tidak boleh dipilih lebih dari sekali.',
            'fasilitas.*.tarif_fasilitas_id.exists' => 'Tarif fasilitas tidak ditemukan.',
        ];
    }
}
