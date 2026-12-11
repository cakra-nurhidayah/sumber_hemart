<?php

namespace Tests\Feature\Pelanggan;

use App\Models\User;
use App\Services\PoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TukarMinyakTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_melihat_tarif_tanpa_riwayat(): void
    {
        $this->get(route('pelanggan.tukar-minyak'))->assertOk()
            ->assertSee('Rp 8.000')->assertSee('Masuk atau daftar dulu')->assertDontSee('Saldo poinmu');
    }

    public function test_pelanggan_hanya_melihat_riwayat_sendiri_dan_saldo_sama_dengan_mutasi_terakhir(): void
    {
        $kasir = User::factory()->kasir()->create();
        $siti = User::factory()->create(['nama' => 'Siti']);
        $budi = User::factory()->create(['nama' => 'Budi']);
        $poin = app(PoinService::class);

        $poin->setor($siti->id, 3000, true, null, $kasir->id);
        $poin->setor($siti->id, 1500, false, 'Belum disaring, masih ada endapan', $kasir->id);
        $poin->tarik($siti->id, 8, $kasir->id);
        $poin->setor($budi->id, 7250, true, null, $kasir->id);

        $siti->refresh();
        $this->assertSame(16, $siti->saldo_poin);
        $this->assertSame($siti->saldo_poin, \App\Models\MutasiPoin::where('pengguna_id', $siti->id)->latest('id')->value('saldo_akhir'));

        $this->actingAs($siti)->get(route('pelanggan.tukar-minyak'))->assertOk()
            ->assertSee('16 <span', false)->assertSee('3 kg')->assertSee('Alasan: Belum disaring, masih ada endapan')
            ->assertDontSee('7,25 kg');
        $this->actingAs($siti)->get(route('pelanggan.tukar-minyak', ['riwayat' => 'poin']))->assertOk()
            ->assertSee('Tukar tunai Rp 8.000 di kasir')->assertSee('Setoran minyak 3 kg')->assertDontSee('7,25');
    }
}
