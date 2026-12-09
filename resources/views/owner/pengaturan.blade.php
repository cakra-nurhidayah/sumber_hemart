@extends('layouts.owner')

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: tabel pengaturan (key-value) → dikirim controller sebagai array kunci => nilai.
    // Kunci yang sudah ada di SQL lama: tarif_ongkir_per_km, lat_toko, lng_toko, jam_pesan_terakhir, tarif_minyak_per_kg.
    // Kunci lain masih rancangan v2 (belum ada di SQL).
    $pengaturan = $pengaturan ?? [
        // M1 Info toko
        'nama_toko' => 'Sumber Hemart',
        'no_telepon' => '0260-412-889',
        'alamat_toko' => 'Jl. Otto Iskandardinata No. 48, Kel. Karanganyar, Kec. Subang, Kab. Subang',
        'jam_buka' => '07:00',
        'jam_tutup' => '21:00',
        'jam_pesan_terakhir' => '20:00',
        // M1 Titik toko (v2: titik toko asli)
        'lat_toko' => '-6.5538989',
        'lng_toko' => '107.7679556',
        // M2 Ongkir
        'tarif_ongkir_per_km' => 5000,
        'tarif_ongkir_per_kg' => 1000,   // [Asumsi] angka belum dari mitra (Hal terbuka #1)
        'minimal_order' => 50000,
        'jarak_maks_km' => 10,
        // M1 Pembayaran
        'nama_bank' => 'Bank Central Asia (BCA)',
        'no_rekening' => '0548-1122-390',
        'nama_pemilik_rekening' => 'Prasetya',
        'gambar_qris' => 'QRIS_SumberHemart.png',
        // M3 Tukar minyak & poin
        'tarif_minyak_per_kg' => 8000,
        'nilai_poin_rupiah' => 1000,
        'minimal_tukar_poin' => 8,
    ];

    // DUMMY: URL gambar QRIS. Backend: route berotorisasi atau Storage::url (QRIS memang tampil ke pelanggan). null = tampil ikon.
    $urlQris = $urlQris ?? null;

    // DUMMY: pengguna dengan peran owner/kasir (tanpa password). Pengantar tidak punya akun.
    $staf = $staf ?? [
        ['id' => 1, 'nama' => 'Kak Prasetya', 'no_hp' => '0812-2000-1001', 'peran' => 'owner', 'aktif' => true],
        ['id' => 2, 'nama' => 'Dewi Anggraeni', 'no_hp' => '0813-2200-4512', 'peran' => 'kasir', 'aktif' => true],
        ['id' => 3, 'nama' => 'Asep Hidayat', 'no_hp' => '0852-2311-7788', 'peran' => 'kasir', 'aktif' => true],
        ['id' => 5, 'nama' => 'Yudi Pratama', 'no_hp' => '0857-2240-3091', 'peran' => 'kasir', 'aktif' => false],
    ];
    $penggunaLoginId = $penggunaLoginId ?? 1; // DUMMY: auth()->id()

    $subMenu = [
        ['id' => 'info-toko', 'label' => 'Info Toko', 'ikon' => 'storefront'],
        ['id' => 'ongkir', 'label' => 'Ongkir', 'ikon' => 'local_shipping'],
        ['id' => 'pembayaran', 'label' => 'Pembayaran', 'ikon' => 'account_balance'],
        ['id' => 'minyak-poin', 'label' => 'Minyak & Poin', 'ikon' => 'water_drop'],
        ['id' => 'akun-staf', 'label' => 'Akun Staf', 'ikon' => 'group'],
    ];

    $rupiahAngka = fn (int $n): string => number_format($n, 0, ',', '.');
    $inisial = fn (string $nama): string => collect(explode(' ', $nama))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');

    $label = 'text-label-md text-primary-dark';
    // read-only: = tampilan terkunci di HP (Stitch mobile)
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary read-only:bg-mint read-only:border-transparent read-only:focus:ring-0';
    $prefix = 'absolute left-3 top-1/2 -translate-y-1/2 text-body-md text-on-surface-variant pointer-events-none';
    $suffix = 'absolute right-3 top-1/2 -translate-y-1/2 text-body-sm text-on-surface-variant pointer-events-none';
    $bantuan = 'text-body-sm text-on-surface-variant';
@endphp

@section('title', 'Pengaturan Toko — Sumber Hemart')
@section('active_nav', 'pengaturan')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Pengaturan Toko</h1>
            <p class="text-body-md text-mint lg:text-on-surface-variant">Kelola identitas toko, tarif pengantaran, metode pembayaran, poin, dan akses staf.</p>
        </div>
    </header>
