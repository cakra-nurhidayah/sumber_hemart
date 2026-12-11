<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasukTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkun(string $peran, bool $aktif = true): User
    {
        return User::factory()->create([
            'no_hp' => '081200000099',
            'password' => Hash::make('rahasia123'),
            'peran' => $peran,
            'aktif' => $aktif,
        ]);
    }

    public function test_tamu_yang_membuka_halaman_owner_diarahkan_ke_masuk(): void
    {
        $this->get('/owner')->assertRedirect('/masuk');
    }

    public function test_owner_bisa_masuk_dengan_no_hp_berformat_dan_diarahkan_ke_owner(): void
    {
        $this->buatAkun(User::PERAN_OWNER);

        $this->post('/masuk', ['no_hp' => '+62 812-0000-0099', 'password' => 'rahasia123'])
            ->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticated();
        $this->get('/owner')->assertOk();
    }

    public function test_kasir_ditolak_di_halaman_owner(): void
    {
        $kasir = $this->buatAkun(User::PERAN_KASIR);

        $this->actingAs($kasir)->get('/owner/produk')->assertForbidden();
    }

    public function test_password_salah_memberi_pesan_umum(): void
    {
        $this->buatAkun(User::PERAN_OWNER);

        $this->from('/masuk')->post('/masuk', ['no_hp' => '081200000099', 'password' => 'salah'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['no_hp' => 'Nomor HP atau password salah.']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        $this->buatAkun(User::PERAN_OWNER, aktif: false);

        $this->post('/masuk', ['no_hp' => '081200000099', 'password' => 'rahasia123'])->assertSessionHasErrors('no_hp');
        $this->assertGuest();
    }

    public function test_owner_yang_dinonaktifkan_saat_sesi_berjalan_langsung_dikeluarkan(): void
    {
        $owner = $this->buatAkun(User::PERAN_OWNER);
        $owner->forceFill(['aktif' => false])->save();

        $this->actingAs($owner)->get('/owner')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_keluar_mengakhiri_sesi(): void
    {
        $this->actingAs($this->buatAkun(User::PERAN_OWNER))->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
