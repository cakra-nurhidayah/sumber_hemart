<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Varian;
use App\Support\VarianKasir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint JSON pencarian varian untuk POS (E1, E2).
 * - ?q=  : barcode / SKU persis diurutkan paling atas, lalu nama / merek / ukuran / SKU mirip. Maks 20.
 * - ?ids=1,2,3 : ambil ulang varian tertentu (keranjang yang dipulihkan dari sessionStorage) dengan stok & harga terbaru.
 */
class VarianKasirController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($i) => (int) $i)->filter(fn ($i) => $i > 0)->unique()->take(100)->values();

        if ($ids->isNotEmpty()) {
            $hasil = VarianKasir::query()->whereIn('id', $ids)->get();

            return response()->json($hasil->map(fn (Varian $v) => VarianKasir::data($v))->values());
        }

        $q = trim((string) $request->query('q', ''));
        if ($q === '' || mb_strlen($q) > 100) {
            return response()->json([]);
        }
        $like = '%'.addcslashes($q, '%_\\').'%';

        $hasil = VarianKasir::query()
            ->where(fn ($w) => $w
                ->where('sku', $q)
                ->orWhereHas('barcode', fn ($b) => $b->where('kode', $q))
                ->orWhere('sku', 'like', $like)
                ->orWhere('ukuran', 'like', $like)
                ->orWhereHas('produk', fn ($p) => $p->where('nama', 'like', $like)->orWhere('merek', 'like', $like)))
            ->limit(40)
            ->get()
            ->map(fn (Varian $v) => VarianKasir::data($v) + [
                'persis' => strcasecmp($v->sku, $q) === 0 || $v->satuan->contains(fn ($s) => $s->barcode->contains('kode', $q)),
            ])
            ->sortByDesc('persis')
            ->take(20)
            ->values();

        return response()->json($hasil);
    }
}
