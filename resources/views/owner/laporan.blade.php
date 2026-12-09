@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // Tab aktif dari query (?tab=) supaya filter tiap tab tetap membuka tab yang sama setelah reload
    $daftarTab = [
        ['key' => 'penjualan', 'label' => 'Penjualan', 'pendek' => 'Penjualan'],
        ['key' => 'terlaris', 'label' => 'Produk Terlaris', 'pendek' => 'Terlaris'],
        ['key' => 'stok', 'label' => 'Stok', 'pendek' => 'Stok'],
        ['key' => 'minyak', 'label' => 'Minyak Jelantah', 'pendek' => 'Minyak'],
    ];
    $tabAktif = in_array(request('tab'), array_column($daftarTab, 'key'), true) ? request('tab') : 'penjualan';

    // ================= Penjualan (L2 + L5) =================
    $periode = request('periode') === 'bulanan' ? 'bulanan' : 'harian';
    $kanal = in_array(request('kanal'), ['kasir', 'online'], true) ? request('kanal') : '';
    $dari = $dari ?? request('dari', $periode === 'harian' ? now()->subDays(6)->format('Y-m-d') : now()->subMonths(6)->format('Y-m'));
    $sampai = $sampai ?? request('sampai', $periode === 'harian' ? now()->format('Y-m-d') : now()->format('Y-m'));

    // DUMMY: penjualan berstatus selesai, dikelompokkan per hari / per bulan (filter dari, sampai, kanal belum diterapkan)
    $penjualanPerPeriode = $penjualanPerPeriode ?? ($periode === 'harian' ? [
        ['tanggal' => '2026-12-02', 'jumlah_transaksi' => 32, 'total_kasir' => 1800000, 'total_online' => 600000],
        ['tanggal' => '2026-12-03', 'jumlah_transaksi' => 53, 'total_kasir' => 3050000, 'total_online' => 1050000],
        ['tanggal' => '2026-12-04', 'jumlah_transaksi' => 34, 'total_kasir' => 1920000, 'total_online' => 680000],
        ['tanggal' => '2026-12-05', 'jumlah_transaksi' => 39, 'total_kasir' => 2290000, 'total_online' => 810000],
        ['tanggal' => '2026-12-06', 'jumlah_transaksi' => 36, 'total_kasir' => 2150000, 'total_online' => 750000],
        ['tanggal' => '2026-12-07', 'jumlah_transaksi' => 48, 'total_kasir' => 2810000, 'total_online' => 990000],
        ['tanggal' => '2026-12-08', 'jumlah_transaksi' => 42, 'total_kasir' => 2520000, 'total_online' => 930000],
    ] : [
        ['tanggal' => '2026-06-01', 'jumlah_transaksi' => 1180, 'total_kasir' => 68200000, 'total_online' => 16100000],
        ['tanggal' => '2026-07-01', 'jumlah_transaksi' => 1225, 'total_kasir' => 70400000, 'total_online' => 18900000],
        ['tanggal' => '2026-08-01', 'jumlah_transaksi' => 1302, 'total_kasir' => 73100000, 'total_online' => 21500000],
        ['tanggal' => '2026-09-01', 'jumlah_transaksi' => 1250, 'total_kasir' => 71000000, 'total_online' => 22800000],
        ['tanggal' => '2026-10-01', 'jumlah_transaksi' => 1340, 'total_kasir' => 75600000, 'total_online' => 25200000],
        ['tanggal' => '2026-11-01', 'jumlah_transaksi' => 1295, 'total_kasir' => 72900000, 'total_online' => 24700000],
        ['tanggal' => '2026-12-01', 'jumlah_transaksi' => 284, 'total_kasir' => 16540000, 'total_online' => 5810000],
    ]);

    // DUMMY: ringkasan periode terpilih. Controller kirim langsung hasil agregasi (jangan hitung di view).
    $totalDummy = array_sum(array_map(fn ($r) => $r['total_kasir'] + $r['total_online'], $penjualanPerPeriode));
    $ringkasanPenjualan = $ringkasanPenjualan ?? [
        'total' => $totalDummy,
        'jumlah_transaksi' => array_sum(array_column($penjualanPerPeriode, 'jumlah_transaksi')),
        'modal' => (int) round($totalDummy * 0.81),          // Σ penjualan_detail.harga_modal × jumlah_stok
        'item_tanpa_modal' => 3,                               // item terjual yang harga_modal-nya null
    ];
    $ringkasanPenjualan['rata_rata'] ??= $ringkasanPenjualan['jumlah_transaksi'] ? intdiv($ringkasanPenjualan['total'], $ringkasanPenjualan['jumlah_transaksi']) : 0;
    // Controller menghitung laba hanya dari item yang punya harga modal
    $ringkasanPenjualan['laba_kotor'] ??= $ringkasanPenjualan['total'] - $ringkasanPenjualan['modal'];

    // DUMMY: total per kanal (penjualan.kanal) dan per metode (pembayaran.metode, status lunas)
    $penjualanPerKanal = $penjualanPerKanal ?? [
        ['kanal' => 'kasir', 'label' => 'Kasir Toko', 'total' => array_sum(array_column($penjualanPerPeriode, 'total_kasir'))],
        ['kanal' => 'online', 'label' => 'Pesanan Online', 'total' => array_sum(array_column($penjualanPerPeriode, 'total_online'))],
    ];
    $penjualanPerMetode = $penjualanPerMetode ?? [
        ['metode' => 'tunai', 'label' => 'Tunai', 'total' => (int) round($totalDummy * 0.48)],
        ['metode' => 'qris', 'label' => 'QRIS', 'total' => (int) round($totalDummy * 0.28)],
        ['metode' => 'transfer', 'label' => 'Transfer', 'total' => (int) round($totalDummy * 0.16)],
        ['metode' => 'cod', 'label' => 'COD', 'total' => $totalDummy - (int) round($totalDummy * 0.48) - (int) round($totalDummy * 0.28) - (int) round($totalDummy * 0.16)],
    ];

    // Warna segmen (literal supaya terbaca Tailwind)
    $warnaKanal = [
        'kasir' => ['stroke' => 'stroke-primary', 'bg' => 'bg-primary'],
        'online' => ['stroke' => 'stroke-accent', 'bg' => 'bg-accent'],
    ];
    $warnaMetode = [
        'tunai' => ['stroke' => 'stroke-primary-dark', 'bg' => 'bg-primary-dark'],
        'qris' => ['stroke' => 'stroke-primary', 'bg' => 'bg-primary'],
        'transfer' => ['stroke' => 'stroke-accent', 'bg' => 'bg-accent'],
        'cod' => ['stroke' => 'stroke-primary-container', 'bg' => 'bg-primary-container border border-outline'],
    ];

    // ================= Produk terlaris (L3) =================
    $rentangTerlaris = in_array(request('rentang'), ['hari', 'minggu', 'bulan'], true) ? request('rentang') : 'minggu';
    $urutTerlaris = request('urut') === 'omzet' ? 'omzet' : 'jumlah';

    // DUMMY: penjualan_detail (penjualan selesai, kasir + online) GROUP BY varian_id, jumlah_terjual = SUM(jumlah_stok) dalam pcs
    $produkTerlaris = $produkTerlaris ?? [
        ['varian_id' => 2, 'nama_barang' => 'Minyak Goreng 1000 ml', 'jumlah_terjual' => 245, 'omzet' => 4532500],
        ['varian_id' => 5, 'nama_barang' => 'Mi Instan Goreng 85 g', 'jumlah_terjual' => 412, 'omzet' => 1277200],
        ['varian_id' => 3, 'nama_barang' => 'Beras Pandan Wangi 5 kg', 'jumlah_terjual' => 58, 'omzet' => 4292000],
        ['varian_id' => 7, 'nama_barang' => 'Gula Pasir 1 kg', 'jumlah_terjual' => 131, 'omzet' => 2292500],
        ['varian_id' => 6, 'nama_barang' => 'Teh Botol Sosro 350 ml', 'jumlah_terjual' => 186, 'omzet' => 837000],
        ['varian_id' => 4, 'nama_barang' => 'Kopi Bubuk Kapal Api 165 g', 'jumlah_terjual' => 74, 'omzet' => 1124800],
        ['varian_id' => 13, 'nama_barang' => 'Air Mineral 600 ml', 'jumlah_terjual' => 220, 'omzet' => 770000],
        ['varian_id' => 9, 'nama_barang' => 'Susu UHT Full Cream 1000 ml', 'jumlah_terjual' => 47, 'omzet' => 930600],
        ['varian_id' => 12, 'nama_barang' => 'Kecap Manis 520 ml', 'jumlah_terjual' => 52, 'omzet' => 1196000],
        ['varian_id' => 8, 'nama_barang' => 'Sabun Cuci Piring 750 ml', 'jumlah_terjual' => 39, 'omzet' => 546000],
    ];
    // Data controller sudah ORDER BY + LIMIT 10; usort ini hanya berpengaruh pada data contoh
    usort($produkTerlaris, fn ($a, $b) => $urutTerlaris === 'omzet' ? $b['omzet'] <=> $a['omzet'] : $b['jumlah_terjual'] <=> $a['jumlah_terjual']);
    $produkTerlaris = array_slice($produkTerlaris, 0, 10);
    $maksTerlaris = max(array_column($produkTerlaris, $urutTerlaris === 'omzet' ? 'omzet' : 'jumlah_terjual') ?: [1]);

    // ================= Stok (L4) =================
    // DUMMY: agregasi tabel varian
    $ringkasanStok = $ringkasanStok ?? [
        'total_varian' => 2048,
        'stok_menipis' => 8,
        'stok_habis' => 3,
        'nilai_stok' => 186450000,          // Σ stok × harga_beli
        'varian_tanpa_harga_beli' => 41,    // tidak ikut dihitung di nilai stok
    ];

    // DUMMY: varian dengan stok <= stok_minimum (urut: habis dulu, lalu stok paling sedikit)
    $stokPerluRestock = $stokPerluRestock ?? [
        ['varian_id' => 4, 'nama' => 'Kopi Bubuk Kapal Api', 'ukuran' => '165 g', 'sku' => 'SH-MIN-0088', 'kategori_nama' => 'Minuman', 'stok' => 0, 'stok_minimum' => 10],
        ['varian_id' => 8, 'nama' => 'Sabun Cuci Piring', 'ukuran' => '750 ml', 'sku' => 'SH-RMH-0033', 'kategori_nama' => 'Kebutuhan Rumah', 'stok' => 0, 'stok_minimum' => 6],
        ['varian_id' => 14, 'nama' => 'Tepung Terigu Segitiga', 'ukuran' => '1 kg', 'sku' => 'SH-SMB-0074', 'kategori_nama' => 'Sembako', 'stok' => 0, 'stok_minimum' => 8],
        ['varian_id' => 6, 'nama' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'sku' => 'SH-MIN-0041', 'kategori_nama' => 'Minuman', 'stok' => 5, 'stok_minimum' => 24],
        ['varian_id' => 2, 'nama' => 'Minyak Goreng', 'ukuran' => '1000 ml', 'sku' => 'SH-SMB-0012', 'kategori_nama' => 'Sembako', 'stok' => 6, 'stok_minimum' => 12],
        ['varian_id' => 9, 'nama' => 'Susu UHT Full Cream', 'ukuran' => '1000 ml', 'sku' => 'SH-MIN-0062', 'kategori_nama' => 'Minuman', 'stok' => 7, 'stok_minimum' => 10],
        ['varian_id' => 15, 'nama' => 'Susu Kental Manis', 'ukuran' => '370 g', 'sku' => 'SH-MIN-0109', 'kategori_nama' => 'Minuman', 'stok' => 4, 'stok_minimum' => 6],
        ['varian_id' => 16, 'nama' => 'Saus Sambal ABC', 'ukuran' => '335 ml', 'sku' => 'SH-SMB-0192', 'kategori_nama' => 'Sembako', 'stok' => 3, 'stok_minimum' => 5],
        ['varian_id' => 17, 'nama' => 'Deterjen Cair', 'ukuran' => '700 ml', 'sku' => 'SH-RMH-0118', 'kategori_nama' => 'Kebutuhan Rumah', 'stok' => 2, 'stok_minimum' => 5],
        ['varian_id' => 18, 'nama' => 'Keripik Singkong Balado', 'ukuran' => '200 g', 'sku' => 'SH-MKN-0102', 'kategori_nama' => 'Makanan Ringan', 'stok' => 4, 'stok_minimum' => 8],
        ['varian_id' => 19, 'nama' => 'Kecap Manis Bango', 'ukuran' => '550 ml', 'sku' => 'SH-SMB-0049', 'kategori_nama' => 'Sembako', 'stok' => 5, 'stok_minimum' => 6],
    ];

    // Sama dengan halaman Kelola Produk. Catatan backend: pindah ke accessor model Varian.
    $statusStok = fn (array $v): array => $v['stok'] <= 0
        ? ['key' => 'habis', 'label' => 'Habis', 'variant' => 'danger']
        : ($v['stok'] <= $v['stok_minimum']
            ? ['key' => 'menipis', 'label' => 'Stok Menipis', 'variant' => 'accent']
            : ['key' => 'aman', 'label' => 'Aman', 'variant' => 'primary']);

    // ================= Minyak jelantah (K4) =================
    $rentangMinyak = request('rentang_minyak') === 'semua' ? 'semua' : 'bulan';

    // DUMMY: dari tabel pengaturan
    $pengaturan = $pengaturan ?? ['tarif_minyak_per_kg' => 8000, 'nilai_poin_rupiah' => 1000];

    // DUMMY: agregasi setoran_minyak (rentang terpilih) dan saldo/mutasi poin
    $ringkasanMinyak = $ringkasanMinyak ?? ($rentangMinyak === 'bulan' ? [
        'berat_gram_diterima' => 128500, 'setoran_diterima' => 42, 'setoran_ditolak' => 6,
        'poin_beredar' => 1864, 'poin_ditukar' => 640,
    ] : [
        'berat_gram_diterima' => 412000, 'setoran_diterima' => 137, 'setoran_ditolak' => 19,
        'poin_beredar' => 1864, 'poin_ditukar' => 1432,
    ]);

    // DUMMY: setoran_minyak terbaru join pengguna. poin = snapshot saat setoran.
    $setoranTerbaru = $setoranTerbaru ?? [
        ['id' => 156, 'created_at' => '2026-12-08 10:12:00', 'pelanggan_nama' => 'Bu Siti Aminah', 'berat_gram' => 3500, 'status' => 'diterima', 'poin' => 28, 'alasan_tolak' => null],
        ['id' => 155, 'created_at' => '2026-12-08 09:40:00', 'pelanggan_nama' => 'Pak Dedi Kurniawan', 'berat_gram' => 1200, 'status' => 'ditolak', 'poin' => 0, 'alasan_tolak' => 'Minyak belum disaring'],
        ['id' => 154, 'created_at' => '2026-12-07 16:05:00', 'pelanggan_nama' => 'Bu Rina Marlina', 'berat_gram' => 2000, 'status' => 'diterima', 'poin' => 16, 'alasan_tolak' => null],
        ['id' => 153, 'created_at' => '2026-12-07 08:30:00', 'pelanggan_nama' => 'Pak Ujang Sopandi', 'berat_gram' => 5250, 'status' => 'diterima', 'poin' => 42, 'alasan_tolak' => null],
        ['id' => 152, 'created_at' => '2026-12-06 14:18:00', 'pelanggan_nama' => 'Bu Siti Aminah', 'berat_gram' => 1500, 'status' => 'diterima', 'poin' => 12, 'alasan_tolak' => null],
    ];

    // ================= Helper tampilan =================
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $persen = fn (int $bagian, int $total): int => $total > 0 ? (int) round($bagian / $total * 100) : 0;
    $kg = fn (int $gram): string => rtrim(rtrim(number_format($gram / 1000, 1, ',', '.'), '0'), ',') . ' kg';
    $juta = function (int $n): string {
        $v = $n / 1000000;
        return 'Rp ' . rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') . ' jt';
    };
    $tgl = fn (string $t, string $format): string => \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat($format);

    $labelPanjang = fn (array $r): string => $periode === 'harian' ? $tgl($r['tanggal'], 'j M') : $tgl($r['tanggal'], 'M Y');
    $labelPendek = fn (array $r): string => $periode === 'harian' ? $tgl($r['tanggal'], 'D') : $tgl($r['tanggal'], 'M');
    $labelBaris = fn (array $r): string => $periode === 'harian' ? $tgl($r['tanggal'], 'l, j M Y') : $tgl($r['tanggal'], 'F Y');

    $jumlahBaris = count($penjualanPerPeriode);
    $rentangLabel = $jumlahBaris
        ? ($periode === 'harian'
            ? $tgl($penjualanPerPeriode[0]['tanggal'], 'j M') . ' – ' . $tgl($penjualanPerPeriode[$jumlahBaris - 1]['tanggal'], 'j M Y')
            : $tgl($penjualanPerPeriode[0]['tanggal'], 'M') . ' – ' . $tgl($penjualanPerPeriode[$jumlahBaris - 1]['tanggal'], 'M Y'))
        : '-';

    // Geometri grafik garis (presentasi saja). Skala atas dibulatkan ke angka "rapi" (1, 2, 2,5, 5 × 10^n).
    $nilaiGrafik = array_map(fn ($r) => $r['total_kasir'] + $r['total_online'], $penjualanPerPeriode);
    $maksGrafik = max($nilaiGrafik ?: [0]);
    $tick = 1;
    if ($maksGrafik > 0) {
        $kasar = $maksGrafik / 5;
        $pangkat = 10 ** floor(log10($kasar));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $pangkat >= $kasar) {
                $tick = $m * $pangkat;
                break;
            }
        }
    }
    $jumlahTick = $maksGrafik > 0 ? (int) ceil($maksGrafik / $tick) : 1;
    $atasGrafik = $tick * $jumlahTick;

    $geometri = function (int $w, int $h, int $kiri, int $kanan, int $atas, int $bawah) use ($nilaiGrafik, $atasGrafik, $jumlahTick, $tick): array {
        $n = count($nilaiGrafik);
        $plotW = $w - $kiri - $kanan;
        $dasar = $h - $bawah;
        $plotH = $dasar - $atas;
        $titik = [];
        foreach ($nilaiGrafik as $i => $v) {
            $x = $n > 1 ? $kiri + $i * $plotW / ($n - 1) : $kiri + $plotW / 2;
            $y = $dasar - ($atasGrafik > 0 ? $v / $atasGrafik * $plotH : 0);
            $titik[] = [round($x, 1), round($y, 1)];
        }
        $garis = implode(' ', array_map(fn ($p) => $p[0] . ',' . $p[1], $titik));
        $area = $n ? $garis . ' ' . end($titik)[0] . ',' . $dasar . ' ' . $titik[0][0] . ',' . $dasar : '';
        $grid = [];
        for ($t = 1; $t <= $jumlahTick; $t++) {
            $grid[] = ['y' => round($dasar - $t * $tick / $atasGrafik * $plotH, 1), 'nilai' => (int) ($t * $tick)];
        }
        return compact('titik', 'garis', 'area', 'grid', 'dasar');
    };
    $grafikDesktop = $geometri(760, 220, 84, 28, 12, 34);
    $grafikHp = $geometri(320, 150, 16, 16, 10, 28);

    $lingkar = 2 * M_PI * 46; // keliling donut r=46

    // Kelas kontrol tersegmentasi & tab
    $kelasSegmen = fn (bool $aktif): string => 'inline-flex items-center justify-center px-3 py-1.5 rounded text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark hover:bg-white');
    $kelasTab = fn (bool $aktif): string => 'report-tab rounded text-label-md transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:bg-mint');

    $label = 'text-label-sm text-on-surface-variant';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Laporan — Sumber Hemart')
