@extends('layouts.pelanggan')

{{--
    Detail produk (F2): pilih ukuran (varian) → pilih satuan (Pcs / Renceng / Dus) → jumlah → Tambah ke Keranjang.
    Stok habis tidak bisa dipesan. Jumlah maksimal = floor(stok ÷ isi satuan). Server tetap cek ulang saat tambah & checkout (F5).
--}}

@php
    $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
    // DUMMY: Produk::with('varian.satuan')->aktif()->findOrFail($id)
    $produk = $produk ?? collect($dummy['produk'])->firstWhere('id', (int) request()->route('id'));
    $kategori = $produk ? collect($dummy['kategori'])->firstWhere('id', $produk['kategori_id']) : null;

    if ($produk) {
        // Varian awal: ?varian= kalau valid, lalu varian pertama yang ada stok, lalu varian pertama
        $varianAwal = collect($produk['varian'])->firstWhere('id', (int) request('varian'))
            ?? collect($produk['varian'])->first(fn ($v) => $v['stok'] > 0)
            ?? $produk['varian'][0];
        $semuaHabis = collect($produk['varian'])->every(fn ($v) => $v['stok'] <= 0);
        $dataVarian = array_map(fn ($v) => [
            'id' => $v['id'], 'ukuran' => $v['ukuran'], 'stok' => $v['stok'], 'stok_minimum' => $v['stok_minimum'],
            'satuan' => array_map(fn ($s) => ['id' => $s['id'], 'nama' => $s['nama'], 'isi' => $s['isi'], 'harga' => $s['harga'], 'utama' => $s['utama']], $v['satuan']),
        ], $produk['varian']);
    }
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

@section('title', ($produk ? $produk['brand'] . ' ' . $produk['nama'] : 'Produk tidak ditemukan') . ' — Sumber Hemart')
@section('active_nav', 'beranda')
@section('header', 'sub')
@section('judul_sub', $produk ? $produk['nama'] : 'Produk')
@section('kembali', url()->previous() !== url()->current() ? url()->previous() : route('pelanggan.produk'))

