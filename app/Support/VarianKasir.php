<?php

namespace App\Support;

use App\Models\Varian;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bentuk data varian untuk layar kasir (grid awal POS + endpoint cari), supaya JS menerima format yang sama.
 * Hanya varian, produk, dan satuan yang aktif. Harga di sini hanya untuk tampilan: server menghitung ulang saat simpan.
 */
class VarianKasir
{
    public static function query(): Builder
    {
        return Varian::query()
            ->with([
                'produk:id,nama,merek,kategori_id',
                'satuan' => fn ($s) => $s->where('aktif', true)->orderByDesc('utama')->orderBy('isi')->with('barcode:id,satuan_id,kode'),
            ])
            ->where('aktif', true)
            ->whereHas('produk', fn ($p) => $p->where('aktif', true))
            ->whereHas('satuan', fn ($s) => $s->where('aktif', true));
    }

    public static function data(Varian $v): array
    {
        return [
            'id' => $v->id,
            'nama' => $v->produk->nama,
            'ukuran' => $v->ukuran ?? '',
            'sku' => $v->sku,
            'kategori_id' => $v->produk->kategori_id,
            'stok' => $v->stok,
            'stok_minimum' => $v->stok_minimum,
            'satuan' => $v->satuan->map(fn ($s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'isi' => $s->isi,
                'harga' => $s->harga,
                'utama' => (bool) $s->utama,
                'barcode' => $s->barcode->first()?->kode,              // dipakai kartu grid
                'barcodes' => $s->barcode->pluck('kode')->values()->all(), // semua kode, untuk scan
            ])->values()->all(),
        ];
    }
}
