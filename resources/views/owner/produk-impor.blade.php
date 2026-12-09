@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: langkah wizard dibaca dari query (?langkah=unggah|pratinjau|hasil) hanya untuk demo tampilan.
    // Backend: unggah (GET) → POST file → simpan hasil parsing di session → pratinjau (GET) → POST impor → hasil (GET).
    $langkah = $langkah ?? request('langkah', 'unggah');
    if (! in_array($langkah, ['unggah', 'pratinjau', 'hasil'], true)) {
        $langkah = 'unggah';
    }
    $langkahAktif = ['unggah' => 1, 'pratinjau' => 2, 'hasil' => 3][$langkah];

    $daftarLangkah = [
        ['judul' => 'Unggah', 'keterangan' => $langkahAktif > 1 ? 'File CSV dipilih' : 'Pilih file CSV'],
        ['judul' => 'Pratinjau', 'keterangan' => 'Periksa data & galat'],
        ['judul' => 'Hasil', 'keterangan' => 'Ringkasan impor'],
    ];

    // Kolom CSV yang diharapkan. [Asumsi] — file produk final mitra belum dikirim (Hal terbuka #11).
    $kolomCsv = [
        ['nama' => 'nama_produk', 'wajib' => true, 'contoh' => 'Minyak Goreng Tropical'],
        ['nama' => 'merek', 'wajib' => false, 'contoh' => 'Tropical'],
        ['nama' => 'kategori', 'wajib' => true, 'contoh' => 'Sembako'],
        ['nama' => 'ukuran', 'wajib' => true, 'contoh' => '1000 ml'],
        ['nama' => 'sku', 'wajib' => true, 'contoh' => 'SH-SMB-0012'],
        ['nama' => 'satuan', 'wajib' => true, 'contoh' => 'eceran'],
        ['nama' => 'isi', 'wajib' => true, 'contoh' => '1'],
        ['nama' => 'harga', 'wajib' => true, 'contoh' => '18500'],
        ['nama' => 'barcode', 'wajib' => false, 'contoh' => '8992753101201'],
        ['nama' => 'berat_gram', 'wajib' => false, 'contoh' => '1020'],
        ['nama' => 'stok_minimum', 'wajib' => false, 'contoh' => '8'],
    ];

    // DUMMY: nanti diganti dari hasil parsing file (disimpan di session)
    $ringkasan = $ringkasan ?? [
        'nama_file' => 'katalog_sumber_hemart_des2026.csv',
        'total' => 2000,
        'valid' => 1984,
        'bermasalah' => 16,
    ];

    // DUMMY: 10 baris pertama file
    $pratinjau = $pratinjau ?? [
        ['baris' => 1, 'nama_produk' => 'Beras Pandan Wangi', 'ukuran' => '5 kg', 'sku' => 'SH-SMB-0001', 'satuan' => 'eceran', 'harga' => 74000, 'barcode' => '8991002100015', 'valid' => true],
        ['baris' => 2, 'nama_produk' => 'Minyak Goreng', 'ukuran' => '1000 ml', 'sku' => 'SH-SMB-0012', 'satuan' => 'eceran', 'harga' => 18500, 'barcode' => '8992753101201', 'valid' => true],
        ['baris' => 3, 'nama_produk' => 'Gula Pasir', 'ukuran' => '1 kg', 'sku' => 'SH-SMB-0005', 'satuan' => 'eceran', 'harga' => 17500, 'barcode' => '8991906101012', 'valid' => true],
        ['baris' => 4, 'nama_produk' => 'Sari Roti', 'ukuran' => '250 ml', 'sku' => 'SH-ROT-0104', 'satuan' => 'eceran', 'harga' => 6500, 'barcode' => '8992761110012', 'valid' => true],
        ['baris' => 5, 'nama_produk' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'sku' => 'SH-MIN-0041', 'satuan' => 'eceran', 'harga' => 4500, 'barcode' => '8996001300114', 'valid' => true],
        ['baris' => 6, 'nama_produk' => 'Mi Instan Goreng', 'ukuran' => '85 g', 'sku' => 'SH-MKN-0215', 'satuan' => 'eceran', 'harga' => 3100, 'barcode' => '8992388101015', 'valid' => true],
        ['baris' => 7, 'nama_produk' => 'Kopi Bubuk Kapal Api', 'ukuran' => '165 g', 'sku' => 'SH-MIN-0088', 'satuan' => 'rencengan', 'harga' => 15200, 'barcode' => '8991002101111', 'valid' => true],
        ['baris' => 8, 'nama_produk' => 'Susu UHT Full Cream', 'ukuran' => '1000 ml', 'sku' => 'SH-MIN-0062', 'satuan' => 'eceran', 'harga' => 19800, 'barcode' => '8998009010200', 'valid' => true],
        ['baris' => 9, 'nama_produk' => 'Sabun Cuci Piring', 'ukuran' => '750 ml', 'sku' => 'SH-RMH-0033', 'satuan' => 'eceran', 'harga' => 14000, 'barcode' => '8999999036423', 'valid' => true],
        ['baris' => 10, 'nama_produk' => 'Kecap Manis Bango', 'ukuran' => '550 ml', 'sku' => 'SH-SMB-0049', 'satuan' => 'eceran', 'harga' => 23500, 'barcode' => '8999999051211', 'valid' => true],
    ];

    // DUMMY: baris yang gagal validasi
    $bermasalah = $bermasalah ?? [
        ['baris' => 47, 'nama_produk' => 'Susu Kental Manis', 'ukuran' => '370 g', 'sku' => 'SH-MIN-0109', 'alasan' => 'Barcode duplikat'],
        ['baris' => 112, 'nama_produk' => 'Tepung Terigu Segitiga', 'ukuran' => '1 kg', 'sku' => 'SH-SMB-0074', 'alasan' => 'Harga kosong'],
        ['baris' => 389, 'nama_produk' => 'Saus Sambal ABC', 'ukuran' => null, 'sku' => 'SH-SMB-0192', 'alasan' => 'Ukuran belum diisi'],
        ['baris' => 504, 'nama_produk' => 'Air Mineral Aqua', 'ukuran' => '600 ml', 'sku' => 'AQUA 600', 'alasan' => 'Format SKU tidak sesuai'],
        ['baris' => 1203, 'nama_produk' => 'Deterjen Cair', 'ukuran' => '700 ml', 'sku' => 'SH-RMH-0118', 'alasan' => 'Barcode duplikat'],
    ];

    // DUMMY: hasil setelah impor dijalankan
    $hasil = $hasil ?? [
        'nama_file' => $ringkasan['nama_file'],
        'berhasil' => 1984,
        'dilewati' => 16,
        'produk_baru' => 1312,
        'varian_baru' => 1984,
    ];

    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $namaLengkap = fn (array $r): string => trim($r['nama_produk'] . ' ' . ($r['ukuran'] ?? ''));
    $urlLangkah = fn (string $l): string => route('owner.produk.impor', ['langkah' => $l]);
