<?php

namespace Tests\Feature\Kasir;

use App\Models\MutasiPoin;
use App\Models\Pengaturan;
use App\Models\SetoranMinyak;
use App\Models\User;
use App\Support\TokenForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinyakPoinTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;

    private User $siti;

    protected function setUp(): void
    {
        parent::setUp();
        Pengaturan::simpan(['tarif_minyak_per_kg' => 8000, 'nilai_poin_rupiah' => 1000, 'minimal_tukar_poin' => 8]);
        $this->kasir = User::factory()->kasir()->create();
        $this->siti = User::factory()->create(['nama' => 'Siti Aminah']);
    }

    private function setor(array $data)
    {
        return $this->actingAs($this->kasir)->post(route('kasir.setoran.store'), $data + [
            'token_form' => TokenForm::buat(), 'pelanggan_id' => $this->siti->id, 'status' => 'diterima', 'sudah_disaring' => 1,
        ]);
    }

    private function tarik(int $poin, array $data = [])
    {
        return $this->actingAs($this->kasir)->post(route('kasir.poin.tarik'), $data + [
            'token_form' => TokenForm::buat(), 'pelanggan_id' => $this->siti->id, 'poin' => $poin, 'uang_diserahkan' => 1,
        ]);
    }

    public function test_setoran_diterima_menghitung_poin_di_server_dan_menyimpan_snapshot(): void
    {
        $this->setor(['berat_gram' => 1300, 'poin' => 999, 'nilai' => 1])
            ->assertRedirect(route('kasir.minyak-poin', ['tab' => 'setoran']))->assertSessionHasNoErrors();

        $s = SetoranMinyak::sole();
        // 1,3 kg × Rp8.000 = Rp10.400 → 10 poin (pecahan dibulatkan ke bawah)
        $this->assertSame([10400, 10, 8000, 1000, 'diterima', $this->kasir->id], [$s->nilai, $s->poin, $s->tarif_per_kg, $s->nilai_poin_rupiah, $s->status, $s->diterima_oleh]);
        $this->assertSame(10, $this->siti->fresh()->saldo_poin);
        $m = MutasiPoin::sole();
        $this->assertSame(['dapat', 10, 10, $s->id, 'Setoran minyak 1,3 kg'], [$m->jenis, $m->poin, $m->saldo_akhir, $m->setoran_minyak_id, $m->catatan]);

        // Tarif berubah → riwayat lama tetap
        Pengaturan::simpan(['tarif_minyak_per_kg' => 10000]);
        $this->setor(['berat_gram' => 1000]);
        $this->assertSame(8000, $s->fresh()->tarif_per_kg);
        $this->assertSame(10, SetoranMinyak::latest('id')->first()->poin);
        $this->assertSame(20, $this->siti->fresh()->saldo_poin);
    }

    public function test_setoran_ditolak_wajib_alasan_tanpa_poin_dan_yang_belum_disaring_tidak_bisa_diterima(): void
    {
        $this->setor(['berat_gram' => 2000, 'sudah_disaring' => null])->assertSessionHasErrors('sudah_disaring');
        $this->setor(['berat_gram' => 2000, 'status' => 'ditolak'])->assertSessionHasErrors('alasan_tolak');
        $this->setor(['berat_gram' => 50, ])->assertSessionHasErrors('berat_gram');
        $this->assertSame(0, SetoranMinyak::count());

        $this->setor(['berat_gram' => 2000, 'status' => 'ditolak', 'sudah_disaring' => null, 'alasan_tolak' => 'Tercampur air'])->assertSessionHasNoErrors();
        $s = SetoranMinyak::sole();
        $this->assertSame(['ditolak', 0, 0, 'Tercampur air'], [$s->status, $s->nilai, $s->poin, $s->alasan_tolak]);
        $this->assertSame(0, MutasiPoin::count());
        $this->assertSame(0, $this->siti->fresh()->saldo_poin);
    }

    public function test_hanya_member_pelanggan_aktif_dan_token_ganda_tidak_mencatat_dua_kali(): void
    {
        $this->setor(['berat_gram' => 1000, 'pelanggan_id' => $this->kasir->id])->assertSessionHasErrors('pelanggan_id');
        $nonaktif = User::factory()->nonaktif()->create();
        $this->setor(['berat_gram' => 1000, 'pelanggan_id' => $nonaktif->id])->assertSessionHasErrors('pelanggan_id');

        $token = TokenForm::buat();
        $this->setor(['berat_gram' => 1000, 'token_form' => $token])->assertSessionHasNoErrors();
        $this->setor(['berat_gram' => 1000, 'token_form' => $token])->assertSessionHasNoErrors();
        $this->assertSame(1, SetoranMinyak::count());
        $this->assertSame(8, $this->siti->fresh()->saldo_poin);
    }

    public function test_tukar_tunai_minimal_saldo_dan_konfirmasi(): void
    {
        $this->siti->forceFill(['saldo_poin' => 20])->save();

        $this->tarik(5)->assertSessionHasErrors('poin');                              // < minimal 8
        $this->tarik(25)->assertSessionHasErrors('poin');                             // > saldo
        $this->tarik(10, ['uang_diserahkan' => null])->assertSessionHasErrors('uang_diserahkan');
        $this->assertSame(0, MutasiPoin::count());

        $this->tarik(12)->assertSessionHasNoErrors()->assertSessionHas('status');
        $m = MutasiPoin::sole();
        $this->assertSame(['tarik', -12, 8, 12000, $this->kasir->id], [$m->jenis, $m->poin, $m->saldo_akhir, $m->nilai_rupiah, $m->dibuat_oleh]);
        $this->assertSame(8, $this->siti->fresh()->saldo_poin);

        // Riwayat Hari Ini kasir ikut menghitung tunai keluar
        $this->actingAs($this->kasir)->get(route('kasir.minyak-poin', ['tab' => 'tukar']))->assertOk()
            ->assertSee('Rp 12.000')->assertSee('Siti Aminah');
    }

    public function test_akses_halaman_dan_member_tetap_terpilih_setelah_simpan(): void
    {
        $this->actingAs($this->siti)->get(route('kasir.minyak-poin'))->assertForbidden();
        $this->actingAs($this->siti)->post(route('kasir.poin.tarik'), ['poin' => 8])->assertForbidden();

        $this->setor(['berat_gram' => 1000]);
        $this->actingAs($this->kasir)->withSession(['member_id' => $this->siti->id])->get(route('kasir.minyak-poin'))
            ->assertOk()->assertSee('"memberAwal":{"id":'.$this->siti->id, false);
    }
}
