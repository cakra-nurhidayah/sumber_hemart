<?php

namespace Tests\Feature\Owner;

use App\Models\BuktiBayar;
use App\Models\Kategori;
use App\Models\MutasiPoin;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use App\Models\Varian;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $pelanggan;

    private Varian $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
        $this->owner = User::factory()->owner()->create();
        $this->pelanggan = User::factory()->create(['nama' => 'Ibu Sumiati']);
        $this->pelanggan->forceFill(['saldo_poin' => 4])->save();

        $k = Kategori::create(['nama' => 'Minuman', 'slug' => 'minuman']);
        $produk = Produk::create(['kategori_id' => $k->id, 'nama' => 'Kopi Kapal Api']);
        $this->kopi = Varian::create(['produk_id' => $produk->id, 'sku' => 'SH-MIN-0001', 'ukuran' => '25 g']);
        $this->kopi->forceFill(['stok' => 20, 'harga_beli' => 1400])->save();
        $this->kopi->satuan()->create(['nama' => 'eceran', 'isi' => 1, 'harga' => 1700, 'utama' => true]);
        $this->kopi->satuan()->create(['nama' => 'rencengan', 'isi' => 10, 'harga' => 16500]);
    }

    /** Penjualan selesai: 1 renceng (10 stok) + 2 eceran, pakai 8 poin. Stok sudah dipotong (20 → 8). */
    private function penjualanSelesai(string $status = 'selesai'): Penjualan
    {
        $p = Penjualan::forceCreate([
            'no_faktur' => 'SH-20261209-0001', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => $status,
            'pelanggan_id' => $this->pelanggan->id, 'kasir_id' => $this->owner->id,
            'subtotal' => 19900, 'potongan_poin' => 8000, 'total' => 11900, 'selesai_pada' => $status === 'selesai' ? now() : null,
        ]);
        $satuan = $this->kopi->satuan()->orderBy('id')->get();
        foreach ([[$satuan[1], 1], [$satuan[0], 2]] as [$s, $jml]) {
            $p->detail()->create([
                'varian_id' => $this->kopi->id, 'satuan_id' => $s->id, 'nama_barang' => 'Kopi Kapal Api 25 g', 'nama_satuan' => $s->nama,
                'jumlah' => $jml, 'isi' => $s->isi, 'jumlah_stok' => $jml * $s->isi, 'harga' => $s->harga, 'subtotal' => $jml * $s->harga,
            ]);
        }
        $this->kopi->forceFill(['stok' => 8])->save();
        MutasiPoin::create(['pengguna_id' => $this->pelanggan->id, 'penjualan_id' => $p->id, 'jenis' => 'pakai', 'poin' => -8, 'saldo_akhir' => 4]);

        return $p;
    }

    public function test_batalkan_mengembalikan_stok_dan_poin_sekali_saja(): void
    {
        $p = $this->penjualanSelesai();
        $alasan = ['alasan_batal' => 'Kasir salah scan jumlah barang'];

        $this->actingAs($this->owner)->patch(route('owner.transaksi.batalkan', $p), $alasan)->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('dibatalkan', $p->status);
        $this->assertNotNull($p->selesai_pada, 'selesai_pada tetap → tampil "Dibatalkan Owner"');
        $this->assertSame($this->owner->id, $p->dibatalkan_oleh);
        $this->assertSame(20, $this->kopi->fresh()->stok);
        $this->assertSame(12, $this->pelanggan->fresh()->saldo_poin);
        $this->assertDatabaseHas('kartu_stok', ['varian_id' => $this->kopi->id, 'jenis' => 'batal', 'perubahan' => 12, 'stok_sesudah' => 20, 'ref_tipe' => 'penjualan', 'ref_id' => $p->id]);
        $this->assertDatabaseHas('riwayat_status', ['penjualan_id' => $p->id, 'dari_status' => 'selesai', 'ke_status' => 'dibatalkan']);

        // Klik ganda / pembatalan kedua ditolak, stok & poin tidak dobel
        $this->actingAs($this->owner)->patch(route('owner.transaksi.batalkan', $p), $alasan)->assertSessionHasErrors('alasan_batal');
        $this->assertSame(20, $this->kopi->fresh()->stok);
        $this->assertSame(12, $this->pelanggan->fresh()->saldo_poin);
    }

    public function test_pesanan_berjalan_dan_kasir_tidak_bisa_memakai_tombol_batalkan(): void
    {
        $p = $this->penjualanSelesai('disiapkan');
        $this->actingAs($this->owner)->patch(route('owner.transaksi.batalkan', $p), ['alasan_batal' => 'Pelanggan minta batal'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame('disiapkan', $p->fresh()->status);

        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir)->patch(route('owner.transaksi.batalkan', $p), ['alasan_batal' => 'Pelanggan minta batal'])->assertForbidden();
    }

    public function test_daftar_menyaring_rentang_dan_ringkasan_hanya_menghitung_selesai(): void
    {
        $p = $this->penjualanSelesai();
        Penjualan::forceCreate(['no_faktur' => 'SH-20261201-0001', 'kanal' => 'online', 'status' => 'selesai', 'total' => 50000, 'created_at' => now()->subDays(8)]);
        foreach (['menunggu_pembayaran', 'diantar'] as $i => $status) {
            Penjualan::forceCreate(['no_faktur' => "SH-JALAN-{$i}", 'kanal' => 'online', 'status' => $status, 'subtotal' => 1000, 'total' => 1000]);
        }

        $this->actingAs($this->owner)->get(route('owner.transaksi', ['detail' => $p->id]))
            ->assertOk()
            ->assertViewHas('ringkasan', fn ($r) => $r['total_selesai'] === 19900 && $r['potongan_selesai'] === 8000 && $r['jumlah_selesai'] === 1 && $r['jumlah_berjalan'] === 2)
            ->assertViewHas('transaksi', fn ($t) => count($t) === 3)
            ->assertViewHas('dipilih', fn ($d) => $d['no_faktur'] === 'SH-20261209-0001' && count($d['detail']) === 2);
    }

    public function test_owner_melihat_kasir_penerima_dan_bisa_menyaring_per_kasir(): void
    {
        $kasir = User::factory()->kasir()->create(['nama' => 'Rina Kasir']);
        $this->penjualanSelesai();
        $q = Penjualan::forceCreate(['no_faktur' => 'SH-ONLINE-1', 'kanal' => 'online', 'pengambilan' => 'ambil', 'status' => 'selesai',
            'pelanggan_id' => $this->pelanggan->id, 'kasir_id' => $kasir->id, 'subtotal' => 5000, 'total' => 5000, 'selesai_pada' => now()]);
        $bayar = $q->pembayaran()->create(['metode' => 'qris', 'jumlah' => 5000, 'status' => 'lunas', 'diverifikasi_oleh' => $kasir->id, 'diverifikasi_pada' => now()]);
        $bukti = BuktiBayar::create(['pembayaran_id' => $bayar->id, 'file' => 'bukti-bayar/acak.png']);

        $this->actingAs($this->owner)->get(route('owner.transaksi', ['kasir' => $kasir->id, 'detail' => $q->id]))->assertOk()
            ->assertViewHas('transaksi', fn ($t) => array_column($t, 'no_faktur') === ['SH-ONLINE-1'])
            ->assertSee('Diterima kasir Rina Kasir')->assertSee(route('kasir.bukti-bayar', $bukti));
        $this->actingAs($this->owner)->get(route('owner.transaksi', ['kasir' => 'ngawur']))->assertOk()
            ->assertViewHas('transaksi', fn ($t) => count($t) === 2);
        $this->actingAs($this->owner)->get('/owner/verifikasi')->assertNotFound(); // pindah ke kasir
    }
}
