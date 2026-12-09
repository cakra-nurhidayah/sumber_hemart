<?php

namespace Tests\Feature\Owner;

use App\Models\Barcode;
use App\Models\Produk;
use App\Models\User;
use App\Models\Varian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImporProdukTest extends TestCase
{
    use RefreshDatabase;

    public function test_impor_csv_titik_koma_dengan_bom_menggabung_varian_dan_melewati_baris_bermasalah(): void
    {
        $owner = User::factory()->owner()->create();
        $csv = "\xEF\xBB\xBF".implode("\n", [
            'nama_produk;merek;kategori;ukuran;sku;satuan;isi;harga;harga_beli;barcode;berat_gram;stok_minimum',
            'Minyak Goreng;Tropical;Bahan Masak;1000 ml;;eceran;1;18.500;16900;111;1020;8',
            'Minyak Goreng;Tropical;Bahan Masak;1000 ml;;dus;12;216000;;;;',
            'Minyak Goreng;Tropical;Bahan Masak;2000 ml;;eceran;1;36000;;222;;',
            'Gula;;Sembako;1 kg;;eceran;1;abc;;;;',          // harga bukan angka
            'Teh;;Minuman;350 ml;;eceran;1;4500;;111;;',      // barcode dobel di file
            '',
        ]);
        $file = UploadedFile::fake()->createWithContent('katalog.csv', $csv);

        $this->actingAs($owner)->post(route('owner.produk.impor.pratinjau'), ['file_csv' => $file])
            ->assertRedirect(route('owner.produk.impor', ['langkah' => 'pratinjau']));

        $this->actingAs($owner)->get(route('owner.produk.impor', ['langkah' => 'pratinjau']))
            ->assertOk()
            ->assertViewHas('ringkasan', fn ($r) => $r['total'] === 5 && $r['valid'] === 3 && $r['bermasalah'] === 2)
            ->assertSee('Harga bukan angka')->assertSee('Barcode duplikat');

        $this->actingAs($owner)->post(route('owner.produk.impor.simpan'))
            ->assertRedirect(route('owner.produk.impor', ['langkah' => 'hasil']));

        $this->assertSame(1, Produk::count());
        $this->assertSame(2, Varian::count());
        $liter = Varian::where('ukuran', '1000 ml')->with('satuan')->first();
        $this->assertSame(16900, $liter->harga_beli);
        $this->assertSame(0, $liter->stok);
        $this->assertSame(['dus' => 12, 'eceran' => 1], $liter->satuan->pluck('isi', 'nama')->sortKeys()->all());
        $this->assertSame(2, Barcode::count());

        // Token sekali pakai: kirim ulang tidak mengimpor dua kali
        $this->actingAs($owner)->post(route('owner.produk.impor.simpan'));
        $this->assertSame(2, Varian::count());
    }

    public function test_header_salah_ditolak(): void
    {
        $owner = User::factory()->owner()->create();
        $file = UploadedFile::fake()->createWithContent('salah.csv', "nama,harga\nGula,1000\n");

        $this->actingAs($owner)->from(route('owner.produk.impor'))
            ->post(route('owner.produk.impor.pratinjau'), ['file_csv' => $file])
            ->assertSessionHasErrors('file_csv');
    }

    public function test_template_bisa_diunduh(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.produk.impor.template'))
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
