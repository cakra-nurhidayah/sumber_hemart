<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tabel key-value `pengaturan`. Dibaca sekali per request (cache store `array`), dihapus saat disimpan.
 */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = ['kunci', 'nilai', 'keterangan'];

    /** @return array<string, string|null> */
    public static function semua(): array
    {
        return Cache::store('array')->rememberForever('pengaturan', fn () => static::query()->pluck('nilai', 'kunci')->all());
    }

    public static function nilai(string $kunci, mixed $default = null): mixed
    {
        $nilai = static::semua()[$kunci] ?? null;

        return ($nilai === null || $nilai === '') ? $default : $nilai;
    }

    public static function angka(string $kunci, int $default = 0): int
    {
        return (int) static::nilai($kunci, $default);
    }

    /** @param array<string, mixed> $data */
    public static function simpan(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $kunci => $nilai) {
                static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai === null ? null : (string) $nilai]);
            }
        });

        Cache::store('array')->forget('pengaturan');
    }
}
