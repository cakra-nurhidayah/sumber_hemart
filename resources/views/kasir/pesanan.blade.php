@extends('layouts.kasir')

{{--
    Pesanan Online — kasir (F7, G4, H1, I1–I5). Tidak ada layar Stitch (generate gagal 9 Des); isi mengikuti
    docs/prompt-stitch-kasir.md. Daftar + detail: lg+ dua kolom, di bawah lg detail tampil layar penuh (?detail=).
    Detail satu kolom memanjang (gambar Cakra, 17 Des): alamat → daftar barang → pengantar → total harga. Di lg+ sidebar diam,
    daftar dan detail di-scroll sendiri-sendiri, tombol aksi menempel di bawah.
    Pembayaran QRIS dicek kasir di tab Cek Pembayaran (17 Des, sebelumnya owner): lihat bukti → Uang Sudah Masuk / Tolak.
    Status hanya maju berurutan: menunggu_pembayaran → baru → disiapkan → diantar / siap_diambil → selesai; cabang dibatalkan.
--}}

@php
    // Dari PesananKasirController@index: $hariIni, $tarifPerKm, $pengantar (nama dari Pengaturan), $tabAktif, $hitungTab,
    // $pesanan (tab aktif, sudah diurutkan), $dipilih (?detail=, null kalau bukan pesanan online), $bisaBatalLunas (owner),
    // $cekBayar (bukti terakhir + siapa yang menerima pembayaran, untuk $dipilih), $waTagihan (tautan WA berisi total, hanya pesanan manual yang belum dibayar)

    // ---------- Tab status ----------
    $tab = [
        'cek' => ['label' => 'Cek Pembayaran'],
        'baru' => ['label' => 'Baru'],
        'disiapkan' => ['label' => 'Disiapkan'],
        'jalan' => ['label' => 'Diantar / Siap Diambil'],
        'menunggu' => ['label' => 'Menunggu Bayar'],
        'selesai' => ['label' => 'Selesai Hari Ini'],
    ];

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
@section('pesanan_baru', $hitungTab['baru'] + $hitungTab['cek'])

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
                <span class="flex items-center gap-2">
                    <a href="{{ request()->fullUrl() }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline bg-white text-label-md text-primary-dark hover:bg-cream transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                        Muat ulang
                    </a>
                    {{-- F8: pesanan dari WA/telepon --}}
                    <a href="{{ route('kasir.pesanan.tambah') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-primary text-white text-label-md hover:bg-primary-dark transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                        Catat Pesanan
                    </a>
                </span>
            </header>

            @if ($errors->any())
                <p class="rounded-md bg-danger-container text-on-danger-container px-3 py-2 text-body-md" role="alert">{{ $errors->first() }}</p>
            @elseif (session('status'))
                <p class="rounded-md bg-mint text-primary-dark px-3 py-2 text-body-md" role="status">{{ session('status') }}</p>
            @endif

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
                            <span class="min-w-5 h-5 px-1 rounded-full inline-flex items-center justify-center tabular-nums text-label-sm {{ $aktif ? 'bg-white/25' : (in_array($k, ['cek', 'baru'], true) ? 'bg-accent text-on-accent' : 'bg-mint text-primary-dark') }}">{{ $hitungTab[$k] }}</span>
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
                                            <x-owner.status-badge variant="mint">Antar{{ $p['jarak_km'] !== null ? ' · ' . $jarak($p['jarak_km']) : '' }}</x-owner.status-badge>
                                        @else
                                            <x-owner.status-badge variant="mint">Ambil di toko</x-owner.status-badge>
                                        @endif
                                        <x-owner.status-badge :variant="$p['pembayaran']['status'] === 'lunas' ? 'primary' : 'cream'">{{ $labelBayar($p) }}</x-owner.status-badge>
                                        @if ($p['kanal'] === 'manual')
                                            <x-owner.status-badge variant="cream">WA/Telepon</x-owner.status-badge>
                                        @endif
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
                    $perluCek = $p['status'] === 'menunggu_pembayaran' && $p['pembayaran']['status'] === 'menunggu_verifikasi';
                    $berjalan = !in_array($p['status'], ['selesai', 'dibatalkan'], true);
                    // Langkah timeline sesuai jenis pesanan
                    $langkah = array_values(array_filter([
                        $cod ? null : 'menunggu_pembayaran', 'baru', 'disiapkan', $antar ? 'diantar' : 'siap_diambil', 'selesai',
                    ]));
                    $waktuStatus = collect($p['riwayat_status'])->reverse()->keyBy('ke_status'); // catatan pertama = saat masuk status itu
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
                        {{-- Di HP/tablet kolom daftar tersembunyi, jadi pesannya ditampilkan di sini --}}
                        @if ($errors->any())
                            <p class="lg:hidden rounded-md bg-danger-container text-on-danger-container px-3 py-2 text-body-md" role="alert">{{ $errors->first() }}</p>
                        @elseif (session('status'))
                            <p class="lg:hidden rounded-md bg-white border border-primary text-primary-dark px-3 py-2 text-body-md" role="status">{{ session('status') }}</p>
                        @endif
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

                    {{-- Cek pembayaran QRIS: hanya tampil selama buktinya belum diperiksa --}}
                    @if ($perluCek)
                        <section aria-labelledby="judul-cek" class="bg-white rounded-md shadow-card border-2 border-accent p-4 flex flex-col gap-3">
                            <header class="flex flex-wrap items-center justify-between gap-2">
                                <h3 id="judul-cek" class="text-title-md text-primary-dark">Cek Pembayaran {{ $labelMetode[$p['pembayaran']['metode']] }}</h3>
                                @if ($cekBayar['dikirim_pada'])
                                    <span class="text-body-sm text-on-surface-variant tabular-nums">Bukti dikirim {{ $jam($cekBayar['dikirim_pada']) }}</span>
                                @endif
                            </header>
                            <div class="flex flex-col sm:flex-row gap-4">
                                @if ($cekBayar['url'])
                                    <a href="{{ $cekBayar['url'] }}" target="_blank" rel="noopener" class="sm:w-48 shrink-0 flex flex-col items-center gap-1 text-label-md text-primary hover:underline">
                                        <img src="{{ $cekBayar['url'] }}" alt="Bukti bayar {{ $p['no_faktur'] }}" class="w-full h-56 object-contain rounded-md border border-outline-variant bg-mint">
                                        Buka ukuran penuh
                                    </a>
                                @else
                                    <p class="sm:w-48 shrink-0 rounded-md bg-danger-container text-on-danger-container px-3 py-6 text-center text-body-sm">File bukti bayar tidak ditemukan. Cek uang masuknya, atau tolak supaya dikirim ulang.</p>
                                @endif
                                <div class="order-first sm:order-none flex flex-col gap-2">
                                    <p class="flex flex-col">
                                        <span class="text-body-sm text-on-surface-variant">Uang yang harus masuk</span>
                                        <strong class="font-display text-headline-lg text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</strong>
                                    </p>
                                    <p class="text-body-md text-on-surface">Cek di aplikasi atau notifikasi QRIS toko: uangnya sudah masuk dan jumlahnya sama. Jangan hanya melihat foto, karena foto bisa diedit.</p>
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- 1. Alamat --}}
                    <section aria-labelledby="judul-kirim" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                        <h3 id="judul-kirim" class="text-title-md text-primary-dark">{{ $antar ? 'Alamat Pengantaran' : 'Ambil di Toko' }}</h3>
                        @if ($antar)
                            <p class="flex items-start gap-2 text-body-md text-on-surface">
                                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">location_on</span>
                                <span>{{ $p['alamat_antar'] }}<br><span class="text-body-sm text-on-surface-variant">{{ $p['jarak_km'] !== null ? $jarak($p['jarak_km']) . ' (garis lurus dari toko)' : 'Tanpa pin lokasi' }}</span></span>
                            </p>
                        @else
                            <p class="text-body-md text-on-surface-variant">Pelanggan mengambil sendiri pesanannya di toko.</p>
                        @endif
                        @if ($p['catatan'])
                            <p class="rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface"><span class="text-label-md text-primary-dark">Catatan pelanggan:</span> {{ $p['catatan'] }}</p>
                        @endif
                    </section>

                    {{-- 2. Daftar barang (I4), bisa dicetak --}}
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
                                <li class="flex items-center gap-3 px-4 py-3">
                                    <span class="flex-1 min-w-0 flex flex-col">
                                        {{-- Ukuran ditebalkan (I4) --}}
                                        <span class="text-body-lg text-on-surface">{{ preg_replace('/\s(\S+\s\S+)$/', '', $d['nama_barang']) }} <strong class="text-primary-dark">{{ preg_match('/\s(\S+\s\S+)$/', $d['nama_barang'], $m) ? $m[1] : '' }}</strong></span>
                                        <span class="text-body-sm text-on-surface-variant">{{ $d['nama_satuan'] }}</span>
                                    </span>
                                    <span class="font-display text-headline-md text-primary-dark tabular-nums shrink-0">× {{ $d['jumlah'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    {{-- 3. Pengantar (I3). Isian di sini milik #form-status di bawah (atribut form) --}}
                    @if ($antar && ($berjalan || $p['nama_pengantar']))
                        <section aria-labelledby="judul-pengantar" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-2">
                            <h3 id="judul-pengantar" class="text-title-md text-primary-dark"><label for="pilih-pengantar">Pengantar</label></h3>
                            @if ($p['nama_pengantar'])
                                <p class="flex items-center gap-2 text-body-lg text-on-surface">
                                    <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">two_wheeler</span>
                                    {{ $p['nama_pengantar'] }}
                                </p>
                            @elseif ($p['status'] !== 'disiapkan')
                                <p class="text-body-md text-on-surface-variant">Dipilih setelah pesanan mulai disiapkan.</p>
                            @elseif (count($pengantar))
                                <select name="nama_pengantar" id="pilih-pengantar" form="form-status" required class="{{ $input }}">
                                    <option value="">Pilih pengantar</option>
                                    @foreach ($pengantar as $nama)
                                        <option value="{{ $nama }}" @selected(old('nama_pengantar') === $nama || count($pengantar) === 1)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="nama_pengantar" id="pilih-pengantar" form="form-status" required maxlength="100" autocomplete="off" placeholder="Nama pengantar" value="{{ old('nama_pengantar') }}" class="{{ $input }}">
                                <p class="text-body-sm text-on-surface-variant">Supaya tinggal pilih, owner bisa mengisi daftar pengantar di Pengaturan.</p>
                            @endif
                        </section>
                    @endif

                    {{-- 4. Total harga. Ongkir (G4) bisa diubah manual; nilai ini jadi final --}}
                    <section aria-labelledby="judul-bayar" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-2 text-body-md">
                        <header class="flex flex-wrap items-center justify-between gap-2 pb-1">
                            <h3 id="judul-bayar" class="text-title-md text-primary-dark">Total Harga</h3>
                            <x-owner.status-badge :variant="$lunas ? 'primary' : 'cream'" size="md">{{ $labelBayar($p) }}</x-owner.status-badge>
                        </header>
                        <p class="flex justify-between"><span class="text-on-surface-variant">Subtotal</span><span class="tabular-nums">{{ $rupiah($p['subtotal']) }}</span></p>
                        @if ($antar)
                            <p class="flex justify-between gap-2">
                                <span class="text-on-surface-variant">Ongkir
                                    @if ($bisaUbahOngkir)
                                        <button type="button" id="tombol-ubah-ongkir" class="ml-1 text-label-md text-primary hover:underline">Ubah</button>
                                    @endif
                                </span>
                                <span class="tabular-nums">{{ $rupiah($p['ongkir']) }}</span>
                            </p>
                            @if ($bisaUbahOngkir)
                                <form id="form-ongkir" method="POST" action="{{ route('kasir.pesanan.ongkir', $p['id']) }}" class="hidden flex-col gap-2 rounded-md border border-outline-variant p-3">
                                    @csrf
                                    @method('PATCH')
                                    @if ($p['jarak_km'] !== null)
                                    <p class="text-body-sm text-on-surface-variant">Hitungan otomatis: {{ $jarak($p['jarak_km']) }} × {{ $rupiah($tarifPerKm) }} ≈ {{ $rupiah($ongkirOtomatis) }}.</p>
                                    @endif
                                    <label class="flex flex-col gap-1">
                                        <span class="text-label-md text-primary-dark">Ongkir baru</span>
                                        <span class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-body-md text-on-surface-variant">Rp</span>
                                            <input type="text" name="ongkir" inputmode="numeric" required value="{{ number_format($p['ongkir'], 0, ',', '.') }}" class="input-rupiah {{ $input }} pl-9 tabular-nums">
                                        </span>
                                    </label>
                                    <label class="flex flex-col gap-1">
                                        <span class="text-label-md text-primary-dark">Alasan <span class="text-on-surface-variant">(opsional)</span></span>
                                        <input type="text" name="alasan_ongkir" maxlength="255" placeholder="Contoh: jalan memutar, barang berat" class="{{ $input }}">
                                    </label>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" id="batal-ongkir" class="px-3 py-1.5 rounded border border-outline text-label-md text-on-surface hover:bg-mint">Batal</button>
                                        <button type="submit" class="px-3 py-1.5 rounded bg-primary text-white text-label-md hover:bg-primary-dark">Simpan Ongkir</button>
                                    </div>
                                </form>
                            @elseif ($antar && $lunas && !$cod && $berjalan)
                                <p class="text-body-sm text-on-surface-variant">Ongkir tidak bisa diubah karena pesanan sudah dibayar lunas lewat {{ $labelMetode[$p['pembayaran']['metode']] }}.</p>
                            @endif
                        @endif
                        @if ($p['potongan_poin'] > 0)
                            <p class="flex justify-between"><span class="text-on-surface-variant">Potongan poin</span><span class="tabular-nums text-primary-dark">−{{ $rupiah($p['potongan_poin']) }}</span></p>
                        @endif
                        <p class="flex items-center justify-between border-t border-outline-variant pt-2"><span class="text-label-lg text-primary-dark">Total</span><span class="font-display text-headline-lg text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</span></p>
                        @if ($cekBayar['diterima_oleh'])
                            <p class="text-body-sm text-on-surface-variant">
                                Pembayaran diterima {{ $cekBayar['diterima_oleh'] }}, <span class="tabular-nums">{{ $jam($cekBayar['diterima_pada']) }}</span>
                                @if ($cekBayar['url'])
                                    · <a href="{{ $cekBayar['url'] }}" target="_blank" rel="noopener" class="text-primary hover:underline">Lihat bukti</a>
                                @endif
                            </p>
                        @endif
                    </section>
                </div>

                {{-- ================= Aksi status (menempel di bawah) ================= --}}
                @if ($berjalan)
                    <footer class="fixed lg:static inset-x-0 bottom-16 lg:bottom-auto z-20 bg-white border-t border-outline-variant shadow-nav lg:shadow-none px-4 py-3 lg:px-6 flex flex-col gap-2">
                        @if ($perluCek)
                            {{-- bukti_id: kalau sementara itu ada bukti baru, server menolak supaya bukti barunya dilihat dulu --}}
                            <form id="form-terima" method="POST" action="{{ route('kasir.pesanan.bayar.terima', $p['id']) }}" class="grid grid-cols-[auto_1fr] sm:flex sm:items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="bukti_id" value="{{ $cekBayar['bukti_id'] }}">
                                <p class="col-span-2 sm:flex-1 text-body-sm text-on-surface-variant">Namamu tercatat sebagai kasir yang menerima pembayaran ini.</p>
                                <button type="button" id="tombol-tolak" class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded border border-danger bg-white text-danger text-label-lg hover:bg-danger-container transition-colors duration-state-change">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">cancel</span>
                                    Tolak
                                </button>
                                <button type="submit" class="tombol-maju inline-flex items-center justify-center gap-2 px-4 sm:px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
                                    Uang Sudah Masuk
                                </button>
                            </form>
                        @else
                        {{-- Server memastikan ke_status = langkah sah berikutnya dari status sekarang (StatusPesanan) --}}
                        <form id="form-status" method="POST" action="{{ route('kasir.pesanan.status', $p['id']) }}" class="flex flex-col sm:flex-row sm:items-center gap-2">
                            @csrf
                            @method('PATCH')
                            @switch($p['status'])
                                @case('menunggu_pembayaran')
                                    <p class="flex-1 text-body-sm text-on-surface-variant">
                                        {{ $p['kanal'] === 'manual' ? 'Unggah bukti bayar yang dikirim pelanggan lewat WA.' : 'Pelanggan belum mengunggah bukti bayar.' }}
                                        @if ($p['pembayaran']['status'] === 'ditolak') Bukti sebelumnya ditolak: {{ $p['pembayaran']['alasan_tolak'] }}. @endif
                                        Setelah ada bukti, pesanan pindah ke tab Cek Pembayaran.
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
                                        <p class="flex-1 text-body-sm text-on-surface-variant">Pilih pengantar, lalu antar pesanan.</p>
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
                                        {{-- COD: tombol ini sekaligus mencatat uangnya sudah diterima --}}
                                        <p class="flex-1 text-body-sm text-on-surface-variant">Tekan setelah uang <strong class="text-on-surface tabular-nums">{{ $rupiah($p['total']) }}</strong> diterima{{ $antar ? ' dari pengantar' : '' }}. Tidak bisa dibatalkan lagi.</p>
                                    @else
                                        <p class="flex-1 text-body-sm text-on-surface-variant">Sudah lunas. Tandai selesai setelah barang diterima pelanggan.</p>
                                    @endif
                                    <button type="submit" class="tombol-maju inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">task_alt</span>
                                        {{ $lunas ? 'Selesaikan' : 'Uang Diterima & Selesai' }}
                                    </button>
                            @endswitch
                        </form>
                        @endif
                        @if ($p['kanal'] === 'manual' && $p['status'] === 'menunggu_pembayaran' && in_array($p['pembayaran']['status'], ['menunggu', 'ditolak'], true))
                            {{-- F8: pelanggan mengirim bukti lewat WA, kasir yang mengunggah, lalu tetap dicek uang masuknya --}}
                            <form method="POST" action="{{ route('kasir.pesanan.bukti', $p['id']) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-2">
                                @csrf
                                <label class="flex-1 min-w-0 flex flex-col gap-1">
                                    <span class="text-label-md text-primary-dark">Bukti bayar <span class="text-on-surface-variant">(JPG/PNG/WebP, maks. 2 MB, sebelum {{ $jam($p['batas_bayar']) }})</span></span>
                                    <input type="file" name="bukti" accept="image/jpeg,image/png,image/webp" required class="{{ $input }} py-1.5">
                                </label>
                                <span class="flex gap-2">
                                    @if ($waTagihan)
                                        <a href="{{ $waTagihan }}" target="_blank" rel="noopener" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1 px-4 py-2.5 rounded border border-outline bg-white text-label-lg text-primary-dark hover:bg-mint">
                                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span> Kirim Tagihan
                                        </a>
                                    @endif
                                    <button type="submit" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1 px-4 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">upload</span> Unggah Bukti
                                    </button>
                                </span>
                            </form>
                        @endif
                        @php $bolehBatal = !$perluCek && ($cod || !$lunas || $bisaBatalLunas); @endphp
                        @if ($bolehBatal)
                            <button type="button" id="tombol-batal" class="self-start text-label-md text-danger hover:underline">Batalkan pesanan</button>
                        @elseif (!$perluCek)
                            <p class="text-body-sm text-on-surface-variant">Uangnya sudah masuk. Pembatalan dan pengembalian uang hanya oleh owner.</p>
                        @endif
                    </footer>

                    {{-- ================= Modal tolak bukti ================= --}}
                    @if ($perluCek)
                    <div id="modal-tolak" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-tolak">
                        <form id="form-tolak" method="POST" action="{{ route('kasir.pesanan.bayar.tolak', $p['id']) }}" class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="bukti_id" value="{{ $cekBayar['bukti_id'] }}">
                            <h2 id="judul-tolak" class="font-display text-headline-md text-danger">Tolak Bukti Bayar?</h2>
                            <p class="text-body-md text-on-surface">{{ $p['no_faktur'] }} · {{ $p['pelanggan_nama'] }} · {{ $rupiah($p['total']) }}. Pesanan belum batal; pelanggan bisa mengirim bukti lagi.</p>
                            <div class="flex flex-col gap-2">
                                <label for="alasan-tolak" class="text-label-md text-primary-dark">Alasan (dibaca pelanggan) <span class="text-danger">*</span></label>
                                <span class="flex flex-wrap gap-2">
                                    @foreach (['Uang belum masuk', 'Jumlah tidak sesuai', 'Foto tidak jelas'] as $alasan)
                                        <button type="button" data-alasan="{{ $alasan }}" class="px-3 py-1.5 rounded-full border border-outline bg-white text-label-md text-on-surface hover:bg-mint">{{ $alasan }}</button>
                                    @endforeach
                                </span>
                                <textarea name="alasan_tolak" id="alasan-tolak" rows="2" required minlength="5" maxlength="255" placeholder="Pilih di atas atau tulis sendiri" class="{{ $input }}"></textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" data-tutup-modal class="px-3 py-2.5 rounded border border-outline text-label-lg text-on-surface hover:bg-mint">Kembali</button>
                                <button type="submit" class="px-3 py-2.5 rounded bg-danger text-white text-label-lg hover:opacity-90">Ya, Tolak</button>
                            </div>
                        </form>
                    </div>
                    @endif

                    {{-- ================= Modal batalkan ================= --}}
                    @if ($bolehBatal)
                    <div id="modal-batal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-batal">
                        <form id="form-batal" method="POST" action="{{ route('kasir.pesanan.batal', ['penjualan' => $p['id'], 'tab' => $tabAktif]) }}" class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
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
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);

            // ---------- Pembaruan (F7, polling di layout kasir) ----------
            const mulai = Date.now();
            let adaBaru = false;
            setInterval(() => {
                if (adaBaru) return;
                const d = Math.round((Date.now() - mulai) / 1000);
                $('terakhir-diperbarui').textContent = d < 60 ? 'baru saja' : Math.round(d / 60) + ' menit lalu';
            }, 15000);
            document.addEventListener('pesanan-baru', () => {
                // Tidak sedang membuka detail → muat ulang daftar; sedang membuka detail → cukup beri tahu
                if (!@json((bool) $dipilih)) { location.reload(); return; }
                adaBaru = true;
                $('terakhir-diperbarui').textContent = 'ada yang baru, klik Muat ulang';
            });

            // Halaman dimuat ulang tiap kali memilih pesanan: daftar kembali ke posisi pesanan yang sedang dibuka
            document.querySelector('a[aria-current="true"]')?.scrollIntoView({ block: 'nearest' });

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
            }

            // ---------- Maju status ----------
            [$('form-status'), $('form-terima')].forEach((f) => f?.addEventListener('submit', function () {
                f.querySelectorAll('.tombol-maju').forEach((b) => { b.disabled = true; }); // cegah klik ganda
            }));

            // ---------- Modal batalkan & tolak bukti (panjang minimal alasan ikut minlength textarea) ----------
            ['batal', 'tolak'].forEach((nama) => {
                const modal = $('modal-' + nama);
                if (!modal) return;
                const alasan = $('alasan-' + nama);
                const tutup = () => { modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); $('tombol-' + nama).focus(); };
                $('tombol-' + nama).addEventListener('click', () => { modal.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); alasan.focus(); });
                modal.querySelector('[data-tutup-modal]').addEventListener('click', tutup);
                modal.addEventListener('click', (e) => { if (e.target === modal) tutup(); });
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup(); });
                modal.querySelectorAll('[data-alasan]').forEach((b) => b.addEventListener('click', () => { alasan.value = b.dataset.alasan; }));
                $('form-' + nama).addEventListener('submit', (e) => {
                    if (alasan.value.trim().length < alasan.minLength) { e.preventDefault(); alasan.reportValidity(); }
                });
            });
        });
    </script>
@endpush
