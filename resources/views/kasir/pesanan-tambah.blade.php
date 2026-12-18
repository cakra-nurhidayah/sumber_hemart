@extends('layouts.kasir')

{{--
    Catat Pesanan WA / Telepon (F8). Tidak ada layar Stitch: dirakit dari pola POS (cari barang, keranjang) dan Checkout (antar/ambil).
    Harga, ongkir otomatis, dan total di halaman ini hanya perkiraan; yang dipakai adalah hitungan server (PenjualanService::buatManual).
--}}

@php
    // Dari PesananManualController@create: $pengaturan, $metodeTersedia, $tokenForm
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $kartu = 'bg-white rounded-md shadow-card p-4 flex flex-col gap-3';
    $pilihan = 'flex items-center gap-2 rounded-md border-2 border-outline-variant px-3 py-2.5 text-body-md cursor-pointer transition-colors duration-state-change has-[:checked]:border-primary has-[:checked]:bg-mint has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary';
    $namaMetode = ['cod' => 'COD / bayar di toko', 'qris' => 'QRIS'];
    $jarakMaks = rtrim(rtrim(number_format($pengaturan['jarak_maks_km'], 1, ',', '.'), '0'), ',');

    $dataForm = [
        'urlVarian' => route('kasir.varian.cari'),
        'urlMember' => route('kasir.member.cari'),
        'toko' => ['lat' => $pengaturan['lat_toko'], 'lng' => $pengaturan['lng_toko']],
        'tarifPerKm' => $pengaturan['tarif_ongkir_per_km'],
        'jarakMaks' => $pengaturan['jarak_maks_km'],
        'minimalOrder' => $pengaturan['minimal_order'],
        // Validasi server gagal → barang dipulihkan (harga & stok diambil ulang)
        'itemLama' => collect(old('item', []))->filter(fn ($i) => is_array($i))->map(fn ($i) => [
            'varian_id' => (int) ($i['varian_id'] ?? 0), 'satuan_id' => (int) ($i['satuan_id'] ?? 0), 'jumlah' => max(1, (int) ($i['jumlah'] ?? 1)),
        ])->values()->all(),
    ];
@endphp

@section('title', 'Catat Pesanan — Kasir Sumber Hemart')
@section('active_nav', 'pesanan')

@include('pelanggan.partials.peta')

