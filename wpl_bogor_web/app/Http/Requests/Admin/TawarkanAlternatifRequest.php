<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TawarkanAlternatifRequest extends FormRequest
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
            'tanggal' => ['required', 'array', 'min:1'],
            'tanggal.*' => ['required', 'date', 'after_or_equal:today', 'distinct'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Pilih minimal satu tanggal alternatif.',
            'tanggal.min' => 'Pilih minimal satu tanggal alternatif.',
            'tanggal.*.required' => 'Tanggal alternatif wajib diisi.',
            'tanggal.*.date' => 'Format tanggal alternatif tidak valid.',
            'tanggal.*.after_or_equal' => 'Tanggal alternatif tidak boleh di masa lalu.',
            'tanggal.*.distinct' => 'Tanggal alternatif tidak boleh sama.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
