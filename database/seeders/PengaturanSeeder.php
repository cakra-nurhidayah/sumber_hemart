<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Nilai awal tabel `pengaturan`. Nama kunci mengikuti nama field di view (keputusan 9 Des).
 * firstOrCreate: menjalankan ulang seeder tidak menimpa nilai yang sudah diubah owner.
 */
class PengaturanSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            // Info toko
            ['nama_toko', 'Sumber Hemart', '[MITRA]'],
            ['wa_toko', '', '[ASUMSI] nomor WA toko belum dari mitra; dipakai tautan wa.me'],
            ['alamat_toko', '', '[ASUMSI] alamat lengkap belum dari mitra'],
            ['jam_buka', '07:00', '[ASUMSI]'],
            ['jam_tutup', '21:00', '[ASUMSI]'],
            ['jam_pesan_terakhir', '20:00', '[ASUMSI] Hal terbuka #3'],

            // Titik toko + ongkir
            ['lat_toko', '-6.5538989', '[MITRA] Google Maps, 8 Des'],
            ['lng_toko', '107.7679556', '[MITRA] Google Maps, 8 Des'],
            ['tarif_ongkir_per_km', '5000', '[MITRA] Rp per km garis lurus'],
            ['tarif_ongkir_per_kg', '0', '[ASUMSI] 0 = belum dipakai; Hal terbuka #1'],
            ['minimal_order', '50000', '[ASUMSI] Rp, untuk pesanan antar'],
            ['jarak_maks_km', '10', '[ASUMSI] area antar maksimal'],
            ['batas_bayar_menit', '120', '[ASUMSI] batas bayar transfer/QRIS'],

            // Pembayaran (diisi owner di halaman Pengaturan)
            ['nama_bank', '', '[TIM] diisi owner'],
            ['no_rekening', '', '[TIM] diisi owner'],
            ['nama_pemilik_rekening', '', '[TIM] diisi owner'],
            ['gambar_qris', '', '[TIM] path file di storage, diunggah owner'],

            // Minyak jelantah & poin
            ['tarif_minyak_per_kg', '8000', '[MITRA] Rp per kg'],
            ['nilai_poin_rupiah', '1000', '[MITRA] 1 poin = Rp1.000'],
            ['minimal_tukar_poin', '8', '[MITRA] setara 1 kg minyak'],
        ];

        foreach ($data as [$kunci, $nilai, $keterangan]) {
            $ada = DB::table('pengaturan')->where('kunci', $kunci)->exists();

            if (! $ada) {
                DB::table('pengaturan')->insert([
                    'kunci' => $kunci,
                    'nilai' => $nilai,
                    'keterangan' => $keterangan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