@section('content')
    <form id="form-pesanan" method="POST" action="{{ route('kasir.pesanan.store') }}" class="flex flex-col gap-4 p-4 lg:p-6" novalidate>
        @csrf
        <input type="hidden" name="token_form" value="{{ $tokenForm }}">

        <header class="flex flex-col gap-1">
            <a href="{{ route('kasir.pesanan') }}" class="self-start inline-flex items-center gap-1 py-2 -my-2 text-label-lg text-primary hover:underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span> Kembali ke Pesanan
            </a>
            <h1 class="font-display text-headline-lg text-primary-dark">Catat Pesanan WA / Telepon</h1>
            <p class="text-body-sm text-on-surface-variant">Stok langsung dipotong saat disimpan. Setelah itu pesanan diproses seperti pesanan online.</p>
        </header>

        @if ($errors->any())
            <ul class="rounded-md bg-danger-container text-on-danger-container px-4 py-3 text-body-md flex flex-col gap-0.5" role="alert">
                @foreach (array_unique($errors->all()) as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_26rem] gap-4 items-start">
            <div class="flex flex-col gap-4 min-w-0">
                {{-- ================= Barang ================= --}}
                <section aria-labelledby="judul-barang" class="{{ $kartu }}">
                    <h2 id="judul-barang" class="text-title-md text-primary-dark">Barang</h2>
                    <div class="relative">
                        <label for="cari-barang" class="sr-only">Cari barang</label>
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[20px] text-on-surface-variant pointer-events-none" aria-hidden="true">search</span>
                        <input type="search" id="cari-barang" autocomplete="off" placeholder="Ketik nama, SKU, atau scan barcode…" class="{{ $input }} pl-10">
                        <ul id="hasil-barang" class="absolute z-20 inset-x-0 top-full mt-1 max-h-72 overflow-y-auto rounded-md border border-outline-variant bg-white shadow-header divide-y divide-outline-variant empty:hidden"></ul>
                    </div>
                    <p id="pesan-barang" class="hidden text-body-sm text-danger" role="status"></p>
                    <ul id="daftar-barang" class="divide-y divide-outline-variant empty:hidden"></ul>
                    <p id="barang-kosong" class="rounded-md bg-mint px-4 py-6 text-center text-body-md text-on-surface-variant">Belum ada barang.</p>
                </section>

                {{-- ================= Pelanggan ================= --}}
                <section aria-labelledby="judul-pelanggan" class="{{ $kartu }}">
                    <h2 id="judul-pelanggan" class="text-title-md text-primary-dark">Pelanggan</h2>
                    <input type="hidden" name="pelanggan_id" id="pelanggan-id" value="{{ old('pelanggan_id') }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1">
                            <span class="text-label-md text-primary-dark">Nomor HP / WA <span class="text-danger">*</span></span>
                            <input type="tel" name="no_hp_penerima" id="no-hp" inputmode="tel" autocomplete="off" required maxlength="20" value="{{ old('no_hp_penerima') }}" placeholder="0812…" class="{{ $input }} tabular-nums">
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="text-label-md text-primary-dark">Nama <span class="text-danger">*</span></span>
                            <input type="text" name="nama_penerima" id="nama" autocomplete="off" required maxlength="100" value="{{ old('nama_penerima') }}" class="{{ $input }}">
                        </label>
                    </div>
                    <ul id="hasil-member" class="flex flex-col divide-y divide-outline-variant rounded-md border border-outline-variant empty:hidden"></ul>
                    <p id="info-member" class="text-body-sm text-on-surface-variant"></p>
                </section>

                {{-- ================= Antar / ambil ================= --}}
                <section aria-labelledby="judul-terima" class="{{ $kartu }}">
                    <h2 id="judul-terima" class="text-title-md text-primary-dark">Cara Terima Barang</h2>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['ambil' => 'Ambil di toko', 'antar' => 'Antar ke alamat'] as $k => $teks)
                            <label class="{{ $pilihan }}">
                                <input type="radio" name="pengambilan" value="{{ $k }}" class="accent-primary" @checked(old('pengambilan', 'ambil') === $k)> {{ $teks }}
                            </label>
                        @endforeach
                    </div>
                    <div id="kotak-antar" class="hidden">
                        <div class="flex flex-col gap-3">
                            <p class="text-body-sm text-on-surface-variant">{{ $pengaturan['minimal_order'] > 0 ? 'Minimal belanja ' . $rupiah($pengaturan['minimal_order']) . ', jarak' : 'Jarak' }} maksimal {{ $jarakMaks }} km.</p>
                            <label class="flex flex-col gap-1">
                                <span class="text-label-md text-primary-dark">Alamat <span class="text-danger">*</span></span>
                                <textarea name="alamat_antar" id="alamat" rows="2" maxlength="255" placeholder="Jalan, nomor, RT/RW, patokan" class="{{ $input }}">{{ old('alamat_antar') }}</textarea>
                            </label>

                            <input type="hidden" name="lat" id="lat" value="{{ old('lat') }}">
                            <input type="hidden" name="lng" id="lng" value="{{ old('lng') }}">
                            <label class="flex flex-col gap-1">
                                <span class="text-label-md text-primary-dark">Pin lokasi <span class="text-on-surface-variant">(opsional, untuk ongkir otomatis)</span></span>
                                <input type="text" id="tempel-lokasi" autocomplete="off" placeholder="Tempel koordinat, mis. -6.5538, 107.7679" class="{{ $input }}">
                            </label>
                            <div id="peta-manual" class="h-56 rounded-md overflow-hidden border border-outline-variant bg-mint z-0" role="application" aria-label="Peta, klik untuk menaruh pin"></div>
                            <p class="flex flex-wrap items-center justify-between gap-2 text-body-sm text-on-surface-variant">
                                <span id="info-pin">Klik peta untuk menaruh pin.</span>
                                <button type="button" id="hapus-pin" class="hidden text-label-md text-danger hover:underline">Hapus pin</button>
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="flex flex-col gap-1">
                                    <span class="text-label-md text-primary-dark">Ongkir <span class="text-danger">*</span></span>
                                    <span class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-body-md text-on-surface-variant">Rp</span>
                                        <input type="text" name="ongkir" id="ongkir" inputmode="numeric" autocomplete="off" value="{{ old('ongkir') }}" class="{{ $input }} pl-9 tabular-nums">
                                    </span>
                                </label>
                                <label class="flex flex-col gap-1">
                                    <span class="text-label-md text-primary-dark">Alasan ongkir <span class="text-on-surface-variant">(opsional)</span></span>
                                    <input type="text" name="alasan_ongkir" id="alasan-ongkir" autocomplete="off" maxlength="255" value="{{ old('alasan_ongkir') }}" placeholder="Contoh: jalan memutar" class="{{ $input }}">
                                </label>
                            </div>
                        </div>
                    </div>
                    <label class="flex flex-col gap-1">
                        <span class="text-label-md text-primary-dark">Catatan <span class="text-on-surface-variant">(opsional)</span></span>
                        <input type="text" name="catatan" maxlength="255" autocomplete="off" value="{{ old('catatan') }}" class="{{ $input }}">
                    </label>
                </section>
            </div>

            {{-- ================= Pembayaran + total ================= --}}
            <aside aria-labelledby="judul-bayar" class="{{ $kartu }} lg:sticky lg:top-6">
                <h2 id="judul-bayar" class="text-title-md text-primary-dark">Pembayaran</h2>
                <div class="flex flex-col gap-2">
                    @foreach ($metodeTersedia as $m)
                        <label class="{{ $pilihan }}">
                            <input type="radio" name="metode" value="{{ $m }}" class="accent-primary" @checked(in_array(old('metode'), $metodeTersedia, true) ? old('metode') === $m : $loop->first)> {{ $namaMetode[$m] }}
                        </label>
                    @endforeach
                </div>
                <p id="info-qris" class="hidden rounded-md bg-cream px-3 py-2 text-body-sm">Setelah disimpan, unggah bukti dari WA di detail pesanan. Pesanan diproses sesudah uangnya dicek masuk.</p>
                @unless (in_array('qris', $metodeTersedia, true))
                    <p class="text-body-sm text-on-surface-variant">QRIS muncul setelah owner mengunggah gambar QRIS di Pengaturan.</p>
                @endunless
                <dl class="border-t border-outline-variant pt-3 grid grid-cols-[1fr_auto] gap-y-1.5 text-body-md tabular-nums">
                    <dt class="text-on-surface-variant">Subtotal</dt><dd id="t-subtotal" class="text-right">Rp 0</dd>
                    <dt class="text-on-surface-variant">Ongkir</dt><dd id="t-ongkir" class="text-right">Rp 0</dd>
                    <dt class="border-t border-outline-variant pt-2 text-title-md">Total</dt><dd id="t-total" class="border-t border-outline-variant pt-2 text-right font-display text-headline-md text-primary-dark">Rp 0</dd>
                </dl>
                <p id="pesan-form" class="hidden text-body-sm text-danger" role="alert"></p>
                <button type="submit" id="simpan" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change">Simpan Pesanan</button>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script id="data-form" type="application/json">{!! json_encode($dataForm, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const D = JSON.parse($('data-form').textContent);
            const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
            const angka = (s) => Number(String(s).replace(/\D/g, '')) || 0;
            const warna = (nama) => getComputedStyle(document.documentElement).getPropertyValue('--color-' + nama).trim();
            const ambil = (url) => fetch(url, { headers: { Accept: 'application/json' } }).then((r) => { if (!r.ok) throw new Error(r.status); return r.json(); });
            const jeda = (fn, ms) => { let t; return () => { clearTimeout(t); t = setTimeout(fn, ms); }; };
            // Elemen dibuat lewat textContent: nama barang/pelanggan tidak pernah masuk sebagai HTML
            const el = (tag, kelas, teks) => { const e = document.createElement(tag); e.className = kelas || ''; if (teks !== undefined) e.textContent = teks; return e; };

            // ---------- Barang ----------
            let baris = []; // {varian, satuan_id, jumlah}
            const satuanDari = (b) => b.varian.satuan.find((s) => s.id === b.satuan_id);
            const namaVarian = (v) => (v.nama + ' ' + v.ukuran).trim();
            const terpakai = (varianId) => baris.filter((b) => b.varian.id === varianId).reduce((n, b) => n + b.jumlah * satuanDari(b).isi, 0);

            function tambah(varian, satuanId) {
                const ada = baris.find((b) => b.satuan_id === satuanId);
                if (ada) ada.jumlah += 1; else baris.push({ varian, satuan_id: satuanId, jumlah: 1 });
                gambarBarang();
            }

            function barisBarang(b, i) {
                const s = satuanDari(b), li = el('li', 'py-3 flex flex-wrap items-center gap-x-3 gap-y-2');
                const kurang = terpakai(b.varian.id) > b.varian.stok;
                const info = el('span', 'flex-1 min-w-0 flex flex-col');
                info.append(
                    el('span', 'text-label-lg text-on-surface', namaVarian(b.varian)),
                    el('span', 'text-body-sm ' + (kurang ? 'text-danger' : 'text-on-surface-variant'), (kurang ? 'Stok tidak cukup, sisa ' : 'Stok ') + b.varian.stok + ' · ' + rupiah(s.harga)),
                );

                const pilih = el('select', 'rounded border border-outline bg-white px-2 py-2 text-body-md');
                pilih.setAttribute('aria-label', 'Satuan ' + namaVarian(b.varian));
                b.varian.satuan.forEach((o) => {
                    const op = el('option', '', o.nama + (o.isi > 1 ? ' (isi ' + o.isi + ')' : ''));
                    op.value = o.id;
                    op.selected = o.id === b.satuan_id;
                    pilih.append(op);
                });
                pilih.addEventListener('change', () => {
                    const baru = Number(pilih.value), sama = baris.find((x) => x !== b && x.satuan_id === baru);
                    if (sama) { sama.jumlah += b.jumlah; baris = baris.filter((x) => x !== b); } else { b.satuan_id = baru; }
                    gambarBarang();
                });

                const jml = el('input', 'w-20 rounded border border-outline bg-white px-2 py-2 text-body-md text-right tabular-nums');
                jml.type = 'number'; jml.min = 1; jml.max = 9999; jml.value = b.jumlah;
                jml.setAttribute('aria-label', 'Jumlah ' + namaVarian(b.varian));
                jml.addEventListener('change', () => { b.jumlah = Math.min(9999, Math.max(1, parseInt(jml.value, 10) || 1)); gambarBarang(); });

                const hapus = el('button', 'p-1.5 rounded-full text-danger hover:bg-danger-container');
                hapus.type = 'button';
                hapus.setAttribute('aria-label', 'Hapus ' + namaVarian(b.varian));
                hapus.append(el('span', 'material-symbols-outlined text-[20px]', 'delete'));
                hapus.addEventListener('click', () => { baris = baris.filter((x) => x !== b); gambarBarang(); });

                const atas = el('span', 'basis-full flex items-start gap-2');
                atas.append(info, hapus);
                li.append(atas, pilih, jml, el('span', 'ml-auto text-right text-label-lg tabular-nums', rupiah(b.jumlah * s.harga)));
                [['varian_id', b.varian.id], ['satuan_id', b.satuan_id], ['jumlah', b.jumlah]].forEach(([k, v]) => {
                    const h = el('input');
                    h.type = 'hidden'; h.name = 'item[' + i + '][' + k + ']'; h.value = v;
                    li.append(h);
                });
                return li;
            }

            function gambarBarang() {
                $('daftar-barang').replaceChildren(...baris.map(barisBarang));
                $('barang-kosong').classList.toggle('hidden', baris.length > 0);
                hitung();
            }

            const pesanBarang = (t) => { $('pesan-barang').textContent = t || ''; $('pesan-barang').classList.toggle('hidden', !t); };
            const bersihkanCari = () => { $('cari-barang').value = ''; $('hasil-barang').replaceChildren(); $('cari-barang').focus(); };
            let nomorCari = 0;
            async function cariBarang(langsung) {
                const q = $('cari-barang').value.trim(), nomor = ++nomorCari;
                pesanBarang('');
                if (q.length < 2) { $('hasil-barang').replaceChildren(); return; }
                let hasil;
                try { hasil = await ambil(D.urlVarian + '?q=' + encodeURIComponent(q)); }
                catch (e) { pesanBarang('Gagal mencari. Periksa koneksi lalu coba lagi.'); return; }
                if (nomor !== nomorCari) return; // sudah ada ketikan yang lebih baru
                if (langsung && hasil[0] && hasil[0].persis) { // scan barcode / SKU persis → langsung masuk dengan satuan yang cocok
                    const s = hasil[0].satuan.find((x) => x.barcodes.includes(q)) || hasil[0].satuan[0];
                    tambah(hasil[0], s.id);
                    bersihkanCari();
                    return;
                }
                if (!hasil.length) pesanBarang('Barang tidak ditemukan.');
                $('hasil-barang').replaceChildren(...hasil.map((v) => {
                    const li = el('li'), b = el('button', 'w-full flex items-center justify-between gap-3 px-3 py-2.5 text-left hover:bg-mint disabled:opacity-50 disabled:cursor-not-allowed');
                    const kiri = el('span', 'min-w-0 flex flex-col');
                    kiri.append(el('span', 'text-label-lg text-on-surface', namaVarian(v)), el('span', 'text-body-sm text-on-surface-variant', v.stok > 0 ? 'Stok ' + v.stok : 'Stok habis'));
                    b.type = 'button';
                    b.disabled = v.stok <= 0;
                    b.append(kiri, el('span', 'shrink-0 text-label-lg text-primary-dark tabular-nums', rupiah(v.satuan[0].harga)));
                    b.addEventListener('click', () => { tambah(v, v.satuan[0].id); bersihkanCari(); });
                    li.append(b);
                    return li;
                }));
            }
            const cariTertunda = jeda(() => cariBarang(false), 300);
            $('cari-barang').addEventListener('input', cariTertunda);
            $('cari-barang').addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); cariBarang(true); }
                if (e.key === 'Escape') $('hasil-barang').replaceChildren();
            });
            document.addEventListener('click', (e) => { if (!e.target.closest('#hasil-barang, #cari-barang')) $('hasil-barang').replaceChildren(); });

            // ---------- Member (dari nomor HP) ----------
            function infoMember() {
                $('info-member').textContent = $('pelanggan-id').value
                    ? 'Pesanan masuk ke akun member ini.'
                    : 'Kalau nomornya member, pilih dari daftar supaya pesanan masuk ke akunnya.';
            }
            const cariMember = jeda(async () => {
                const no = $('no-hp').value.replace(/\D/g, '');
                if (no.length < 4) { $('hasil-member').replaceChildren(); return; }
                let hasil = [];
                try { hasil = await ambil(D.urlMember + '?no_hp=' + encodeURIComponent(no)); } catch (e) { /* tanpa saran member; pesanan tetap bisa dicatat */ }
                if ($('pelanggan-id').value || $('no-hp').value.replace(/\D/g, '') !== no) return;
                $('hasil-member').replaceChildren(...hasil.map((m) => {
                    const li = el('li'), b = el('button', 'w-full flex justify-between gap-3 px-3 py-2 text-left text-body-md hover:bg-mint');
                    b.type = 'button';
                    b.append(el('span', '', m.nama), el('span', 'text-on-surface-variant tabular-nums', m.no_hp));
                    b.addEventListener('click', () => {
                        $('pelanggan-id').value = m.id; $('no-hp').value = m.no_hp; $('nama').value = m.nama;
                        $('hasil-member').replaceChildren();
                        infoMember();
                    });
                    li.append(b);
                    return li;
                }));
            }, 300);
            $('no-hp').addEventListener('input', () => { $('pelanggan-id').value = ''; infoMember(); cariMember(); }); // nomor diubah → bukan member itu lagi
            infoMember();

            // ---------- Pin & ongkir ----------
            let peta = null, pin = null, otomatis = null;
            const antar = () => document.querySelector('[name="pengambilan"]:checked').value === 'antar';
            const metode = () => document.querySelector('[name="metode"]:checked').value;

            function siapkanPeta() {
                if (peta || !antar()) return;
                peta = window.buatPeta('peta-manual', D.toko.lat, D.toko.lng, 13);
                if (!peta) { $('info-pin').textContent = 'Peta gagal dimuat. Isi ongkir manual atau tempel koordinat.'; return; }
                L.circleMarker([D.toko.lat, D.toko.lng], { radius: 9, color: warna('primary-dark'), fillColor: warna('accent'), fillOpacity: 1, weight: 2 }).addTo(peta).bindTooltip('Toko');
                peta.on('click', (e) => taruhPin(e.latlng.lat, e.latlng.lng, true));
            }
            function taruhPin(lat, lng, isiOngkir) {
                $('lat').value = lat.toFixed(7);
                $('lng').value = lng.toFixed(7);
                const km = window.jarakKm(D.toko.lat, D.toko.lng, lat, lng), luar = km > D.jarakMaks;
                otomatis = window.hitungOngkir(km, D.tarifPerKm);
                if (peta) {
                    if (pin) peta.removeLayer(pin);
                    pin = L.circleMarker([lat, lng], { radius: 9, color: warna('primary-dark'), fillColor: warna('primary'), fillOpacity: 1, weight: 2 }).addTo(peta);
                    peta.panTo([lat, lng]);
                }
                $('info-pin').textContent = km.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km dari toko, ongkir otomatis ' + rupiah(otomatis)
                    + (luar ? '. Di luar area antar (maks. ' + D.jarakMaks + ' km).' : '.');
                $('info-pin').classList.toggle('text-danger', luar);
                $('hapus-pin').classList.remove('hidden');
                if (isiOngkir && !luar) $('ongkir').value = otomatis.toLocaleString('id-ID');
                hitung();
            }
            $('hapus-pin').addEventListener('click', () => {
                $('lat').value = ''; $('lng').value = ''; $('tempel-lokasi').value = '';
                otomatis = null;
                if (pin) { peta.removeLayer(pin); pin = null; }
                $('info-pin').textContent = 'Klik peta untuk menaruh pin.';
                $('info-pin').classList.remove('text-danger');
                $('hapus-pin').classList.add('hidden');
                hitung();
            });
            // Koordinat polos, atau tautan lokasi yang memuat "lat,lng" (tautan pendek maps.app.goo.gl tidak memuatnya)
            $('tempel-lokasi').addEventListener('input', () => {
                const teks = $('tempel-lokasi').value.replace(/%2C/gi, ',');
                const m = teks.match(/(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})/);
                if (m) taruhPin(Number(m[1]), Number(m[2]), true);
                else if (teks.trim()) $('info-pin').textContent = 'Koordinat belum terbaca. Contoh: -6.5538, 107.7679. Tautan pendek dibuka dulu di Google Maps.';
            });
            const rapikanOngkir = () => { const n = $('ongkir').value.replace(/\D/g, ''); $('ongkir').value = n ? Number(n).toLocaleString('id-ID') : ''; };
            $('ongkir').addEventListener('input', () => { rapikanOngkir(); hitung(); });

            // ---------- Total & syarat simpan. Mengembalikan pesan kalau belum lengkap ----------
            function hitung() {
                const subtotal = baris.reduce((n, b) => n + b.jumlah * satuanDari(b).harga, 0);
                const ongkir = antar() ? angka($('ongkir').value) : 0;
                $('kotak-antar').classList.toggle('hidden', !antar());
                $('info-qris').classList.toggle('hidden', metode() === 'cod');
                $('t-subtotal').textContent = rupiah(subtotal);
                $('t-ongkir').textContent = antar() ? rupiah(ongkir) : 'Gratis';
                $('t-total').textContent = rupiah(subtotal + ongkir);

                if (!baris.length) return 'Tambahkan barang dulu.';
                if (baris.some((b) => terpakai(b.varian.id) > b.varian.stok)) return 'Ada barang yang stoknya tidak cukup.';
                if (!$('no-hp').value.trim() || !$('nama').value.trim()) return 'Isi nomor HP dan nama pelanggan.';
                if (antar()) {
                    if (subtotal < D.minimalOrder) return 'Belanja belum mencapai minimal antar ' + rupiah(D.minimalOrder) + '.';
                    if ($('alamat').value.trim().length < 10) return 'Alamat minimal 10 karakter.';
                    if ($('ongkir').value === '') return 'Isi ongkir atau taruh pin lokasi.';
                }
                return '';
            }
            document.querySelectorAll('[name="pengambilan"], [name="metode"]').forEach((r) => r.addEventListener('change', () => {
                hitung();
                siapkanPeta();
                if (peta) setTimeout(() => peta.invalidateSize(), 0); // peta yang tadinya tersembunyi perlu diukur ulang
            }));
            $('form-pesanan').addEventListener('submit', (e) => {
                const pesan = hitung();
                $('pesan-form').textContent = pesan;
                $('pesan-form').classList.toggle('hidden', !pesan);
                if (pesan) { e.preventDefault(); return; }
                $('simpan').disabled = true; // cegah klik ganda (server juga memakai token)
            });

            // ---------- Awal (termasuk kembali dari validasi server) ----------
            rapikanOngkir();
            hitung();
            siapkanPeta();
            if ($('lat').value && $('lng').value) taruhPin(Number($('lat').value), Number($('lng').value), false);
            if (D.itemLama.length) {
                ambil(D.urlVarian + '?ids=' + [...new Set(D.itemLama.map((i) => i.varian_id))].join(',')).then((varian) => {
                    D.itemLama.forEach((i) => {
                        const v = varian.find((x) => x.id === i.varian_id);
                        if (v && v.satuan.some((s) => s.id === i.satuan_id)) baris.push({ varian: v, satuan_id: i.satuan_id, jumlah: i.jumlah });
                    });
                    gambarBarang();
                }).catch(() => pesanBarang('Barang gagal dimuat ulang. Tambahkan lagi.'));
            }
        });
    </script>
@endpush
