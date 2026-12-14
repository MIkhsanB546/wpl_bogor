<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            /** Nama lengkap pengunjung. */
            'nama' => ['required', 'string', 'max:100'],
            /** Alamat email unik yang dipakai untuk login. */
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            /** Kata sandi minimal 8 karakter; harus sama dengan `password_confirmation`. */
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            /** Nomor telepon pengunjung (opsional). */
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
