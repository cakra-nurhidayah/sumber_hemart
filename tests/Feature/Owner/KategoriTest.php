<?php

namespace Tests\Feature\Owner;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->owner()->create();
    }

    public function test_tambah_edit_dan_hapus_kategori_kosong(): void
    {
        $this->actingAs($this->owner)
            ->post(route('owner.kategori.store'), ['nama' => '  Perlengkapan   Bayi ', 'ikon' => 'child_care'])
            ->assertRedirect(route('owner.kategori'))
            ->assertSessionHasNoErrors();

        $kategori = Kategori::sole();
        $this->assertSame('Perlengkapan Bayi', $kategori->nama);
        $this->assertSame('perlengkapan-bayi', $kategori->slug);
        $this->assertSame('child_care', $kategori->ikon);

        $this->actingAs($this->owner)->get(route('owner.kategori'))->assertOk()->assertSee('Perlengkapan Bayi');

        // Ganti nama → slug ikut berubah; ikon boleh dikosongkan
        $this->actingAs($this->owner)
            ->put(route('owner.kategori.update', $kategori), ['nama' => 'Bayi & Anak', 'ikon' => ''])
            ->assertSessionHasNoErrors();
        $kategori->refresh();
        $this->assertSame('bayi-anak', $kategori->slug);
        $this->assertNull($kategori->ikon);

        $this->actingAs($this->owner)->delete(route('owner.kategori.destroy', $kategori))->assertRedirect(route('owner.kategori'));
        $this->assertModelMissing($kategori);
    }

    public function test_nama_yang_slugnya_sama_ditolak_tapi_edit_diri_sendiri_boleh(): void
    {
        $mi = Kategori::create(['nama' => 'Mi & Pasta', 'slug' => 'mi-pasta']);

        $this->actingAs($this->owner)->post(route('owner.kategori.store'), ['nama' => 'mi pasta'])->assertSessionHasErrors('slug');
        $this->actingAs($this->owner)->post(route('owner.kategori.store'), ['nama' => '&&&'])->assertSessionHasErrors('slug');
        $this->actingAs($this->owner)->post(route('owner.kategori.store'), ['nama' => ''])->assertSessionHasErrors('nama');
        $this->assertSame(1, Kategori::count());

        // Simpan ulang tanpa ganti nama tidak bentrok dengan dirinya sendiri
        $this->actingAs($this->owner)
            ->put(route('owner.kategori.update', $mi), ['nama' => 'Mi & Pasta', 'ikon' => 'ramen_dining'])
            ->assertSessionHasNoErrors();
        $this->assertSame('ramen_dining', $mi->fresh()->ikon);
    }

    public function test_ikon_di_luar_daftar_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->post(route('owner.kategori.store'), ['nama' => 'Minuman', 'ikon' => '"><script>alert(1)</script>'])
            ->assertSessionHasErrors('ikon');
        $this->assertSame(0, Kategori::count());
    }

    public function test_kategori_yang_masih_punya_produk_tidak_bisa_dihapus(): void
    {
        $kategori = Kategori::create(['nama' => 'Sembako', 'slug' => 'sembako']);
        $produk = Produk::create(['kategori_id' => $kategori->id, 'nama' => 'Beras Pandan Wangi', 'aktif' => true]);

        $this->actingAs($this->owner)->delete(route('owner.kategori.destroy', $kategori))->assertSessionHasErrors('kategori');

        $this->assertModelExists($kategori);
        $this->assertSame($kategori->id, $produk->fresh()->kategori_id);
    }

    public function test_kasir_dan_tamu_tidak_bisa_mengelola_kategori(): void
    {
        $kategori = Kategori::create(['nama' => 'Rokok', 'slug' => 'rokok']);
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(route('owner.kategori'))->assertForbidden();
        $this->actingAs($kasir)->post(route('owner.kategori.store'), ['nama' => 'Baru'])->assertForbidden();
        $this->actingAs($kasir)->delete(route('owner.kategori.destroy', $kategori))->assertForbidden();
        $this->assertModelExists($kategori);
        $this->assertSame(1, Kategori::count());

        auth()->logout();
        $this->get(route('owner.kategori'))->assertRedirect(route('login'));
    }
}
