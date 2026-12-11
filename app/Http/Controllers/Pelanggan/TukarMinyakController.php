<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\MutasiPoin;
use App\Models\SetoranMinyak;
use App\Support\Toko;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** K3 + J3: syarat & tarif (publik), saldo dan riwayat setoran/mutasi poin (hanya milik pelanggan yang login). */
class TukarMinyakController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $pelanggan = $user?->isPelanggan() ? $user : null;
        $tab = $request->query('riwayat') === 'poin' ? 'poin' : 'setoran';
        $setoran = $mutasi = null;

        if ($pelanggan) {
            // Hanya tab aktif yang di-query; selalu dibatasi pengguna_id = user login
            if ($tab === 'setoran') {
                $setoran = SetoranMinyak::where('pengguna_id', $pelanggan->id)->latest('id')->paginate(10)->withQueryString();
            } else {
                $mutasi = MutasiPoin::where('pengguna_id', $pelanggan->id)->latest('id')->paginate(10)->withQueryString();
            }
        }

        return view('pelanggan.tukar-minyak', [
            'pengaturan' => Toko::pengaturan(),
            'pelanggan' => $pelanggan ? ['nama' => $pelanggan->nama, 'no_hp' => $pelanggan->no_hp, 'saldo_poin' => (int) $pelanggan->saldo_poin] : null,
            'tabRiwayat' => $tab,
            'paginator' => $setoran ?? $mutasi,
            'setoran' => $setoran ? $setoran->getCollection()->map(fn (SetoranMinyak $s) => [
                'id' => $s->id, 'created_at' => $s->created_at->toDateTimeString(), 'berat_gram' => $s->berat_gram, 'tarif_per_kg' => $s->tarif_per_kg,
                'nilai' => $s->nilai, 'poin' => $s->poin, 'status' => $s->status, 'alasan_tolak' => $s->alasan_tolak,
            ])->all() : [],
            'mutasi' => $mutasi ? $mutasi->getCollection()->map(fn (MutasiPoin $m) => [
                'created_at' => $m->created_at->toDateTimeString(), 'jenis' => $m->jenis, 'poin' => $m->poin,
                'saldo_akhir' => $m->saldo_akhir, 'catatan' => $m->catatan,
            ])->all() : [],
        ]);
    }
}
