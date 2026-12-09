<?php

namespace Tests\Feature\Owner;

use App\Exceptions\StokTidakCukupException;
use App\Models\BarangMasuk;
use App\Models\KartuStok;
use App\Models\Kategori;
use App\Models\Opname;
use App\Models\Pemasok;
use App\Models\Produk;
use App\Models\User;
use App\Models\Varian;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StokTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Varian $minyak;

    private Varian $gula;

    private Pemasok $pemasok;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->owner()->create();
        $kategori = Kategori::create(['nama' => 'Sembako', 'slug' => 'sembako']);
        $this->minyak = $this->buatVarian($kategori, 'Minyak Goreng', 'SH-SEM-0001', 10);
        $this->gula = $this->buatVarian($kategori, 'Gula Pasir', 'SH-SEM-0002', 3);
        $this->pemasok = Pemasok::create(['nama' => 'CV Jaya', 'kontak' => 'Bu Dewi']);
    }

    private function buatVarian(Kategori $k, string $nama, string $sku, int $stok): Varian
    {
        $produk = Produk::create(['kategori_id' => $k->id, 'nama' => $nama]);
        $v = Varian::create(['produk_id' => $produk->id, 'sku' => $sku, 'ukuran' => '1 kg']);
        $v->forceFill(['stok' => $stok, 'harga_beli' => 10000])->save();
        $v->satuan()->create(['nama' => 'eceran', 'isi' => 1, 'harga' => 12000, 'utama' => true]);

        return $v;
    }

    public function test_service_menolak_seluruh_perubahan_kalau_satu_varian_minus(): void
    {
        try {
            app(StokService::class)->ubah([$this->minyak->id => -2, $this->gula->id => -5], 'rusak', $this->owner->id);
            $this->fail('Harusnya ditolak');
        } catch (StokTidakCukupException $e) {
            $this->assertStringContainsString('Gula Pasir 1 kg (stok 3, butuh 5)', $e->getMessage());
        }

        $this->assertSame(10, $this->minyak->fresh()->stok, 'minyak tidak ikut berkurang');
        $this->assertSame(0, KartuStok::count());
    }

    public function test_barang_masuk_menambah_stok_harga_beli_kartu_stok_dan_tahan_submit_ganda(): void
    {
        $data = [
            'token_form' => (string) Str::uuid(),
            'pemasok_id' => $this->pemasok->id,
            'tanggal' => today()->toDateString(),
            'detail' => [['varian_id' => $this->minyak->id, 'jumlah' => 24, 'harga_beli' => '16.500']],
        ];

        $this->actingAs($this->owner)->post(route('owner.barang-masuk.store'), $data)->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post(route('owner.barang-masuk.store'), $data)->assertSessionHasErrors('token_form');

        $this->minyak->refresh();
        $this->assertSame(34, $this->minyak->stok);
        $this->assertSame(16500, $this->minyak->harga_beli);
        $this->assertSame(1, BarangMasuk::count());
        $kartu = KartuStok::sole();
        $this->assertSame(['masuk', 24, 10, 34, 'barang_masuk'], [$kartu->jenis, $kartu->perubahan, $kartu->stok_sebelum, $kartu->stok_sesudah, $kartu->ref_tipe]);
    }

    public function test_stok_keluar_ditolak_kalau_stok_kurang_dan_retur_wajib_supplier(): void
    {
        $kirim = fn (array $timpa) => $this->actingAs($this->owner)->from(route('owner.stok-keluar'))->post(route('owner.stok-keluar.store'), $timpa + [
            'token_form' => (string) Str::uuid(),
            'jenis' => 'rusak',
            'tanggal' => today()->toDateString(),
            'alasan' => 'Kemasan sobek',
            'detail' => [['varian_id' => $this->minyak->id, 'jumlah' => 2], ['varian_id' => $this->gula->id, 'jumlah' => 4]],
        ]);

        $kirim([])->assertSessionHasErrors('detail');
        $this->assertSame([10, 3], [$this->minyak->fresh()->stok, $this->gula->fresh()->stok]);

        $kirim(['jenis' => 'retur'])->assertSessionHasErrors('pemasok_id');

        $kirim(['detail' => [['varian_id' => $this->gula->id, 'jumlah' => 3]]])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->gula->fresh()->stok);
        $this->assertDatabaseHas('stok_keluar_detail', ['varian_id' => $this->gula->id, 'jumlah' => 3, 'harga_beli' => 10000]);
        $this->assertDatabaseHas('kartu_stok', ['varian_id' => $this->gula->id, 'jenis' => 'rusak', 'perubahan' => -3, 'stok_sesudah' => 0]);
    }

    public function test_opname_menerapkan_selisih_bukan_menimpa_stok(): void
    {
        $this->actingAs($this->owner)->post(route('owner.opname.store'), ['cakupan' => 'semua'])->assertSessionHasNoErrors();
        $opname = Opname::sole();
        $detailMinyak = $opname->detail()->where('varian_id', $this->minyak->id)->sole();
        $this->assertSame(10, $detailMinyak->stok_sistem);

        // Kasir menjual 4 minyak selama opname berjalan
        app(StokService::class)->ubah([$this->minyak->id => -4], 'jual', null);

        // Fisik dihitung 9 (hilang 1 dari snapshot 10). Kirim lewat detail_json seperti JS.
        $json = json_encode([$detailMinyak->id => ['stok_fisik' => '9', 'alasan' => null]]);
        $this->actingAs($this->owner)->put(route('owner.opname.update', $opname), ['aksi' => 'setujui', 'detail_json' => $json])
            ->assertSessionHasErrors('detail'); // alasan wajib untuk selisih
        $this->assertSame(9, $detailMinyak->fresh()->stok_fisik, 'draf tetap tersimpan walau persetujuan ditolak');

        $json = json_encode([$detailMinyak->id => ['stok_fisik' => '9', 'alasan' => 'Hilang 1']]);
        $this->actingAs($this->owner)->put(route('owner.opname.update', $opname), ['aksi' => 'setujui', 'detail_json' => $json])
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $this->minyak->fresh()->stok, '10 − 4 terjual − 1 hilang = 5 (bukan 9)');
        $this->assertSame(3, $this->gula->fresh()->stok, 'yang tidak dihitung tidak diubah');
        $this->assertSame('disetujui', $opname->fresh()->status);

        // Setujui kedua kali ditolak
        $this->actingAs($this->owner)->put(route('owner.opname.update', $opname), ['aksi' => 'setujui', 'detail_json' => $json])
            ->assertSessionHasErrors('detail');
        $this->assertSame(5, $this->minyak->fresh()->stok);
    }

    public function test_opname_menolak_id_detail_dari_sesi_lain(): void
    {
        $this->actingAs($this->owner)->post(route('owner.opname.store'), ['cakupan' => 'semua']);
        $lama = Opname::sole();
        $idLama = $lama->detail()->value('id');
        $this->actingAs($this->owner)->post(route('owner.opname.batal', $lama));
        $this->actingAs($this->owner)->post(route('owner.opname.store'), ['cakupan' => 'semua']);
        $baru = Opname::where('status', 'draf')->sole();

        $this->actingAs($this->owner)
            ->put(route('owner.opname.update', $baru), ['aksi' => 'draf', 'detail_json' => json_encode([$idLama => ['stok_fisik' => '1']])])
            ->assertStatus(422);
    }

    public function test_hanya_satu_sesi_opname_draf(): void
    {
        $this->actingAs($this->owner)->post(route('owner.opname.store'), ['cakupan' => 'semua']);
        $this->actingAs($this->owner)->post(route('owner.opname.store'), ['cakupan' => 'semua'])->assertSessionHasErrors('cakupan');
        $this->assertSame(1, Opname::count());
    }

    public function test_supplier_dengan_riwayat_tidak_bisa_dihapus_dan_no_hp_dinormalisasi(): void
    {
        $this->actingAs($this->owner)->post(route('owner.supplier.store'), [
            'nama' => 'MAYORA', 'kontak' => 'Pak Asep', 'no_hp' => '(+62)812-3456-7890', 'cara_bayar' => 'tempo',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pemasok', ['nama' => 'MAYORA', 'no_hp' => '081234567890', 'cara_bayar' => 'tempo']);

        BarangMasuk::create(['pemasok_id' => $this->pemasok->id, 'dibuat_oleh' => $this->owner->id, 'tanggal' => today()]);
        $this->actingAs($this->owner)->delete(route('owner.supplier.destroy', $this->pemasok))->assertSessionHasErrors('pemasok');
        $this->assertModelExists($this->pemasok);
    }

    public function test_cari_varian_json_mengutamakan_barcode_persis(): void
    {
        $this->minyak->satuan()->first()->barcode()->create(['kode' => '8992753101201']);

        $this->actingAs($this->owner)->getJson(route('owner.varian.cari', ['q' => '8992753101201']))
            ->assertOk()->assertJsonPath('0.id', $this->minyak->id)->assertJsonPath('0.persis', true)->assertJsonPath('0.stok', 10);
    }

    public function test_halaman_stok_bisa_dibuka(): void
    {
        foreach (['owner.barang-masuk', 'owner.stok-keluar', 'owner.opname', 'owner.supplier'] as $route) {
            $this->actingAs($this->owner)->get(route($route))->assertOk();
        }
    }
}