@section('active_nav', 'laporan')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-1 lg:gap-3">
            <div class="flex flex-col gap-1">
                <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Laporan</h1>
                <p class="text-body-md text-mint lg:hidden">Penjualan, produk terlaris, stok, dan minyak jelantah.</p>
            </div>

            {{-- Tab desktop (Stitch: di kanan judul) --}}
            <nav aria-label="Jenis laporan" class="hidden lg:inline-flex bg-white rounded-md p-1 shadow-card gap-1" role="tablist">
                @foreach ($daftarTab as $t)
                    <button type="button" role="tab" data-tab="{{ $t['key'] }}" aria-controls="panel-{{ $t['key'] }}" aria-selected="{{ $tabAktif === $t['key'] ? 'true' : 'false' }}" class="{{ $kelasTab($tabAktif === $t['key']) }} px-4 py-2">
                        {{ $t['label'] }}
                    </button>
                @endforeach
            </nav>
        </div>
    </header>
@endsection

@section('content')
    {{-- Tab HP & tablet (Stitch mobile: di bawah header) --}}
    <nav aria-label="Jenis laporan" class="lg:hidden bg-white rounded-md p-1 shadow-card grid grid-cols-4 gap-1" role="tablist">
        @foreach ($daftarTab as $t)
            <button type="button" role="tab" data-tab="{{ $t['key'] }}" aria-controls="panel-{{ $t['key'] }}" aria-selected="{{ $tabAktif === $t['key'] ? 'true' : 'false' }}" class="{{ $kelasTab($tabAktif === $t['key']) }} px-1 py-2 text-center">
                {{ $t['pendek'] }}
            </button>
        @endforeach
    </nav>

    {{-- ===================================================== PENJUALAN ===================================================== --}}
    <div id="panel-penjualan" data-panel="penjualan" role="tabpanel" aria-label="Laporan penjualan" class="report-panel flex flex-col gap-4 {{ $tabAktif === 'penjualan' ? '' : 'hidden' }}">

        {{-- Filter --}}
        <section aria-label="Filter laporan penjualan" class="bg-white rounded-md p-3 lg:p-4 shadow-card flex flex-col xl:flex-row xl:items-end xl:justify-between gap-3">
            <div class="flex flex-col gap-1">
                <span class="{{ $label }}">Periode</span>
                <div class="inline-flex self-start rounded bg-mint p-1 gap-1" role="group" aria-label="Periode">
                    <a href="{{ request()->fullUrlWithQuery(['tab' => 'penjualan', 'periode' => 'harian', 'dari' => null, 'sampai' => null]) }}" @if ($periode === 'harian') aria-current="true" @endif class="{{ $kelasSegmen($periode === 'harian') }}">Harian</a>
                    <a href="{{ request()->fullUrlWithQuery(['tab' => 'penjualan', 'periode' => 'bulanan', 'dari' => null, 'sampai' => null]) }}" @if ($periode === 'bulanan') aria-current="true" @endif class="{{ $kelasSegmen($periode === 'bulanan') }}">Bulanan</a>
                </div>
            </div>

            {{-- TODO backend: controller membaca dari, sampai, kanal (validasi: dari <= sampai, rentang maksimal) --}}
            <form method="GET" action="{{ url()->current() }}" class="grid grid-cols-2 md:grid-cols-[repeat(3,minmax(0,1fr))_auto] gap-2 md:gap-3 md:items-end">
                <input type="hidden" name="tab" value="penjualan">
                <input type="hidden" name="periode" value="{{ $periode }}">
                <label class="flex flex-col gap-1">
                    <span class="{{ $label }}">Dari</span>
                    <input id="filter-dari" type="{{ $periode === 'harian' ? 'date' : 'month' }}" name="dari" value="{{ $dari }}" max="{{ $periode === 'harian' ? now()->format('Y-m-d') : now()->format('Y-m') }}" class="{{ $input }} tabular-nums">
                </label>
                <label class="flex flex-col gap-1">
                    <span class="{{ $label }}">Sampai</span>
                    <input id="filter-sampai" type="{{ $periode === 'harian' ? 'date' : 'month' }}" name="sampai" value="{{ $sampai }}" min="{{ $dari }}" max="{{ $periode === 'harian' ? now()->format('Y-m-d') : now()->format('Y-m') }}" class="{{ $input }} tabular-nums">
                </label>
                <label class="col-span-2 md:col-span-1 flex flex-col gap-1">
                    <span class="{{ $label }}">Kanal</span>
                    <select name="kanal" class="{{ $input }}">
                        <option value="" @selected($kanal === '')>Semua Kanal</option>
                        <option value="kasir" @selected($kanal === 'kasir')>Kasir</option>
                        <option value="online" @selected($kanal === 'online')>Online</option>
                    </select>
                </label>
                <button type="submit" class="col-span-2 md:col-span-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded bg-primary text-white text-label-lg transition-colors duration-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">filter_alt</span>
                    Terapkan
                </button>
            </form>
        </section>

        {{-- Kartu ringkasan --}}
        <section aria-label="Ringkasan penjualan" class="flex flex-col gap-2">
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
                <x-owner.summary-card title="Total Penjualan" :value="$rupiah($ringkasanPenjualan['total'])" icon="payments" />
                <x-owner.summary-card title="Jumlah Transaksi" :value="$angka($ringkasanPenjualan['jumlah_transaksi'])" icon="receipt_long" />
                <x-owner.summary-card title="Rata-rata per Transaksi" :value="$rupiah($ringkasanPenjualan['rata_rata'])" icon="trending_up" icon-color="text-accent" />
                <x-owner.summary-card :title="'Laba Kotor (' . $persen($ringkasanPenjualan['laba_kotor'], $ringkasanPenjualan['total']) . '%)'" :value="$rupiah($ringkasanPenjualan['laba_kotor'])" icon="savings" />
            </div>
            @if ($ringkasanPenjualan['item_tanpa_modal'] > 0)
                <p class="flex items-start gap-2 rounded-md bg-cream border border-accent px-3 py-2 text-body-sm text-on-surface">
                    <span class="material-symbols-outlined text-[18px] text-on-accent" aria-hidden="true">info</span>
                    <span>{{ $angka($ringkasanPenjualan['item_tanpa_modal']) }} item terjual belum punya harga beli, jadi modalnya belum dihitung di laba kotor.</span>
                </p>
            @endif
        </section>

        {{-- Grafik garis --}}
        <section aria-labelledby="grafik-title" class="bg-white rounded-md p-4 shadow-card flex flex-col gap-3">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="grafik-title" class="font-display text-title-md text-primary-dark">Penjualan per {{ $periode === 'harian' ? 'Hari' : 'Bulan' }}</h2>
                <x-owner.status-badge variant="cream">{{ $rentangLabel }}</x-owner.status-badge>
            </header>

            @if ($maksGrafik <= 0)
                <p class="py-10 text-center text-body-md text-on-surface-variant">Belum ada penjualan di periode ini.</p>
            @else
                @php $terakhir = count($grafikDesktop['titik']) - 1; @endphp

                {{-- Desktop & tablet --}}
                <div class="hidden sm:block" role="img" aria-label="Grafik garis total penjualan per {{ $periode === 'harian' ? 'hari' : 'bulan' }}, {{ $rentangLabel }}">
                    <svg viewBox="0 0 760 220" class="w-full h-auto overflow-visible">
                        @foreach ($grafikDesktop['grid'] as $g)
                            <text x="76" y="{{ $g['y'] + 4 }}" text-anchor="end" class="fill-on-surface-variant text-label-sm font-normal">{{ $juta($g['nilai']) }}</text>
                            <line x1="84" y1="{{ $g['y'] }}" x2="732" y2="{{ $g['y'] }}" class="stroke-outline-variant" stroke-width="1" stroke-dasharray="4 4" />
                        @endforeach
                        <line x1="84" y1="{{ $grafikDesktop['dasar'] }}" x2="732" y2="{{ $grafikDesktop['dasar'] }}" class="stroke-outline" stroke-width="1" />
                        <polygon points="{{ $grafikDesktop['area'] }}" class="fill-mint" />
                        <polyline points="{{ $grafikDesktop['garis'] }}" fill="none" class="stroke-primary" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                        @foreach ($grafikDesktop['titik'] as $i => [$x, $y])
                            <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $i === $terakhir ? 6 : 4.5 }}" class="{{ $i === $terakhir ? 'fill-accent stroke-primary-dark' : 'fill-white stroke-primary' }}" stroke-width="2.5">
                                <title>{{ $labelPanjang($penjualanPerPeriode[$i]) }}: {{ $rupiah($nilaiGrafik[$i]) }}</title>
                            </circle>
                            <text x="{{ $x }}" y="{{ $grafikDesktop['dasar'] + 22 }}" text-anchor="middle" class="{{ $i === $terakhir ? 'fill-primary-dark font-bold' : 'fill-on-surface-variant font-normal' }} text-body-sm">{{ $labelPanjang($penjualanPerPeriode[$i]) }}</text>
                        @endforeach
                    </svg>
                </div>

                {{-- HP (Stitch mobile: tanpa label sumbu Y, label hari singkat) --}}
                <div class="sm:hidden" role="img" aria-label="Grafik garis total penjualan per {{ $periode === 'harian' ? 'hari' : 'bulan' }}, {{ $rentangLabel }}">
                    <svg viewBox="0 0 320 150" class="w-full h-auto overflow-visible">
                        @foreach ($grafikHp['grid'] as $g)
                            <line x1="8" y1="{{ $g['y'] }}" x2="312" y2="{{ $g['y'] }}" class="stroke-outline-variant" stroke-width="1" stroke-dasharray="3 3" />
                        @endforeach
                        <line x1="8" y1="{{ $grafikHp['dasar'] }}" x2="312" y2="{{ $grafikHp['dasar'] }}" class="stroke-outline" stroke-width="1" />
                        <polygon points="{{ $grafikHp['area'] }}" class="fill-mint" />
                        <polyline points="{{ $grafikHp['garis'] }}" fill="none" class="stroke-primary" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        @foreach ($grafikHp['titik'] as $i => [$x, $y])
                            <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $i === $terakhir ? 5 : 3.5 }}" class="{{ $i === $terakhir ? 'fill-accent stroke-primary-dark' : 'fill-white stroke-primary' }}" stroke-width="2">
                                <title>{{ $labelPanjang($penjualanPerPeriode[$i]) }}: {{ $rupiah($nilaiGrafik[$i]) }}</title>
                            </circle>
                            <text x="{{ $x }}" y="{{ $grafikHp['dasar'] + 18 }}" text-anchor="middle" class="{{ $i === $terakhir ? 'fill-primary-dark font-bold' : 'fill-on-surface-variant font-normal' }} text-label-sm">{{ $labelPendek($penjualanPerPeriode[$i]) }}</text>
                        @endforeach
                    </svg>
                    <p class="pt-1 text-body-sm text-on-surface-variant">Puncak {{ $juta($maksGrafik) }}</p>
                </div>

                @if ($periode === 'bulanan')
                    <p class="text-body-sm text-on-surface-variant">Bulan berjalan dihitung sampai hari ini.</p>
                @endif
            @endif
        </section>

        {{-- Per kanal & per metode --}}
        <section aria-label="Rincian per kanal dan metode bayar" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
            @foreach ([['judul' => 'Per Kanal', 'data' => $penjualanPerKanal, 'kunci' => 'kanal', 'warna' => $warnaKanal], ['judul' => 'Per Metode Bayar', 'data' => $penjualanPerMetode, 'kunci' => 'metode', 'warna' => $warnaMetode]] as $blok)
                @php
                    $totalBlok = array_sum(array_column($blok['data'], 'total'));
                    $kumulatif = 0;
                    $teratas = $blok['data'] ? collect($blok['data'])->sortByDesc('total')->first() : null;
                @endphp
                <article class="bg-white rounded-md p-4 shadow-card flex flex-col gap-4">
                    <h2 class="font-display text-title-md text-primary-dark">{{ $blok['judul'] }}</h2>

                    @if ($totalBlok <= 0)
                        <p class="py-6 text-center text-body-md text-on-surface-variant">Belum ada data.</p>
                    @else
                        <div class="flex flex-wrap items-center gap-6">
                            {{-- Donut: hanya lg ke atas (Stitch desktop) --}}
                            <div class="hidden lg:flex relative w-36 h-36 shrink-0 items-center justify-center">
                                <svg viewBox="0 0 120 120" class="w-36 h-36 -rotate-90" aria-hidden="true">
                                    <circle cx="60" cy="60" r="46" fill="none" class="stroke-mint" stroke-width="18" />
                                    @foreach ($blok['data'] as $d)
                                        @php $panjang = $d['total'] / $totalBlok * $lingkar; @endphp
                                        <circle cx="60" cy="60" r="46" fill="none" class="{{ $blok['warna'][$d[$blok['kunci']]]['stroke'] }}" stroke-width="18" stroke-dasharray="{{ round($panjang, 2) }} {{ round($lingkar, 2) }}" stroke-dashoffset="{{ round(-$kumulatif, 2) }}" />
                                        @php $kumulatif += $panjang; @endphp
                                    @endforeach
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="font-display text-title-md text-primary-dark tabular-nums">{{ $persen($teratas['total'], $totalBlok) }}%</span>
                                    <span class="text-body-sm text-on-surface-variant">{{ $teratas['label'] }}</span>
                                </div>
                            </div>

                            {{-- Legenda + bar (bar hanya di bawah lg, seperti Stitch mobile) --}}
                            <ul class="flex-1 min-w-0 lg:min-w-44 flex flex-col gap-3">
                                @foreach ($blok['data'] as $d)
                                    @php $p = $persen($d['total'], $totalBlok); @endphp
                                    <li class="flex flex-col gap-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <span class="hidden lg:inline-block w-3 h-3 rounded-full shrink-0 {{ $blok['warna'][$d[$blok['kunci']]]['bg'] }}" aria-hidden="true"></span>
                                                <span class="text-body-md text-on-surface truncate">{{ $d['label'] }} <span class="text-on-surface-variant">({{ $p }}%)</span></span>
                                            </span>
                                            <span class="text-label-md text-primary-dark tabular-nums whitespace-nowrap">{{ $rupiah($d['total']) }}</span>
                                        </div>
                                        <div class="lg:hidden w-full h-2.5 rounded-full bg-mint overflow-hidden" aria-hidden="true">
                                            <div class="h-full rounded-full {{ $blok['warna'][$d[$blok['kunci']]]['bg'] }}" style="width: {{ $p }}%"></div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </article>
            @endforeach
        </section>

        {{-- Rincian per hari / bulan --}}
        <section aria-labelledby="rincian-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
            <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                <h2 id="rincian-title" class="font-display text-title-md text-primary-dark">Rincian {{ $periode === 'harian' ? 'Harian' : 'Bulanan' }}</h2>
                <span class="text-body-sm text-on-surface-variant">{{ $rentangLabel }}</span>
            </header>

            @if ($jumlahBaris === 0)
                <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada penjualan di periode ini.</p>
            @else
                <div class="hidden md:grid grid-cols-[minmax(0,1fr)_6rem_9rem_9rem_9.5rem] gap-3 px-4 py-2.5 border-b border-outline-variant bg-cream" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">{{ $periode === 'harian' ? 'Tanggal' : 'Bulan' }}</span>
                    <span class="text-label-md text-primary-dark text-right">Transaksi</span>
                    <span class="text-label-md text-primary-dark text-right">Kasir</span>
                    <span class="text-label-md text-primary-dark text-right">Online</span>
                    <span class="text-label-md text-primary-dark text-right">Total</span>
                </div>
                <ul class="divide-y divide-outline-variant">
                    {{-- Terbaru di atas --}}
                    @foreach (array_reverse($penjualanPerPeriode) as $r)
                        <li class="px-4 py-3 grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_6rem_9rem_9rem_9.5rem] gap-x-3 gap-y-0.5 items-center">
                            <span class="text-body-md text-on-surface">{{ $labelBaris($r) }}</span>
                            <span class="md:hidden row-span-3 text-label-lg text-primary-dark tabular-nums text-right">{{ $rupiah($r['total_kasir'] + $r['total_online']) }}</span>
                            <span class="md:hidden text-body-sm text-on-surface-variant tabular-nums">{{ $angka($r['jumlah_transaksi']) }} transaksi</span>
                            <span class="md:hidden text-body-sm text-on-surface-variant tabular-nums">Kasir {{ $rupiah($r['total_kasir']) }} • Online {{ $rupiah($r['total_online']) }}</span>
                            <span class="hidden md:block text-body-md text-on-surface text-right tabular-nums">{{ $angka($r['jumlah_transaksi']) }}</span>
                            <span class="hidden md:block text-body-md text-on-surface text-right tabular-nums">{{ $rupiah($r['total_kasir']) }}</span>
                            <span class="hidden md:block text-body-md text-on-surface text-right tabular-nums">{{ $rupiah($r['total_online']) }}</span>
                            <span class="hidden md:block text-label-lg text-primary-dark text-right tabular-nums">{{ $rupiah($r['total_kasir'] + $r['total_online']) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="px-4 py-3 border-t border-outline-variant bg-mint grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_6rem_9rem_9rem_9.5rem] gap-3 items-center">
                    <span class="text-label-lg text-primary-dark">Total</span>
                    <span class="hidden md:block text-label-md text-primary-dark text-right tabular-nums">{{ $angka($ringkasanPenjualan['jumlah_transaksi']) }}</span>
                    <span class="hidden md:block text-label-md text-primary-dark text-right tabular-nums">{{ $rupiah($penjualanPerKanal[0]['total'] ?? 0) }}</span>
                    <span class="hidden md:block text-label-md text-primary-dark text-right tabular-nums">{{ $rupiah($penjualanPerKanal[1]['total'] ?? 0) }}</span>
                    <span class="text-label-lg text-primary-dark text-right tabular-nums">{{ $rupiah($ringkasanPenjualan['total']) }}</span>
                </div>
            @endif
        </section>
    </div>

    {{-- ===================================================== PRODUK TERLARIS ===================================================== --}}
    <div id="panel-terlaris" data-panel="terlaris" role="tabpanel" aria-label="Leaderboard produk terlaris" class="report-panel flex flex-col gap-4 {{ $tabAktif === 'terlaris' ? '' : 'hidden' }}">
        <section aria-label="Filter produk terlaris" class="bg-white rounded-md p-3 lg:p-4 shadow-card flex flex-col sm:flex-row sm:flex-wrap sm:items-end sm:justify-between gap-3">
            <div class="flex flex-col gap-1">
                <span class="{{ $label }}">Periode</span>
                <div class="inline-flex self-start rounded bg-mint p-1 gap-1" role="group" aria-label="Periode leaderboard">
                    @foreach (['hari' => 'Hari Ini', 'minggu' => '7 Hari', 'bulan' => '30 Hari'] as $k => $teks)
                        <a href="{{ request()->fullUrlWithQuery(['tab' => 'terlaris', 'rentang' => $k]) }}" @if ($rentangTerlaris === $k) aria-current="true" @endif class="{{ $kelasSegmen($rentangTerlaris === $k) }}">{{ $teks }}</a>
                    @endforeach
                </div>
            </div>
            <div class="flex flex-col gap-1">
                <span class="{{ $label }}">Urutkan</span>
                <div class="inline-flex self-start rounded bg-mint p-1 gap-1" role="group" aria-label="Urutkan berdasarkan">
                    @foreach (['jumlah' => 'Jumlah Terjual', 'omzet' => 'Omzet'] as $k => $teks)
                        <a href="{{ request()->fullUrlWithQuery(['tab' => 'terlaris', 'urut' => $k]) }}" @if ($urutTerlaris === $k) aria-current="true" @endif class="{{ $kelasSegmen($urutTerlaris === $k) }}">{{ $teks }}</a>
                    @endforeach
                </div>
            </div>
        </section>

        <section aria-labelledby="terlaris-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
            <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                <h2 id="terlaris-title" class="font-display text-title-md text-primary-dark">10 Produk Terlaris</h2>
                <span class="text-body-sm text-on-surface-variant">Gabungan kasir & online</span>
            </header>

            @if (count($produkTerlaris) === 0)
                <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada produk terjual di periode ini.</p>
            @else
                <div class="hidden md:grid grid-cols-[2.5rem_minmax(0,1fr)_8rem_9.5rem] gap-3 px-4 py-2.5 border-b border-outline-variant bg-cream" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">#</span>
                    <span class="text-label-md text-primary-dark">Produk</span>
                    <span class="text-label-md text-primary-dark text-right">Terjual (pcs)</span>
                    <span class="text-label-md text-primary-dark text-right">Omzet</span>
                </div>
                <ol class="divide-y divide-outline-variant">
                    @foreach ($produkTerlaris as $i => $p)
                        @php
                            $nilaiUtama = $urutTerlaris === 'omzet' ? $p['omzet'] : $p['jumlah_terjual'];
                            $lebar = $maksTerlaris > 0 ? max(2, (int) round($nilaiUtama / $maksTerlaris * 100)) : 0;
                        @endphp
                        <li class="px-4 py-3 grid grid-cols-[2rem_minmax(0,1fr)_auto] md:grid-cols-[2.5rem_minmax(0,1fr)_8rem_9.5rem] gap-x-3 items-center">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-label-md tabular-nums {{ $i < 3 ? 'bg-accent text-on-accent' : 'bg-mint text-primary-dark' }}">{{ $i + 1 }}</span>
                            <div class="flex flex-col gap-1.5 min-w-0">
                                <span class="text-body-md text-on-surface truncate">{{ $p['nama_barang'] }}</span>
                                <div class="w-full h-1.5 rounded-full bg-mint overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full {{ $i < 3 ? 'bg-primary' : 'bg-primary/60' }}" style="width: {{ $lebar }}%"></div>
                                </div>
                            </div>
                            <span class="md:hidden flex flex-col items-end text-right">
                                <span class="text-label-lg text-primary-dark tabular-nums">{{ $urutTerlaris === 'omzet' ? $rupiah($p['omzet']) : $angka($p['jumlah_terjual']) . ' pcs' }}</span>
                                <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $urutTerlaris === 'omzet' ? $angka($p['jumlah_terjual']) . ' pcs' : $rupiah($p['omzet']) }}</span>
                            </span>
                            <span class="hidden md:block text-right tabular-nums {{ $urutTerlaris === 'jumlah' ? 'text-label-lg text-primary-dark' : 'text-body-md text-on-surface' }}">{{ $angka($p['jumlah_terjual']) }}</span>
                            <span class="hidden md:block text-right tabular-nums {{ $urutTerlaris === 'omzet' ? 'text-label-lg text-primary-dark' : 'text-body-md text-on-surface' }}">{{ $rupiah($p['omzet']) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    {{-- ===================================================== STOK ===================================================== --}}
    <div id="panel-stok" data-panel="stok" role="tabpanel" aria-label="Laporan stok" class="report-panel flex flex-col gap-4 {{ $tabAktif === 'stok' ? '' : 'hidden' }}">
        <section aria-label="Ringkasan stok" class="flex flex-col gap-2">
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
                <x-owner.summary-card title="Total Varian" :value="$angka($ringkasanStok['total_varian'])" icon="inventory_2" />
                <x-owner.summary-card title="Stok Menipis" :value="$angka($ringkasanStok['stok_menipis'])" icon="warning" icon-color="text-accent" />
                <x-owner.summary-card title="Stok Habis" :value="$angka($ringkasanStok['stok_habis'])" icon="remove_shopping_cart" icon-color="text-danger" />
                <x-owner.summary-card title="Nilai Stok (Modal)" :value="$juta($ringkasanStok['nilai_stok'])" icon="account_balance_wallet" />
            </div>
            @if ($ringkasanStok['varian_tanpa_harga_beli'] > 0)
                <p class="flex items-start gap-2 rounded-md bg-cream border border-accent px-3 py-2 text-body-sm text-on-surface">
                    <span class="material-symbols-outlined text-[18px] text-on-accent" aria-hidden="true">info</span>
                    <span>{{ $angka($ringkasanStok['varian_tanpa_harga_beli']) }} varian belum punya harga beli dan tidak ikut dihitung di nilai stok.</span>
                </p>
            @endif
        </section>

        <section aria-labelledby="restock-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
            <header class="px-4 py-3 border-b border-outline-variant flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-3">
                <div class="flex flex-col gap-0.5">
                    <h2 id="restock-title" class="font-display text-title-md text-primary-dark">Perlu Restock</h2>
                    <span class="text-body-sm text-on-surface-variant">Stok di bawah atau sama dengan stok minimum</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded bg-mint p-1 gap-1" role="group" aria-label="Filter status stok">
                        @foreach (['' => 'Semua', 'habis' => 'Habis', 'menipis' => 'Menipis'] as $k => $teks)
                            <button type="button" data-filter-stok="{{ $k }}" aria-pressed="{{ $k === '' ? 'true' : 'false' }}" class="filter-stok {{ $kelasSegmen($k === '') }}">{{ $teks }}</button>
                        @endforeach
                    </div>
                    <a href="{{ route('owner.barang-masuk') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded border border-primary text-primary text-label-md transition-colors duration-state-change hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
                        Catat Barang Masuk
                    </a>
                </div>
            </header>

            @if (count($stokPerluRestock) === 0)
                <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Semua stok aman.</p>
            @else
                <div class="hidden md:grid grid-cols-[minmax(0,1fr)_9rem_8rem_7.5rem] gap-3 px-4 py-2.5 border-b border-outline-variant bg-cream" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">Produk</span>
                    <span class="text-label-md text-primary-dark">Kategori</span>
                    <span class="text-label-md text-primary-dark text-right">Stok / Minimum</span>
                    <span class="text-label-md text-primary-dark text-right">Status</span>
                </div>
                <ul id="daftar-stok" class="divide-y divide-outline-variant">
                    @foreach ($stokPerluRestock as $v)
                        @php $st = $statusStok($v); @endphp
                        <li class="baris-stok px-4 py-3 grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_9rem_8rem_7.5rem] gap-x-3 gap-y-1 items-center" data-status="{{ $st['key'] }}">
                            <div class="flex flex-col gap-0.5 min-w-0">
                                <span class="flex flex-wrap items-center gap-1">
                                    <span class="text-body-md text-on-surface">{{ $v['nama'] }}</span>
                                    <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm whitespace-nowrap">{{ $v['ukuran'] }}</span>
                                </span>
                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $v['sku'] }}</span>
                                <span class="md:hidden text-body-sm text-on-surface-variant tabular-nums">{{ $v['kategori_nama'] }} • stok {{ $angka($v['stok']) }} / min {{ $angka($v['stok_minimum']) }}</span>
                            </div>
                            <span class="hidden md:block text-body-md text-on-surface-variant truncate">{{ $v['kategori_nama'] }}</span>
                            <span class="hidden md:block text-right tabular-nums">
                                <span class="text-label-lg {{ $v['stok'] <= 0 ? 'text-danger' : 'text-on-surface' }}">{{ $angka($v['stok']) }}</span>
                                <span class="text-body-sm text-on-surface-variant">/ {{ $angka($v['stok_minimum']) }}</span>
                            </span>
                            <span class="flex justify-end">
                                <x-owner.status-badge :variant="$st['variant']">{{ $st['label'] }}</x-owner.status-badge>
                            </span>
                        </li>
                    @endforeach
                </ul>
                <p id="stok-kosong" class="hidden px-4 py-8 text-center text-body-md text-on-surface-variant">Tidak ada produk dengan status ini.</p>
            @endif

            <footer class="px-4 py-3 border-t border-outline-variant">
                <a href="{{ route('owner.produk') }}" class="inline-flex items-center gap-1 text-label-md text-primary hover:text-primary-dark">
                    Lihat semua stok di Kelola Produk
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
            </footer>
        </section>
    </div>

    {{-- ===================================================== MINYAK JELANTAH ===================================================== --}}
    <div id="panel-minyak" data-panel="minyak" role="tabpanel" aria-label="Laporan minyak jelantah" class="report-panel flex flex-col gap-4 {{ $tabAktif === 'minyak' ? '' : 'hidden' }}">
        <section aria-label="Filter laporan minyak" class="bg-white rounded-md p-3 lg:p-4 shadow-card flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-3">
            <div class="inline-flex self-start rounded bg-mint p-1 gap-1" role="group" aria-label="Rentang laporan minyak">
                @foreach (['bulan' => 'Bulan Ini', 'semua' => 'Semua Waktu'] as $k => $teks)
                    <a href="{{ request()->fullUrlWithQuery(['tab' => 'minyak', 'rentang_minyak' => $k]) }}" @if ($rentangMinyak === $k) aria-current="true" @endif class="{{ $kelasSegmen($rentangMinyak === $k) }}">{{ $teks }}</a>
                @endforeach
            </div>
            <p class="text-body-sm text-on-surface-variant">
                Tarif {{ $rupiah($pengaturan['tarif_minyak_per_kg']) }}/kg • 1 poin = {{ $rupiah($pengaturan['nilai_poin_rupiah']) }}
            </p>
        </section>

        <section aria-label="Ringkasan minyak jelantah" class="grid grid-cols-2 xl:grid-cols-4 gap-3">
            <x-owner.summary-card title="Minyak Terkumpul" :value="$kg($ringkasanMinyak['berat_gram_diterima'])" icon="water_drop" />
            <x-owner.summary-card title="Setoran Diterima" :value="$angka($ringkasanMinyak['setoran_diterima'])" icon="task_alt">
                <x-owner.status-badge variant="danger">{{ $angka($ringkasanMinyak['setoran_ditolak']) }} ditolak</x-owner.status-badge>
            </x-owner.summary-card>
            <x-owner.summary-card title="Poin Beredar (saat ini)" :value="$angka($ringkasanMinyak['poin_beredar'])" icon="stars" icon-color="text-accent" />
            <x-owner.summary-card title="Poin Ditukar" :value="$angka($ringkasanMinyak['poin_ditukar'])" icon="redeem" />
        </section>

        <section aria-labelledby="setoran-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
            <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                <h2 id="setoran-title" class="font-display text-title-md text-primary-dark">Setoran Terbaru</h2>
                <span class="text-body-sm text-on-surface-variant">{{ count($setoranTerbaru) }} setoran terakhir</span>
            </header>

            @if (count($setoranTerbaru) === 0)
                <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada setoran minyak.</p>
            @else
                <div class="hidden md:grid grid-cols-[9rem_minmax(0,1fr)_6rem_5rem_7rem] gap-3 px-4 py-2.5 border-b border-outline-variant bg-cream" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">Waktu</span>
                    <span class="text-label-md text-primary-dark">Member</span>
                    <span class="text-label-md text-primary-dark text-right">Berat</span>
                    <span class="text-label-md text-primary-dark text-right">Poin</span>
                    <span class="text-label-md text-primary-dark text-right">Status</span>
                </div>
                <ul class="divide-y divide-outline-variant">
                    @foreach ($setoranTerbaru as $s)
                        <li class="px-4 py-3 grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[9rem_minmax(0,1fr)_6rem_5rem_7rem] gap-x-3 gap-y-0.5 items-center">
                            <span class="hidden md:block text-body-md text-on-surface-variant tabular-nums">{{ $tgl($s['created_at'], 'j M, H.i') }}</span>
                            <div class="flex flex-col gap-0.5 min-w-0">
                                <span class="text-body-md text-on-surface truncate">{{ $s['pelanggan_nama'] }}</span>
                                <span class="md:hidden text-body-sm text-on-surface-variant tabular-nums">{{ $tgl($s['created_at'], 'j M, H.i') }} • {{ $kg($s['berat_gram']) }} • {{ $angka($s['poin']) }} poin</span>
                                @if ($s['status'] === 'ditolak' && $s['alasan_tolak'])
                                    <span class="text-body-sm text-danger">Alasan: {{ $s['alasan_tolak'] }}</span>
                                @endif
                            </div>
                            <span class="hidden md:block text-body-md text-on-surface text-right tabular-nums">{{ $kg($s['berat_gram']) }}</span>
                            <span class="hidden md:block text-label-lg text-primary-dark text-right tabular-nums">{{ $angka($s['poin']) }}</span>
                            <span class="flex justify-end">
                                <x-owner.status-badge :variant="$s['status'] === 'diterima' ? 'primary' : 'danger'">{{ $s['status'] === 'diterima' ? 'Diterima' : 'Ditolak' }}</x-owner.status-badge>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ---------- Tab (dua nav: desktop di header, HP di konten) ----------
            const tabs = document.querySelectorAll('.report-tab');
            const panels = document.querySelectorAll('.report-panel');
            const AKTIF = ['bg-primary', 'text-white'];
            const PASIF = ['text-on-surface-variant', 'hover:bg-mint'];

            function aktifkan(nama) {
                tabs.forEach(function (t) {
                    const on = t.dataset.tab === nama;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    AKTIF.forEach((k) => t.classList.toggle(k, on));
                    PASIF.forEach((k) => t.classList.toggle(k, !on));
                });
                panels.forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== nama));
                // Simpan di URL supaya reload / bagikan link membuka tab yang sama
                const url = new URL(window.location.href);
                url.searchParams.set('tab', nama);
                history.replaceState(null, '', url);
            }

            tabs.forEach((t) => t.addEventListener('click', () => aktifkan(t.dataset.tab)));

            // ---------- Filter tanggal: "sampai" tidak boleh sebelum "dari" ----------
            const dari = document.getElementById('filter-dari');
            const sampai = document.getElementById('filter-sampai');
            if (dari && sampai) {
                dari.addEventListener('change', function () {
                    sampai.min = dari.value;
                    if (sampai.value && sampai.value < dari.value) sampai.value = dari.value;
                });
            }

            // ---------- Filter status stok (sisi klien) ----------
            const tombolStok = document.querySelectorAll('.filter-stok');
            const barisStok = document.querySelectorAll('.baris-stok');
            const stokKosong = document.getElementById('stok-kosong');
            tombolStok.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const status = btn.dataset.filterStok;
                    tombolStok.forEach(function (b) {
                        const on = b === btn;
                        b.setAttribute('aria-pressed', on ? 'true' : 'false');
                        ['bg-primary', 'text-white'].forEach((k) => b.classList.toggle(k, on));
                        ['text-on-surface-variant', 'hover:text-primary-dark', 'hover:bg-white'].forEach((k) => b.classList.toggle(k, !on));
                    });
                    let tampil = 0;
                    barisStok.forEach(function (r) {
                        const cocok = !status || r.dataset.status === status;
                        r.classList.toggle('hidden', !cocok);
                        if (cocok) tampil++;
                    });
                    if (stokKosong) stokKosong.classList.toggle('hidden', tampil > 0);
                });
            });
        });
    </script>
@endpush
