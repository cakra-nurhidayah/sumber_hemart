<?php

namespace Tests\Feature\Pelanggan;

use App\Models\Alamat;
use App\Models\Kategori;
use App\Models\Pengaturan;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\User;
use App\Models\Varian;
use App\Support\TokenForm;

/** Data bersama test modul 4: toko buka pukul 10.00, satu produk dengan satuan eceran + dus. */
trait DataToko
{
    protected User $pelanggan;

    protected Varian $minyak;

    protected Satuan $minyakPcs;

    protected Satuan $minyakDus;

    protected Alamat $alamatDekat;

    protected function siapkanToko(): void
    {
        $this->travelTo(today()->setTime(10, 0));
        Pengaturan::simpan([
            'nama_toko' => 'Sumber Hemart', 'lat_toko' => '-6.5538989', 'lng_toko' => '107.7679556',
            'tarif_ongkir_per_km' => 5000, 'jarak_maks_km' => 10, 'minimal_order' => 50000,
            'jam_buka' => '07:00', 'jam_pesan_terakhir' => '20:00', 'jam_tutup' => '21:00', 'batas_bayar_menit' => 120,
            'gambar_qris' => 'qris/uji.png',
            'nilai_poin_rupiah' => 1000, 'minimal_tukar_poin' => 8,
        ]);

        $k = Kategori::create(['nama' => 'Sembako', 'slug' => 'sembako']);
        $produk = Produk::create(['kategori_id' => $k->id, 'nama' => 'Minyak Goreng', 'merek' => 'Bimoli', 'aktif' => true]);
        $this->minyak = Varian::create(['produk_id' => $produk->id, 'sku' => 'SH-SMB-0001', 'ukuran' => '1000 ml', 'aktif' => true]);
        $this->minyak->forceFill(['stok' => 30, 'harga_beli' => 16000])->save();
        $this->minyakPcs = $this->minyak->satuan()->create(['nama' => 'Pcs', 'isi' => 1, 'harga' => 18500, 'utama' => true]);
        $this->minyakDus = $this->minyak->satuan()->create(['nama' => 'Dus isi 12', 'isi' => 12, 'harga' => 216000, 'utama' => false]);

        $this->pelanggan = User::factory()->create(['nama' => 'Siti Aminah']);
        // ±2 km ke selatan dari titik toko
        $this->alamatDekat = $this->pelanggan->alamat()->create([
            'label' => 'Rumah', 'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '081234567890',
            'alamat_lengkap' => 'Perum Griya Pagaden Blok C-7, Subang', 'lat' => -6.5718, 'lng' => 107.7679556, 'utama' => true,
        ]);
    }

    /** Isi keranjang (session) lalu kirim checkout. */
    protected function checkout(User $siapa, array $keranjang, array $form = [])
    {
        return $this->actingAs($siapa)
            ->withSession(['keranjang' => $keranjang])
            ->post(route('pelanggan.checkout.store'), $form + [
                'token_form' => TokenForm::buat(),
                'pengambilan' => 'ambil',
                'metode' => 'cod',
            ]);
    }
}
