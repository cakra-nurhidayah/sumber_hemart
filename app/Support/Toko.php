<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Storage;

/**
 * Pengaturan toko dalam bentuk yang dipakai halaman pelanggan (nama key sama dengan data dummy lama),
 * plus hitungan jarak/ongkir dan jam pesan. Semua angka dari tabel `pengaturan`, tidak di-hardcode.
 */
class Toko
{
    /** @return array<string, mixed> */
    public static function pengaturan(): array
    {
        $qris = Pengaturan::nilai('gambar_qris');

        return [
            'nama_toko' => Pengaturan::nilai('nama_toko', 'Sumber Hemart'),
            'alamat_toko' => Pengaturan::nilai('alamat_toko', ''),
            'wa_toko' => Pengaturan::nilai('wa_toko', ''),
            'lat_toko' => (float) Pengaturan::nilai('lat_toko', 0),
            'lng_toko' => (float) Pengaturan::nilai('lng_toko', 0),
            'tarif_ongkir_per_km' => Pengaturan::angka('tarif_ongkir_per_km', 5000),
            'jarak_maks_km' => (float) Pengaturan::nilai('jarak_maks_km', 10),
            'minimal_order' => Pengaturan::angka('minimal_order'),
            'jam_pesan_terakhir' => Pengaturan::nilai('jam_pesan_terakhir', '20:00'),
            'jam_buka' => Pengaturan::nilai('jam_buka', '07:00'),
            'jam_tutup' => Pengaturan::nilai('jam_tutup', '21:00'),
            'batas_bayar_menit' => Pengaturan::angka('batas_bayar_menit', 120),
            'tarif_minyak_per_kg' => Pengaturan::angka('tarif_minyak_per_kg', 8000),
            'nilai_poin_rupiah' => max(1, Pengaturan::angka('nilai_poin_rupiah', 1000)),
            'minimal_tukar_poin' => Pengaturan::angka('minimal_tukar_poin', 8),
            'url_qris' => $qris ? Storage::disk('public')->url($qris) : null,
        ];
    }

    /**
     * Metode bayar yang bisa dipakai di checkout online (transfer bank dihapus 17 Des 2026). QRIS butuh gambar QRIS;
     * selama owner belum mengunggahnya di Pengaturan, QRIS tidak ditawarkan dan ditolak server.
     *
     * @return array<int, string>
     */
    public static function metodeOnline(): array
    {
        return Pengaturan::nilai('gambar_qris') ? ['cod', 'qris'] : ['cod'];
    }

    /**
     * Nama pengantar yang diisi owner di Pengaturan (satu nama per baris). Pengantar tidak punya akun.
     *
     * @return array<int, string>
     */
    public static function pengantar(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) Pengaturan::nilai('daftar_pengantar', '')))));
    }

    /** Jarak garis lurus (Haversine) dari titik toko dalam km, tanpa pembulatan (sama dengan window.jarakKm). */
    public static function jarakKm(float $lat, float $lng): float
    {
        $r = 6371;
        $lat1 = deg2rad((float) Pengaturan::nilai('lat_toko', 0));
        $lat2 = deg2rad($lat);
        $dLat = $lat2 - $lat1;
        $dLng = deg2rad($lng - (float) Pengaturan::nilai('lng_toko', 0));
        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Ongkir = km × tarif, dibulatkan ke ribuan ke atas [Asumsi, Hal terbuka #12]. Sama dengan window.hitungOngkir di peta.blade.php. */
    public static function ongkir(float $km): int
    {
        return (int) (ceil($km * Pengaturan::angka('tarif_ongkir_per_km', 5000) / 1000) * 1000);
    }

    /** Sudah lewat jam pesan terakhir (atau sebelum jam buka)? Waktu Asia/Jakarta. */
    public static function sudahTutup(): bool
    {
        $jam = now()->format('H:i');

        return $jam >= Pengaturan::nilai('jam_pesan_terakhir', '20:00') || $jam < Pengaturan::nilai('jam_buka', '07:00');
    }
}
