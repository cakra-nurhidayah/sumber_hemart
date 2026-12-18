@extends('layouts.pelanggan')

{{--
    Keranjang (F3, F5). Satu baris = varian + satuan. Stok dicek per varian lintas baris (Pcs + Dus varian yang sama dijumlah).
    Ubah jumlah / hapus lewat fetch PATCH/DELETE per baris (session); harga & stok selalu dari server.
    Tamu boleh mengisi keranjang; tombol checkout meminta masuk dulu.
--}}

@php
    // Dari KeranjangController@index: $baris (data terbaru dari DB, id baris = satuan_id), $pengaturan
    $pelangganLogin = auth()->user()?->isPelanggan() ? auth()->user() : null;
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $dataKeranjang = ['baris' => $baris, 'minimalOrder' => $pengaturan['minimal_order']];
@endphp

@section('title', 'Keranjang — Sumber Hemart')
@section('active_nav', 'keranjang')
@section('header', 'sub')
@section('judul_sub', 'Keranjang')
@section('kembali', route('pelanggan.produk'))

@section('content')
    <h1 class="hidden lg:block font-display text-headline-lg text-on-surface mb-4">Keranjang</h1>

    <div id="keranjang-kosong" class="{{ count($baris) ? 'hidden' : '' }}">
        <div class="bg-white rounded-md shadow-card px-4 py-12 flex flex-col items-center gap-3 text-center">
            <span class="w-24 h-24 rounded-full bg-cream text-primary-dark flex items-center justify-center"><span class="material-symbols-outlined text-[48px]" aria-hidden="true">shopping_cart</span></span>
            <p class="text-title-md text-on-surface">Keranjangmu masih kosong</p>
            <p class="-mt-2 text-body-md text-on-surface-variant">Yuk, pilih kebutuhan harianmu dulu.</p>
            <a href="{{ route('pelanggan.produk') }}" class="px-5 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Mulai Belanja</a>
        </div>
    </div>

    @if (count($baris))
        <div id="keranjang-isi" class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_22rem] gap-4 items-start">
            <div class="min-w-0 bg-white rounded-md shadow-card">
            <ul class="divide-y divide-outline-variant">
                @foreach ($baris as $b)
                    <li class="baris p-3 sm:p-4 flex gap-3" data-id="{{ $b['id'] }}">
                        <a href="{{ route('pelanggan.produk.detail', ['id' => $b['produk_id'], 'varian' => $b['varian_id']]) }}" class="shrink-0 self-start" aria-label="Lihat {{ $b['nama'] }}">
                            <x-pelanggan.foto-produk :foto="$b['foto']" :ikon="$b['ikon']" class="w-18 h-18 sm:w-22 sm:h-22" />
                        </a>
                        <div class="flex-1 min-w-0 flex flex-col gap-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-title-md text-on-surface leading-snug">{{ $b['nama'] }} <strong class="text-primary-dark">{{ $b['ukuran'] }}</strong></p>
                                    <p class="text-body-sm text-on-surface-variant">{{ $b['brand'] }} · {{ $b['nama_satuan'] }} · {{ $rupiah($b['harga']) }}</p>
                                </div>
                                <button type="button" class="hapus p-1.5 rounded-full text-on-surface-variant hover:bg-danger-container hover:text-danger shrink-0" aria-label="Hapus {{ $b['nama'] }} {{ $b['ukuran'] }}">
                                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
                                </button>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1">
                                    <button type="button" class="kurang w-8 h-8 rounded border border-outline flex items-center justify-center text-primary-dark hover:bg-mint disabled:opacity-40" aria-label="Kurangi">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">remove</span>
                                    </button>
                                    <input type="number" class="jumlah w-12 h-8 rounded border border-outline text-center text-label-lg tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" value="{{ $b['jumlah'] }}" min="1" inputmode="numeric" aria-label="Jumlah {{ $b['nama'] }}">
                                    <button type="button" class="tambah w-8 h-8 rounded border border-outline flex items-center justify-center text-primary-dark hover:bg-mint disabled:opacity-40" aria-label="Tambah">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                                    </button>
                                </div>
                                <span class="subtotal text-title-md text-primary-dark tabular-nums"></span>
                            </div>
                            <p class="pesan hidden text-body-sm text-danger" role="alert"></p>
                        </div>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('pelanggan.produk') }}" class="flex items-center justify-center gap-1.5 px-4 py-3 border-t border-outline-variant text-label-lg text-primary hover:bg-mint rounded-b-md">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>Tambah barang lain
            </a>
            </div>

            {{-- Ringkasan --}}
            <aside aria-label="Ringkasan belanja" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3 lg:sticky lg:top-26">
                <h2 class="text-title-md text-on-surface">Ringkasan Belanja</h2>
                <p class="flex justify-between text-body-md"><span class="text-on-surface-variant">Subtotal (<span id="jumlah-barang">0</span> barang)</span><span id="ringkas-subtotal" class="text-label-lg tabular-nums"></span></p>
                @if ($pengaturan['minimal_order'] > 0)
                <div id="kotak-minimal" class="flex flex-col gap-1.5">
                    <div class="h-2 rounded-full bg-mint overflow-hidden"><div id="bar-minimal" class="h-full bg-primary rounded-full transition-[width] duration-surface-enter" style="width:0%"></div></div>
                    <p id="teks-minimal" class="text-body-sm text-on-surface-variant"></p>
                </div>
                @endif
                <p class="flex items-start gap-2 rounded bg-cream px-3 py-2 text-body-sm text-on-surface"><span class="material-symbols-outlined text-[18px] text-primary-dark shrink-0" aria-hidden="true">local_shipping</span>Pilih ambil di toko atau diantar di langkah berikutnya. Ongkir dihitung dari jarak alamatmu.</p>

                {{-- Bar checkout: menempel di bawah layar HP --}}
                <div class="fixed lg:static inset-x-0 bottom-0 z-20 bg-white border-t lg:border-0 border-outline-variant shadow-nav lg:shadow-none px-4 py-3 lg:p-0 flex items-center gap-3">
                    <span class="flex flex-col lg:hidden">
                        <span class="text-body-sm text-on-surface-variant">Subtotal</span>
                        <span id="bar-subtotal" class="font-display text-headline-md text-primary-dark tabular-nums"></span>
                    </span>
                    @if ($pelangganLogin)
                        <a href="{{ route('pelanggan.checkout') }}" id="tombol-checkout" class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark aria-disabled:opacity-50 aria-disabled:pointer-events-none transition-colors duration-state-change">
                            Lanjut ke Checkout
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span>
                        </a>
                    @else
                        <a href="{{ route('pelanggan.checkout') }}" id="tombol-checkout" class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark aria-disabled:opacity-50 aria-disabled:pointer-events-none transition-colors duration-state-change">
                            Masuk untuk Checkout
                        </a>
                    @endif
                </div>
                <p id="pesan-checkout" class="hidden text-body-sm text-danger" role="alert">Perbaiki jumlah barang yang ditandai merah dulu.</p>
            </aside>
        </div>
    @endif
