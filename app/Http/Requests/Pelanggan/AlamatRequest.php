<?php

namespace App\Http\Requests\Pelanggan;

use App\Support\NoHp;
use Illuminate\Foundation\Http\FormRequest;

class AlamatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isPelanggan();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => preg_replace('/\s+/', ' ', trim((string) $this->input('label'))),
            'nama_penerima' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama_penerima'))),
            'no_hp_penerima' => NoHp::normalisasi($this->input('no_hp_penerima')),
            'alamat_lengkap' => trim((string) $this->input('alamat_lengkap')),
        ]);
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp_penerima' => ['required', 'regex:/^08[0-9]{8,13}$/'],
            'alamat_lengkap' => ['required', 'string', 'min:10', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'utama' => ['nullable', 'boolean'],
            'kembali' => ['nullable', 'in:checkout'], // whitelist: cegah open redirect
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required' => 'Tentukan pin lokasi di peta.',
            'lng.required' => 'Tentukan pin lokasi di peta.',
            'no_hp_penerima.regex' => 'No. HP penerima tidak valid. Contoh: 081234567890.',
            'alamat_lengkap.min' => 'Alamat lengkap minimal 10 karakter (jalan, nomor, RT/RW).',
        ];
    }

    /** @return array<string, mixed> */
    public function dataAlamat(): array
    {
        return $this->safe()->only(['label', 'nama_penerima', 'no_hp_penerima', 'alamat_lengkap', 'lat', 'lng']);
    }
}
