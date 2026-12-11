<?php

namespace App\Services;

use App\Exceptions\StokTidakCukupException;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\RiwayatStatus;
use App\Models\Satuan;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Perubahan status penjualan yang menyentuh stok/poin/pembayaran.
 * Dipakai owner sekarang; alur kasir & online nanti memakai service yang sama.
 */
class PenjualanService
{
    public function __construct(private StokService $stok, private PoinService $poin) {}

    /**
     * Transaksi kasir (E1–E3, E7, J2a) dalam SATU transaksi database:
     * harga & subtotal dihitung ulang dari `satuan` (input harga klien diabaikan), stok dipotong lewat StokService
     * (ditolak seluruhnya kalau ada yang kurang), harga di-snapshot, poin dipakai lewat PoinService, pembayaran langsung lunas.
     *
     * @param  array{item: array<int, array{varian_id:int, satuan_id:int, jumlah:int}>, pelanggan_id: ?int, potongan_poin: int, metode: string, uang_diterima: ?int}  $data
     *
     * @throws ValidationException
     */
    public function buatDariKasir(array $data, int $kasirId): Penjualan
    {
        // no_faktur bentrok (dua kasir di detik yang sama) → ulangi; deadlock diulang DB::transaction sendiri.
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return DB::transaction(fn () => $this->simpanKasir($data, $kasirId), 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan >= 3) {
                    throw $e;
                }
            }
        }
    }

    private function simpanKasir(array $data, int $kasirId): Penjualan
    {
        // 1. Satuan dari database (harga, isi) + cek satuan memang milik varian yang dikirim dan semuanya aktif
        $satuan = Satuan::with('varian.produk:id,nama,aktif')
            ->whereIn('id', array_column($data['item'], 'satuan_id'))
            ->get()
            ->keyBy('id');

        $baris = [];
        foreach ($data['item'] as $i => $item) {
            $s = $satuan->get($item['satuan_id']);
            if (! $s || (int) $s->varian_id !== (int) $item['varian_id'] || ! $s->aktif || ! $s->varian->aktif || ! $s->varian->produk->aktif) {
                throw ValidationException::withMessages(["item.{$i}" => 'Ada barang yang sudah tidak dijual atau satuannya tidak cocok. Muat ulang halaman kasir.']);
            }
            // Satuan yang sama di dua baris digabung
            if (isset($baris[$s->id])) {
                $baris[$s->id]['jumlah'] += (int) $item['jumlah'];
            } else {
                $baris[$s->id] = ['satuan' => $s, 'jumlah' => (int) $item['jumlah']];
            }
        }

        $subtotal = 0;
        $kurangiStok = [];
        foreach ($baris as $b) {
            $subtotal += $b['jumlah'] * $b['satuan']->harga;
            $kurangiStok[$b['satuan']->varian_id] = ($kurangiStok[$b['satuan']->varian_id] ?? 0) - $b['jumlah'] * $b['satuan']->isi;
        }

        // 2. Poin (J2a): minimal tukar, tidak melebihi subtotal; saldo dicek setelah dikunci di PoinService
        $poin = (int) ($data['potongan_poin'] ?? 0);
        $pelangganId = $data['pelanggan_id'] ?? null;
        $nilaiPoin = Pengaturan::angka('nilai_poin_rupiah', 1000);
        $potongan = $poin * $nilaiPoin;
        if ($poin > 0) {
            $minimal = Pengaturan::angka('minimal_tukar_poin', 8);
            if (! $pelangganId) {
                throw ValidationException::withMessages(['potongan_poin' => 'Pilih member dulu sebelum memakai poin.']);
            }
            if ($poin < $minimal) {
                throw ValidationException::withMessages(['potongan_poin' => "Minimal tukar {$minimal} poin."]);
            }
            if ($potongan > $subtotal) {
                throw ValidationException::withMessages(['potongan_poin' => 'Potongan poin tidak boleh melebihi total belanja (maks '.intdiv($subtotal, $nilaiPoin).' poin).']);
            }
        }

        $total = $subtotal - $potongan;
        $uangDiterima = $data['metode'] === 'tunai' ? (int) ($data['uang_diterima'] ?? 0) : null;
        if ($uangDiterima !== null && $uangDiterima < $total) {
            throw ValidationException::withMessages(['uang_diterima' => 'Uang diterima kurang dari total (Rp '.number_format($total, 0, ',', '.').').']);
        }

        // 3. Header penjualan
        $sekarang = now();
        $penjualan = Penjualan::create([
            'no_faktur' => $this->nomorFaktur(),
            'kanal' => 'kasir',
            'pengambilan' => 'di_toko',
            'status' => 'selesai',
            'pelanggan_id' => $pelangganId,
            'kasir_id' => $kasirId,
            'subtotal' => $subtotal,
            'ongkir' => 0,
            'potongan_poin' => $potongan,
            'total' => $total,
            'selesai_pada' => $sekarang,
        ]);

        // 4. Stok (lock urut id di dalam StokService); seluruh transaksi batal kalau ada yang kurang
        try {
            $varian = $this->stok->ubah($kurangiStok, 'jual', $kasirId, 'penjualan', $penjualan->id, "Jual {$penjualan->no_faktur}");
        } catch (StokTidakCukupException $e) {
            throw ValidationException::withMessages(['item' => 'Stok tidak cukup: '.implode('; ', $e->kekurangan).'.']);
        }

        // 5. Snapshot detail (nama + ukuran, satuan, isi, harga, modal per satuan terkecil)
        $detail = [];
        foreach ($baris as $b) {
            $s = $b['satuan'];
            $v = $varian[$s->varian_id];
            $detail[] = [
                'penjualan_id' => $penjualan->id,
                'varian_id' => $v->id,
                'satuan_id' => $s->id,
                'nama_barang' => mb_substr($v->nama_lengkap, 0, 255),
                'nama_satuan' => mb_substr($s->nama, 0, 30),
                'jumlah' => $b['jumlah'],
                'isi' => $s->isi,
                'jumlah_stok' => $b['jumlah'] * $s->isi,
                'harga' => $s->harga,
                'subtotal' => $b['jumlah'] * $s->harga,
                'harga_modal' => $v->harga_beli,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        }
        PenjualanDetail::insert($detail);

        // 6. Poin dipakai (saldo dikunci; RuntimeException kalau saldo kurang)
        if ($poin > 0) {
            if (! User::whereKey($pelangganId)->where('peran', User::PERAN_PELANGGAN)->exists()) {
                throw ValidationException::withMessages(['pelanggan_id' => 'Member tidak ditemukan.']);
            }
            try {
                $this->poin->mutasi($pelangganId, 'pakai', -$poin, ['penjualan_id' => $penjualan->id], $kasirId, "Potongan {$penjualan->no_faktur}", $potongan);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['potongan_poin' => $e->getMessage()]);
            }
        }

        // 7. Pembayaran langsung lunas (QRIS/transfer: kasir sudah mengecek dana masuk [Asumsi, Hal terbuka #8])
        Pembayaran::create([
            'penjualan_id' => $penjualan->id,
            'metode' => $data['metode'],
            'jumlah' => $total,
            'uang_diterima' => $uangDiterima,
            'status' => 'lunas',
            'dibayar_pada' => $sekarang,
        ]);

        RiwayatStatus::create([
            'penjualan_id' => $penjualan->id,
            'dari_status' => null,
            'ke_status' => 'selesai',
            'diubah_oleh' => $kasirId,
            'catatan' => 'Transaksi kasir',
        ]);

        return $penjualan;
    }

    /**
     * Nomor faktur harian SH-YYYYMMDD-NNNN. Dipanggil di dalam transaksi: baris terakhir hari ini dikunci supaya
     * dua transaksi bersamaan tidak mengambil nomor yang sama (kalau tetap bentrok, index unique menolak dan pemanggil mengulang).
     */
    public function nomorFaktur(): string
    {
        $awalan = 'SH-'.now()->format('Ymd').'-';
        $terakhir = Penjualan::where('no_faktur', 'like', $awalan.'%')
            ->orderByDesc('no_faktur')
            ->lockForUpdate()
            ->value('no_faktur');

        $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        return $awalan.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Batalkan penjualan: stok dikembalikan (kartu_stok jenis "batal"), poin yang dipakai dikembalikan (mutasi "kembali").
     *
     * @param  array<int, string>  $statusBoleh  status asal yang boleh dibatalkan
     */
    public function batalkan(Penjualan $penjualan, int $olehId, string $alasan, array $statusBoleh, string $catatanRiwayat): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $olehId, $alasan, $statusBoleh, $catatanRiwayat) {
            $p = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();
            if (! in_array($p->status, $statusBoleh, true)) {
                throw ValidationException::withMessages(['alasan_batal' => "Transaksi {$p->no_faktur} sudah berstatus ".str_replace('_', ' ', $p->status).', tidak bisa dibatalkan.']);
            }

            $statusLama = $p->status;
            $p->forceFill([
                'status' => 'dibatalkan',
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => $olehId,
                'alasan_batal' => $alasan,
            ])->save();

            RiwayatStatus::create([
                'penjualan_id' => $p->id,
                'dari_status' => $statusLama,
                'ke_status' => 'dibatalkan',
                'diubah_oleh' => $olehId,
                'catatan' => $catatanRiwayat,
            ]);

            // Stok kembali sesuai jumlah_stok (satuan terkecil) per varian
            $kembali = [];
            foreach ($p->detail()->get(['varian_id', 'jumlah_stok']) as $d) {
                $kembali[$d->varian_id] = ($kembali[$d->varian_id] ?? 0) + $d->jumlah_stok;
            }
            $this->stok->ubah($kembali, 'batal', $olehId, 'penjualan', $p->id, "Batal {$p->no_faktur}: {$alasan}");

            // Poin kembali = poin bersih yang terpakai di penjualan ini (pakai − kembali sebelumnya)
            $poinTerpakai = -(int) MutasiPoin::where('penjualan_id', $p->id)->sum('poin');
            if ($p->pelanggan_id && $poinTerpakai > 0) {
                $this->poin->mutasi($p->pelanggan_id, 'kembali', $poinTerpakai, ['penjualan_id' => $p->id], $olehId, "Batal {$p->no_faktur}");
            }

            return $p;
        });
    }

    /** Setujui bukti transfer/QRIS: pembayaran lunas, pesanan menunggu_pembayaran → baru. */
    public function setujuiPembayaran(Pembayaran $pembayaran, int $olehId): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $olehId) {
            $bayar = $this->kunciMenungguVerifikasi($pembayaran);
            $bayar->forceFill(['status' => 'lunas', 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now(), 'alasan_tolak' => null])->save();

            $p = Penjualan::whereKey($bayar->penjualan_id)->lockForUpdate()->firstOrFail();
            if ($p->status === 'menunggu_pembayaran') {
                $p->forceFill(['status' => 'baru'])->save();
                RiwayatStatus::create([
                    'penjualan_id' => $p->id, 'dari_status' => 'menunggu_pembayaran', 'ke_status' => 'baru',
                    'diubah_oleh' => $olehId, 'catatan' => 'Bukti '.($bayar->metode === 'qris' ? 'QRIS' : 'transfer').' disetujui',
                ]);
            }

            return $bayar;
        });
    }

    /**
     * Tolak bukti: pembayaran "ditolak" + alasan. Pesanan tetap menunggu_pembayaran supaya pelanggan bisa unggah ulang
     * [Asumsi, Hal terbuka: kebijakan setelah ditolak]; pembatalan otomatis setelah batas_bayar dikerjakan di modul online.
     */
    public function tolakPembayaran(Pembayaran $pembayaran, int $olehId, string $alasan): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $olehId, $alasan) {
            $bayar = $this->kunciMenungguVerifikasi($pembayaran);
            $bayar->forceFill(['status' => 'ditolak', 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now(), 'alasan_tolak' => $alasan])->save();

            RiwayatStatus::create([
                'penjualan_id' => $bayar->penjualan_id, 'dari_status' => 'menunggu_pembayaran', 'ke_status' => 'menunggu_pembayaran',
                'diubah_oleh' => $olehId, 'catatan' => 'Bukti bayar ditolak: '.$alasan,
            ]);

            return $bayar;
        });
    }

    private function kunciMenungguVerifikasi(Pembayaran $pembayaran): Pembayaran
    {
        $bayar = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
        if ($bayar->status !== 'menunggu_verifikasi') {
            throw ValidationException::withMessages(['pembayaran' => 'Pembayaran ini sudah diproses ('.str_replace('_', ' ', $bayar->status).').']);
        }

        return $bayar;
    }
}