@endsection

@if (count($baris))
    @push('scripts')
        <script id="data-keranjang" type="application/json">{!! json_encode($dataKeranjang, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const $ = (id) => document.getElementById(id);
                const D = JSON.parse($('data-keranjang').textContent);
                const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
                const baris = D.baris;
                const URL_BARIS = @json(url('/keranjang')) + '/';
                // Dikirim berurutan: isi keranjang ada di session, request bersamaan bisa saling menimpa
                let antrean = Promise.resolve();
                const kirim = (id, method, body) => antrean = antrean.then(() => fetch(URL_BARIS + id, {
                    method, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                    body: body ? JSON.stringify(body) : undefined,
                }).then((r) => { if (!r.ok) throw r; return r.json(); }).catch(() => { gagal = true; window.tampilToast('Gagal menyimpan keranjang. Muat ulang halaman.'); }));
                let gagal = false;
                const tunda = {};
                const kirimJumlah = (b) => { delete tunda[b.id]; return kirim(b.id, 'PATCH', { jumlah: b.jumlah }); };
                const simpan = (b) => { clearTimeout(tunda[b.id]); tunda[b.id] = setTimeout(() => kirimJumlah(b), 400); };

                function hitung() {
                    // Stok terpakai per varian (dalam pcs) dari semua baris
                    const terpakai = {};
                    baris.forEach((b) => { terpakai[b.varian_id] = (terpakai[b.varian_id] || 0) + b.jumlah * b.isi; });
                    let subtotal = 0, jumlahBarang = 0, adaError = false;
                    baris.forEach((b) => {
                        const li = document.querySelector('.baris[data-id="' + b.id + '"]');
                        const lainnya = terpakai[b.varian_id] - b.jumlah * b.isi;
                        const maks = Math.floor((b.stok - lainnya) / b.isi);
                        let pesan = '';
                        if (b.stok <= 0) pesan = 'Stok habis. Hapus dari keranjang untuk lanjut.';
                        else if (b.jumlah > maks) pesan = maks > 0 ? 'Stok tinggal cukup untuk ' + maks + ' ' + b.nama_satuan + '.' : 'Stok tidak cukup untuk satuan ini.';
                        li.querySelector('.pesan').textContent = pesan;
                        li.querySelector('.pesan').classList.toggle('hidden', !pesan);
                        li.querySelector('.jumlah').classList.toggle('border-danger', !!pesan);
                        li.querySelector('.kurang').disabled = b.jumlah <= 1;
                        li.querySelector('.tambah').disabled = b.jumlah >= maks;
                        li.querySelector('.subtotal').textContent = rupiah(b.jumlah * b.harga);
                        subtotal += b.jumlah * b.harga;
                        jumlahBarang += b.jumlah;
                        adaError = adaError || !!pesan;
                    });
                    $('ringkas-subtotal').textContent = rupiah(subtotal);
                    $('bar-subtotal').textContent = rupiah(subtotal);
                    $('jumlah-barang').textContent = jumlahBarang;
                    if (D.minimalOrder > 0) { // 0 = tanpa minimal belanja
                        const persen = Math.min(100, Math.round(subtotal / D.minimalOrder * 100));
                        $('bar-minimal').style.width = persen + '%';
                        $('teks-minimal').textContent = subtotal >= D.minimalOrder
                            ? 'Sudah memenuhi minimal belanja untuk diantar.'
                            : 'Belanja ' + rupiah(D.minimalOrder - subtotal) + ' lagi supaya bisa diantar. Ambil di toko tetap bisa.';
                    }
                    const tombol = $('tombol-checkout');
                    if (adaError) tombol.setAttribute('aria-disabled', 'true'); else tombol.removeAttribute('aria-disabled');
                    $('pesan-checkout').classList.toggle('hidden', !adaError);
                }

                document.querySelectorAll('.baris').forEach((li) => {
                    const b = baris.find((x) => x.id === Number(li.dataset.id));
                    const input = li.querySelector('.jumlah');
                    li.querySelector('.kurang').addEventListener('click', () => { b.jumlah = Math.max(1, b.jumlah - 1); input.value = b.jumlah; hitung(); simpan(b); });
                    li.querySelector('.tambah').addEventListener('click', () => { b.jumlah += 1; input.value = b.jumlah; hitung(); simpan(b); });
                    input.addEventListener('change', () => { b.jumlah = Math.min(9999, Math.max(1, parseInt(input.value, 10) || 1)); input.value = b.jumlah; hitung(); simpan(b); });
                    li.querySelector('.hapus').addEventListener('click', () => {
                        clearTimeout(tunda[b.id]); delete tunda[b.id];
                        kirim(b.id, 'DELETE');
                        baris.splice(baris.indexOf(b), 1);
                        li.remove();
                        document.querySelectorAll('[data-badge-keranjang]').forEach((e) => { e.textContent = baris.length; e.hidden = !baris.length; });
                        if (!baris.length) { $('keranjang-isi').remove(); $('keranjang-kosong').classList.remove('hidden'); return; }
                        hitung();
                    });
                });
                // Langsung checkout setelah mengubah jumlah: tunggu perubahan terakhir tersimpan dulu
                $('tombol-checkout').addEventListener('click', function (e) {
                    e.preventDefault();
                    baris.filter((b) => tunda[b.id]).forEach((b) => { clearTimeout(tunda[b.id]); kirimJumlah(b); });
                    antrean.then(() => { if (!gagal) location.href = this.href; });
                });
                hitung();
            });
        </script>
    @endpush
@endif
