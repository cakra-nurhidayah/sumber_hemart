@extends('layouts.kasir')

{{--
    Pesanan Online — kasir (F7, G4, H1, I1–I5). Tidak ada layar Stitch (generate gagal 9 Des); isi mengikuti
    docs/prompt-stitch-kasir.md. Daftar + detail: lg+ dua kolom, di bawah lg detail tampil layar penuh (?detail=).
    Status hanya maju berurutan: menunggu_pembayaran → baru → disiapkan → diantar / siap_diambil → selesai; cabang dibatalkan.
--}}

@php
    // DUMMY: nanti diganti dari controller
    $hariIni = $hariIni ?? '2026-12-09';
    $tarifPerKm = $tarifPerKm ?? 5000; // DUMMY: tabel pengaturan

    // DUMMY: daftar pengantar. [Keputusan] sumbernya (pengantar tidak punya akun, CLAUDE.md).
    $pengantar = $pengantar ?? ['Asep', 'Dadan'];

    // DUMMY: Penjualan kanal online (+manual) dengan relasi pelanggan, detail, pembayaran, riwayatStatus
    $semuaPesanan = $semuaPesanan ?? [
        [
            'id' => 1047, 'no_faktur' => 'SH-20261209-0047', 'created_at' => '2026-12-09 10:42:00', 'status' => 'baru',
            'pelanggan_nama' => 'Rini Kartika', 'no_hp_penerima' => '0813-2222-1010', 'pengambilan' => 'antar',
            'alamat_antar' => 'Jl. Otto Iskandardinata No. 12, Subang', 'jarak_km' => 2.4, 'catatan' => 'Titip di pos satpam kalau tidak ada orang',
            'nama_pengantar' => null, 'subtotal' => 181000, 'ongkir' => 12000, 'potongan_poin' => 0, 'total' => 193000,
            'pembayaran' => ['metode' => 'cod', 'status' => 'menunggu'],
            'detail' => [
                ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'Karung', 'jumlah' => 1, 'subtotal' => 76000],
                ['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 37000],
                ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 35000],
                ['nama_barang' => 'Mi Instan Goreng 85 g', 'nama_satuan' => 'Renceng isi 10', 'jumlah' => 1, 'subtotal' => 33000],
            ],
            'riwayat_status' => [['ke_status' => 'baru', 'created_at' => '2026-12-09 10:42:00', 'oleh' => 'Sistem']],
        ],
        [
            'id' => 1050, 'no_faktur' => 'SH-20261209-0050', 'created_at' => '2026-12-09 11:15:00', 'status' => 'baru',
            'pelanggan_nama' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'pengambilan' => 'antar',
            'alamat_antar' => 'Perum Griya Pagaden Blok C-7, Subang', 'jarak_km' => 3.0, 'catatan' => null,
            'nama_pengantar' => null, 'subtotal' => 52000, 'ongkir' => 15000, 'potongan_poin' => 8000, 'total' => 59000,
            'pembayaran' => ['metode' => 'transfer', 'status' => 'lunas'],
            'detail' => [
                ['nama_barang' => 'Susu UHT Full Cream 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 38000],
                ['nama_barang' => 'Sabun Cuci Piring 750 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'subtotal' => 14000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 10:58:00', 'oleh' => 'Sistem'],
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 11:15:00', 'oleh' => 'Kak Prasetya'],
            ],
        ],
        [
            'id' => 1049, 'no_faktur' => 'SH-20261209-0049', 'created_at' => '2026-12-09 11:05:00', 'status' => 'baru',
            'pelanggan_nama' => 'Andi Saputra', 'no_hp_penerima' => '0857-1111-2020', 'pengambilan' => 'ambil',
            'alamat_antar' => null, 'jarak_km' => null, 'catatan' => 'Ambil jam 4 sore',
            'nama_pengantar' => null, 'subtotal' => 102000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 102000,
            'pembayaran' => ['metode' => 'qris', 'status' => 'lunas'],
            'detail' => [
                ['nama_barang' => 'Teh Botol Sosro 350 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 6, 'subtotal' => 30000],
                ['nama_barang' => 'Air Mineral 600 ml', 'nama_satuan' => 'Dus isi 24', 'jumlah' => 1, 'subtotal' => 72000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 10:51:00', 'oleh' => 'Sistem'],
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 11:05:00', 'oleh' => 'Kak Prasetya'],
            ],
        ],
        [
            'id' => 1046, 'no_faktur' => 'SH-20261209-0046', 'created_at' => '2026-12-09 09:50:00', 'status' => 'disiapkan',
            'pelanggan_nama' => 'Dedi Kurnia', 'no_hp_penerima' => '0812-9090-1212', 'pengambilan' => 'antar',
            'alamat_antar' => 'Jl. Arief Rahman Hakim No. 5, Subang', 'jarak_km' => 1.2, 'catatan' => null,
            'nama_pengantar' => null, 'subtotal' => 106000, 'ongkir' => 6000, 'potongan_poin' => 0, 'total' => 112000,
            'pembayaran' => ['metode' => 'cod', 'status' => 'menunggu'],
            'detail' => [
                ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 5, 'subtotal' => 87500],
                ['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'subtotal' => 18500],
            ],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 09:50:00', 'oleh' => 'Sistem'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 10:05:00', 'oleh' => 'Rina Nuraeni'],
            ],
        ],
        [
            'id' => 1045, 'no_faktur' => 'SH-20261209-0045', 'created_at' => '2026-12-09 09:31:00', 'status' => 'disiapkan',
            'pelanggan_nama' => 'Yati Suryati', 'no_hp_penerima' => '0821-3030-4040', 'pengambilan' => 'ambil',
            'alamat_antar' => null, 'jarak_km' => null, 'catatan' => null,
            'nama_pengantar' => null, 'subtotal' => 35000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 35000,
            'pembayaran' => ['metode' => 'cod', 'status' => 'menunggu'],
            'detail' => [
                ['nama_barang' => 'Mi Instan Goreng 85 g', 'nama_satuan' => 'Pcs', 'jumlah' => 10, 'subtotal' => 35000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 09:31:00', 'oleh' => 'Sistem'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 09:40:00', 'oleh' => 'Rina Nuraeni'],
            ],
        ],
        [
            'id' => 1043, 'no_faktur' => 'SH-20261209-0043', 'created_at' => '2026-12-09 08:40:00', 'status' => 'diantar',
            'pelanggan_nama' => 'Euis Komariah', 'no_hp_penerima' => '0838-5555-0101', 'pengambilan' => 'antar',
            'alamat_antar' => 'Kp. Cidahu RT 02/04, Pagaden, Subang', 'jarak_km' => 4.0, 'catatan' => 'Rumah cat hijau dekat masjid',
            'nama_pengantar' => 'Asep', 'subtotal' => 152000, 'ongkir' => 20000, 'potongan_poin' => 0, 'total' => 172000,
            'pembayaran' => ['metode' => 'cod', 'status' => 'menunggu'],
            'detail' => [
                ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'Karung', 'jumlah' => 2, 'subtotal' => 152000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 08:40:00', 'oleh' => 'Sistem'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 08:52:00', 'oleh' => 'Rina Nuraeni'],
                ['ke_status' => 'diantar', 'created_at' => '2026-12-09 09:20:00', 'oleh' => 'Rina Nuraeni'],
            ],
        ],
        [
            'id' => 1048, 'no_faktur' => 'SH-20261209-0048', 'created_at' => '2026-12-09 10:55:00', 'status' => 'menunggu_pembayaran',
            'pelanggan_nama' => 'Rudi Hartono', 'no_hp_penerima' => '0857-2211-9087', 'pengambilan' => 'ambil',
            'alamat_antar' => null, 'jarak_km' => null, 'catatan' => null,
            'nama_pengantar' => null, 'subtotal' => 35000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 35000,
            'pembayaran' => ['metode' => 'transfer', 'status' => 'menunggu_verifikasi'],
            'detail' => [
                ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 35000],
            ],
            'riwayat_status' => [['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 10:55:00', 'oleh' => 'Sistem']],
        ],
        [
            'id' => 1042, 'no_faktur' => 'SH-20261209-0042', 'created_at' => '2026-12-09 07:55:00', 'status' => 'selesai',
            'pelanggan_nama' => 'Dewi Kartika', 'no_hp_penerima' => '0813-2222-1010', 'pengambilan' => 'antar',
            'alamat_antar' => 'Jl. Pramuka No. 3, Subang', 'jarak_km' => 2.0, 'catatan' => null,
            'nama_pengantar' => 'Dadan', 'subtotal' => 37000, 'ongkir' => 10000, 'potongan_poin' => 0, 'total' => 47000,
            'pembayaran' => ['metode' => 'cod', 'status' => 'lunas'],
            'detail' => [
                ['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 37000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 07:55:00', 'oleh' => 'Sistem'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 08:01:00', 'oleh' => 'Rina Nuraeni'],
                ['ke_status' => 'diantar', 'created_at' => '2026-12-09 08:20:00', 'oleh' => 'Rina Nuraeni'],
                ['ke_status' => 'selesai', 'created_at' => '2026-12-09 08:48:00', 'oleh' => 'Rina Nuraeni'],
            ],
        ],
    ];

    // ---------- Tab status ----------
    $tab = [
        'baru' => ['label' => 'Baru', 'status' => ['baru']],
        'disiapkan' => ['label' => 'Disiapkan', 'status' => ['disiapkan']],
        'jalan' => ['label' => 'Diantar / Siap Diambil', 'status' => ['diantar', 'siap_diambil']],
        'menunggu' => ['label' => 'Menunggu Bayar', 'status' => ['menunggu_pembayaran']],
        'selesai' => ['label' => 'Selesai Hari Ini', 'status' => ['selesai']],
    ];
    $tabAktif = array_key_exists((string) request('tab'), $tab) ? request('tab') : 'baru';
    $hitungTab = array_map(fn ($t) => count(array_filter($semuaPesanan, fn ($p) => in_array($p['status'], $t['status'], true))), $tab);
    // DUMMY: penyaringan di view. Backend: where status in (...), urut created_at (baru: terlama dulu supaya FIFO)
    $pesanan = array_values(array_filter($semuaPesanan, fn ($p) => in_array($p['status'], $tab[$tabAktif]['status'], true)));
    usort($pesanan, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));

    $idDetail = (int) request('detail');
    $dipilih = collect($semuaPesanan)->firstWhere('id', $idDetail);

    // ---------- Label ----------
    $namaStatus = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran', 'baru' => 'Baru', 'disiapkan' => 'Disiapkan',
        'diantar' => 'Diantar', 'siap_diambil' => 'Siap Diambil', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
    ];
    $badgeStatus = [
        'menunggu_pembayaran' => 'cream', 'baru' => 'accent', 'disiapkan' => 'primary', 'diantar' => 'primary',
        'siap_diambil' => 'primary', 'selesai' => 'primary-solid', 'dibatalkan' => 'danger',
    ];
    $labelMetode = ['cod' => 'COD', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'tunai' => 'Tunai'];
    $labelBayar = function (array $p) use ($labelMetode): string {
        $m = $labelMetode[$p['pembayaran']['metode']] ?? $p['pembayaran']['metode'];
        return match ($p['pembayaran']['status']) {
            'lunas' => $m . ' · Lunas',
            'menunggu_verifikasi' => $m . ' · Cek bukti',
            default => $p['pembayaran']['metode'] === 'cod' ? ($p['pengambilan'] === 'antar' ? 'COD · bayar di rumah' : 'Bayar di toko') : $m . ' · Belum bayar',
        };
    };
    $jarak = fn (?float $km): string => $km === null ? '' : number_format($km, 1, ',', '.') . ' km';

    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $jam = fn (string $t): string => \Illuminate\Support\Carbon::parse($t)->format('H.i');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Pesanan Online — Kasir Sumber Hemart')
