<?php

namespace Tests\Feature\Pelanggan;

use App\Models\KartuStok;
use App\Models\MutasiPoin;
use App\Models\Penjualan;
use App\Models\User;
use App\Support\Toko;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use DataToko, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanToko();
    }

    public function test_cod_ambil_di_toko_memotong_stok_dan_mengosongkan_keranjang(): void
    {
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 2, $this->minyakDus->id => 1], ['total' => 1, 'ongkir' => 0])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('keranjang');

        $p = Penjualan::with('detail', 'pembayaran', 'riwayatStatus')->sole();
        $this->assertSame(['online', 'ambil', 'baru', $this->pelanggan->id], [$p->kanal, $p->pengambilan, $p->status, $p->pelanggan_id]);
        $this->assertSame(2 * 18500 + 216000, $p->total, 'total dihitung server, nilai klien diabaikan');
        $this->assertSame(0, $p->ongkir);
        $this->assertNull($p->batas_bayar);
        $this->assertSame(30 - 2 - 12, $this->minyak->fresh()->stok);
        $this->assertSame(1, KartuStok::where('ref_id', $p->id)->where('jenis', 'jual')->count());
        $this->assertSame(['cod', 'menunggu'], [$p->pembayaran->sole()->metode, $p->pembayaran->sole()->status]);
        $this->assertSame('baru', $p->riwayatStatus->sole()->ke_status);
        $this->assertSame('Minyak Goreng 1000 ml', $p->detail->firstWhere('satuan_id', $this->minyakPcs->id)->nama_barang);
    }

    public function test_antar_ongkir_dan_jarak_dihitung_server_dari_alamat_tersimpan(): void
    {
        $res = $this->checkout($this->pelanggan, [$this->minyakPcs->id => 3], [
            'pengambilan' => 'antar', 'alamat_id' => $this->alamatDekat->id, 'ongkir' => 0, 'jarak_km' => 0.1,
        ]);
        $res->assertSessionHasNoErrors();

        $p = Penjualan::sole();
        $km = Toko::jarakKm(-6.5718, 107.7679556);
        $this->assertEqualsWithDelta(2.0, $km, 0.1);
        $this->assertSame(10000, $p->ongkir); // 1,99 km × Rp5.000 = Rp9.950 → dibulatkan ke atas Rp10.000
        $this->assertSame(3 * 18500 + 10000, $p->total);
        $this->assertEqualsWithDelta(round($km, 2), (float) $p->jarak_km, 0.001);
        $this->assertSame(['Siti Aminah', 'Perum Griya Pagaden Blok C-7, Subang'], [$p->nama_penerima, $p->alamat_antar]);
        $res->assertRedirect(route('pelanggan.pesanan.detail', $p->id));
    }

    public function test_antar_ditolak_untuk_alamat_orang_lain_di_luar_area_dan_di_bawah_minimal(): void
    {
        $lain = User::factory()->create();
        $alamatLain = $lain->alamat()->create(['label' => 'Rumah', 'nama_penerima' => 'X', 'no_hp_penerima' => '081200000001', 'alamat_lengkap' => 'Jl. Lain No. 1, Subang', 'lat' => -6.56, 'lng' => 107.77]);
        $jauh = $this->pelanggan->alamat()->create(['label' => 'Kantor', 'nama_penerima' => 'Siti', 'no_hp_penerima' => '081234567890', 'alamat_lengkap' => 'Jl. Jauh Sekali No. 9', 'lat' => -6.70, 'lng' => 107.77]);

        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 3], ['pengambilan' => 'antar', 'alamat_id' => $alamatLain->id])->assertSessionHasErrors('alamat_id');
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 3], ['pengambilan' => 'antar', 'alamat_id' => $jauh->id])->assertSessionHasErrors('alamat_id');
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['pengambilan' => 'antar', 'alamat_id' => $this->alamatDekat->id])->assertSessionHasErrors('pengambilan');

        $this->assertSame(0, Penjualan::count());
        $this->assertSame(30, $this->minyak->fresh()->stok);
    }

    public function test_tanpa_minimal_belanja_tetap_bisa_diantar_dan_ongkir_tetap_dibayar(): void
    {
        \App\Models\Pengaturan::simpan(['minimal_order' => 0]);
        $this->actingAs($this->pelanggan)->withSession(['keranjang' => [$this->minyakPcs->id => 1]]);
        $this->get(route('pelanggan.keranjang'))->assertOk()->assertDontSee('id="kotak-minimal"', false);
        $this->get(route('pelanggan.beranda'))->assertOk()->assertSee('Tanpa minimal');
        $this->get(route('pelanggan.checkout'))->assertOk()->assertDontSee('Antar tersedia mulai belanja');

        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['pengambilan' => 'antar', 'alamat_id' => $this->alamatDekat->id])->assertSessionHasNoErrors();
        $p = Penjualan::sole();
        $this->assertSame([18500, 10000, 28500], [$p->subtotal, $p->ongkir, $p->total]);
    }

    public function test_qris_menunggu_pembayaran_dengan_batas_bayar_lalu_ke_halaman_bayar(): void
    {
        $res = $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['metode' => 'qris']);
        $p = Penjualan::sole();
        $res->assertRedirect(route('pelanggan.bayar', $p->id));
        $this->assertSame('menunggu_pembayaran', $p->status);
        $this->assertTrue($p->batas_bayar->equalTo(now()->addMinutes(120)));
    }

    public function test_stok_kurang_ditolak_dan_dua_pelanggan_berebut_stok_terakhir(): void
    {
        $this->checkout($this->pelanggan, [$this->minyakDus->id => 3])->assertSessionHasErrors('item'); // 36 > 30
        $this->assertSame(0, Penjualan::count());
        $this->assertSame(30, $this->minyak->fresh()->stok);

        // Berurutan (PHPUnit tidak paralel); yang paralel sungguhan dijaga lockForUpdate di StokService
        $budi = User::factory()->create();
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 30])->assertSessionHasNoErrors();
        $this->checkout($budi, [$this->minyakPcs->id => 1])->assertSessionHasErrors('item');
        $this->assertSame(1, Penjualan::count());
        $this->assertSame(0, $this->minyak->fresh()->stok);
    }

    public function test_potongan_poin_saat_checkout(): void
    {
        $this->pelanggan->forceFill(['saldo_poin' => 20])->save();

        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['poin_dipakai' => 5])->assertSessionHasErrors('poin_dipakai');   // < minimal
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['poin_dipakai' => 19])->assertSessionHasErrors('poin_dipakai');  // > belanja Rp18.500
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 2], ['poin_dipakai' => 25])->assertSessionHasErrors('poin_dipakai');  // > saldo
        $this->assertSame(0, Penjualan::count());
        $this->assertSame(30, $this->minyak->fresh()->stok);

        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['poin_dipakai' => 10])->assertSessionHasNoErrors();
        $p = Penjualan::sole();
        $this->assertSame([10000, 8500], [$p->potongan_poin, $p->total]);
        $this->assertSame(10, $this->pelanggan->fresh()->saldo_poin);
        $this->assertSame(-10, MutasiPoin::sole()->poin);
    }

    public function test_lewat_jam_pesan_terakhir_ditolak_dan_token_ganda_tidak_membuat_dua_pesanan(): void
    {
        $this->travelTo(today()->setTime(20, 30));
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1])->assertSessionHasErrors('pengambilan');
        $this->assertSame(0, Penjualan::count());

        $this->travelTo(today()->setTime(10, 0));
        $form = ['token_form' => \App\Support\TokenForm::buat(), 'pengambilan' => 'ambil', 'metode' => 'cod'];
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], $form)->assertSessionHasNoErrors();
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], $form)->assertRedirect(route('pelanggan.pesanan'));
        $this->assertSame(1, Penjualan::count());
    }

    public function test_tamu_diarahkan_masuk_dan_staf_ditolak(): void
    {
        $this->get(route('pelanggan.checkout'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->kasir()->create())->get(route('pelanggan.checkout'))->assertForbidden();
        $this->actingAs(User::factory()->kasir()->create())->get(route('pelanggan.pesanan'))->assertForbidden();
    }

    public function test_halaman_checkout_tampil_dan_keranjang_kosong_diarahkan(): void
    {
        $this->actingAs($this->pelanggan)->get(route('pelanggan.checkout'))->assertRedirect(route('pelanggan.keranjang'));
        $this->actingAs($this->pelanggan)->withSession(['keranjang' => [$this->minyakPcs->id => 2]])
            ->get(route('pelanggan.checkout'))->assertOk()->assertSee('Minyak Goreng 1000 ml')->assertSee('Perum Griya Pagaden');
        // Jumlah melebihi stok → kembali ke keranjang
        $this->actingAs($this->pelanggan)->withSession(['keranjang' => [$this->minyakDus->id => 3]])
            ->get(route('pelanggan.checkout'))->assertRedirect(route('pelanggan.keranjang'));
    }

    public function test_qris_hanya_tersedia_kalau_gambarnya_ada_dan_transfer_sudah_dihapus(): void
    {
        $lihat = fn () => $this->actingAs($this->pelanggan)->withSession(['keranjang' => [$this->minyakPcs->id => 1]])->get(route('pelanggan.checkout'))->assertOk();
        $lihat()->assertSee('value="qris"', false)->assertDontSee('value="transfer"', false);
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['metode' => 'transfer'])->assertSessionHasErrors('metode');

        \App\Models\Pengaturan::simpan(['gambar_qris' => null]);
        $lihat()->assertSee('value="cod"', false)->assertDontSee('value="qris"', false);
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['metode' => 'qris'])->assertSessionHasErrors('metode');
        $this->assertSame([0, 30], [Penjualan::count(), $this->minyak->fresh()->stok]);
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1])->assertSessionHasNoErrors();
    }
}
