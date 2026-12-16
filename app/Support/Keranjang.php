<?php

namespace App\Support;

use App\Models\Satuan;
use Illuminate\Support\Facades\Storage;

/**
 * Keranjang online di session (keputusan 9 Des: tanpa tabel). Isi session hanya [satuan_id => jumlah];
 * nama, harga, dan stok selalu diambil ulang dari database saat ditampilkan, dan dihitung ulang lagi saat checkout.
 */
class Keranjang
{
    private const KUNCI = 'keranjang';

    public const MAKS_BARIS = 50;

    /** @return array<int, int> satuan_id => jumlah */
    public static function isi(): array
    {
        return array_map('intval', session(self::KUNCI, []));
    }

    public static function jumlahBaris(): int
    {
        return count(self::isi());
    }

    public static function simpan(int $satuanId, int $jumlah): void
    {
        $isi = self::isi();
        if ($jumlah <= 0) {
            unset($isi[$satuanId]);
        } else {
            $isi[$satuanId] = $jumlah;
        }
        session([self::KUNCI => $isi]);
    }

    public static function kosongkan(): void
    {
        session()->forget(self::KUNCI);
    }

    /** Satuan yang masih bisa dijual online: satuan, varian, produk aktif. */
    public static function querySatuan()
    {
        return Satuan::query()
            ->with(['varian:id,produk_id,ukuran,stok,aktif', 'varian.produk:id,nama,merek,kategori_id,foto,aktif', 'varian.produk.kategori:id,ikon'])
            ->where('aktif', true)
            ->whereHas('varian', fn ($q) => $q->where('aktif', true)->whereHas('produk', fn ($p) => $p->where('aktif', true)));
    }

    /**
     * Baris keranjang dengan data terbaru. Baris yang produknya sudah tidak dijual dibuang dari session.
     *
     * @return array{baris: list<array<string, mixed>>, dibuang: int}
     */
    public static function baris(): array
    {
        $isi = self::isi();
        if ($isi === []) {
            return ['baris' => [], 'dibuang' => 0];
        }

        $satuan = self::querySatuan()->whereIn('id', array_keys($isi))->get()->keyBy('id');
        $baris = [];
        foreach ($isi as $satuanId => $jumlah) {
            $s = $satuan->get($satuanId);
            if (! $s) {
                continue;
            }
            $v = $s->varian;
            $baris[] = [
                'id' => $s->id, // id baris = satuan_id
                'produk_id' => $v->produk_id,
                'varian_id' => $v->id,
                'satuan_id' => $s->id,
                'nama' => $v->produk->nama,
                'brand' => $v->produk->merek,
                'ukuran' => $v->ukuran,
                'kategori_id' => $v->produk->kategori_id,
                'foto' => $v->produk->foto ? Storage::disk('public')->url($v->produk->foto) : null,
                'ikon' => $v->produk->kategori?->ikon ?: 'shopping_basket',
                'nama_satuan' => $s->nama,
                'isi' => $s->isi,
                'harga' => $s->harga,
                'jumlah' => $jumlah,
                'stok' => $v->stok,
            ];
        }

        $dibuang = count($isi) - count($baris);
        if ($dibuang > 0) {
            session([self::KUNCI => array_column($baris, 'jumlah', 'satuan_id')]);
        }

        return ['baris' => $baris, 'dibuang' => $dibuang];
    }
}
