@extends('layouts.kasir')

{{--
    Riwayat Hari Ini — kasir (E9 bagian kasir, E6 cetak ulang struk). Hanya transaksi HARI INI yang sudah selesai/dibatalkan.
    Kasir hanya melihat dan mencetak ulang; pembatalan transaksi hanya oleh owner (halaman owner/transaksi).
    Tidak ada layar Stitch: dirakit dari pola owner/transaksi (kartu ringkasan + filter segmen + daftar).
--}}

@php
    // DUMMY: nanti diganti dari controller
    $hariIni = $hariIni ?? '2026-12-09';
    $namaKasir = $namaKasir ?? 'Rina Nuraeni';

    // DUMMY: Penjualan hari ini (status selesai/dibatalkan) + detail + pembayaran + pelanggan + kasir
    $transaksi = $transaksi ?? [
        ['id' => 1053, 'no_faktur' => 'SH-20261209-0053', 'created_at' => '2026-12-09 14:32:10', 'kanal' => 'kasir', 'status' => 'selesai', 'kasir_nama' => 'Rina Nuraeni', 'pelanggan_nama' => 'Siti Aminah', 'metode' => 'tunai', 'subtotal' => 102500, 'ongkir' => 0, 'potongan_poin' => 8000, 'total' => 94500, 'alasan_batal' => null,
            'detail' => [
                ['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 37000],
                ['nama_barang' => 'Mi Instan Goreng 85 g', 'nama_satuan' => 'Renceng isi 10', 'jumlah' => 1, 'subtotal' => 33000],
                ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'subtotal' => 17500],
                ['nama_barang' => 'Teh Botol Sosro 350 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 3, 'subtotal' => 15000],
            ]],
        ['id' => 1052, 'no_faktur' => 'SH-20261209-0052', 'created_at' => '2026-12-09 13:58:00', 'kanal' => 'kasir', 'status' => 'selesai', 'kasir_nama' => 'Rina Nuraeni', 'pelanggan_nama' => null, 'metode' => 'qris', 'subtotal' => 76000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 76000, 'alasan_batal' => null,
            'detail' => [['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'Karung', 'jumlah' => 1, 'subtotal' => 76000]]],
        ['id' => 1051, 'no_faktur' => 'SH-20261209-0051', 'created_at' => '2026-12-09 12:40:00', 'kanal' => 'kasir', 'status' => 'dibatalkan', 'kasir_nama' => 'Rina Nuraeni', 'pelanggan_nama' => null, 'metode' => 'tunai', 'subtotal' => 14000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 14000, 'alasan_batal' => 'Salah input barang, diulang di SH-20261209-0052',
            'detail' => [['nama_barang' => 'Sabun Cuci Piring 750 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'subtotal' => 14000]]],
        ['id' => 1044, 'no_faktur' => 'SH-20261209-0044', 'created_at' => '2026-12-09 09:12:00', 'kanal' => 'kasir', 'status' => 'selesai', 'kasir_nama' => 'Rina Nuraeni', 'pelanggan_nama' => null, 'metode' => 'transfer', 'subtotal' => 216000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 216000, 'alasan_batal' => null,
            'detail' => [['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Dus isi 12', 'jumlah' => 1, 'subtotal' => 216000]]],
        ['id' => 1042, 'no_faktur' => 'SH-20261209-0042', 'created_at' => '2026-12-09 08:48:00', 'kanal' => 'online', 'status' => 'selesai', 'kasir_nama' => 'Rina Nuraeni', 'pelanggan_nama' => 'Dewi Kartika', 'metode' => 'cod', 'subtotal' => 37000, 'ongkir' => 10000, 'potongan_poin' => 0, 'total' => 47000, 'alasan_batal' => null,
            'detail' => [['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 37000]]],
        ['id' => 1040, 'no_faktur' => 'SH-20261209-0040', 'created_at' => '2026-12-09 07:35:00', 'kanal' => 'kasir', 'status' => 'selesai', 'kasir_nama' => 'Rina Nuraeni', 'pelanggan_nama' => null, 'metode' => 'tunai', 'subtotal' => 52500, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 52500, 'alasan_batal' => null,
            'detail' => [
                ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'subtotal' => 35000],
                ['nama_barang' => 'Mi Instan Goreng 85 g', 'nama_satuan' => 'Pcs', 'jumlah' => 5, 'subtotal' => 17500],
            ]],
    ];

    // DUMMY: mutasi_poin jenis 'tarik' hari ini (uang tunai keluar dari laci)
    $tunaiTukarPoin = $tunaiTukarPoin ?? 16000;

    // ---------- Filter (?kanal=) ----------
    $kanalFilter = in_array(request('kanal'), ['kasir', 'online'], true) ? request('kanal') : '';
    // DUMMY: penyaringan di view. Backend: whereDate(created_at, today()), whereIn(status, [selesai, dibatalkan]), filter kanal
    $daftar = array_values(array_filter($transaksi, fn ($t) => $kanalFilter === '' || $t['kanal'] === $kanalFilter || ($kanalFilter === 'online' && $t['kanal'] === 'manual')));

    // ---------- Ringkasan (hanya transaksi selesai; yang dibatalkan tidak dihitung) ----------
    $selesai = array_filter($transaksi, fn ($t) => $t['status'] === 'selesai');
    $perMetode = ['tunai' => 0, 'qris' => 0, 'transfer' => 0, 'cod' => 0];
    foreach ($selesai as $t) {
        $perMetode[$t['metode']] += $t['total'];
    }
    $ringkasan = [
        'omzet' => array_sum(array_column($selesai, 'total')),
        'jumlah' => count($selesai),
        'batal' => count($transaksi) - count($selesai),
    ];
    // Perkiraan uang tunai di laci (tanpa modal awal): tunai kasir + COD yang disetor pengantar − tukar poin tunai
    $perkiraanLaci = $perMetode['tunai'] + $perMetode['cod'] - $tunaiTukarPoin;

    $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $tgl = \Illuminate\Support\Carbon::parse($hariIni);
    $teksHariIni = $namaHari[$tgl->dayOfWeek] . ', ' . $tgl->day . ' ' . $namaBulan[$tgl->month - 1] . ' ' . $tgl->year;

    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $jam = fn (string $t): string => \Illuminate\Support\Carbon::parse($t)->format('H.i');
    $labelMetode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'cod' => 'COD'];
    $labelKanal = ['kasir' => 'Kasir', 'online' => 'Online', 'manual' => 'Manual'];
    $kelasSegmen = fn (bool $aktif): string => 'inline-flex items-center justify-center px-3 py-1.5 rounded text-label-md whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark hover:bg-white');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Riwayat Hari Ini — Kasir Sumber Hemart')
@section('active_nav', 'riwayat')

@section('content')
    <div class="flex-1 p-4 lg:p-6 flex flex-col gap-4">
        <header class="flex flex-wrap items-end justify-between gap-2">
            <div class="flex flex-col">
                <h1 class="font-display text-headline-lg text-primary-dark">Riwayat Hari Ini</h1>
                <p class="text-body-sm text-on-surface-variant">{{ $teksHariIni }} · {{ $namaKasir }}</p>
            </div>
            <p class="inline-flex items-center gap-1 text-body-sm text-on-surface-variant">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">info</span>
                Pembatalan transaksi hanya oleh owner.
            </p>
        </header>

        {{-- ================= Ringkasan ================= --}}
        <section aria-label="Ringkasan hari ini" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <x-owner.summary-card class="col-span-2 lg:col-span-1" title="Total Penjualan" :value="$rupiah($ringkasan['omzet'])" icon="payments" />
            <x-owner.summary-card title="Transaksi Selesai" :value="$ringkasan['jumlah']" icon="task_alt" />
            <x-owner.summary-card title="Dibatalkan Owner" :value="$ringkasan['batal']" icon="block" icon-color="text-danger" />
            <x-owner.summary-card class="col-span-2 lg:col-span-1" title="Perkiraan Tunai di Laci" :value="$rupiah($perkiraanLaci)" icon="point_of_sale" icon-color="text-accent" />
        </section>

        <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_20rem] gap-4 items-start">
            {{-- ================= Daftar transaksi ================= --}}
            <section aria-labelledby="judul-daftar" class="bg-white rounded-md shadow-card flex flex-col min-w-0">
                <header class="p-4 flex flex-col sm:flex-row sm:items-center gap-3 border-b border-outline-variant">
                    <h2 id="judul-daftar" class="sr-only">Daftar transaksi</h2>
                    <nav aria-label="Kanal" class="flex p-1 rounded-md bg-mint self-start">
                        @foreach (['' => 'Semua', 'kasir' => 'Kasir', 'online' => 'Online'] as $k => $teks)
                            <a href="{{ request()->fullUrlWithQuery(['kanal' => $k ?: null]) }}" @if ($kanalFilter === $k) aria-current="true" @endif class="{{ $kelasSegmen($kanalFilter === $k) }}">{{ $teks }}</a>
                        @endforeach
                    </nav>
                    <label class="relative flex-1">
                        <span class="sr-only">Cari nomor faktur atau nama member</span>
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-on-surface-variant" aria-hidden="true">search</span>
                        <input type="search" id="cari-transaksi" autocomplete="off" placeholder="Cari no. faktur / member" class="{{ $input }} pl-10">
                    </label>
                </header>

                @if (count($daftar) === 0)
                    <p class="px-4 py-10 text-center text-body-md text-on-surface-variant">Belum ada transaksi {{ $kanalFilter ? strtolower($labelKanal[$kanalFilter]) . ' ' : '' }}hari ini.</p>
                @else
                    <ul id="daftar-transaksi" class="divide-y divide-outline-variant">
                        @foreach ($daftar as $t)
                            @php $batal = $t['status'] === 'dibatalkan'; @endphp
                            <li class="baris-transaksi" data-cari="{{ strtolower($t['no_faktur'] . ' ' . ($t['pelanggan_nama'] ?? '')) }}">
                                <details class="group">
                                    <summary class="list-none cursor-pointer px-4 py-3 flex items-center gap-3 hover:bg-mint/50 transition-colors duration-state-change">
                                        <span class="w-10 sm:w-12 shrink-0 text-label-lg text-on-surface tabular-nums">{{ $jam($t['created_at']) }}</span>
                                        <span class="flex-1 min-w-0 flex flex-col">
                                            <span class="font-mono text-mono-sm {{ $batal ? 'text-on-surface-variant line-through' : 'text-on-surface' }}">{{ $t['no_faktur'] }}</span>
                                            <span class="text-body-sm text-on-surface-variant truncate">
                                                {{ $labelKanal[$t['kanal']] }} · {{ $labelMetode[$t['metode']] }} · {{ count($t['detail']) }} barang{{ $t['pelanggan_nama'] ? ' · ' . $t['pelanggan_nama'] : '' }}
                                            </span>
                                            @if ($batal)
                                                <span class="pt-1"><x-owner.status-badge variant="danger">Dibatalkan Owner</x-owner.status-badge></span>
                                            @endif
                                        </span>
                                        <span class="text-title-md tabular-nums shrink-0 {{ $batal ? 'text-on-surface-variant line-through' : 'text-primary-dark' }}">{{ $rupiah($t['total']) }}</span>
                                        <span class="material-symbols-outlined shrink-0 text-[20px] text-on-surface-variant transition-transform duration-state-change group-open:rotate-180" aria-hidden="true">expand_more</span>
                                    </summary>
                                    <div class="px-4 pb-4 sm:pl-19 flex flex-col gap-3">
                                        <ul class="rounded-md bg-mint/60 px-3 py-2 flex flex-col gap-1.5 text-body-md">
                                            @foreach ($t['detail'] as $d)
                                                <li class="flex justify-between gap-3">
                                                    <span class="min-w-0">{{ $d['nama_barang'] }} <span class="text-on-surface-variant">· {{ $d['jumlah'] }} {{ $d['nama_satuan'] }}</span></span>
                                                    <span class="tabular-nums shrink-0">{{ $rupiah($d['subtotal']) }}</span>
                                                </li>
                                            @endforeach
                                            @if ($t['ongkir'] > 0)
                                                <li class="flex justify-between gap-3 text-on-surface-variant"><span>Ongkir</span><span class="tabular-nums">{{ $rupiah($t['ongkir']) }}</span></li>
                                            @endif
                                            @if ($t['potongan_poin'] > 0)
                                                <li class="flex justify-between gap-3 text-on-surface-variant"><span>Potongan poin</span><span class="tabular-nums">−{{ $rupiah($t['potongan_poin']) }}</span></li>
                                            @endif
                                        </ul>
                                        @if ($batal)
                                            <p class="rounded-md bg-danger-container px-3 py-2 text-body-sm text-danger"><strong>Alasan:</strong> {{ $t['alasan_batal'] }}</p>
                                        @endif
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-body-sm text-on-surface-variant">Kasir: {{ $t['kasir_nama'] }}</span>
                                            <a href="{{ route('kasir.struk', $t['id']) }}?cetak=1" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline text-label-md text-primary-dark hover:bg-cream transition-colors duration-state-change">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                                                Cetak Ulang Struk
                                            </a>
                                        </div>
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                    <p id="cari-kosong" class="hidden px-4 py-8 text-center text-body-md text-on-surface-variant">Tidak ada transaksi yang cocok.</p>
                @endif
            </section>

            {{-- ================= Rincian per metode ================= --}}
            <aside aria-labelledby="judul-metode" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                <h2 id="judul-metode" class="text-title-md text-primary-dark">Per Metode Bayar</h2>
                <dl class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1.5 text-body-md">
                    @foreach ($perMetode as $m => $nilai)
                        <dt class="text-on-surface-variant">{{ $labelMetode[$m] }}</dt>
                        <dd class="text-right tabular-nums">{{ $rupiah($nilai) }}</dd>
                    @endforeach
                    <dt class="border-t border-outline-variant pt-1.5 text-label-lg text-primary-dark">Total</dt>
                    <dd class="border-t border-outline-variant pt-1.5 text-right text-label-lg text-primary-dark tabular-nums">{{ $rupiah($ringkasan['omzet']) }}</dd>
                </dl>

                <h3 class="pt-2 text-label-lg text-primary-dark">Perkiraan tunai di laci</h3>
                <dl class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1.5 text-body-md">
                    <dt class="text-on-surface-variant">Penjualan tunai</dt>
                    <dd class="text-right tabular-nums">{{ $rupiah($perMetode['tunai']) }}</dd>
                    <dt class="text-on-surface-variant">COD diterima</dt>
                    <dd class="text-right tabular-nums">{{ $rupiah($perMetode['cod']) }}</dd>
                    <dt class="text-on-surface-variant">Tukar poin tunai</dt>
                    <dd class="text-right tabular-nums text-danger">−{{ $rupiah($tunaiTukarPoin) }}</dd>
                    <dt class="border-t border-outline-variant pt-1.5 text-label-lg text-primary-dark">Perkiraan</dt>
                    <dd class="border-t border-outline-variant pt-1.5 text-right text-label-lg text-primary-dark tabular-nums">{{ $rupiah($perkiraanLaci) }}</dd>
                </dl>
                <p class="text-body-sm text-on-surface-variant">Belum termasuk modal awal laci. QRIS dan transfer masuk ke rekening toko, bukan laci.</p>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cari = document.getElementById('cari-transaksi');
            const baris = document.querySelectorAll('.baris-transaksi');
            if (!cari || !baris.length) return;
            // Saring di klien: data hari ini kecil (puluhan–ratusan baris). Backend tidak perlu endpoint cari.
            cari.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                let ada = 0;
                baris.forEach((li) => {
                    const cocok = !q || li.dataset.cari.includes(q);
                    li.hidden = !cocok;
                    ada += cocok ? 1 : 0;
                });
                document.getElementById('cari-kosong').classList.toggle('hidden', ada > 0);
            });
        });
    </script>
@endpush
