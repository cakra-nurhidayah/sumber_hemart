<?php

namespace Tests\Feature\Kasir;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_cari_hanya_mengembalikan_pelanggan_aktif(): void
    {
        $kasir = User::factory()->kasir()->create(['no_hp' => '081299990001']);
        User::factory()->create(['nama' => 'Siti Aminah', 'no_hp' => '081299990002']);
        User::factory()->nonaktif()->create(['no_hp' => '081299990003']);

        $this->actingAs($kasir)->getJson(route('kasir.member.cari', ['no_hp' => '9999']))
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.nama', 'Siti Aminah');

        $this->actingAs($kasir)->getJson(route('kasir.member.cari', ['no_hp' => '99']))->assertOk()->assertJsonCount(0); // < 4 angka
    }

    public function test_daftar_member_walk_in_tanpa_password_dan_nomor_ganda_ditolak(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->postJson(route('kasir.member.store'), ['nama' => 'Budi', 'no_hp' => '+62 812-3456-7000'])
            ->assertCreated()->assertJsonPath('no_hp', '081234567000')->assertJsonPath('saldo_poin', 0);

        $member = User::where('no_hp', '081234567000')->sole();
        $this->assertSame('pelanggan', $member->peran);
        $this->assertNull($member->password);

        $this->actingAs($kasir)->postJson(route('kasir.member.store'), ['nama' => 'Budi Lagi', 'no_hp' => '081234567000'])
            ->assertUnprocessable()->assertJsonValidationErrors('no_hp');

        // Mass assignment peran diabaikan
        $this->actingAs($kasir)->postJson(route('kasir.member.store'), ['nama' => 'Coba', 'no_hp' => '081234567001', 'peran' => 'owner'])->assertCreated();
        $this->assertSame('pelanggan', User::where('no_hp', '081234567001')->value('peran'));
    }

    public function test_pelanggan_tidak_bisa_mencari_atau_mendaftarkan_member(): void
    {
        $pelanggan = User::factory()->create();

        $this->actingAs($pelanggan)->getJson(route('kasir.member.cari', ['no_hp' => '0812']))->assertForbidden();
        $this->actingAs($pelanggan)->postJson(route('kasir.member.store'), ['nama' => 'X', 'no_hp' => '081200001111'])->assertForbidden();
    }
}
