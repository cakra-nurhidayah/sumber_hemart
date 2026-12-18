<?php

namespace App\Http\Requests\Owner\Pengaturan;

class PembayaranRequest extends PengaturanRequest
{
    public function rules(): array
    {
        return ['gambar_qris' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048']];
    }

    public function attributes(): array
    {
        return ['gambar_qris' => 'gambar QRIS'];
    }

    public function messages(): array
    {
        return ['gambar_qris.required' => 'Pilih gambar QRIS dulu.'];
    }
}
