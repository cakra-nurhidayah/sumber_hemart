<?php

namespace App\Services;

use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Varian;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Angka laporan owner, dipakai Beranda dan Laporan supaya konsisten.
 * Aturan: hanya penjualan berstatus "selesai", tanggal acuan selesai_pada (bukan created_at).
 * Omzet = subtotal barang (ongkir & potongan poin tidak dihitung) [Asumsi, catatan-backend 8].
 * Kanal "manual" (pesanan WA) digabung ke "online" karena UI hanya punya Kasir/Online [Asumsi].
 */
class LaporanService
{
    /** Transfer sudah tidak ditawarkan (17 Des 2026); labelnya tetap ada untuk transaksi lama. */
    private const METODE = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'cod' => 'COD'];

    public const BERJALAN = ['menunggu_pembayaran', 'baru', 'disiapkan', 'diantar', 'siap_diambil'];

    public function selesai(Carbon $dari, Carbon $sampai, ?string $kanal = null): Builder
    {
        return Penjualan::query()
            ->where('status', 'selesai')
            ->whereBetween('selesai_pada', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($kanal === 'kasir', fn ($q) => $q->where('kanal', 'kasir'))
            ->when($kanal === 'online', fn ($q) => $q->whereIn('kanal', ['online', 'manual']));
    }

    /**
     * Rekap per hari/bulan, baris kosong diisi 0 supaya grafik tidak bolong.
     *
     * @return list<array{tanggal: string, jumlah_transaksi: int, total_kasir: int, total_online: int}>
     */
    public function perPeriode(Carbon $dari, Carbon $sampai, string $periode, ?string $kanal = null): array
    {
        $bulanan = $periode === 'bulanan';
        $kunci = $bulanan ? "DATE_FORMAT(selesai_pada, '%Y-%m-01')" : 'DATE(selesai_pada)';

        $hasil = $this->selesai($dari, $sampai, $kanal)
            ->selectRaw("{$kunci} as tgl, COUNT(*) as jumlah,
                SUM(CASE WHEN kanal = 'kasir' THEN subtotal ELSE 0 END) as kasir,
                SUM(CASE WHEN kanal <> 'kasir' THEN subtotal ELSE 0 END) as online")
            ->groupByRaw($kunci)->get()->keyBy('tgl');

        $baris = [];
        for ($t = $bulanan ? $dari->copy()->startOfMonth() : $dari->copy(); $t->lte($sampai); $bulanan ? $t->addMonth() : $t->addDay()) {
            $r = $hasil[$t->toDateString()] ?? null;
            $baris[] = [
                'tanggal' => $t->toDateString(),
                'jumlah_transaksi' => (int) ($r->jumlah ?? 0),
                'total_kasir' => (int) ($r->kasir ?? 0),
                'total_online' => (int) ($r->online ?? 0),
            ];
        }

        return $baris;
    }

    /** Ringkasan + modal/laba. Item tanpa harga_modal tidak dianggap modal 0 (laba jadi terlalu besar), tapi dikeluarkan dari laba. */
    public function ringkasan(Carbon $dari, Carbon $sampai, ?string $kanal = null): array
    {
        $agregat = $this->selesai($dari, $sampai, $kanal)->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(subtotal), 0) as total,
            COALESCE(SUM(ongkir), 0) as ongkir, COALESCE(SUM(potongan_poin), 0) as potongan_poin')->first();
        $detail = PenjualanDetail::query()
            ->whereIn('penjualan_id', $this->selesai($dari, $sampai, $kanal)->select('id'))
            ->selectRaw('COALESCE(SUM(CASE WHEN harga_modal IS NOT NULL THEN harga_modal * jumlah_stok END), 0) as modal,
                COALESCE(SUM(CASE WHEN harga_modal IS NOT NULL THEN subtotal END), 0) as omzet_bermodal,
                SUM(CASE WHEN harga_modal IS NULL THEN 1 ELSE 0 END) as tanpa_modal')
            ->first();

        $jumlah = (int) $agregat->jumlah;
        $total = (int) $agregat->total;

        return [
            'total' => $total,
            'ongkir' => (int) $agregat->ongkir,
            'potongan_poin' => (int) $agregat->potongan_poin,
            'jumlah_transaksi' => $jumlah,
            'rata_rata' => $jumlah ? intdiv($total, $jumlah) : 0,
            'modal' => (int) $detail->modal,
            'laba_kotor' => (int) $detail->omzet_bermodal - (int) $detail->modal,
            'item_tanpa_modal' => (int) $detail->tanpa_modal,
        ];
    }

    /**
     * Isi file ekspor: satu baris per transaksi selesai + baris TOTAL yang sama dengan kartu ringkasan di halaman Laporan.
     * Modal/laba mengikuti aturan ringkasan(): item tanpa harga modal tidak ikut dihitung labanya.
     *
     * @return Generator<int, array<int, mixed>>
     */
    public function barisEkspor(Carbon $dari, Carbon $sampai, ?string $kanal = null): Generator
    {
        yield ['Tanggal', 'Jam', 'No Faktur', 'Kanal', 'Pelanggan', 'Kasir', 'Metode Bayar', 'Penjualan', 'Modal', 'Laba Kotor', 'Ongkir', 'Potongan Poin', 'Total Dibayar'];

        $detail = fn (string $kolom) => PenjualanDetail::selectRaw("SUM(CASE WHEN harga_modal IS NOT NULL THEN {$kolom} END)")
            ->whereColumn('penjualan_id', 'penjualan.id');
        $namaKanal = ['kasir' => 'Kasir', 'online' => 'Online', 'manual' => 'WA/Telepon'];

        $transaksi = $this->selesai($dari, $sampai, $kanal)
            ->select('penjualan.*')
            ->selectSub($detail('harga_modal * jumlah_stok'), 'modal')
            ->selectSub($detail('subtotal'), 'omzet_bermodal')
            ->with('pelanggan:id,nama', 'kasir:id,nama', 'pembayaran:id,penjualan_id,metode')
            ->orderBy('selesai_pada')->orderBy('id');

        foreach ($transaksi->lazy(500) as $p) {
            $metode = $p->pembayaran->sortByDesc('id')->first()?->metode;
            yield [
                $p->selesai_pada->format('Y-m-d'), $p->selesai_pada->format('H:i'), $p->no_faktur, $namaKanal[$p->kanal] ?? $p->kanal,
                (string) ($p->pelanggan?->nama ?? $p->nama_penerima), (string) $p->kasir?->nama, self::METODE[$metode] ?? (string) $metode,
                (int) $p->subtotal, $p->modal === null ? '' : (int) $p->modal, $p->modal === null ? '' : (int) $p->omzet_bermodal - (int) $p->modal,
                (int) $p->ongkir, (int) $p->potongan_poin, (int) $p->total,
            ];
        }

        $r = $this->ringkasan($dari, $sampai, $kanal);
        yield ['TOTAL', '', $r['jumlah_transaksi'].' transaksi', '', '', '', '', $r['total'], $r['modal'], $r['laba_kotor'],
            $r['ongkir'], $r['potongan_poin'], $r['total'] + $r['ongkir'] - $r['potongan_poin']];
    }

    public function perMetode(Carbon $dari, Carbon $sampai, ?string $kanal = null): array
    {
        $hasil = DB::table('pembayaran')
            ->whereIn('penjualan_id', $this->selesai($dari, $sampai, $kanal)->select('id'))
            ->where('status', 'lunas')
            ->selectRaw('metode, SUM(jumlah) as total')->groupBy('metode')->pluck('total', 'metode');

        return collect(self::METODE)
            ->reject(fn ($label, $metode) => $metode === 'transfer' && empty($hasil['transfer']))
            ->map(fn ($label, $metode) => ['metode' => $metode, 'label' => $label, 'total' => (int) ($hasil[$metode] ?? 0)])
            ->values()->all();
    }

    /**
     * Uang yang diterima tiap kasir (kasir_id = yang melayani di POS / menerima pembayaran pesanan online), termasuk ongkir.
     * Totalnya sama dengan jumlah perMetode(). nama null = transaksi online lama sebelum kasirnya dicatat (17 Des 2026).
     *
     * @return list<array{nama: ?string, jumlah_transaksi: int, tunai: int, qris: int, total: int}>
     */
    public function perKasir(Carbon $dari, Carbon $sampai, ?string $kanal = null): array
    {
        return DB::table('pembayaran')
            ->join('penjualan', 'penjualan.id', '=', 'pembayaran.penjualan_id')
            ->leftJoin('pengguna', 'pengguna.id', '=', 'penjualan.kasir_id')
            ->whereIn('penjualan.id', $this->selesai($dari, $sampai, $kanal)->select('id'))
            ->where('pembayaran.status', 'lunas')
            ->selectRaw("penjualan.kasir_id, MAX(pengguna.nama) as nama, COUNT(DISTINCT penjualan.id) as jumlah,
                SUM(CASE WHEN pembayaran.metode IN ('tunai', 'cod') THEN pembayaran.jumlah ELSE 0 END) as tunai,
                SUM(pembayaran.jumlah) as total")
            ->groupBy('penjualan.kasir_id')->orderByDesc('total')->get()
            ->map(fn ($r) => [
                'nama' => $r->nama, 'jumlah_transaksi' => (int) $r->jumlah,
                'tunai' => (int) $r->tunai, 'qris' => (int) $r->total - (int) $r->tunai, 'total' => (int) $r->total,
            ])->all();
    }

    /** Leaderboard per varian_id (nama snapshot bisa berubah), jumlah dalam satuan terkecil. */
    public function terlaris(Carbon $dari, Carbon $sampai, string $urut = 'jumlah', int $batas = 10): array
    {
        return PenjualanDetail::query()
            ->whereIn('penjualan_id', $this->selesai($dari, $sampai)->select('id'))
            ->selectRaw('varian_id, MAX(nama_barang) as nama_barang, SUM(jumlah_stok) as jumlah_terjual, SUM(subtotal) as omzet')
            ->groupBy('varian_id')
            ->orderByDesc($urut === 'omzet' ? 'omzet' : 'jumlah_terjual')
            ->limit($batas)->get()
            ->map(fn ($r) => [
                'varian_id' => $r->varian_id, 'nama_barang' => $r->nama_barang,
                'jumlah_terjual' => (int) $r->jumlah_terjual, 'omzet' => (int) $r->omzet,
            ])->all();
    }

    /** Varian aktif yang stoknya <= stok minimum (termasuk habis). */
    public function perluRestock(): Builder
    {
        return Varian::query()->where('aktif', true)->whereHas('produk', fn ($q) => $q->where('aktif', true))
            ->whereColumn('stok', '<=', 'stok_minimum');
    }
}
