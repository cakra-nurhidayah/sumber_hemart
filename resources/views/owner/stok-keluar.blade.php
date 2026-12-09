@extends('layouts.owner')

{{--
    Stok Keluar (D7 retur ke supplier, D8 rusak/hilang). Form + riwayat dalam satu halaman.
    Tidak ada layar Stitch: dirakit dari "Barang Masuk dekstop" (scan/cari, daftar barang, ringkasan, riwayat).
    Skema: stok_keluar (jenis retur|rusak|hilang, pemasok_id hanya untuk retur, alasan per dokumen)
           + stok_keluar_detail (varian_id, jumlah dalam satuan terkecil).
--}}

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller (Pemasok::orderBy('nama')->get())
    $pemasok = $pemasok ?? [
        ['id' => 2, 'nama' => 'CV Jaya Pangan Subang', 'kontak' => 'Bu Dewi Lestari'],
        ['id' => 3, 'nama' => 'Distributor Sembako Pantura', 'kontak' => 'Pak Agus Santoso'],
        ['id' => 1, 'nama' => 'PT Sumber Makmur Abadi', 'kontak' => 'Pak Hendra Wijaya'],
        ['id' => 4, 'nama' => 'Toko Grosir Berkah', 'kontak' => 'Pak Ujang'],
    ];

    // DUMMY: daftar varian untuk pencarian/scan (sama dengan Barang Masuk). Backend: endpoint pencarian JSON.
    $varianCari = $varianCari ?? [
        ['id' => 2, 'nama' => 'Minyak Goreng', 'ukuran' => '1000 ml', 'sku' => 'SH-SMB-0012', 'barcode' => ['8992753101201'], 'stok' => 6, 'harga_beli' => 16200],
        ['id' => 3, 'nama' => 'Beras Pandan Wangi', 'ukuran' => '5 kg', 'sku' => 'SH-SMB-0001', 'barcode' => ['8991002100015'], 'stok' => 28, 'harga_beli' => 68000],
        ['id' => 7, 'nama' => 'Gula Pasir', 'ukuran' => '1 kg', 'sku' => 'SH-SMB-0005', 'barcode' => ['8991906101012'], 'stok' => 42, 'harga_beli' => 15500],
        ['id' => 4, 'nama' => 'Kopi Bubuk Kapal Api', 'ukuran' => '165 g', 'sku' => 'SH-MIN-0088', 'barcode' => ['8991002101111'], 'stok' => 0, 'harga_beli' => 13800],
        ['id' => 5, 'nama' => 'Mi Instan Goreng', 'ukuran' => '85 g', 'sku' => 'SH-MKN-0215', 'barcode' => ['8992388101015'], 'stok' => 120, 'harga_beli' => 2600],
        ['id' => 6, 'nama' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'sku' => 'SH-MIN-0041', 'barcode' => ['8996001300114'], 'stok' => 5, 'harga_beli' => 3700],
        ['id' => 9, 'nama' => 'Susu UHT Full Cream', 'ukuran' => '1000 ml', 'sku' => 'SH-MIN-0062', 'barcode' => ['8998009010200'], 'stok' => 7, 'harga_beli' => null],
        ['id' => 8, 'nama' => 'Sabun Cuci Piring', 'ukuran' => '750 ml', 'sku' => 'SH-RMH-0033', 'barcode' => ['8999999036423'], 'stok' => 0, 'harga_beli' => 11900],
    ];

    // DUMMY: riwayat stok keluar (stok_keluar + pemasok + pengguna + detail + varian). harga_beli = snapshot untuk nilai kerugian.
    $riwayatStokKeluar = $riwayatStokKeluar ?? [
        [
            'id' => 7, 'tanggal' => '2026-12-08', 'jenis' => 'rusak', 'pemasok_nama' => null, 'dibuat_oleh_nama' => 'Kak Prasetya',
            'alasan' => 'Kemasan sobek tertimpa karung beras di rak bawah',
            'detail' => [
                ['nama' => 'Mi Instan Goreng', 'ukuran' => '85 g', 'jumlah' => 6, 'harga_beli' => 2600],
                ['nama' => 'Gula Pasir', 'ukuran' => '1 kg', 'jumlah' => 1, 'harga_beli' => 15500],
            ],
        ],
        [
            'id' => 6, 'tanggal' => '2026-12-06', 'jenis' => 'retur', 'pemasok_nama' => 'PT Sumber Makmur Abadi', 'dibuat_oleh_nama' => 'Kak Prasetya',
            'alasan' => 'Minyak goreng bocor dari pengiriman faktur SMA-0912, diganti supplier',
            'detail' => [
                ['nama' => 'Minyak Goreng', 'ukuran' => '1000 ml', 'jumlah' => 4, 'harga_beli' => 16200],
            ],
        ],
        [
            'id' => 5, 'tanggal' => '2026-12-03', 'jenis' => 'hilang', 'pemasok_nama' => null, 'dibuat_oleh_nama' => 'Kak Prasetya',
            'alasan' => 'Selisih hitung saat tutup toko, tidak ditemukan',
            'detail' => [
                ['nama' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'jumlah' => 2, 'harga_beli' => 3700],
                ['nama' => 'Susu UHT Full Cream', 'ukuran' => '1000 ml', 'jumlah' => 1, 'harga_beli' => null],
            ],
        ],
    ];

    $jenisKeluar = [
        'rusak' => ['label' => 'Rusak', 'ikon' => 'broken_image', 'deskripsi' => 'Kemasan rusak, bocor, kedaluwarsa', 'badge' => 'danger'],
        'hilang' => ['label' => 'Hilang', 'ikon' => 'help', 'deskripsi' => 'Barang tidak ditemukan', 'badge' => 'cream'],
        'retur' => ['label' => 'Retur ke Supplier', 'ikon' => 'assignment_return', 'deskripsi' => 'Dikembalikan ke pemasok', 'badge' => 'primary'],
    ];

    $labelJenis = array_map(fn ($j) => $j['label'], $jenisKeluar);

    // Filter riwayat (GET ?jenis=). DUMMY: penyaringan di view, backend pindah ke query.
    $filterJenis = array_key_exists((string) request('jenis'), $jenisKeluar) ? request('jenis') : '';
    $riwayatTampil = $filterJenis ? array_values(array_filter($riwayatStokKeluar, fn ($r) => $r['jenis'] === $filterJenis)) : $riwayatStokKeluar;

    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggalId = function (string $tgl) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($tgl);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->year;
    };

    // DUMMY: hari ini (controller: today() Asia/Jakarta)
    $hariIni = $hariIni ?? now()->format('Y-m-d');

    $kelasSegmen = fn (bool $aktif): string => 'inline-flex items-center justify-center px-3 py-1.5 rounded text-label-md whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark hover:bg-white');
    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $inputKecil = 'rounded border border-outline bg-white px-2 py-1 text-body-md text-on-surface text-right tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Stok Keluar — Sumber Hemart')