@section('active_nav', 'pesanan')
@section('pesanan_baru', $hitungTab['baru'])

@push('styles')
    <style>
        /* Cetak daftar siap-siap (I4): hanya area #daftar-siap yang tercetak */
        @media print {
            body * { visibility: hidden !important; }
            #daftar-siap, #daftar-siap * { visibility: visible !important; }
            #daftar-siap { position: absolute; inset: 0 auto auto 0; width: 100%; box-shadow: none !important; }
            #daftar-siap .no-print { display: none !important; }
        }
    </style>
@endpush

@section('content')
    {{-- lg:flex-none wajib: flex-1 (basis 0%) membuat lg:h-dvh diabaikan, panel detail ikut memanjang --}}
    <div class="flex-1 lg:flex-none flex flex-col lg:flex-row lg:h-dvh">

        {{-- ================= Kolom daftar ================= --}}
        <section aria-labelledby="judul-pesanan" class="{{ $dipilih ? 'hidden lg:flex' : 'flex' }} flex-col gap-3 p-4 lg:p-6 lg:w-[26rem] xl:w-[28rem] lg:shrink-0 lg:min-h-0 lg:border-r lg:border-outline-variant">
            <header class="flex flex-wrap items-end justify-between gap-2">
                <div class="flex flex-col">
                    <h1 id="judul-pesanan" class="font-display text-headline-lg text-primary-dark">Pesanan Online</h1>
                    <p class="text-body-sm text-on-surface-variant inline-flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-primary animate-pulse" aria-hidden="true"></span>
                        Diperbarui otomatis · <span id="terakhir-diperbarui">baru saja</span>
                    </p>
                </div>
                <a href="{{ request()->fullUrl() }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline bg-white text-label-md text-primary-dark hover:bg-cream transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                    Muat ulang
                </a>
            </header>

            <nav aria-label="Status pesanan" class="flex gap-2 overflow-x-auto pb-1 -mx-4 px-4 lg:mx-0 lg:px-0 lg:flex-wrap">
                @foreach ($tab as $k => $t)
                    @php $aktif = $tabAktif === $k; @endphp
                    <a
                        href="{{ request()->fullUrlWithQuery(['tab' => $k, 'detail' => null]) }}"
                        @if ($aktif) aria-current="page" @endif
                        class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-label-md transition-colors duration-state-change {{ $aktif ? 'bg-primary border-primary text-white' : 'bg-white border-outline text-on-surface-variant hover:border-primary' }}"
                    >
                        {{ $t['label'] }}
                        @if ($hitungTab[$k] > 0)
                            <span class="min-w-5 h-5 px-1 rounded-full inline-flex items-center justify-center tabular-nums text-label-sm {{ $aktif ? 'bg-white/25' : ($k === 'baru' ? 'bg-accent text-on-accent' : 'bg-mint text-primary-dark') }}">{{ $hitungTab[$k] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="lg:flex-1 lg:min-h-0 lg:overflow-y-auto -mx-1 px-1">
                @if (count($pesanan) === 0)
                    <div class="bg-white rounded-md shadow-card px-4 py-10 flex flex-col items-center gap-2 text-center">
                        <span class="material-symbols-outlined text-[36px] text-on-surface-variant/60" aria-hidden="true">inbox</span>
                        <p class="text-body-md text-on-surface-variant">Tidak ada pesanan di tab ini.</p>
                    </div>
                @else
                    <ul class="flex flex-col gap-2">
                        @foreach ($pesanan as $p)
                            @php $terpilih = $dipilih && $dipilih['id'] === $p['id']; @endphp
                            <li>
                                <a
                                    href="{{ request()->fullUrlWithQuery(['detail' => $p['id']]) }}"
                                    @if ($terpilih) aria-current="true" @endif
                                    class="block bg-white rounded-md shadow-card p-3 border-2 transition-colors duration-state-change {{ $terpilih ? 'border-primary' : 'border-transparent hover:border-outline' }}"
                                >
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="flex flex-col min-w-0">
                                            <span class="font-mono text-mono-sm text-on-surface-variant">{{ $p['no_faktur'] }}</span>
                                            <span class="text-title-md text-on-surface truncate">{{ $p['pelanggan_nama'] }}</span>
                                        </span>
                                        <span class="flex flex-col items-end gap-1 shrink-0">
                                            <span class="text-title-md text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</span>
                                            <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $jam($p['created_at']) }} · {{ count($p['detail']) }} item</span>
                                        </span>
                                    </span>
                                    <span class="mt-2 flex flex-wrap gap-1.5">
                                        @if ($p['pengambilan'] === 'antar')
                                            <x-owner.status-badge variant="mint">Antar · {{ $jarak($p['jarak_km']) }}</x-owner.status-badge>
                                        @else
                                            <x-owner.status-badge variant="mint">Ambil di toko</x-owner.status-badge>
                                        @endif
                                        <x-owner.status-badge :variant="$p['pembayaran']['status'] === 'lunas' ? 'primary' : 'cream'">{{ $labelBayar($p) }}</x-owner.status-badge>
                                        @if ($tabAktif === 'jalan')
                                            <x-owner.status-badge :variant="$badgeStatus[$p['status']]">{{ $namaStatus[$p['status']] }}</x-owner.status-badge>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- ================= Detail ================= --}}
        <section aria-label="Detail pesanan" class="{{ $dipilih ? 'flex' : 'hidden lg:flex' }} flex-1 min-w-0 flex-col lg:min-h-0">
            @if (!$dipilih)
                <div class="flex-1 flex flex-col items-center justify-center gap-2 p-10 text-center">
                    <span class="material-symbols-outlined text-[48px] text-on-surface-variant/50" aria-hidden="true">receipt_long</span>
                    <p class="text-body-md text-on-surface-variant">Pilih pesanan untuk melihat detail, daftar barang, dan mengubah status.</p>
                </div>
            @else
                @php
                    $p = $dipilih;
                    $antar = $p['pengambilan'] === 'antar';
                    $cod = $p['pembayaran']['metode'] === 'cod';
                    $lunas = $p['pembayaran']['status'] === 'lunas';
                    $berjalan = !in_array($p['status'], ['selesai', 'dibatalkan'], true);
                    // Langkah timeline sesuai jenis pesanan
                    $langkah = array_values(array_filter([
                        $cod ? null : 'menunggu_pembayaran', 'baru', 'disiapkan', $antar ? 'diantar' : 'siap_diambil', 'selesai',
                    ]));
                    $waktuStatus = collect($p['riwayat_status'])->keyBy('ke_status');
                    $posisi = array_search($p['status'], $langkah, true);
                    $ongkirOtomatis = $p['jarak_km'] !== null ? (int) (ceil($p['jarak_km'] * $tarifPerKm / 1000) * 1000) : 0;
                    $bisaUbahOngkir = $antar && in_array($p['status'], ['baru', 'disiapkan'], true) && !($lunas && !$cod);
                @endphp

                <div class="flex-1 lg:min-h-0 lg:overflow-y-auto p-4 lg:p-6 pb-40 lg:pb-6 flex flex-col gap-4">
                    {{-- Kepala --}}
                    <header class="flex flex-col gap-2">
                        <a href="{{ request()->fullUrlWithQuery(['detail' => null]) }}" class="lg:hidden inline-flex items-center gap-1 text-label-lg text-primary">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
                            Kembali ke daftar
                        </a>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex flex-col">
                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $p['no_faktur'] }}</span>
                                <h2 class="font-display text-headline-lg text-primary-dark">{{ $p['pelanggan_nama'] }}</h2>
                                <a href="tel:{{ preg_replace('/\D/', '', $p['no_hp_penerima']) }}" class="text-body-md text-primary tabular-nums hover:underline">{{ $p['no_hp_penerima'] }}</a>
                            </div>
                            <x-owner.status-badge :variant="$badgeStatus[$p['status']]" size="md">{{ $namaStatus[$p['status']] }}</x-owner.status-badge>
                        </div>
                    </header>

                    {{-- Timeline --}}
                    <ol class="bg-white rounded-md shadow-card p-4 grid grid-cols-1 sm:grid-flow-col sm:auto-cols-fr gap-3" aria-label="Riwayat status">
                        @foreach ($langkah as $i => $l)
                            @php
                                $lewat = $posisi !== false && $i <= $posisi;
                                $kini = $i === $posisi;
                                $w = $waktuStatus->get($l);
                            @endphp
                            <li class="flex sm:flex-col items-center sm:items-start gap-2" @if ($kini) aria-current="step" @endif>
                                <span class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 {{ $lewat ? 'bg-primary text-white' : 'bg-mint text-on-surface-variant' }} {{ $kini ? 'ring-4 ring-primary-container' : '' }}">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $lewat ? 'check' : 'radio_button_unchecked' }}</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="text-label-md {{ $lewat ? 'text-on-surface' : 'text-on-surface-variant' }}">{{ $namaStatus[$l] }}</span>
                                    @if ($w)
                                        <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $jam($w['created_at']) }} · {{ $w['oleh'] }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ol>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
                        {{-- Daftar siap-siap (I4) --}}
                        <section id="daftar-siap" aria-labelledby="judul-siap" class="bg-white rounded-md shadow-card flex flex-col">
                            <header class="flex items-center justify-between gap-2 px-4 py-3 border-b border-outline-variant">
                                <div class="flex flex-col">
                                    <h3 id="judul-siap" class="text-title-md text-primary-dark">Daftar Barang</h3>
                                    <span class="hidden print:block text-body-sm">{{ $p['no_faktur'] }} · {{ $p['pelanggan_nama'] }} · {{ $antar ? 'Antar' : 'Ambil di toko' }}</span>
                                </div>
                                <button type="button" onclick="window.print()" class="no-print inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline text-label-md text-primary-dark hover:bg-cream transition-colors duration-state-change">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                                    Cetak Daftar
                                </button>
                            </header>
                            <ul class="divide-y divide-outline-variant">
                                @foreach ($p['detail'] as $d)
                                    <li>
                                        <label class="flex items-center gap-3 px-4 py-3 cursor-pointer has-[:checked]:bg-mint transition-colors duration-state-change">
                                            <input type="checkbox" class="cek-siap no-print w-5 h-5 accent-primary shrink-0" @disabled(!in_array($p['status'], ['baru', 'disiapkan'], true))>
                                            <span class="flex-1 min-w-0 flex flex-col">
                                                {{-- Ukuran ditebalkan (I4) --}}
                                                <span class="text-body-lg text-on-surface">{{ preg_replace('/\s(\S+\s\S+)$/', '', $d['nama_barang']) }} <strong class="text-primary-dark">{{ preg_match('/\s(\S+\s\S+)$/', $d['nama_barang'], $m) ? $m[1] : '' }}</strong></span>
                                                <span class="text-body-sm text-on-surface-variant">{{ $d['nama_satuan'] }}</span>
                                            </span>
                                            <span class="font-display text-headline-md text-primary-dark tabular-nums shrink-0">× {{ $d['jumlah'] }}</span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                            <p id="progres-siap" class="no-print px-4 py-2 border-t border-outline-variant text-body-sm text-on-surface-variant">Centang barang yang sudah diambil dari rak.</p>
                        </section>

                        <div class="flex flex-col gap-4">
                            {{-- Pengiriman --}}
                            <section aria-labelledby="judul-kirim" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                                <h3 id="judul-kirim" class="text-title-md text-primary-dark">{{ $antar ? 'Pengantaran' : 'Ambil di Toko' }}</h3>
                                @if ($antar)
                                    <p class="flex items-start gap-2 text-body-md text-on-surface">
                                        <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">location_on</span>
                                        <span>{{ $p['alamat_antar'] }}<br><span class="text-body-sm text-on-surface-variant">{{ $jarak($p['jarak_km']) }} (garis lurus dari toko)</span></span>
                                    </p>
                                @endif
                                @if ($p['catatan'])
                                    <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface"><span class="text-label-md text-primary-dark">Catatan pelanggan:</span> {{ $p['catatan'] }}</p>
                                @endif

                                @if ($antar)
                                    {{-- Ongkir (G4): bisa diubah manual; nilai ini jadi final --}}
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-body-md text-on-surface-variant">Ongkir</span>
                                        <span class="flex items-center gap-2">
                                            <span class="text-label-lg text-on-surface tabular-nums">{{ $rupiah($p['ongkir']) }}</span>
                                            @if ($bisaUbahOngkir)
                                                <button type="button" id="tombol-ubah-ongkir" class="text-label-md text-primary hover:underline">Ubah</button>
                                            @endif
                                        </span>
                                    </div>
                                    @if ($bisaUbahOngkir)
                                        {{-- TODO backend: action="{{ route('kasir.pesanan.ongkir', $p['id']) }}" (PATCH) --}}
                                        <form id="form-ongkir" method="POST" action="#" class="hidden flex-col gap-2 rounded-md border border-outline-variant p-3">
                                            @csrf
                                            @method('PATCH')
                                            <p class="text-body-sm text-on-surface-variant">Hitungan otomatis: {{ $jarak($p['jarak_km']) }} × {{ $rupiah($tarifPerKm) }} ≈ {{ $rupiah($ongkirOtomatis) }}.</p>
                                            <label class="flex flex-col gap-1">
                                                <span class="text-label-md text-primary-dark">Ongkir baru</span>
                                                <span class="relative">
                                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-body-md text-on-surface-variant">Rp</span>
                                                    <input type="text" name="ongkir" inputmode="numeric" required value="{{ number_format($p['ongkir'], 0, ',', '.') }}" class="input-rupiah {{ $input }} pl-9 tabular-nums">
                                                </span>
                                            </label>
                                            <label class="flex flex-col gap-1">
                                                <span class="text-label-md text-primary-dark">Alasan <span class="text-danger">*</span></span>
                                                <input type="text" name="alasan_ongkir" required minlength="5" maxlength="255" placeholder="Contoh: jalan memutar, barang berat" class="{{ $input }}">
                                            </label>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" id="batal-ongkir" class="px-3 py-1.5 rounded border border-outline text-label-md text-on-surface hover:bg-mint">Batal</button>
                                                <button type="submit" class="px-3 py-1.5 rounded bg-primary text-white text-label-md hover:bg-primary-dark">Simpan Ongkir</button>
                                            </div>
                                        </form>
                                    @elseif ($antar && $lunas && !$cod && $berjalan)
                                        <p class="text-body-sm text-on-surface-variant">Ongkir tidak bisa diubah karena pesanan sudah dibayar lunas lewat {{ $labelMetode[$p['pembayaran']['metode']] }}.</p>
                                    @endif

                                    @if ($p['nama_pengantar'])
                                        <p class="flex items-center justify-between gap-2 text-body-md">
                                            <span class="text-on-surface-variant">Pengantar</span>
                                            <span class="text-label-lg text-on-surface">{{ $p['nama_pengantar'] }}</span>
                                        </p>
                                    @endif
                                @endif
                            </section>

                            {{-- Pembayaran --}}
                            <section aria-labelledby="judul-bayar" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-1.5 text-body-md">
                                <h3 id="judul-bayar" class="text-title-md text-primary-dark pb-1">Pembayaran</h3>
                                <p class="flex justify-between"><span class="text-on-surface-variant">Subtotal</span><span class="tabular-nums">{{ $rupiah($p['subtotal']) }}</span></p>
                                @if ($antar)
                                    <p class="flex justify-between"><span class="text-on-surface-variant">Ongkir</span><span class="tabular-nums">{{ $rupiah($p['ongkir']) }}</span></p>
                                @endif
                                @if ($p['potongan_poin'] > 0)
                                    <p class="flex justify-between"><span class="text-on-surface-variant">Potongan poin</span><span class="tabular-nums text-primary-dark">−{{ $rupiah($p['potongan_poin']) }}</span></p>
                                @endif
                                <p class="flex justify-between border-t border-outline-variant pt-1.5"><span class="text-label-lg text-primary-dark">Total</span><span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</span></p>
                                <p class="pt-1"><x-owner.status-badge :variant="$lunas ? 'primary' : 'cream'" size="md">{{ $labelBayar($p) }}</x-owner.status-badge></p>
                            </section>
                        </div>
                    </div>
                </div>

                {{-- ================= Aksi status (menempel di bawah) ================= --}}
                @if ($berjalan)
                    <footer class="fixed lg:static inset-x-0 bottom-16 lg:bottom-auto z-20 bg-white border-t border-outline-variant shadow-nav lg:shadow-none px-4 py-3 lg:px-6 flex flex-col gap-2">
                        {{-- TODO backend: action="{{ route('kasir.pesanan.status', $p['id']) }}" (PATCH). Server cek transisi sah + catat riwayat_status --}}
                        <form id="form-status" method="POST" action="#" class="flex flex-col sm:flex-row sm:items-center gap-2">
                            @csrf
                            @method('PATCH')
                            @switch($p['status'])
                                @case('menunggu_pembayaran')
                                    <p class="flex-1 text-body-sm text-on-surface-variant">
                                        {{ $p['pembayaran']['status'] === 'menunggu_verifikasi' ? 'Bukti bayar sedang dicek owner.' : 'Pelanggan belum mengunggah bukti bayar.' }}
                                        Pesanan masuk tab Baru setelah pembayaran disetujui.
                                    </p>
                                    @break
                                @case('baru')
                                    <input type="hidden" name="ke_status" value="disiapkan">
                                    <p class="flex-1 text-body-sm text-on-surface-variant">Status hanya bisa maju berurutan.</p>
                                    <button type="submit" class="tombol-maju inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">inventory</span>
                                        Mulai Siapkan
                                    </button>
                                    @break
                                @case('disiapkan')
                                    @if ($antar)
                                        <input type="hidden" name="ke_status" value="diantar">
                                        <label class="flex-1 flex items-center gap-2">
                                            <span class="text-label-md text-primary-dark shrink-0">Pengantar <span class="text-danger">*</span></span>
                                            <select name="nama_pengantar" id="pilih-pengantar" required class="{{ $input }}">
                                                <option value="">Pilih pengantar</option>
                                                @foreach ($pengantar as $nama)
                                                    <option value="{{ $nama }}">{{ $nama }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <button type="submit" class="tombol-maju inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">local_shipping</span>
                                            Antar Sekarang
                                        </button>
                                    @else
                                        <input type="hidden" name="ke_status" value="siap_diambil">
                                        <p class="flex-1 text-body-sm text-on-surface-variant">Tandai siap kalau semua barang sudah dikemas.</p>
                                        <button type="submit" class="tombol-maju inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">storefront</span>
                                            Siap Diambil
                                        </button>
                                    @endif
                                    @break
                                @default
                                    {{-- diantar / siap_diambil → selesai --}}
                                    <input type="hidden" name="ke_status" value="selesai">
                                    @if (!$lunas)
                                        <label class="flex-1 flex items-start gap-2 text-body-md text-on-surface cursor-pointer">
                                            <input type="checkbox" name="uang_diterima" value="1" required class="mt-0.5 w-4 h-4 accent-primary shrink-0">
                                            <span>Uang {{ $rupiah($p['total']) }} sudah diterima{{ $antar ? ' pengantar' : ' di kasir' }}.</span>
                                        </label>
                                    @else
                                        <p class="flex-1 text-body-sm text-on-surface-variant">Sudah lunas. Tandai selesai setelah barang diterima pelanggan.</p>
                                    @endif
                                    <button type="submit" class="tombol-maju inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">task_alt</span>
                                        Selesaikan
                                    </button>
                            @endswitch
                        </form>
                        <button type="button" id="tombol-batal" class="self-start text-label-md text-danger hover:underline">Batalkan pesanan</button>
                    </footer>

                    {{-- ================= Modal batalkan ================= --}}
                    <div id="modal-batal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-batal">
                        {{-- TODO backend: action="{{ route('kasir.pesanan.batal', $p['id']) }}" (PATCH). Kembalikan stok (StokService) + poin (mutasi kembali) dalam satu transaksi --}}
                        <form id="form-batal" method="POST" action="#" class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
                            @csrf
                            @method('PATCH')
                            <h2 id="judul-batal" class="font-display text-headline-md text-danger">Batalkan Pesanan?</h2>
                            <p class="text-body-md text-on-surface">{{ $p['no_faktur'] }} · {{ $p['pelanggan_nama'] }} · {{ $rupiah($p['total']) }}. Stok{{ $p['potongan_poin'] > 0 ? ' dan poin' : '' }} dikembalikan otomatis.</p>
                            @if ($lunas && !$cod)
                                <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">Pesanan ini sudah dibayar lewat {{ $labelMetode[$p['pembayaran']['metode']] }}. Pengembalian uang dilakukan di luar sistem; hubungi owner.</p>
                            @endif
                            <label class="flex flex-col gap-1">
                                <span class="text-label-md text-primary-dark">Alasan pembatalan <span class="text-danger">*</span></span>
                                <textarea name="alasan_batal" id="alasan-batal" rows="3" required minlength="10" maxlength="255" placeholder="Contoh: pelanggan menolak COD, barang ternyata habis" class="{{ $input }}"></textarea>
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" data-tutup-modal class="px-3 py-2.5 rounded border border-outline text-label-lg text-on-surface hover:bg-mint">Kembali</button>
                                <button type="submit" class="px-3 py-2.5 rounded bg-danger text-white text-label-lg hover:opacity-90">Ya, Batalkan</button>
                            </div>
                        </form>
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);

            // ---------- Indikator pembaruan (DUMMY) ----------
            // TODO backend (F7): polling JSON tiap ±15 detik; kalau ada pesanan baru → bunyi + perbarui badge/daftar.
            const mulai = Date.now();
            setInterval(() => {
                const d = Math.round((Date.now() - mulai) / 1000);
                $('terakhir-diperbarui').textContent = d < 10 ? 'baru saja' : d + ' detik lalu';
            }, 5000);

            // ---------- Centang daftar siap-siap ----------
            const cek = document.querySelectorAll('.cek-siap');
            function progres() {
                const n = [...cek].filter((c) => c.checked).length;
                if ($('progres-siap') && cek.length) {
                    $('progres-siap').textContent = n === cek.length ? 'Semua barang sudah diambil ✓' : n + ' dari ' + cek.length + ' barang sudah diambil.';
                }
            }
            cek.forEach((c) => c.addEventListener('change', progres));

            // ---------- Ubah ongkir ----------
            const formOngkir = $('form-ongkir');
            if (formOngkir) {
                const tampil = (buka) => { formOngkir.classList.toggle('hidden', !buka); formOngkir.classList.toggle('flex', buka); };
                $('tombol-ubah-ongkir').addEventListener('click', () => { tampil(true); formOngkir.querySelector('[name="ongkir"]').focus(); });
                $('batal-ongkir').addEventListener('click', () => tampil(false));
                formOngkir.addEventListener('input', (e) => {
                    if (e.target.classList.contains('input-rupiah')) {
                        const d = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                        e.target.value = d ? Number(d).toLocaleString('id-ID') : '';
                    }
                });
                formOngkir.addEventListener('submit', (e) => {
                    if (formOngkir.getAttribute('action') === '#') { e.preventDefault(); alert('Tampilan saja: ubah ongkir dibuat di MODE BACKEND.'); }
                });
            }

            // ---------- Maju status ----------
            const formStatus = $('form-status');
            if (formStatus) {
                formStatus.addEventListener('submit', function (e) {
                    const belumCentang = [...cek].some((c) => !c.checked && !c.disabled);
                    if (formStatus.querySelector('[name="ke_status"]')?.value === 'diantar' || formStatus.querySelector('[name="ke_status"]')?.value === 'siap_diambil') {
                        if (belumCentang && !confirm('Masih ada barang yang belum dicentang. Lanjutkan?')) { e.preventDefault(); return; }
                    }
                    if (formStatus.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: ubah status pesanan dibuat di MODE BACKEND.');
                        return;
                    }
                    formStatus.querySelectorAll('.tombol-maju').forEach((b) => { b.disabled = true; }); // cegah klik ganda
                });
            }

            // ---------- Batalkan ----------
            const modal = $('modal-batal');
            if (modal) {
                const tutup = () => { modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); $('tombol-batal').focus(); };
                $('tombol-batal').addEventListener('click', () => { modal.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); $('alasan-batal').focus(); });
                modal.querySelector('[data-tutup-modal]').addEventListener('click', tutup);
                modal.addEventListener('click', (e) => { if (e.target === modal) tutup(); });
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup(); });
                $('form-batal').addEventListener('submit', (e) => {
                    if ($('alasan-batal').value.trim().length < 10) { e.preventDefault(); $('alasan-batal').reportValidity(); return; }
                    if ($('form-batal').getAttribute('action') === '#') { e.preventDefault(); alert('Tampilan saja: pembatalan pesanan dibuat di MODE BACKEND.'); }
                });
            }
        });
    </script>
@endpush
