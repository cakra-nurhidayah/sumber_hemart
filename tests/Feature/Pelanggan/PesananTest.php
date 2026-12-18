<?php

namespace Tests\Feature\Pelanggan;

use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesananTest extends TestCase
{
    use DataToko, RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanToko();
    }

    private function pesan(User $siapa, string $metode = 'cod', int $jumlah = 2, array $form = []): Penjualan
    {
        $this->checkout($siapa, [$this->minyakPcs->id => $jumlah], ['metode' => $metode] + $form)->assertSessionHasNoErrors();

        return Penjualan::where('pelanggan_id', $siapa->id)->latest('id')->firstOrFail();
    }

    private function bukti(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('bukti.png', base64_decode(self::PNG));
    }

    public function test_pelanggan_tidak_bisa_membuka_pesanan_orang_lain(): void
    {
        $milikB = $this->pesan(User::factory()->create(), 'qris');
        $a = $this->pelanggan;

        $this->actingAs($a)->get(route('pelanggan.pesanan.detail', $milikB->id))->assertNotFound();
        $this->actingAs($a)->get(route('pelanggan.bayar', $milikB->id))->assertNotFound();
        $this->actingAs($a)->get(route('pelanggan.pesanan.status', $milikB->id))->assertNotFound();
        $this->actingAs($a)->patch(route('pelanggan.pesanan.batal', $milikB->id), ['alasan_batal' => 'Tidak jadi beli'])->assertNotFound();
        $this->actingAs($a)->post(route('pelanggan.bayar.store', $milikB->id), ['bukti' => $this->bukti()])->assertNotFound();
        $this->actingAs($a)->get(route('pelanggan.pesanan'))->assertOk()->assertDontSee($milikB->no_faktur);
        $this->assertSame('menunggu_pembayaran', $milikB->fresh()->status);
    }

    public function test_daftar_dan_detail_pesanan_sendiri(): void
    {
        $p = $this->pesan($this->pelanggan);
        $this->actingAs($this->pelanggan)->get(route('pelanggan.pesanan'))->assertOk()->assertSee($p->no_faktur);
        $this->actingAs($this->pelanggan)->get(route('pelanggan.pesanan.detail', $p->id))->assertOk()->assertSee('Pesanan Diterima')->assertSee('Minyak Goreng 1000 ml');
        $this->actingAs($this->pelanggan)->getJson(route('pelanggan.pesanan.status', $p->id))->assertExactJson(['status' => 'baru', 'status_bayar' => 'menunggu']);
    }

    public function test_lacak_pesanan_lima_langkah_tanpa_nama_pengantar(): void
    {
        $lihat = fn (Penjualan $p) => $this->actingAs($this->pelanggan)->get(route('pelanggan.pesanan.detail', $p->id))->assertOk();

        $qris = $this->pesan($this->pelanggan, 'qris', 4, ['pengambilan' => 'antar', 'alamat_id' => $this->alamatDekat->id]);
        $lihat($qris)->assertSeeInOrder(['Pesanan Diterima', 'Menunggu Pembayaran', 'Pesanan Dikemas', 'Pesanan Diantar', 'Pesanan Telah Sampai']);
        $qris->forceFill(['status' => 'diantar', 'nama_pengantar' => 'Asep Kurir'])->save();
        foreach (['baru', 'disiapkan', 'diantar'] as $ke) {
            $qris->riwayatStatus()->create(['ke_status' => $ke]);
        }
        $lihat($qris)->assertSeeInOrder(['Pesanan Diterima', 'Pembayaran Berhasil', 'Pesanan Dikemas', 'Pesanan Diantar', 'Pesanan Telah Sampai'])
            ->assertDontSee('Asep Kurir');

        // COD ambil di toko: tanpa langkah pembayaran
        $lihat($this->pesan($this->pelanggan))->assertSeeInOrder(['Pesanan Diterima', 'Pesanan Dikemas', 'Siap Diambil', 'Sudah Diambil'])
            ->assertDontSee('Pembayaran Berhasil');
    }

    public function test_batal_mengembalikan_stok_dan_poin_hanya_di_status_awal(): void
    {
        $this->pelanggan->forceFill(['saldo_poin' => 20])->save();
        $p = $this->pesan($this->pelanggan, 'cod', 2, ['poin_dipakai' => 10]);
        $this->assertSame([28, 10], [$this->minyak->fresh()->stok, $this->pelanggan->fresh()->saldo_poin]);

        $this->actingAs($this->pelanggan)->patch(route('pelanggan.pesanan.batal', $p->id), ['alasan_batal' => 'Tidak jadi beli'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(['dibatalkan', 'Tidak jadi beli', $this->pelanggan->id], [$p->status, $p->alasan_batal, $p->dibatalkan_oleh]);
        $this->assertSame([30, 20], [$this->minyak->fresh()->stok, $this->pelanggan->fresh()->saldo_poin]);
        $this->assertSame(['pakai', 'kembali'], MutasiPoin::orderBy('id')->pluck('jenis')->all());

        // Sudah disiapkan → tidak bisa batal sendiri
        $q = $this->pesan($this->pelanggan);
        $q->forceFill(['status' => 'disiapkan'])->save();
        $this->actingAs($this->pelanggan)->patch(route('pelanggan.pesanan.batal', $q->id), ['alasan_batal' => 'Tidak jadi beli'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame('disiapkan', $q->fresh()->status);
    }

    public function test_qris_lunas_tidak_bisa_dibatalkan_pelanggan(): void
    {
        $p = $this->pesan($this->pelanggan, 'qris');
        $p->forceFill(['status' => 'baru'])->save();
        Pembayaran::where('penjualan_id', $p->id)->update(['status' => 'lunas']);

        $this->actingAs($this->pelanggan)->patch(route('pelanggan.pesanan.batal', $p->id), ['alasan_batal' => 'Tidak jadi beli'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame('baru', $p->fresh()->status);
    }

    public function test_unggah_bukti_disimpan_privat_dan_masuk_verifikasi(): void
    {
        Storage::fake('local');
        $p = $this->pesan($this->pelanggan, 'qris');

        $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $p->id), [
            'bukti' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
        ])->assertSessionHasErrors('bukti');

        $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $p->id), ['bukti' => $this->bukti()])
            ->assertRedirect(route('pelanggan.bayar', $p->id))->assertSessionHasNoErrors();

        $bayar = Pembayaran::where('penjualan_id', $p->id)->sole();
        $file = $bayar->bukti()->sole()->file;
        $this->assertSame('menunggu_verifikasi', $bayar->status);
        $this->assertStringStartsWith('bukti-bayar/', $file);
        $this->assertStringNotContainsString('bukti.png', $file, 'nama file acak');
        Storage::disk('local')->assertExists($file);

        // Kirim lagi saat masih dicek → ditolak; halaman bayar menampilkan "sedang dicek"
        $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $p->id), ['bukti' => $this->bukti()])->assertSessionHasErrors('bukti');
        $this->actingAs($this->pelanggan)->get(route('pelanggan.bayar', $p->id))->assertOk()->assertSee('Bukti bayar sedang dicek');
        $this->actingAs($this->pelanggan)->get(route('pelanggan.bayar.bukti', [$p->id, $bayar->bukti()->sole()->id]))->assertOk();
    }

    public function test_lewat_batas_bayar_dibatalkan_otomatis_kecuali_bukti_sedang_dicek(): void
    {
        Storage::fake('local');
        $tanpaBukti = $this->pesan($this->pelanggan, 'qris', 3);
        $denganBukti = $this->pesan($this->pelanggan, 'qris', 2);
        $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $denganBukti->id), ['bukti' => $this->bukti()]);
        $this->assertSame(25, $this->minyak->fresh()->stok);

        $this->travel(121)->minutes();
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertSuccessful();
        // Unggah setelah lewat batas ditolak
        $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $tanpaBukti->id), ['bukti' => $this->bukti()])->assertSessionHasErrors('bukti');

        $this->assertSame(['dibatalkan', 'Batas waktu bayar habis'], [$tanpaBukti->fresh()->status, $tanpaBukti->fresh()->alasan_batal]);
        $this->assertNull($tanpaBukti->fresh()->dibatalkan_oleh, 'dibatalkan sistem');
        $this->assertSame('menunggu_pembayaran', $denganBukti->fresh()->status);
        $this->assertSame(28, $this->minyak->fresh()->stok);
        $this->actingAs($this->pelanggan)->get(route('pelanggan.bayar', $tanpaBukti->id))->assertOk()->assertSee('Batas waktu bayar habis');
    }

    public function test_pesan_lagi_mengisi_keranjang(): void
    {
        $p = $this->pesan($this->pelanggan);
        $p->forceFill(['status' => 'selesai'])->save();

        $this->actingAs($this->pelanggan)->post(route('pelanggan.pesanan.ulang', $p->id))
            ->assertRedirect(route('pelanggan.keranjang'))
            ->assertSessionHas('keranjang', [$this->minyakPcs->id => 2]);
    }

    public function test_bukti_sedang_dicek_tidak_bisa_dibatalkan_pelanggan(): void
    {
        Storage::fake('local');
        $p = $this->pesan($this->pelanggan, 'qris');
        $this->actingAs($this->pelanggan)->get(route('pelanggan.pesanan.detail', $p->id))->assertSee('Batalkan Pesanan');
        $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $p->id), ['bukti' => $this->bukti()])->assertSessionHasNoErrors();

        $this->actingAs($this->pelanggan)->get(route('pelanggan.pesanan.detail', $p->id))->assertOk()->assertDontSee('Batalkan Pesanan');
        $this->actingAs($this->pelanggan)->patch(route('pelanggan.pesanan.batal', $p->id), ['alasan_batal' => 'Tidak jadi beli'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame('menunggu_pembayaran', $p->fresh()->status);
        $this->assertSame(28, $this->minyak->fresh()->stok);
    }

    public function test_bukti_ditolak_setelah_batas_lewat_masih_bisa_unggah_ulang_60_menit(): void
    {
        Storage::fake('local');
        $kasir = User::factory()->kasir()->create();
        $tolak = fn (Penjualan $p) => $this->actingAs($kasir)->patch(route('kasir.pesanan.bayar.tolak', $p), [
            'bukti_id' => Pembayaran::where('penjualan_id', $p->id)->sole()->bukti()->max('id'), 'alasan_tolak' => 'Nominal kurang',
        ])->assertSessionHasNoErrors();
        $unggah = fn (Penjualan $p) => $this->actingAs($this->pelanggan)->post(route('pelanggan.bayar.store', $p->id), ['bukti' => $this->bukti()]);

        // Ditolak cepat: sisa waktu awal (110 menit) tidak dipotong jadi 60
        $cepat = $this->pesan($this->pelanggan, 'qris', 1);
        $batasAwal = $cepat->batas_bayar;
        $this->travel(10)->minutes();
        $unggah($cepat);
        $tolak($cepat);
        $this->assertTrue($cepat->fresh()->batas_bayar->equalTo($batasAwal));

        // Baru ditolak 130 menit setelah pesan: batas jadi 60 menit dari sekarang, tidak langsung batal
        $lambat = $this->pesan($this->pelanggan, 'qris', 1);
        $unggah($lambat);
        $this->travel(130)->minutes();
        $tolak($lambat);
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertSuccessful();
        $this->assertSame('menunggu_pembayaran', $lambat->fresh()->status);
        $this->assertTrue($lambat->fresh()->batas_bayar->equalTo(now()->addMinutes(60)));

        $this->travel(59)->minutes();
        $unggah($lambat)->assertSessionHasNoErrors();
        $tolak($lambat);

        // Tidak diunggah lagi sampai batas baru → baru dibatalkan sistem
        $this->travel(61)->minutes();
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertSuccessful();
        $this->assertSame('dibatalkan', $lambat->fresh()->status);
    }
}
