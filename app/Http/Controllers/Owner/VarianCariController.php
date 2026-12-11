<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Varian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint JSON pencarian varian (nama / merek / ukuran / SKU / barcode), dipakai Barang Masuk,
 * Stok Keluar, dan Opname. Selalu mengembalikan stok terbaru. Barcode/SKU yang cocok persis diurutkan paling atas.
 */
class VarianCariController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '' || mb_strlen($q) > 100) {
            return response()->json([]);
        }
        $like = '%'.addcslashes($q, '%_\\').'%';

        $varian = Varian::query()
            ->with(['produk:id,nama,merek,kategori_id', 'barcode'])
            ->where('aktif', true)
            ->whereHas('produk', fn ($p) => $p->where('aktif', true))
            ->where(fn ($w) => $w
                ->where('sku', $q)
                ->orWhereHas('barcode', fn ($b) => $b->where('kode', $q))
                ->orWhere('sku', 'like', $like)
                ->orWhere('ukuran', 'like', $like)
                ->orWhereHas('produk', fn ($p) => $p->where('nama', 'like', $like)->orWhere('merek', 'like', $like)))
            ->limit(20)
            ->get()
            ->map(fn (Varian $v) => [
                'id' => $v->id,
                'nama' => $v->produk->nama,
                'ukuran' => $v->ukuran ?? '',
                'sku' => $v->sku,
                'barcode' => $v->barcode->pluck('kode')->values()->all(),
                'kategori_id' => $v->produk->kategori_id,
                'stok' => $v->stok,
                'harga_beli' => $v->harga_beli,
                'persis' => strcasecmp($v->sku, $q) === 0 || $v->barcode->contains('kode', $q),
            ])
            ->sortByDesc('persis')
            ->take(8)
            ->values();

        return response()->json($varian);
    }
}
