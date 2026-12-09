@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller (Kategori::orderBy('nama')->get())
    $kategori = $kategori ?? [
        ['id' => 1, 'nama' => 'Sembako'],
        ['id' => 2, 'nama' => 'Minuman'],
        ['id' => 3, 'nama' => 'Makanan Ringan'],
        ['id' => 4, 'nama' => 'Kebutuhan Rumah'],
    ];

    // DUMMY: sesi opname berstatus "draf" (maksimal satu). null = belum ada sesi → tampil form "Mulai Sesi".
    // Buka ?sesi=kosong untuk melihat tampilan tanpa sesi draf.
    $sesiAktif = $sesiAktif ?? (request('sesi') === 'kosong' ? null : [
        'id' => 4,
        'kategori_id' => null,           // null = seluruh toko
        'kategori_nama' => null,
        'status' => 'draf',
        'dibuat_oleh_nama' => 'Kak Prasetya',
        'catatan' => 'Opname akhir minggu',
        'created_at' => '2026-12-08 08:15:00',
    ]);

    // DUMMY: opname_detail join varian, produk, kategori, barcode. stok_sistem = snapshot saat sesi dibuat (satuan terkecil).
    // stok_fisik null = belum dihitung.
    $detailOpname = $detailOpname ?? [
        ['id' => 31, 'varian_id' => 3, 'nama' => 'Beras Pandan Wangi', 'ukuran' => '5 kg', 'sku' => 'SH-SMB-0001', 'barcode' => ['8991002100015'], 'kategori_id' => 1, 'stok_sistem' => 28, 'stok_fisik' => 28, 'alasan' => null],
        ['id' => 32, 'varian_id' => 2, 'nama' => 'Minyak Goreng', 'ukuran' => '1000 ml', 'sku' => 'SH-SMB-0012', 'barcode' => ['8992753101201'], 'kategori_id' => 1, 'stok_sistem' => 40, 'stok_fisik' => 38, 'alasan' => 'Kemasan bocor di rak belakang'],
        ['id' => 33, 'varian_id' => 5, 'nama' => 'Mi Instan Goreng', 'ukuran' => '85 g', 'sku' => 'SH-MKN-0215', 'barcode' => ['8992388101015'], 'kategori_id' => 3, 'stok_sistem' => 120, 'stok_fisik' => 112, 'alasan' => 'Salah hitung satuan rencengan saat masuk'],
        ['id' => 34, 'varian_id' => 7, 'nama' => 'Gula Pasir', 'ukuran' => '1 kg', 'sku' => 'SH-SMB-0005', 'barcode' => ['8991906101012'], 'kategori_id' => 1, 'stok_sistem' => 42, 'stok_fisik' => 42, 'alasan' => null],
        ['id' => 35, 'varian_id' => 6, 'nama' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'sku' => 'SH-MIN-0041', 'barcode' => ['8996001300114'], 'kategori_id' => 2, 'stok_sistem' => 24, 'stok_fisik' => 25, 'alasan' => 'Stok retur belum tercatat'],
        ['id' => 36, 'varian_id' => 8, 'nama' => 'Sabun Cuci Piring', 'ukuran' => '750 ml', 'sku' => 'SH-RMH-0033', 'barcode' => ['8999999036423'], 'kategori_id' => 4, 'stok_sistem' => 30, 'stok_fisik' => 24, 'alasan' => null],
        ['id' => 37, 'varian_id' => 4, 'nama' => 'Kopi Bubuk Kapal Api', 'ukuran' => '165 g', 'sku' => 'SH-MIN-0088', 'barcode' => ['8991002101111'], 'kategori_id' => 2, 'stok_sistem' => 20, 'stok_fisik' => null, 'alasan' => null],
        ['id' => 38, 'varian_id' => 9, 'nama' => 'Susu UHT Full Cream', 'ukuran' => '1000 ml', 'sku' => 'SH-MIN-0062', 'barcode' => ['8998009010200'], 'kategori_id' => 2, 'stok_sistem' => 7, 'stok_fisik' => null, 'alasan' => null],
        ['id' => 39, 'varian_id' => 10, 'nama' => 'Keripik Singkong Balado', 'ukuran' => '200 g', 'sku' => 'SH-MKN-0102', 'barcode' => ['8997011930012'], 'kategori_id' => 3, 'stok_sistem' => 15, 'stok_fisik' => null, 'alasan' => null],
        ['id' => 40, 'varian_id' => 11, 'nama' => 'Deterjen Bubuk', 'ukuran' => '800 g', 'sku' => 'SH-RMH-0011', 'barcode' => ['8998866200301'], 'kategori_id' => 4, 'stok_sistem' => 18, 'stok_fisik' => null, 'alasan' => null],
        ['id' => 41, 'varian_id' => 12, 'nama' => 'Kecap Manis', 'ukuran' => '520 ml', 'sku' => 'SH-SMB-0031', 'barcode' => ['8992696404416'], 'kategori_id' => 1, 'stok_sistem' => 22, 'stok_fisik' => null, 'alasan' => null],
        ['id' => 42, 'varian_id' => 13, 'nama' => 'Air Mineral', 'ukuran' => '600 ml', 'sku' => 'SH-MIN-0002', 'barcode' => ['8886008101053'], 'kategori_id' => 2, 'stok_sistem' => 96, 'stok_fisik' => null, 'alasan' => null],
    ];

    // DUMMY: riwayat sesi selain draf (opname + pengguna + kategori). "selisih" = opname_detail yang stok_fisik ≠ stok_sistem.
    $riwayatOpname = $riwayatOpname ?? [
        [
            'id' => 3, 'kategori_nama' => 'Sembako', 'status' => 'disetujui', 'catatan' => null,
            'dibuat_oleh_nama' => 'Kak Prasetya', 'created_at' => '2026-12-01 07:30:00',
            'disetujui_oleh_nama' => 'Kak Prasetya', 'disetujui_pada' => '2026-12-01 10:05:00',
            'jumlah_item' => 48, 'selisih' => [],
        ],
        [
            'id' => 2, 'kategori_nama' => 'Minuman', 'status' => 'disetujui', 'catatan' => 'Cek minuman sebelum promo',
            'dibuat_oleh_nama' => 'Kak Prasetya', 'created_at' => '2026-11-30 15:05:00',
            'disetujui_oleh_nama' => 'Kak Prasetya', 'disetujui_pada' => '2026-11-30 17:20:00',
            'jumlah_item' => 34,
            'selisih' => [
                ['nama' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'stok_sistem' => 30, 'stok_fisik' => 28, 'alasan' => '2 botol pecah saat bongkar muat'],
                ['nama' => 'Air Mineral', 'ukuran' => '600 ml', 'stok_sistem' => 120, 'stok_fisik' => 126, 'alasan' => 'Barang masuk 25 Nov belum dicatat'],
            ],
        ],
        [
            'id' => 1, 'kategori_nama' => null, 'status' => 'batal', 'catatan' => 'Sesi uji coba',
            'dibuat_oleh_nama' => 'Kak Prasetya', 'created_at' => '2026-11-15 08:00:00',
            'disetujui_oleh_nama' => null, 'disetujui_pada' => null,
            'jumlah_item' => 200, 'selisih' => [],
        ],
    ];

    // Ambang warna selisih dari layar Stitch: 0 hijau, ±1–3 kuning, lebih dari itu merah. [Asumsi] bisa dipindah ke pengaturan.
    $ambangSelisihKecil = 3;

    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $waktuId = fn (string $t): string => \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat('j M Y, H.i');
    $tanggalId = fn (string $t): string => \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat('j M Y');
    // Kode tampilan saja (tidak disimpan): OPN-YYYYMMDD-id
    $kodeSesi = fn (array $s): string => 'OPN-' . \Illuminate\Support\Carbon::parse($s['created_at'])->format('Ymd') . '-' . str_pad((string) $s['id'], 2, '0', STR_PAD_LEFT);

    $teksSelisih = fn (?int $d): string => $d === null ? '—' : ($d > 0 ? '+' . $d : (string) $d);
    $kelasSelisih = function (?int $d) use ($ambangSelisihKecil): string {
        if ($d === null) return 'bg-outline-variant text-on-surface-variant';
        if ($d === 0) return 'bg-primary-container text-on-primary-container';
        return abs($d) <= $ambangSelisihKecil ? 'bg-accent text-on-accent' : 'bg-danger text-white';
    };

    $statusSesi = [
        'draf' => ['label' => 'Draf', 'variant' => 'accent'],
        'disetujui' => ['label' => 'Disetujui', 'variant' => 'primary'],
        'batal' => ['label' => 'Dibatalkan', 'variant' => 'mint'],
    ];

    $totalItem = count($detailOpname);
    $sudahDihitung = count(array_filter($detailOpname, fn ($d) => $d['stok_fisik'] !== null));
    $persen = $totalItem ? (int) round($sudahDihitung / $totalItem * 100) : 0;

    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $inputKecil = 'rounded border border-outline bg-white px-2 py-1.5 text-body-md text-on-surface text-right tabular-nums placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $tombolPrimer = 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded bg-primary text-white text-label-lg transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-40 disabled:cursor-not-allowed';
    $tombolSekunder = 'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded bg-white text-primary border border-primary text-label-lg transition-colors duration-state-change ease-state-change hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-40 disabled:cursor-not-allowed';
