@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller (Pemasok::orderBy('nama')->get())
    $pemasok = $pemasok ?? [
        ['id' => 1, 'nama' => 'PT Sumber Makmur Abadi', 'kontak' => 'Pak Hendra Wijaya', 'no_hp' => '0812-2345-6789'],
        ['id' => 2, 'nama' => 'CV Jaya Pangan Subang', 'kontak' => 'Bu Dewi Lestari', 'no_hp' => '0813-9876-5432'],
        ['id' => 3, 'nama' => 'Distributor Sembako Pantura', 'kontak' => 'Pak Agus Santoso', 'no_hp' => '0852-1122-3344'],
    ];

    // DUMMY: daftar varian untuk pencarian/scan. Backend sebaiknya pakai endpoint pencarian (JSON) karena ±2.000 produk.
    // harga_beli = harga beli terakhir per satuan terkecil (B7), dipakai sebagai nilai awal.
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

    // DUMMY: riwayat barang masuk terbaru (barang_masuk join pemasok, pengguna, barang_masuk_detail, varian, produk)
    $riwayatBarangMasuk = $riwayatBarangMasuk ?? [
        [
            'id' => 12, 'tanggal' => '2026-12-07', 'pemasok_nama' => 'PT Sumber Makmur Abadi', 'dibuat_oleh_nama' => 'Kak Prasetya', 'catatan' => 'Faktur SMA-0912',
            'detail' => [
                ['nama' => 'Minyak Goreng', 'ukuran' => '1000 ml', 'jumlah' => 40, 'harga_beli' => 16200],
                ['nama' => 'Gula Pasir', 'ukuran' => '1 kg', 'jumlah' => 30, 'harga_beli' => 15500],
            ],
        ],
        [
            'id' => 11, 'tanggal' => '2026-12-05', 'pemasok_nama' => 'CV Jaya Pangan Subang', 'dibuat_oleh_nama' => 'Kak Prasetya', 'catatan' => null,
            'detail' => [
                ['nama' => 'Mi Instan Goreng', 'ukuran' => '85 g', 'jumlah' => 200, 'harga_beli' => 2600],
                ['nama' => 'Teh Botol Sosro', 'ukuran' => '350 ml', 'jumlah' => 48, 'harga_beli' => 3700],
                ['nama' => 'Kopi Bubuk Kapal Api', 'ukuran' => '165 g', 'jumlah' => 20, 'harga_beli' => 13800],
            ],
        ],
        [
            'id' => 10, 'tanggal' => '2026-12-01', 'pemasok_nama' => 'Distributor Sembako Pantura', 'dibuat_oleh_nama' => 'Kak Prasetya', 'catatan' => 'Stok awal',
            'detail' => [
                ['nama' => 'Beras Pandan Wangi', 'ukuran' => '5 kg', 'jumlah' => 25, 'harga_beli' => 68000],
            ],
        ],
    ];

    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $tanggalId = fn (string $tgl): string => \Illuminate\Support\Carbon::parse($tgl)->locale('id')->translatedFormat('j M Y');

    $hariIni = now()->format('Y-m-d');
    $pemasokAwal = $pemasok[0] ?? null;

    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $inputKecil = 'rounded border border-outline bg-white px-2 py-1 text-body-md text-on-surface text-right tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Barang Masuk — Sumber Hemart')
@section('active_nav', 'barang-masuk')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Barang Masuk</h1>
            <p class="text-body-md text-mint lg:text-on-surface-variant">Catat penerimaan stok dari supplier untuk memperbarui persediaan dan harga beli.</p>
        </div>
    </header>
@endsection

