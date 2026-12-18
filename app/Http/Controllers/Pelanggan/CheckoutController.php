<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\CheckoutRequest;
use App\Services\PenjualanService;
use App\Support\Keranjang;
use App\Support\TokenForm;
use App\Support\Toko;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        ['baris' => $baris] = Keranjang::baris();
        if ($baris === []) {
            return redirect()->route('pelanggan.keranjang')->with('status', 'Keranjang masih kosong.');
        }

        // Jumlah melebihi stok (dihitung per varian lintas satuan) → perbaiki dulu di keranjang
        $terpakai = [];
        foreach ($baris as $b) {
            $terpakai[$b['varian_id']] = ($terpakai[$b['varian_id']] ?? 0) + $b['jumlah'] * $b['isi'];
        }
        foreach ($baris as $b) {
            if ($terpakai[$b['varian_id']] > $b['stok']) {
                return redirect()->route('pelanggan.keranjang')->withErrors(['item' => 'Stok '.$b['nama'].' '.$b['ukuran'].' tidak cukup. Ubah jumlahnya dulu.']);
            }
        }

        $user = $request->user();

        return view('pelanggan.checkout', [
            'pengaturan' => Toko::pengaturan(),
            'metodeTersedia' => Toko::metodeOnline(),
            'pelanggan' => ['nama' => $user->nama, 'no_hp' => $user->no_hp, 'saldo_poin' => $user->saldo_poin],
            'alamat' => $user->alamat()->orderByDesc('utama')->orderBy('id')->get()->map(fn ($a) => AkunController::formatAlamat($a))->all(),
            'sudahTutup' => Toko::sudahTutup(),
            'item' => array_map(fn ($b) => [
                'nama' => trim($b['nama'].' '.$b['ukuran']),
                'foto' => $b['foto'],
                'ikon' => $b['ikon'],
                'nama_satuan' => $b['nama_satuan'],
                'jumlah' => $b['jumlah'],
                'subtotal' => $b['jumlah'] * $b['harga'],
            ], $baris),
            'tokenForm' => TokenForm::buat(),
        ]);
    }

    public function store(CheckoutRequest $request, PenjualanService $service): RedirectResponse
    {
        $token = $request->validated('token_form');
        if (! TokenForm::pakai($token)) {
            return redirect()->route('pelanggan.pesanan')->with('status', 'Pesanan ini sudah dikirim. Cek daftar pesananmu.');
        }

        try {
            $penjualan = $service->buatOnline([
                'item' => array_map(fn ($satuanId, $jumlah) => ['satuan_id' => $satuanId, 'jumlah' => $jumlah], array_keys(Keranjang::isi()), Keranjang::isi()),
                'pengambilan' => $request->validated('pengambilan'),
                'alamat_id' => $request->validated('alamat_id'),
                'catatan' => $request->validated('catatan'),
                'metode' => $request->validated('metode'),
                'poin' => (int) $request->validated('poin_dipakai', 0),
            ], $request->user());
        } catch (Throwable $e) {
            TokenForm::lepas($token); // gagal → form yang sama boleh dikirim lagi setelah diperbaiki
            throw $e;
        }

        Keranjang::kosongkan();

        return $penjualan->status === 'menunggu_pembayaran'
            ? redirect()->route('pelanggan.bayar', $penjualan->id)->with('status', "Pesanan {$penjualan->no_faktur} dibuat. Selesaikan pembayaran.")
            : redirect()->route('pelanggan.pesanan.detail', $penjualan->id)->with('status', "Pesanan {$penjualan->no_faktur} berhasil dibuat.");
    }
}
