@extends('layouts.owner')

{{--
    Transaksi (E9): riwayat penjualan kasir + online + manual, detail, dan pembatalan oleh owner ("void" di istilah POS).
    Teks UI memakai "Batalkan Transaksi" / "Dibatalkan Owner" (keputusan Cakra, 9 Des 2026).
    Tidak ada layar Stitch: dirakit dari pola Laporan (filter, kartu ringkasan) dan Opname (modal konfirmasi).
    Detail dibuka lewat query ?detail={id}: panel kanan di layar xl, layar penuh di HP/tablet.
--}}

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: tanggal hari ini (controller: today() dengan timezone Asia/Jakarta)
    $hariIni = $hariIni ?? '2026-12-09';

    // DUMMY: nilai 1 poin dalam rupiah (tabel pengaturan) — untuk menghitung poin yang dikembalikan saat dibatalkan owner
    $nilaiPoinRupiah = $nilaiPoinRupiah ?? 1000;

    // ---------- Filter dari query string ----------
    $rentang = in_array(request('rentang'), ['hari_ini', 'kemarin', '7_hari', 'kustom'], true) ? request('rentang') : 'hari_ini';
    $kanalFilter = in_array(request('kanal'), ['kasir', 'online', 'manual'], true) ? request('kanal') : '';
    $statusFilter = in_array(request('status'), ['selesai', 'berjalan', 'dibatalkan'], true) ? request('status') : '';
    $q = trim((string) request('q', ''));

    // Tanggal dari URL hanya dipakai kalau formatnya Y-m-d (backend: validasi date_format + before_or_equal:today)
    $tglValid = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4)) ? $v : null;
    $tglHariIni = \Illuminate\Support\Carbon::parse($hariIni);
    [$dari, $sampai] = match ($rentang) {
        'kemarin' => [$tglHariIni->copy()->subDay(), $tglHariIni->copy()->subDay()],
        '7_hari' => [$tglHariIni->copy()->subDays(6), $tglHariIni->copy()],
        'kustom' => [
            \Illuminate\Support\Carbon::parse($tglValid(request('dari')) ?? $hariIni),
            \Illuminate\Support\Carbon::parse($tglValid(request('sampai')) ?? ($tglValid(request('dari')) ?? $hariIni)),
        ],
        default => [$tglHariIni->copy(), $tglHariIni->copy()],
    };

    // DUMMY: nanti diganti dari controller
    // Penjualan::with(['detail', 'pembayaran', 'pelanggan', 'kasir'])->whereBetween(created_at)->...->paginate(20)
    // Satu baris = satu penjualan. Nama barang & harga di detail = snapshot saat transaksi.
    $semuaTransaksi = $transaksi ?? [
        [
            'id' => 1052, 'no_faktur' => 'SH-20261209-0052', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => 'selesai',
            'created_at' => '2026-12-09 14:21:08', 'selesai_pada' => '2026-12-09 14:21:08',
            'pelanggan_nama' => null, 'pelanggan_no_hp' => null, 'kasir_nama' => 'Dewi Anggraeni',
            'subtotal' => 61500, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 61500,
            'detail' => [
                ['nama_barang' => 'Minyak Goreng Bimoli 1000 ml', 'nama_satuan' => 'eceran', 'jumlah' => 2, 'isi' => 1, 'jumlah_stok' => 2, 'harga' => 18500, 'subtotal' => 37000],
                ['nama_barang' => 'Mi Instan Goreng Indomie 85 g', 'nama_satuan' => 'eceran', 'jumlah' => 5, 'isi' => 1, 'jumlah_stok' => 5, 'harga' => 3100, 'subtotal' => 15500],
                ['nama_barang' => 'Teh Botol Sosro 350 ml', 'nama_satuan' => 'eceran', 'jumlah' => 2, 'isi' => 1, 'jumlah_stok' => 2, 'harga' => 4500, 'subtotal' => 9000],
            ],
            'pembayaran' => [['metode' => 'tunai', 'jumlah' => 61500, 'uang_diterima' => 70000, 'status' => 'lunas']],
            'riwayat_status' => [['ke_status' => 'selesai', 'created_at' => '2026-12-09 14:21:08', 'oleh' => 'Dewi Anggraeni', 'catatan' => null]],
        ],
        [
            'id' => 1051, 'no_faktur' => 'SH-20261209-0051', 'kanal' => 'online', 'pengambilan' => 'antar', 'status' => 'diantar',
            'created_at' => '2026-12-09 13:40:15', 'selesai_pada' => null,
            'pelanggan_nama' => 'Rina Marlina', 'pelanggan_no_hp' => '0812-2045-7781', 'kasir_nama' => 'Asep Hidayat',
            'alamat_antar' => 'Jl. Arief Rahman Hakim No. 12, Cigadung, Subang', 'jarak_km' => 1.84, 'nama_pengantar' => 'Yudi',
            'subtotal' => 95600, 'ongkir' => 10000, 'potongan_poin' => 8000, 'total' => 97600,
            'detail' => [
                ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 74000, 'subtotal' => 74000],
                ['nama_barang' => 'Kopi Bubuk Kapal Api 25 g', 'nama_satuan' => 'rencengan', 'jumlah' => 1, 'isi' => 10, 'jumlah_stok' => 10, 'harga' => 16500, 'subtotal' => 16500],
                ['nama_barang' => 'Kopi Bubuk Kapal Api 25 g', 'nama_satuan' => 'eceran', 'jumlah' => 3, 'isi' => 1, 'jumlah_stok' => 3, 'harga' => 1700, 'subtotal' => 5100],
            ],
            'pembayaran' => [['metode' => 'transfer', 'jumlah' => 97600, 'uang_diterima' => null, 'status' => 'lunas']],
            'riwayat_status' => [
                ['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 13:40:15', 'oleh' => 'Rina Marlina', 'catatan' => null],
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 13:52:40', 'oleh' => 'Kak Prasetya', 'catatan' => 'Bukti transfer disetujui'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 13:58:02', 'oleh' => 'Asep Hidayat', 'catatan' => null],
                ['ke_status' => 'diantar', 'created_at' => '2026-12-09 14:12:31', 'oleh' => 'Asep Hidayat', 'catatan' => 'Pengantar: Yudi'],
            ],
        ],
        [
            'id' => 1050, 'no_faktur' => 'SH-20261209-0050', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => 'selesai',
            'created_at' => '2026-12-09 12:05:44', 'selesai_pada' => '2026-12-09 12:05:44',
            'pelanggan_nama' => 'Ibu Sumiati', 'pelanggan_no_hp' => '0857-2213-0456', 'kasir_nama' => 'Dewi Anggraeni',
            'subtotal' => 165500, 'ongkir' => 0, 'potongan_poin' => 16000, 'total' => 149500,
            'detail' => [
                ['nama_barang' => 'Kopi Bubuk Kapal Api 165 g', 'nama_satuan' => 'rencengan', 'jumlah' => 1, 'isi' => 10, 'jumlah_stok' => 10, 'harga' => 148000, 'subtotal' => 148000],
                ['nama_barang' => 'Gula Pasir Gulaku 1 kg', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 17500, 'subtotal' => 17500],
            ],
            'pembayaran' => [['metode' => 'qris', 'jumlah' => 149500, 'uang_diterima' => null, 'status' => 'lunas']],
            'riwayat_status' => [['ke_status' => 'selesai', 'created_at' => '2026-12-09 12:05:44', 'oleh' => 'Dewi Anggraeni', 'catatan' => 'Tukar 16 poin']],
        ],
        [
            'id' => 1049, 'no_faktur' => 'SH-20261209-0049', 'kanal' => 'online', 'pengambilan' => 'ambil', 'status' => 'menunggu_pembayaran',
            'created_at' => '2026-12-09 11:52:10', 'selesai_pada' => null,
            'pelanggan_nama' => 'Dedi Kurniawan', 'pelanggan_no_hp' => '0813-9920-1145', 'kasir_nama' => null,
            'subtotal' => 45800, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 45800,
            'detail' => [
                ['nama_barang' => 'Susu UHT Full Cream Ultra 1000 ml', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 19800, 'subtotal' => 19800],
                ['nama_barang' => 'Deterjen Bubuk Rinso 770 g', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 21500, 'subtotal' => 21500],
                ['nama_barang' => 'Teh Botol Sosro 350 ml', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 4500, 'subtotal' => 4500],
            ],
            'pembayaran' => [['metode' => 'qris', 'jumlah' => 45800, 'uang_diterima' => null, 'status' => 'menunggu_verifikasi']],
            'riwayat_status' => [['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 11:52:10', 'oleh' => 'Dedi Kurniawan', 'catatan' => null]],
        ],
        [
            'id' => 1048, 'no_faktur' => 'SH-20261209-0048', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => 'dibatalkan',
            'created_at' => '2026-12-09 10:30:22', 'selesai_pada' => '2026-12-09 10:30:22',
            'dibatalkan_pada' => '2026-12-09 11:02:09', 'dibatalkan_oleh_nama' => 'Kak Prasetya',
            'alasan_batal' => 'Kasir salah scan Minyak Goreng 2x, transaksi diulang dengan jumlah yang benar.',
            'pelanggan_nama' => null, 'pelanggan_no_hp' => null, 'kasir_nama' => 'Asep Hidayat',
            'subtotal' => 55500, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 55500,
            'detail' => [
                ['nama_barang' => 'Minyak Goreng Bimoli 1000 ml', 'nama_satuan' => 'eceran', 'jumlah' => 3, 'isi' => 1, 'jumlah_stok' => 3, 'harga' => 18500, 'subtotal' => 55500],
            ],
            'pembayaran' => [['metode' => 'tunai', 'jumlah' => 55500, 'uang_diterima' => 60000, 'status' => 'lunas']],
            'riwayat_status' => [
                ['ke_status' => 'selesai', 'created_at' => '2026-12-09 10:30:22', 'oleh' => 'Asep Hidayat', 'catatan' => null],
                ['ke_status' => 'dibatalkan', 'created_at' => '2026-12-09 11:02:09', 'oleh' => 'Kak Prasetya', 'catatan' => 'Dibatalkan owner'],
            ],
        ],
        [
            'id' => 1047, 'no_faktur' => 'SH-20261209-0047', 'kanal' => 'online', 'pengambilan' => 'antar', 'status' => 'selesai',
            'created_at' => '2026-12-09 09:15:37', 'selesai_pada' => '2026-12-09 10:02:50',
            'pelanggan_nama' => 'Hendra Saputra', 'pelanggan_no_hp' => '0821-1180-3392', 'kasir_nama' => 'Dewi Anggraeni',
            'alamat_antar' => 'Perum Bukit Indah Blok C-7, Sukamelang, Subang', 'jarak_km' => 2.95, 'nama_pengantar' => 'Yudi',
            'subtotal' => 127000, 'ongkir' => 15000, 'potongan_poin' => 0, 'total' => 142000,
            'detail' => [
                ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 74000, 'subtotal' => 74000],
                ['nama_barang' => 'Sabun Cuci Piring Sunlight 750 ml', 'nama_satuan' => 'eceran', 'jumlah' => 1, 'isi' => 1, 'jumlah_stok' => 1, 'harga' => 14000, 'subtotal' => 14000],
                ['nama_barang' => 'Mi Instan Goreng Indomie 85 g', 'nama_satuan' => 'rencengan', 'jumlah' => 1, 'isi' => 10, 'jumlah_stok' => 10, 'harga' => 30000, 'subtotal' => 30000],
                ['nama_barang' => 'Teh Botol Sosro 350 ml', 'nama_satuan' => 'eceran', 'jumlah' => 2, 'isi' => 1, 'jumlah_stok' => 2, 'harga' => 4500, 'subtotal' => 9000],
            ],
            'pembayaran' => [['metode' => 'cod', 'jumlah' => 142000, 'uang_diterima' => 150000, 'status' => 'lunas']],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 09:15:37', 'oleh' => 'Hendra Saputra', 'catatan' => 'COD'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 09:20:11', 'oleh' => 'Dewi Anggraeni', 'catatan' => null],
                ['ke_status' => 'diantar', 'created_at' => '2026-12-09 09:41:05', 'oleh' => 'Dewi Anggraeni', 'catatan' => 'Pengantar: Yudi'],
                ['ke_status' => 'selesai', 'created_at' => '2026-12-09 10:02:50', 'oleh' => 'Dewi Anggraeni', 'catatan' => 'Uang COD diterima'],
            ],
        ],
        [
            'id' => 1046, 'no_faktur' => 'SH-20261209-0046', 'kanal' => 'manual', 'pengambilan' => 'antar', 'status' => 'disiapkan',
            'created_at' => '2026-12-09 08:50:03', 'selesai_pada' => null,
            'pelanggan_nama' => 'Bu Nining (WA)', 'pelanggan_no_hp' => '0852-2390-1187', 'kasir_nama' => 'Dewi Anggraeni',
            'alamat_antar' => 'Jl. Otista Gg. Melati No. 4, Karanganyar, Subang', 'jarak_km' => 0.72, 'nama_pengantar' => null,
            'subtotal' => 37000, 'ongkir' => 5000, 'potongan_poin' => 0, 'total' => 42000,
            'detail' => [
                ['nama_barang' => 'Minyak Goreng Bimoli 1000 ml', 'nama_satuan' => 'eceran', 'jumlah' => 2, 'isi' => 1, 'jumlah_stok' => 2, 'harga' => 18500, 'subtotal' => 37000],
            ],
            'pembayaran' => [['metode' => 'cod', 'jumlah' => 42000, 'uang_diterima' => null, 'status' => 'menunggu']],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 08:50:03', 'oleh' => 'Dewi Anggraeni', 'catatan' => 'Pesanan lewat WhatsApp'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 08:55:47', 'oleh' => 'Dewi Anggraeni', 'catatan' => null],
            ],
        ],
        [
            'id' => 1045, 'no_faktur' => 'SH-20261209-0045', 'kanal' => 'online', 'pengambilan' => 'antar', 'status' => 'dibatalkan',
            'created_at' => '2026-12-09 06:05:51', 'selesai_pada' => null,
            'dibatalkan_pada' => '2026-12-09 08:05:51', 'dibatalkan_oleh_nama' => null,
            'alasan_batal' => 'Melewati batas waktu pembayaran (2 jam).',
            'pelanggan_nama' => 'Yogi Pratama', 'pelanggan_no_hp' => '0896-1102-7754', 'kasir_nama' => null,
            'alamat_antar' => 'Jl. Mayjen Sutoyo No. 88, Soklat, Subang', 'jarak_km' => 1.21, 'nama_pengantar' => null,
            'subtotal' => 35000, 'ongkir' => 10000, 'potongan_poin' => 0, 'total' => 45000,
            'detail' => [
                ['nama_barang' => 'Gula Pasir Gulaku 1 kg', 'nama_satuan' => 'eceran', 'jumlah' => 2, 'isi' => 1, 'jumlah_stok' => 2, 'harga' => 17500, 'subtotal' => 35000],
            ],
            'pembayaran' => [['metode' => 'transfer', 'jumlah' => 45000, 'uang_diterima' => null, 'status' => 'menunggu']],
            'riwayat_status' => [
                ['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 06:05:51', 'oleh' => 'Yogi Pratama', 'catatan' => null],
                ['ke_status' => 'dibatalkan', 'created_at' => '2026-12-09 08:05:51', 'oleh' => null, 'catatan' => 'Batas waktu bayar habis'],
            ],
        ],
        [
            'id' => 1044, 'no_faktur' => 'SH-20261209-0044', 'kanal' => 'kasir', 'pengambilan' => 'di_toko', 'status' => 'selesai',
            'created_at' => '2026-12-09 07:32:18', 'selesai_pada' => '2026-12-09 07:32:18',
            'pelanggan_nama' => null, 'pelanggan_no_hp' => null, 'kasir_nama' => 'Asep Hidayat',
            'subtotal' => 22300, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 22300,
            'detail' => [
                ['nama_barang' => 'Sari Roti 250 ml', 'nama_satuan' => 'eceran', 'jumlah' => 2, 'isi' => 1, 'jumlah_stok' => 2, 'harga' => 6500, 'subtotal' => 13000],
                ['nama_barang' => 'Mi Instan Goreng Indomie 85 g', 'nama_satuan' => 'eceran', 'jumlah' => 3, 'isi' => 1, 'jumlah_stok' => 3, 'harga' => 3100, 'subtotal' => 9300],
            ],
            'pembayaran' => [['metode' => 'tunai', 'jumlah' => 22300, 'uang_diterima' => 25000, 'status' => 'lunas']],
            'riwayat_status' => [['ke_status' => 'selesai', 'created_at' => '2026-12-09 07:32:18', 'oleh' => 'Asep Hidayat', 'catatan' => null]],
        ],
    ];

    // Data dari controller sudah tersaring (query). Penyaringan array di bawah hanya untuk data dummy.
    $grupStatus = [
        'selesai' => ['selesai'],
        'berjalan' => ['menunggu_pembayaran', 'baru', 'disiapkan', 'diantar', 'siap_diambil'],
        'dibatalkan' => ['dibatalkan'],
    ];
    $daftar = isset($paginasi) ? $semuaTransaksi : array_values(array_filter($semuaTransaksi, function ($t) use ($dari, $sampai, $kanalFilter, $statusFilter, $grupStatus, $q) {
        $tgl = substr($t['created_at'], 0, 10);
        if ($tgl < $dari->toDateString() || $tgl > $sampai->toDateString()) return false;
        if ($kanalFilter && $t['kanal'] !== $kanalFilter) return false;
        if ($statusFilter && !in_array($t['status'], $grupStatus[$statusFilter], true)) return false;
        if ($q !== '' && !str_contains(strtolower($t['no_faktur'] . ' ' . ($t['pelanggan_nama'] ?? '')), strtolower($q))) return false;
        return true;
    }));
    $selesai = array_filter($daftar, fn ($t) => $t['status'] === 'selesai');
    $ringkasan = $ringkasan ?? [
        'total_selesai' => array_sum(array_column($selesai, 'total')),
        'jumlah_selesai' => count($selesai),
        'jumlah_batal' => count(array_filter($daftar, fn ($t) => $t['status'] === 'dibatalkan')),
        'jumlah_berjalan' => count(array_filter($daftar, fn ($t) => in_array($t['status'], $grupStatus['berjalan'], true))),
    ];

    // DUMMY: transaksi yang dibuka (controller: Penjualan::with(...)->find(request('detail')))
    $detailId = (int) request('detail');
    $dipilih = isset($paginasi) ? ($dipilih ?? null) : collect($semuaTransaksi)->firstWhere('id', $detailId);

    // ---------- Helper tampilan ----------
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggal = function (string $waktu) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($waktu);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->year;
    };
    $jam = fn (string $waktu): string => \Illuminate\Support\Carbon::parse($waktu)->format('H.i');

    $labelStatus = function (array $t): array {
        if ($t['status'] === 'dibatalkan') {
            // Dibatalkan setelah selesai = dibatalkan owner; sebelum selesai = dibatalkan (sistem/pelanggan/kasir)
            return !empty($t['selesai_pada']) ? ['Dibatalkan Owner', 'danger'] : ['Dibatalkan', 'danger'];
        }
        return [
            'menunggu_pembayaran' => ['Menunggu Bayar', 'cream'],
            'baru' => ['Baru', 'accent'],
            'disiapkan' => ['Disiapkan', 'mint'],
            'diantar' => ['Diantar', 'mint'],
            'siap_diambil' => ['Siap Diambil', 'mint'],
            'selesai' => ['Selesai', 'primary'],
        ][$t['status']] ?? [$t['status'], 'mint'];
    };
    $namaStatus = [
        'menunggu_pembayaran' => 'Menunggu pembayaran', 'baru' => 'Pesanan baru', 'disiapkan' => 'Disiapkan',
        'diantar' => 'Diantar', 'siap_diambil' => 'Siap diambil', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
    ];
    $labelKanal = ['kasir' => 'Kasir', 'online' => 'Online', 'manual' => 'Manual (WA)'];
    $ikonKanal = ['kasir' => 'point_of_sale', 'online' => 'smartphone', 'manual' => 'chat'];
    $labelPengambilan = ['di_toko' => 'Beli di toko', 'antar' => 'Diantar', 'ambil' => 'Ambil di toko'];
    // saldo_minyak sengaja tidak ada (dihapus di skema v2)
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'cod' => 'COD'];
    $labelBayar = [
        'menunggu' => ['Belum dibayar', 'cream'], 'menunggu_verifikasi' => ['Menunggu verifikasi', 'accent'],
        'lunas' => ['Lunas', 'primary'], 'ditolak' => ['Ditolak', 'danger'],
    ];

    $urlDetail = fn (int $id): string => request()->fullUrlWithQuery(['detail' => $id]);
    $urlTutup = request()->fullUrlWithQuery(['detail' => null]);

    $kelasSegmen = fn (bool $aktif): string => 'inline-flex items-center justify-center px-3 py-1.5 rounded text-label-md whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark hover:bg-white');
    $label = 'text-label-sm text-on-surface-variant';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';

    $teksRentang = $dari->equalTo($sampai) ? $tanggal($dari->toDateString()) : $tanggal($dari->toDateString()) . ' – ' . $tanggal($sampai->toDateString());
