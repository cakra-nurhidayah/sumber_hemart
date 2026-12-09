@extends('layouts.pelanggan')

{{--
    Checkout (F4, F5, G1, G2, G5, H1–H3, J2a). Alur 5.1 dan 5.2.
    Form hanya mengirim PILIHAN pelanggan (pengambilan, alamat_id, catatan, metode, poin). Ongkir, potongan, dan total
    dihitung ulang server dari alamat tersimpan + pengaturan; angka di halaman ini hanya perkiraan.
    Simulasi: ?tutup=1 (lewat jam pesan terakhir), ?tamu=1 (seharusnya di-redirect ke /masuk oleh middleware auth).
--}}

@php
    $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
    // DUMMY: nanti diganti dari controller
    $pengaturan = $pengaturan ?? $dummy['pengaturan'];
    $pelanggan = $pelanggan ?? $dummy['pelanggan'];
    $alamat = $alamat ?? $dummy['alamat'];
    // DUMMY: sudah lewat jam pesan terakhir? Backend: now('Asia/Jakarta') > jam_pesan_terakhir
    $sudahTutup = $sudahTutup ?? request()->boolean('tutup');

    // DUMMY: isi keranjang yang valid (jumlah sudah disesuaikan stok)
    if (!isset($item)) {
        $item = [];
        foreach ($dummy['keranjang'] as $k) {
            foreach ($dummy['produk'] as $p) {
                foreach ($p['varian'] as $v) {
                    if ($v['id'] !== $k['varian_id']) continue;
                    $s = collect($v['satuan'])->firstWhere('id', $k['satuan_id']);
                    $jumlah = min($k['jumlah'], intdiv($v['stok'], $s['isi']));
                    if ($jumlah > 0) {
                        $item[] = ['nama' => $p['nama'] . ' ' . $v['ukuran'], 'nama_satuan' => $s['nama'], 'jumlah' => $jumlah, 'subtotal' => $jumlah * $s['harga']];
                    }
                }
            }
        }
    }
    $subtotal = array_sum(array_column($item, 'subtotal'));
    $bisaAntar = $subtotal >= $pengaturan['minimal_order'];
    $alamatUtama = collect($alamat)->firstWhere('utama', true) ?? ($alamat[0] ?? null);
    $poinMaks = min($pelanggan['saldo_poin'], intdiv($subtotal, $pengaturan['nilai_poin_rupiah']));
    $bisaPakaiPoin = $poinMaks >= $pengaturan['minimal_tukar_poin'];

    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $kartuPilihan = 'flex items-start gap-3 rounded-md border-2 border-outline-variant bg-white px-3 py-3 cursor-pointer transition-colors duration-state-change has-[:checked]:border-primary has-[:checked]:bg-mint has-[:disabled]:opacity-50 has-[:disabled]:cursor-not-allowed';

    $dataCheckout = [
        'toko' => ['lat' => $pengaturan['lat_toko'], 'lng' => $pengaturan['lng_toko']],
        'alamat' => array_map(fn ($a) => ['id' => $a['id'], 'lat' => $a['lat'], 'lng' => $a['lng']], $alamat),
        'tarifPerKm' => $pengaturan['tarif_ongkir_per_km'],
        'jarakMaks' => $pengaturan['jarak_maks_km'],
        'subtotal' => $subtotal,
        'nilaiPoin' => $pengaturan['nilai_poin_rupiah'],
        'minPoin' => $pengaturan['minimal_tukar_poin'],
        'poinMaks' => $poinMaks,
    ];
@endphp

@section('title', 'Checkout — Sumber Hemart')
@section('active_nav', 'keranjang')
@section('header', 'sub')
@section('judul_sub', 'Checkout')
@section('kembali', route('pelanggan.keranjang'))

@include('pelanggan.partials.peta')

