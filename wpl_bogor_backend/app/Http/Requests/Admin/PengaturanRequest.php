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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kontak_email.email' => 'Format email kontak tidak valid.',
        ];
    }
}
