<?php

namespace App\Services;

use App\Exceptions\StokTidakCukupException;
use App\Models\Alamat;
use App\Models\BuktiBayar;
use App\Models\MutasiPoin;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\RiwayatStatus;
use App\Models\Satuan;
use App\Models\User;
use App\Support\StatusPesanan;
use App\Support\Toko;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Semua perubahan penjualan yang menyentuh stok, poin, atau pembayaran (kasir, online, owner).
 * Urutan kunci baris dijaga sama di semua method: pembayaran → penjualan → varian (StokService) → pengguna (PoinService).
 */
class PenjualanService
{
    /** Waktu minimal untuk mengunggah ulang setelah bukti ditolak [Asumsi, Hal terbuka #4]. */
    private const MENIT_UNGGAH_ULANG = 60;

    public function __construct(private StokService $stok, private PoinService $poin) {}

    // =====================================================================
    // Kasir
    // =====================================================================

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
        return $this->ulangiKalauFakturBentrok(fn () => $this->simpanKasir($data, $kasirId));
    }

    private function simpanKasir(array $data, int $kasirId): Penjualan
    {
        $baris = $this->muatBaris($data['item']);
        [$subtotal, $kurangiStok] = $this->hitung($baris);

        $poin = (int) ($data['potongan_poin'] ?? 0);
        $pelangganId = $data['pelanggan_id'] ?? null;
        if ($poin > 0 && ! $pelangganId) {
            throw ValidationException::withMessages(['potongan_poin' => 'Pilih member dulu sebelum memakai poin.']);
        }
        $potongan = $this->potonganPoin($poin, $subtotal, 'potongan_poin');

        $total = $subtotal - $potongan;
        $uangDiterima = $data['metode'] === 'tunai' ? (int) ($data['uang_diterima'] ?? 0) : null;
        if ($uangDiterima !== null && $uangDiterima < $total) {
            throw ValidationException::withMessages(['uang_diterima' => 'Uang diterima kurang dari total (Rp '.number_format($total, 0, ',', '.').').']);
        }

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

        $this->potongStokDanSimpanDetail($penjualan, $baris, $kurangiStok, $kasirId, 'item');

        if ($poin > 0) {
            if (! User::whereKey($pelangganId)->where('peran', User::PERAN_PELANGGAN)->exists()) {
                throw ValidationException::withMessages(['pelanggan_id' => 'Member tidak ditemukan.']);
            }
            $this->pakaiPoin($pelangganId, $poin, $potongan, $penjualan, $kasirId, 'potongan_poin');
        }

        // QRIS di kasir: kasir sudah mengecek dana masuk [Asumsi, Hal terbuka #8]
        Pembayaran::create([
            'penjualan_id' => $penjualan->id,
            'metode' => $data['metode'],
            'jumlah' => $total,
            'uang_diterima' => $uangDiterima,
            'status' => 'lunas',
            'dibayar_pada' => $sekarang,
        ]);

        $this->catatStatus($penjualan->id, null, 'selesai', $kasirId, 'Transaksi kasir');

        return $penjualan;
    }

    // =====================================================================
    // Online (F4, G1, G2, G5, H1, J2a) dan manual (F8)
    // =====================================================================

    /**
     * Checkout online dalam SATU transaksi. Yang dipercaya dari klien hanya PILIHAN pelanggan
     * (item keranjang, pengambilan, alamat_id, metode, poin); ongkir, potongan, dan total dihitung di sini.
     *
     * @param  array{item: array<int, array{satuan_id:int, jumlah:int}>, pengambilan: string, alamat_id: ?int, catatan: ?string, metode: string, poin: int}  $data
     *
     * @throws ValidationException
     */
    public function buatOnline(array $data, User $pelanggan): Penjualan
    {
        return $this->ulangiKalauFakturBentrok(fn () => $this->simpanOnline($data, $pelanggan));
    }

    private function simpanOnline(array $data, User $pelanggan): Penjualan
    {
        if (Toko::sudahTutup()) {
            throw ValidationException::withMessages(['pengambilan' => 'Pemesanan online sedang tutup (pesanan terakhir pukul '.Pengaturan::nilai('jam_pesan_terakhir', '20:00').'). Keranjangmu tetap tersimpan.']);
        }
        if ($data['item'] === []) {
            throw ValidationException::withMessages(['item' => 'Keranjang kosong.']);
        }

        $baris = $this->muatBaris($data['item']);
        [$subtotal, $kurangiStok] = $this->hitung($baris);

        // Pengantaran: alamat milik pelanggan ini, punya pin, dalam area; ongkir dari jarak garis lurus
        $antar = $data['pengambilan'] === 'antar';
        $kirim = ['nama_penerima' => $pelanggan->nama, 'no_hp_penerima' => $pelanggan->no_hp];
        $ongkir = 0;
        if ($antar) {
            $this->cekMinimalAntar($subtotal);
            $alamat = Alamat::where('pengguna_id', $pelanggan->id)->find($data['alamat_id']);
            if (! $alamat) {
                throw ValidationException::withMessages(['alamat_id' => 'Pilih alamat pengantaran.']);
            }
            if ($alamat->lat === null || $alamat->lng === null) {
                throw ValidationException::withMessages(['alamat_id' => 'Alamat ini belum punya pin lokasi. Ubah alamat dan tentukan pin dulu.']);
            }
            $km = $this->cekJarak((float) $alamat->lat, (float) $alamat->lng, 'alamat_id');
            $ongkir = Toko::ongkir($km);
            $kirim = [
                'nama_penerima' => $alamat->nama_penerima,
                'no_hp_penerima' => $alamat->no_hp_penerima,
                'alamat_antar' => $alamat->alamat_lengkap,
                'lat_antar' => $alamat->lat,
                'lng_antar' => $alamat->lng,
                'jarak_km' => round($km, 2),
            ];
        }

        $poin = (int) $data['poin'];
        $potongan = $this->potonganPoin($poin, $subtotal, 'poin_dipakai'); // ongkir tidak bisa dibayar poin [Asumsi]
        $total = $subtotal + $ongkir - $potongan;

        $penjualan = $this->simpanPesanan($kirim + [
            'kanal' => 'online',
            'pengambilan' => $antar ? 'antar' : 'ambil',
            'pelanggan_id' => $pelanggan->id,
            'subtotal' => $subtotal,
            'ongkir' => $ongkir,
            'potongan_poin' => $potongan,
            'total' => $total,
            'catatan' => $data['catatan'] ?: null,
        ], $data['metode'], $baris, $kurangiStok, $pelanggan->id, 'Pesanan online dibuat');

        if ($poin > 0) {
            $this->pakaiPoin($pelanggan->id, $poin, $potongan, $penjualan, $pelanggan->id, 'poin_dipakai');
        }

        return $penjualan;
    }

    /**
     * Pesanan manual (F8): kasir mencatat pesanan dari WA/telepon. Setelah tersimpan alurnya sama dengan pesanan online
     * (stok langsung dipotong, masuk antrean kasir, QRIS menunggu bukti dicek kasir). Bedanya [Asumsi]:
     * - pelanggan boleh bukan member; poin tidak bisa dipakai (pakai lewat checkout online atau di kasir);
     * - jam pesan terakhir tidak dicek, karena kasir yang memutuskan masih bisa melayani atau tidak;
     * - pin lokasi opsional. Ada pin → jarak, area maksimal, dan ongkir otomatis berlaku; kasir boleh mengisi ongkir lain (G4).
     *   Tanpa pin → ongkir diisi kasir.
     *
     * @param  array{item: array<int, array{varian_id:int, satuan_id:int, jumlah:int}>, pelanggan_id: ?int, nama_penerima: string, no_hp_penerima: string, pengambilan: string, alamat_antar: ?string, lat: ?float, lng: ?float, ongkir: ?int, alasan_ongkir: ?string, metode: string, catatan: ?string}  $data
     *
     * @throws ValidationException
     */
    public function buatManual(array $data, int $kasirId): Penjualan
    {
        return $this->ulangiKalauFakturBentrok(fn () => $this->simpanManual($data, $kasirId));
    }

    private function simpanManual(array $data, int $kasirId): Penjualan
    {
        $baris = $this->muatBaris($data['item']);
        [$subtotal, $kurangiStok] = $this->hitung($baris);

        $antar = $data['pengambilan'] === 'antar';
        $kirim = ['nama_penerima' => $data['nama_penerima'], 'no_hp_penerima' => $data['no_hp_penerima']];
        $ongkir = 0;
        if ($antar) {
            $this->cekMinimalAntar($subtotal);
            $kirim['alamat_antar'] = $data['alamat_antar'];
            $otomatis = null;
            if ($data['lat'] !== null && $data['lng'] !== null) {
                $km = $this->cekJarak($data['lat'], $data['lng'], 'lat');
                $otomatis = Toko::ongkir($km);
                $kirim += ['lat_antar' => $data['lat'], 'lng_antar' => $data['lng'], 'jarak_km' => round($km, 2)];
            }
            $ongkir = $data['ongkir'] ?? $otomatis;
            if ($ongkir === null) {
                throw ValidationException::withMessages(['ongkir' => 'Isi ongkir, atau tentukan pin lokasi supaya dihitung otomatis.']);
            }
            if ($ongkir !== $otomatis) {
                $kirim['alasan_ongkir'] = $data['alasan_ongkir'] ?: ($otomatis === null ? 'Ditentukan kasir, tanpa pin lokasi' : null);
            }
        }

        return $this->simpanPesanan($kirim + [
            'kanal' => 'manual',
            'pengambilan' => $antar ? 'antar' : 'ambil',
            'pelanggan_id' => $data['pelanggan_id'],
            'kasir_id' => $kasirId,
            'subtotal' => $subtotal,
            'ongkir' => $ongkir,
            'potongan_poin' => 0,
            'total' => $subtotal + $ongkir,
            'catatan' => $data['catatan'] ?: null,
        ], $data['metode'], $baris, $kurangiStok, $kasirId, 'Dicatat kasir dari WA/telepon');
    }

    private function cekMinimalAntar(int $subtotal): void
    {
        $minimal = Pengaturan::angka('minimal_order');
        if ($subtotal < $minimal) {
            throw ValidationException::withMessages(['pengambilan' => 'Antar tersedia mulai belanja Rp '.number_format($minimal, 0, ',', '.').'. Pilih ambil di toko atau tambah belanja.']);
        }
    }

    /** Jarak garis lurus dari toko; ditolak kalau di luar area antar. */
    private function cekJarak(float $lat, float $lng, string $field): float
    {
        $km = Toko::jarakKm($lat, $lng);
        $maks = (float) Pengaturan::nilai('jarak_maks_km', 10);
        if ($km > $maks) {
            throw ValidationException::withMessages([$field => "Alamat di luar area antar (maks. {$maks} km). Pilih ambil di toko."]);
        }

        return $km;
    }

    /**
     * Bagian yang sama untuk pesanan online dan manual: tentukan status awal, simpan penjualan + detail + pembayaran, potong stok.
     * COD langsung masuk antrean kasir; QRIS menunggu bukti dicek kasir. Total 0 (lunas poin) → langsung baru.
     */
    private function simpanPesanan(array $kolom, string $metode, array $baris, array $kurangiStok, int $olehId, string $catatanRiwayat): Penjualan
    {
        // Gambar QRIS belum diisi owner → pelanggan tidak tahu harus bayar ke mana (form juga menyembunyikannya)
        if (! in_array($metode, Toko::metodeOnline(), true)) {
            throw ValidationException::withMessages(['metode' => 'Metode pembayaran ini belum tersedia. Pilih cara bayar lain.']);
        }

        $total = $kolom['total'];
        $bayarNanti = $metode !== 'cod' && $total > 0;
        $status = $bayarNanti ? 'menunggu_pembayaran' : 'baru';

        $penjualan = Penjualan::create($kolom + [
            'no_faktur' => $this->nomorFaktur(),
            'status' => $status,
            'batas_bayar' => $bayarNanti ? now()->addMinutes(Pengaturan::angka('batas_bayar_menit', 120)) : null,
        ]);

        $this->potongStokDanSimpanDetail($penjualan, $baris, $kurangiStok, $olehId, 'item');

        Pembayaran::create([
            'penjualan_id' => $penjualan->id,
            'metode' => $metode,
            'jumlah' => $total,
            'status' => $total === 0 ? 'lunas' : 'menunggu',
            'dibayar_pada' => $total === 0 ? now() : null,
        ]);

        $this->catatStatus($penjualan->id, null, $status, $olehId, $catatanRiwayat);

        return $penjualan;
    }

    /**
     * Unggah bukti QRIS (H2). Hanya saat pesanan menunggu pembayaran, belum lewat batas, dan pembayaran
     * masih menunggu/ditolak. Pembayaran → menunggu_verifikasi (masuk tab Cek Pembayaran kasir).
     */
    public function unggahBukti(Penjualan $penjualan, string $pathFile): Pembayaran
    {
        return DB::transaction(function () use ($penjualan, $pathFile) {
            $bayar = Pembayaran::where('penjualan_id', $penjualan->id)->latest('id')->lockForUpdate()->firstOrFail();
            $p = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();

            if ($p->status !== 'menunggu_pembayaran' || ! in_array($bayar->metode, ['qris', 'transfer'], true)) {
                throw ValidationException::withMessages(['bukti' => 'Pesanan ini tidak sedang menunggu pembayaran.']);
            }
            if ($p->batas_bayar && $p->batas_bayar->isPast()) {
                throw ValidationException::withMessages(['bukti' => 'Batas waktu bayar sudah lewat. Pesanan akan dibatalkan otomatis.']);
            }
            if (! in_array($bayar->status, ['menunggu', 'ditolak'], true)) {
                throw ValidationException::withMessages(['bukti' => 'Bukti bayar sudah dikirim dan sedang dicek toko.']);
            }

            BuktiBayar::create(['pembayaran_id' => $bayar->id, 'file' => $pathFile]);
            $bayar->forceFill(['status' => 'menunggu_verifikasi', 'alasan_tolak' => null, 'dibayar_pada' => now()])->save();

            return $bayar;
        });
    }

    // =====================================================================
    // Proses pesanan oleh kasir (I1–I5, G4)
    // =====================================================================

    /**
     * Majukan status satu langkah sesuai StatusPesanan::berikutnya(). $keStatus = langkah yang diminta tombol di layar kasir;
     * kalau tidak sama dengan langkah sah dari status sekarang (kasir lain sudah memproses, pelanggan batal, kedaluwarsa,
     * atau permintaan loncat/mundur) → ditolak.
     * COD: menyelesaikan pesanan = uang sudah diterima (tombolnya "Uang Diterima & Selesai"), pembayaran jadi lunas.
     * kasir_id = kasir yang menerima pembayaran; dipakai laporan per kasir. Pencatat pesanan WA tetap ada di riwayat_status.
     */
    public function majukanStatus(Penjualan $penjualan, string $keStatus, int $olehId, ?string $namaPengantar): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $keStatus, $olehId, $namaPengantar) {
            $bayar = Pembayaran::where('penjualan_id', $penjualan->id)->latest('id')->lockForUpdate()->first();
            $p = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();

            $dariStatus = $p->status;
            $ke = StatusPesanan::berikutnya($p->status, $p->pengambilan);
            if ($ke === null || $ke !== $keStatus) {
                throw ValidationException::withMessages(['ke_status' => "Pesanan {$p->no_faktur} sekarang berstatus ".str_replace('_', ' ', $p->status).', tidak bisa diubah ke '.str_replace('_', ' ', $keStatus).'.']);
            }

            $ubah = ['status' => $ke];
            $catatan = null;
            if ($ke === 'diantar') {
                if (! $namaPengantar) {
                    throw ValidationException::withMessages(['nama_pengantar' => 'Pilih pengantar dulu.']);
                }
                // Daftar masih kosong (owner belum mengisi) → nama bebas, supaya pesanan tidak tertahan
                $daftar = Toko::pengantar();
                if ($daftar !== [] && ! in_array($namaPengantar, $daftar, true)) {
                    throw ValidationException::withMessages(['nama_pengantar' => 'Pengantar tidak ada di daftar. Muat ulang halaman lalu pilih lagi.']);
                }
                $ubah['nama_pengantar'] = $namaPengantar;
                $catatan = "Diantar oleh {$namaPengantar}";
            }
            if ($ke === 'selesai') {
                if ($bayar && $bayar->status !== 'lunas') {
                    if ($bayar->metode !== 'cod') {
                        throw ValidationException::withMessages(['ke_status' => 'Bukti bayar QRIS belum dicek.']);
                    }
                    $bayar->forceFill(['status' => 'lunas', 'dibayar_pada' => now(), 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now()])->save();
                    $catatan = 'Uang COD diterima';
                    $ubah['kasir_id'] = $olehId;
                }
                $ubah['kasir_id'] ??= $p->kasir_id ?? $olehId; // lunas pakai poin: tidak ada yang menerima uang
                $ubah['selesai_pada'] = now();
            }

            $p->forceFill($ubah)->save();
            $this->catatStatus($p->id, $dariStatus, $ke, $olehId, $catatan);

            return $p;
        });
    }

    /** Ubah ongkir manual (G4): hanya antar, baru/disiapkan, dan belum lunas (total yang sudah dibayar tidak boleh berubah). */
    public function ubahOngkir(Penjualan $penjualan, int $ongkir, ?string $alasan, int $olehId): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $ongkir, $alasan, $olehId) {
            $bayar = Pembayaran::where('penjualan_id', $penjualan->id)->latest('id')->lockForUpdate()->first();
            $p = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();

            if ($p->pengambilan !== 'antar' || ! in_array($p->status, ['menunggu_pembayaran', 'baru', 'disiapkan'], true)) {
                throw ValidationException::withMessages(['ongkir' => 'Ongkir hanya bisa diubah untuk pesanan antar yang belum dikirim.']);
            }
            if ($bayar && in_array($bayar->status, ['lunas', 'menunggu_verifikasi'], true)) {
                throw ValidationException::withMessages(['ongkir' => 'Pembayaran sudah masuk, total tidak boleh berubah lagi.']);
            }
            $total = $p->subtotal + $ongkir - $p->potongan_poin;

            $lama = $p->ongkir;
            $p->forceFill(['ongkir' => $ongkir, 'alasan_ongkir' => $alasan, 'total' => $total])->save();
            $bayar?->forceFill(['jumlah' => $total])->save();
            $this->catatStatus($p->id, $p->status, $p->status, $olehId,
                mb_substr('Ongkir Rp '.number_format($lama, 0, ',', '.').' → Rp '.number_format($ongkir, 0, ',', '.').($alasan ? ": {$alasan}" : ''), 0, 255));

            return $p;
        });
    }

    // =====================================================================
    // Pembatalan
    // =====================================================================

    /**
     * Batalkan penjualan: stok dikembalikan (kartu_stok jenis "batal"), poin yang dipakai dikembalikan (mutasi "kembali").
     *
     * @param  array<int, string>  $statusBoleh  status asal yang boleh dibatalkan
     * @param  array<int, string>  $statusBayarDitolak  status pembayaran transfer/QRIS yang membuat pembatalan ditolak
     *                                                  (uangnya sudah masuk → diurus owner), mis. ['lunas']
     */
    public function batalkan(Penjualan $penjualan, ?int $olehId, string $alasan, array $statusBoleh, string $catatanRiwayat, array $statusBayarDitolak = []): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $olehId, $alasan, $statusBoleh, $catatanRiwayat, $statusBayarDitolak) {
            $bayar = Pembayaran::where('penjualan_id', $penjualan->id)->latest('id')->lockForUpdate()->first();
            $p = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($p->status, $statusBoleh, true)) {
                throw ValidationException::withMessages(['alasan_batal' => "Transaksi {$p->no_faktur} sudah berstatus ".str_replace('_', ' ', $p->status).', tidak bisa dibatalkan.']);
            }
            if ($bayar && $bayar->metode !== 'cod' && in_array($bayar->status, $statusBayarDitolak, true)) {
                throw ValidationException::withMessages(['alasan_batal' => $bayar->status === 'menunggu_verifikasi'
                    ? 'Bukti bayar pesanan ini masih perlu dicek toko, jadi belum bisa dibatalkan.'
                    : 'Pembayaran pesanan ini sudah masuk. Pembatalan dan pengembalian uang diurus owner (hubungi toko lewat WA).']);
            }

            return $this->batalkanTerkunci($p, $olehId, $alasan, $catatanRiwayat);
        });
    }

    /**
     * Pesanan transfer/QRIS yang lewat batas_bayar tanpa bukti → dibatalkan sistem. Bukti yang belum dicek kasir
     * (menunggu_verifikasi) tidak dibatalkan otomatis. Dipanggil scheduler dan saat pesanan dibuka. Mengembalikan jumlah yang dibatalkan.
     */
    public function batalkanKedaluwarsa(?int $penjualanId = null): int
    {
        $ids = Penjualan::where('status', 'menunggu_pembayaran')->where('batas_bayar', '<', now())
            ->when($penjualanId, fn ($q) => $q->whereKey($penjualanId))
            ->pluck('id');

        $jumlah = 0;
        foreach ($ids as $id) {
            $jumlah += DB::transaction(function () use ($id) {
                $bayar = Pembayaran::where('penjualan_id', $id)->latest('id')->lockForUpdate()->first();
                $p = Penjualan::whereKey($id)->lockForUpdate()->first();
                if (! $p || $p->status !== 'menunggu_pembayaran' || ! $p->batas_bayar?->isPast()
                    || ($bayar && in_array($bayar->status, ['menunggu_verifikasi', 'lunas'], true))) {
                    return 0;
                }
                $this->batalkanTerkunci($p, null, 'Batas waktu bayar habis', 'Dibatalkan sistem: lewat batas bayar');

                return 1;
            });
        }

        return $jumlah;
    }

    /** Versi untuk satu pelanggan (dipanggil saat membuka Pesanan Saya). */
    public function batalkanKedaluwarsaMilik(int $pelangganId): int
    {
        $jumlah = 0;
        foreach (Penjualan::where('pelanggan_id', $pelangganId)->where('status', 'menunggu_pembayaran')->where('batas_bayar', '<', now())->pluck('id') as $id) {
            $jumlah += $this->batalkanKedaluwarsa($id);
        }

        return $jumlah;
    }

    /** Inti pembatalan; baris penjualan sudah dikunci pemanggil. */
    private function batalkanTerkunci(Penjualan $p, ?int $olehId, string $alasan, string $catatanRiwayat): Penjualan
    {
        $statusLama = $p->status;
        $p->forceFill([
            'status' => 'dibatalkan',
            'dibatalkan_pada' => now(),
            'dibatalkan_oleh' => $olehId,
            'alasan_batal' => $alasan,
        ])->save();

        $this->catatStatus($p->id, $statusLama, 'dibatalkan', $olehId, $catatanRiwayat);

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
    }

    // =====================================================================
    // Cek pembayaran QRIS (kasir sejak 17 Des; sebelumnya owner)
    // =====================================================================

    /**
     * Uang QRIS sudah masuk: pembayaran lunas, pesanan menunggu_pembayaran → baru. Yang menekan tercatat sebagai kasir transaksi.
     * $buktiId = bukti yang dilihat kasir di layar; kalau sudah ada bukti lebih baru, ditolak supaya bukti itu dilihat dulu.
     */
    public function setujuiPembayaran(Penjualan $penjualan, int $olehId, ?int $buktiId): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $olehId, $buktiId) {
            $bayar = $this->kunciMenungguVerifikasi($penjualan, $buktiId);
            $p = Penjualan::whereKey($bayar->penjualan_id)->lockForUpdate()->firstOrFail();
            if ($p->status === 'dibatalkan') {
                throw ValidationException::withMessages(['pembayaran' => "Pesanan {$p->no_faktur} sudah dibatalkan. Tolak bukti ini dan kembalikan dana lewat WA."]);
            }

            $bayar->forceFill(['status' => 'lunas', 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now(), 'alasan_tolak' => null])->save();
            if ($p->status === 'menunggu_pembayaran') {
                $p->forceFill(['status' => 'baru', 'kasir_id' => $olehId])->save();
                $this->catatStatus($p->id, 'menunggu_pembayaran', 'baru', $olehId, 'Pembayaran '.($bayar->metode === 'qris' ? 'QRIS' : 'transfer').' diterima');
            }

            return $p;
        });
    }

    /**
     * Tolak bukti: pembayaran "ditolak" + alasan. Pesanan tetap menunggu_pembayaran supaya pelanggan bisa unggah ulang.
     * Batas bayar diperpanjang supaya tersisa minimal MENIT_UNGGAH_ULANG sejak ditolak; tanpa ini, bukti yang baru dicek
     * setelah batas lewat membuat pesanan langsung batal. Sisa waktu yang masih lebih panjang tidak dipotong.
     */
    public function tolakPembayaran(Penjualan $penjualan, int $olehId, string $alasan, ?int $buktiId): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $olehId, $alasan, $buktiId) {
            $bayar = $this->kunciMenungguVerifikasi($penjualan, $buktiId);
            $p = Penjualan::whereKey($bayar->penjualan_id)->lockForUpdate()->firstOrFail();
            $bayar->forceFill(['status' => 'ditolak', 'diverifikasi_oleh' => $olehId, 'diverifikasi_pada' => now(), 'alasan_tolak' => $alasan])->save();

            $batasBaru = now()->addMinutes(self::MENIT_UNGGAH_ULANG);
            if ($p->status === 'menunggu_pembayaran' && (! $p->batas_bayar || $p->batas_bayar->lt($batasBaru))) {
                $p->forceFill(['batas_bayar' => $batasBaru])->save();
            }

            // Status tidak berubah (bisa juga "dibatalkan" kalau owner sudah membatalkan pesanannya lebih dulu)
            $this->catatStatus($p->id, $p->status, $p->status, $olehId, mb_substr('Bukti bayar ditolak: '.$alasan, 0, 255));

            return $p;
        });
    }

    private function kunciMenungguVerifikasi(Penjualan $penjualan, ?int $buktiId): Pembayaran
    {
        $bayar = Pembayaran::where('penjualan_id', $penjualan->id)->latest('id')->lockForUpdate()->firstOrFail();
        if ($bayar->status !== 'menunggu_verifikasi') {
            throw ValidationException::withMessages(['pembayaran' => 'Pembayaran ini sudah diproses ('.str_replace('_', ' ', $bayar->status).').']);
        }
        if ($bayar->bukti()->max('id') !== $buktiId) {
            throw ValidationException::withMessages(['pembayaran' => 'Ada bukti bayar yang lebih baru. Cek buktinya lagi.']);
        }

        return $bayar;
    }

    // =====================================================================
    // Bantuan bersama
    // =====================================================================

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

    /** no_faktur bentrok (dua transaksi di detik yang sama) → ulangi; deadlock diulang DB::transaction sendiri. */
    private function ulangiKalauFakturBentrok(callable $simpan): Penjualan
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return DB::transaction($simpan, 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan >= 3) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Satuan dari database (harga, isi) + cek aktif. Kalau item membawa varian_id (kasir), satuan wajib milik varian itu.
     * Satuan yang sama di dua baris digabung.
     *
     * @param  array<int, array{satuan_id:int, jumlah:int, varian_id?:int}>  $item
     * @return array<int, array{satuan: Satuan, jumlah: int}>
     */
    private function muatBaris(array $item): array
    {
        $satuan = Satuan::with('varian.produk:id,nama,aktif')
            ->whereIn('id', array_column($item, 'satuan_id'))
            ->get()
            ->keyBy('id');

        $baris = [];
        foreach ($item as $i => $it) {
            $s = $satuan->get($it['satuan_id']);
            $varianCocok = ! isset($it['varian_id']) || ($s && (int) $s->varian_id === (int) $it['varian_id']);
            if (! $s || ! $varianCocok || ! $s->aktif || ! $s->varian->aktif || ! $s->varian->produk->aktif) {
                throw ValidationException::withMessages(["item.{$i}" => 'Ada barang yang sudah tidak dijual atau satuannya tidak cocok. Muat ulang halaman.']);
            }
            if (isset($baris[$s->id])) {
                $baris[$s->id]['jumlah'] += (int) $it['jumlah'];
            } else {
                $baris[$s->id] = ['satuan' => $s, 'jumlah' => (int) $it['jumlah']];
            }
        }

        return $baris;
    }

    /** @return array{0: int, 1: array<int, int>} subtotal dan pengurang stok per varian (satuan terkecil, negatif) */
    private function hitung(array $baris): array
    {
        $subtotal = 0;
        $kurangi = [];
        foreach ($baris as $b) {
            $subtotal += $b['jumlah'] * $b['satuan']->harga;
            $kurangi[$b['satuan']->varian_id] = ($kurangi[$b['satuan']->varian_id] ?? 0) - $b['jumlah'] * $b['satuan']->isi;
        }

        return [$subtotal, $kurangi];
    }

    /** Aturan J2a: minimal tukar dan potongan ≤ subtotal. Saldo dicek setelah dikunci di PoinService. */
    private function potonganPoin(int $poin, int $subtotal, string $field): int
    {
        if ($poin <= 0) {
            return 0;
        }
        $nilaiPoin = max(1, Pengaturan::angka('nilai_poin_rupiah', 1000));
        $minimal = Pengaturan::angka('minimal_tukar_poin', 8);
        if ($poin < $minimal) {
            throw ValidationException::withMessages([$field => "Minimal tukar {$minimal} poin."]);
        }
        if ($poin * $nilaiPoin > $subtotal) {
            throw ValidationException::withMessages([$field => 'Potongan poin tidak boleh melebihi total belanja (maks '.intdiv($subtotal, $nilaiPoin).' poin).']);
        }

        return $poin * $nilaiPoin;
    }

    private function pakaiPoin(int $pelangganId, int $poin, int $potongan, Penjualan $penjualan, int $olehId, string $field): void
    {
        try {
            $this->poin->mutasi($pelangganId, 'pakai', -$poin, ['penjualan_id' => $penjualan->id], $olehId, "Potongan {$penjualan->no_faktur}", $potongan);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }
    }

    /** Potong stok (lock urut id di StokService; seluruh transaksi batal kalau ada yang kurang) lalu snapshot detail. */
    private function potongStokDanSimpanDetail(Penjualan $penjualan, array $baris, array $kurangiStok, int $olehId, string $fieldError): void
    {
        try {
            $varian = $this->stok->ubah($kurangiStok, 'jual', $olehId, 'penjualan', $penjualan->id, "Jual {$penjualan->no_faktur}");
        } catch (StokTidakCukupException $e) {
            throw ValidationException::withMessages([$fieldError => 'Stok tidak cukup: '.implode('; ', $e->kekurangan).'.']);
        }

        $sekarang = now();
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
    }

    private function catatStatus(int $penjualanId, ?string $dari, string $ke, ?int $olehId, ?string $catatan): void
    {
        RiwayatStatus::create([
            'penjualan_id' => $penjualanId,
            'dari_status' => $dari,
            'ke_status' => $ke,
            'diubah_oleh' => $olehId,
            'catatan' => $catatan,
        ]);
    }
}
