<?php

namespace App\Http\Requests\Owner\Pengaturan;

class PoinRequest extends PengaturanRequest
{
    protected array $kolomRupiah = ['tarif_minyak_per_kg', 'nilai_poin_rupiah'];

    public function rules(): array
    {
        return [
            'tarif_minyak_per_kg' => ['required', 'integer', 'min:1', 'max:1000000'],
            'nilai_poin_rupiah' => ['required', 'integer', 'min:1', 'max:1000000'], // pembagi: 0 = division by zero
            'minimal_tukar_poin' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return ['tarif_minyak_per_kg' => 'tarif minyak per kg', 'nilai_poin_rupiah' => 'nilai 1 poin', 'minimal_tukar_poin' => 'minimal tukar poin'];
    }
}