@endphp

@section('title', 'Impor Produk dari CSV — Sumber Hemart')
@section('active_nav', 'produk')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none lg:max-w-6xl lg:w-full lg:mx-auto">
        <div class="flex flex-col gap-1">
            <a href="{{ route('owner.produk') }}" class="inline-flex items-center gap-1 w-fit text-label-md text-mint lg:text-primary-dark hover:underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                Kembali ke Kelola Produk
            </a>
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Impor Produk dari CSV</h1>
        </div>
    </header>
@endsection

@section('content')
    <div class="flex flex-col gap-4 w-full lg:max-w-6xl lg:mx-auto">
        <x-owner.stepper :langkah="$daftarLangkah" :aktif="$langkahAktif" label="Tahapan impor CSV" />

        {{-- ================= LANGKAH 1: UNGGAH ================= --}}
        @if ($langkah === 'unggah')
            {{-- TODO backend: method POST ke route('owner.produk.impor.pratinjau'); file diparsing & divalidasi di server --}}
            <form id="csv-upload-form" method="POST" action="#" enctype="multipart/form-data" class="flex flex-col gap-4">
                @csrf

                <section aria-labelledby="unggah-title" class="bg-white rounded-md p-4 sm:p-6 shadow-card flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <h2 id="unggah-title" class="font-display text-title-md text-primary-dark">Pilih File CSV</h2>
                        <p class="text-body-sm text-on-surface-variant">Satu baris = satu satuan jual. Baris dengan SKU yang sama digabung menjadi satu varian.</p>
                    </div>

                    <label
                        id="csv-dropzone"
                        for="file-csv"
                        class="min-h-40 rounded-md border-2 border-dashed border-outline bg-mint p-6 flex flex-col items-center justify-center gap-1 text-center cursor-pointer hover:bg-cream hover:border-accent transition-colors duration-state-change focus-within:ring-2 focus-within:ring-primary"
                    >
                        <span class="material-symbols-outlined text-[32px] text-primary" aria-hidden="true">upload_file</span>
                        <span id="csv-nama" class="text-label-lg text-primary-dark break-all">Klik atau seret file CSV ke sini</span>
                        <span id="csv-info" class="text-body-sm text-on-surface-variant">Format .csv (UTF-8), maks. 5 MB</span>
                        <input id="file-csv" type="file" name="file_csv" accept=".csv,text/csv" required class="sr-only">
                    </label>
                    <p id="csv-error" class="hidden text-body-sm text-danger" role="alert"></p>
                </section>

                <section aria-labelledby="format-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
                    <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-col gap-0.5">
                            <h2 id="format-title" class="font-display text-title-md text-primary-dark">Format Kolom</h2>
                            <p class="text-body-sm text-on-surface-variant">Baris pertama file harus berisi nama kolom di bawah ini.</p>
                        </div>
                        {{-- TODO backend: route unduh template CSV --}}
                        <a href="#" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-white border border-primary text-primary text-label-md hover:bg-cream transition-colors duration-state-change">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                            Unduh Template
                        </a>
                    </header>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 divide-y divide-outline-variant sm:divide-y-0 px-4 py-2">
                        @foreach ($kolomCsv as $kolom)
                            <li class="flex items-center justify-between gap-2 py-2 sm:border-b sm:border-outline-variant">
                                <span class="flex items-center gap-2 min-w-0">
                                    <code class="font-mono text-mono-sm text-primary-dark">{{ $kolom['nama'] }}</code>
                                    @if ($kolom['wajib'])
                                        <x-owner.status-badge variant="cream" size="sm">Wajib</x-owner.status-badge>
                                    @endif
                                </span>
                                <span class="text-body-sm text-on-surface-variant truncate">{{ $kolom['contoh'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <footer class="sticky bottom-16 lg:bottom-0 z-10 -mx-4 lg:mx-0 bg-white border-t border-outline-variant lg:border lg:rounded-md px-4 py-3 shadow-nav">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('owner.produk') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-white text-on-surface border border-outline text-label-lg hover:bg-mint transition-colors duration-state-change">Batal</a>
                        <button id="csv-lanjut" type="submit" disabled class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-primary">
                            Lanjut ke Pratinjau
                        </button>
                    </div>
                </footer>
            </form>
        @endif

        {{-- ================= LANGKAH 2: PRATINJAU ================= --}}
        @if ($langkah === 'pratinjau')
            {{-- Ringkasan validasi --}}
            <section aria-label="Ringkasan validasi CSV" class="bg-cream border border-accent rounded-md p-4 shadow-card flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-full bg-accent text-on-accent flex items-center justify-center shrink-0" aria-hidden="true">
                        <span class="material-symbols-outlined text-[22px]">description</span>
                    </span>
                    <div class="flex flex-col gap-0.5 min-w-0">
                        <p class="font-display text-title-md text-primary-dark tabular-nums">
                            {{ $angka($ringkasan['valid']) }} baris valid, {{ $angka($ringkasan['bermasalah']) }} baris bermasalah
                        </p>
                        <p class="text-body-sm text-on-surface-variant break-all">
                            Sumber: {{ $ringkasan['nama_file'] }} • Baris bermasalah tidak akan diimpor
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <x-owner.status-badge variant="primary" size="md">{{ $angka($ringkasan['valid']) }} Valid</x-owner.status-badge>
                    @if ($ringkasan['bermasalah'] > 0)
                        <x-owner.status-badge variant="accent" size="md">{{ $angka($ringkasan['bermasalah']) }} Bermasalah</x-owner.status-badge>
                    @endif
                </div>
            </section>

            {{-- Pratinjau 10 baris pertama --}}
            <section aria-labelledby="pratinjau-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
                <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                    <h2 id="pratinjau-title" class="font-display text-title-md text-primary-dark">Pratinjau Data ({{ count($pratinjau) }} Baris Pertama)</h2>
                    <span class="text-body-sm text-on-surface-variant tabular-nums">Menampilkan baris 1–{{ count($pratinjau) }} dari {{ $angka($ringkasan['total']) }}</span>
                </header>

                {{-- Tabel (Desktop) --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant bg-mint">
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Baris</th>
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Produk</th>
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">SKU</th>
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Satuan</th>
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark text-right">Harga</th>
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Barcode</th>
                                <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($pratinjau as $r)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-mono-sm text-on-surface-variant tabular-nums">{{ $angka($r['baris']) }}</td>
                                    <td class="px-3 py-2 text-body-md text-on-surface">{{ $namaLengkap($r) }}</td>
                                    <td class="px-3 py-2 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $r['sku'] }}</td>
                                    <td class="px-3 py-2 text-body-sm text-on-surface">{{ ucfirst($r['satuan']) }}</td>
                                    <td class="px-3 py-2 text-right text-body-md text-primary-dark tabular-nums whitespace-nowrap">{{ $rupiah($r['harga']) }}</td>
                                    <td class="px-3 py-2 font-mono text-mono-sm text-on-surface-variant whitespace-nowrap">{{ $r['barcode'] ?: '—' }}</td>
                                    <td class="px-3 py-2">
                                        <x-owner.status-badge :variant="$r['valid'] ? 'primary' : 'accent'" size="sm">{{ $r['valid'] ? 'Valid' : 'Bermasalah' }}</x-owner.status-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu (Mobile) --}}
                <ul class="md:hidden divide-y divide-outline-variant">
                    @foreach ($pratinjau as $r)
                        <li class="px-4 py-3 flex flex-col gap-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-body-md font-medium text-on-surface">{{ $namaLengkap($r) }}</span>
                                <x-owner.status-badge :variant="$r['valid'] ? 'primary' : 'accent'" size="sm">{{ $r['valid'] ? 'Valid' : 'Bermasalah' }}</x-owner.status-badge>
                            </div>
                            <span class="font-mono text-mono-sm text-on-surface-variant">Baris {{ $angka($r['baris']) }} · {{ $r['sku'] }}</span>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-body-sm text-on-surface">{{ ucfirst($r['satuan']) }} · <span class="text-primary-dark font-semibold tabular-nums">{{ $rupiah($r['harga']) }}</span></span>
                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $r['barcode'] ?: '—' }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Baris bermasalah --}}
            @if (count($bermasalah) > 0)
                <section aria-labelledby="bermasalah-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden border border-accent">
                    <header class="px-4 py-3 border-b border-accent bg-cream flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px] text-on-accent" aria-hidden="true">warning</span>
                            <h2 id="bermasalah-title" class="font-display text-title-md text-primary-dark">Baris Bermasalah</h2>
                        </div>
                        <span class="text-body-sm text-primary-dark tabular-nums">Menampilkan {{ count($bermasalah) }} dari {{ $angka($ringkasan['bermasalah']) }} baris</span>
                    </header>

                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-outline-variant bg-cream">
                                    <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Baris</th>
                                    <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Produk</th>
                                    <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">SKU</th>
                                    <th scope="col" class="px-3 py-2 text-label-md text-primary-dark">Alasan Kesalahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant bg-cream">
                                @foreach ($bermasalah as $r)
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-mono-sm text-primary-dark tabular-nums">{{ $angka($r['baris']) }}</td>
                                        <td class="px-3 py-2 text-body-md text-primary-dark">{{ $namaLengkap($r) }}</td>
                                        <td class="px-3 py-2 font-mono text-mono-sm text-primary-dark whitespace-nowrap">{{ $r['sku'] }}</td>
                                        <td class="px-3 py-2"><x-owner.status-badge variant="accent" size="sm">{{ $r['alasan'] }}</x-owner.status-badge></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <ul class="md:hidden divide-y divide-outline-variant bg-cream">
                        @foreach ($bermasalah as $r)
                            <li class="px-4 py-3 flex flex-col gap-1">
                                <span class="text-body-md font-medium text-primary-dark">{{ $namaLengkap($r) }}</span>
                                <span class="font-mono text-mono-sm text-primary-dark">Baris {{ $angka($r['baris']) }} · {{ $r['sku'] }}</span>
                                <span><x-owner.status-badge variant="accent" size="sm">{{ $r['alasan'] }}</x-owner.status-badge></span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- TODO backend: method POST ke route('owner.produk.impor.simpan'); impor hanya baris valid dari session --}}
            <form id="csv-impor-form" method="POST" action="#" class="sticky bottom-16 lg:bottom-0 z-10 -mx-4 lg:mx-0">
                @csrf
                <footer class="bg-white border-t border-outline-variant lg:border lg:rounded-md px-4 py-3 shadow-nav">
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ $urlLangkah('unggah') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-white text-on-surface border border-outline text-label-lg hover:bg-mint transition-colors duration-state-change">Kembali</a>
                        <button
                            type="submit"
                            @disabled($ringkasan['valid'] === 0)
                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            Impor {{ $angka($ringkasan['valid']) }} Baris
                        </button>
                    </div>
                </footer>
            </form>
        @endif

        {{-- ================= LANGKAH 3: HASIL ================= --}}
        @if ($langkah === 'hasil')
            <section aria-labelledby="hasil-title" class="bg-white rounded-md p-6 shadow-card flex flex-col items-center gap-4 text-center">
                <span class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[32px]">task_alt</span>
                </span>
                <div class="flex flex-col gap-1">
                    <h2 id="hasil-title" class="font-display text-headline-md text-primary-dark tabular-nums">{{ $angka($hasil['berhasil']) }} baris berhasil diimpor</h2>
                    <p class="text-body-sm text-on-surface-variant break-all">Dari file {{ $hasil['nama_file'] }}</p>
                </div>

                <dl class="w-full max-w-xl grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-md bg-mint p-3 flex flex-col gap-1">
                        <dt class="text-label-md text-on-surface-variant">Produk baru</dt>
                        <dd class="font-display text-headline-md text-primary-dark tabular-nums">{{ $angka($hasil['produk_baru']) }}</dd>
                    </div>
                    <div class="rounded-md bg-mint p-3 flex flex-col gap-1">
                        <dt class="text-label-md text-on-surface-variant">Varian baru</dt>
                        <dd class="font-display text-headline-md text-primary-dark tabular-nums">{{ $angka($hasil['varian_baru']) }}</dd>
                    </div>
                    <div class="rounded-md bg-cream p-3 flex flex-col gap-1">
                        <dt class="text-label-md text-on-surface-variant">Baris dilewati</dt>
                        <dd class="font-display text-headline-md text-primary-dark tabular-nums">{{ $angka($hasil['dilewati']) }}</dd>
                    </div>
                </dl>

                @if ($hasil['dilewati'] > 0)
                    <p class="text-body-sm text-on-surface-variant max-w-xl">
                        Baris yang dilewati tidak tersimpan. Perbaiki di file lalu impor ulang, atau tambahkan lewat halaman Tambah Produk.
                    </p>
                @endif

                <p class="text-body-sm text-on-surface-variant max-w-xl">
                    Stok produk hasil impor dimulai dari 0. Isi stok lewat menu Barang Masuk atau Stock Opname.
                </p>

                <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <a href="{{ $urlLangkah('unggah') }}" class="inline-flex items-center justify-center px-6 py-2 rounded bg-white text-primary border border-primary text-label-lg hover:bg-cream transition-colors duration-state-change">Impor File Lain</a>
                    <a href="{{ route('owner.produk') }}" class="inline-flex items-center justify-center px-6 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Lihat Kelola Produk</a>
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ---------- Langkah 1: pilih file ----------
            const uploadForm = document.getElementById('csv-upload-form');
            if (uploadForm) {
                const input = document.getElementById('file-csv');
                const dropzone = document.getElementById('csv-dropzone');
                const nama = document.getElementById('csv-nama');
                const info = document.getElementById('csv-info');
                const error = document.getElementById('csv-error');
                const lanjut = document.getElementById('csv-lanjut');
                const MAKS = 5 * 1024 * 1024;

                function pilihFile(file) {
                    error.classList.add('hidden');
                    const isCsv = file && /\.csv$/i.test(file.name);
                    if (!file || !isCsv || file.size > MAKS) {
                        if (file) {
                            error.textContent = 'File harus berformat .csv dan maksimal 5 MB.';
                            error.classList.remove('hidden');
                        }
                        input.value = '';
                        nama.textContent = 'Klik atau seret file CSV ke sini';
                        info.textContent = 'Format .csv (UTF-8), maks. 5 MB';
                        lanjut.disabled = true;
                        return;
                    }
                    nama.textContent = file.name;
                    info.textContent = (file.size / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' KB · klik untuk ganti file';
                    lanjut.disabled = false;
                }

                input.addEventListener('change', function () { pilihFile(input.files[0]); });

                ['dragenter', 'dragover'].forEach(function (ev) {
                    dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.add('bg-cream', 'border-accent'); });
                });
                ['dragleave', 'drop'].forEach(function (ev) {
                    dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.remove('bg-cream', 'border-accent'); });
                });
                dropzone.addEventListener('drop', function (e) {
                    const file = e.dataTransfer.files[0];
                    if (file) {
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        input.files = dt.files;
                    }
                    pilihFile(file);
                });

                // Sementara (belum ada backend): lompat ke tampilan pratinjau dummy
                uploadForm.addEventListener('submit', function (e) {
                    if (uploadForm.getAttribute('action') === '#') {
                        e.preventDefault();
                        window.location.href = @json($urlLangkah('pratinjau'));
                    }
                });
            }

            // ---------- Langkah 2: konfirmasi impor ----------
            const imporForm = document.getElementById('csv-impor-form');
            if (imporForm) {
                imporForm.addEventListener('submit', function (e) {
                    const btn = imporForm.querySelector('button[type="submit"]');
                    if (imporForm.getAttribute('action') === '#') {
                        e.preventDefault();
                        window.location.href = @json($urlLangkah('hasil'));
                        return;
                    }
                    // Cegah klik ganda yang bisa mengimpor dua kali
                    btn.disabled = true;
                    btn.textContent = 'Mengimpor...';
                });
            }
        });
    </script>
@endpush
