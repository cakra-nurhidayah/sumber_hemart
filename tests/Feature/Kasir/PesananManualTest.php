<?php

namespace Tests\Feature\Kasir;

use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\User;
use App\Support\TokenForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Pelanggan\DataToko;
use Tests\TestCase;

/** Pesanan dari WA/telepon yang dicatat kasir (F8). */
class PesananManualTest extends TestCase
{
    use DataToko, RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanToko();
        $this->kasir = User::factory()->kasir()->create();
    }

    private function catat(array $timpa = [], int $jumlah = 3)
    {
        return $this->actingAs($this->kasir)->post(route('kasir.pesanan.store'), $timpa + [
            'token_form' => TokenForm::buat(),
            'item' => [['varian_id' => $this->minyak->id, 'satuan_id' => $this->minyakPcs->id, 'jumlah' => $jumlah, 'harga' => 1]],
            'nama_penerima' => 'Bu Rina', 'no_hp_penerima' => '+62 812-1111-2222',
            'pengambilan' => 'ambil', 'metode' => 'cod',
        ]);
    }

    private function antar(array $timpa = []): array
    {
        return $timpa + ['pengambilan' => 'antar', 'alamat_antar' => 'Jl. Pagaden No. 12, Subang'];
    }

    private function terakhir(): Penjualan
    {
        return Penjualan::latest('id')->firstOrFail();
    }

    public function test_cod_ambil_tanpa_member_masuk_antrean_dan_memotong_stok(): void
    {
        $this->travelTo(today()->setTime(20, 30)); // lewat jam pesan online: kasir tetap boleh mencatat
        $this->actingAs($this->kasir)->get(route('kasir.pesanan.tambah'))->assertOk()->assertSee('value="qris"', false)->assertDontSee('value="transfer"', false);
        $this->catat()->assertSessionHasNoErrors();

        $p = Penjualan::with('pembayaran', 'riwayatStatus')->sole();
        $this->assertSame(['manual', 'ambil', 'baru', null, $this->kasir->id], [$p->kanal, $p->pengambilan, $p->status, $p->pelanggan_id, $p->kasir_id]);
        $this->assertSame(['Bu Rina', '081211112222', 3 * 18500, 0], [$p->nama_penerima, $p->no_hp_penerima, $p->total, $p->ongkir]);
        $this->assertSame(27, $this->minyak->fresh()->stok);
        $this->assertSame('Dicatat kasir dari WA/telepon', $p->riwayatStatus->sole()->catatan);

        $this->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee('WA/Telepon')->assertSee('Mulai Siapkan');
        foreach (['disiapkan', 'siap_diambil', 'selesai'] as $ke) {
            $this->patch(route('kasir.pesanan.status', $p), ['ke_status' => $ke])->assertSessionHasNoErrors();
        }
        $this->assertSame('selesai', $p->fresh()->status);
    }

    public function test_ongkir_dengan_pin_otomatis_dan_tanpa_pin_diisi_kasir(): void
    {
        $pin = ['lat' => -6.5718, 'lng' => 107.7679556]; // ±2 km

        $this->catat($this->antar($pin))->assertSessionHasNoErrors();
        $this->assertSame([10000, null], [$this->terakhir()->ongkir, $this->terakhir()->alasan_ongkir]);

        // Beda dari hitungan otomatis: alasan opsional
        $this->catat($this->antar($pin + ['ongkir' => '12.000']))->assertSessionHasNoErrors();
        $this->assertSame([12000, null], [$this->terakhir()->ongkir, $this->terakhir()->alasan_ongkir]);
        $this->catat($this->antar($pin + ['ongkir' => '15.000', 'alasan_ongkir' => 'Jalan memutar']))->assertSessionHasNoErrors();
        $this->assertSame([15000, 3 * 18500 + 15000], [$this->terakhir()->ongkir, $this->terakhir()->total]);

        // Tanpa pin: ongkir wajib diisi, halaman detail tetap terbuka walau jarak kosong
        $this->catat($this->antar())->assertSessionHasErrors('ongkir');
        $this->catat($this->antar(['ongkir' => '8000']))->assertSessionHasNoErrors();
        $p = $this->terakhir();
        $this->assertSame([8000, null, 'Ditentukan kasir, tanpa pin lokasi'], [$p->ongkir, $p->jarak_km, $p->alasan_ongkir]);
        $this->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee('Tanpa pin lokasi');
        $this->actingAs(User::factory()->owner()->create())->get(route('owner.transaksi', ['detail' => $p->id]))->assertOk()->assertSee($p->no_faktur);
    }

    public function test_aturan_antar_stok_token_dan_peran_tetap_berlaku(): void
    {
        $this->catat($this->antar(['lat' => -6.70, 'lng' => 107.77]))->assertSessionHasErrors('lat');   // > 10 km
        $this->catat($this->antar(['ongkir' => 8000]), 1)->assertSessionHasErrors('pengambilan');         // < minimal order
        $this->catat(['pengambilan' => 'antar', 'ongkir' => 8000])->assertSessionHasErrors('alamat_antar');
        $this->catat([], 31)->assertSessionHasErrors('item');                                             // stok 30
        $this->catat(['no_hp_penerima' => '123'])->assertSessionHasErrors('no_hp_penerima');
        $this->catat(['pelanggan_id' => $this->kasir->id])->assertSessionHasErrors('pelanggan_id');       // bukan member
        $this->catat(['metode' => 'transfer'])->assertSessionHasErrors('metode');                         // sudah dihapus
        Pengaturan::simpan(['gambar_qris' => null]);
        $this->catat(['metode' => 'qris'])->assertSessionHasErrors('metode');
        $this->assertSame([0, 30], [Penjualan::count(), $this->minyak->fresh()->stok]);

        $token = TokenForm::buat();
        $this->catat(['token_form' => $token])->assertSessionHasNoErrors();
        $this->catat(['token_form' => $token])->assertSessionHasErrors('token_form');
        $this->assertSame(1, Penjualan::count());

        $this->actingAs($this->pelanggan)->get(route('kasir.pesanan.tambah'))->assertForbidden();
        $this->actingAs($this->pelanggan)->post(route('kasir.pesanan.store'))->assertForbidden();
    }

    public function test_bukti_qris_diunggah_lalu_dicek_kasir(): void
    {
        Storage::fake('local');
        $gambar = fn () => UploadedFile::fake()->createWithContent('bukti.png', base64_decode(self::PNG));
        $this->catat(['metode' => 'qris', 'pelanggan_id' => $this->pelanggan->id])->assertSessionHasNoErrors();
        $p = Penjualan::sole();
        $this->assertSame('menunggu_pembayaran', $p->status);
        $this->assertTrue($p->batas_bayar->equalTo(now()->addMinutes(120)));
        $this->get(route('kasir.pesanan', ['tab' => 'menunggu', 'detail' => $p->id]))->assertOk()
            ->assertSee('Unggah Bukti')->assertSee('wa.me/6281211112222');

        $this->post(route('kasir.pesanan.bukti', $p), ['bukti' => UploadedFile::fake()->createWithContent('x.svg', '<svg/>')])->assertSessionHasErrors('bukti');
        $this->post(route('kasir.pesanan.bukti', $p), ['bukti' => $gambar()])->assertSessionHasNoErrors();
        $bayar = Pembayaran::where('penjualan_id', $p->id)->sole();
        $this->assertSame('menunggu_verifikasi', $bayar->status);
        Storage::disk('local')->assertExists($bayar->bukti()->sole()->file);

        // Ditolak → alasannya tampil dan bisa mengunggah lagi → diterima
        $buktiId = $bayar->bukti()->sole()->id;
        $this->get(route('kasir.pesanan', ['tab' => 'cek']))->assertOk()->assertSee($p->no_faktur);
        $this->patch(route('kasir.pesanan.bayar.tolak', $p), ['bukti_id' => $buktiId, 'alasan_tolak' => 'Nominal kurang'])->assertSessionHasNoErrors();
        $this->actingAs($this->kasir)->get(route('kasir.pesanan', ['detail' => $p->id]))->assertSee('Nominal kurang')->assertSee('Unggah Bukti');
        $this->actingAs($this->kasir)->post(route('kasir.pesanan.bukti', $p), ['bukti' => $gambar()])->assertSessionHasNoErrors();
        // Layar lama masih menampilkan bukti pertama → ditolak supaya bukti barunya dilihat dulu
        $this->patch(route('kasir.pesanan.bayar.terima', $p), ['bukti_id' => $buktiId])->assertSessionHasErrors('pembayaran');
        $this->patch(route('kasir.pesanan.bayar.terima', $p), ['bukti_id' => $bayar->bukti()->max('id')])->assertSessionHasNoErrors();
        $this->assertSame('baru', $p->fresh()->status);

        // Member melihat pesanan ini di akunnya
        $this->actingAs($this->pelanggan)->get(route('pelanggan.pesanan.detail', $p->id))->assertOk()->assertSee($p->no_faktur);
    }

    public function test_pesanan_tanpa_member_tampil_di_cek_pembayaran_dan_bukti_online_tidak_bisa_diunggah_kasir(): void
    {
        Storage::fake('local');
        $gambar = fn () => UploadedFile::fake()->createWithContent('bukti.png', base64_decode(self::PNG));
        $this->catat(['metode' => 'qris'])->assertSessionHasNoErrors();
        $p = $this->terakhir();
        $this->post(route('kasir.pesanan.bukti', $p), ['bukti' => $gambar()])->assertSessionHasNoErrors();
        $this->get(route('kasir.pesanan', ['tab' => 'cek']))->assertOk()->assertSee($p->no_faktur)->assertSee('Bu Rina');

        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 1], ['metode' => 'qris'])->assertSessionHasNoErrors();
        $online = Penjualan::where('kanal', 'online')->sole();
        $this->actingAs($this->kasir)->post(route('kasir.pesanan.bukti', $online), ['bukti' => $gambar()])->assertNotFound();
    }
}
