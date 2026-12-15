<?php

namespace Tests\Feature\Kasir;

use App\Models\KartuStok;
use App\Models\Kategori;
use App\Models\MutasiPoin;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\User;
use App\Models\Varian;
use App\Support\TokenForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private Varian $mi;

    private Satuan $miPcs;

    private Satuan $miRenceng;

    private Varian $gula;

    private Satuan $gulaPcs;

    protected function setUp(): void
    {
        parent::setUp();
        Pengaturan::simpan(['nilai_poin_rupiah' => 1000, 'minimal_tukar_poin' => 8, 'nama_toko' => 'Sumber Hemart']);
        $this->kasir = User::factory()->kasir()->create();

        $k = Kategori::create(['nama' => 'Makanan', 'slug' => 'makanan']);
        [$this->mi, $this->miPcs] = $this->buatVarian($k, 'Mi Instan Goreng', '85 g', 'SH-MKN-0001', stok: 25, harga: 3500, modal: 3000);
        $this->miRenceng = $this->mi->satuan()->create(['nama' => 'rencengan', 'isi' => 10, 'harga' => 33000, 'utama' => false]);
        $this->miRenceng->barcode()->create(['kode' => '8992388101022']);
        [$this->gula, $this->gulaPcs] = $this->buatVarian($k, 'Gula Pasir', '1 kg', 'SH-MKN-0002', stok: 3, harga: 17500, modal: 16000);
    }

    /** @return array{0: Varian, 1: Satuan} */
    private function buatVarian(Kategori $k, string $nama, string $ukuran, string $sku, int $stok, int $harga, int $modal): array
    {
        $produk = Produk::create(['kategori_id' => $k->id, 'nama' => $nama, 'aktif' => true]);
        $v = Varian::create(['produk_id' => $produk->id, 'sku' => $sku, 'ukuran' => $ukuran, 'aktif' => true]);
        $v->forceFill(['stok' => $stok, 'harga_beli' => $modal])->save();
        $s = $v->satuan()->create(['nama' => 'eceran', 'isi' => 1, 'harga' => $harga, 'utama' => true]);

        return [$v, $s];
    }

    private function bayar(array $item, array $timpa = []): array
    {
        return $timpa + [
            'token_form' => TokenForm::buat(),
            'item' => $item,
            'metode' => 'tunai',
            'uang_diterima' => '200.000',
        ];
    }

    public function test_transaksi_tunai_memotong_stok_satuan_terkecil_dan_snapshot_harga_dari_server(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar([
            ['varian_id' => $this->mi->id, 'satuan_id' => $this->miPcs->id, 'jumlah' => 3, 'harga' => 1],      // harga klien diabaikan
            ['varian_id' => $this->mi->id, 'satuan_id' => $this->miRenceng->id, 'jumlah' => 2],                 // 2 × 10 pcs
            ['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 1],
        ], ['subtotal' => 5, 'total' => 5]))
            ->assertRedirect(route('kasir.pos'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('transaksiBaru');

        $p = Penjualan::with('detail', 'pembayaran')->sole();
        $total = 3 * 3500 + 2 * 33000 + 17500;
        $this->assertSame($total, $p->total);
        $this->assertSame(['kasir', 'di_toko', 'selesai', $this->kasir->id], [$p->kanal, $p->pengambilan, $p->status, $p->kasir_id]);
        $this->assertMatchesRegularExpression('/^SH-\d{8}-0001$/', $p->no_faktur);
        $this->assertNotNull($p->selesai_pada);

        $this->assertSame(25 - 3 - 20, $this->mi->fresh()->stok);
        $this->assertSame(2, $this->gula->fresh()->stok);
        $this->assertSame(2, KartuStok::where('ref_tipe', 'penjualan')->where('ref_id', $p->id)->where('jenis', 'jual')->count());

        $renceng = $p->detail->firstWhere('satuan_id', $this->miRenceng->id);
        $this->assertSame(['Mi Instan Goreng 85 g', 'rencengan', 10, 20, 33000, 3000], [$renceng->nama_barang, $renceng->nama_satuan, $renceng->isi, $renceng->jumlah_stok, $renceng->harga, $renceng->harga_modal]);

        $bayar = $p->pembayaran->sole();
        $this->assertSame(['tunai', 'lunas', $total, 200000], [$bayar->metode, $bayar->status, $bayar->jumlah, $bayar->uang_diterima]);
        $this->assertSame(200000 - $total, session('transaksiBaru')['kembalian']);
    }

    public function test_stok_kurang_menolak_seluruh_transaksi_tanpa_sisa(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar([
            ['varian_id' => $this->mi->id, 'satuan_id' => $this->miPcs->id, 'jumlah' => 2],
            ['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 4],
        ]))->assertSessionHasErrors('item');

        $this->assertSame(0, Penjualan::count());
        $this->assertSame(25, $this->mi->fresh()->stok, 'mi tidak ikut terpotong');
        $this->assertSame(3, $this->gula->fresh()->stok);
        $this->assertSame(0, KartuStok::count());
    }

    public function test_dua_transaksi_berebut_stok_terakhir_hanya_satu_yang_berhasil(): void
    {
        // Berurutan (PHPUnit tidak menjalankan request paralel). Yang paralel ditangani lockForUpdate di StokService.
        $item = [['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 3]];

        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar($item))->assertSessionHasNoErrors();
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar($item))->assertSessionHasErrors('item');

        $this->assertSame(1, Penjualan::count());
        $this->assertSame(0, $this->gula->fresh()->stok);
    }

    public function test_satuan_milik_varian_lain_dan_uang_kurang_ditolak(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar([
            ['varian_id' => $this->gula->id, 'satuan_id' => $this->miRenceng->id, 'jumlah' => 1],
        ]))->assertSessionHasErrors('item.0');

        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar([
            ['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 1],
        ], ['uang_diterima' => '10.000']))->assertSessionHasErrors('uang_diterima');

        $this->assertSame(0, Penjualan::count());
        $this->assertSame(3, $this->gula->fresh()->stok);
    }

    public function test_token_yang_sama_tidak_membuat_transaksi_kedua(): void
    {
        $data = $this->bayar([['varian_id' => $this->mi->id, 'satuan_id' => $this->miPcs->id, 'jumlah' => 1]]);

        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $data)->assertSessionHasNoErrors();
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $data)->assertSessionHasErrors('token_form');

        $this->assertSame(1, Penjualan::count());
        $this->assertSame(24, $this->mi->fresh()->stok);
    }

    public function test_token_dilepas_kalau_gagal_sehingga_bisa_dikirim_ulang(): void
    {
        $data = $this->bayar([['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 1]], ['uang_diterima' => '100']);
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $data)->assertSessionHasErrors('uang_diterima');

        $data['uang_diterima'] = '20.000';
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(1, Penjualan::count());
    }

    public function test_potongan_poin_mengurangi_saldo_dan_aturannya_dijaga(): void
    {
        $member = User::factory()->create(['no_hp' => '081234567890']);
        $member->forceFill(['saldo_poin' => 20])->save();
        $item = [['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 1]]; // Rp17.500

        // Di bawah minimal, melebihi saldo, melebihi total belanja, tanpa member
        foreach ([[5, 'pelanggan_id' => $member->id], [25, 'pelanggan_id' => $member->id], [18, 'pelanggan_id' => $member->id], [10]] as $kasus) {
            $poin = array_shift($kasus);
            $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar($item, ['potongan_poin' => $poin] + $kasus))
                ->assertSessionHasErrors('potongan_poin');
        }
        // Melebihi saldo tapi masih di bawah total belanja (2 × Rp17.500): ditolak saat saldo dikunci di PoinService,
        // dan stok yang sudah dipotong di transaksi yang sama ikut dibatalkan
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar(
            [['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 2]],
            ['pelanggan_id' => $member->id, 'potongan_poin' => 25],
        ))->assertSessionHasErrors(['potongan_poin' => 'Saldo poin tidak cukup (saldo 20, butuh 25).']);
        $this->assertSame(3, $this->gula->fresh()->stok);

        $this->assertSame(0, Penjualan::count());
        $this->assertSame(20, $member->fresh()->saldo_poin);

        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar($item, ['pelanggan_id' => $member->id, 'potongan_poin' => 10]))
            ->assertSessionHasNoErrors();

        $p = Penjualan::sole();
        $this->assertSame([10000, 7500], [$p->potongan_poin, $p->total]);
        $this->assertSame(10, $member->fresh()->saldo_poin);
        $mutasi = MutasiPoin::sole();
        $this->assertSame(['pakai', -10, 10, 10000, $p->id], [$mutasi->jenis, $mutasi->poin, $mutasi->saldo_akhir, $mutasi->nilai_rupiah, $mutasi->penjualan_id]);

        // Struk menampilkan sisa poin SETELAH transaksi ini
        $this->actingAs($this->kasir)->get(route('kasir.struk', $p))->assertOk()->assertSee('Sisa poin: 10')->assertSee('Gula Pasir 1 kg');
    }

    public function test_pelanggan_ditolak_tamu_diarahkan_masuk_owner_boleh(): void
    {
        $this->actingAs(User::factory()->create())->get(route('kasir.pos'))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('kasir.penjualan.store'), [])->assertForbidden();
        $this->actingAs($this->kasir)->get(route('owner.dashboard'))->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())->get(route('kasir.pos'))->assertOk();
        $this->actingAs($this->kasir)->get(route('kasir.pos'))->assertOk()->assertSee('Mi Instan Goreng');

        auth()->logout();
        $this->get(route('kasir.pos'))->assertRedirect(route('login'));
        $this->get(route('kasir.riwayat'))->assertRedirect(route('login'));
    }

    public function test_cari_varian_lewat_barcode_dan_ambil_ulang_lewat_ids(): void
    {
        $this->actingAs($this->kasir)->getJson(route('kasir.varian.cari', ['q' => '8992388101022']))
            ->assertOk()->assertJsonPath('0.id', $this->mi->id)->assertJsonPath('0.persis', true);

        $this->actingAs($this->kasir)->getJson(route('kasir.varian.cari', ['ids' => $this->gula->id.','.$this->mi->id]))
            ->assertOk()->assertJsonCount(2);
    }

    public function test_struk_digital_hanya_lewat_tautan_bertanda_tangan(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar([
            ['varian_id' => $this->gula->id, 'satuan_id' => $this->gulaPcs->id, 'jumlah' => 1],
        ]));
        $p = Penjualan::sole();
        auth()->logout();

        $this->get(URL::temporarySignedRoute('struk.digital', now()->addDays(30), $p))->assertOk()->assertSee($p->no_faktur)->assertSee('Struk Digital');
        $this->get(route('struk.digital', $p))->assertForbidden();                       // tanpa tanda tangan
        $this->get(URL::temporarySignedRoute('struk.digital', now()->addDays(30), $p).'x')->assertForbidden(); // diubah
        $this->get(route('kasir.struk', $p))->assertRedirect(route('login'));            // struk staf butuh login
    }

    public function test_riwayat_hanya_transaksi_hari_ini(): void
    {
        $this->actingAs($this->kasir)->post(route('kasir.penjualan.store'), $this->bayar([
            ['varian_id' => $this->mi->id, 'satuan_id' => $this->miPcs->id, 'jumlah' => 1],
        ]));
        $hariIni = Penjualan::sole();
        $kemarin = Penjualan::create([
            'no_faktur' => 'SH-20000101-0001', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => 'selesai',
            'kasir_id' => $this->kasir->id, 'subtotal' => 1000, 'total' => 1000, 'selesai_pada' => now()->subDay(),
        ]);

        $this->actingAs($this->kasir)->get(route('kasir.riwayat'))
            ->assertOk()->assertSee($hariIni->no_faktur)->assertDontSee($kemarin->no_faktur);
    }

    public function test_modal_bayar_menampilkan_gambar_qris_dari_pengaturan_kalau_ada(): void
    {
        $this->actingAs($this->kasir)->get(route('kasir.pos'))->assertOk()->assertDontSee('alt="QRIS toko"', false);

        Pengaturan::simpan(['gambar_qris' => 'qris/abc123.png']);
        $this->actingAs($this->kasir)->get(route('kasir.pos'))->assertOk()
            ->assertSee('alt="QRIS toko"', false)->assertSee('storage/qris/abc123.png');
    }
}
