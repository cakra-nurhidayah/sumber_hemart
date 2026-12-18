<?php

namespace Tests\Feature\Owner;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\User;
use App\Models\Varian;
use App\Support\BacaCsv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HargaMassalTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Satuan $eceran;

    private Satuan $dus;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->owner = User::factory()->owner()->create();
        $k = Kategori::create(['nama' => 'Sembako', 'slug' => 'sembako']);
        $p = Produk::create(['kategori_id' => $k->id, 'nama' => 'Minyak Goreng', 'aktif' => true]);
        $v = Varian::create(['produk_id' => $p->id, 'sku' => 'SH-SMB-0001', 'ukuran' => '1000 ml', 'aktif' => true]);
        $v->forceFill(['harga_beli' => 16000, 'stok' => 7])->save();
        $this->eceran = $v->satuan()->create(['nama' => 'eceran', 'isi' => 1, 'harga' => 18500, 'utama' => true, 'aktif' => true]);
        $this->dus = $v->satuan()->create(['nama' => 'dus', 'isi' => 12, 'harga' => 216000, 'utama' => false, 'aktif' => true]);
    }

    private function unggah(array $baris)
    {
        $file = UploadedFile::fake()->createWithContent('harga.csv', implode("\n", $baris));

        return $this->actingAs($this->owner)->post(route('owner.produk.harga.pratinjau'), ['file_csv' => $file]);
    }

    public function test_unduh_ubah_unggah_pratinjau_lalu_simpan(): void
    {
        $csv = $this->actingAs($this->owner)->get(route('owner.produk.harga.unduh'))->assertOk()->getContent();
        $this->assertStringContainsString('SH-SMB-0001;"Minyak Goreng";"1000 ml";eceran;1;18500', $csv);

        // File hasil unduhan langsung bisa diunggah lagi (dengan BOM), hanya harga eceran yang diubah
        $this->unggah([str_replace('eceran;1;18500', 'eceran;1;19.000', $csv)])->assertRedirect(route('owner.produk.harga', ['langkah' => 'pratinjau']));
        $this->get(route('owner.produk.harga', ['langkah' => 'pratinjau']))->assertOk()
            ->assertViewHas('ringkasan', fn ($r) => [$r['berubah'], $r['tetap'], $r['bermasalah'], $r['peringatan']] === [1, 1, 0, 0])
            ->assertSee('Rp 18.500')->assertSee('Rp 19.000');
        $this->assertSame(18500, $this->eceran->fresh()->harga, 'pratinjau tidak menyimpan');

        $this->post(route('owner.produk.harga.simpan'))->assertRedirect(route('owner.produk.harga', ['langkah' => 'hasil']));
        $this->assertSame([19000, 216000], [$this->eceran->fresh()->harga, $this->dus->fresh()->harga]);
        $this->assertSame([7, 16000], [$this->eceran->varian->fresh()->stok, $this->eceran->varian->fresh()->harga_beli], 'stok & harga beli tidak tersentuh');
        $this->get(route('owner.produk.harga', ['langkah' => 'hasil']))->assertOk()->assertSee('1 harga diperbarui');
        $this->post(route('owner.produk.harga.simpan'))->assertSessionHasErrors('file_csv'); // sekali pakai
    }

    public function test_baris_bermasalah_dilewati_dan_harga_janggal_diberi_peringatan(): void
    {
        $this->unggah([
            'sku;satuan;harga',
            'sh-smb-0001;Eceran;1900',    // kurang satu nol
            'SH-SMB-0001;eceran;19000',   // dobel
            'SH-SMB-0001;rencengan;5000', // satuan tidak ada
            'SH-XXX-9999;eceran;5000',
            'SH-SMB-0001;dus;abc',
        ]);
        $this->get(route('owner.produk.harga', ['langkah' => 'pratinjau']))->assertOk()
            ->assertViewHas('ringkasan', fn ($r) => [$r['berubah'], $r['bermasalah'], $r['peringatan']] === [1, 4, 1])
            ->assertSee('Berubah -90%, cek lagi')->assertSee('sudah ada di baris 2')->assertSee('SKU + satuan tidak ditemukan')->assertSee('Harga bukan angka yang jelas');

        $this->unggah(['sku;satuan;harga', 'SH-SMB-0001;dus;190000']);
        $this->get(route('owner.produk.harga', ['langkah' => 'pratinjau']))->assertSee('Di bawah harga beli (Rp 192.000)');

        $this->unggah(['sku;harga', 'SH-SMB-0001;19000'])->assertSessionHasErrors('file_csv');
    }

    public function test_harga_yang_diubah_di_halaman_lain_sejak_pratinjau_tidak_ditimpa(): void
    {
        $this->unggah(['sku;satuan;harga', 'SH-SMB-0001;eceran;19000', 'SH-SMB-0001;dus;220000']);
        $this->eceran->update(['harga' => 20000]);

        $this->post(route('owner.produk.harga.simpan'));
        $this->assertSame([20000, 220000], [$this->eceran->fresh()->harga, $this->dus->fresh()->harga]);
        $this->get(route('owner.produk.harga', ['langkah' => 'hasil']))->assertSee('1 harga diperbarui')->assertSee('Minyak Goreng 1000 ml (eceran)');
    }

    public function test_hanya_owner(): void
    {
        $kasir = User::factory()->kasir()->create();
        foreach (['owner.produk.harga', 'owner.produk.harga.unduh'] as $r) {
            $this->actingAs($kasir)->get(route($r))->assertForbidden();
        }
        $this->actingAs($kasir)->post(route('owner.produk.harga.simpan'))->assertForbidden();
    }

    public function test_angka_csv_tidak_ditebak(): void
    {
        foreach (['18500', '18.500', '18,500', 'Rp 18.500', '18500,00', '18500.00', '18.500,00', ' 18 500 '] as $teks) {
            $this->assertSame(18500, BacaCsv::angka($teks), $teks);
        }
        $this->assertSame(18000, BacaCsv::angka('18,000'));
        foreach (['18.50', '1.5', 'abc', '-500', '1.85E+04'] as $teks) {
            $this->assertFalse(BacaCsv::angka($teks), $teks);
        }
        $this->assertNull(BacaCsv::angka(null));
    }
}