@section('content')
    <h1 class="hidden lg:block font-display text-headline-lg text-primary-dark mb-4">Checkout</h1>

    @if ($sudahTutup)
        <p class="mb-4 rounded-md bg-danger-container text-on-danger-container px-4 py-3 text-body-md" role="alert">
            Pemesanan online hari ini sudah ditutup (pesanan terakhir pukul {{ str_replace(':', '.', $pengaturan['jam_pesan_terakhir']) }}). Keranjangmu tetap tersimpan, silakan pesan lagi besok.
        </p>
    @endif

    {{-- TODO backend: action="{{ route('pelanggan.checkout.store') }}" (POST). Kunci stok + saldo poin dalam satu transaksi --}}
    <form id="form-checkout" method="POST" action="#" class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_22rem] gap-4 items-start">
        @csrf
        <div class="flex flex-col gap-4 min-w-0">
            {{-- ===== 1. Cara terima ===== --}}
            <section aria-labelledby="judul-terima" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                <h2 id="judul-terima" class="text-title-md text-primary-dark">Cara Terima Barang</h2>
                <div class="grid grid-cols-2 gap-2">
                    <label class="{{ $kartuPilihan }}">
                        <input type="radio" name="pengambilan" value="antar" class="input-terima mt-0.5 accent-primary" @checked($bisaAntar) @disabled(!$bisaAntar)>
                        <span class="flex flex-col">
                            <span class="text-label-lg text-on-surface inline-flex items-center gap-1"><span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">two_wheeler</span>Antar</span>
                            <span class="text-body-sm text-on-surface-variant">Ongkir {{ $rupiah($pengaturan['tarif_ongkir_per_km']) }}/km</span>
                        </span>
                    </label>
                    <label class="{{ $kartuPilihan }}">
                        <input type="radio" name="pengambilan" value="ambil" class="input-terima mt-0.5 accent-primary" @checked(!$bisaAntar)>
                        <span class="flex flex-col">
                            <span class="text-label-lg text-on-surface inline-flex items-center gap-1"><span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">storefront</span>Ambil di Toko</span>
                            <span class="text-body-sm text-on-surface-variant">Tanpa ongkir</span>
                        </span>
                    </label>
                </div>
                @unless ($bisaAntar)
                    <p class="text-body-sm text-on-surface-variant">Antar tersedia mulai belanja {{ $rupiah($pengaturan['minimal_order']) }}. <a href="{{ route('pelanggan.produk') }}" class="text-primary hover:underline">Tambah belanja</a></p>
                @endunless
            </section>

            {{-- ===== 2a. Alamat (antar) ===== --}}
            <section id="bagian-antar" aria-labelledby="judul-alamat" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3" @unless ($bisaAntar) hidden @endunless>
                <div class="flex items-center justify-between gap-2">
                    <h2 id="judul-alamat" class="text-title-md text-primary-dark">Alamat Pengantaran</h2>
                    <a href="{{ route('pelanggan.akun', ['tambah_alamat' => 1, 'kembali' => 'checkout']) }}" class="inline-flex items-center gap-1 text-label-md text-primary hover:underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_location_alt</span>Tambah alamat
                    </a>
                </div>
                @if (count($alamat) === 0)
                    <p class="rounded-md bg-cream px-3 py-2 text-body-md">Belum ada alamat. <a href="{{ route('pelanggan.akun', ['tambah_alamat' => 1, 'kembali' => 'checkout']) }}" class="text-primary hover:underline">Tambah alamat dan pin lokasi</a> dulu.</p>
                @else
                    <div class="flex flex-col gap-2">
                        @foreach ($alamat as $a)
                            <label class="{{ $kartuPilihan }}">
                                <input type="radio" name="alamat_id" value="{{ $a['id'] }}" class="input-alamat mt-0.5 accent-primary" @checked($alamatUtama && $a['id'] === $alamatUtama['id'])>
                                <span class="flex-1 min-w-0 flex flex-col gap-0.5">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-label-lg text-on-surface">{{ $a['label'] }}</span>
                                        @if ($a['utama']) <x-owner.status-badge variant="mint">Utama</x-owner.status-badge> @endif
                                        <span class="label-jarak" data-alamat="{{ $a['id'] }}"></span>
                                    </span>
                                    <span class="text-body-sm text-on-surface">{{ $a['nama_penerima'] }} · <span class="tabular-nums">{{ $a['no_hp_penerima'] }}</span></span>
                                    <span class="text-body-sm text-on-surface-variant">{{ $a['alamat_lengkap'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div id="peta-checkout" class="h-48 lg:h-56 rounded-md overflow-hidden border border-outline-variant bg-mint z-0" role="img" aria-label="Peta posisi toko dan alamat pengantaran"></div>
                    <p class="text-body-sm text-on-surface-variant">Jarak dihitung garis lurus dari toko ke pin alamat. Ongkir bisa disesuaikan toko kalau jalannya jauh memutar.</p>
                @endif
            </section>

            {{-- ===== 2b. Ambil di toko ===== --}}
            <section id="bagian-ambil" aria-labelledby="judul-ambil" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-2" @if ($bisaAntar) hidden @endif>
                <h2 id="judul-ambil" class="text-title-md text-primary-dark">Ambil di Toko</h2>
                <p class="flex items-start gap-2 text-body-md">
                    <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">location_on</span>
                    <span>{{ $pengaturan['nama_toko'] }}, {{ $pengaturan['alamat_toko'] }}<br><span class="text-body-sm text-on-surface-variant">Buka sampai pukul {{ str_replace(':', '.', $pengaturan['jam_tutup']) }}. Ambil setelah status pesanan "Siap Diambil".</span></span>
                </p>
            </section>

            {{-- ===== 3. Catatan ===== --}}
            <section aria-labelledby="judul-catatan" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-2">
                <label for="catatan" id="judul-catatan" class="text-title-md text-primary-dark">Catatan <span class="text-body-sm text-on-surface-variant font-normal">(opsional)</span></label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="255" placeholder="Contoh: rumah cat hijau dekat masjid, titip di pos satpam" class="{{ $input }}"></textarea>
            </section>

            {{-- ===== 4. Pembayaran ===== --}}
            <section aria-labelledby="judul-bayar" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                <h2 id="judul-bayar" class="text-title-md text-primary-dark">Pembayaran</h2>
                <div class="flex flex-col gap-2">
                    <label class="{{ $kartuPilihan }}">
                        <input type="radio" name="metode" value="cod" class="input-metode mt-0.5 accent-primary" checked>
                        <span class="flex flex-col">
                            <span id="label-cod" class="text-label-lg text-on-surface">Bayar di Tempat (COD)</span>
                            <span id="ket-cod" class="text-body-sm text-on-surface-variant">Bayar tunai ke pengantar saat barang sampai.</span>
                        </span>
                    </label>
                    <label class="{{ $kartuPilihan }}">
                        <input type="radio" name="metode" value="qris" class="input-metode mt-0.5 accent-primary">
                        <span class="flex flex-col">
                            <span class="text-label-lg text-on-surface">QRIS</span>
                            <span class="text-body-sm text-on-surface-variant">Scan QRIS toko, lalu unggah bukti bayar.</span>
                        </span>
                    </label>
                    <label class="{{ $kartuPilihan }}">
                        <input type="radio" name="metode" value="transfer" class="input-metode mt-0.5 accent-primary">
                        <span class="flex flex-col">
                            <span class="text-label-lg text-on-surface">Transfer Bank</span>
                            <span class="text-body-sm text-on-surface-variant">Transfer ke rekening {{ $pengaturan['rekening']['bank'] }} toko, lalu unggah bukti.</span>
                        </span>
                    </label>
                </div>
                <p id="info-bayar-online" class="hidden rounded-md bg-cream px-3 py-2 text-body-sm text-on-surface">
                    Unggah bukti bayar paling lambat {{ intdiv($pengaturan['batas_bayar_menit'], 60) }} jam setelah pesanan dibuat. Lewat dari itu pesanan otomatis batal.
                </p>
            </section>

            {{-- ===== 5. Poin (J2a) ===== --}}
            <section aria-labelledby="judul-poin" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="judul-poin" class="text-title-md text-primary-dark">Pakai Poin</h2>
                    <span class="text-body-sm text-on-surface-variant">Saldo <strong class="text-primary-dark tabular-nums">{{ $pelanggan['saldo_poin'] }}</strong> poin</span>
                </div>
                @if ($bisaPakaiPoin)
                    <label class="flex items-center gap-2 text-body-md cursor-pointer">
                        <input type="checkbox" id="pakai-poin" class="w-4 h-4 accent-primary">
                        Potong belanja pakai poin (1 poin = {{ $rupiah($pengaturan['nilai_poin_rupiah']) }})
                    </label>
                    <div id="kotak-poin" class="hidden items-center gap-2">
                        <input type="number" name="poin_dipakai" id="jumlah-poin" min="{{ $pengaturan['minimal_tukar_poin'] }}" max="{{ $poinMaks }}" value="{{ $poinMaks }}" disabled class="{{ $input }} w-28 tabular-nums" aria-label="Jumlah poin">
                        <span class="text-body-sm text-on-surface-variant">poin · min. {{ $pengaturan['minimal_tukar_poin'] }}, maks. {{ $poinMaks }}</span>
                    </div>
                    <p id="pesan-poin" class="hidden text-body-sm text-danger" role="alert"></p>
                @else
                    <p class="text-body-sm text-on-surface-variant">
                        Poin bisa dipakai mulai {{ $pengaturan['minimal_tukar_poin'] }} poin. <a href="{{ route('pelanggan.tukar-minyak') }}" class="text-primary hover:underline">Kumpulkan poin dari minyak jelantah</a>.
                    </p>
                @endif
            </section>
        </div>

        {{-- ===== Ringkasan ===== --}}
        <aside aria-labelledby="judul-ringkasan" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3 lg:sticky lg:top-24">
            <h2 id="judul-ringkasan" class="text-title-md text-primary-dark">Ringkasan Pesanan</h2>
            <details class="group rounded-md border border-outline-variant">
                <summary class="list-none cursor-pointer px-3 py-2 flex items-center justify-between text-label-md text-on-surface">
                    {{ count($item) }} jenis barang
                    <span class="material-symbols-outlined text-[18px] transition-transform duration-state-change group-open:rotate-180" aria-hidden="true">expand_more</span>
                </summary>
                <ul class="px-3 pb-2 flex flex-col gap-1.5 text-body-sm">
                    @foreach ($item as $i)
                        <li class="flex justify-between gap-2"><span>{{ $i['nama'] }} <span class="text-on-surface-variant">· {{ $i['jumlah'] }} {{ $i['nama_satuan'] }}</span></span><span class="tabular-nums shrink-0">{{ $rupiah($i['subtotal']) }}</span></li>
                    @endforeach
                </ul>
            </details>
            <dl class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1.5 text-body-md">
                <dt class="text-on-surface-variant">Subtotal</dt>
                <dd class="text-right tabular-nums">{{ $rupiah($subtotal) }}</dd>
                <dt class="text-on-surface-variant">Ongkir <span id="ket-jarak" class="text-body-sm"></span></dt>
                <dd id="ringkas-ongkir" class="text-right tabular-nums">Rp 0</dd>
                <dt id="dt-potongan" class="hidden text-on-surface-variant">Potongan poin</dt>
                <dd id="dd-potongan" class="hidden text-right tabular-nums text-primary-dark"></dd>
                <dt class="border-t border-outline-variant pt-2 text-label-lg text-primary-dark">Total</dt>
                <dd id="ringkas-total" class="border-t border-outline-variant pt-2 text-right font-display text-headline-md text-primary-dark tabular-nums"></dd>
            </dl>

            <div class="fixed lg:static inset-x-0 bottom-0 z-20 bg-white border-t lg:border-0 border-outline-variant shadow-nav lg:shadow-none px-4 py-3 lg:p-0 flex items-center gap-3">
                <span class="flex flex-col lg:hidden">
                    <span class="text-body-sm text-on-surface-variant">Total</span>
                    <span id="bar-total" class="font-display text-headline-md text-primary-dark tabular-nums"></span>
                </span>
                <button type="submit" id="buat-pesanan" class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change" @disabled($sudahTutup)>
                    Buat Pesanan
                </button>
            </div>
            <p id="pesan-checkout" class="hidden text-body-sm text-danger" role="alert"></p>
        </aside>
    </form>
@endsection

@push('scripts')
    <script id="data-checkout" type="application/json">{!! json_encode($dataCheckout, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const D = JSON.parse($('data-checkout').textContent);
            const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
            const warna = (nama) => getComputedStyle(document.documentElement).getPropertyValue('--color-' + nama).trim();
            const jarak = {};
            D.alamat.forEach((a) => { jarak[a.id] = (a.lat !== null) ? window.jarakKm(D.toko.lat, D.toko.lng, a.lat, a.lng) : null; });

            // Label jarak + nonaktifkan alamat di luar area
            document.querySelectorAll('.label-jarak').forEach((el) => {
                const id = Number(el.dataset.alamat), km = jarak[id];
                const input = document.querySelector('.input-alamat[value="' + id + '"]');
                if (km === null) { el.innerHTML = '<span class="text-label-sm text-danger">Belum ada pin</span>'; input.disabled = true; return; }
                const luar = km > D.jarakMaks;
                el.innerHTML = '<span class="text-label-sm ' + (luar ? 'text-danger' : 'text-on-surface-variant') + '"></span>';
                el.firstChild.textContent = km.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km' + (luar ? ' · di luar area antar (maks. ' + D.jarakMaks + ' km)' : '');
                input.disabled = luar;
                if (luar && input.checked) input.checked = false;
            });
            if (!document.querySelector('.input-alamat:checked')) {
                const pertama = document.querySelector('.input-alamat:not(:disabled)');
                if (pertama) pertama.checked = true;
            }

            // Peta
            let peta = null, penandaAlamat = null, garis = null;
            if ($('peta-checkout')) {
                peta = window.buatPeta('peta-checkout', D.toko.lat, D.toko.lng, 13);
                if (peta) {
                    L.circleMarker([D.toko.lat, D.toko.lng], { radius: 9, color: warna('primary-dark'), fillColor: warna('accent'), fillOpacity: 1, weight: 2 }).addTo(peta).bindTooltip('Toko');
                }
            }
            function gambarPeta(a) {
                if (!peta || !a || a.lat === null) return;
                if (penandaAlamat) peta.removeLayer(penandaAlamat);
                if (garis) peta.removeLayer(garis);
                penandaAlamat = L.circleMarker([a.lat, a.lng], { radius: 9, color: warna('primary-dark'), fillColor: warna('primary'), fillOpacity: 1, weight: 2 }).addTo(peta).bindTooltip('Alamat');
                garis = L.polyline([[D.toko.lat, D.toko.lng], [a.lat, a.lng]], { color: warna('primary'), dashArray: '6 6', weight: 2 }).addTo(peta);
                peta.fitBounds(garis.getBounds(), { padding: [30, 30] });
            }

            const pengambilan = () => document.querySelector('.input-terima:checked')?.value;
            const alamatId = () => Number(document.querySelector('.input-alamat:checked')?.value || 0);
            const metode = () => document.querySelector('.input-metode:checked').value;

            function hitung() {
                const antar = pengambilan() === 'antar';
                $('bagian-antar').hidden = !antar;
                $('bagian-ambil').hidden = antar;
                if (antar && peta) setTimeout(() => peta.invalidateSize(), 0); // peta yang tadinya tersembunyi perlu diukur ulang
                $('label-cod').textContent = antar ? 'Bayar di Tempat (COD)' : 'Bayar di Toko';
                $('ket-cod').textContent = antar ? 'Bayar tunai ke pengantar saat barang sampai.' : 'Bayar tunai di kasir saat mengambil barang.';
                $('info-bayar-online').classList.toggle('hidden', metode() === 'cod');

                let ongkir = 0, pesan = '';
                if (antar) {
                    const km = jarak[alamatId()];
                    if (!alamatId() || km == null) { pesan = 'Pilih alamat pengantaran yang masih dalam area.'; $('ket-jarak').textContent = ''; }
                    else {
                        ongkir = window.hitungOngkir(km, D.tarifPerKm);
                        $('ket-jarak').textContent = '(' + km.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km)';
                        gambarPeta(D.alamat.find((a) => a.id === alamatId()));
                    }
                } else { $('ket-jarak').textContent = ''; }

                // Poin: potongan tidak boleh melebihi subtotal belanja; min & maks dicek ulang server setelah saldo dikunci
                let potongan = 0;
                const cek = $('pakai-poin');
                if (cek && cek.checked) {
                    const p = parseInt($('jumlah-poin').value, 10) || 0;
                    let pp = '';
                    if (p < D.minPoin) pp = 'Minimal ' + D.minPoin + ' poin.';
                    else if (p > D.poinMaks) pp = 'Maksimal ' + D.poinMaks + ' poin.';
                    else potongan = p * D.nilaiPoin;
                    $('pesan-poin').textContent = pp;
                    $('pesan-poin').classList.toggle('hidden', !pp);
                    pesan = pesan || pp;
                }
                $('dt-potongan').classList.toggle('hidden', !potongan);
                $('dd-potongan').classList.toggle('hidden', !potongan);
                $('dd-potongan').textContent = '−' + rupiah(potongan);

                const total = D.subtotal + ongkir - potongan;
                $('ringkas-ongkir').textContent = antar ? rupiah(ongkir) : 'Gratis';
                $('ringkas-total').textContent = rupiah(total);
                $('bar-total').textContent = rupiah(total);
                $('pesan-checkout').textContent = pesan;
                $('pesan-checkout').classList.toggle('hidden', !pesan);
                if (!$('buat-pesanan').hasAttribute('data-tutup')) $('buat-pesanan').disabled = !!pesan;
                return { antar, ongkir, potongan, total, pesan };
            }

            @if ($sudahTutup)
                $('buat-pesanan').setAttribute('data-tutup', '');
            @endif

            document.querySelectorAll('.input-terima, .input-alamat, .input-metode').forEach((r) => r.addEventListener('change', hitung));
            const cek = $('pakai-poin');
            if (cek) {
                cek.addEventListener('change', function () {
                    $('kotak-poin').classList.toggle('hidden', !cek.checked);
                    $('kotak-poin').classList.toggle('flex', cek.checked);
                    $('jumlah-poin').disabled = !cek.checked; // tidak ikut terkirim kalau tidak dipakai
                    hitung();
                });
                $('jumlah-poin').addEventListener('input', hitung);
            }

            $('form-checkout').addEventListener('submit', function (e) {
                const h = hitung();
                if (h.pesan || $('buat-pesanan').disabled) { e.preventDefault(); return; }
                if (this.getAttribute('action') === '#') {
                    e.preventDefault();
                    // DUMMY: simulasi alur setelah pesanan dibuat
                    const online = metode() !== 'cod';
                    alert('Tampilan saja: pesanan belum benar-benar dibuat.\nSetelah backend jalan: ' + (online ? 'diarahkan ke halaman unggah bukti bayar.' : 'diarahkan ke detail pesanan.'));
                    location.href = online ? @json(route('pelanggan.bayar', 1051)) : @json(route('pelanggan.pesanan.detail', 1054));
                    return;
                }
                $('buat-pesanan').disabled = true; // cegah pesanan ganda
            });

            hitung();
        });
    </script>
@endpush
