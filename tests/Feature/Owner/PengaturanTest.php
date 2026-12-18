<?php

namespace Tests\Feature\Owner;

use App\Models\Pengaturan;
use App\Models\User;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
        $this->owner = User::factory()->owner()->create();
    }

    public function test_simpan_ongkir_membersihkan_format_rupiah(): void
    {
        $this->actingAs($this->owner)->put(route('owner.pengaturan.ongkir'), [
            'tarif_ongkir_per_km' => '6.000', 'tarif_ongkir_per_kg' => '0', 'minimal_order' => '75.000',
            'jarak_maks_km' => '8', 'lat_toko' => '-6.5538989', 'lng_toko' => '107.7679556',
        ])->assertRedirect(route('owner.pengaturan').'#ongkir');

        $this->assertSame('6000', Pengaturan::nilai('tarif_ongkir_per_km'));
        $this->assertSame('75000', Pengaturan::nilai('minimal_order'));
    }

    public function test_nilai_poin_nol_dan_jam_tutup_sebelum_buka_ditolak(): void
    {
        $this->actingAs($this->owner)->put(route('owner.pengaturan.poin'), [
            'tarif_minyak_per_kg' => '8.000', 'nilai_poin_rupiah' => '0', 'minimal_tukar_poin' => '8',
        ])->assertSessionHasErrors('nilai_poin_rupiah');

        $this->actingAs($this->owner)->put(route('owner.pengaturan.toko'), [
            'nama_toko' => 'Sumber Hemart', 'wa_toko' => '+62 812-2000-1001', 'alamat_toko' => 'Subang',
            'jam_buka' => '21:00', 'jam_tutup' => '07:00', 'jam_pesan_terakhir' => '20:00',
        ])->assertSessionHasErrors('jam_tutup');
    }

    public function test_qris_disimpan_dengan_nama_acak(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($this->owner)->put(route('owner.pengaturan.pembayaran'), [
            'gambar_qris' => UploadedFile::fake()->createWithContent('qris toko.png', $png),
        ])->assertSessionHasNoErrors();

        $path = Pengaturan::nilai('gambar_qris');
        $this->assertStringStartsWith('qris/', $path);
        $this->assertStringNotContainsString('qris toko', $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->owner)->put(route('owner.pengaturan.pembayaran'))->assertSessionHasErrors('gambar_qris');
        $this->assertSame($path, Pengaturan::nilai('gambar_qris'));
    }

    public function test_daftar_pengantar_dirapikan_dan_hanya_owner(): void
    {
        $simpan = fn (?string $isi) => $this->actingAs($this->owner)->put(route('owner.pengaturan.pengantar'), ['daftar_pengantar' => $isi]);
        $simpan("  Asep \r\n\r\nPak   Dedi\nasep\n")->assertSessionHasNoErrors();
        $this->assertSame(['Asep', 'Pak Dedi'], \App\Support\Toko::pengantar());
        $this->actingAs($this->owner)->get(route('owner.pengaturan'))->assertOk()->assertSee('Pak Dedi');

        $simpan(str_repeat('x', 101))->assertSessionHasErrors('daftar_pengantar');
        $simpan('')->assertSessionHasNoErrors();
        $this->assertSame([], \App\Support\Toko::pengantar());

        $this->actingAs(User::factory()->kasir()->create())->put(route('owner.pengaturan.pengantar'), ['daftar_pengantar' => 'Budi'])->assertForbidden();
    }

    public function test_tambah_kasir_selalu_berperan_kasir_walau_dikirim_owner(): void
    {
        $this->actingAs($this->owner)->post(route('owner.staf.store'), [
            'nama' => 'Dewi', 'no_hp' => '0813-2200-4512', 'peran' => 'owner',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $kasir = User::where('no_hp', '081322004512')->sole();
        $this->assertSame('kasir', $kasir->peran);
        $this->assertTrue(Hash::check('rahasia123', $kasir->password));
    }

    public function test_status_hanya_untuk_kasir_dan_menonaktifkan_memutus_login(): void
    {
        $kasir = User::factory()->kasir()->create();
        $ownerLain = User::factory()->owner()->create();

        $this->actingAs($this->owner)->patch(route('owner.staf.status', $ownerLain))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('owner.staf.status', $this->owner))->assertForbidden();

        $this->actingAs($this->owner)->patch(route('owner.staf.status', $kasir))->assertRedirect();
        $this->assertFalse($kasir->fresh()->aktif);
    }

    public function test_kasir_tidak_bisa_membuka_pengaturan(): void
    {
        $this->actingAs(User::factory()->kasir()->create())->get(route('owner.pengaturan'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('owner.pengaturan'))->assertOk()->assertSee('Nomor WhatsApp Toko');
    }
}
