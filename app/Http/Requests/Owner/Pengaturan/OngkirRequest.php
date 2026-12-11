<?php

namespace App\Http\Requests\Owner\Pengaturan;

class OngkirRequest extends PengaturanRequest
{
    protected array $kolomRupiah = ['tarif_ongkir_per_km', 'tarif_ongkir_per_kg', 'minimal_order'];

    public function rules(): array
    {
        return [
            'tarif_ongkir_per_km' => ['required', 'integer', 'min:0', 'max:1000000'],
            'tarif_ongkir_per_kg' => ['required', 'integer', 'min:0', 'max:1000000'],
            'minimal_order' => ['required', 'integer', 'min:0', 'max:100000000'],
            'jarak_maks_km' => ['required', 'integer', 'between:1,50'],
            'lat_toko' => ['required', 'numeric', 'between:-90,90'],
            'lng_toko' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function attributes(): array
    {
        return ['tarif_ongkir_per_km' => 'tarif per km', 'tarif_ongkir_per_kg' => 'tarif per kg', 'minimal_order' => 'minimal order',
            'jarak_maks_km' => 'jarak maksimal', 'lat_toko' => 'latitude', 'lng_toko' => 'longitude'];
    }
}
