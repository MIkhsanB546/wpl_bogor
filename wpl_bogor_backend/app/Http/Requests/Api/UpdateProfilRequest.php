<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfilRequest extends FormRequest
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
            /** Alamat email unik pengunjung. */
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($this->user()?->getKey(), 'id_user'),
            ],
            /** Nomor telepon pengunjung (opsional). */
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            /** Kata sandi saat ini; wajib bila mengubah email. */
            'current_password' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if (! $user) {
                    return;
                }

                $emailBerubah = $this->filled('email')
                    && strcasecmp((string) $this->input('email'), $user->email) !== 0;

                if (! $emailBerubah) {
                    return;
                }

                if (! Hash::check((string) $this->input('current_password'), $user->password)) {
                    $validator->errors()->add(
                        'current_password',
                        'Kata sandi saat ini wajib diisi dengan benar untuk mengubah email.',
                    );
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
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
        ];
    }
}
