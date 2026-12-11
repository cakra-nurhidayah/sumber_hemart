<?php

namespace App\Http\Requests\Owner\Pengaturan;

use App\Support\NoHp;

class TokoRequest extends PengaturanRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['wa_toko' => NoHp::normalisasi($this->input('wa_toko'))]);
    }

    public function rules(): array
    {
        return [
            'nama_toko' => ['required', 'string', 'max:100'],
            'wa_toko' => ['required', 'regex:/^0\d{8,14}$/'],
            'alamat_toko' => ['required', 'string', 'max:255'],
            'jam_buka' => ['required', 'date_format:H:i'],
            'jam_tutup' => ['required', 'date_format:H:i', 'after:jam_buka'],
            'jam_pesan_terakhir' => ['required', 'date_format:H:i', 'after:jam_buka', 'before_or_equal:jam_tutup'],
        ];
    }

    public function attributes(): array
    {
        return ['wa_toko' => 'nomor WhatsApp toko', 'jam_tutup' => 'jam tutup', 'jam_buka' => 'jam buka', 'jam_pesan_terakhir' => 'jam pesanan terakhir'];
    }

    public function messages(): array
    {
        return ['wa_toko.regex' => 'Nomor WhatsApp toko harus diawali 08 / 62 (9–15 digit).'];
    }
}
