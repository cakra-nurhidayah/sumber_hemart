<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Kategori awal, diturunkan dari nama sheet file HPP mitra (lihat catatan-backend 0b).
 * Hanya menambah yang belum ada (aman dijalankan ulang).
 */
class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            ['Sembako', 'rice_bowl'],
            ['Bahan Masak', 'skillet'],
            ['Bumbu', 'soup_kitchen'],
            ['Mi & Pasta', 'ramen_dining'],
            ['Sarapan, Teh & Kopi', 'coffee'],
            ['Makanan', 'cookie'],
            ['Minuman', 'local_drink'],
            ['Makanan Beku', 'ac_unit'],
            ['Kebutuhan Rumah', 'cleaning_services'],
            ['Obat & Kesehatan', 'medication'],
            ['Rokok', 'smoking_rooms'],
            ['Musiman', 'celebration'],
        ];

        foreach ($kategori as [$nama, $ikon]) {
            Kategori::firstOrCreate(['slug' => Str::slug($nama)], ['nama' => $nama, 'ikon' => $ikon]);
        }
    }
}
