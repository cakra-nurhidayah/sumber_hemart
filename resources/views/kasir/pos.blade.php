@extends('layouts.kasir')

{{--
    Kasir POS (E1–E5, E7, E8, J2a, C2–C3). Tidak ada layar Stitch (generate gagal 9 Des); dirakit dari pola owner
    + isi yang disetujui di docs/prompt-stitch-kasir.md.
    Lebar md+: kolom produk + panel keranjang setinggi layar (scroll di dalam panel). HP: keranjang jadi layar penuh.
--}}

@php
    // Dari PosController@index: $hariIni, $kategori, $varianKasir (grid awal ±30), $pengaturan, $rekening, $tokenForm.
    // $namaKasir & $pesananBaru dari View Composer (AppServiceProvider). Member dicari lewat endpoint JSON.
    $transaksiBaru = session('transaksiBaru');

    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $c = \Illuminate\Support\Carbon::parse($hariIni);
    $tanggalPanjang = $namaHari[$c->dayOfWeek] . ', ' . $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->year;

    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Kasir — Sumber Hemart')
@section('active_nav', 'kasir')
@section('pesanan_baru', $pesananBaru)

@section('content')
    {{-- md:flex-none wajib: flex-1 (basis 0%) di kolom flex membuat tinggi h-dvh diabaikan dan panel ikut memanjang --}}
    <div class="flex-1 md:flex-none flex flex-col md:flex-row md:h-[calc(100dvh-4rem)] lg:h-dvh">

        {{-- ================= Kolom produk ================= --}}
        <section aria-label="Cari dan pilih produk" class="flex-1 min-w-0 flex flex-col gap-3 p-4 pb-24 md:pb-4 lg:p-6 md:overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-col">
                    <h1 class="font-display text-headline-lg text-primary-dark">Kasir</h1>
                    <p class="text-body-sm text-on-surface-variant">{{ $tanggalPanjang }} · {{ $namaKasir }}</p>
                </div>
                @if ($pesananBaru > 0)
                    <a href="{{ route('kasir.pesanan') }}" class="inline-flex items-center gap-1.5 rounded-full bg-accent text-on-accent px-3 py-1.5 text-label-md hover:opacity-90 transition-opacity duration-state-change">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">notifications_active</span>
                        <span class="tabular-nums">{{ $pesananBaru }}</span> pesanan online baru
                    </a>
                @endif
            </header>

            @if ($errors->any())
                <div role="alert" class="flex items-start gap-2 rounded-md bg-danger-container text-on-danger-container px-4 py-3 text-body-md">
                    <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">error</span>
                    <div class="flex flex-col gap-0.5 min-w-0">
                        <span class="font-semibold">Transaksi belum tersimpan. Keranjang masih utuh, periksa lalu bayar lagi:</span>
                        @foreach (array_unique($errors->all()) as $pesan)
                            <span>{{ $pesan }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Scan / cari: selalu fokus supaya scanner USB (ketik kode + Enter) langsung masuk --}}
            <div class="relative">
                <label for="cari-produk" class="sr-only">Scan barcode atau cari produk</label>
                <span class="material-symbols-outlined text-[24px] text-primary absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">qr_code_scanner</span>
                <input
                    id="cari-produk"
                    type="search"
                    autocomplete="off"
                    autofocus
                    placeholder="Scan barcode atau ketik nama / SKU produk…"
                    class="w-full pl-12 pr-20 py-3 rounded border-2 border-primary bg-white text-body-lg text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary-dark focus:ring-2 focus:ring-primary"
                >
                <kbd class="hidden sm:inline-flex absolute right-3 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded-sm border border-outline-variant bg-mint text-label-sm text-on-surface-variant">F2</kbd>
                <p id="cari-pesan" class="hidden pt-1 text-body-sm text-danger" role="status"></p>
            </div>

            {{-- Kategori --}}
            <div class="flex gap-2 overflow-x-auto pb-1 -mx-4 px-4 lg:mx-0 lg:px-0" role="group" aria-label="Filter kategori">
                <button type="button" data-kategori="" aria-pressed="true" class="chip-kategori shrink-0 px-3 py-1.5 rounded-full border text-label-md transition-colors duration-state-change aria-pressed:bg-primary aria-pressed:border-primary aria-pressed:text-white border-outline bg-white text-on-surface-variant hover:border-primary">Semua</button>
                @foreach ($kategori as $k)
                    <button type="button" data-kategori="{{ $k['id'] }}" aria-pressed="false" class="chip-kategori shrink-0 px-3 py-1.5 rounded-full border text-label-md transition-colors duration-state-change aria-pressed:bg-primary aria-pressed:border-primary aria-pressed:text-white border-outline bg-white text-on-surface-variant hover:border-primary">{{ $k['nama'] }}</button>
                @endforeach
            </div>

            {{-- Grid produk cepat --}}
            <div class="md:flex-1 md:min-h-0 md:overflow-y-auto -mx-1 px-1">
                <ul id="grid-produk" class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-3">
                    @foreach ($varianKasir as $v)
                        @php
                            $utama = collect($v['satuan'])->firstWhere('utama', true) ?? $v['satuan'][0];
                            $lain = collect($v['satuan'])->where('id', '!=', $utama['id'])->values();
                            $habis = $v['stok'] <= 0;
                            $menipis = !$habis && $v['stok'] <= $v['stok_minimum'];
                        @endphp
                        <li class="kartu-produk" data-kategori="{{ $v['kategori_id'] }}" data-cari="{{ strtolower($v['nama'] . ' ' . $v['ukuran'] . ' ' . $v['sku']) }}">
                            <button
                                type="button"
                                data-varian="{{ $v['id'] }}"
                                @disabled($habis)
                                class="tombol-produk w-full h-full text-left bg-white rounded-md shadow-card p-3 flex flex-col gap-1.5 border-2 border-transparent transition-colors duration-state-change hover:border-primary focus-visible:outline-none focus-visible:border-primary disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:border-transparent"
                            >
                                <span class="flex items-start justify-between gap-2">
                                    <span class="text-label-lg text-on-surface leading-snug">{{ $v['nama'] }} <span class="text-primary-dark">{{ $v['ukuran'] }}</span></span>
                                </span>
                                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $v['sku'] }}</span>
                                <span class="mt-auto flex flex-col gap-0.5">
                                    <span class="text-title-md text-primary-dark tabular-nums">{{ $rupiah($utama['harga']) }} <span class="text-body-sm text-on-surface-variant font-normal">/ {{ $utama['nama'] }}</span></span>
                                    @if ($lain->isNotEmpty())
                                        <span class="text-body-sm text-on-surface-variant truncate">+ {{ $lain[0]['nama'] }} {{ $rupiah($lain[0]['harga']) }}{{ $lain->count() > 1 ? ' …' : '' }}</span>
                                    @endif
                                </span>
                                <span class="flex">
                                    @if ($habis)
                                        <x-owner.status-badge variant="danger">Habis</x-owner.status-badge>
                                    @elseif ($menipis)
                                        <x-owner.status-badge variant="accent">Stok {{ $v['stok'] }}</x-owner.status-badge>
                                    @else
                                        <x-owner.status-badge variant="mint">Stok {{ $v['stok'] }}</x-owner.status-badge>
                                    @endif
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
                <p id="grid-kosong" class="hidden py-10 text-center text-body-md text-on-surface-variant">Produk tidak ditemukan. Coba nama lain atau scan barcode.</p>
            </div>
        </section>

        {{-- ================= Panel keranjang ================= --}}
        {{-- HP: layar penuh (dibuka tombol "Lihat Keranjang"). md+: kolom kanan setinggi layar. --}}
        <aside
            id="panel-keranjang"
            aria-labelledby="judul-keranjang"
            class="hidden md:flex fixed inset-0 z-40 md:static md:z-auto w-full md:w-80 lg:w-[22rem] xl:w-96 shrink-0 flex-col bg-white md:border-l border-outline-variant"
        >
            <header class="flex items-center justify-between gap-2 px-4 py-3 border-b border-outline-variant">
                <div class="flex items-center gap-2">
                    <button type="button" id="tutup-keranjang" class="md:hidden -ml-1 p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tutup keranjang">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">arrow_back</span>
                    </button>
                    <h2 id="judul-keranjang" class="font-display text-title-md text-primary-dark">Keranjang</h2>
                    <span id="jumlah-item" class="text-body-sm text-on-surface-variant tabular-nums">0 item</span>
                </div>
                <button type="button" id="kosongkan" class="text-label-md text-danger hover:underline disabled:text-on-surface-variant/50 disabled:no-underline" disabled>Kosongkan</button>
            </header>

            {{-- Member --}}
            <div class="px-4 py-3 border-b border-outline-variant">
                {{-- hidden dipasang di pembungkus: class inline-flex di tombol mengalahkan hidden --}}
                <div id="kotak-pilih-member">
                <button type="button" id="pilih-member" class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded border border-dashed border-primary text-label-lg text-primary hover:bg-mint transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">person_search</span>
                    Pilih Member (no. HP)
                </button>
                </div>
                <div id="member-terpilih" class="hidden items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-cream text-primary-dark flex items-center justify-center shrink-0" aria-hidden="true">
                        <span class="material-symbols-outlined text-[20px]">person</span>
                    </span>
                    <div class="flex-1 min-w-0 flex flex-col">
                        <span id="member-nama" class="text-label-lg text-on-surface truncate"></span>
                        <span class="text-body-sm text-on-surface-variant"><span id="member-hp" class="tabular-nums"></span> · Saldo <span id="member-saldo" class="tabular-nums font-semibold text-primary-dark"></span> poin</span>
                    </div>
                    <button type="button" id="ganti-member" class="text-label-md text-primary hover:underline">Ganti</button>
                    <button type="button" id="lepas-member" class="p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Lepas member">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                    </button>
                </div>
            </div>

            {{-- Daftar item (min-h-0 wajib: tanpa itu flex child tidak mau menyusut dan tombol Bayar terdorong keluar layar) --}}
            <div class="flex-1 min-h-0 overflow-y-auto">
                <ul id="daftar-keranjang" class="divide-y divide-outline-variant"></ul>
                <div id="keranjang-kosong" class="px-6 py-12 flex flex-col items-center gap-2 text-center">
                    <span class="material-symbols-outlined text-[40px] text-on-surface-variant/60" aria-hidden="true">shopping_cart</span>
                    <p class="text-body-md text-on-surface-variant">Keranjang kosong. Scan barcode atau pilih produk.</p>
                </div>
            </div>

            {{-- Ringkasan --}}
            <div class="bg-cream border-t border-accent/40 px-4 py-3 flex flex-col gap-2">
                <div class="flex items-center justify-between text-body-md">
                    <span class="text-on-surface-variant">Subtotal</span>
                    <span id="ringkasan-subtotal" class="tabular-nums text-on-surface">Rp 0</span>
                </div>

                {{-- Potongan poin (J2a): hanya kalau member dipilih --}}
                <div id="kotak-poin" class="hidden flex-col gap-1">
                    <label class="flex items-center justify-between gap-2 cursor-pointer">
                        <span class="flex items-center gap-2 text-body-md text-on-surface">
                            <input type="checkbox" id="pakai-poin" class="w-4 h-4 accent-primary">
                            Pakai poin
                        </span>
                        <span id="ringkasan-potongan" class="tabular-nums text-body-md text-primary-dark">−Rp 0</span>
                    </label>
                    <div id="isian-poin" class="hidden items-center gap-2">
                        <input type="number" id="jumlah-poin" min="{{ $pengaturan['minimal_tukar_poin'] }}" step="1" inputmode="numeric" class="w-24 rounded border border-outline bg-white px-2 py-1 text-body-md text-right tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" aria-label="Jumlah poin dipakai">
                        <span class="text-body-sm text-on-surface-variant">poin · maks <span id="poin-maks" class="tabular-nums">0</span></span>
                        <button type="button" id="poin-semua" class="ml-auto text-label-md text-primary hover:underline">Pakai maks</button>
                    </div>
                    <p id="poin-info" class="text-body-sm text-on-surface-variant"></p>
                </div>

                <div class="flex items-end justify-between border-t border-accent/40 pt-2">
                    <span class="text-label-lg text-primary-dark">Total</span>
                    <span id="ringkasan-total" class="font-display text-headline-lg text-primary-dark tabular-nums">Rp 0</span>
                </div>
            </div>

            <div class="p-4 pt-3 bg-cream">
                <button type="button" id="tombol-bayar" disabled class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded bg-primary text-white text-label-lg transition-colors duration-state-change hover:bg-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-primary">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">payments</span>
                    <span>Bayar <span id="label-bayar" class="tabular-nums"></span></span>
                    <kbd class="hidden lg:inline ml-1 px-1.5 py-0.5 rounded-sm bg-white/20 text-label-sm">F9</kbd>
                </button>
                <p id="pesan-bayar" class="hidden pt-2 text-body-sm text-danger text-center" role="alert"></p>
            </div>
        </aside>

        {{-- Bar keranjang (HP) --}}
        <div class="md:hidden fixed inset-x-0 bottom-16 z-20 px-4 pb-2">
            <button type="button" id="buka-keranjang" class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-md bg-primary-dark text-white shadow-header">
                <span class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">shopping_cart</span>
                    <span class="text-label-lg">Lihat Keranjang</span>
                    <span id="bar-jumlah" class="text-body-sm text-mint tabular-nums">0 item</span>
                </span>
                <span id="bar-total" class="font-display text-title-md tabular-nums">Rp 0</span>
            </button>
        </div>
    </div>

    {{-- ================= Modal member ================= --}}
    <div id="modal-member" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-modal-member">
        <div class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md max-h-[90dvh] overflow-y-auto p-5 shadow-header flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="judul-modal-member" class="font-display text-headline-md text-primary-dark">Pilih Member</h2>
                <button type="button" data-tutup-modal class="p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
                </button>
            </div>
            <label class="flex flex-col gap-1">
                <span class="text-label-md text-primary-dark">Nomor HP member</span>
                <input type="tel" id="cari-member" inputmode="tel" autocomplete="off" placeholder="Ketik minimal 4 angka, mis. 0812…" class="{{ $input }} tabular-nums">
            </label>
            <ul id="hasil-member" class="flex flex-col divide-y divide-outline-variant rounded-md border border-outline-variant empty:hidden"></ul>
            <p id="member-kosong" class="hidden text-body-sm text-on-surface-variant">Nomor belum terdaftar. Daftarkan sebagai member baru di bawah.</p>

            {{-- Daftar member walk-in (A5): tanpa password; pelanggan bisa membuat password sendiri nanti --}}
            <details id="daftar-member" class="group rounded-md border border-outline-variant">
                <summary class="list-none cursor-pointer px-3 py-2.5 flex items-center justify-between text-label-lg text-primary">
                    <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">person_add</span>Daftarkan member baru</span>
                    <span class="material-symbols-outlined text-[20px] transition-transform duration-state-change group-open:rotate-180" aria-hidden="true">expand_more</span>
                </summary>
                {{-- POST JSON → member baru (peran pelanggan, tanpa password) --}}
                <form id="form-member-baru" method="POST" action="{{ route('kasir.member.store') }}" class="px-3 pb-3 flex flex-col gap-3" novalidate>
                    @csrf
                    <label class="flex flex-col gap-1">
                        <span class="text-label-md text-primary-dark">Nama <span class="text-danger">*</span></span>
                        <input type="text" name="nama" id="member-baru-nama" required maxlength="100" class="{{ $input }}">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-label-md text-primary-dark">No. HP <span class="text-danger">*</span></span>
                        <input type="tel" name="no_hp" id="member-baru-hp" required maxlength="20" inputmode="tel" class="{{ $input }} tabular-nums">
                    </label>
                    <p id="member-baru-pesan" class="hidden text-body-sm text-danger" role="alert"></p>
                    <button type="submit" class="self-end inline-flex items-center gap-1 px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">Simpan & Pilih</button>
                </form>
            </details>
        </div>
    </div>

    {{-- ================= Modal bayar ================= --}}
    <div id="modal-bayar" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-modal-bayar">
        {{-- PenjualanService::buatDariKasir(): DB::transaction, lock varian (+ saldo poin), tolak jika stok kurang, snapshot harga --}}
        <form id="form-bayar" method="POST" action="{{ route('kasir.penjualan.store') }}" class="w-full sm:max-w-lg bg-white rounded-t-lg sm:rounded-md max-h-[92dvh] overflow-y-auto p-5 shadow-header flex flex-col gap-4">
            @csrf
            {{-- Token sekali pakai: klik dua kali / kirim ulang tidak membuat transaksi kedua --}}
            <input type="hidden" name="token_form" value="{{ $tokenForm }}">
            <div id="input-tersembunyi"></div>

            <div class="flex items-center justify-between gap-2">
                <h2 id="judul-modal-bayar" class="font-display text-headline-md text-primary-dark">Pembayaran</h2>
                <button type="button" data-tutup-modal class="p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
                </button>
            </div>

            <div class="rounded-md bg-mint px-4 py-3 flex items-center justify-between gap-3">
                <span class="text-body-md text-on-surface-variant">Total tagihan</span>
                <span id="bayar-total" class="font-display text-headline-lg text-primary-dark tabular-nums">Rp 0</span>
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend class="text-label-md text-primary-dark pb-1">Metode bayar</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['tunai' => ['Tunai', 'payments'], 'qris' => ['QRIS', 'qr_code_2'], 'transfer' => ['Transfer', 'account_balance']] as $m => [$lbl, $ikon])
                        <label class="flex flex-col items-center gap-1 rounded-md border-2 border-outline-variant py-2.5 cursor-pointer transition-colors duration-state-change hover:bg-mint has-[:checked]:border-primary has-[:checked]:bg-mint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                            <input type="radio" name="metode" value="{{ $m }}" class="input-metode sr-only" @checked($loop->first)>
                            <span class="material-symbols-outlined text-[24px] text-primary-dark" aria-hidden="true">{{ $ikon }}</span>
                            <span class="text-label-lg text-on-surface">{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- Tunai --}}
            <div id="panel-tunai" class="flex flex-col gap-3">
                <label class="flex flex-col gap-1">
                    <span class="text-label-md text-primary-dark">Uang diterima</span>
                    <span class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-body-lg text-on-surface-variant">Rp</span>
                        {{-- Catatan backend: format "100.000"; buang titik sebelum validasi integer --}}
                        <input type="text" id="uang-diterima" name="uang_diterima" inputmode="numeric" autocomplete="off" class="w-full rounded border-2 border-primary bg-white pl-11 pr-3 py-3 text-headline-md font-display text-on-surface tabular-nums focus:outline-none focus:ring-2 focus:ring-primary">
                    </span>
                </label>
                <div id="uang-cepat" class="flex flex-wrap gap-2"></div>
                <div class="rounded-md bg-cream px-4 py-3 flex items-center justify-between gap-3">
                    <span class="text-label-lg text-primary-dark">Kembalian</span>
                    <span id="kembalian" class="font-display text-headline-lg text-primary-dark tabular-nums">Rp 0</span>
                </div>
            </div>

            {{-- QRIS --}}
            <div id="panel-qris" class="hidden flex-col gap-3">
                @if ($urlQris)
                    <img src="{{ $urlQris }}" alt="QRIS toko" class="self-center w-48 h-48 object-contain rounded-md border border-outline-variant bg-white p-2">
                    <p class="rounded-md bg-mint px-3 py-2 text-body-md text-on-surface">Minta pelanggan memindai QRIS di atas (atau di meja kasir) sebesar <strong id="qris-nominal" class="tabular-nums"></strong>. Cek notifikasi dana masuk di HP toko sebelum menyelesaikan.</p>
                @else
                    <p class="rounded-md bg-mint px-3 py-2 text-body-md text-on-surface">Minta pelanggan memindai QRIS toko di meja kasir sebesar <strong id="qris-nominal" class="tabular-nums"></strong>. Cek notifikasi dana masuk di HP toko sebelum menyelesaikan.</p>
                @endif
                <label class="flex items-start gap-2 text-body-md text-on-surface cursor-pointer">
                    <input type="checkbox" class="cek-dana mt-0.5 w-4 h-4 accent-primary shrink-0">
                    Dana QRIS sudah masuk sesuai nominal.
                </label>
            </div>

            {{-- Transfer --}}
            <div id="panel-transfer" class="hidden flex-col gap-3">
                <div class="rounded-md bg-mint px-3 py-2 flex flex-col gap-0.5">
                    <span class="text-body-sm text-on-surface-variant">Transfer ke rekening toko</span>
                    <span class="text-label-lg text-on-surface">{{ $rekening['bank'] }} · <span class="font-mono">{{ $rekening['nomor'] }}</span></span>
                    <span class="text-body-sm text-on-surface-variant">a.n. {{ $rekening['atas_nama'] }}</span>
                </div>
                <label class="flex items-start gap-2 text-body-md text-on-surface cursor-pointer">
                    <input type="checkbox" class="cek-dana mt-0.5 w-4 h-4 accent-primary shrink-0">
                    Transfer sudah masuk sesuai nominal (dicek di HP toko / m-banking).
                </label>
            </div>

            <p id="bayar-pesan" class="hidden rounded-md bg-danger-container px-3 py-2 text-body-sm text-on-danger-container" role="alert"></p>

            <div class="grid grid-cols-2 gap-2">
                <button type="button" data-tutup-modal class="px-3 py-3 rounded border border-outline text-label-lg text-on-surface hover:bg-mint transition-colors duration-state-change">Batal</button>
                <button type="submit" id="selesaikan" disabled class="inline-flex items-center justify-center gap-1 px-3 py-3 rounded bg-primary text-white text-label-lg transition-colors duration-state-change hover:bg-primary-dark disabled:opacity-40 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
                    Selesaikan
                </button>
            </div>
        </form>
    </div>

    {{-- ================= Modal sukses ================= --}}
    <div id="modal-sukses" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-sukses">
        <div class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md p-6 shadow-header flex flex-col items-center gap-3 text-center">
            <span class="w-14 h-14 rounded-full bg-primary-container text-primary-dark flex items-center justify-center" aria-hidden="true">
                <span class="material-symbols-outlined text-[32px]" style="font-variation-settings: 'FILL' 1;">check_circle</span>
            </span>
            <h2 id="judul-sukses" class="font-display text-headline-md text-primary-dark">Transaksi Berhasil</h2>
            <p class="font-mono text-mono-sm text-on-surface-variant" id="sukses-faktur"></p>
            <dl class="w-full rounded-md bg-mint px-4 py-3 grid grid-cols-2 gap-y-1 text-body-md text-left">
                <dt class="text-on-surface-variant">Total</dt><dd id="sukses-total" class="text-right tabular-nums text-on-surface"></dd>
                <dt class="text-on-surface-variant">Metode</dt><dd id="sukses-metode" class="text-right text-on-surface"></dd>
                <dt class="text-label-lg text-primary-dark">Kembalian</dt><dd id="sukses-kembalian" class="text-right font-display text-headline-md text-primary-dark tabular-nums"></dd>
            </dl>
            <div class="w-full grid grid-cols-2 gap-2">
                {{-- href diisi JS dari data transaksi (route kasir.struk); tautan WA memakai signed URL struk digital --}}
                <a id="sukses-struk" href="#" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1 px-3 py-2.5 rounded border border-primary text-label-lg text-primary hover:bg-cream transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
                    Cetak Struk
                </a>
                <a id="sukses-wa" href="#" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1 px-3 py-2.5 rounded border border-primary text-label-lg text-primary hover:bg-cream transition-colors duration-state-change aria-disabled:opacity-40 aria-disabled:pointer-events-none">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span>
                    Kirim WA
                </a>
            </div>
            <button type="button" id="transaksi-baru" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add_shopping_cart</span>
                Transaksi Baru
            </button>
        </div>
    </div>

    {{-- Template baris keranjang --}}
    <template id="tpl-baris">
        <li class="baris px-4 py-3 flex flex-col gap-2">
            <div class="flex items-start justify-between gap-2">
                <div class="flex flex-col min-w-0">
                    <span class="baris-nama text-label-lg text-on-surface"></span>
                    <span class="flex items-center gap-1 text-body-sm text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]" aria-hidden="true" title="Harga terkunci">lock</span>
                        <span class="baris-harga tabular-nums"></span>
                    </span>
                </div>
                <button type="button" class="baris-hapus p-1 rounded text-danger hover:bg-danger-container shrink-0" aria-label="Hapus item">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <select class="baris-satuan hidden rounded border border-outline bg-white px-2 py-1.5 text-body-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" aria-label="Satuan"></select>
                <span class="baris-satuan-tunggal text-body-sm text-on-surface-variant"></span>
                <div class="ml-auto flex items-center rounded border border-outline overflow-hidden">
                    <button type="button" class="baris-kurang w-9 h-9 flex items-center justify-center text-primary-dark hover:bg-mint" aria-label="Kurangi">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">remove</span>
                    </button>
                    <input type="number" min="1" step="1" inputmode="numeric" class="baris-jumlah w-12 h-9 border-x border-outline text-center text-body-md tabular-nums focus:outline-none focus:bg-mint [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none" aria-label="Jumlah">
                    <button type="button" class="baris-tambah w-9 h-9 flex items-center justify-center text-primary-dark hover:bg-mint" aria-label="Tambah">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                    </button>
                </div>
                <span class="baris-subtotal w-24 text-right text-label-lg text-primary-dark tabular-nums"></span>
            </div>
            <p class="baris-error hidden text-body-sm text-danger" role="alert"></p>
        </li>
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Grid awal dari server; varian lain ditambahkan dari endpoint cari. Stok & harga final tetap dicek server saat simpan.
            const VARIAN = @json($varianKasir);
            const ATURAN = @json($pengaturan);
            const TRANSAKSI_BARU = @json($transaksiBaru);
            const URL_CARI_VARIAN = @json(route('kasir.varian.cari'));
            const URL_CARI_MEMBER = @json(route('kasir.member.cari'));
            const CSRF = document.querySelector('#form-bayar input[name="_token"]').value;
            const KUNCI_SIMPAN = 'sh-kasir-keranjang';

            const $ = (id) => document.getElementById(id);
            const rupiah = (n) => 'Rp ' + (n || 0).toLocaleString('id-ID');
            const angka = (s) => Number(String(s).replace(/\D/g, '')) || 0;
            const cariVarian = (id) => VARIAN.find((v) => v.id === id);
            const cariSatuan = (v, sid) => v.satuan.find((s) => s.id === sid);
            const satuanUtama = (v) => v.satuan.find((s) => s.utama) || v.satuan[0];
            const punyaBarcode = (s, kode) => (s.barcodes || [s.barcode]).includes(kode);
            const ambilJson = (url) => fetch(url, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : []));

            // Varian dari server ditambahkan ke VARIAN (data lama diganti yang terbaru) dan ke grid kalau belum ada kartunya
            function gabungVarian(daftar) {
                daftar.forEach((v) => {
                    const i = VARIAN.findIndex((x) => x.id === v.id);
                    if (i >= 0) VARIAN[i] = v; else VARIAN.push(v);
                    if (!document.querySelector('.tombol-produk[data-varian="' + v.id + '"]')) $('grid-produk').appendChild(buatKartu(v));
                });
            }

            // Kartu grid untuk varian hasil cari (markup sama dengan kartu Blade di atas)
            function buatKartu(v) {
                const u = satuanUtama(v);
                const lain = v.satuan.filter((s) => s.id !== u.id);
                const habis = v.stok <= 0;
                const menipis = !habis && v.stok <= v.stok_minimum;
                const li = document.createElement('li');
                li.className = 'kartu-produk';
                li.dataset.kategori = v.kategori_id ?? '';
                li.dataset.cari = (v.nama + ' ' + v.ukuran + ' ' + v.sku).toLowerCase();
                li.innerHTML = '<button type="button" class="tombol-produk w-full h-full text-left bg-white rounded-md shadow-card p-3 flex flex-col gap-1.5 border-2 border-transparent transition-colors duration-state-change hover:border-primary focus-visible:outline-none focus-visible:border-primary disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:border-transparent">'
                    + '<span class="flex items-start justify-between gap-2"><span class="text-label-lg text-on-surface leading-snug"><span class="k-nama"></span> <span class="k-ukuran text-primary-dark"></span></span></span>'
                    + '<span class="k-sku font-mono text-mono-sm text-on-surface-variant"></span>'
                    + '<span class="mt-auto flex flex-col gap-0.5"><span class="text-title-md text-primary-dark tabular-nums"><span class="k-harga"></span> <span class="k-satuan text-body-sm text-on-surface-variant font-normal"></span></span><span class="k-lain text-body-sm text-on-surface-variant truncate"></span></span>'
                    + '<span class="flex"><span class="k-stok inline-flex items-center justify-center rounded-full font-semibold tabular-nums whitespace-nowrap shrink-0 px-2 py-0.5 text-label-sm"></span></span></button>';
                const b = li.firstElementChild;
                b.dataset.varian = v.id;
                b.disabled = habis;
                b.querySelector('.k-nama').textContent = v.nama;
                b.querySelector('.k-ukuran').textContent = v.ukuran;
                b.querySelector('.k-sku').textContent = v.sku;
                b.querySelector('.k-harga').textContent = rupiah(u.harga);
                b.querySelector('.k-satuan').textContent = '/ ' + u.nama;
                if (lain.length) b.querySelector('.k-lain').textContent = '+ ' + lain[0].nama + ' ' + rupiah(lain[0].harga) + (lain.length > 1 ? ' …' : '');
                else b.querySelector('.k-lain').remove();
                const st = b.querySelector('.k-stok');
                st.textContent = habis ? 'Habis' : 'Stok ' + v.stok;
                st.classList.add(...(habis ? ['bg-danger', 'text-white'] : menipis ? ['bg-accent', 'text-on-accent'] : ['bg-mint', 'text-primary-dark']));
                return li;
            }

            // ---------- State ----------
            let keranjang = [];   // [{varian_id, satuan_id, jumlah}]
            let member = null;    // {id, nama, no_hp, saldo_poin}
            let poinDipakai = 0;

            function simpan() {
                sessionStorage.setItem(KUNCI_SIMPAN, JSON.stringify({ keranjang, member, poinDipakai, pakai: $('pakai-poin').checked }));
            }
            function muat() {
                try {
                    const d = JSON.parse(sessionStorage.getItem(KUNCI_SIMPAN) || 'null');
                    if (!d) return;
                    // Buang item yang varian/satuannya sudah tidak ada (mis. dinonaktifkan owner)
                    keranjang = (d.keranjang || []).filter((b) => { const v = cariVarian(b.varian_id); return v && cariSatuan(v, b.satuan_id); });
                    member = d.member || null;
                    poinDipakai = d.poinDipakai || 0;
                    $('pakai-poin').checked = !!d.pakai;
                } catch (e) { sessionStorage.removeItem(KUNCI_SIMPAN); }
            }

            // ---------- Pencarian & scan ----------
            const cari = $('cari-produk');
            const cariPesan = $('cari-pesan');
            let kategoriAktif = '';

            function adaModalTerbuka() {
                return ['modal-member', 'modal-bayar', 'modal-sukses'].some((id) => !$(id).classList.contains('hidden'));
            }
            function fokusCari() {
                if (!adaModalTerbuka() && window.matchMedia('(min-width: 768px)').matches) cari.focus();
            }

            function saringGrid() {
                const q = cari.value.trim().toLowerCase();
                let tampil = 0;
                document.querySelectorAll('.kartu-produk').forEach((k) => {
                    const v = cariVarian(Number(k.querySelector('.tombol-produk').dataset.varian));
                    const cocokTeks = !q || k.dataset.cari.includes(q) || v.satuan.some((s) => punyaBarcode(s, q));
                    const cocokKat = !kategoriAktif || k.dataset.kategori === kategoriAktif;
                    k.hidden = !(cocokTeks && cocokKat);
                    if (!k.hidden) tampil++;
                });
                $('grid-kosong').classList.toggle('hidden', tampil > 0);
            }

            function tampilPesanCari(teks) {
                cariPesan.textContent = teks;
                cariPesan.classList.toggle('hidden', !teks);
            }

            // Ketik ≥ 2 huruf → cari juga ke server (produk yang belum ada di grid awal), jeda 300 ms
            let timerCari = null;
            cari.addEventListener('input', function () {
                tampilPesanCari('');
                saringGrid();
                clearTimeout(timerCari);
                const q = cari.value.trim();
                if (q.length < 2) return;
                timerCari = setTimeout(async () => {
                    const hasil = await ambilJson(URL_CARI_VARIAN + '?q=' + encodeURIComponent(q));
                    if (cari.value.trim() !== q) return; // sudah diketik ulang
                    gabungVarian(hasil);
                    saringGrid();
                }, 300);
            });

            // Scanner USB: kode lalu Enter. Barcode cocok → satuan sesuai barcode itu (eceran/renceng beda kode, C1).
            function cocokPersis(q) {
                for (const v of VARIAN) {
                    const s = v.satuan.find((x) => punyaBarcode(x, q));
                    if (s) return [v, s];
                }
                const sku = VARIAN.find((v) => v.sku.toLowerCase() === q.toLowerCase());
                return sku ? [sku, satuanUtama(sku)] : null;
            }

            cari.addEventListener('keydown', async function (e) {
                if (e.key !== 'Enter') return;
                e.preventDefault();
                const q = cari.value.trim();
                if (!q) return;
                let persis = cocokPersis(q);
                if (!persis) {
                    // Barcode/SKU belum ada di grid → tanya server
                    clearTimeout(timerCari);
                    gabungVarian(await ambilJson(URL_CARI_VARIAN + '?q=' + encodeURIComponent(q)));
                    saringGrid();
                    persis = cocokPersis(q);
                }
                if (persis) return tambah(persis[0], persis[1]);
                const terlihat = [...document.querySelectorAll('.kartu-produk:not([hidden]) .tombol-produk:not(:disabled)')];
                if (terlihat.length === 1) return tambah(cariVarian(Number(terlihat[0].dataset.varian)));
                tampilPesanCari(terlihat.length ? 'Ada beberapa produk cocok, klik salah satu.' : 'Barcode atau produk "' + q + '" tidak ditemukan.');
                cari.select();
            });

            document.querySelectorAll('.chip-kategori').forEach((chip) => chip.addEventListener('click', function () {
                document.querySelectorAll('.chip-kategori').forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
                kategoriAktif = chip.dataset.kategori;
                saringGrid();
                fokusCari();
            }));

            $('grid-produk').addEventListener('click', function (e) {
                const b = e.target.closest('.tombol-produk');
                if (b && !b.disabled) tambah(cariVarian(Number(b.dataset.varian)));
            });

            // ---------- Keranjang ----------
            // Stok dipakai per varian = Σ jumlah × isi semua baris varian itu (D1: stok satuan terkecil)
            const stokTerpakai = (varianId, kecualiIndex = -1) => keranjang.reduce((t, b, i) => {
                if (b.varian_id !== varianId || i === kecualiIndex) return t;
                return t + b.jumlah * cariSatuan(cariVarian(b.varian_id), b.satuan_id).isi;
            }, 0);

            function tambah(v, s) {
                s = s || satuanUtama(v);
                cari.value = '';
                saringGrid();
                if (v.stok <= 0) {
                    tampilPesanCari(v.nama + ' ' + v.ukuran + ' stoknya habis.');
                    return;
                }
                if (stokTerpakai(v.id) + s.isi > v.stok) {
                    tampilPesanCari('Stok ' + v.nama + ' ' + v.ukuran + ' tinggal ' + v.stok + ' pcs, tidak cukup untuk ' + s.nama + '.');
                    return;
                }
                tampilPesanCari('');
                const i = keranjang.findIndex((b) => b.varian_id === v.id && b.satuan_id === s.id);
                if (i >= 0) keranjang[i].jumlah++;
                else keranjang.push({ varian_id: v.id, satuan_id: s.id, jumlah: 1 });
                render(i >= 0 ? i : keranjang.length - 1);
                fokusCari();
            }

            const daftar = $('daftar-keranjang');
            const tpl = $('tpl-baris');

            function render(sorot = -1) {
                daftar.innerHTML = '';
                keranjang.forEach((b, i) => {
                    const v = cariVarian(b.varian_id);
                    const s = cariSatuan(v, b.satuan_id);
                    const li = tpl.content.firstElementChild.cloneNode(true);
                    li.dataset.i = i;
                    li.querySelector('.baris-nama').textContent = v.nama + ' ' + v.ukuran;
                    li.querySelector('.baris-harga').textContent = rupiah(s.harga) + ' / ' + s.nama;
                    const sel = li.querySelector('.baris-satuan');
                    if (v.satuan.length > 1) {
                        sel.classList.remove('hidden');
                        v.satuan.forEach((x) => sel.add(new Option(x.nama, x.id, false, x.id === s.id)));
                    } else {
                        li.querySelector('.baris-satuan-tunggal').textContent = s.nama;
                    }
                    li.querySelector('.baris-jumlah').value = b.jumlah;
                    li.querySelector('.baris-subtotal').textContent = rupiah(b.jumlah * s.harga);
                    const sisaBoleh = v.stok - stokTerpakai(v.id, i);
                    if (b.jumlah * s.isi > sisaBoleh) {
                        const err = li.querySelector('.baris-error');
                        err.textContent = 'Melebihi stok: sisa ' + sisaBoleh + ' pcs untuk baris ini (' + s.nama + ' = ' + s.isi + ' pcs).';
                        err.classList.remove('hidden');
                        li.classList.add('bg-danger-container/40');
                    }
                    li.querySelector('.baris-tambah').disabled = (b.jumlah + 1) * s.isi > sisaBoleh;
                    if (i === sorot) {
                        li.classList.add('bg-cream');
                        setTimeout(() => li.classList.remove('bg-cream'), 600);
                    }
                    daftar.appendChild(li);
                });
                if (sorot >= 0) daftar.children[sorot]?.scrollIntoView({ block: 'nearest' });
                hitung();
                simpan();
            }

            daftar.addEventListener('click', function (e) {
                const li = e.target.closest('.baris');
                if (!li) return;
                const i = Number(li.dataset.i);
                if (e.target.closest('.baris-hapus')) keranjang.splice(i, 1);
                else if (e.target.closest('.baris-tambah')) keranjang[i].jumlah++;
                else if (e.target.closest('.baris-kurang')) {
                    if (keranjang[i].jumlah > 1) keranjang[i].jumlah--;
                    else keranjang.splice(i, 1);
                } else return;
                render();
                fokusCari();
            });

            daftar.addEventListener('change', function (e) {
                const li = e.target.closest('.baris');
                if (!li) return;
                const i = Number(li.dataset.i);
                if (e.target.matches('.baris-jumlah')) {
                    const n = Math.floor(Number(e.target.value));
                    if (n >= 1) keranjang[i].jumlah = n; else keranjang.splice(i, 1);
                } else if (e.target.matches('.baris-satuan')) {
                    const sid = Number(e.target.value);
                    const dobel = keranjang.findIndex((b, j) => j !== i && b.varian_id === keranjang[i].varian_id && b.satuan_id === sid);
                    if (dobel >= 0) { keranjang[dobel].jumlah += keranjang[i].jumlah; keranjang.splice(i, 1); }
                    else keranjang[i].satuan_id = sid;
                }
                render();
            });
            daftar.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.matches('.baris-jumlah')) { e.preventDefault(); e.target.blur(); fokusCari(); }
            });

            $('kosongkan').addEventListener('click', function () {
                if (keranjang.length && confirm('Kosongkan keranjang?')) {
                    keranjang = [];
                    render();
                    fokusCari();
                }
            });

            // ---------- Total & poin ----------
            function hitungAngka() {
                const subtotal = keranjang.reduce((t, b) => t + b.jumlah * cariSatuan(cariVarian(b.varian_id), b.satuan_id).harga, 0);
                const potongan = $('pakai-poin').checked && member ? poinDipakai * ATURAN.nilai_poin_rupiah : 0;
                return { subtotal, potongan, total: Math.max(0, subtotal - potongan) };
            }

            function poinMaks(subtotal) {
                return member ? Math.min(member.saldo_poin, Math.floor(subtotal / ATURAN.nilai_poin_rupiah)) : 0;
            }

            function validasiPoin(subtotal) {
                if (!member || !$('pakai-poin').checked) return '';
                const maks = poinMaks(subtotal);
                if (!Number.isInteger(poinDipakai) || poinDipakai < ATURAN.minimal_tukar_poin) return 'Minimal ' + ATURAN.minimal_tukar_poin + ' poin.';
                if (poinDipakai > member.saldo_poin) return 'Melebihi saldo poin.';
                if (poinDipakai > maks) return 'Potongan tidak boleh melebihi total belanja (maks ' + maks + ' poin).';
                return '';
            }

            function hitung() {
                const { subtotal, potongan, total } = hitungAngka();
                const jml = keranjang.reduce((t, b) => t + b.jumlah, 0);
                const adaErrorStok = keranjang.some((b, i) => {
                    const v = cariVarian(b.varian_id);
                    return b.jumlah * cariSatuan(v, b.satuan_id).isi > v.stok - stokTerpakai(v.id, i);
                });

                $('jumlah-item').textContent = jml + ' item';
                $('bar-jumlah').textContent = jml + ' item';
                $('bar-total').textContent = rupiah(total);
                $('keranjang-kosong').classList.toggle('hidden', keranjang.length > 0);
                $('kosongkan').disabled = keranjang.length === 0;
                $('ringkasan-subtotal').textContent = rupiah(subtotal);
                $('ringkasan-total').textContent = rupiah(total);
                $('label-bayar').textContent = keranjang.length ? rupiah(total) : '';

                // Poin
                const kotakPoin = $('kotak-poin');
                kotakPoin.classList.toggle('hidden', !member);
                kotakPoin.classList.toggle('flex', !!member);
                let errPoin = '';
                if (member) {
                    const cukup = member.saldo_poin >= ATURAN.minimal_tukar_poin;
                    $('pakai-poin').disabled = !cukup;
                    if (!cukup) $('pakai-poin').checked = false;
                    const pakai = $('pakai-poin').checked;
                    $('isian-poin').classList.toggle('hidden', !pakai);
                    $('isian-poin').classList.toggle('flex', pakai);
                    $('poin-maks').textContent = poinMaks(subtotal);
                    $('jumlah-poin').max = poinMaks(subtotal);
                    $('ringkasan-potongan').textContent = '−' + rupiah(potongan);
                    errPoin = validasiPoin(subtotal);
                    $('poin-info').textContent = !cukup
                        ? 'Saldo ' + member.saldo_poin + ' poin, belum mencapai minimal tukar ' + ATURAN.minimal_tukar_poin + ' poin.'
                        : (errPoin || (pakai ? '1 poin = ' + rupiah(ATURAN.nilai_poin_rupiah) + '. Sisa saldo setelah transaksi: ' + (member.saldo_poin - poinDipakai) + ' poin.' : 'Saldo bisa dipakai sebagai potongan belanja.'));
                    $('poin-info').classList.toggle('text-danger', !!errPoin);
                }

                let alasan = '';
                if (adaErrorStok) alasan = 'Ada item yang melebihi stok.';
                else if (errPoin) alasan = 'Periksa jumlah poin.';
                $('pesan-bayar').textContent = alasan;
                $('pesan-bayar').classList.toggle('hidden', !alasan || !keranjang.length);
                $('tombol-bayar').disabled = !keranjang.length || !!alasan;
            }

            $('pakai-poin').addEventListener('change', function () {
                const { subtotal } = hitungAngka();
                // Default: pakai poin sebanyak mungkin (dibatasi saldo & total belanja); kasir bisa mengurangi
                if (this.checked && !poinDipakai) poinDipakai = poinMaks(subtotal);
                $('jumlah-poin').value = poinDipakai;
                hitung(); simpan();
            });
            $('jumlah-poin').addEventListener('input', function () { poinDipakai = Math.floor(Number(this.value)) || 0; hitung(); simpan(); });
            $('poin-semua').addEventListener('click', function () {
                poinDipakai = poinMaks(hitungAngka().subtotal);
                $('jumlah-poin').value = poinDipakai;
                hitung(); simpan();
            });

            // ---------- Member ----------
            function tampilMember() {
                $('kotak-pilih-member').classList.toggle('hidden', !!member);
                $('member-terpilih').classList.toggle('hidden', !member);
                $('member-terpilih').classList.toggle('flex', !!member);
                if (member) {
                    $('member-nama').textContent = member.nama;
                    $('member-hp').textContent = member.no_hp;
                    $('member-saldo').textContent = member.saldo_poin;
                    $('jumlah-poin').value = poinDipakai || '';
                } else {
                    $('pakai-poin').checked = false;
                    poinDipakai = 0;
                }
                hitung(); simpan();
            }

            function pilihMember(m) {
                member = m;
                poinDipakai = 0;
                $('pakai-poin').checked = false;
                tutupModal('modal-member');
                tampilMember();
            }

            const hasilMember = $('hasil-member');
            let timerMember = null;
            $('cari-member').addEventListener('input', function () {
                const input = this;
                const d = input.value.replace(/\D/g, '');
                clearTimeout(timerMember);
                hasilMember.innerHTML = '';
                $('member-kosong').classList.add('hidden');
                if (d.length < 4) return;
                timerMember = setTimeout(async () => {
                const cocok = await ambilJson(URL_CARI_MEMBER + '?no_hp=' + encodeURIComponent(d));
                if (input.value.replace(/\D/g, '') !== d) return; // sudah diketik ulang
                hasilMember.innerHTML = '';
                if (!cocok.length) {
                    $('member-kosong').classList.remove('hidden');
                    $('member-baru-hp').value = input.value;
                    return;
                }
                cocok.forEach((m) => {
                    const li = document.createElement('li');
                    li.innerHTML = '<button type="button" class="w-full px-3 py-2.5 flex items-center justify-between gap-3 text-left hover:bg-mint"><span class="flex flex-col"><span class="text-label-lg text-on-surface"></span><span class="text-body-sm text-on-surface-variant tabular-nums"></span></span><span class="text-label-md text-primary-dark tabular-nums shrink-0"></span></button>';
                    const b = li.firstElementChild;
                    b.children[0].children[0].textContent = m.nama;
                    b.children[0].children[1].textContent = m.no_hp;
                    b.children[1].textContent = m.saldo_poin + ' poin';
                    b.addEventListener('click', () => pilihMember(m));
                    hasilMember.appendChild(li);
                });
                }, 250);
            });

            $('form-member-baru').addEventListener('submit', async function (e) {
                e.preventDefault();
                const form = this;
                const nama = $('member-baru-nama').value.trim();
                const hp = $('member-baru-hp').value.trim();
                const pesan = $('member-baru-pesan');
                const tampil = (t) => { pesan.textContent = t; pesan.classList.toggle('hidden', !t); };
                if (!nama || !hp) return tampil('Nama dan nomor HP wajib diisi.');
                if (!/^(\+62|0)8[0-9\-\s]{7,15}$/.test(hp)) return tampil('Nomor HP tidak valid (mulai 08 atau +62).');
                tampil('');
                const tombol = form.querySelector('button[type="submit"]');
                tombol.disabled = true;
                try {
                    const r = await fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify({ nama, no_hp: hp }),
                    });
                    const d = await r.json();
                    if (!r.ok) return tampil(Object.values(d.errors || {}).flat()[0] || d.message || 'Gagal menyimpan member.');
                    pilihMember(d);
                    form.reset();
                    $('daftar-member').open = false;
                } catch (err) {
                    tampil('Koneksi gagal. Coba lagi.');
                } finally {
                    tombol.disabled = false;
                }
            });

            $('pilih-member').addEventListener('click', () => bukaModal('modal-member', 'cari-member'));
            $('ganti-member').addEventListener('click', () => bukaModal('modal-member', 'cari-member'));
            $('lepas-member').addEventListener('click', function () { member = null; tampilMember(); fokusCari(); });

            // ---------- Modal umum ----------
            let pemicuModal = null;
            function bukaModal(id, fokusId) {
                pemicuModal = document.activeElement;
                $(id).classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                setTimeout(() => (fokusId ? $(fokusId) : $(id).querySelector('button, input'))?.focus(), 30);
            }
            function tutupModal(id) {
                $(id).classList.add('hidden');
                if (!adaModalTerbuka()) document.body.classList.remove('overflow-hidden');
                pemicuModal?.focus?.();
                fokusCari();
            }
            document.querySelectorAll('[data-tutup-modal]').forEach((b) => b.addEventListener('click', () => tutupModal(b.closest('[role="dialog"]').id)));
            ['modal-member', 'modal-bayar'].forEach((id) => $(id).addEventListener('click', (e) => { if (e.target.id === id) tutupModal(id); }));

            // ---------- Bayar ----------
            const formBayar = $('form-bayar');
            const uang = $('uang-diterima');

            function metodeAktif() { return formBayar.querySelector('.input-metode:checked').value; }

            function sinkronMetode() {
                const m = metodeAktif();
                ['tunai', 'qris', 'transfer'].forEach((x) => {
                    $('panel-' + x).classList.toggle('hidden', x !== m);
                    $('panel-' + x).classList.toggle('flex', x === m);
                });
                formBayar.querySelectorAll('.cek-dana').forEach((c) => { c.checked = false; });
                cekBayar();
                if (m === 'tunai') uang.focus();
            }

            function uangCepat(total) {
                const set = new Set([total]);
                [5000, 10000, 20000, 50000, 100000].forEach((p) => set.add(Math.ceil(total / p) * p));
                return [...set].filter((n) => n >= total).sort((a, b) => a - b).slice(0, 5);
            }

            function cekBayar() {
                const { total } = hitungAngka();
                const m = metodeAktif();
                let ok = keranjang.length > 0;
                if (m === 'tunai') {
                    const terima = angka(uang.value);
                    $('kembalian').textContent = terima >= total ? rupiah(terima - total) : '—';
                    ok = ok && terima >= total;
                } else {
                    ok = ok && !!formBayar.querySelector('#panel-' + m + ' .cek-dana:checked');
                }
                $('selesaikan').disabled = !ok;
            }

            function bukaBayar() {
                if ($('tombol-bayar').disabled) return;
                const { total } = hitungAngka();
                $('bayar-total').textContent = rupiah(total);
                $('qris-nominal').textContent = rupiah(total);
                $('bayar-pesan').classList.add('hidden');
                uang.value = '';
                const wadah = $('uang-cepat');
                wadah.innerHTML = '';
                uangCepat(total).forEach((n, i) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'px-3 py-2 rounded border border-outline bg-white text-label-md text-on-surface tabular-nums hover:border-primary hover:bg-mint';
                    b.textContent = i === 0 ? 'Uang pas' : rupiah(n);
                    b.addEventListener('click', () => { uang.value = n.toLocaleString('id-ID'); cekBayar(); $('selesaikan').focus(); });
                    wadah.appendChild(b);
                });
                bukaModal('modal-bayar');
                sinkronMetode();
            }

            $('tombol-bayar').addEventListener('click', bukaBayar);
            formBayar.querySelectorAll('.input-metode').forEach((r) => r.addEventListener('change', sinkronMetode));
            formBayar.addEventListener('change', (e) => { if (e.target.matches('.cek-dana')) cekBayar(); });
            uang.addEventListener('input', function () {
                const d = this.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                this.value = d ? Number(d).toLocaleString('id-ID') : '';
                cekBayar();
            });

            formBayar.addEventListener('submit', function (e) {
                const { subtotal, potongan, total } = hitungAngka();
                // Susun input tersembunyi sesuai field backend (lihat docs/catatan-backend.md bagian Kasir POS)
                const wadah = $('input-tersembunyi');
                wadah.innerHTML = '';
                const tambahInput = (n, v) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; wadah.appendChild(i); };
                keranjang.forEach((b, i) => {
                    tambahInput('item[' + i + '][varian_id]', b.varian_id);
                    tambahInput('item[' + i + '][satuan_id]', b.satuan_id);
                    tambahInput('item[' + i + '][jumlah]', b.jumlah);
                });
                if (member) tambahInput('pelanggan_id', member.id ?? '');
                tambahInput('potongan_poin', $('pakai-poin').checked ? poinDipakai : 0);

                $('selesaikan').disabled = true; // cegah simpan ganda (stok terpotong dua kali)
            });

            $('transaksi-baru').addEventListener('click', function () {
                keranjang = [];
                member = null;
                poinDipakai = 0;
                $('pakai-poin').checked = false;
                tutupModal('modal-sukses');
                tampilMember();
                render();
                tutupPanelHp();
                fokusCari();
            });

            // ---------- Panel keranjang di HP ----------
            const panel = $('panel-keranjang');
            function tutupPanelHp() { panel.classList.add('hidden'); panel.classList.remove('flex'); }
            $('buka-keranjang').addEventListener('click', function () { panel.classList.remove('hidden'); panel.classList.add('flex'); });
            $('tutup-keranjang').addEventListener('click', tutupPanelHp);

            // ---------- Pintasan keyboard ----------
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    const terbuka = ['modal-sukses', 'modal-bayar', 'modal-member'].find((id) => !$(id).classList.contains('hidden'));
                    if (terbuka && terbuka !== 'modal-sukses') tutupModal(terbuka);
                    return;
                }
                if (e.key === 'F2') { e.preventDefault(); if (!adaModalTerbuka()) { cari.focus(); cari.select(); } }
                if (e.key === 'F9') { e.preventDefault(); if (!adaModalTerbuka()) bukaBayar(); }
            });
            // Klik di area kosong → fokus balik ke kolom scan (supaya scan berikutnya tidak "hilang")
            document.addEventListener('click', function (e) {
                if (!e.target.closest('input, select, textarea, button, a, [role="dialog"], label, details')) fokusCari();
            });

            // Transaksi baru saja tersimpan (redirect dari server) → kosongkan keranjang dan tampilkan modal sukses
            function tampilSukses(t) {
                sessionStorage.removeItem(KUNCI_SIMPAN);
                $('sukses-faktur').textContent = t.no_faktur;
                $('sukses-total').textContent = rupiah(t.total) + (t.potongan_poin ? ' (poin −' + rupiah(t.potongan_poin) + ')' : '');
                $('sukses-metode').textContent = { tunai: 'Tunai', qris: 'QRIS', transfer: 'Transfer' }[t.metode] || t.metode;
                $('sukses-kembalian').textContent = rupiah(t.kembalian);
                $('sukses-struk').href = t.url_struk;
                const wa = $('sukses-wa');
                if (t.wa) {
                    wa.href = t.wa;
                    wa.removeAttribute('aria-disabled');
                } else {
                    wa.href = '#';
                    wa.setAttribute('aria-disabled', 'true');
                    wa.title = 'Pilih member dengan nomor HP untuk kirim struk lewat WhatsApp';
                }
                bukaModal('modal-sukses', 'transaksi-baru');
            }

            if (TRANSAKSI_BARU) tampilSukses(TRANSAKSI_BARU);

            // Keranjang tersimpan bisa berisi varian di luar grid awal → ambil data terbarunya dulu
            (async function mulai() {
                try {
                    const d = JSON.parse(sessionStorage.getItem(KUNCI_SIMPAN) || 'null');
                    const ids = [...new Set((d?.keranjang || []).map((b) => b.varian_id))].filter((id) => !cariVarian(id));
                    if (ids.length) gabungVarian(await ambilJson(URL_CARI_VARIAN + '?ids=' + ids.join(',')));
                } catch (e) { /* data rusak dibuang di muat() */ }
                muat();
                tampilMember();
                render();
                fokusCari();
            })();
        });
    </script>
@endpush
