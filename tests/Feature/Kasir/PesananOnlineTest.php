<?php

namespace Tests\Feature\Kasir;

use App\Models\Pembayaran;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Pelanggan\DataToko;
use Tests\TestCase;

class PesananOnlineTest extends TestCase
{
    use DataToko, RefreshDatabase;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanToko();
        $this->kasir = User::factory()->kasir()->create();
    }

    private function pesan(string $metode = 'cod', string $pengambilan = 'antar'): Penjualan
    {
        $form = ['metode' => $metode, 'pengambilan' => $pengambilan] + ($pengambilan === 'antar' ? ['alamat_id' => $this->alamatDekat->id] : []);
        $this->checkout($this->pelanggan, [$this->minyakPcs->id => 3], $form)->assertSessionHasNoErrors();
        auth()->logout();

        return Penjualan::latest('id')->firstOrFail();
    }

    private function maju(Penjualan $p, string $ke, array $extra = [])
    {
        return $this->actingAs($this->kasir)->patch(route('kasir.pesanan.status', $p), ['ke_status' => $ke] + $extra);
    }

    public function test_alur_antar_cod_sampai_selesai(): void
    {
        $p = $this->pesan();
        $this->actingAs($this->kasir)->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee($p->no_faktur)->assertSee('Mulai Siapkan');

        $this->maju($p, 'disiapkan')->assertSessionHasNoErrors();
        $this->maju($p, 'diantar')->assertSessionHasErrors('nama_pengantar');
        $this->maju($p, 'diantar', ['nama_pengantar' => 'Asep'])->assertSessionHasNoErrors();
        $this->maju($p, 'selesai')->assertSessionHasErrors('uang_diterima');
        $this->maju($p, 'selesai', ['uang_diterima' => 1])->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame(['selesai', 'Asep'], [$p->status, $p->nama_pengantar]);
        $this->assertNotNull($p->selesai_pada);
        $this->assertSame('lunas', Pembayaran::where('penjualan_id', $p->id)->value('status'));
        $this->assertSame(['baru', 'disiapkan', 'diantar', 'selesai'], $p->riwayatStatus()->orderBy('id')->pluck('ke_status')->all());
        $this->assertSame($this->kasir->id, $p->riwayatStatus()->where('ke_status', 'diantar')->value('diubah_oleh'));
    }

    public function test_status_tidak_bisa_loncat_mundur_atau_diproses_dua_kali(): void
    {
        $p = $this->pesan('cod', 'ambil');
        $this->maju($p, 'selesai', ['uang_diterima' => 1])->assertSessionHasErrors('ke_status');   // loncat
        $this->maju($p, 'diantar', ['nama_pengantar' => 'Asep'])->assertSessionHasErrors('ke_status'); // pesanan ambil tidak diantar

        $this->maju($p, 'disiapkan')->assertSessionHasNoErrors();
        $this->maju($p, 'disiapkan')->assertSessionHasErrors('ke_status'); // kasir kedua menekan tombol lama
        $this->assertSame(2, $p->riwayatStatus()->count());

        $this->maju($p, 'siap_diambil')->assertSessionHasNoErrors();
        $this->assertSame('siap_diambil', $p->fresh()->status);
    }

    public function test_transfer_belum_diverifikasi_tidak_bisa_diproses(): void
    {
        $p = $this->pesan('transfer', 'ambil');
        $this->maju($p, 'disiapkan')->assertSessionHasErrors('ke_status');
        $this->assertSame('menunggu_pembayaran', $p->fresh()->status);
    }

    public function test_ubah_ongkir_menghitung_ulang_total_dan_ditolak_kalau_sudah_lunas(): void
    {
        $p = $this->pesan();
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.ongkir', $p), ['ongkir' => '15.000', 'alasan_ongkir' => 'Jalan memutar'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame([15000, 3 * 18500 + 15000, 'Jalan memutar'], [$p->ongkir, $p->total, $p->alasan_ongkir]);
        $this->assertSame($p->total, Pembayaran::where('penjualan_id', $p->id)->value('jumlah'));

        $q = $this->pesan('transfer');
        $q->forceFill(['status' => 'baru'])->save();
        Pembayaran::where('penjualan_id', $q->id)->update(['status' => 'lunas']);
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.ongkir', $q), ['ongkir' => '1.000', 'alasan_ongkir' => 'Coba ubah'])->assertSessionHasErrors('ongkir');
        $this->assertSame(10000, $q->fresh()->ongkir);
    }

    public function test_batal_kasir_mengembalikan_stok_tapi_yang_lunas_hanya_owner(): void
    {
        $p = $this->pesan();
        $this->assertSame(27, $this->minyak->fresh()->stok);
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.batal', $p), ['alasan_batal' => 'Pelanggan menolak COD'])->assertSessionHasNoErrors();
        $this->assertSame(['dibatalkan', $this->kasir->id], [$p->fresh()->status, $p->fresh()->dibatalkan_oleh]);
        $this->assertSame(30, $this->minyak->fresh()->stok);

        $q = $this->pesan('transfer');
        $q->forceFill(['status' => 'baru'])->save();
        Pembayaran::where('penjualan_id', $q->id)->update(['status' => 'lunas']);
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.batal', $q), ['alasan_batal' => 'Barang ternyata rusak'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame('baru', $q->fresh()->status);

        $this->actingAs(User::factory()->owner()->create())->patch(route('kasir.pesanan.batal', $q), ['alasan_batal' => 'Barang ternyata rusak'])->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $q->fresh()->status);
    }

    public function test_transaksi_pos_tidak_bisa_diproses_di_halaman_pesanan_dan_ringkas_json(): void
    {
        $pos = Penjualan::create(['no_faktur' => 'SH-20000101-0001', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => 'selesai', 'subtotal' => 1000, 'total' => 1000]);
        $this->maju($pos, 'selesai')->assertNotFound();
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.batal', $pos), ['alasan_batal' => 'Coba batalkan POS'])->assertNotFound();

        $this->pesan();
        $this->actingAs($this->kasir)->getJson(route('kasir.pesanan.ringkas'))->assertExactJson(['baru' => 1]);
        $this->actingAs($this->pelanggan)->getJson(route('kasir.pesanan.ringkas'))->assertForbidden();
    }
}
