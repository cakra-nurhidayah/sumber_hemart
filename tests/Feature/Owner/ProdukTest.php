<?php

namespace Tests\Feature\Owner;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProdukTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->owner()->create();
        $this->kategori = Kategori::create(['nama' => 'Sembako', 'slug' => 'sembako']);
    }

    private function dataProduk(array $timpa = []): array
    {
        return array_replace_recursive([
            'nama' => 'Minyak Goreng Tropical',
            'merek' => 'Tropical',
            'kategori_id' => $this->kategori->id,
            'varian' => [
                [
                    'ukuran' => '1000 ml', 'sku' => '', 'stok_minimum' => '5', 'berat_gram' => '1020',
                    'satuan' => [
                        ['utama' => 1, 'nama' => 'eceran', 'isi' => 1, 'harga' => '18.500', 'barcode' => '8992753101201'],
                        ['utama' => 0, 'nama' => 'dus', 'isi' => 12, 'harga' => '216.000', 'barcode' => ''],
                    ],
                ],
            ],
        ], $timpa);
    }

    public function test_tambah_produk_menyimpan_varian_satuan_barcode_dan_sku_otomatis(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner)
            ->post(route('owner.produk.store'), $this->dataProduk(['foto' => UploadedFile::fake()->createWithContent('foto asli.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='))]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $produk = Produk::with('varian.satuan.barcode')->firstOrFail();
        $varian = $produk->varian->first();

        $this->assertSame('SH-SEM-0001', $varian->sku);
        $this->assertSame(0, $varian->stok, 'stok awal 0, diisi lewat barang masuk/opname');
        $this->assertSame([18500, 216000], $varian->satuan->sortBy('isi')->pluck('harga')->values()->all());
        $this->assertSame('8992753101201', $varian->satuan->firstWhere('utama', true)->barcode->first()->kode);
        $this->assertStringNotContainsString('foto asli', $produk->foto, 'nama file acak');
        Storage::disk('public')->assertExists($produk->foto);
    }

    public function test_barcode_yang_sudah_dipakai_ditolak(): void
    {
        $this->actingAs($this->owner)->post(route('owner.produk.store'), $this->dataProduk());

        $this->actingAs($this->owner)
            ->post(route('owner.produk.store'), $this->dataProduk(['nama' => 'Produk Lain']))
            ->assertSessionHasErrors('varian.0.satuan.0.barcode');

        $this->assertSame(1, Produk::count());
    }

    public function test_varian_tanpa_satuan_utama_berisi_satu_ditolak(): void
    {
        $data = $this->dataProduk();
        $data['varian'][0]['satuan'][0]['nama'] = 'rencengan';
        $data['varian'][0]['satuan'][0]['isi'] = 10;

        $this->actingAs($this->owner)->post(route('owner.produk.store'), $data)->assertSessionHasErrors('varian.0.satuan');
    }

    public function test_edit_mengubah_harga_tanpa_menyentuh_stok_dan_menolak_id_varian_produk_lain(): void
    {
        $this->actingAs($this->owner)->post(route('owner.produk.store'), $this->dataProduk());
        $this->actingAs($this->owner)->post(route('owner.produk.store'), $this->dataProduk([
            'nama' => 'Gula', 'varian' => [['satuan' => [['barcode' => '111'], ['barcode' => '']]]],
        ]));
        [$minyak, $gula] = Produk::with('varian.satuan')->orderBy('id')->get();
        $varian = $minyak->varian->first();
        $varian->forceFill(['stok' => 40])->save();

        $data = $this->dataProduk(['aktif' => 1]);
        $data['varian'][0]['id'] = $varian->id;
        $data['varian'][0]['sku'] = $varian->sku;
        $data['varian'][0]['stok'] = 999; // diabaikan
        foreach ($varian->satuan->sortByDesc('utama')->values() as $i => $s) {
            $data['varian'][0]['satuan'][$i]['id'] = $s->id;
        }
        $data['varian'][0]['satuan'][0]['harga'] = '19.000';

        $this->actingAs($this->owner)->put(route('owner.produk.update', $minyak), $data)->assertSessionHasNoErrors();
        $varian->refresh();
        $this->assertSame(40, $varian->stok);
        $this->assertSame(19000, $varian->satuan()->where('utama', true)->value('harga'));

        // Ubah id varian ke milik produk lain → ditolak
        $data['varian'][0]['id'] = $gula->varian->first()->id;
        $this->actingAs($this->owner)->put(route('owner.produk.update', $minyak), $data)->assertSessionHasErrors('varian.0.id');
    }

    public function test_cari_produk_lewat_barcode(): void
    {
        $this->actingAs($this->owner)->post(route('owner.produk.store'), $this->dataProduk());
        $this->actingAs($this->owner)->post(route('owner.produk.store'), $this->dataProduk(['nama' => 'Gula Pasir', 'varian' => [['satuan' => [['barcode' => '222']]]]]));

        $this->actingAs($this->owner)->get(route('owner.produk', ['q' => '8992753101201']))
            ->assertOk()
            ->assertViewHas('varian', fn (array $v) => count($v) === 1 && $v[0]['produk']['nama'] === 'Minyak Goreng Tropical');
    }

    public function test_halaman_tambah_dan_edit_bisa_dibuka(): void
    {
        $this->actingAs($this->owner)->post(route('owner.produk.store'), $this->dataProduk());

        $this->actingAs($this->owner)->get(route('owner.produk.tambah'))->assertOk()->assertSee('Sembako');
        $this->actingAs($this->owner)->get(route('owner.produk.edit', Produk::first()))->assertOk()->assertSee('SH-SEM-0001');
    }
}
