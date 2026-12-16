<?php

namespace App\Http\Requests\Owner;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Owner mengatur password pelanggan / kasir (lupa password, aktivasi member walk-in A5).
 * Akun owner (termasuk milik sendiri) tidak bisa lewat sini. Route sudah dibatasi peran:owner.
 */
class AturPasswordRequest extends FormRequest
{
    // Bag sendiri supaya error-nya tampil di modal, bukan membuka form "Tambah Kasir" di Pengaturan
    protected $errorBag = 'aturPassword';

    public function authorize(): bool
    {
        return in_array($this->route('pengguna')->peran, [User::PERAN_PELANGGAN, User::PERAN_KASIR], true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'max:72', Password::min(8)]]; // 72 = batas bcrypt
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 72 karakter.',
        ];
    }
}
