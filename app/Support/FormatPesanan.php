<?php

namespace App\Support;

use App\Models\Penjualan;

/**
 * Bentuk array pesanan online untuk view pelanggan dan kasir (key mengikuti kolom skema v2).
 * Relasi wajib di-eager-load: detail, pembayaran, riwayatStatus.pengubah (kasir), pelanggan (kasir).
 */
class FormatPesanan
{
    /** @return array<string, mixed> */
    public static function data(Penjualan $p): array
    {
        $bayar = $p->pembayaran->sortByDesc('id')->first(); // skema boleh beberapa pembayaran; yang dipakai yang terakhir

        return [
            'id' => $p->id,
            'no_faktur' => $p->no_faktur,
            'kanal' => $p->kanal,
            'created_at' => $p->created_at->toDateTimeString(),
            'status' => $p->status,
            'pengambilan' => $p->pengambilan,
            'pelanggan_nama' => $p->nama_penerima ?? ($p->relationLoaded('pelanggan') ? $p->pelanggan?->nama : null) ?? '-',
            'nama_penerima' => $p->nama_penerima,
            'no_hp_penerima' => $p->no_hp_penerima,
            'alamat_antar' => $p->alamat_antar,
            'jarak_km' => $p->jarak_km !== null ? (float) $p->jarak_km : null,
            'catatan' => $p->catatan,
            'nama_pengantar' => $p->nama_pengantar,
            'subtotal' => $p->subtotal,
            'ongkir' => $p->ongkir,
            'alasan_ongkir' => $p->alasan_ongkir,
            'potongan_poin' => $p->potongan_poin,
            'total' => $p->total,
            'batas_bayar' => $p->batas_bayar?->toDateTimeString(),
            'alasan_batal' => $p->alasan_batal,
            'pembayaran' => [
                'metode' => $bayar?->metode ?? 'cod',
                'status' => $bayar?->status ?? 'menunggu',
                'alasan_tolak' => $bayar?->alasan_tolak,
            ],
            'detail' => $p->detail->map(fn ($d) => [
                'varian_id' => $d->varian_id,
                'satuan_id' => $d->satuan_id,
                'nama_barang' => $d->nama_barang,
                'nama_satuan' => $d->nama_satuan,
                'jumlah' => $d->jumlah,
                'harga' => $d->harga,
                'subtotal' => $d->subtotal,
            ])->all(),
            'riwayat_status' => $p->riwayatStatus->sortBy('id')->map(fn ($r) => [
                'ke_status' => $r->ke_status,
                'created_at' => $r->created_at->toDateTimeString(),
                'catatan' => $r->catatan,
                'oleh' => $r->relationLoaded('pengubah') ? ($r->pengubah?->nama ?? 'Sistem') : null,
            ])->values()->all(),
        ];
    }
}