@section('active_nav', 'stok-keluar')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Stok Keluar</h1>
            <p class="text-body-md text-mint lg:text-on-surface-variant">Catat barang rusak, hilang, atau diretur ke supplier. Stok berkurang dan tercatat di kartu stok.</p>
        </div>
    </header>
@endsection

@section('content')
    {{-- Disimpan lewat StokService (lockForUpdate, tolak seluruhnya jika ada stok kurang, kartu_stok jenis = rusak|hilang|retur) --}}
    <form id="stok-keluar-form" method="POST" action="{{ route('owner.stok-keluar.store') }}" class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
        @csrf
        <input type="hidden" name="token_form" value="{{ $tokenForm ?? '' }}">

        <div class="xl:col-span-8 flex flex-col gap-4 min-w-0">
            {{-- Jenis, supplier, tanggal, alasan --}}
            <section aria-label="Jenis dan alasan stok keluar" class="bg-white rounded-md p-4 shadow-card flex flex-col gap-4">
                <fieldset class="flex flex-col gap-2">
                    <legend class="{{ $label }} pb-1">Jenis Stok Keluar <span class="text-danger">*</span></legend>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        @foreach ($jenisKeluar as $k => $j)
                            <label class="relative flex items-center sm:flex-col sm:items-start gap-3 sm:gap-1 rounded-md border-2 border-outline-variant p-3 cursor-pointer transition-colors duration-state-change hover:bg-mint has-[:checked]:border-primary has-[:checked]:bg-mint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                                <input type="radio" name="jenis" value="{{ $k }}" required @checked(old('jenis') ? old('jenis') === $k : $loop->first) class="input-jenis sr-only">
                                <span class="w-9 h-9 rounded-md bg-cream text-primary-dark flex items-center justify-center shrink-0" aria-hidden="true">
                                    <span class="material-symbols-outlined text-[20px]">{{ $j['ikon'] }}</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="text-label-lg text-on-surface">{{ $j['label'] }}</span>
                                    <span class="text-body-sm text-on-surface-variant">{{ $j['deskripsi'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- Supplier: hanya untuk retur (stok_keluar.pemasok_id) --}}
                    <div id="kotak-supplier" class="hidden sm:col-span-2 flex-col gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <label for="pemasok-id" class="{{ $label }}">Supplier Tujuan Retur <span class="text-danger">*</span></label>
                            <a href="{{ route('owner.supplier', ['tambah' => 1]) }}" class="text-label-md text-primary hover:underline">+ Supplier baru</a>
                        </div>
                        <select id="pemasok-id" name="pemasok_id" disabled class="{{ $input }}">
                            <option value="" @selected(! old('pemasok_id')) disabled>Pilih supplier</option>
                            @foreach ($pemasok as $p)
                                <option value="{{ $p['id'] }}" @selected((int) old('pemasok_id') === $p['id'])>{{ $p['nama'] }} — {{ $p['kontak'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="kotak-tanggal" class="sm:col-span-3 flex flex-col gap-1">
                        <label for="tanggal" class="{{ $label }}">Tanggal <span class="text-danger">*</span></label>
                        <input id="tanggal" type="date" name="tanggal" required value="{{ old('tanggal', $hariIni) }}" max="{{ $hariIni }}" class="{{ $input }} tabular-nums sm:max-w-56">
                    </div>

                    <div class="sm:col-span-3 flex flex-col gap-1">
                        <label for="alasan" class="{{ $label }}">Alasan <span class="text-danger">*</span></label>
                        <input id="alasan" type="text" name="alasan" required minlength="5" maxlength="255" value="{{ old('alasan') }}" placeholder="Contoh: kemasan sobek tertimpa barang di rak bawah" class="{{ $input }}">
                        <p class="text-body-sm text-on-surface-variant">Satu alasan untuk semua barang di catatan ini. Kalau alasannya berbeda, simpan sebagai catatan terpisah.</p>
                    </div>
                </div>
            </section>

            {{-- Scan / cari produk --}}
            <section aria-label="Pindai barcode atau cari produk" class="relative bg-cream border border-accent rounded-md p-4 shadow-card flex flex-col gap-1">
                <label for="cari-produk" class="text-label-lg text-primary-dark">Scan barcode atau cari produk</label>
                <div class="relative">
                    <span class="material-symbols-outlined text-[24px] text-primary absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">qr_code_scanner</span>
                    <input
                        id="cari-produk"
                        type="search"
                        autocomplete="off"
                        role="combobox"
                        aria-expanded="false"
                        aria-controls="hasil-cari"
                        aria-autocomplete="list"
                        placeholder="Arahkan scanner barcode atau ketik nama produk / SKU..."
                        class="w-full pl-12 pr-3 py-3 rounded border-2 border-primary bg-white text-body-lg text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary-dark focus:ring-2 focus:ring-primary"
                    >
                </div>
                <p id="cari-pesan" class="hidden text-body-sm text-danger" role="status"></p>

                <ul
                    id="hasil-cari"
                    role="listbox"
                    class="hidden absolute left-4 right-4 top-full -mt-2 z-20 max-h-72 overflow-y-auto bg-white rounded-md border border-outline-variant shadow-header divide-y divide-outline-variant"
                ></ul>
            </section>

            {{-- Daftar barang --}}
            <section aria-labelledby="daftar-barang-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
                <header class="px-4 py-3 border-b border-outline-variant flex items-center justify-between gap-3">
                    <h2 id="daftar-barang-title" class="font-display text-title-md text-primary-dark">Barang yang Keluar</h2>
                    <span id="label-jumlah-baris" class="text-body-sm text-on-surface-variant tabular-nums">0 baris produk</span>
                </header>

                {{-- Kepala kolom (desktop) --}}
                <div class="hidden md:grid grid-cols-[minmax(0,1fr)_5rem_6rem_6rem_2.5rem] gap-2 px-4 py-2 border-b border-outline-variant bg-mint" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">Produk</span>
                    <span class="text-label-md text-primary-dark text-right">Stok</span>
                    <span class="text-label-md text-primary-dark text-right">Keluar (pcs)</span>
                    <span class="text-label-md text-primary-dark text-right">Sisa</span>
                    <span class="text-label-md text-primary-dark text-right">Hapus</span>
                </div>

                <ul id="daftar-barang" class="divide-y divide-outline-variant"></ul>

                <div id="daftar-kosong" class="px-4 py-10 flex flex-col items-center gap-2 text-center">
                    <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">outbox</span>
                    <p class="text-body-md text-on-surface-variant">Belum ada barang. Scan barcode atau cari produk di atas.</p>
                </div>
            </section>
        </div>

        {{-- Ringkasan --}}
        <aside aria-label="Ringkasan stok keluar" class="xl:col-span-4 sticky bottom-16 lg:bottom-0 xl:bottom-auto xl:top-6 z-10 -mx-4 lg:mx-0 bg-white lg:rounded-md p-4 xl:p-6 shadow-nav xl:shadow-card border-t border-outline-variant lg:border xl:border-0 flex flex-col lg:flex-row lg:items-center xl:flex-col xl:items-stretch gap-3 lg:gap-6 xl:gap-4">
            <h2 class="hidden xl:block font-display text-title-md text-primary-dark border-b border-outline-variant pb-3">Ringkasan Stok Keluar</h2>

            <div class="flex flex-col gap-2 lg:flex-1 xl:flex-none xl:gap-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-body-md text-on-surface-variant">Jenis</span>
                    <span id="ringkasan-jenis" class="text-label-lg text-on-surface">Rusak</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-body-md text-on-surface-variant">Total Keluar</span>
                    <span id="ringkasan-item" class="text-label-lg text-primary-dark tabular-nums">0 pcs (0 produk)</span>
                </div>
                <div class="flex items-center justify-between gap-3 xl:border-t xl:border-outline-variant xl:pt-3">
                    <span id="label-nilai" class="text-label-lg text-primary-dark">Perkiraan Kerugian</span>
                    <span id="ringkasan-nilai" class="font-display text-headline-md text-danger tabular-nums">Rp 0</span>
                </div>
                <p id="ringkasan-tanpa-modal" class="hidden text-body-sm text-on-surface-variant"></p>
            </div>

            <button
                id="simpan-btn"
                type="submit"
                disabled
                class="w-full lg:w-auto xl:w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-primary"
            >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">save</span>
                Simpan Stok Keluar
            </button>
            <p id="pesan-simpan" class="hidden text-body-sm text-danger" role="alert"></p>
        </aside>
    </form>

    {{-- Riwayat stok keluar --}}
    <section aria-labelledby="riwayat-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
        <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
            <h2 id="riwayat-title" class="font-display text-title-md text-primary-dark">Riwayat Stok Keluar</h2>
            <nav aria-label="Filter jenis" class="flex max-w-full overflow-x-auto p-1 rounded-md bg-mint">
                <a href="{{ request()->fullUrlWithQuery(['jenis' => null]) }}" @if (!$filterJenis) aria-current="true" @endif class="{{ $kelasSegmen(!$filterJenis) }}">Semua</a>
                @foreach ($jenisKeluar as $k => $j)
                    <a href="{{ request()->fullUrlWithQuery(['jenis' => $k]) }}" @if ($filterJenis === $k) aria-current="true" @endif class="{{ $kelasSegmen($filterJenis === $k) }}">{{ $k === 'retur' ? 'Retur' : $j['label'] }}</a>
                @endforeach
            </nav>
        </header>

        @if (count($riwayatTampil) === 0)
            <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada stok keluar{{ $filterJenis ? ' untuk jenis ini' : '' }}.</p>
        @else
            <ul class="divide-y divide-outline-variant">
                @foreach ($riwayatTampil as $sk)
                    @php
                        $totalPcs = array_sum(array_column($sk['detail'], 'jumlah'));
                        $totalNilai = array_sum(array_map(fn ($d) => $d['jumlah'] * ($d['harga_beli'] ?? 0), $sk['detail']));
                        $j = $jenisKeluar[$sk['jenis']];
                    @endphp
                    <li>
                        <details class="group">
                            <summary class="list-none cursor-pointer px-4 py-3 hover:bg-mint/60 transition-colors duration-state-change grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[7rem_minmax(0,1fr)_6rem_8rem_1.5rem] gap-x-3 gap-y-1 items-center">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="text-body-sm text-on-surface-variant tabular-nums md:text-body-md md:text-on-surface">{{ $tanggalId($sk['tanggal']) }}</span>
                                    <span class="md:hidden"><x-owner.status-badge :variant="$j['badge']">{{ $j['label'] }}</x-owner.status-badge></span>
                                </span>
                                <span class="row-start-2 md:row-start-auto flex flex-col gap-0.5 min-w-0">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="hidden md:inline-flex"><x-owner.status-badge :variant="$j['badge']">{{ $j['label'] }}</x-owner.status-badge></span>
                                        <span class="text-body-md font-medium text-on-surface truncate">{{ $sk['pemasok_nama'] ?? count($sk['detail']) . ' produk' }}</span>
                                    </span>
                                    <span class="text-body-sm text-on-surface-variant truncate">{{ $sk['alasan'] }}</span>
                                </span>
                                <span class="hidden md:block text-body-md text-on-surface text-right tabular-nums">{{ $angka($totalPcs) }} pcs</span>
                                <span class="row-span-2 md:row-span-1 text-label-lg text-danger text-right tabular-nums">−{{ $rupiah($totalNilai) }}</span>
                                {{-- Visibilitas di wrapper: CSS Google Fonts mengalahkan `hidden` kalau ditaruh langsung di ikon --}}
                                <span class="hidden md:inline-flex" aria-hidden="true">
                                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant transition-transform duration-state-change group-open:rotate-180">expand_more</span>
                                </span>
                            </summary>

                            <div class="px-4 pb-3">
                                <div class="rounded-md bg-mint border border-outline-variant divide-y divide-outline-variant">
                                    @foreach ($sk['detail'] as $d)
                                        <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <span class="text-body-md text-on-surface truncate">{{ $d['nama'] }}</span>
                                                <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm whitespace-nowrap">{{ $d['ukuran'] }}</span>
                                            </span>
                                            <span class="text-body-sm text-on-surface-variant tabular-nums">
                                                −{{ $angka($d['jumlah']) }} pcs
                                                @if ($d['harga_beli'])
                                                    × {{ $rupiah($d['harga_beli']) }} = <span class="text-label-md text-danger">{{ $rupiah($d['jumlah'] * $d['harga_beli']) }}</span>
                                                @else
                                                    · <span class="italic">harga beli belum ada</span>
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="pt-2 text-body-sm text-on-surface-variant">Dicatat oleh {{ $sk['dibuat_oleh_nama'] }}{{ $sk['pemasok_nama'] ? ' · Retur ke ' . $sk['pemasok_nama'] : '' }}</p>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
        @isset($paginasiRiwayat)
            <x-owner.paginasi :paginator="$paginasiRiwayat" satuan="catatan" label="Navigasi riwayat stok keluar" />
        @endisset
    </section>

    {{-- Template baris barang (diisi lewat JS) --}}
    <template id="baris-template">
        <li class="baris-barang px-4 py-3 grid grid-cols-3 md:grid-cols-[minmax(0,1fr)_5rem_6rem_6rem_2.5rem] gap-2 items-center" data-varian-id="">
            <input type="hidden" class="baris-varian-id" name="detail[__I__][varian_id]" value="">
            <div class="col-span-3 md:col-span-1 flex items-start justify-between gap-2 min-w-0">
                <div class="flex flex-col gap-0.5 min-w-0">
                    <span class="flex flex-wrap items-center gap-1">
                        <span class="baris-nama text-body-md text-on-surface"></span>
                        <span class="baris-ukuran px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm whitespace-nowrap"></span>
                    </span>
                    <span class="baris-info font-mono text-mono-sm text-on-surface-variant"></span>
                </div>
                <button type="button" class="baris-hapus md:hidden p-1 rounded text-danger hover:bg-danger-container shrink-0" aria-label="Hapus baris">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                </button>
            </div>
            <div class="flex flex-col gap-1 md:block md:text-right">
                <span class="md:sr-only text-label-sm text-on-surface-variant">Stok</span>
                <span class="baris-stok text-body-md text-on-surface tabular-nums"></span>
            </div>
            <label class="flex flex-col gap-1 md:block">
                <span class="md:sr-only text-label-sm text-on-surface-variant">Keluar (pcs)</span>
                <input type="number" name="detail[__I__][jumlah]" min="1" step="1" required value="1" class="baris-jumlah w-full {{ $inputKecil }}">
            </label>
            <div class="flex flex-col gap-1 md:block md:text-right">
                <span class="md:sr-only text-label-sm text-on-surface-variant">Sisa</span>
                <span class="baris-sisa text-label-lg tabular-nums"></span>
            </div>
            <div class="hidden md:flex justify-end">
                <button type="button" class="baris-hapus p-1 rounded text-danger hover:bg-danger-container" aria-label="Hapus baris">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                </button>
            </div>
            <p class="baris-error hidden col-span-3 md:col-span-5 text-body-sm text-danger" role="alert"></p>
        </li>
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Pencarian varian lewat endpoint JSON (stok selalu terbaru). Jawaban lama diabaikan.
            const URL_CARI = @json(route('owner.varian.cari'));
            let nomorCari = 0, timerCari = null;
            async function cariServer(q) {
                const nomor = ++nomorCari;
                try {
                    const res = await fetch(URL_CARI + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error(res.status);
                    const data = await res.json();
                    return nomor === nomorCari ? data : null;
                } catch (err) {
                    return nomor === nomorCari ? [] : null;
                }
            }
            const JENIS = @json($labelJenis);

            const form = document.getElementById('stok-keluar-form');
            const cari = document.getElementById('cari-produk');
            const hasilCari = document.getElementById('hasil-cari');
            const cariPesan = document.getElementById('cari-pesan');
            const daftar = document.getElementById('daftar-barang');
            const kosong = document.getElementById('daftar-kosong');
            const tpl = document.getElementById('baris-template');
            const simpanBtn = document.getElementById('simpan-btn');
            const pesanSimpan = document.getElementById('pesan-simpan');
            const kotakSupplier = document.getElementById('kotak-supplier');
            const kotakTanggal = document.getElementById('kotak-tanggal');
            const pemasok = document.getElementById('pemasok-id');
            let nextIndex = 0;
            let hasilAktif = [];
            let adaPerubahan = false;
            let sedangSubmit = false;

            const rupiah = (n) => 'Rp ' + (n || 0).toLocaleString('id-ID');
            const fmt = (n) => (n || 0).toLocaleString('id-ID');

            // ---------- Jenis: retur → supplier wajib ----------
            function jenisAktif() {
                return form.querySelector('.input-jenis:checked')?.value || 'rusak';
            }

            function sinkronJenis() {
                const retur = jenisAktif() === 'retur';
                // Kotak supplier memakai class flex saat tampil → toggle hidden/flex berpasangan
                kotakSupplier.classList.toggle('hidden', !retur);
                kotakSupplier.classList.toggle('flex', retur);
                kotakTanggal.classList.toggle('sm:col-span-3', !retur);
                pemasok.disabled = !retur; // disabled = tidak ikut terkirim
                pemasok.required = retur;
                document.getElementById('ringkasan-jenis').textContent = JENIS[jenisAktif()];
                document.getElementById('label-nilai').textContent = retur ? 'Nilai Retur (harga beli)' : 'Perkiraan Kerugian';
            }

            form.querySelectorAll('.input-jenis').forEach((r) => r.addEventListener('change', function () {
                adaPerubahan = true;
                sinkronJenis();
            }));

            // ---------- Pencarian ----------
            function tutupHasil() {
                hasilCari.classList.add('hidden');
                cari.setAttribute('aria-expanded', 'false');
                hasilAktif = [];
            }

            function tampilkanHasil(list) {
                hasilAktif = list;
                hasilCari.innerHTML = '';
                if (!list.length) {
                    hasilCari.innerHTML = '<li class="px-3 py-3 text-body-md text-on-surface-variant">Produk tidak ditemukan.</li>';
                } else {
                    list.forEach((v, i) => {
                        const li = document.createElement('li');
                        li.setAttribute('role', 'option');
                        li.dataset.i = i;
                        li.className = 'px-3 py-2 flex items-center justify-between gap-3 ' + (v.stok > 0 ? 'cursor-pointer hover:bg-mint' : 'opacity-50 cursor-not-allowed');
                        li.innerHTML =
                            '<span class="flex flex-col min-w-0"><span class="text-body-md text-on-surface"></span>' +
                            '<span class="font-mono text-mono-sm text-on-surface-variant"></span></span>' +
                            '<span class="text-body-sm shrink-0 tabular-nums"></span>';
                        li.children[0].children[0].textContent = v.nama + ' ' + v.ukuran;
                        li.children[0].children[1].textContent = v.sku;
                        li.children[1].textContent = v.stok > 0 ? 'Stok ' + fmt(v.stok) : 'Stok habis';
                        li.children[1].classList.add(v.stok > 0 ? 'text-on-surface-variant' : 'text-danger');
                        hasilCari.appendChild(li);
                    });
                }
                hasilCari.classList.remove('hidden');
                cari.setAttribute('aria-expanded', 'true');
            }

            cari.addEventListener('input', function () {
                cariPesan.classList.add('hidden');
                clearTimeout(timerCari);
                const q = cari.value.trim();
                if (!q) return tutupHasil();
                timerCari = setTimeout(async function () {
                    const list = await cariServer(q);
                    if (list) tampilkanHasil(list);
                }, 200);
            });

            // Scanner USB mengetik kode lalu Enter → langsung tambahkan bila barcode/SKU cocok persis
            cari.addEventListener('keydown', async function (e) {
                if (e.key === 'Escape') return tutupHasil();
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const q = cari.value.trim();
                if (!q) return;
                clearTimeout(timerCari);
                const list = await cariServer(q);
                if (list === null) return;
                const persis = list.find((v) => v.persis);
                const pilihan = persis || (list.length === 1 ? list[0] : null);
                if (pilihan) {
                    tambahBarang(pilihan);
                } else {
                    if (list.length) tampilkanHasil(list);
                    tampilPesanCari(list.length ? 'Pilih produk dari daftar.' : 'Barcode atau produk "' + q + '" tidak ditemukan.');
                }
            });

            hasilCari.addEventListener('click', function (e) {
                const li = e.target.closest('[role="option"]');
                if (li) tambahBarang(hasilAktif[Number(li.dataset.i)]);
            });

            document.addEventListener('click', function (e) {
                if (!hasilCari.contains(e.target) && e.target !== cari) tutupHasil();
            });

            function tampilPesanCari(teks) {
                cariPesan.textContent = teks;
                cariPesan.classList.remove('hidden');
            }

            // ---------- Daftar barang ----------
            function tambahBarang(v) {
                if (v.stok <= 0) {
                    tampilPesanCari(v.nama + ' ' + v.ukuran + ' stoknya 0, tidak ada yang bisa dikeluarkan. Kalau fisiknya ada, cek lewat Opname.');
                    return;
                }
                tutupHasil();
                cari.value = '';
                adaPerubahan = true;

                // Varian yang sama tidak dibuat baris baru: jumlahnya ditambah 1 (selama tidak melebihi stok)
                const ada = daftar.querySelector('.baris-barang[data-varian-id="' + v.id + '"]');
                if (ada) {
                    const jml = ada.querySelector('.baris-jumlah');
                    jml.value = Math.min(v.stok, (Number(jml.value) || 0) + 1);
                    hitung();
                    ada.classList.add('bg-cream');
                    setTimeout(() => ada.classList.remove('bg-cream'), 600);
                    cari.focus();
                    return;
                }

                const i = nextIndex++;
                daftar.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__I__', i));
                const row = daftar.lastElementChild;
                row.dataset.varianId = v.id;
                row.dataset.stok = v.stok;
                row.dataset.hargaBeli = v.harga_beli ?? '';
                row.querySelector('.baris-varian-id').value = v.id;
                row.querySelector('.baris-nama').textContent = v.nama;
                row.querySelector('.baris-ukuran').textContent = v.ukuran;
                row.querySelector('.baris-info').textContent = v.sku;
                row.querySelector('.baris-stok').textContent = fmt(v.stok);
                row.querySelector('.baris-jumlah').max = v.stok;
                hitung();
                cari.focus();
            }

            daftar.addEventListener('input', hitung);

            daftar.addEventListener('click', function (e) {
                const btn = e.target.closest('.baris-hapus');
                if (btn) {
                    btn.closest('.baris-barang').remove();
                    hitung();
                }
            });

            // Hitung ulang total + cek jumlah tidak melebihi stok (server tetap wajib menolak stok minus)
            function hitung() {
                const rows = daftar.querySelectorAll('.baris-barang');
                let totalPcs = 0, totalNilai = 0, tanpaModal = 0, adaSalah = false;
                rows.forEach(function (row) {
                    const stok = Number(row.dataset.stok);
                    const jml = Math.max(0, Math.floor(Number(row.querySelector('.baris-jumlah').value) || 0));
                    const sisa = stok - jml;
                    const err = row.querySelector('.baris-error');
                    const sisaEl = row.querySelector('.baris-sisa');
                    sisaEl.textContent = fmt(sisa);
                    sisaEl.classList.toggle('text-danger', sisa < 0);
                    sisaEl.classList.toggle('text-primary-dark', sisa >= 0);

                    let salah = '';
                    if (jml < 1) salah = 'Jumlah minimal 1 pcs.';
                    else if (sisa < 0) salah = 'Melebihi stok (' + fmt(stok) + ' pcs). Kalau stok sistem salah, perbaiki lewat Opname dulu.';
                    err.textContent = salah;
                    err.classList.toggle('hidden', !salah);
                    row.querySelector('.baris-jumlah').classList.toggle('border-danger', !!salah);
                    if (salah) adaSalah = true;

                    totalPcs += jml;
                    if (row.dataset.hargaBeli) totalNilai += jml * Number(row.dataset.hargaBeli);
                    else if (jml > 0) tanpaModal++;
                });
                document.getElementById('ringkasan-item').textContent = fmt(totalPcs) + ' pcs (' + rows.length + ' produk)';
                document.getElementById('ringkasan-nilai').textContent = rupiah(totalNilai);
                const catatanModal = document.getElementById('ringkasan-tanpa-modal');
                catatanModal.textContent = tanpaModal + ' produk belum punya harga beli, tidak ikut dihitung.';
                catatanModal.classList.toggle('hidden', tanpaModal === 0);
                document.getElementById('label-jumlah-baris').textContent = rows.length + ' baris produk';
                kosong.classList.toggle('hidden', rows.length > 0);
                simpanBtn.disabled = rows.length === 0 || adaSalah;
            }

            // Enter di kolom jumlah jangan langsung submit
            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.matches('.baris-jumlah')) e.preventDefault();
            });

            form.addEventListener('submit', function (e) {
                const alasan = document.getElementById('alasan').value.trim();
                let salah = '';
                if (jenisAktif() === 'retur' && !pemasok.value) salah = 'Pilih supplier tujuan retur.';
                else if (alasan.length < 5) salah = 'Isi alasan minimal 5 karakter.';
                pesanSimpan.textContent = salah;
                pesanSimpan.classList.toggle('hidden', !salah);
                if (salah) {
                    e.preventDefault();
                    return;
                }

                const total = document.getElementById('ringkasan-item').textContent;
                if (!confirm('Kurangi stok ' + total + ' sebagai "' + JENIS[jenisAktif()] + '"? Stok langsung berkurang dan tidak bisa dibatalkan dari halaman ini.')) {
                    e.preventDefault();
                    return;
                }
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: penyimpanan stok keluar dibuat di MODE BACKEND.');
                    return;
                }
                sedangSubmit = true;
                simpanBtn.disabled = true; // cegah simpan ganda (stok berkurang dua kali)
            });

            document.getElementById('alasan').addEventListener('input', () => { adaPerubahan = true; });
            window.addEventListener('beforeunload', function (e) {
                if (adaPerubahan && !sedangSubmit && daftar.children.length) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            sinkronJenis();

            // Validasi/stok gagal → baris yang sudah dipilih dikembalikan dengan stok terbaru
            (@json($barisAwal ?? [])).forEach(function (v) {
                if (v.stok <= 0) return;
                tambahBarang(v);
                daftar.lastElementChild.querySelector('.baris-jumlah').value = v.jumlah;
            });

            hitung();
        });
    </script>
@endpush