@section('content')
    @if (!$produk)
        {{-- Backend: findOrFail → 404 --}}
        <div class="bg-white rounded-md shadow-card px-4 py-12 flex flex-col items-center gap-3 text-center">
            <span class="material-symbols-outlined text-[48px] text-on-surface-variant/50" aria-hidden="true">inventory_2</span>
            <p class="text-body-md text-on-surface-variant">Produk tidak ditemukan atau sudah tidak dijual.</p>
            <a href="{{ route('pelanggan.produk') }}" class="px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Lihat produk lain</a>
        </div>
    @else
        <nav aria-label="Lokasi halaman" class="hidden lg:flex items-center gap-1 mb-4 text-body-sm text-on-surface-variant">
            <a href="{{ route('pelanggan.beranda') }}" class="hover:text-primary">Beranda</a>
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
            <a href="{{ route('pelanggan.produk', ['kategori' => $produk['kategori_id']]) }}" class="hover:text-primary">{{ $kategori['nama'] ?? 'Produk' }}</a>
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
            <span class="text-on-surface">{{ $produk['nama'] }}</span>
        </nav>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:gap-8 items-start">
            {{-- Foto --}}
            <div class="relative aspect-square md:aspect-[4/3] lg:aspect-square bg-white rounded-md shadow-card flex items-center justify-center overflow-hidden {{ $semuaHabis ? 'opacity-60' : '' }}">
                @if ($produk['foto'])
                    <img src="{{ $produk['foto'] }}" alt="{{ $produk['brand'] }} {{ $produk['nama'] }}" class="w-full h-full object-cover">
                @else
                    <span class="material-symbols-outlined text-[120px] text-primary/30" aria-hidden="true">{{ $kategori['ikon'] ?? 'shopping_basket' }}</span>
                @endif
            </div>

            {{-- Info + pilihan --}}
            {{-- TODO backend: action="{{ route('pelanggan.keranjang.store') }}" (POST) --}}
            <form id="form-tambah" method="POST" action="#" class="flex flex-col gap-5">
                @csrf
                <header class="flex flex-col gap-1">
                    <span class="text-label-md text-on-surface-variant uppercase tracking-wide">{{ $produk['brand'] }}</span>
                    <h1 class="font-display text-headline-lg text-primary-dark">{{ $produk['nama'] }} <span id="judul-ukuran" class="text-primary">{{ $varianAwal['ukuran'] }}</span></h1>
                    <p class="flex items-baseline gap-1">
                        <span id="harga-tampil" class="font-display text-display-md-mobile lg:text-display-md text-primary-dark tabular-nums"></span>
                        <span id="harga-satuan" class="text-body-md text-on-surface-variant"></span>
                    </p>
                    <p id="info-stok" class="text-body-sm"></p>
                </header>

                {{-- Ukuran (varian) --}}
                <fieldset class="flex flex-col gap-2">
                    <legend class="text-label-lg text-primary-dark mb-2">Pilih ukuran</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($produk['varian'] as $v)
                            <label class="relative cursor-pointer has-[:disabled]:cursor-not-allowed">
                                <input type="radio" name="varian_id" value="{{ $v['id'] }}" class="input-varian peer sr-only" @checked($v['id'] === $varianAwal['id']) @disabled($v['stok'] <= 0)>
                                <span class="inline-flex flex-col items-center px-4 py-2 rounded border-2 border-outline-variant bg-white text-label-lg text-on-surface transition-colors duration-state-change peer-checked:border-primary peer-checked:bg-mint peer-checked:text-primary-dark peer-disabled:opacity-50 peer-disabled:line-through peer-focus-visible:ring-2 peer-focus-visible:ring-primary">
                                    {{ $v['ukuran'] }}
                                    @if ($v['stok'] <= 0)
                                        <span class="text-label-sm text-danger no-underline">Habis</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Satuan (diisi JS sesuai varian) --}}
                <fieldset id="kotak-satuan" class="flex flex-col gap-2">
                    <legend class="text-label-lg text-primary-dark mb-2">Pilih satuan</legend>
                    <div id="daftar-satuan" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>
                </fieldset>

                {{-- Jumlah --}}
                <div class="flex items-center justify-between gap-3">
                    <span class="text-label-lg text-primary-dark">Jumlah</span>
                    <div class="flex items-center gap-1">
                        <button type="button" id="kurang" class="w-10 h-10 rounded border border-outline flex items-center justify-center text-primary-dark hover:bg-mint disabled:opacity-40" aria-label="Kurangi">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">remove</span>
                        </button>
                        <input type="number" name="jumlah" id="jumlah" value="1" min="1" inputmode="numeric" class="w-16 h-10 rounded border border-outline text-center text-title-md tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" aria-label="Jumlah">
                        <button type="button" id="tambah" class="w-10 h-10 rounded border border-outline flex items-center justify-center text-primary-dark hover:bg-mint disabled:opacity-40" aria-label="Tambah">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                        </button>
                    </div>
                </div>
                <p id="pesan-jumlah" class="hidden -mt-3 text-body-sm text-danger" role="alert"></p>

                {{-- Bar aksi: menempel di bawah layar HP --}}
                <div class="fixed md:static inset-x-0 bottom-0 z-20 bg-white md:bg-transparent border-t md:border-0 border-outline-variant shadow-nav md:shadow-none px-4 py-3 md:p-0 flex items-center gap-3">
                    <span class="flex flex-col md:hidden">
                        <span class="text-body-sm text-on-surface-variant">Subtotal</span>
                        <span id="subtotal-hp" class="font-display text-headline-md text-primary-dark tabular-nums"></span>
                    </span>
                    <button type="submit" id="tombol-tambah" class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add_shopping_cart</span>
                        <span id="teks-tambah">Tambah ke Keranjang</span>
                    </button>
                </div>
                <p class="hidden md:block -mt-2 text-body-md text-on-surface-variant">Subtotal <strong id="subtotal" class="text-primary-dark tabular-nums"></strong></p>
            </form>
        </div>
    @endif
@endsection