@endphp

@section('title', 'Transaksi — Sumber Hemart')
@section('active_nav', 'transaksi')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Transaksi</h1>
            <p class="text-body-md text-mint lg:text-on-surface-variant">Riwayat penjualan kasir dan online. Transaksi yang sudah selesai hanya bisa dibatalkan owner.</p>
        </div>
    </header>
@endsection

@section('content')
    {{-- ================= Filter ================= --}}
    <section aria-label="Filter transaksi" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <nav aria-label="Rentang tanggal" class="flex max-w-full overflow-x-auto p-1 rounded-md bg-mint">
                @foreach (['hari_ini' => 'Hari Ini', 'kemarin' => 'Kemarin', '7_hari' => '7 Hari'] as $k => $teks)
                    <a href="{{ request()->fullUrlWithQuery(['rentang' => $k, 'dari' => null, 'sampai' => null, 'detail' => null]) }}" @if ($rentang === $k) aria-current="true" @endif class="{{ $kelasSegmen($rentang === $k) }}">{{ $teks }}</a>
                @endforeach
                <button type="button" id="tombol-kustom" aria-expanded="{{ $rentang === 'kustom' ? 'true' : 'false' }}" aria-controls="rentang-kustom" class="{{ $kelasSegmen($rentang === 'kustom') }}">Pilih Tanggal</button>
            </nav>
            <p class="text-label-md text-on-surface-variant">{{ $teksRentang }}</p>
        </div>

        <form method="GET" action="{{ route('owner.transaksi') }}" class="grid grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] gap-3 items-end">
            <input type="hidden" name="rentang" id="input-rentang" value="{{ $rentang }}">

            <div id="rentang-kustom" class="{{ $rentang === 'kustom' ? 'grid' : 'hidden' }} col-span-2 lg:col-span-4 grid-cols-2 gap-3">
                <label class="flex flex-col gap-1">
                    <span class="{{ $label }}">Dari</span>
                    <input type="date" name="dari" value="{{ $dari->toDateString() }}" max="{{ $hariIni }}" class="{{ $input }}">
                </label>
                <label class="flex flex-col gap-1">
                    <span class="{{ $label }}">Sampai</span>
                    <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" max="{{ $hariIni }}" class="{{ $input }}">
                </label>
            </div>

            <label class="col-span-2 lg:col-span-1 flex flex-col gap-1">
                <span class="{{ $label }}">Cari</span>
                <span class="relative">
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                    <input type="search" name="q" value="{{ $q }}" placeholder="No. faktur atau nama pelanggan" class="{{ $input }} pl-10">
                </span>
            </label>
            <label class="flex flex-col gap-1">
                <span class="{{ $label }}">Kanal</span>
                <select name="kanal" class="{{ $input }}">
                    <option value="">Semua kanal</option>
                    @foreach ($labelKanal as $k => $teks)
                        <option value="{{ $k }}" @selected($kanalFilter === $k)>{{ $teks }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1">
                <span class="{{ $label }}">Status</span>
                <select name="status" class="{{ $input }}">
                    <option value="">Semua status</option>
                    <option value="selesai" @selected($statusFilter === 'selesai')>Selesai</option>
                    <option value="berjalan" @selected($statusFilter === 'berjalan')>Masih berjalan</option>
                    <option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option>
                </select>
            </label>
            <div class="col-span-2 lg:col-span-1 flex gap-2">
                <button type="submit" class="flex-1 lg:flex-none inline-flex items-center justify-center gap-1 px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    Terapkan
                </button>
                @if ($q !== '' || $kanalFilter || $statusFilter || $rentang !== 'hari_ini')
                    <a href="{{ route('owner.transaksi') }}" class="inline-flex items-center justify-center px-3 py-2 rounded border border-outline text-label-lg text-on-surface hover:bg-mint transition-colors duration-state-change">Reset</a>
                @endif
            </div>
        </form>
    </section>

    {{-- ================= Ringkasan ================= --}}
    <section aria-label="Ringkasan transaksi" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-owner.summary-card class="col-span-2 lg:col-span-1" title="Total Penjualan (selesai)" :value="$rupiah($ringkasan['total_selesai'])" icon="payments" />
        <x-owner.summary-card title="Selesai" :value="$ringkasan['jumlah_selesai']" icon="task_alt" />
        <x-owner.summary-card title="Masih Berjalan" :value="$ringkasan['jumlah_berjalan']" icon="pending_actions" icon-color="text-accent" />
        <x-owner.summary-card class="col-span-2 lg:col-span-1" title="Dibatalkan" :value="$ringkasan['jumlah_batal']" icon="block" icon-color="text-danger" />
    </section>

    {{-- ================= Daftar + detail ================= --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-6">
        <section aria-labelledby="judul-daftar" class="xl:col-span-7 bg-white rounded-md shadow-card flex flex-col">
            <header class="flex items-center justify-between gap-2 px-4 py-3 border-b border-outline-variant">
                <h2 id="judul-daftar" class="text-title-md text-on-surface">Daftar Transaksi</h2>
                <span class="text-label-md text-on-surface-variant tabular-nums">{{ count($daftar) }} transaksi</span>
            </header>

            @if (count($daftar) === 0)
                <div class="flex flex-col items-center gap-2 px-4 py-12 text-center">
                    <span class="material-symbols-outlined text-[40px] text-outline" aria-hidden="true">receipt_long</span>
                    <p class="text-title-md text-on-surface">Tidak ada transaksi</p>
                    <p class="text-body-sm text-on-surface-variant">Coba ubah rentang tanggal atau filter.</p>
                </div>
            @else
                <ul class="divide-y divide-outline-variant">
                    @foreach ($daftar as $t)
                        @php
                            [$teksStatus, $warnaStatus] = $labelStatus($t);
                            $aktif = $dipilih && $dipilih['id'] === $t['id'];
                            $metode = implode(' + ', array_map(fn ($p) => $labelMetode[$p['metode']] ?? $p['metode'], $t['pembayaran']));
                        @endphp
                        <li>
                            <a
                                href="{{ $urlDetail($t['id']) }}"
                                @if ($aktif) aria-current="true" @endif
                                class="flex items-start gap-3 px-4 py-3 transition-colors duration-state-change {{ $aktif ? 'bg-cream' : 'hover:bg-mint' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
                            >
                                <span class="w-9 h-9 rounded-md bg-mint text-primary flex items-center justify-center shrink-0" aria-hidden="true">
                                    <span class="material-symbols-outlined text-[20px]">{{ $ikonKanal[$t['kanal']] }}</span>
                                </span>
                                <span class="flex-1 min-w-0 flex flex-col gap-0.5">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="font-mono text-mono-sm text-on-surface">{{ $t['no_faktur'] }}</span>
                                        <x-owner.status-badge :variant="$warnaStatus">{{ $teksStatus }}</x-owner.status-badge>
                                    </span>
                                    <span class="text-body-sm text-on-surface-variant truncate">
                                        {{ $jam($t['created_at']) }} · {{ $labelKanal[$t['kanal']] }} · {{ $t['pelanggan_nama'] ?? 'Umum' }}
                                    </span>
                                    <span class="text-body-sm text-on-surface-variant">{{ count($t['detail']) }} barang · {{ $metode }}</span>
                                </span>
                                <span class="flex flex-col items-end gap-0.5 shrink-0">
                                    <span class="text-label-lg tabular-nums {{ $t['status'] === 'dibatalkan' ? 'text-on-surface-variant line-through' : 'text-primary-dark' }}">{{ $rupiah($t['total']) }}</span>
                                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">chevron_right</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @isset($paginasi)
                    <x-owner.paginasi :paginator="$paginasi" satuan="transaksi" label="Navigasi halaman transaksi" />
                @else
                    <footer class="flex items-center justify-between gap-2 px-4 py-3 border-t border-outline-variant text-body-sm text-on-surface-variant">
                        <span>Menampilkan 1–{{ count($daftar) }} dari {{ count($daftar) }}</span>
                    </footer>
                @endisset
            @endif
        </section>

        {{-- Panel detail: layar penuh di HP, laci kanan di tablet–lg, kolom kanan sticky di xl --}}
        @if ($dipilih)
            @php
                [$teksStatus, $warnaStatus] = $labelStatus($dipilih);
                $bisaVoid = $dipilih['status'] === 'selesai';
                $poinKembali = intdiv($dipilih['potongan_poin'], max(1, $nilaiPoinRupiah));
            @endphp
            {{-- Latar gelap untuk laci detail (tablet–1279px); klik = tutup --}}
            <a href="{{ $urlTutup }}" aria-label="Tutup detail" tabindex="-1" class="hidden md:block xl:hidden fixed inset-0 z-40 bg-black/50"></a>
            <aside
                id="panel-detail"
                aria-labelledby="judul-detail"
                class="fixed inset-0 z-40 overflow-y-auto bg-white md:left-auto md:w-full md:max-w-md md:shadow-header xl:static xl:inset-auto xl:w-auto xl:max-w-none xl:shadow-none xl:z-auto xl:overflow-visible xl:bg-transparent xl:col-span-5"
            >
                <div class="flex flex-col xl:sticky xl:top-6 xl:max-h-[calc(100vh-3rem)] xl:overflow-y-auto xl:bg-white xl:rounded-md xl:shadow-card">
                    <header class="sticky top-0 z-10 bg-white flex items-start justify-between gap-3 px-4 py-3 border-b border-outline-variant">
                        <div class="flex flex-col gap-1 min-w-0">
                            <span class="text-label-sm text-on-surface-variant">Detail transaksi</span>
                            <h2 id="judul-detail" class="font-mono text-title-md text-on-surface break-all">{{ $dipilih['no_faktur'] }}</h2>
                            <span class="flex flex-wrap items-center gap-2">
                                <x-owner.status-badge :variant="$warnaStatus" size="md">{{ $teksStatus }}</x-owner.status-badge>
                                <span class="text-body-sm text-on-surface-variant">{{ $tanggal($dipilih['created_at']) }}, {{ $jam($dipilih['created_at']) }}</span>
                            </span>
                        </div>
                        <a href="{{ $urlTutup }}" aria-label="Tutup detail" class="inline-flex items-center justify-center w-9 h-9 rounded-full text-on-surface-variant hover:bg-mint hover:text-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
                        </a>
                    </header>

                    <div class="flex flex-col gap-5 p-4 pb-8">
                        {{-- Info --}}
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-body-md">
                            <div class="flex flex-col gap-0.5">
                                <dt class="{{ $label }}">Kanal</dt>
                                <dd class="text-on-surface">{{ $labelKanal[$dipilih['kanal']] }} · {{ $labelPengambilan[$dipilih['pengambilan']] }}</dd>
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <dt class="{{ $label }}">Kasir</dt>
                                <dd class="text-on-surface">{{ $dipilih['kasir_nama'] ?? '—' }}</dd>
                            </div>
                            <div class="col-span-2 flex flex-col gap-0.5">
                                <dt class="{{ $label }}">Pelanggan</dt>
                                <dd class="text-on-surface">
                                    @if ($dipilih['pelanggan_nama'])
                                        {{ $dipilih['pelanggan_nama'] }} <span class="text-on-surface-variant tabular-nums">· {{ $dipilih['pelanggan_no_hp'] }}</span>
                                    @else
                                        Umum (tanpa member)
                                    @endif
                                </dd>
                            </div>
                            @if ($dipilih['pengambilan'] === 'antar')
                                <div class="col-span-2 flex flex-col gap-0.5">
                                    <dt class="{{ $label }}">Alamat antar</dt>
                                    <dd class="text-on-surface">{{ $dipilih['alamat_antar'] }} <span class="text-on-surface-variant">· ±{{ number_format($dipilih['jarak_km'], 2, ',', '.') }} km</span></dd>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <dt class="{{ $label }}">Pengantar</dt>
                                    <dd class="text-on-surface">{{ $dipilih['nama_pengantar'] ?? 'Belum dipilih' }}</dd>
                                </div>
                            @endif
                            @if (!empty($dipilih['selesai_pada']))
                                <div class="flex flex-col gap-0.5">
                                    <dt class="{{ $label }}">Selesai</dt>
                                    <dd class="text-on-surface tabular-nums">{{ $jam($dipilih['selesai_pada']) }}</dd>
                                </div>
                            @endif
                        </dl>

                        {{-- Barang --}}
                        <section aria-labelledby="judul-barang" class="flex flex-col gap-2">
                            <h3 id="judul-barang" class="text-label-lg text-on-surface">Barang ({{ count($dipilih['detail']) }})</h3>
                            <ul class="divide-y divide-outline-variant rounded-md border border-outline-variant">
                                @foreach ($dipilih['detail'] as $d)
                                    <li class="flex items-start justify-between gap-3 px-3 py-2">
                                        <span class="flex flex-col gap-0.5 min-w-0">
                                            <span class="text-body-md font-semibold text-on-surface">{{ $d['nama_barang'] }}</span>
                                            <span class="text-body-sm text-on-surface-variant tabular-nums">
                                                {{ $d['jumlah'] }} {{ $d['nama_satuan'] }}{{ $d['isi'] > 1 ? ' (isi ' . $d['isi'] . ')' : '' }} × {{ $rupiah($d['harga']) }}
                                            </span>
                                        </span>
                                        <span class="text-body-md text-on-surface tabular-nums shrink-0">{{ $rupiah($d['subtotal']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <dl class="flex flex-col gap-1 text-body-md">
                                <div class="flex justify-between gap-3"><dt class="text-on-surface-variant">Subtotal</dt><dd class="tabular-nums">{{ $rupiah($dipilih['subtotal']) }}</dd></div>
                                @if ($dipilih['ongkir'] > 0)
                                    <div class="flex justify-between gap-3"><dt class="text-on-surface-variant">Ongkir</dt><dd class="tabular-nums">{{ $rupiah($dipilih['ongkir']) }}</dd></div>
                                @endif
                                @if ($dipilih['potongan_poin'] > 0)
                                    <div class="flex justify-between gap-3"><dt class="text-on-surface-variant">Potongan poin</dt><dd class="tabular-nums text-primary">− {{ $rupiah($dipilih['potongan_poin']) }}</dd></div>
                                @endif
                                <div class="flex justify-between gap-3 border-t border-outline-variant pt-2 mt-1">
                                    <dt class="text-label-lg text-on-surface">Total</dt>
                                    <dd class="font-display text-headline-md text-primary-dark tabular-nums">{{ $rupiah($dipilih['total']) }}</dd>
                                </div>
                            </dl>
                        </section>

                        {{-- Pembayaran --}}
                        <section aria-labelledby="judul-bayar" class="flex flex-col gap-2">
                            <h3 id="judul-bayar" class="text-label-lg text-on-surface">Pembayaran</h3>
                            @foreach ($dipilih['pembayaran'] as $p)
                                @php [$teksBayar, $warnaBayar] = $labelBayar[$p['status']]; @endphp
                                <div class="flex flex-col gap-1 rounded-md bg-mint px-3 py-2">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="flex items-center gap-2">
                                            <span class="text-label-lg text-on-surface">{{ $labelMetode[$p['metode']] ?? $p['metode'] }}</span>
                                            <x-owner.status-badge :variant="$warnaBayar">{{ $teksBayar }}</x-owner.status-badge>
                                        </span>
                                        <span class="text-body-md tabular-nums">{{ $rupiah($p['jumlah']) }}</span>
                                    </div>
                                    @if ($p['uang_diterima'])
                                        <p class="text-body-sm text-on-surface-variant tabular-nums">Diterima {{ $rupiah($p['uang_diterima']) }} · Kembali {{ $rupiah($p['uang_diterima'] - $p['jumlah']) }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </section>

                        {{-- Riwayat status (tabel riwayat_status) --}}
                        <section aria-labelledby="judul-riwayat" class="flex flex-col gap-2">
                            <h3 id="judul-riwayat" class="text-label-lg text-on-surface">Riwayat Status</h3>
                            <ol class="flex flex-col">
                                @foreach ($dipilih['riwayat_status'] as $r)
                                    <li class="relative flex gap-3 pb-3 last:pb-0">
                                        @unless ($loop->last)
                                            <span class="absolute left-[5px] top-4 bottom-0 w-px bg-outline-variant" aria-hidden="true"></span>
                                        @endunless
                                        <span class="relative mt-1.5 w-[11px] h-[11px] rounded-full shrink-0 {{ $r['ke_status'] === 'dibatalkan' ? 'bg-danger' : ($loop->last ? 'bg-primary' : 'bg-outline') }}" aria-hidden="true"></span>
                                        <span class="flex flex-col gap-0.5">
                                            <span class="text-body-md text-on-surface"><span class="font-semibold">{{ $namaStatus[$r['ke_status']] }}</span> · <span class="tabular-nums">{{ $jam($r['created_at']) }}</span></span>
                                            <span class="text-body-sm text-on-surface-variant">oleh {{ $r['oleh'] ?? 'Sistem' }}{{ $r['catatan'] ? ' — ' . $r['catatan'] : '' }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </section>

                        {{-- Pembatalan oleh owner / status pembatalan --}}
                        @if ($dipilih['status'] === 'dibatalkan')
                            <section class="rounded-md bg-danger-container px-3 py-3 flex flex-col gap-1">
                                <h3 class="text-label-lg text-on-danger-container">{{ $teksStatus }} · {{ $tanggal($dipilih['dibatalkan_pada']) }}, {{ $jam($dipilih['dibatalkan_pada']) }}</h3>
                                <p class="text-body-sm text-on-danger-container">Oleh {{ $dipilih['dibatalkan_oleh_nama'] ?? 'Sistem' }}. Alasan: {{ $dipilih['alasan_batal'] }}</p>
                                <p class="text-body-sm text-on-danger-container">Stok dan poin sudah dikembalikan. Transaksi ini tidak dihitung di laporan.</p>
                            </section>
                        @elseif ($bisaVoid)
                            <section class="rounded-md border border-danger/40 px-3 py-3 flex flex-col gap-2">
                                <h3 class="text-label-lg text-on-surface">Batalkan transaksi</h3>
                                <p class="text-body-sm text-on-surface-variant">Pakai kalau transaksi salah input atau barang dikembalikan. Stok dan poin dikembalikan otomatis; transaksi tetap tersimpan dengan tanda Dibatalkan Owner.</p>
                                <button type="button" id="tombol-void" class="self-start inline-flex items-center gap-1 px-4 py-2 rounded bg-white border border-danger text-danger text-label-lg hover:bg-danger-container transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">block</span>
                                    Batalkan Transaksi
                                </button>
                            </section>
                        @else
                            <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">Pesanan masih berjalan. Status diubah kasir dari halaman pesanan; pembatalan oleh owner hanya untuk transaksi yang sudah selesai.</p>
                        @endif
                    </div>
                </div>
            </aside>

            {{-- ================= Modal batalkan transaksi ================= --}}
            @if ($bisaVoid)
                <div id="void-modal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end lg:items-center justify-center lg:p-4" role="dialog" aria-modal="true" aria-labelledby="void-modal-title">
                    <form id="void-form" method="POST" action="{{ route('owner.transaksi.batalkan', $dipilih['id']) }}" class="w-full max-w-2xl lg:max-w-md bg-white rounded-t-lg lg:rounded-md max-h-[85vh] overflow-y-auto p-5 lg:p-6 shadow-header flex flex-col gap-4">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex flex-col gap-0.5">
                                <h2 id="void-modal-title" class="font-display text-headline-md text-danger">Batalkan Transaksi?</h2>
                                <p class="text-body-sm text-on-surface-variant"><span class="font-mono">{{ $dipilih['no_faktur'] }}</span> · {{ $rupiah($dipilih['total']) }}</p>
                            </div>
                            <button type="button" data-tutup-modal aria-label="Tutup dialog" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-mint hover:text-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                            </button>
                        </div>

                        <div class="flex flex-col gap-2 rounded-md bg-mint border border-outline-variant px-3 py-2">
                            <p class="text-label-md text-on-surface">Yang terjadi otomatis:</p>
                            <ul class="flex flex-col gap-1 text-body-sm text-on-surface">
                                @foreach ($dipilih['detail'] as $d)
                                    <li class="flex justify-between gap-3"><span>{{ $d['nama_barang'] }}</span><span class="text-primary tabular-nums shrink-0">+{{ $d['jumlah_stok'] }} pcs</span></li>
                                @endforeach
                                @if ($poinKembali > 0)
                                    <li class="flex justify-between gap-3 border-t border-outline-variant pt-1"><span>Poin dikembalikan ke {{ $dipilih['pelanggan_nama'] }}</span><span class="text-primary tabular-nums shrink-0">+{{ $poinKembali }} poin</span></li>
                                @endif
                            </ul>
                        </div>

                        <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">
                            Uang <strong class="font-semibold">{{ $rupiah($dipilih['total']) }}</strong> ({{ implode(' + ', array_map(fn ($p) => $labelMetode[$p['metode']] ?? $p['metode'], $dipilih['pembayaran'])) }}) <strong class="font-semibold">tidak</strong> dikembalikan otomatis. Kembalikan ke pelanggan secara langsung.
                        </p>

                        <label class="flex flex-col gap-1">
                            <span class="text-label-md text-primary-dark">Alasan pembatalan <span class="text-danger">*</span></span>
                            <textarea id="void-alasan" name="alasan_batal" rows="3" required minlength="10" maxlength="255" placeholder="Contoh: kasir salah scan jumlah, transaksi diulang" class="{{ $input }}"></textarea>
                            <span class="flex justify-between text-body-sm text-on-surface-variant"><span>Minimal 10 karakter.</span><span id="void-hitung" class="tabular-nums">0/255</span></span>
                        </label>

                        <label class="flex items-start gap-2 text-body-sm text-on-surface cursor-pointer">
                            <input type="checkbox" id="void-konfirmasi" required class="mt-0.5 w-4 h-4 accent-danger shrink-0">
                            Saya sudah memastikan barang/uang dengan pelanggan. Pembatalan ini tidak bisa diurungkan.
                        </label>

                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" data-tutup-modal class="px-3 py-2.5 rounded bg-white text-on-surface border border-outline text-label-lg transition-colors duration-state-change hover:bg-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                                Batal
                            </button>
                            <button type="submit" id="void-kirim" disabled class="px-3 py-2.5 rounded bg-danger text-white text-label-lg transition-colors duration-state-change hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger">
                                Ya, Batalkan
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        @else
            <aside class="hidden xl:flex xl:col-span-5 flex-col items-center justify-center gap-2 rounded-md border-2 border-dashed border-outline px-6 py-16 text-center self-start">
                <span class="material-symbols-outlined text-[36px] text-outline" aria-hidden="true">receipt_long</span>
                <p class="text-title-md text-on-surface">Pilih transaksi</p>
                <p class="text-body-sm text-on-surface-variant">Detail barang, pembayaran, riwayat status, dan tombol batalkan tampil di sini.</p>
            </aside>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ---------- Rentang tanggal kustom ----------
            const tombolKustom = document.getElementById('tombol-kustom');
            const kotakKustom = document.getElementById('rentang-kustom');
            tombolKustom.addEventListener('click', function () {
                const tampil = kotakKustom.classList.contains('hidden');
                kotakKustom.classList.toggle('hidden', !tampil);
                kotakKustom.classList.toggle('grid', tampil);
                tombolKustom.setAttribute('aria-expanded', String(tampil));
                document.getElementById('input-rentang').value = tampil ? 'kustom' : '{{ $rentang === 'kustom' ? 'hari_ini' : $rentang }}';
                if (tampil) kotakKustom.querySelector('input').focus();
            });

            // ---------- Panel detail layar penuh (di bawah xl): kunci scroll halaman ----------
            const panel = document.getElementById('panel-detail');
            if (panel) {
                const xl = window.matchMedia('(min-width: 1280px)');
                const kunci = () => document.body.classList.toggle('overflow-hidden', !xl.matches);
                kunci();
                xl.addEventListener('change', kunci);
                document.addEventListener('keydown', function (e) {
                    const modalTerbuka = document.getElementById('void-modal') && !document.getElementById('void-modal').classList.contains('hidden');
                    if (e.key === 'Escape' && !modalTerbuka) window.location.href = @json($urlTutup);
                });
            }

            // ---------- Modal void ----------
            const modal = document.getElementById('void-modal');
            if (!modal) return;
            const form = document.getElementById('void-form');
            const alasan = document.getElementById('void-alasan');
            const konfirmasi = document.getElementById('void-konfirmasi');
            const kirim = document.getElementById('void-kirim');
            const hitung = document.getElementById('void-hitung');

            function cekSiap() {
                hitung.textContent = alasan.value.length + '/255';
                kirim.disabled = !(alasan.value.trim().length >= 10 && konfirmasi.checked);
            }

            function bukaModal() {
                modal.classList.remove('hidden');
                alasan.focus();
            }
            function tutupModal() {
                modal.classList.add('hidden');
                document.getElementById('tombol-void').focus();
            }

            document.getElementById('tombol-void').addEventListener('click', bukaModal);
            modal.addEventListener('click', function (e) {
                if (e.target === modal || e.target.closest('[data-tutup-modal]')) tutupModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutupModal();
            });
            alasan.addEventListener('input', cekSiap);
            konfirmasi.addEventListener('change', cekSiap);

            form.addEventListener('submit', function (e) {
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: pembatalan transaksi dibuat di MODE BACKEND.');
                    return;
                }
                kirim.disabled = true; // cegah submit ganda (server tetap wajib menolak pembatalan kedua)
            });
        });
    </script>
@endpush
