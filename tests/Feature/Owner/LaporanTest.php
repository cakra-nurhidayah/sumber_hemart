<?php

namespace Tests\Feature\Owner;

use App\Models\Kategori;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use App\Models\Varian;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Varian $varian;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
        $this->owner = User::factory()->owner()->create(['nama' => 'Kak Prasetya']);
        $k = Kategori::create(['nama' => 'Sembako', 'slug' => 'sembako']);
        $produk = Produk::create(['kategori_id' => $k->id, 'nama' => 'Gula Pasir']);
        $this->varian = Varian::create(['produk_id' => $produk->id, 'sku' => 'SH-SEM-0001', 'ukuran' => '1 kg', 'stok_minimum' => 5]);
        $this->varian->forceFill(['stok' => 3, 'harga_beli' => 15000])->save();
        $this->varian->satuan()->create(['nama' => 'eceran', 'isi' => 1, 'harga' => 17500, 'utama' => true]);
    }

    private function jual(string $kanal, string $status, int $jumlah, ?int $modal, $waktu): Penjualan
    {
        static $n = 0;
        $n++;
        $p = Penjualan::forceCreate([
            'no_faktur' => 'SH-T-'.$n, 'kanal' => $kanal, 'status' => $status, 'subtotal' => $jumlah * 17500, 'ongkir' => 5000,
            'total' => $jumlah * 17500 + 5000, 'selesai_pada' => $waktu, 'created_at' => $waktu,
        ]);
        $p->detail()->create([
            'varian_id' => $this->varian->id, 'satuan_id' => $this->varian->satuan()->value('id'), 'nama_barang' => 'Gula Pasir 1 kg',
            'nama_satuan' => 'eceran', 'jumlah' => $jumlah, 'isi' => 1, 'jumlah_stok' => $jumlah, 'harga' => 17500,
            'subtotal' => $jumlah * 17500, 'harga_modal' => $modal,
        ]);
        $p->pembayaran()->create(['metode' => $kanal === 'kasir' ? 'tunai' : 'transfer', 'jumlah' => $p->total, 'status' => 'lunas']);

        return $p;
    }

    public function test_laporan_hanya_menghitung_selesai_dan_laba_tanpa_item_tanpa_modal(): void
    {
        $this->jual('kasir', 'selesai', 2, 15000, now());
        $this->jual('manual', 'selesai', 1, null, now());           // manual → online, tanpa modal
        $this->jual('kasir', 'dibatalkan', 10, 15000, now());       // tidak dihitung
        $this->jual('online', 'selesai', 4, 15000, now()->subDays(40)); // di luar rentang

        $this->actingAs($this->owner)->get(route('owner.laporan'))
            ->assertOk()
            ->assertViewHas('ringkasanPenjualan', fn ($r) => $r['total'] === 52500 && $r['jumlah_transaksi'] === 2
                && $r['modal'] === 30000 && $r['laba_kotor'] === 5000 && $r['item_tanpa_modal'] === 1)
            ->assertViewHas('penjualanPerKanal', fn ($k) => $k[0]['total'] === 35000 && $k[1]['total'] === 17500)
            ->assertViewHas('penjualanPerPeriode', fn ($b) => count($b) === 7 && end($b)['total_kasir'] === 35000)
            ->assertViewHas('stokPerluRestock', fn ($s) => count($s) === 1 && $s[0]['stok'] === 3)
            ->assertViewHas('produkTerlaris', fn ($t) => $t[0]['jumlah_terjual'] === 3);
    }

    public function test_query_rusak_tidak_error_dan_rentang_dibatasi(): void
    {
        $this->actingAs($this->owner)
            ->get(route('owner.laporan', ['tab' => 'xyz', 'periode' => 'harian', 'dari' => '2020-02-31', 'sampai' => '2099-01-01']))
            ->assertOk()->assertViewHas('penjualanPerPeriode', fn ($b) => count($b) === 7);

        $this->actingAs($this->owner)
            ->get(route('owner.laporan', ['periode' => 'harian', 'dari' => '2020-01-01']))
            ->assertOk()->assertViewHas('penjualanPerPeriode', fn ($b) => count($b) === 93);

        $this->actingAs($this->owner)
            ->get(route('owner.laporan', ['periode' => 'bulanan']))
            ->assertOk()->assertViewHas('penjualanPerPeriode', fn ($b) => count($b) === 7);
    }

    public function test_beranda_menampilkan_angka_hari_ini(): void
    {
        $this->jual('kasir', 'selesai', 2, 15000, now());
        Penjualan::forceCreate(['no_faktur' => 'SH-ON-1', 'kanal' => 'online', 'status' => 'baru', 'pelanggan_id' => $this->owner->id, 'total' => 20000]);

        $this->actingAs($this->owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Rp 35.000')
            ->assertViewHas('summaryCards', fn ($c) => $c[1]['nilai'] === '1' && $c[2]['nilai'] === '1' && $c[3]['nilai'] === '1')
            ->assertViewHas('recentOnlineOrders', fn ($o) => $o[0]['no_faktur'] === 'SH-ON-1');
    }
}