@endphp

@section('title', 'Stock Opname — Sumber Hemart')
@section('active_nav', 'opname')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center lg:justify-between gap-1 lg:gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Stock Opname</h1>
                @if ($sesiAktif)
                    <x-owner.status-badge variant="accent">Sesi Draf</x-owner.status-badge>
                @endif
            </div>
            @if ($sesiAktif)
                <p class="text-body-md text-mint lg:text-body-sm lg:text-on-surface-variant">
                    <span class="font-mono">{{ $kodeSesi($sesiAktif) }}</span>
                    • {{ $sesiAktif['kategori_nama'] ?? 'Seluruh Toko' }}
                    • Dimulai {{ $waktuId($sesiAktif['created_at']) }}
                </p>
            @else
                <p class="text-body-md text-mint lg:text-on-surface-variant">Hitung stok fisik, lihat selisihnya, lalu setujui penyesuaian stok.</p>
            @endif
        </div>
    </header>
@endsection

@section('content')
    @if (! $sesiAktif)
        {{-- ================= Mulai sesi baru ================= --}}
        <section aria-labelledby="mulai-title" class="bg-white rounded-md p-4 lg:p-6 shadow-card flex flex-col gap-4">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-md bg-mint text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">fact_check</span>
                </span>
                <div class="flex flex-col gap-0.5">
                    <h2 id="mulai-title" class="font-display text-title-md text-primary-dark">Mulai Sesi Opname</h2>
                    <p class="text-body-sm text-on-surface-variant">Stok sistem setiap produk dicatat saat sesi dimulai, lalu dibandingkan dengan hasil hitung fisik.</p>
                </div>
            </div>

            {{-- Buat opname (draf) + opname_detail berisi snapshot stok_sistem --}}
            <form id="mulai-form" method="POST" action="{{ route('owner.opname.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf

                <fieldset class="md:col-span-2 flex flex-col gap-2">
                    <legend class="{{ $label }} pb-2">Cakupan <span class="text-danger">*</span></legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="flex items-start gap-3 p-3 rounded border border-outline cursor-pointer transition-colors duration-state-change has-[:checked]:border-primary has-[:checked]:bg-mint">
                            <input type="radio" name="cakupan" value="semua" checked class="mt-1 accent-primary">
                            <span class="flex flex-col">
                                <span class="text-label-lg text-on-surface">Seluruh toko</span>
                                <span class="text-body-sm text-on-surface-variant">Semua varian produk aktif</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 p-3 rounded border border-outline cursor-pointer transition-colors duration-state-change has-[:checked]:border-primary has-[:checked]:bg-mint">
                            <input type="radio" name="cakupan" value="kategori" class="mt-1 accent-primary">
                            <span class="flex flex-col">
                                <span class="text-label-lg text-on-surface">Per kategori</span>
                                <span class="text-body-sm text-on-surface-variant">Lebih cepat, cocok untuk cek rutin</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="flex flex-col gap-1">
                    <label for="mulai-kategori" class="{{ $label }}">Kategori</label>
                    {{-- disabled = tidak ikut terkirim → kategori_id null = seluruh toko --}}
                    <select id="mulai-kategori" name="kategori_id" disabled required class="{{ $input }} disabled:bg-mint disabled:text-on-surface-variant">
                        <option value="">Pilih kategori</option>
                        @foreach ($kategori as $k)
                            <option value="{{ $k['id'] }}">{{ $k['nama'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="mulai-catatan" class="{{ $label }}">Catatan (Opsional)</label>
                    <input id="mulai-catatan" type="text" name="catatan" maxlength="255" placeholder="Contoh: Opname akhir bulan" class="{{ $input }}">
                </div>

                <div class="md:col-span-2 flex justify-end">
                    <button type="submit" class="{{ $tombolPrimer }} w-full sm:w-auto">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">play_arrow</span>
                        Mulai Sesi
                    </button>
                </div>
            </form>
        </section>
    @else
        {{-- ================= Ringkasan progres + filter ================= --}}
        <section aria-label="Ringkasan progres opname dan filter" class="bg-white rounded-md p-4 shadow-card flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-col gap-2 flex-1 min-w-0 sm:min-w-64">
                    <div class="flex items-center justify-between gap-3">
                        <span id="progres-teks" class="font-display text-title-md text-primary-dark tabular-nums">{{ $angka($sudahDihitung) }} dihitung dari {{ $angka($totalItem) }} item</span>
                        <span id="progres-persen" class="text-label-md text-primary tabular-nums">{{ $persen }}%</span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-mint overflow-hidden" role="progressbar" aria-label="Progres penghitungan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persen }}" id="progres-bar">
                        <div id="progres-isi" class="h-full rounded-full bg-primary transition-[width] duration-surface-enter ease-surface-enter" style="width: {{ $persen }}%"></div>
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-body-sm text-on-surface-variant tabular-nums">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-primary" aria-hidden="true"></span><span id="jumlah-sesuai">0</span> sesuai</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-danger" aria-hidden="true"></span><span id="jumlah-selisih">0</span> selisih</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-outline" aria-hidden="true"></span><span id="jumlah-belum">0</span> belum dihitung</span>
                    </div>
                </div>

                @if ($sesiAktif['kategori_id'] === null)
                    <div class="w-full sm:w-60 shrink-0">
                        <label for="filter-kategori" class="sr-only">Filter kategori produk</label>
                        <select id="filter-kategori" class="{{ $input }}">
                            <option value="">Semua Kategori</option>
                            @foreach ($kategori as $k)
                                <option value="{{ $k['id'] }}">{{ $k['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="border-t border-outline-variant pt-4 grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_12rem] gap-3">
                <div class="flex flex-col gap-1">
                    <label for="cari-produk" class="sr-only">Scan barcode atau cari produk</label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[22px] text-primary absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">qr_code_scanner</span>
                        <input id="cari-produk" type="search" autocomplete="off" placeholder="Scan barcode atau cari nama / SKU..." class="{{ $input }} pl-11">
                    </div>
                    <p id="cari-pesan" class="hidden text-body-sm text-danger" role="status"></p>
                </div>
                <div>
                    <label for="filter-status" class="sr-only">Filter status hitung</label>
                    <select id="filter-status" class="{{ $input }}">
                        <option value="">Semua Status</option>
                        <option value="belum">Belum dihitung</option>
                        <option value="selisih">Ada selisih</option>
                        <option value="sesuai">Sesuai</option>
                    </select>
                </div>
            </div>
        </section>

        {{-- ================= Tabel penghitungan ================= --}}
        {{-- aksi=draf → simpan stok_fisik & alasan; aksi=setujui → penyesuaian selisih lewat StokService --}}
        <form id="opname-form" method="POST" action="{{ route('owner.opname.update', $sesiAktif['id']) }}" class="flex flex-col gap-4" novalidate>
            @csrf
            @method('PUT')
            {{-- Diisi JS saat submit: semua hasil hitung dalam satu field (hindari batas max_input_vars PHP) --}}
            <input type="hidden" name="detail_json" id="detail-json" disabled>

            <div id="pesan-validasi" class="hidden rounded-md bg-danger-container text-on-danger-container px-4 py-3 text-body-md items-start gap-2" role="alert">
                <span class="material-symbols-outlined text-[20px] text-danger" aria-hidden="true">error</span>
                <span id="pesan-validasi-teks"></span>
            </div>

            <section aria-labelledby="hitung-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
                <h2 id="hitung-title" class="sr-only">Tabel penghitungan stok</h2>

                {{-- Kepala kolom (desktop) --}}
                <div class="hidden md:grid grid-cols-[minmax(0,1fr)_6rem_6.5rem_5rem_minmax(10rem,1fr)] gap-3 px-4 py-3 border-b border-outline-variant bg-cream" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">Produk</span>
                    <span class="text-label-md text-primary-dark text-right">Stok Sistem</span>
                    <span class="text-label-md text-primary-dark text-right">Stok Fisik</span>
                    <span class="text-label-md text-primary-dark text-center">Selisih</span>
                    <span class="text-label-md text-primary-dark">Alasan</span>
                </div>

                <ul id="daftar-opname" class="divide-y divide-outline-variant">
                    @foreach ($detailOpname as $d)
                        @php
                            $selisih = $d['stok_fisik'] === null ? null : $d['stok_fisik'] - $d['stok_sistem'];
                            $status = $selisih === null ? 'belum' : ($selisih === 0 ? 'sesuai' : 'selisih');
                            $namaLengkap = $d['nama'] . ' ' . $d['ukuran'];
                        @endphp
                        <li
                            class="baris-opname px-4 py-3 grid grid-cols-3 md:grid-cols-[minmax(0,1fr)_6rem_6.5rem_5rem_minmax(10rem,1fr)] gap-x-3 gap-y-2 items-start md:items-center transition-colors duration-surface-enter"
                            data-sistem="{{ $d['stok_sistem'] }}"
                            data-kategori="{{ $d['kategori_id'] }}"
                            data-status="{{ $status }}"
                            data-cari="{{ strtolower($namaLengkap . ' ' . $d['sku']) }}"
                            data-kode="{{ strtolower(implode(' ', array_merge([$d['sku']], $d['barcode']))) }}"
                        >
                            <div class="col-span-3 md:col-span-1 flex flex-col gap-0.5 min-w-0">
                                <span class="flex flex-wrap items-center gap-1">
                                    <span class="text-body-md text-on-surface">{{ $d['nama'] }}</span>
                                    <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm whitespace-nowrap">{{ $d['ukuran'] }}</span>
                                </span>
                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $d['sku'] }}</span>
                            </div>

                            <div class="flex flex-col gap-1 md:block md:text-right">
                                <span class="md:hidden text-label-sm text-on-surface-variant">Stok sistem</span>
                                <span class="min-h-9 md:min-h-0 flex items-center md:block text-body-md text-on-surface tabular-nums">{{ $angka($d['stok_sistem']) }}</span>
                            </div>

                            <label class="flex flex-col gap-1 md:block">
                                <span class="md:sr-only text-label-sm text-on-surface-variant">Stok fisik</span>
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="6"
                                    autocomplete="off"
                                    name="detail[{{ $d['id'] }}][stok_fisik]"
                                    value="{{ $d['stok_fisik'] }}"
                                    placeholder="—"
                                    aria-label="Stok fisik {{ $namaLengkap }}"
                                    class="input-fisik w-full md:w-20 md:ml-auto md:block {{ $inputKecil }}"
                                >
                            </label>

                            <div class="flex flex-col items-end md:items-center gap-1">
                                <span class="md:hidden text-label-sm text-on-surface-variant">Selisih</span>
                                <span class="min-h-9 md:min-h-0 flex items-center"><span class="badge-selisih inline-flex items-center justify-center min-w-12 px-2 py-1 md:py-0.5 rounded-full text-label-md tabular-nums {{ $kelasSelisih($selisih) }}">{{ $teksSelisih($selisih) }}</span></span>
                            </div>

                            {{-- Di HP kolom alasan hanya muncul kalau ada selisih; di desktop selalu tampil seperti Stitch --}}
                            <div class="alasan-wrap col-span-3 md:col-span-1 md:block {{ $status === 'selisih' ? '' : 'hidden' }}">
                                <input
                                    type="text"
                                    maxlength="255"
                                    name="detail[{{ $d['id'] }}][alasan]"
                                    value="{{ $d['alasan'] }}"
                                    placeholder="Isi alasan jika ada selisih..."
                                    aria-label="Alasan selisih {{ $namaLengkap }}"
                                    class="input-alasan {{ $input }} py-1.5 text-body-sm"
                                >
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div id="daftar-kosong" class="hidden px-4 py-10 flex-col items-center gap-2 text-center">
                    <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">search_off</span>
                    <p class="text-body-md text-on-surface-variant">Tidak ada produk yang cocok dengan filter.</p>
                </div>
            </section>

            {{-- Footer aksi (menempel di bawah, di atas bottom nav HP) --}}
            <footer class="sticky bottom-16 lg:bottom-0 z-10 -mx-4 lg:mx-0 bg-white border-t border-outline-variant lg:border lg:rounded-md px-4 py-3 shadow-nav flex items-center gap-2">
                <button
                    type="submit"
                    form="batal-form"
                    id="batal-btn"
                    aria-label="Batalkan sesi opname"
                    class="inline-flex items-center justify-center gap-1.5 p-2.5 sm:px-4 rounded text-danger text-label-lg transition-colors duration-state-change hover:bg-danger-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger shrink-0"
                >
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cancel</span>
                    <span class="hidden sm:inline">Batalkan Sesi</span>
                </button>

                <div class="flex-1 flex items-center justify-end gap-2">
                    <button type="submit" name="aksi" value="draf" class="{{ $tombolSekunder }} flex-1 sm:flex-none px-3 sm:px-5">
                        Simpan Draf
                    </button>
                    <button type="button" id="setujui-btn" class="{{ $tombolPrimer }} flex-1 sm:flex-none px-3 sm:px-5">
                        <span class="sm:hidden">Setujui</span>
                        <span class="hidden sm:inline">Setujui Penyesuaian</span>
                    </button>
                </div>
            </footer>
        </form>

        {{-- Status jadi "batal", stok tidak diubah --}}
        <form id="batal-form" method="POST" action="{{ route('owner.opname.batal', $sesiAktif['id']) }}" class="hidden">
            @csrf
        </form>

        {{-- ================= Modal konfirmasi setujui ================= --}}
        <div id="setujui-modal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end lg:items-center justify-center lg:p-4" role="dialog" aria-modal="true" aria-labelledby="setujui-modal-title">
            <div class="w-full max-w-2xl lg:max-w-md bg-white rounded-t-lg lg:rounded-md max-h-[85vh] overflow-y-auto p-5 lg:p-6 shadow-header flex flex-col gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-col gap-0.5">
                        <h2 id="setujui-modal-title" class="font-display text-headline-md text-primary-dark">Setujui Penyesuaian Stok?</h2>
                        <p class="text-body-sm text-on-surface-variant">{{ $kodeSesi($sesiAktif) }} • {{ $sesiAktif['kategori_nama'] ?? 'Seluruh Toko' }}</p>
                    </div>
                    <button type="button" data-tutup-modal aria-label="Tutup dialog" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-mint hover:text-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary shrink-0">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <dl class="rounded-md bg-mint border border-outline-variant divide-y divide-outline-variant text-body-md">
                    <div class="flex items-center justify-between gap-3 px-3 py-2">
                        <dt class="text-on-surface-variant">Produk disesuaikan</dt>
                        <dd id="modal-disesuaikan" class="text-label-lg text-primary-dark tabular-nums">0</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-3 py-2">
                        <dt class="text-on-surface-variant">Stok bertambah</dt>
                        <dd id="modal-tambah" class="text-label-lg text-primary tabular-nums">+0 pcs</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-3 py-2">
                        <dt class="text-on-surface-variant">Stok berkurang</dt>
                        <dd id="modal-kurang" class="text-label-lg text-danger tabular-nums">-0 pcs</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-3 py-2">
                        <dt class="text-on-surface-variant">Sesuai (tanpa perubahan)</dt>
                        <dd id="modal-sesuai" class="text-label-lg text-on-surface tabular-nums">0</dd>
                    </div>
                </dl>

                <p id="modal-belum" class="hidden rounded-md bg-cream border border-accent px-3 py-2 text-body-sm text-on-surface"></p>

                <p class="text-body-sm text-on-surface-variant">Penyesuaian dicatat di kartu stok dengan tanda <span class="font-semibold text-on-surface">opname</span> dan tidak bisa dibatalkan.</p>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-tutup-modal class="px-3 py-2.5 rounded bg-white text-on-surface border border-outline text-label-lg transition-colors duration-state-change hover:bg-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        Batal
                    </button>
                    <button type="submit" form="opname-form" name="aksi" value="setujui" id="konfirmasi-setujui" class="{{ $tombolPrimer }} px-3">
                        Ya, Setujui
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= Riwayat sesi ================= --}}
    <section aria-labelledby="riwayat-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
        <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
            <h2 id="riwayat-title" class="font-display text-title-md text-primary-dark">Riwayat Opname</h2>
            <span class="text-body-sm text-on-surface-variant">{{ count($riwayatOpname) }} sesi terakhir</span>
        </header>

        @if (count($riwayatOpname) === 0)
            <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada sesi opname.</p>
        @else
            <ul class="divide-y divide-outline-variant">
                @foreach ($riwayatOpname as $s)
                    @php
                        $st = $statusSesi[$s['status']] ?? $statusSesi['draf'];
                        $netSelisih = array_sum(array_map(fn ($x) => $x['stok_fisik'] - $x['stok_sistem'], $s['selisih']));
                    @endphp
                    <li>
                        <details class="group">
                            <summary class="list-none cursor-pointer px-4 py-3 hover:bg-mint/60 transition-colors duration-state-change grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[11rem_minmax(0,1fr)_8rem_6.5rem_1.5rem] gap-x-3 gap-y-1 items-center">
                                <span class="flex flex-col min-w-0">
                                    <span class="font-mono text-mono-sm text-primary-dark">{{ $kodeSesi($s) }}</span>
                                    <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $tanggalId($s['created_at']) }}</span>
                                </span>
                                <span class="row-start-2 col-span-2 md:row-start-auto md:col-span-1 flex flex-col min-w-0">
                                    <span class="text-body-md font-medium text-on-surface truncate">{{ $s['kategori_nama'] ?? 'Seluruh Toko' }}</span>
                                    <span class="text-body-sm text-on-surface-variant truncate">
                                        {{ $angka($s['jumlah_item']) }} item{{ $s['catatan'] ? ' • ' . $s['catatan'] : '' }}
                                    </span>
                                </span>
                                <span class="hidden md:block text-body-md text-right tabular-nums {{ count($s['selisih']) ? 'text-on-surface' : 'text-on-surface-variant' }}">
                                    {{ $s['status'] === 'batal' ? '—' : count($s['selisih']) . ' selisih' }}
                                </span>
                                <span class="row-start-1 col-start-2 md:row-start-auto md:col-start-auto flex justify-end">
                                    <x-owner.status-badge :variant="$st['variant']">{{ $st['label'] }}</x-owner.status-badge>
                                </span>
                                {{-- Visibilitas di wrapper: CSS Google Fonts mengalahkan `hidden` kalau ditaruh langsung di ikon --}}
                                <span class="hidden md:inline-flex" aria-hidden="true">
                                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant transition-transform duration-state-change group-open:rotate-180">expand_more</span>
                                </span>
                            </summary>

                            <div class="px-4 pb-3 flex flex-col gap-2">
                                @if ($s['status'] === 'batal')
                                    <p class="rounded-md bg-mint border border-outline-variant px-3 py-2 text-body-sm text-on-surface-variant">Sesi dibatalkan. Stok tidak diubah.</p>
                                @elseif (count($s['selisih']) === 0)
                                    <p class="rounded-md bg-mint border border-outline-variant px-3 py-2 text-body-sm text-on-surface-variant">Semua stok sesuai. Tidak ada penyesuaian.</p>
                                @else
                                    <div class="rounded-md bg-mint border border-outline-variant divide-y divide-outline-variant">
                                        @foreach ($s['selisih'] as $x)
                                            @php $dx = $x['stok_fisik'] - $x['stok_sistem']; @endphp
                                            <div class="px-3 py-2 flex flex-col gap-1">
                                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <span class="text-body-md text-on-surface truncate">{{ $x['nama'] }}</span>
                                                        <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm whitespace-nowrap">{{ $x['ukuran'] }}</span>
                                                    </span>
                                                    <span class="flex items-center gap-2 text-body-sm text-on-surface-variant tabular-nums">
                                                        {{ $angka($x['stok_sistem']) }} → {{ $angka($x['stok_fisik']) }}
                                                        <span class="inline-flex items-center justify-center min-w-10 px-2 py-0.5 rounded-full text-label-sm {{ $kelasSelisih($dx) }}">{{ $teksSelisih($dx) }}</span>
                                                    </span>
                                                </div>
                                                <p class="text-body-sm text-on-surface-variant">Alasan: {{ $x['alasan'] }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                    <p class="text-body-sm text-on-surface-variant tabular-nums">Total penyesuaian: {{ $teksSelisih($netSelisih) }} pcs</p>
                                @endif
                                <p class="text-body-sm text-on-surface-variant">
                                    Dibuat oleh {{ $s['dibuat_oleh_nama'] }}
                                    @if ($s['disetujui_oleh_nama'])
                                        • Disetujui {{ $s['disetujui_oleh_nama'] }}, {{ $waktuId($s['disetujui_pada']) }}
                                    @endif
                                </p>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ---------- Form mulai sesi ----------
            const mulaiForm = document.getElementById('mulai-form');
            if (mulaiForm) {
                const kategoriSelect = document.getElementById('mulai-kategori');
                mulaiForm.addEventListener('change', function (e) {
                    if (e.target.name !== 'cakupan') return;
                    const perKategori = e.target.value === 'kategori';
                    kategoriSelect.disabled = !perKategori;
                    if (!perKategori) kategoriSelect.value = '';
                    else kategoriSelect.focus();
                });
                mulaiForm.addEventListener('submit', function (e) {
                    if (!kategoriSelect.disabled && !kategoriSelect.value) {
                        e.preventDefault();
                        kategoriSelect.focus();
                        return;
                    }
                    if (mulaiForm.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: pembuatan sesi opname dibuat di MODE BACKEND.');
                    }
                });
            }

            const form = document.getElementById('opname-form');
            if (!form) return;

            // ---------- Sesi aktif ----------
            const AMBANG = @json($ambangSelisihKecil);
            const rows = Array.from(document.querySelectorAll('.baris-opname'));
            const cari = document.getElementById('cari-produk');
            const cariPesan = document.getElementById('cari-pesan');
            const filterKategori = document.getElementById('filter-kategori');
            const filterStatus = document.getElementById('filter-status');
            const kosong = document.getElementById('daftar-kosong');
            const pesan = document.getElementById('pesan-validasi');
            const modal = document.getElementById('setujui-modal');
            const KELAS_BADGE = ['bg-outline-variant', 'text-on-surface-variant', 'bg-primary-container', 'text-on-primary-container', 'bg-accent', 'text-on-accent', 'bg-danger', 'text-white'];
            const KELAS_ERROR = ['border-danger', 'ring-1', 'ring-danger'];
            let adaPerubahan = false;
            let sedangSubmit = false;

            const fmt = (n) => n.toLocaleString('id-ID');
            const teksSelisih = (d) => d > 0 ? '+' + d : String(d);

            function selisih(row) {
                const v = row.querySelector('.input-fisik').value.trim();
                return v === '' ? null : Number(v) - Number(row.dataset.sistem);
            }

            function perbaruiBaris(row) {
                const d = selisih(row);
                const badge = row.querySelector('.badge-selisih');
                badge.classList.remove(...KELAS_BADGE);
                if (d === null) {
                    badge.textContent = '—';
                    badge.classList.add('bg-outline-variant', 'text-on-surface-variant');
                } else {
                    badge.textContent = teksSelisih(d);
                    if (d === 0) badge.classList.add('bg-primary-container', 'text-on-primary-container');
                    else if (Math.abs(d) <= AMBANG) badge.classList.add('bg-accent', 'text-on-accent');
                    else badge.classList.add('bg-danger', 'text-white');
                }
                row.dataset.status = d === null ? 'belum' : (d === 0 ? 'sesuai' : 'selisih');
                row.querySelector('.alasan-wrap').classList.toggle('hidden', row.dataset.status !== 'selisih');
                if (row.dataset.status !== 'selisih') tandaiError(row.querySelector('.input-alasan'), false);
            }

            function tandaiError(input, error) {
                KELAS_ERROR.forEach((k) => input.classList.toggle(k, error));
                if (error) input.setAttribute('aria-invalid', 'true');
                else input.removeAttribute('aria-invalid');
            }

            function hitungRingkasan() {
                const n = { sesuai: 0, selisih: 0, belum: 0 };
                rows.forEach((r) => n[r.dataset.status]++);
                const dihitung = n.sesuai + n.selisih;
                const persen = rows.length ? Math.round(dihitung / rows.length * 100) : 0;
                document.getElementById('progres-teks').textContent = fmt(dihitung) + ' dihitung dari ' + fmt(rows.length) + ' item';
                document.getElementById('progres-persen').textContent = persen + '%';
                document.getElementById('progres-isi').style.width = persen + '%';
                document.getElementById('progres-bar').setAttribute('aria-valuenow', persen);
                document.getElementById('jumlah-sesuai').textContent = fmt(n.sesuai);
                document.getElementById('jumlah-selisih').textContent = fmt(n.selisih);
                document.getElementById('jumlah-belum').textContent = fmt(n.belum);
                return n;
            }

            function terapkanFilter() {
                const q = cari.value.trim().toLowerCase();
                const kat = filterKategori ? filterKategori.value : '';
                const st = filterStatus.value;
                let tampil = 0;
                rows.forEach((r) => {
                    const cocok = (!q || r.dataset.cari.includes(q) || r.dataset.kode.split(' ').includes(q))
                        && (!kat || r.dataset.kategori === kat)
                        && (!st || r.dataset.status === st);
                    r.classList.toggle('hidden', !cocok);
                    if (cocok) tampil++;
                });
                kosong.classList.toggle('hidden', tampil > 0);
                kosong.classList.toggle('flex', tampil === 0);
            }

            function resetFilter() {
                cari.value = '';
                if (filterKategori) filterKategori.value = '';
                filterStatus.value = '';
                terapkanFilter();
            }

            function sorot(row, input) {
                if (row.classList.contains('hidden')) resetFilter();
                row.scrollIntoView({ block: 'center', behavior: 'smooth' });
                input.focus({ preventScroll: true });
                input.select();
                row.classList.add('bg-cream');
                setTimeout(() => row.classList.remove('bg-cream'), 900);
            }

            // ---------- Input stok fisik & alasan ----------
            form.addEventListener('input', function (e) {
                const row = e.target.closest('.baris-opname');
                if (!row) return;
                adaPerubahan = true;
                if (e.target.classList.contains('input-fisik')) {
                    e.target.value = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    perbaruiBaris(row);
                    hitungRingkasan();
                }
                if (e.target.classList.contains('input-alasan') && e.target.value.trim()) {
                    tandaiError(e.target, false);
                }
            });

            // Enter di kolom stok fisik/alasan: jangan submit, kembali ke kolom scan (alur: scan → ketik jumlah → Enter → scan lagi)
            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.matches('.input-fisik, .input-alasan')) {
                    e.preventDefault();
                    cari.focus();
                    cari.select();
                }
            });

            // ---------- Cari / scan ----------
            cari.addEventListener('input', function () {
                cariPesan.classList.add('hidden');
                terapkanFilter();
            });

            // Scanner USB mengetik kode lalu Enter → lompat ke kolom stok fisik produk itu
            cari.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const q = cari.value.trim().toLowerCase();
                if (!q) return;
                const persis = rows.find((r) => r.dataset.kode.split(' ').includes(q));
                const terlihat = rows.filter((r) => !r.classList.contains('hidden'));
                const row = persis || (terlihat.length === 1 ? terlihat[0] : null);
                if (row) {
                    cari.value = '';
                    terapkanFilter();
                    sorot(row, row.querySelector('.input-fisik'));
                } else {
                    cariPesan.textContent = terlihat.length ? 'Ada beberapa produk yang cocok. Isi langsung di daftar.' : 'Barcode atau produk "' + cari.value.trim() + '" tidak ada di sesi ini.';
                    cariPesan.classList.remove('hidden');
                }
            });

            if (filterKategori) filterKategori.addEventListener('change', terapkanFilter);
            filterStatus.addEventListener('change', terapkanFilter);

            // ---------- Setujui ----------
            function tampilPesan(teks) {
                document.getElementById('pesan-validasi-teks').textContent = teks;
                pesan.classList.remove('hidden');
                pesan.classList.add('flex');
            }

            function validasiSetujui() {
                pesan.classList.add('hidden');
                pesan.classList.remove('flex');
                const n = hitungRingkasan();
                if (n.sesuai + n.selisih === 0) {
                    tampilPesan('Belum ada produk yang dihitung. Isi stok fisik minimal satu produk.');
                    pesan.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    return false;
                }
                let pertama = null;
                rows.forEach((r) => {
                    const alasan = r.querySelector('.input-alasan');
                    const kurang = r.dataset.status === 'selisih' && !alasan.value.trim();
                    tandaiError(alasan, kurang);
                    if (kurang && !pertama) pertama = r;
                });
                if (pertama) {
                    tampilPesan('Isi alasan untuk setiap produk yang selisih sebelum menyetujui.');
                    sorot(pertama, pertama.querySelector('.input-alasan'));
                    return false;
                }
                return true;
            }

            function bukaModal() {
                let tambah = 0, kurang = 0, disesuaikan = 0, sesuai = 0, belum = 0;
                rows.forEach((r) => {
                    const d = selisih(r);
                    if (d === null) belum++;
                    else if (d === 0) sesuai++;
                    else { disesuaikan++; d > 0 ? tambah += d : kurang += -d; }
                });
                document.getElementById('modal-disesuaikan').textContent = fmt(disesuaikan);
                document.getElementById('modal-tambah').textContent = '+' + fmt(tambah) + ' pcs';
                document.getElementById('modal-kurang').textContent = '-' + fmt(kurang) + ' pcs';
                document.getElementById('modal-sesuai').textContent = fmt(sesuai);
                const belumEl = document.getElementById('modal-belum');
                belumEl.textContent = fmt(belum) + ' produk belum dihitung. Stoknya tidak diubah.';
                belumEl.classList.toggle('hidden', belum === 0);
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                document.getElementById('konfirmasi-setujui').focus();
            }

            function tutupModal() {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                document.getElementById('setujui-btn').focus();
            }

            document.getElementById('setujui-btn').addEventListener('click', function () {
                if (validasiSetujui()) bukaModal();
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal || e.target.closest('[data-tutup-modal]')) tutupModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutupModal();
            });

            // ---------- Submit ----------
            form.addEventListener('submit', function (e) {
                const aksi = e.submitter ? e.submitter.value : '';
                if (aksi === 'setujui' && !validasiSetujui()) {
                    e.preventDefault();
                    tutupModal();
                    return;
                }
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert(aksi === 'setujui'
                        ? 'Tampilan saja: penyesuaian stok dibuat di MODE BACKEND.'
                        : 'Tampilan saja: simpan draf dibuat di MODE BACKEND.');
                    return;
                }
                // Kumpulkan semua hasil hitung jadi satu JSON, lalu matikan input per baris supaya tidak ikut terkirim
                const detail = {};
                form.querySelectorAll('input[name^="detail["]').forEach(function (inp) {
                    const m = inp.name.match(/^detail\[(\d+)\]\[(stok_fisik|alasan)\]$/);
                    if (!m) return;
                    detail[m[1]] = detail[m[1]] || {};
                    detail[m[1]][m[2]] = inp.value.trim() === '' ? null : inp.value.trim();
                    inp.disabled = true;
                });
                const json = document.getElementById('detail-json');
                json.value = JSON.stringify(detail);
                json.disabled = false;

                sedangSubmit = true;
                // Kunci tombol setelah data form terkumpul (kalau langsung, nilai "aksi" ikut hilang) → cegah submit ganda
                setTimeout(() => document.querySelectorAll('[name="aksi"]').forEach((b) => b.disabled = true), 0);
            });

            document.getElementById('batal-form').addEventListener('submit', function (e) {
                if (!confirm('Batalkan sesi opname ini? Hasil hitung tidak akan dipakai dan stok tidak diubah.')) {
                    e.preventDefault();
                    return;
                }
                if (this.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: pembatalan sesi dibuat di MODE BACKEND.');
                    return;
                }
                sedangSubmit = true;
            });

            // Peringatan kalau keluar halaman sebelum hasil hitung disimpan
            window.addEventListener('beforeunload', function (e) {
                if (adaPerubahan && !sedangSubmit) e.preventDefault();
            });

            rows.forEach(perbaruiBaris);
            hitungRingkasan();
        });
    </script>
@endpush
