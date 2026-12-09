<?php

namespace App\Http\Requests\Owner\Pengaturan;

class PembayaranRequest extends PengaturanRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        if (is_string($this->input('no_rekening'))) {
            $this->merge(['no_rekening' => preg_replace('/[\s.\-]/', '', $this->input('no_rekening'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_bank' => ['required', 'string', 'max:100'],
            'no_rekening' => ['required', 'digits_between:6,20'],
            'nama_pemilik_rekening' => ['required', 'string', 'max:100'],
            'gambar_qris' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return ['nama_bank' => 'nama bank', 'no_rekening' => 'nomor rekening', 'nama_pemilik_rekening' => 'nama pemilik rekening', 'gambar_qris' => 'gambar QRIS'];
    }
}