@endsection

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-6 items-start">

        {{-- Sub-menu: chip horizontal (HP–1024) / navigasi vertikal sticky (xl, Stitch desktop) --}}
        <nav aria-label="Sub-menu pengaturan" class="xl:col-span-3 xl:sticky xl:top-6 -mx-4 lg:mx-0 xl:bg-white xl:rounded-md xl:p-2 xl:shadow-card">
            <ul class="flex xl:flex-col gap-2 xl:gap-1 overflow-x-auto px-4 lg:px-0 pb-1 xl:pb-0">
                @foreach ($subMenu as $m)
                    <li class="shrink-0">
                        <a href="#{{ $m['id'] }}" data-target="{{ $m['id'] }}" class="link-submenu flex items-center gap-2 px-3 py-2 rounded-full xl:rounded border border-outline-variant xl:border-0 bg-white xl:bg-transparent text-label-md text-on-surface whitespace-nowrap transition-colors duration-state-change hover:bg-mint">
                            <span class="ikon-submenu material-symbols-outlined text-[18px] text-on-surface-variant" aria-hidden="true">{{ $m['ikon'] }}</span>
                            {{ $m['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="xl:col-span-9 flex flex-col gap-4 xl:gap-6 min-w-0">

            {{-- ================= Info Toko (M1) ================= --}}
            {{-- TODO backend: action="{{ route('owner.pengaturan.toko') }}" --}}
            <x-owner.pengaturan-card id="info-toko" judul="Info Toko" ikon="storefront" deskripsi="Identitas toko dan jam operasional yang tampil ke pelanggan online.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="nama-toko" class="{{ $label }}">Nama Toko <span class="text-danger">*</span></label>
                        <input id="nama-toko" type="text" name="nama_toko" required maxlength="100" value="{{ $pengaturan['nama_toko'] }}" class="{{ $input }}">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="no-telepon" class="{{ $label }}">Nomor Telepon <span class="text-danger">*</span></label>
                        <input id="no-telepon" type="tel" name="no_telepon" required maxlength="20" inputmode="tel" value="{{ $pengaturan['no_telepon'] }}" class="{{ $input }} tabular-nums">
                    </div>
                    <div class="md:col-span-2 flex flex-col gap-1">
                        <label for="alamat-toko" class="{{ $label }}">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea id="alamat-toko" name="alamat_toko" rows="2" required maxlength="255" class="{{ $input }}">{{ $pengaturan['alamat_toko'] }}</textarea>
                    </div>
                    <div class="md:col-span-2 grid grid-cols-2 sm:grid-cols-3 gap-4">
                        <div class="flex flex-col gap-1">
                            <label for="jam-buka" class="{{ $label }}">Jam Buka</label>
                            <input id="jam-buka" type="time" name="jam_buka" required value="{{ $pengaturan['jam_buka'] }}" class="input-jam {{ $input }} tabular-nums">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="jam-tutup" class="{{ $label }}">Jam Tutup</label>
                            <input id="jam-tutup" type="time" name="jam_tutup" required value="{{ $pengaturan['jam_tutup'] }}" class="input-jam {{ $input }} tabular-nums">
                        </div>
                        <div class="col-span-2 sm:col-span-1 flex flex-col gap-1">
                            <label for="jam-pesan-terakhir" class="{{ $label }}">Batas Pesanan Terakhir</label>
                            <input id="jam-pesan-terakhir" type="time" name="jam_pesan_terakhir" required value="{{ $pengaturan['jam_pesan_terakhir'] }}" class="input-jam {{ $input }} tabular-nums">
                        </div>
                    </div>
                    <p id="pesan-jam" class="hidden md:col-span-2 text-body-sm text-danger" role="alert"></p>
                    <p class="md:col-span-2 {{ $bantuan }}">Pesanan online setelah batas pesanan terakhir tidak bisa dikirim pelanggan.</p>
                </div>
            </x-owner.pengaturan-card>

            {{-- ================= Ongkir (M2) + titik toko (M1) ================= --}}
            {{-- TODO backend: action="{{ route('owner.pengaturan.ongkir') }}" --}}
            <x-owner.pengaturan-card id="ongkir" judul="Ongkir" ikon="local_shipping" deskripsi="Aturan biaya kirim dan radius pengantaran dari titik toko.">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    <div class="md:col-span-7 grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1">
                            <label for="tarif-km" class="{{ $label }}">Tarif per km</label>
                            <div class="relative">
                                <span class="{{ $prefix }}">Rp</span>
                                {{-- Catatan backend: nilai berformat "5.000"; buang titik sebelum validasi integer --}}
                                <input id="tarif-km" type="text" name="tarif_ongkir_per_km" inputmode="numeric" required value="{{ $rupiahAngka($pengaturan['tarif_ongkir_per_km']) }}" class="input-rupiah {{ $input }} pl-9 tabular-nums">
                            </div>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="tarif-kg" class="{{ $label }}">Tarif berat per kg</label>
                            <div class="relative">
                                <span class="{{ $prefix }}">Rp</span>
                                <input id="tarif-kg" type="text" name="tarif_ongkir_per_kg" inputmode="numeric" required value="{{ $rupiahAngka($pengaturan['tarif_ongkir_per_kg']) }}" class="input-rupiah {{ $input }} pl-9 tabular-nums">
                            </div>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="minimal-order" class="{{ $label }}">Minimal order</label>
                            <div class="relative">
                                <span class="{{ $prefix }}">Rp</span>
                                <input id="minimal-order" type="text" name="minimal_order" inputmode="numeric" required value="{{ $rupiahAngka($pengaturan['minimal_order']) }}" class="input-rupiah {{ $input }} pl-9 tabular-nums">
                            </div>
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="jarak-maks" class="{{ $label }}">Maks. jarak antar</label>
                            <div class="relative">
                                <input id="jarak-maks" type="number" name="jarak_maks_km" min="1" max="50" step="1" required value="{{ $pengaturan['jarak_maks_km'] }}" class="{{ $input }} pr-10 tabular-nums">
                                <span class="{{ $suffix }}">km</span>
                            </div>
                        </div>
                        <p class="col-span-2 {{ $bantuan }}">Ongkir = jarak garis lurus dari titik toko × tarif per km. Kasir/owner tetap bisa mengubah ongkir per pesanan.</p>
                    </div>

                    {{-- Pratinjau peta (ilustrasi statis seperti Stitch; peta asli Leaflet belum dipasang) --}}
                    <div class="md:col-span-5 flex flex-col gap-3">
                        <div class="relative rounded-md border border-outline-variant bg-mint overflow-hidden">
                            <svg viewBox="0 0 320 160" class="w-full h-40" role="img" aria-label="Ilustrasi titik toko dan radius pengantaran">
                                <rect width="320" height="160" class="fill-mint" />
                                <path d="M0 42 H320 M0 96 H320 M0 132 H320 M55 0 V160 M145 0 V160 M235 0 V160" class="stroke-white" stroke-width="5" fill="none" />
                                <path d="M20 150 L295 20" class="stroke-outline-variant" stroke-width="3" fill="none" />
                                <circle cx="160" cy="80" r="54" class="fill-primary-container/45 stroke-primary" stroke-width="1.5" stroke-dasharray="4 3" />
                                <circle cx="160" cy="80" r="10" class="fill-primary-dark" />
                                <circle cx="160" cy="80" r="4" class="fill-accent" />
                            </svg>
                            <div class="absolute bottom-2 left-2 right-2 bg-white/95 rounded px-2 py-1 border border-outline-variant flex items-center justify-between gap-2">
                                <span class="text-label-sm text-primary-dark truncate">Pin Toko: {{ $pengaturan['nama_toko'] }}</span>
                                <span class="text-body-sm text-on-surface-variant tabular-nums whitespace-nowrap">Radius <span id="label-radius">{{ $pengaturan['jarak_maks_km'] }}</span> km</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="flex flex-col gap-1">
                                <label for="lat-toko" class="{{ $label }}">Latitude toko</label>
                                <input id="lat-toko" type="text" name="lat_toko" inputmode="decimal" required pattern="-?\d{1,2}(\.\d+)?" value="{{ $pengaturan['lat_toko'] }}" class="input-koordinat {{ $input }} font-mono text-mono-sm">
                            </div>
                            <div class="flex flex-col gap-1">
                                <label for="lng-toko" class="{{ $label }}">Longitude toko</label>
                                <input id="lng-toko" type="text" name="lng_toko" inputmode="decimal" required pattern="-?\d{1,3}(\.\d+)?" value="{{ $pengaturan['lng_toko'] }}" class="input-koordinat {{ $input }} font-mono text-mono-sm">
                            </div>
                        </div>
                        <p id="pesan-koordinat" class="hidden text-body-sm text-danger" role="alert"></p>
                        <a id="link-peta" href="https://www.openstreetmap.org/?mlat={{ $pengaturan['lat_toko'] }}&mlon={{ $pengaturan['lng_toko'] }}#map=18/{{ $pengaturan['lat_toko'] }}/{{ $pengaturan['lng_toko'] }}" target="_blank" rel="noopener noreferrer" class="self-start inline-flex items-center gap-1 text-label-md text-primary hover:text-primary-dark">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">map</span>
                            Cek titik di OpenStreetMap
                        </a>
                    </div>
                </div>
            </x-owner.pengaturan-card>

            {{-- ================= Pembayaran (M1: rekening & QRIS) ================= --}}
            {{-- TODO backend: action="{{ route('owner.pengaturan.pembayaran') }}" (multipart) --}}
            <x-owner.pengaturan-card id="pembayaran" judul="Pembayaran" ikon="account_balance" deskripsi="Rekening transfer bank dan kode QRIS resmi toko yang tampil saat checkout." :multipart="true">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    <div class="md:col-span-7 flex flex-col gap-4">
                        <div class="flex flex-col gap-1">
                            <label for="nama-bank" class="{{ $label }}">Nama Bank</label>
                            <input id="nama-bank" type="text" name="nama_bank" required maxlength="100" value="{{ $pengaturan['nama_bank'] }}" class="{{ $input }}">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="no-rekening" class="{{ $label }}">Nomor Rekening</label>
                            <input id="no-rekening" type="text" name="no_rekening" required maxlength="30" inputmode="numeric" autocomplete="off" value="{{ $pengaturan['no_rekening'] }}" class="{{ $input }} font-mono text-mono-sm">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="nama-pemilik" class="{{ $label }}">Nama Pemilik Rekening</label>
                            <input id="nama-pemilik" type="text" name="nama_pemilik_rekening" required maxlength="100" value="{{ $pengaturan['nama_pemilik_rekening'] }}" class="{{ $input }}">
                        </div>
                        <p class="flex items-start gap-2 rounded-md bg-cream border border-accent px-3 py-2 text-body-sm text-on-surface">
                            <span class="material-symbols-outlined text-[18px] text-on-accent" aria-hidden="true">warning</span>
                            <span>Periksa ulang sebelum menyimpan. Rekening dan QRIS ini langsung dipakai pelanggan untuk membayar.</span>
                        </p>
                    </div>

                    <div class="md:col-span-5 flex flex-col gap-1">
                        <span class="{{ $label }}">Gambar QRIS Toko</span>
                        <label for="qris-file" class="relative rounded-md border-2 border-dashed border-outline bg-cream p-4 flex flex-col items-center justify-center gap-2 text-center cursor-pointer transition-colors duration-state-change hover:border-primary has-[:disabled]:cursor-default has-[:disabled]:hover:border-outline">
                            <span class="w-28 h-28 rounded-md bg-white border border-outline-variant flex items-center justify-center overflow-hidden">
                                <img id="qris-preview" src="{{ $urlQris ?? '' }}" alt="Pratinjau QRIS toko" class="{{ $urlQris ? '' : 'hidden' }} w-full h-full object-contain">
                                <span id="qris-ikon" class="{{ $urlQris ? 'hidden' : '' }} material-symbols-outlined text-[56px] text-primary-dark" aria-hidden="true">qr_code_2</span>
                            </span>
                            <span id="qris-nama" class="text-label-md text-primary-dark break-all">{{ $pengaturan['gambar_qris'] ?? 'Belum ada gambar QRIS' }}</span>
                            <span class="text-body-sm text-on-surface-variant">PNG atau JPG, maks. 2 MB</span>
                            <span class="px-3 py-1 rounded bg-primary text-white text-label-sm">Ganti Gambar QRIS</span>
                            <input id="qris-file" type="file" name="gambar_qris" accept="image/png,image/jpeg" class="sr-only">
                        </label>
                        <p id="qris-error" class="hidden text-body-sm text-danger" role="alert"></p>
                    </div>
                </div>
            </x-owner.pengaturan-card>

            {{-- ================= Tukar minyak & poin (M3, P2) ================= --}}
            {{-- TODO backend: action="{{ route('owner.pengaturan.poin') }}" --}}
            <x-owner.pengaturan-card id="minyak-poin" judul="Tukar Minyak & Poin" ikon="water_drop" deskripsi="Tarif setoran minyak jelantah dan nilai tukar poin pelanggan.">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="tarif-minyak" class="{{ $label }}">Tarif minyak per kg</label>
                        <div class="relative">
                            <span class="{{ $prefix }}">Rp</span>
                            <input id="tarif-minyak" type="text" name="tarif_minyak_per_kg" inputmode="numeric" required value="{{ $rupiahAngka($pengaturan['tarif_minyak_per_kg']) }}" class="input-rupiah input-poin {{ $input }} pl-9 tabular-nums">
                        </div>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="nilai-poin" class="{{ $label }}">Nilai 1 poin</label>
                        <div class="relative">
                            <span class="{{ $prefix }}">Rp</span>
                            <input id="nilai-poin" type="text" name="nilai_poin_rupiah" inputmode="numeric" required value="{{ $rupiahAngka($pengaturan['nilai_poin_rupiah']) }}" class="input-rupiah input-poin {{ $input }} pl-9 tabular-nums">
                        </div>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="minimal-tukar" class="{{ $label }}">Minimal tukar</label>
                        <div class="relative">
                            <input id="minimal-tukar" type="number" name="minimal_tukar_poin" min="1" step="1" required value="{{ $pengaturan['minimal_tukar_poin'] }}" class="input-poin {{ $input }} pr-12 tabular-nums">
                            <span class="{{ $suffix }}">poin</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-md bg-mint border border-outline-variant px-3 py-2 flex flex-col gap-1 text-body-md text-on-surface">
                    <span>1 kg minyak = <strong id="simulasi-poin-kg" class="text-primary-dark tabular-nums"></strong></span>
                    <span>Minimal tukar = <strong id="simulasi-minimal" class="text-primary-dark tabular-nums"></strong></span>
                    <span id="simulasi-pecahan" class="hidden text-body-sm text-on-accent">Tarif tidak habis dibagi nilai poin, jadi akan ada poin pecahan. Aturan pembulatannya diputuskan di backend.</span>
                </div>
                <p class="{{ $bantuan }}">Perubahan hanya berlaku untuk setoran dan penukaran berikutnya. Riwayat lama tetap memakai tarif saat itu.</p>
            </x-owner.pengaturan-card>

            {{-- ================= Akun Staf (A4) ================= --}}
            <section id="akun-staf" aria-labelledby="akun-staf-judul" class="scroll-mt-6 bg-white rounded-md shadow-card p-4 lg:p-6 flex flex-col gap-4">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-outline-variant pb-3">
                    <div class="flex items-start gap-2 min-w-0">
                        <span class="material-symbols-outlined text-[20px] text-primary mt-0.5 shrink-0" aria-hidden="true">group</span>
                        <div class="flex flex-col gap-0.5">
                            <h2 id="akun-staf-judul" class="font-display text-title-md lg:text-headline-md text-primary-dark">Akun Staf</h2>
                            <p class="text-body-sm text-on-surface-variant">Akun kasir untuk login ke halaman kasir. Kasir tidak bisa mengubah harga, stok, dan pengaturan.</p>
                        </div>
                    </div>
                    <button type="button" id="tombol-tambah-kasir" aria-expanded="false" aria-controls="form-tambah-kasir" class="inline-flex items-center gap-1.5 px-3 py-2 rounded bg-primary text-white text-label-md transition-colors duration-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
                        Tambah Kasir
                    </button>
                </header>

                {{-- Form tambah kasir (tersembunyi sampai tombol ditekan) --}}
                {{-- TODO backend: action="{{ route('owner.staf.store') }}" — peran selalu "kasir", ditentukan server, bukan dari input --}}
                <form id="form-tambah-kasir" method="POST" action="#" class="hidden rounded-md border border-primary bg-mint/50 p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf
                    <h3 class="md:col-span-2 text-label-lg text-primary-dark">Kasir Baru</h3>
                    <div class="flex flex-col gap-1">
                        <label for="kasir-nama" class="{{ $label }}">Nama <span class="text-danger">*</span></label>
                        <input id="kasir-nama" type="text" name="nama" required maxlength="100" autocomplete="off" placeholder="Contoh: Dewi Anggraeni" class="{{ $input }}">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="kasir-hp" class="{{ $label }}">Nomor HP (untuk login) <span class="text-danger">*</span></label>
                        <input id="kasir-hp" type="tel" name="no_hp" required maxlength="20" inputmode="tel" autocomplete="off" placeholder="08xxxxxxxxxx" class="{{ $input }} tabular-nums">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="kasir-sandi" class="{{ $label }}">Kata Sandi <span class="text-danger">*</span></label>
                        <div class="relative">
                            <input id="kasir-sandi" type="password" name="password" required minlength="8" autocomplete="new-password" class="input-sandi {{ $input }} pr-11">
                            <button type="button" class="tombol-lihat-sandi absolute right-1 top-1/2 -translate-y-1/2 p-1.5 rounded text-on-surface-variant hover:bg-mint" aria-label="Tampilkan kata sandi">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        <span class="{{ $bantuan }}">Minimal 8 karakter.</span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="kasir-sandi-ulang" class="{{ $label }}">Ulangi Kata Sandi <span class="text-danger">*</span></label>
                        <input id="kasir-sandi-ulang" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="input-sandi {{ $input }}">
                    </div>
                    <p id="pesan-kasir" class="hidden md:col-span-2 text-body-sm text-danger" role="alert"></p>
                    <div class="md:col-span-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <button type="button" id="batal-tambah-kasir" class="px-4 py-2.5 rounded bg-white text-on-surface border border-outline text-label-lg hover:bg-mint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">Simpan Kasir</button>
                    </div>
                </form>

                <ul class="divide-y divide-outline-variant">
                    @foreach ($staf as $s)
                        <li class="py-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                            <span class="w-10 h-10 rounded-full flex items-center justify-center text-label-md shrink-0 {{ $s['aktif'] ? 'bg-primary text-white' : 'bg-outline-variant text-on-surface-variant' }}" aria-hidden="true">{{ $inisial($s['nama']) }}</span>
                            <div class="flex-1 min-w-40 flex flex-col">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="text-body-md font-medium {{ $s['aktif'] ? 'text-on-surface' : 'text-on-surface-variant' }}">{{ $s['nama'] }}</span>
                                    @if ($s['id'] === $penggunaLoginId)
                                        <x-owner.status-badge variant="cream">Anda</x-owner.status-badge>
                                    @endif
                                </span>
                                <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $s['no_hp'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 ml-auto">
                                <x-owner.status-badge :variant="$s['peran'] === 'owner' ? 'primary-solid' : 'mint'">{{ $s['peran'] === 'owner' ? 'Owner' : 'Kasir' }}</x-owner.status-badge>
                                <x-owner.status-badge :variant="$s['aktif'] ? 'primary' : 'cream'">{{ $s['aktif'] ? 'Aktif' : 'Nonaktif' }}</x-owner.status-badge>
                                @if ($s['peran'] === 'kasir')
                                    {{-- TODO backend: action="{{ route('owner.staf.status', $s['id']) }}" (PATCH) — nonaktif = tidak bisa login, data transaksi tetap --}}
                                    <form method="POST" action="#" class="form-status-staf" data-nama="{{ $s['nama'] }}" data-aktif="{{ $s['aktif'] ? '1' : '0' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 rounded border text-label-md transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary {{ $s['aktif'] ? 'border-danger text-danger hover:bg-danger-container' : 'border-primary text-primary hover:bg-mint' }}">
                                            {{ $s['aktif'] ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="{{ $bantuan }}">Akun kasir tidak dihapus supaya riwayat transaksinya tetap tercatat; cukup dinonaktifkan.</p>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const desktop = window.matchMedia('(min-width: 1024px)');
            const forms = Array.from(document.querySelectorAll('.form-pengaturan'));
            const angka = (s) => Number(String(s).replace(/\D/g, '')) || 0;
            const fmt = (n) => n.toLocaleString('id-ID');
            let sedangSubmit = false;

            // ---------- Kunci / buka field (HP: mode baca + tombol Edit) ----------
            function kunci(form, terkunci) {
                form.querySelectorAll('input:not([type=hidden]):not([type=file]), textarea').forEach((el) => el.readOnly = terkunci);
                form.querySelectorAll('input[type=file]').forEach((el) => el.disabled = terkunci);
                const footer = form.querySelector('.footer-simpan');
                footer.classList.toggle('hidden', terkunci);
                footer.classList.toggle('flex', !terkunci);
                form.querySelector('.tombol-edit').classList.toggle('hidden', !terkunci);
            }
            function terapkanMode() {
                forms.forEach((f) => kunci(f, !desktop.matches));
            }
            desktop.addEventListener('change', terapkanMode);
            terapkanMode();

            forms.forEach(function (form) {
                const tanda = form.querySelector('.tanda-ubah');

                form.querySelector('.tombol-edit').addEventListener('click', function () {
                    kunci(form, false);
                    const pertama = form.querySelector('input:not([type=hidden]):not([type=file]), textarea');
                    if (pertama) pertama.focus();
                });

                form.querySelector('.tombol-batal').addEventListener('click', function () {
                    form.reset(); // kembali ke nilai awal dari server
                    form.dispatchEvent(new Event('reset-ui'));
                    tanda.classList.add('hidden');
                    form.dataset.ubah = '';
                    kunci(form, true);
                });

                form.addEventListener('input', function (e) {
                    if (e.target.classList.contains('input-rupiah')) {
                        const d = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                        e.target.value = d ? Number(d).toLocaleString('id-ID') : '';
                    }
                    tanda.classList.remove('hidden');
                    form.dataset.ubah = '1';
                });

                form.addEventListener('submit', function (e) {
                    if (!form.checkValidity() || form.dataset.tidakValid === '1') {
                        e.preventDefault();
                        form.reportValidity();
                        return;
                    }
                    if (form.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: penyimpanan pengaturan dibuat di MODE BACKEND.');
                        return;
                    }
                    sedangSubmit = true;
                    form.querySelector('.tombol-simpan').disabled = true; // tombol tanpa name, aman dikunci langsung
                });
            });

            // ---------- Info toko: urutan jam ----------
            const jamBuka = document.getElementById('jam-buka');
            const jamTutup = document.getElementById('jam-tutup');
            const jamTerakhir = document.getElementById('jam-pesan-terakhir');
            const pesanJam = document.getElementById('pesan-jam');
            function cekJam() {
                let pesan = '';
                if (jamBuka.value && jamTutup.value && jamBuka.value >= jamTutup.value) {
                    pesan = 'Jam tutup harus setelah jam buka.';
                } else if (jamTerakhir.value && (jamTerakhir.value < jamBuka.value || jamTerakhir.value > jamTutup.value)) {
                    pesan = 'Batas pesanan terakhir harus di antara jam buka dan jam tutup.';
                }
                pesanJam.textContent = pesan;
                pesanJam.classList.toggle('hidden', !pesan);
                jamBuka.form.dataset.tidakValid = pesan ? '1' : '';
            }
            [jamBuka, jamTutup, jamTerakhir].forEach((el) => el.addEventListener('input', cekJam));
            jamBuka.form.addEventListener('reset-ui', () => setTimeout(cekJam));

            // ---------- Ongkir: radius & koordinat ----------
            const jarakMaks = document.getElementById('jarak-maks');
            const labelRadius = document.getElementById('label-radius');
            const lat = document.getElementById('lat-toko');
            const lng = document.getElementById('lng-toko');
            const pesanKoordinat = document.getElementById('pesan-koordinat');
            const linkPeta = document.getElementById('link-peta');
            function perbaruiOngkir() {
                labelRadius.textContent = jarakMaks.value || '0';
                const la = Number(lat.value), lo = Number(lng.value);
                const valid = lat.value !== '' && lng.value !== '' && !isNaN(la) && !isNaN(lo) && la >= -90 && la <= 90 && lo >= -180 && lo <= 180;
                pesanKoordinat.textContent = valid ? '' : 'Koordinat tidak valid. Latitude -90 s.d. 90, longitude -180 s.d. 180.';
                pesanKoordinat.classList.toggle('hidden', valid);
                jarakMaks.form.dataset.tidakValid = valid ? '' : '1';
                if (valid) linkPeta.href = 'https://www.openstreetmap.org/?mlat=' + la + '&mlon=' + lo + '#map=18/' + la + '/' + lo;
            }
            [jarakMaks, lat, lng].forEach((el) => el.addEventListener('input', perbaruiOngkir));
            jarakMaks.form.addEventListener('reset-ui', () => setTimeout(perbaruiOngkir));

            // ---------- Pembayaran: pratinjau QRIS ----------
            const qrisFile = document.getElementById('qris-file');
            const qrisPreview = document.getElementById('qris-preview');
            const qrisIkon = document.getElementById('qris-ikon');
            const qrisNama = document.getElementById('qris-nama');
            const qrisError = document.getElementById('qris-error');
            const qrisAwal = { src: qrisPreview.getAttribute('src'), nama: qrisNama.textContent };
            const MAKS_QRIS = 2 * 1024 * 1024;
            qrisFile.addEventListener('change', function () {
                const file = qrisFile.files[0];
                qrisError.classList.add('hidden');
                if (!file) return;
                if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > MAKS_QRIS) {
                    qrisError.textContent = 'File harus PNG atau JPG dan maksimal 2 MB.';
                    qrisError.classList.remove('hidden');
                    qrisFile.value = '';
                    return;
                }
                qrisPreview.src = URL.createObjectURL(file);
                qrisPreview.classList.remove('hidden');
                qrisIkon.classList.add('hidden');
                qrisNama.textContent = file.name;
            });
            qrisFile.form.addEventListener('reset-ui', function () {
                qrisError.classList.add('hidden');
                qrisNama.textContent = qrisAwal.nama;
                qrisPreview.src = qrisAwal.src || '';
                qrisPreview.classList.toggle('hidden', !qrisAwal.src);
                qrisIkon.classList.toggle('hidden', !!qrisAwal.src);
            });

            // ---------- Minyak & poin: simulasi ----------
            const tarifMinyak = document.getElementById('tarif-minyak');
            const nilaiPoin = document.getElementById('nilai-poin');
            const minimalTukar = document.getElementById('minimal-tukar');
            function simulasiPoin() {
                const tarif = angka(tarifMinyak.value), nilai = angka(nilaiPoin.value), minimal = Math.max(0, Number(minimalTukar.value) || 0);
                const poinKg = nilai > 0 ? tarif / nilai : 0;
                document.getElementById('simulasi-poin-kg').textContent = fmt(Math.round(poinKg * 100) / 100) + ' poin (Rp ' + fmt(tarif) + ')';
                document.getElementById('simulasi-minimal').textContent = fmt(minimal) + ' poin (Rp ' + fmt(minimal * nilai) + ')';
                document.getElementById('simulasi-pecahan').classList.toggle('hidden', nilai === 0 || tarif % nilai === 0);
            }
            [tarifMinyak, nilaiPoin, minimalTukar].forEach((el) => el.addEventListener('input', simulasiPoin));
            tarifMinyak.form.addEventListener('reset-ui', () => setTimeout(simulasiPoin));
            simulasiPoin();

            // ---------- Akun staf ----------
            const tombolTambah = document.getElementById('tombol-tambah-kasir');
            const formKasir = document.getElementById('form-tambah-kasir');
            const pesanKasir = document.getElementById('pesan-kasir');
            function tampilFormKasir(tampil) {
                formKasir.classList.toggle('hidden', !tampil);
                formKasir.classList.toggle('grid', tampil);
                tombolTambah.setAttribute('aria-expanded', tampil ? 'true' : 'false');
                if (tampil) document.getElementById('kasir-nama').focus();
                else { formKasir.reset(); pesanKasir.classList.add('hidden'); }
            }
            tombolTambah.addEventListener('click', () => tampilFormKasir(formKasir.classList.contains('hidden')));
            document.getElementById('batal-tambah-kasir').addEventListener('click', () => tampilFormKasir(false));

            formKasir.querySelector('.tombol-lihat-sandi').addEventListener('click', function () {
                const tampil = formKasir.querySelector('.input-sandi').type === 'password';
                formKasir.querySelectorAll('.input-sandi').forEach((i) => i.type = tampil ? 'text' : 'password');
                this.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                this.querySelector('span').textContent = tampil ? 'visibility_off' : 'visibility';
            });

            formKasir.addEventListener('submit', function (e) {
                const sandi = document.getElementById('kasir-sandi').value;
                const ulang = document.getElementById('kasir-sandi-ulang').value;
                const hp = document.getElementById('kasir-hp').value.replace(/[\s-]/g, '');
                let pesan = '';
                if (!formKasir.checkValidity()) pesan = 'Lengkapi semua kolom. Kata sandi minimal 8 karakter.';
                else if (!/^08\d{8,12}$/.test(hp)) pesan = 'Nomor HP harus diawali 08 dan berisi 10–14 digit.';
                else if (sandi !== ulang) pesan = 'Kata sandi dan ulangi kata sandi tidak sama.';
                if (pesan) {
                    e.preventDefault();
                    pesanKasir.textContent = pesan;
                    pesanKasir.classList.remove('hidden');
                    return;
                }
                if (formKasir.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: pembuatan akun kasir dibuat di MODE BACKEND.');
                }
            });

            document.querySelectorAll('.form-status-staf').forEach(function (f) {
                f.addEventListener('submit', function (e) {
                    const aktif = f.dataset.aktif === '1';
                    const teks = aktif
                        ? 'Nonaktifkan akun ' + f.dataset.nama + '? Kasir ini tidak bisa login lagi sampai diaktifkan.'
                        : 'Aktifkan kembali akun ' + f.dataset.nama + '?';
                    if (!confirm(teks)) { e.preventDefault(); return; }
                    if (f.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: ubah status akun dibuat di MODE BACKEND.');
                    }
                });
            });

            // ---------- Sub-menu: tandai bagian yang sedang terlihat ----------
            const links = document.querySelectorAll('.link-submenu');
            function tandaiMenu(id) {
                links.forEach(function (a) {
                    const on = a.dataset.target === id;
                    a.classList.toggle('bg-cream', on);
                    a.classList.toggle('xl:bg-cream', on);
                    a.classList.toggle('text-primary-dark', on);
                    a.classList.toggle('border-accent', on);
                    a.classList.toggle('bg-white', !on);
                    a.classList.toggle('xl:bg-transparent', !on);
                    a.classList.toggle('text-on-surface', !on);
                    a.classList.toggle('border-outline-variant', !on);
                    a.querySelector('.ikon-submenu').classList.toggle('text-primary', on);
                    a.querySelector('.ikon-submenu').classList.toggle('text-on-surface-variant', !on);
                    if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
                });
            }
            const pengamat = new IntersectionObserver(function (entries) {
                entries.forEach((en) => { if (en.isIntersecting) tandaiMenu(en.target.id); });
            }, { rootMargin: '-30% 0px -60% 0px' });
            document.querySelectorAll('#info-toko, #ongkir, #pembayaran, #minyak-poin, #akun-staf').forEach((s) => pengamat.observe(s));
            tandaiMenu('info-toko');

            // Peringatan kalau keluar halaman dengan perubahan yang belum disimpan
            window.addEventListener('beforeunload', function (e) {
                if (!sedangSubmit && forms.some((f) => f.dataset.ubah === '1')) e.preventDefault();
            });
        });
    </script>
@endpush
