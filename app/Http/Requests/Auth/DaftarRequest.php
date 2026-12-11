<?php

namespace App\Http\Requests\Auth;

use App\Support\NoHp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Daftar pelanggan (A1). Peran, aktif, saldo poin diset server; tidak ada yang diambil dari form. */
class DaftarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
            'no_hp' => NoHp::normalisasi($this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'regex:/^08[0-9]{8,13}$/', Rule::unique('pengguna', 'no_hp')],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            // Sengaja satu pesan untuk akun online maupun member walk-in (A5): aktivasi lewat toko, bukan lewat form ini
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar. Silakan masuk, atau minta kasir mengaktifkan akun kalau kamu member di toko.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Ulangi password tidak sama.',
        ];
    }
}
