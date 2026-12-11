<?php

namespace App\Support;

use App\Models\Varian;
use Illuminate\Support\Str;

/** SKU otomatis untuk varian yang tidak punya SKU (data mitra tidak punya SKU). Format: SH-SMB-0001. */
class Sku
{
    /** @param  array<string, true>  $dipesan  SKU yang sudah dipakai di request/impor yang sama tapi belum tersimpan */
    public static function buat(?string $namaKategori, array $dipesan = []): string
    {
        $kode = strtoupper(substr(preg_replace('/[^a-z]/i', '', Str::ascii($namaKategori ?? '')) ?: 'PRD', 0, 3));
        $awalan = "SH-{$kode}-";

        $terakhir = Varian::where('sku', 'like', $awalan.'%')->pluck('sku')
            ->merge(array_keys($dipesan))
            ->filter(fn ($sku) => str_starts_with($sku, $awalan))
            ->map(fn ($sku) => (int) substr($sku, strlen($awalan)))
            ->max() ?? 0;

        return $awalan.str_pad((string) ($terakhir + 1), 4, '0', STR_PAD_LEFT);
    }
}
