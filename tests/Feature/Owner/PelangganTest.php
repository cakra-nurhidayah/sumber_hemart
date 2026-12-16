<?php

namespace Tests\Feature\Owner;

use App\Models\MutasiPoin;
use App\Models\User;
use App\Support\TokenForm;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PelangganTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
        $this->owner = User::factory()->owner()->create();
        // Member walk-in (A5): terdaftar di kasir, tanpa password, sudah punya poin
        $this->member = User::factory()->create(['nama' => 'Bu Siti', 'no_hp' => '081234567890']);
        $this->member->forceFill(['password' => null, 'saldo_poin' => 50])->save();
    }

    public function test_member_tanpa_password_bisa_login_setelah_diaktifkan_dan_poin_tetap(): void
    {
        $this->post('/masuk', ['no_hp' => '081234567890', 'password' => 'sandi-baru1'])->assertSessionHasErrors('no_hp');

        $this->actingAs($this->owner)->get(route('owner.pelanggan', ['status' => 'belum']))->assertOk()->assertSee('Bu Siti')->assertSee('Belum bisa login')->assertSee('50 poin');
        $this->put(route('owner.pengguna.password', $this->member), ['password' => 'sandi-baru1'])->assertSessionHasNoErrors()->assertSessionHas('sukses');
        $this->post('/keluar');

        $this->post('/masuk', ['no_hp' => '0812-3456-7890', 'password' => 'sandi-baru1'])->assertRedirect(route('pelanggan.beranda'));
        $this->assertAuthenticatedAs($this->member);
        $this->assertSame(50, $this->member->fresh()->saldo_poin);
    }

    public function test_password_lama_tidak_berlaku_dan_semua_sesi_diputus(): void
    {
        $this->member->forceFill(['password' => 'sandi-lama1', 'remember_token' => 'token-lama'])->save();
        foreach (['s1' => $this->member->id, 's2' => $this->member->id, 's3' => $this->owner->id] as $id => $milik) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $milik, 'payload' => '', 'last_activity' => time()]);
        }

        $this->actingAs($this->owner)->put(route('owner.pengguna.password', $this->member), ['password' => 'sandi-baru1'])->assertSessionHasNoErrors();

        $m = $this->member->fresh();
        $this->assertTrue(Hash::check('sandi-baru1', $m->password));
        $this->assertFalse(Hash::check('sandi-lama1', $m->password));
        $this->assertNotSame('token-lama', $m->remember_token);
        $this->assertSame(['s3'], DB::table('sessions')->whereNotNull('user_id')->pluck('id')->all()); // sesi owner tidak ikut putus
    }

    public function test_hanya_owner_dan_akun_owner_tidak_bisa_diubah(): void
    {
        $kasir = User::factory()->kasir()->create();
        $url = route('owner.pengguna.password', $this->member);

        $this->get(route('owner.pelanggan'))->assertRedirect(route('login'));
        foreach ([$kasir, User::factory()->create()] as $bukanOwner) {
            $this->actingAs($bukanOwner)->get(route('owner.pelanggan'))->assertForbidden();
            $this->actingAs($bukanOwner)->put($url, ['password' => 'sandi-baru1'])->assertForbidden();
        }
        $this->assertNull($this->member->fresh()->password);

        $ownerLain = User::factory()->owner()->create();
        foreach ([$this->owner, $ownerLain] as $o) {
            $this->actingAs($this->owner)->put(route('owner.pengguna.password', $o), ['password' => 'sandi-baru1'])->assertForbidden();
            $this->assertFalse(Hash::check('sandi-baru1', $o->fresh()->password));
        }

        // Kasir yang lupa password bisa dibantu owner
        $this->actingAs($this->owner)->put(route('owner.pengguna.password', $kasir), ['password' => 'sandi-kasir1'])->assertRedirect(route('owner.pengaturan').'#akun-staf');
        $this->assertTrue(Hash::check('sandi-kasir1', $kasir->fresh()->password));
        $this->get(route('owner.pengaturan'))->assertOk()->assertSee('Atur Password');
    }

    public function test_tombol_tukar_poin_membuka_penukaran_untuk_pelanggan_itu(): void
    {
        $url = route('kasir.minyak-poin', ['tab' => 'tukar', 'member' => $this->member->id]);
        $this->actingAs($this->owner)->get(route('owner.pelanggan'))->assertOk()->assertSee(e($url), false);
        $this->get($url)->assertOk()->assertViewHas('memberAwal', fn ($m) => $m['id'] === $this->member->id && $m['saldo_poin'] === 50)
            ->assertSee(route('owner.pelanggan'));

        // Poin di bawah minimal: tombol tidak ada. ID akun selain pelanggan diabaikan.
        $this->member->forceFill(['saldo_poin' => 7])->save();
        $this->get(route('owner.pelanggan'))->assertDontSee(e($url), false)->assertSee('Min. 8 poin');
        $this->get(route('kasir.minyak-poin', ['member' => $this->owner->id]))->assertOk()->assertViewHas('memberAwal', null);
    }

    public function test_koreksi_poin_tercatat_dengan_alasan_dan_tidak_bisa_minus(): void
    {
        $url = route('owner.pelanggan.poin', $this->member);
        $isi = fn (array $d) => $d + ['token_form' => TokenForm::buat(), 'arah' => 'kurangi', 'poin' => 8, 'alasan' => 'Salah timbang, harusnya 2 kg'];
        $this->actingAs($this->owner);

        $kirim = $isi([]);
        $this->post($url, $kirim)->assertSessionHasNoErrors()->assertSessionHas('sukses');
        $this->post($url, $kirim); // klik ganda tidak tercatat dua kali
        $m = MutasiPoin::sole();
        $this->assertSame(['penyesuaian', -8, 42, 'Salah timbang, harusnya 2 kg', $this->owner->id], [$m->jenis, $m->poin, $m->saldo_akhir, $m->catatan, $m->dibuat_oleh]);

        $this->post($url, $isi(['arah' => 'tambah', 'poin' => 3]))->assertSessionHasNoErrors();
        $this->assertSame(45, $this->member->fresh()->saldo_poin);

        $this->post($url, $isi(['poin' => 46]))->assertSessionHasErrorsIn('koreksiPoin', 'poin');
        $this->post($url, $isi(['alasan' => '']))->assertSessionHasErrorsIn('koreksiPoin', 'alasan');
        $this->post($url, $isi(['poin' => -5]))->assertSessionHasErrorsIn('koreksiPoin', 'poin');
        $this->assertSame(45, $this->member->fresh()->saldo_poin);

        // Hanya akun pelanggan yang bisa dikoreksi, dan hanya oleh owner
        $this->post(route('owner.pelanggan.poin', $this->owner), $isi([]))->assertForbidden();
        $this->actingAs(User::factory()->kasir()->create())->post($url, $isi([]))->assertForbidden();
        $this->actingAs($this->member)->post($url, $isi([]))->assertForbidden();
        $this->assertSame(2, MutasiPoin::count());
    }

    public function test_owner_punya_jalan_ke_kasir_dan_kembali(): void
    {
        $this->actingAs($this->owner)->get(route('owner.dashboard'))->assertOk()->assertSee('Buka Kasir');
        $this->get(route('kasir.pos'))->assertOk()->assertSee(route('owner.dashboard'));
        $this->actingAs(User::factory()->kasir()->create())->get(route('kasir.pos'))->assertOk()->assertDontSee(route('owner.dashboard'));
    }

    public function test_password_pendek_ditolak_dan_pencarian(): void
    {
        $this->actingAs($this->owner)->put(route('owner.pengguna.password', $this->member), ['password' => 'pendek'])
            ->assertSessionHasErrorsIn('aturPassword', 'password');
        $this->assertNull($this->member->fresh()->password);

        User::factory()->create(['nama' => 'Pak Budi', 'no_hp' => '085700001111']);
        foreach (['siti', '0812-3456', '+62 812 3456'] as $q) {
            $this->get(route('owner.pelanggan', ['q' => $q]))->assertOk()->assertSee('Bu Siti')->assertDontSee('Pak Budi');
        }
        $this->get(route('owner.pelanggan', ['q' => '%']))->assertOk()->assertSee('tidak ditemukan');
        $this->get(route('owner.pelanggan'))->assertDontSee($this->owner->no_hp); // hanya akun pelanggan
    }
}
