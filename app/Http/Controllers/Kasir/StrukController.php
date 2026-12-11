<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use Illuminate\View\View;

/**
 * Struk (E4–E6). Satu view untuk dua jalur:
 * - kasir(): staf (kasir/owner) mencetak / cetak ulang, lewat grup route kasir.
 * - digital(): pelanggan membuka dari WA; hanya lewat signed URL (middleware `signed`), tanpa login.
 */
class StrukController extends Controller
{
    public function kasir(Penjualan $penjualan): View
    {
        return $this->tampil($penjualan, false);
    }

    public function digital(Penjualan $penjualan): View
    {
        return $this->tampil($penjualan, true);
    }

    private function tampil(Penjualan $p, bool $digital): View
    {
        $p->load([
            'detail:id,penjualan_id,nama_barang,nama_satuan,jumlah,harga,subtotal',
            'pembayaran:id,penjualan_id,metode,jumlah,uang_diterima',
            'pelanggan:id,nama',
            'kasir:id,nama',
            'mutasiPoin:id,penjualan_id,jenis,poin,saldo_akhir',
        ]);

        $bayar = $p->pembayaran->first();
        $pakai = $p->mutasiPoin->firstWhere('jenis', 'pakai');

        return view('kasir.struk', [
            'digital' => $digital,
            'toko' => [
                'nama' => Pengaturan::nilai('nama_toko', 'Sumber Hemart'),
                'alamat' => Pengaturan::nilai('alamat_toko'),
                'no_hp' => Pengaturan::nilai('wa_toko'),
            ],
            'penjualan' => [
                'id' => $p->id,
                'no_faktur' => $p->no_faktur,
                'kanal' => $p->kanal,
                'created_at' => $p->created_at->toDateTimeString(),
                'kasir_nama' => $p->kasir?->nama ?? '-',
                // Saldo poin di struk = saldo SETELAH transaksi ini (dari mutasi), bukan saldo hari ini,
                // supaya cetak ulang tetap sama. Tanpa pemakaian poin, baris sisa poin tidak dicetak.
                'pelanggan' => $p->pelanggan ? ['nama' => $p->pelanggan->nama, 'saldo_poin' => $pakai?->saldo_akhir] : null,
                'detail' => $p->detail->map(fn ($d) => [
                    'nama_barang' => $d->nama_barang,
                    'nama_satuan' => $d->nama_satuan,
                    'jumlah' => $d->jumlah,
                    'harga' => $d->harga,
                    'subtotal' => $d->subtotal,
                ])->all(),
                'subtotal' => $p->subtotal,
                'ongkir' => $p->ongkir,
                'potongan_poin' => $p->potongan_poin,
                'poin_dipakai' => $pakai ? abs($pakai->poin) : 0,
                'total' => $p->total,
                'pembayaran' => [
                    'metode' => $bayar?->metode ?? '-',
                    'jumlah' => $bayar?->jumlah ?? $p->total,
                    'uang_diterima' => $bayar?->uang_diterima,
                ],
                'status' => $p->status,
            ],
        ]);
    }
}
