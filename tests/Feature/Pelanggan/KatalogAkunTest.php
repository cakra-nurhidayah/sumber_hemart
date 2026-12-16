<?php

namespace Tests\Feature\Pelanggan;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogAkunTest extends TestCase
{
    use DataToko, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanToko();
    }

    public function test_beranda_katalog_dan_detail_produk_publik(): void
    {
        $this->get(route('pelanggan.beranda'))->assertOk()->assertSee('Minyak Goreng');
        $this->get(route('pelanggan.produk', ['q' => 'bimoli']))->assertOk()->assertSee('Minyak Goreng')->assertSee('1 produk');
        $this->get(route('pelanggan.produk', ['q' => 'tidak ada']))->assertOk()->assertSee('Tidak ada produk');
        $this->get(route('pelanggan.produk.detail', $this->minyak->produk_id))->assertOk()->assertSee('Dus isi 12');

        $this->minyak->produk->update(['aktif' => false]);
        $this->get(route('pelanggan.produk.detail', $this->minyak->produk_id))->assertNotFound();
        $this->get(route('pelanggan.produk'))->assertOk()->assertDontSee('Minyak Goreng');
    }

    public function test_kartu_produk_langsung_keranjang_hanya_kalau_satu_ukuran_dan_satuan(): void
    {
        $input = 'name="satuan_id" value="'.$this->minyakPcs->id.'"';
        // Eceran + dus → pelanggan harus memilih satuan di detail
        $this->get(route('pelanggan.beranda'))->assertOk()->assertSee('Pilih Satuan')->assertDontSee($input, false);

        $this->minyakDus->delete();
        $this->get(route('pelanggan.beranda'))->assertOk()->assertSee($input, false)->assertDontSee('Pilih Satuan');

        $this->minyak->forceFill(['stok' => 0])->save();
        $this->get(route('pelanggan.beranda'))->assertOk()->assertSee('Stok Habis')->assertDontSee($input, false);
    }

    public function test_keranjang_tamu_cek_stok_lintas_satuan_dan_harga_tidak_dari_klien(): void
    {
        $this->post(route('pelanggan.keranjang.store'), ['satuan_id' => $this->minyakDus->id, 'jumlah' => 2, 'harga' => 1])->assertSessionHasNoErrors();
        // 2 dus = 24 pcs, sisa 6 pcs → 7 pcs ditolak
        $this->post(route('pelanggan.keranjang.store'), ['satuan_id' => $this->minyakPcs->id, 'jumlah' => 7])->assertSessionHasErrors('jumlah');
        $this->post(route('pelanggan.keranjang.store'), ['satuan_id' => $this->minyakPcs->id, 'jumlah' => 6])->assertSessionHasNoErrors();
        $this->assertSame([$this->minyakDus->id => 2, $this->minyakPcs->id => 6], session('keranjang'));

        $this->minyak->produk->forceFill(['foto' => 'produk/minyak.jpg'])->save();
        $this->get(route('pelanggan.keranjang'))->assertOk()->assertSee('Rp 216.000')->assertSee('/storage/produk/minyak.jpg', false);
        $this->patchJson(route('pelanggan.keranjang.update', $this->minyakPcs->id), ['jumlah' => 3])->assertOk()->assertJson(['jumlah_baris' => 2]);
        $this->deleteJson(route('pelanggan.keranjang.destroy', $this->minyakDus->id))->assertOk()->assertJson(['jumlah_baris' => 1]);
        $this->assertSame([$this->minyakPcs->id => 3], session('keranjang'));
    }

    public function test_daftar_akun_pelanggan(): void
    {
        $this->post(route('register'), ['nama' => 'Budi', 'no_hp' => '+62 812-1111-2222', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'peran' => 'owner'])
            ->assertRedirect(route('pelanggan.beranda'));
        $budi = User::where('no_hp', '081211112222')->sole();
        $this->assertSame('pelanggan', $budi->peran);
        $this->assertAuthenticatedAs($budi);

        auth()->logout();
        // Nomor member walk-in (tanpa password) tidak bisa diambil alih lewat form daftar
        $walkIn = User::factory()->create(['no_hp' => '081233334444', 'password' => null]);
        $this->post(route('register'), ['nama' => 'Orang Lain', 'no_hp' => '081233334444', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors('no_hp');
        $this->assertNull($walkIn->fresh()->password);
    }

    public function test_alamat_hanya_milik_sendiri_dan_aturan_utama(): void
    {
        $data = ['label' => 'Kantor', 'nama_penerima' => 'Siti', 'no_hp_penerima' => '0812 3456 7890', 'alamat_lengkap' => 'Jl. Raya Kalijati No. 40, Subang', 'lat' => -6.56, 'lng' => 107.77];
        $this->actingAs($this->pelanggan)->post(route('pelanggan.alamat.store'), $data + ['kembali' => 'checkout'])->assertRedirect(route('pelanggan.checkout'));
        $kantor = $this->pelanggan->alamat()->where('label', 'Kantor')->sole();
        $this->assertSame('081234567890', $kantor->no_hp_penerima);

        $this->actingAs($this->pelanggan)->post(route('pelanggan.alamat.store'), $data + ['kembali' => 'https://jahat.example'])->assertSessionHasErrors('kembali');

        // Alamat utama tidak bisa dihapus; pindah utama lalu hapus yang lama
        $this->actingAs($this->pelanggan)->delete(route('pelanggan.alamat.destroy', $this->alamatDekat->id))->assertSessionHasErrors('alamat');
        $this->actingAs($this->pelanggan)->patch(route('pelanggan.alamat.utama', $kantor->id));
        $this->assertTrue($kantor->fresh()->utama);
        $this->assertFalse($this->alamatDekat->fresh()->utama);

        // Orang lain → 404
        $lain = User::factory()->create();
        $this->actingAs($lain)->put(route('pelanggan.alamat.update', $kantor->id), $data)->assertNotFound();
        $this->actingAs($lain)->delete(route('pelanggan.alamat.destroy', $kantor->id))->assertNotFound();
        $this->actingAs($this->pelanggan)->get(route('pelanggan.akun'))->assertOk()->assertSee('Jl. Raya Kalijati');
    }
}