@section('content')
    {{-- Disimpan lewat StokService (lockForUpdate, kartu_stok jenis "masuk", perbarui varian.harga_beli) --}}
    <form id="barang-masuk-form" method="POST" action="{{ route('owner.barang-masuk.store') }}" class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
        @csrf
        <input type="hidden" name="token_form" value="{{ $tokenForm ?? '' }}">

        <div class="xl:col-span-8 flex flex-col gap-4 min-w-0">
            {{-- Supplier & tanggal --}}
            <section aria-label="Informasi supplier dan tanggal" class="bg-white rounded-md p-4 shadow-card grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2 flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-2">
                        <label for="pemasok-id" class="{{ $label }}">Supplier <span class="text-danger">*</span></label>
                        <a href="{{ route('owner.supplier', ['tambah' => 1]) }}" class="text-label-md text-primary hover:underline">+ Supplier baru</a>
                    </div>
                    <select id="pemasok-id" name="pemasok_id" required class="{{ $input }}">
                        @foreach ($pemasok as $p)
                            <option value="{{ $p['id'] }}" data-kontak="{{ $p['kontak'] }}" data-no-hp="{{ $p['no_hp'] }}" @selected(old('pemasok_id') ? (int) old('pemasok_id') === $p['id'] : $loop->first)>{{ $p['nama'] }} — {{ $p['kontak'] }}</option>
                        @endforeach
                    </select>
                    <p id="pemasok-kontak" class="text-body-sm text-on-surface-variant pt-0.5">
                        @if ($pemasokAwal)
                            Kontak: {{ $pemasokAwal['kontak'] }}{{ $pemasokAwal['no_hp'] ? ' • ' . $pemasokAwal['no_hp'] : '' }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="tanggal" class="{{ $label }}">Tanggal Masuk <span class="text-danger">*</span></label>
                    <input id="tanggal" type="date" name="tanggal" required value="{{ old('tanggal', $hariIni) }}" max="{{ $hariIni }}" class="{{ $input }} tabular-nums">
                </div>

                <div class="sm:col-span-3 flex flex-col gap-1">
                    <label for="catatan" class="{{ $label }}">Catatan (Opsional)</label>
                    <input id="catatan" type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}" placeholder="Contoh: No. faktur SMA-0912" class="{{ $input }}">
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
                    <h2 id="daftar-barang-title" class="font-display text-title-md text-primary-dark">Daftar Barang</h2>
                    <span id="label-jumlah-baris" class="text-body-sm text-on-surface-variant tabular-nums">0 baris produk</span>
                </header>

                {{-- Kepala kolom (desktop) --}}
                <div class="hidden md:grid grid-cols-[minmax(0,1fr)_5rem_8rem_8rem_2.5rem] gap-2 px-4 py-2 border-b border-outline-variant bg-mint" aria-hidden="true">
                    <span class="text-label-md text-primary-dark">Produk</span>
                    <span class="text-label-md text-primary-dark text-right">Jumlah (pcs)</span>
                    <span class="text-label-md text-primary-dark text-right">Harga Beli (Rp)</span>
                    <span class="text-label-md text-primary-dark text-right">Subtotal</span>
                    <span class="text-label-md text-primary-dark text-right">Hapus</span>
                </div>

                <ul id="daftar-barang" class="divide-y divide-outline-variant"></ul>

                <div id="daftar-kosong" class="px-4 py-10 flex flex-col items-center gap-2 text-center">
                    <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">inventory_2</span>
                    <p class="text-body-md text-on-surface-variant">Belum ada barang. Scan barcode atau cari produk di atas.</p>
                </div>
            </section>
        </div>

        {{-- Ringkasan --}}
        <aside aria-label="Ringkasan barang masuk" class="xl:col-span-4 sticky bottom-16 lg:bottom-0 xl:bottom-auto xl:top-6 z-10 -mx-4 lg:mx-0 bg-white lg:rounded-md p-4 xl:p-6 shadow-nav xl:shadow-card border-t border-outline-variant lg:border xl:border-0 flex flex-col lg:flex-row lg:items-center xl:flex-col xl:items-stretch gap-3 lg:gap-6 xl:gap-4">
            <h2 class="hidden xl:block font-display text-title-md text-primary-dark border-b border-outline-variant pb-3">Ringkasan Barang Masuk</h2>

            <div class="flex flex-col gap-2 lg:flex-1 xl:flex-none xl:gap-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-body-md text-on-surface-variant">Total Item</span>
                    <span id="ringkasan-item" class="text-label-lg text-primary-dark tabular-nums">0 pcs (0 produk)</span>
                </div>
                <div class="flex items-center justify-between gap-3 xl:border-t xl:border-outline-variant xl:pt-3">
                    <span class="text-label-lg text-primary-dark">Total Nilai</span>
                    <span id="ringkasan-nilai" class="font-display text-headline-md text-primary-dark tabular-nums">Rp 0</span>
                </div>
            </div>

            <button
                id="simpan-btn"
                type="submit"
                disabled
                class="w-full lg:w-auto xl:w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg transition-colors duration-state-change ease-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-primary"
            >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">save</span>
                Simpan Barang Masuk
            </button>
        </aside>
    </form>

    {{-- Riwayat barang masuk --}}
    <section aria-labelledby="riwayat-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
        <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
            <h2 id="riwayat-title" class="font-display text-title-md text-primary-dark">Riwayat Barang Masuk</h2>
            <span class="text-body-sm text-on-surface-variant">{{ count($riwayatBarangMasuk) }} transaksi terakhir</span>
        </header>

        @if (count($riwayatBarangMasuk) === 0)
            <p class="px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada barang masuk.</p>
        @else
            <ul class="divide-y divide-outline-variant">
                @foreach ($riwayatBarangMasuk as $bm)
                    @php
                        $totalPcs = array_sum(array_column($bm['detail'], 'jumlah'));
                        $totalNilai = array_sum(array_map(fn ($d) => $d['jumlah'] * $d['harga_beli'], $bm['detail']));
                    @endphp
                    <li>
                        <details class="group">
                            <summary class="list-none cursor-pointer px-4 py-3 hover:bg-mint/60 transition-colors duration-state-change grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[7rem_minmax(0,1fr)_8rem_9rem_1.5rem] gap-x-3 gap-y-1 items-center">
                                <span class="text-body-sm text-on-surface-variant tabular-nums md:text-body-md md:text-on-surface">{{ $tanggalId($bm['tanggal']) }}</span>
                                <span class="row-start-2 md:row-start-auto flex flex-col min-w-0">
                                    <span class="text-body-md font-medium text-on-surface truncate">{{ $bm['pemasok_nama'] }}</span>
                                    <span class="text-body-sm text-on-surface-variant truncate">
                                        {{ count($bm['detail']) }} produk{{ $bm['catatan'] ? ' • ' . $bm['catatan'] : '' }}
                                    </span>
                                </span>
                                <span class="hidden md:block text-body-md text-on-surface text-right tabular-nums">{{ $angka($totalPcs) }} pcs</span>
                                <span class="row-span-2 md:row-span-1 text-label-lg text-primary-dark text-right tabular-nums">{{ $rupiah($totalNilai) }}</span>
                                {{-- Visibilitas di wrapper: CSS Google Fonts (display:inline-block, tanpa layer) mengalahkan `hidden` kalau ditaruh langsung di ikon --}}
                                <span class="hidden md:inline-flex" aria-hidden="true">
                                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant transition-transform duration-state-change group-open:rotate-180">expand_more</span>
                                </span>
                            </summary>

                            <div class="px-4 pb-3">
                                <div class="rounded-md bg-mint border border-outline-variant divide-y divide-outline-variant">
                                    @foreach ($bm['detail'] as $d)
                                        <div class="px-3 py-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <span class="text-body-md text-on-surface truncate">{{ $d['nama'] }}</span>
                                                <span class="px-2 py-0.5 rounded bg-cream text-primary-dark text-label-sm whitespace-nowrap">{{ $d['ukuran'] }}</span>
                                            </span>
                                            <span class="text-body-sm text-on-surface-variant tabular-nums">
                                                {{ $angka($d['jumlah']) }} × {{ $rupiah($d['harga_beli']) }} =
                                                <span class="text-label-md text-primary-dark">{{ $rupiah($d['jumlah'] * $d['harga_beli']) }}</span>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                                <p class="pt-2 text-body-sm text-on-surface-variant">Dicatat oleh {{ $bm['dibuat_oleh_nama'] }}</p>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Template baris barang (diisi lewat JS) --}}
    <template id="baris-template">
        <li class="baris-barang px-4 py-3 grid grid-cols-2 md:grid-cols-[minmax(0,1fr)_5rem_8rem_8rem_2.5rem] gap-2 items-center" data-varian-id="">
            <input type="hidden" class="baris-varian-id" name="detail[__I__][varian_id]" value="">
            <div class="col-span-2 md:col-span-1 flex items-start justify-between gap-2 min-w-0">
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
            <label class="flex flex-col gap-1 md:block">
                <span class="md:sr-only text-label-sm text-on-surface-variant">Jumlah (pcs)</span>
                <input type="number" name="detail[__I__][jumlah]" min="1" step="1" required value="1" class="baris-jumlah w-full {{ $inputKecil }}">
            </label>
            <label class="flex flex-col gap-1 md:block">
                <span class="md:sr-only text-label-sm text-on-surface-variant">Harga beli / pcs (Rp)</span>
                {{-- Catatan backend: nilai berformat "16.200"; buang titik sebelum validasi integer --}}
                <input type="text" name="detail[__I__][harga_beli]" inputmode="numeric" required placeholder="0" class="baris-harga input-rupiah w-full {{ $inputKecil }}">
            </label>
            <div class="col-span-2 md:col-span-1 flex items-center justify-between md:justify-end gap-2">
                <span class="md:hidden text-body-sm text-on-surface-variant">Subtotal</span>
                <span class="baris-subtotal text-label-lg text-primary-dark tabular-nums">Rp 0</span>
            </div>
            <div class="hidden md:flex justify-end">
                <button type="button" class="baris-hapus p-1 rounded text-danger hover:bg-danger-container" aria-label="Hapus baris">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                </button>
            </div>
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

            const form = document.getElementById('barang-masuk-form');
            const pemasokSelect = document.getElementById('pemasok-id');
            const pemasokKontak = document.getElementById('pemasok-kontak');
            const cari = document.getElementById('cari-produk');
            const hasilCari = document.getElementById('hasil-cari');
            const cariPesan = document.getElementById('cari-pesan');
            const daftar = document.getElementById('daftar-barang');
            const kosong = document.getElementById('daftar-kosong');
            const tpl = document.getElementById('baris-template');
            const simpanBtn = document.getElementById('simpan-btn');
            let nextIndex = 0;
            let hasilAktif = [];

            const rupiah = (n) => 'Rp ' + (n || 0).toLocaleString('id-ID');
            const angka = (s) => Number(String(s).replace(/\D/g, '')) || 0;

            // ---------- Supplier ----------
            pemasokSelect.addEventListener('change', function () {
                const opt = pemasokSelect.selectedOptions[0];
                const noHp = opt.dataset.noHp;
                pemasokKontak.textContent = 'Kontak: ' + opt.dataset.kontak + (noHp ? ' • ' + noHp : '');
            });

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
                        li.className = 'px-3 py-2 cursor-pointer hover:bg-mint flex items-center justify-between gap-3';
                        li.innerHTML =
                            '<span class="flex flex-col min-w-0"><span class="text-body-md text-on-surface"></span>' +
                            '<span class="font-mono text-mono-sm text-on-surface-variant"></span></span>' +
                            '<span class="text-body-sm text-on-surface-variant shrink-0 tabular-nums"></span>';
                        li.children[0].children[0].textContent = v.nama + ' ' + v.ukuran;
                        li.children[0].children[1].textContent = v.sku;
                        li.children[1].textContent = 'Stok ' + v.stok.toLocaleString('id-ID');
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

            // Scanner USB mengetik kode lalu menekan Enter → langsung tambahkan bila barcode/SKU cocok persis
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
                if (!pilihan && list.length) tampilkanHasil(list);
                if (pilihan) {
                    tambahBarang(pilihan);
                } else {
                    cariPesan.textContent = list.length ? 'Pilih produk dari daftar.' : 'Barcode atau produk "' + q + '" tidak ditemukan.';
                    cariPesan.classList.remove('hidden');
                }
            });

            hasilCari.addEventListener('click', function (e) {
                const li = e.target.closest('[role="option"]');
                if (li) tambahBarang(hasilAktif[Number(li.dataset.i)]);
            });

            document.addEventListener('click', function (e) {
                if (!hasilCari.contains(e.target) && e.target !== cari) tutupHasil();
            });

            // ---------- Daftar barang ----------
            function tambahBarang(v) {
                tutupHasil();
                cari.value = '';

                // Varian yang sama tidak dibuat baris baru: jumlahnya ditambah 1
                const ada = daftar.querySelector('.baris-barang[data-varian-id="' + v.id + '"]');
                if (ada) {
                    const jml = ada.querySelector('.baris-jumlah');
                    jml.value = (Number(jml.value) || 0) + 1;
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
                row.querySelector('.baris-varian-id').value = v.id;
                row.querySelector('.baris-nama').textContent = v.nama;
                row.querySelector('.baris-ukuran').textContent = v.ukuran;
                row.querySelector('.baris-info').textContent = v.sku + ' · stok ' + v.stok.toLocaleString('id-ID');
                if (v.harga_beli) row.querySelector('.baris-harga').value = v.harga_beli.toLocaleString('id-ID');
                hitung();
                cari.focus();
            }

            daftar.addEventListener('input', function (e) {
                if (e.target.classList.contains('input-rupiah')) {
                    const d = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    e.target.value = d ? Number(d).toLocaleString('id-ID') : '';
                }
                hitung();
            });

            daftar.addEventListener('click', function (e) {
                const btn = e.target.closest('.baris-hapus');
                if (btn) {
                    btn.closest('.baris-barang').remove();
                    hitung();
                }
            });

            function hitung() {
                const rows = daftar.querySelectorAll('.baris-barang');
                let totalPcs = 0, totalNilai = 0;
                rows.forEach(function (row) {
                    const jml = Math.max(0, Math.floor(Number(row.querySelector('.baris-jumlah').value) || 0));
                    const harga = angka(row.querySelector('.baris-harga').value);
                    row.querySelector('.baris-subtotal').textContent = rupiah(jml * harga);
                    totalPcs += jml;
                    totalNilai += jml * harga;
                });
                document.getElementById('ringkasan-item').textContent = totalPcs.toLocaleString('id-ID') + ' pcs (' + rows.length + ' produk)';
                document.getElementById('ringkasan-nilai').textContent = rupiah(totalNilai);
                document.getElementById('label-jumlah-baris').textContent = rows.length + ' baris produk';
                kosong.classList.toggle('hidden', rows.length > 0);
                simpanBtn.disabled = rows.length === 0;
            }

            // Enter di kolom jumlah/harga jangan langsung submit
            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.matches('.baris-jumlah, .baris-harga')) e.preventDefault();
            });

            form.addEventListener('submit', function (e) {
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: penyimpanan barang masuk dibuat di MODE BACKEND.');
                    return;
                }
                simpanBtn.disabled = true; // cegah simpan ganda (stok bertambah dua kali)
            });

            // Validasi gagal → baris yang sudah dipilih dikembalikan
            (@json($barisAwal ?? [])).forEach(function (v) {
                tambahBarang(v);
                const row = daftar.lastElementChild;
                row.querySelector('.baris-jumlah').value = v.jumlah;
                if (v.harga_isi !== null) row.querySelector('.baris-harga').value = v.harga_isi.toLocaleString('id-ID');
            });

            hitung();
        });
    </script>
@endpush
