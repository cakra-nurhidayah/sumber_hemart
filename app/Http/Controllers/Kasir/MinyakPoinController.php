<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kasir\SetoranMinyakRequest;
use App\Http\Requests\Kasir\TarikPoinRequest;
use App\Models\MutasiPoin;
use App\Models\SetoranMinyak;
use App\Models\User;
use App\Services\PoinService;
use App\Support\TokenForm;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Minyak & Poin di kasir: K2 setoran minyak (+ J1 poin) dan J2b tukar poin tunai. Kasir tidak bisa mengubah tarif. */
class MinyakPoinController extends Controller
{
    public function __construct(private PoinService $poin) {}

    public function index(Request $request): View
    {
        $hariIni = [today(), today()->endOfDay()];

        // Setelah simpan, member yang sama tetap terpilih (saldo terbaru) supaya bisa langsung lanjut tukar
        // (juga saat validasi gagal, lewat old input). ?member= dari tombol "Tukar Poin" di halaman Pelanggan owner.
        $idMember = (int) (session('member_id') ?? $request->old('pelanggan_id') ?? $request->integer('member'));
        $memberAwal = $idMember ? User::where('peran', User::PERAN_PELANGGAN)->where('aktif', true)->find($idMember, ['id', 'nama', 'no_hp', 'saldo_poin']) : null;

        return view('kasir.minyak-poin', [
            'hariIni' => today()->toDateString(),
            'pengaturan' => Toko::pengaturan(),
            'memberAwal' => $memberAwal ? ['id' => $memberAwal->id, 'nama' => $memberAwal->nama, 'no_hp' => $memberAwal->no_hp, 'saldo_poin' => (int) $memberAwal->saldo_poin] : null,
            'setoranHariIni' => SetoranMinyak::with('pengguna:id,nama')->whereBetween('created_at', $hariIni)->latest('id')->get()
                ->map(fn (SetoranMinyak $s) => [
                    'id' => $s->id, 'created_at' => $s->created_at->toDateTimeString(), 'pelanggan_nama' => $s->pengguna->nama,
                    'berat_gram' => $s->berat_gram, 'tarif_per_kg' => $s->tarif_per_kg, 'nilai' => $s->nilai, 'poin' => $s->poin,
                    'status' => $s->status, 'alasan_tolak' => $s->alasan_tolak,
                ])->all(),
            'tukarHariIni' => MutasiPoin::with('pengguna:id,nama')->where('jenis', 'tarik')->whereBetween('created_at', $hariIni)->latest('id')->get()
                ->map(fn (MutasiPoin $m) => [
                    'id' => $m->id, 'created_at' => $m->created_at->toDateTimeString(), 'pelanggan_nama' => $m->pengguna->nama,
                    'poin' => abs($m->poin), 'nilai_rupiah' => (int) $m->nilai_rupiah,
                ])->all(),
            'tokenForm' => TokenForm::buat(),
        ]);
    }

    public function setor(SetoranMinyakRequest $request): RedirectResponse
    {
        $data = $request->validated();

        return $this->sekali($data['token_form'], 'setoran', (int) $data['pelanggan_id'], function () use ($data, $request) {
            $s = $this->poin->setor((int) $data['pelanggan_id'], (int) $data['berat_gram'], $data['status'] === 'diterima', $data['alasan_tolak'] ?? null, $request->user()->id);

            return $s->status === 'diterima' ? "Setoran disimpan: +{$s->poin} poin." : 'Setoran ditolak dicatat (0 poin).';
        });
    }

    public function tarik(TarikPoinRequest $request): RedirectResponse
    {
        $data = $request->validated();

        return $this->sekali($data['token_form'], 'tukar', (int) $data['pelanggan_id'], function () use ($data, $request) {
            $m = $this->poin->tarik((int) $data['pelanggan_id'], (int) $data['poin'], $request->user()->id);

            return 'Penukaran dicatat: '.abs($m->poin).' poin = Rp '.number_format($m->nilai_rupiah, 0, ',', '.').'.';
        });
    }

    /** Token sekali pakai: klik ganda / refresh setelah POST tidak mencatat dua kali. Gagal → token dilepas lagi. */
    private function sekali(string $token, string $tab, int $memberId, callable $aksi): RedirectResponse
    {
        if (! TokenForm::pakai($token)) {
            return redirect()->route('kasir.minyak-poin', ['tab' => $tab])->with('member_id', $memberId);
        }

        try {
            $pesan = $aksi();
        } catch (Throwable $e) {
            TokenForm::lepas($token);
            throw $e;
        }

        return redirect()->route('kasir.minyak-poin', ['tab' => $tab])->with(['status' => $pesan, 'member_id' => $memberId]);
    }
}
