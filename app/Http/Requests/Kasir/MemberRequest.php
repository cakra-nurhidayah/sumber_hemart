<?php

namespace App\Http\Requests\Kasir;

use App\Support\NoHp;
use Illuminate\Foundation\Http\FormRequest;

/** Daftar member walk-in dari kasir (A5): nama + no HP, tanpa password (kolom password nullable khusus ini). */
class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->peran, ['kasir', 'owner'], true);
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama');
        $this->merge([
            'nama' => is_string($nama) ? trim(preg_replace('/\s+/', ' ', $nama)) : null,
            'no_hp' => NoHp::normalisasi(is_string($this->input('no_hp')) ? $this->input('no_hp') : null),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'regex:/^08[0-9]{8,13}$/', 'unique:pengguna,no_hp'],
        ];
    }

    public function attributes(): array
    {
        return ['no_hp' => 'nomor HP'];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP tidak valid (mulai 08 atau +62, 10–15 angka).',
            'no_hp.unique' => 'Nomor ini sudah terdaftar. Cari lewat kolom nomor HP di atas.',
        ];
    }
}
