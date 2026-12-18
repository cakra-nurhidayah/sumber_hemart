<?php

namespace Tests\Feature\Kasir;

use App\Models\BuktiBayar;
use App\Models\Pembayaran;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
        $this->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee('Uang Diterima &amp; Selesai', false);
        $this->maju($p, 'selesai')->assertSessionHasNoErrors(); // COD: selesai = uang diterima

        $p->refresh();
        $this->assertSame(['selesai', 'Asep', $this->kasir->id], [$p->status, $p->nama_pengantar, $p->kasir_id]);
        $this->assertNotNull($p->selesai_pada);
        $this->assertSame('lunas', Pembayaran::where('penjualan_id', $p->id)->value('status'));
        $this->assertSame(['baru', 'disiapkan', 'diantar', 'selesai'], $p->riwayatStatus()->orderBy('id')->pluck('ke_status')->all());
        $this->assertSame($this->kasir->id, $p->riwayatStatus()->where('ke_status', 'diantar')->value('diubah_oleh'));
    }

    public function test_pengantar_dipilih_dari_daftar_owner(): void
    {
        \App\Models\Pengaturan::simpan(['daftar_pengantar' => "Asep\nDedi"]);
        $p = $this->pesan();
        $this->maju($p, 'disiapkan')->assertSessionHasNoErrors();
        $this->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee('<option value="Dedi"', false)->assertDontSee('cek-siap', false);

        $this->maju($p, 'diantar', ['nama_pengantar' => 'Orang Lain'])->assertSessionHasErrors('nama_pengantar');
        $this->maju($p, 'diantar', ['nama_pengantar' => 'Dedi'])->assertSessionHasNoErrors();
        $this->assertSame('Dedi', $p->fresh()->nama_pengantar);
    }

    public function test_status_tidak_bisa_loncat_mundur_atau_diproses_dua_kali(): void
    {
        $p = $this->pesan('cod', 'ambil');
        $this->maju($p, 'selesai')->assertSessionHasErrors('ke_status');   // loncat
        $this->maju($p, 'diantar', ['nama_pengantar' => 'Asep'])->assertSessionHasErrors('ke_status'); // pesanan ambil tidak diantar

        $this->maju($p, 'disiapkan')->assertSessionHasNoErrors();
        $this->maju($p, 'disiapkan')->assertSessionHasErrors('ke_status'); // kasir kedua menekan tombol lama
        $this->assertSame(2, $p->riwayatStatus()->count());

        $this->maju($p, 'siap_diambil')->assertSessionHasNoErrors();
        $this->assertSame('siap_diambil', $p->fresh()->status);
    }

    public function test_qris_belum_diverifikasi_tidak_bisa_diproses(): void
    {
        $p = $this->pesan('qris', 'ambil');
        $this->maju($p, 'disiapkan')->assertSessionHasErrors('ke_status');
        $this->assertSame('menunggu_pembayaran', $p->fresh()->status);
    }

    /** Pesanan online QRIS dengan bukti yang belum dicek. @return array{0: Penjualan, 1: BuktiBayar} */
    private function pesanDenganBukti(): array
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-bayar/acak.png', 'png');
        $p = $this->pesan('qris', 'ambil');
        $bayar = Pembayaran::where('penjualan_id', $p->id)->sole();
        $bayar->update(['status' => 'menunggu_verifikasi', 'dibayar_pada' => now()]);

        return [$p, $bayar->bukti()->create(['file' => 'bukti-bayar/acak.png'])];
    }

    public function test_kasir_menerima_pembayaran_qris_dan_namanya_tercatat(): void
    {
        [$p, $bukti] = $this->pesanDenganBukti();
        $this->actingAs($this->kasir)->getJson(route('kasir.pesanan.ringkas'))->assertExactJson(['baru' => 0, 'cek' => 1]);
        $this->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk() // tanpa ?tab=: langsung ke Cek Pembayaran
            ->assertViewHas('tabAktif', 'cek')->assertViewHas('hitungTab', fn ($h) => $h['cek'] === 1 && $h['menunggu'] === 0)
            ->assertSee('Uang Sudah Masuk')->assertDontSee('Batalkan pesanan');
        $this->get(route('kasir.pesanan', ['tab' => 'menunggu']))->assertOk()->assertDontSee($p->no_faktur);
        $this->get(route('kasir.bukti-bayar', $bukti))->assertOk();

        $this->patch(route('kasir.pesanan.bayar.terima', $p), ['bukti_id' => $bukti->id])->assertSessionHasNoErrors();
        $bayar = Pembayaran::where('penjualan_id', $p->id)->sole();
        $this->assertSame(['lunas', $this->kasir->id], [$bayar->status, $bayar->diverifikasi_oleh]);
        $this->assertSame(['baru', $this->kasir->id], [$p->fresh()->status, $p->fresh()->kasir_id]);
        $this->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee('Pembayaran diterima')->assertSee('Lihat bukti');

        // Kasir lain menekan tombol di layar lama → ditolak; kasir lain yang menyelesaikan tidak mengganti penerima uang
        $lain = User::factory()->kasir()->create();
        $this->actingAs($lain)->patch(route('kasir.pesanan.bayar.tolak', $p), ['bukti_id' => $bukti->id, 'alasan_tolak' => 'Uang belum masuk'])->assertSessionHasErrors('pembayaran');
        foreach (['disiapkan', 'siap_diambil', 'selesai'] as $ke) {
            $this->actingAs($lain)->patch(route('kasir.pesanan.status', $p), ['ke_status' => $ke])->assertSessionHasNoErrors();
        }
        $this->assertSame(['selesai', $this->kasir->id], [$p->fresh()->status, $p->fresh()->kasir_id]);
    }

    public function test_tolak_bukti_wajib_alasan_dan_pelanggan_tidak_bisa_mengecek_sendiri(): void
    {
        [$p, $bukti] = $this->pesanDenganBukti();
        $this->actingAs($this->pelanggan)->patch(route('kasir.pesanan.bayar.terima', $p), ['bukti_id' => $bukti->id])->assertForbidden();
        $this->actingAs($this->pelanggan)->get(route('kasir.bukti-bayar', $bukti))->assertForbidden();

        // Bukti belum dicek: kasir maupun owner tidak bisa langsung membatalkan
        foreach ([$this->kasir, User::factory()->owner()->create()] as $staf) {
            $this->actingAs($staf)->patch(route('kasir.pesanan.batal', $p), ['alasan_batal' => 'Pelanggan minta batal'])->assertSessionHasErrors('alasan_batal');
        }

        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.bayar.tolak', $p), ['bukti_id' => $bukti->id, 'alasan_tolak' => ''])->assertSessionHasErrors('alasan_tolak');
        $this->patch(route('kasir.pesanan.bayar.tolak', $p), ['bukti_id' => $bukti->id, 'alasan_tolak' => 'Uang belum masuk'])->assertSessionHasNoErrors();
        $this->assertSame(['menunggu_pembayaran', null], [$p->fresh()->status, $p->fresh()->kasir_id]);
        $this->assertSame('ditolak', Pembayaran::where('penjualan_id', $p->id)->value('status'));
        $this->patch(route('kasir.pesanan.batal', $p), ['alasan_batal' => 'Pelanggan minta batal'])->assertSessionHasNoErrors();
    }

    public function test_bukti_tanpa_file_diberi_peringatan(): void
    {
        [$p, $bukti] = $this->pesanDenganBukti();
        $bukti->delete();
        $this->actingAs($this->kasir)->get(route('kasir.pesanan', ['detail' => $p->id]))->assertOk()->assertSee('File bukti bayar tidak ditemukan');
    }

    public function test_ubah_ongkir_menghitung_ulang_total_dan_ditolak_kalau_sudah_lunas(): void
    {
        $p = $this->pesan();
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.ongkir', $p), ['ongkir' => '15.000', 'alasan_ongkir' => 'Jalan memutar'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame([15000, 3 * 18500 + 15000, 'Jalan memutar'], [$p->ongkir, $p->total, $p->alasan_ongkir]);
        $this->assertSame($p->total, Pembayaran::where('penjualan_id', $p->id)->value('jumlah'));

        // Alasan opsional; perubahannya tetap tercatat di riwayat
        $this->actingAs($this->kasir)->patch(route('kasir.pesanan.ongkir', $p), ['ongkir' => '12.000', 'alasan_ongkir' => ''])->assertSessionHasNoErrors();
        $this->assertSame([12000, null], [$p->fresh()->ongkir, $p->fresh()->alasan_ongkir]);
        $this->assertSame('Ongkir Rp 15.000 → Rp 12.000', $p->riwayatStatus()->get()->sortBy('id')->last()->catatan);

        $q = $this->pesan('qris');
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

        $q = $this->pesan('qris');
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
        $this->actingAs($this->kasir)->getJson(route('kasir.pesanan.ringkas'))->assertExactJson(['baru' => 1, 'cek' => 0]);
        $this->actingAs($this->pelanggan)->getJson(route('kasir.pesanan.ringkas'))->assertForbidden();
    }
}