@if ($produk)
    @push('scripts')
        <script id="data-varian" type="application/json">{!! json_encode($dataVarian, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const $ = (id) => document.getElementById(id);
                const varian = JSON.parse($('data-varian').textContent);
                const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
                let v = null, s = null;

                function pilihVarian(id) {
                    v = varian.find((x) => x.id === id);
                    $('judul-ukuran').textContent = v.ukuran;
                    // Satuan: kartu radio. Satuan yang isinya > stok dinonaktifkan.
                    const wadah = $('daftar-satuan');
                    wadah.innerHTML = '';
                    const eceran = v.satuan.find((x) => x.isi === 1);
                    v.satuan.forEach((st) => {
                        const bisa = v.stok >= st.isi;
                        const label = document.createElement('label');
                        label.className = 'cursor-pointer has-[:disabled]:cursor-not-allowed';
                        const hemat = eceran && st.isi > 1 ? eceran.harga * st.isi - st.harga : 0;
                        label.innerHTML =
                            '<input type="radio" name="satuan_id" class="input-satuan peer sr-only">' +
                            '<span class="h-full flex items-center justify-between gap-2 px-3 py-2.5 rounded border-2 border-outline-variant bg-white transition-colors duration-state-change peer-checked:border-primary peer-checked:bg-mint peer-disabled:opacity-50 peer-focus-visible:ring-2 peer-focus-visible:ring-primary">' +
                            '<span class="flex flex-col"><span class="text-label-lg text-on-surface nm"></span><span class="text-body-sm text-on-surface-variant ket"></span></span>' +
                            '<span class="text-label-lg text-primary-dark tabular-nums hg"></span></span>';
                        const input = label.querySelector('input');
                        input.value = st.id;
                        input.disabled = !bisa;
                        label.querySelector('.nm').textContent = st.nama;
                        label.querySelector('.ket').textContent = !bisa ? 'Stok tidak cukup' : (hemat > 0 ? 'Hemat ' + rupiah(hemat) : (st.isi > 1 ? 'Isi ' + st.isi : 'Eceran'));
                        label.querySelector('.hg').textContent = rupiah(st.harga);
                        input.addEventListener('change', () => pilihSatuan(st.id));
                        wadah.appendChild(label);
                    });
                    $('kotak-satuan').hidden = v.satuan.length < 2; // satu satuan saja → tidak perlu dipilih
                    const awal = v.satuan.find((x) => x.utama && v.stok >= x.isi) || v.satuan.find((x) => v.stok >= x.isi) || v.satuan[0];
                    wadah.querySelectorAll('.input-satuan').forEach((i) => { i.checked = Number(i.value) === awal.id; });
                    pilihSatuan(awal.id);
                }

                function maks() { return s ? Math.floor(v.stok / s.isi) : 0; }

                function pilihSatuan(id) {
                    s = v.satuan.find((x) => x.id === id);
                    $('harga-tampil').textContent = rupiah(s.harga);
                    $('harga-satuan').textContent = '/ ' + s.nama;
                    const info = $('info-stok');
                    if (v.stok <= 0) { info.textContent = 'Stok habis'; info.className = 'text-body-sm text-danger'; }
                    else if (v.stok <= v.stok_minimum) { info.textContent = 'Sisa ' + v.stok + ' pcs, segera pesan'; info.className = 'text-body-sm text-on-surface-variant'; }
                    else { info.textContent = 'Stok tersedia'; info.className = 'text-body-sm text-primary'; }
                    const j = $('jumlah');
                    j.max = Math.max(1, maks());
                    if (Number(j.value) > maks()) j.value = Math.max(1, maks());
                    perbarui();
                }

                function perbarui() {
                    const j = $('jumlah');
                    let n = parseInt(j.value, 10);
                    const m = maks();
                    let pesan = '';
                    if (m < 1) pesan = 'Stok habis untuk pilihan ini.';
                    else if (!n || n < 1) pesan = 'Jumlah minimal 1.';
                    else if (n > m) pesan = 'Maksimal ' + m + ' ' + s.nama + ' (sisa stok).';
                    $('pesan-jumlah').textContent = pesan;
                    $('pesan-jumlah').classList.toggle('hidden', !pesan);
                    $('kurang').disabled = !n || n <= 1;
                    $('tambah').disabled = !n || n >= m;
                    $('tombol-tambah').disabled = !!pesan;
                    $('teks-tambah').textContent = m < 1 ? 'Stok Habis' : 'Tambah ke Keranjang';
                    const sub = pesan ? 0 : n * s.harga;
                    $('subtotal').textContent = rupiah(sub);
                    $('subtotal-hp').textContent = rupiah(sub);
                }

                document.querySelectorAll('.input-varian').forEach((r) => r.addEventListener('change', () => pilihVarian(Number(r.value))));
                $('jumlah').addEventListener('input', perbarui);
                $('kurang').addEventListener('click', () => { $('jumlah').value = Math.max(1, (parseInt($('jumlah').value, 10) || 1) - 1); perbarui(); });
                $('tambah').addEventListener('click', () => { $('jumlah').value = Math.min(maks(), (parseInt($('jumlah').value, 10) || 0) + 1); perbarui(); });

                $('form-tambah').addEventListener('submit', function (e) {
                    if ($('tombol-tambah').disabled) { e.preventDefault(); return; }
                    if (this.getAttribute('action') === '#') {
                        e.preventDefault();
                        const n = parseInt($('jumlah').value, 10);
                        window.tampilToast(n + ' ' + s.nama + ' ' + v.ukuran + ' masuk keranjang (tampilan saja)');
                    }
                });

                const terpilih = document.querySelector('.input-varian:checked');
                pilihVarian(Number(terpilih ? terpilih.value : varian[0].id));
            });
        </script>
    @endpush
@endif
