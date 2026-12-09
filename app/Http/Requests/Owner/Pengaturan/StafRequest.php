<?php

namespace App\Http\Requests\Owner\Pengaturan;

use App\Support\NoHp;
use Illuminate\Foundation\Http\FormRequest;

/** Tambah akun kasir. Peran TIDAK diterima dari request; controller memaksa 'kasir'. */
class StafRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => is_string($this->input('nama')) ? trim($this->input('nama')) : $this->input('nama'),
            'no_hp' => NoHp::normalisasi($this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'regex:/^08\d{8,12}$/', 'unique:pengguna,no_hp'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return ['no_hp' => 'nomor HP'];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP harus diawali 08 (10–14 digit).',
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar (mungkin sebagai pelanggan).',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}
