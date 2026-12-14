<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PengaturanRequest extends FormRequest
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
            'kontak_whatsapp' => ['nullable', 'string', 'max:30'],
            'kontak_email' => ['nullable', 'string', 'email', 'max:150'],
            'kontak_instagram' => ['nullable', 'string', 'max:100'],
            'harga_snack' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kontak_email.email' => 'Format email kontak tidak valid.',
            'harga_snack.required' => 'Harga snack wajib diisi.',
            'harga_snack.integer' => 'Harga snack harus berupa angka.',
            'harga_snack.min' => 'Harga snack tidak boleh negatif.',
            'harga_snack.max' => 'Harga snack terlalu besar.',
        ];
    }
}
