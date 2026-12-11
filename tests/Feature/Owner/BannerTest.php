<?php

namespace Tests\Feature\Owner;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    private function gambar(string $nama = 'promo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function data(array $timpa = []): array
    {
        return $timpa + [
            'judul' => 'Tukar Minyak Jadi Poin', 'tautan' => '/tukar-minyak', 'urutan' => 1, 'aktif' => 1,
            'mulai_tayang' => today()->toDateString(), 'selesai_tayang' => '', 'gambar' => $this->gambar(),
        ];
    }

    public function test_tambah_ganti_gambar_dan_hapus_membersihkan_file(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('owner.banner.store'), $this->data())->assertSessionHasNoErrors();
        $banner = Banner::sole();
        $lama = $banner->gambar;
        Storage::disk('public')->assertExists($lama);
        $this->assertSame($owner->id, $banner->dibuat_oleh);
        $this->actingAs($owner)->get(route('owner.banner'))->assertOk()->assertSee('Tukar Minyak Jadi Poin');

        $this->actingAs($owner)->put(route('owner.banner.update', $banner), $this->data(['gambar' => $this->gambar('baru.png')]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($lama);
        $baru = $banner->fresh()->gambar;

        $this->actingAs($owner)->delete(route('owner.banner.destroy', $banner))->assertRedirect();
        Storage::disk('public')->assertMissing($baru);
        $this->assertModelMissing($banner);
    }

    public function test_tautan_luar_dan_svg_ditolak(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();

        foreach (['https://phishing.example', '//phishing.example', 'javascript:alert(1)'] as $tautan) {
            $this->actingAs($owner)->post(route('owner.banner.store'), $this->data(['tautan' => $tautan]))->assertSessionHasErrors('tautan');
        }
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($owner)->post(route('owner.banner.store'), $this->data(['gambar' => $svg]))->assertSessionHasErrors('gambar');
        $this->assertSame(0, Banner::count());
    }

    public function test_scope_tayang_hanya_aktif_dalam_periode(): void
    {
        $owner = User::factory()->owner()->create();
        $buat = fn (array $a) => Banner::forceCreate($a + ['judul' => 'B', 'gambar' => 'banner/x.png', 'urutan' => 1, 'aktif' => true, 'mulai_tayang' => today()->subDay(), 'dibuat_oleh' => $owner->id]);
        $tayang = $buat([]);
        $buat(['aktif' => false]);
        $buat(['mulai_tayang' => today()->addDay()]);
        $buat(['selesai_tayang' => today()->subDay(), 'mulai_tayang' => today()->subDays(5)]);

        $this->assertSame([$tayang->id], Banner::tayang()->pluck('id')->all());
        $this->assertSame('tayang', $tayang->status);
    }

    public function test_kasir_tidak_bisa_mengubah_banner(): void
    {
        $this->actingAs(User::factory()->kasir()->create())->post(route('owner.banner.store'), $this->data())->assertForbidden();
    }
}
