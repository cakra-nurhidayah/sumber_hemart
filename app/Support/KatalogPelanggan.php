<?php

namespace App\Support;

use App\Models\Produk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Query + format produk untuk halaman pelanggan (beranda, katalog, detail).
 * Yang tampil: produk aktif yang punya minimal satu varian aktif dengan satuan aktif. Stok dalam satuan terkecil.
 */
class KatalogPelanggan
{
    public static function query(): Builder
    {
        return Produk::query()
            ->where('produk.aktif', true)
            ->whereHas('varian', fn ($v) => $v->where('aktif', true)->whereHas('satuan', fn ($s) => $s->where('aktif', true)))
            ->with([
                'varian' => fn ($v) => $v->where('aktif', true)->whereHas('satuan', fn ($s) => $s->where('aktif', true))
                    ->orderBy('id')->select('id', 'produk_id', 'ukuran', 'stok', 'stok_minimum'),
                'varian.satuan' => fn ($s) => $s->where('aktif', true)->orderByDesc('utama')->orderBy('isi')
                    ->select('id', 'varian_id', 'nama', 'isi', 'harga', 'utama'),
            ]);
    }

    /** Kolom bantu untuk urutan: ada_stok, harga_min (satuan utama termurah), terjual (30 hari, transaksi selesai). */
    public static function denganKolomUrut(Builder $q): Builder
    {
        return $q->select('produk.*')
            ->selectSub(
                DB::table('varian')->selectRaw('COUNT(*) > 0')
                    ->whereColumn('varian.produk_id', 'produk.id')->where('varian.aktif', true)->where('varian.stok', '>', 0),
                'ada_stok'
            )
            ->selectSub(
                DB::table('satuan')->join('varian', 'varian.id', '=', 'satuan.varian_id')->selectRaw('MIN(satuan.harga)')
                    ->whereColumn('varian.produk_id', 'produk.id')->where('varian.aktif', true)->where('satuan.aktif', true)->where('satuan.utama', true),
                'harga_min'
            )
            ->selectSub(self::subTerjual(), 'terjual');
    }

    private static function subTerjual()
    {
        return DB::table('penjualan_detail')
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_detail.penjualan_id')
            ->join('varian', 'varian.id', '=', 'penjualan_detail.varian_id')
            ->selectRaw('COALESCE(SUM(penjualan_detail.jumlah_stok), 0)')
            ->whereColumn('varian.produk_id', 'produk.id')
            ->where('penjualan.status', 'selesai')
            ->where('penjualan.selesai_pada', '>=', now()->subDays(30));
    }

    /** @return array<string, mixed> bentuk yang dipakai x-pelanggan.kartu-produk dan detail produk */
    public static function format(Produk $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'brand' => $p->merek,
            'kategori_id' => $p->kategori_id,
            'foto' => $p->foto ? Storage::disk('public')->url($p->foto) : null,
            'deskripsi' => $p->deskripsi,
            'terjual' => (int) ($p->terjual ?? 0),
            'varian' => $p->varian->map(fn ($v) => [
                'id' => $v->id,
                'ukuran' => $v->ukuran ?: '—',
                'stok' => $v->stok,
                'stok_minimum' => $v->stok_minimum,
                'satuan' => $v->satuan->map(fn ($s) => [
                    'id' => $s->id, 'nama' => $s->nama, 'isi' => $s->isi, 'harga' => $s->harga, 'utama' => (bool) $s->utama,
                ])->all(),
            ])->all(),
        ];
    }
}
