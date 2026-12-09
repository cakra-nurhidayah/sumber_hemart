@extends('layouts.pelanggan')

{{--
    Akun & Alamat (A3): profil, ubah password, kelola alamat + pin lokasi (G1), keluar.
    Pin alamat: peta digeser sampai penanda di tengah tepat di rumah (pola "pin di tengah", tanpa file ikon).
    ?tambah_alamat=1 membuka form alamat langsung; &kembali=checkout → backend redirect ke checkout setelah simpan.
--}}

@php
    $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
    // DUMMY: nanti diganti dari controller
    $pelanggan = $pelanggan ?? $dummy['pelanggan'];
    $alamat = $alamat ?? $dummy['alamat'];   // auth()->user()->alamat()->orderByDesc('utama')->get()
    $pengaturan = $pengaturan ?? $dummy['pengaturan'];
    $maksAlamat = 5; // [Asumsi] batas jumlah alamat per pelanggan

    $inisial = collect(explode(' ', $pelanggan['nama']))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode('');
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
    $dataAkun = [
        'toko' => ['lat' => $pengaturan['lat_toko'], 'lng' => $pengaturan['lng_toko']],
        'jarakMaks' => $pengaturan['jarak_maks_km'],
        'alamat' => $alamat,
        'bukaTambah' => request()->boolean('tambah_alamat'),
        'kembaliCheckout' => request('kembali') === 'checkout',
    ];
@endphp

@section('title', 'Akun Saya — Sumber Hemart')
@section('active_nav', 'akun')

@include('pelanggan.partials.peta')

@section('content')
    <div class="max-w-3xl mx-auto flex flex-col gap-4">
        <h1 class="font-display text-headline-lg text-primary-dark">Akun Saya</h1>

        {{-- ===== Profil ===== --}}
        <section aria-label="Profil" class="bg-white rounded-md shadow-card p-4 flex items-center gap-4">
            <span class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-display text-headline-md shrink-0">{{ $inisial }}</span>
            <div class="flex-1 min-w-0 flex flex-col">
                <p class="text-title-md text-on-surface truncate">{{ $pelanggan['nama'] }}</p>
                <p class="text-body-md text-on-surface-variant tabular-nums">{{ $pelanggan['no_hp'] }}</p>
            </div>
            <a href="{{ route('pelanggan.tukar-minyak') }}" class="flex flex-col items-end shrink-0 rounded-md bg-cream px-3 py-2 hover:bg-primary-container transition-colors duration-state-change">
                <span class="text-label-sm text-on-surface-variant">Poin</span>
                <span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $pelanggan['saldo_poin'] }}</span>
            </a>
        </section>

        {{-- ===== Alamat ===== --}}
        <section aria-labelledby="judul-alamat" class="bg-white rounded-md shadow-card flex flex-col">
            <header class="px-4 pt-4 pb-3 flex items-center justify-between gap-2">
                <h2 id="judul-alamat" class="text-title-md text-primary-dark">Alamat Saya <span class="text-body-sm text-on-surface-variant font-normal">({{ count($alamat) }}/{{ $maksAlamat }})</span></h2>
                <button type="button" id="tambah-alamat" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline text-label-md text-primary-dark hover:bg-mint disabled:opacity-50 disabled:cursor-not-allowed" @disabled(count($alamat) >= $maksAlamat)>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_location_alt</span> Tambah
                </button>
            </header>
            @if (count($alamat) === 0)
                <p class="px-4 pb-6 text-body-md text-on-surface-variant">Belum ada alamat. Tambahkan alamat + pin lokasi supaya ongkir bisa dihitung.</p>
            @else
                <ul class="divide-y divide-outline-variant border-t border-outline-variant">
                    @foreach ($alamat as $a)
                        <li class="px-4 py-3 flex items-start gap-3">
                            <span class="material-symbols-outlined text-[22px] text-primary mt-0.5" aria-hidden="true">{{ $a['label'] === 'Kantor' ? 'work' : 'home' }}</span>
                            <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                                <p class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-label-lg text-on-surface">{{ $a['label'] }}</span>
                                    @if ($a['utama'])
                                        <x-owner.status-badge variant="mint">Utama</x-owner.status-badge>
                                    @endif
                                    <span class="label-jarak text-label-sm" data-lat="{{ $a['lat'] }}" data-lng="{{ $a['lng'] }}"></span>
                                </p>
                                <p class="text-body-sm text-on-surface">{{ $a['nama_penerima'] }} · <span class="tabular-nums">{{ $a['no_hp_penerima'] }}</span></p>
                                <p class="text-body-sm text-on-surface-variant">{{ $a['alamat_lengkap'] }}</p>
                                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                                    <button type="button" class="ubah-alamat text-label-md text-primary hover:underline" data-id="{{ $a['id'] }}">Ubah</button>
                                    @unless ($a['utama'])
                                        {{-- TODO backend: PATCH route('pelanggan.alamat.utama', id) --}}
                                        <button type="button" class="aksi-dummy text-label-md text-primary hover:underline">Jadikan utama</button>
                                        {{-- TODO backend: DELETE route('pelanggan.alamat.destroy', id) + konfirmasi --}}
                                        <button type="button" class="hapus-alamat text-label-md text-danger hover:underline" data-label="{{ $a['label'] }}">Hapus</button>
                                    @endunless
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ===== Ubah password ===== --}}
        <details class="group bg-white rounded-md shadow-card">
            <summary class="list-none cursor-pointer px-4 py-3.5 flex items-center justify-between text-title-md text-primary-dark">
                <span class="inline-flex items-center gap-2"><span class="material-symbols-outlined text-[22px]" aria-hidden="true">lock</span>Ubah Password</span>
                <span class="material-symbols-outlined text-[22px] transition-transform duration-state-change group-open:rotate-180" aria-hidden="true">expand_more</span>
            </summary>
            {{-- TODO backend: action="{{ route('pelanggan.password.update') }}" (PUT) — rule current_password --}}
            <form method="POST" action="#" class="form-dummy px-4 pb-4 flex flex-col gap-3">
                @csrf
                @method('PUT')
                <label class="flex flex-col gap-1">
                    <span class="text-label-md text-primary-dark">Password sekarang</span>
                    <input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}">
                </label>
                <label class="flex flex-col gap-1">
                    <span class="text-label-md text-primary-dark">Password baru</span>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                </label>
                <label class="flex flex-col gap-1">
                    <span class="text-label-md text-primary-dark">Ulangi password baru</span>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }}">
                </label>
                <button type="submit" class="self-end px-5 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Simpan Password</button>
            </form>
        </details>
        <p class="-mt-2 text-body-sm text-on-surface-variant">Nomor HP dipakai untuk masuk. Untuk menggantinya, hubungi toko.</p>

        {{-- ===== Keluar ===== --}}
        {{-- TODO backend: action="{{ route('logout') }}" --}}
        <form method="POST" action="#" class="form-dummy">
            @csrf
            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 rounded border border-outline bg-white text-label-lg text-danger hover:bg-danger-container">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span> Keluar
            </button>
        </form>
    </div>

    {{-- ================= Form alamat (sheet) ================= --}}
    <div id="modal-alamat" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-form-alamat">
        {{-- TODO backend: POST route('pelanggan.alamat.store') / PUT route('pelanggan.alamat.update', id) --}}
        <form id="form-alamat" method="POST" action="#" class="w-full sm:max-w-lg bg-white rounded-t-lg sm:rounded-md max-h-[92dvh] overflow-y-auto p-5 shadow-header flex flex-col gap-4">
            @csrf
            <input type="hidden" name="_method" id="metode-alamat" value="POST">
            <input type="hidden" name="lat" id="lat">
            <input type="hidden" name="lng" id="lng">
            @if (request('kembali') === 'checkout')
                <input type="hidden" name="kembali" value="checkout">
            @endif
            <div class="flex items-center justify-between gap-2">
                <h2 id="judul-form-alamat" class="font-display text-headline-md text-primary-dark">Tambah Alamat</h2>
                <button type="button" data-tutup-modal class="p-1 rounded-full text-on-surface-variant hover:bg-mint" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
                </button>
            </div>

            {{-- Pin lokasi --}}
            <div class="flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-label-md text-primary-dark">Pin lokasi <span class="text-danger">*</span></span>
                    <button type="button" id="lokasi-saya" class="inline-flex items-center gap-1 text-label-md text-primary hover:underline">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">my_location</span> Pakai lokasi saya
                    </button>
                </div>
                <div class="relative h-56 rounded-md overflow-hidden border border-outline-variant bg-mint z-0">
                    <div id="peta-alamat" class="absolute inset-0" role="application" aria-label="Geser peta sampai pin tepat di lokasi rumah"></div>
                    {{-- Pin tetap di tengah; peta yang digeser --}}
                    <span class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-full z-[500] text-danger" aria-hidden="true">
                        <span class="material-symbols-outlined text-[40px]" style="font-variation-settings: 'FILL' 1;">location_on</span>
                    </span>
                </div>
                <p id="info-pin" class="text-body-sm text-on-surface-variant">Geser peta sampai pin merah tepat di rumahmu.</p>
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend class="text-label-md text-primary-dark mb-1">Label</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (['Rumah', 'Kantor', 'Rumah Ibu'] as $l)
                        <button type="button" class="label-cepat px-3 py-1 rounded-full border border-outline text-label-md text-on-surface-variant hover:border-primary">{{ $l }}</button>
                    @endforeach
                </div>
                <input type="text" name="label" id="input-label" required maxlength="50" value="Rumah" class="{{ $input }}" aria-label="Label alamat">
            </fieldset>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex flex-col gap-1">
                    <span class="text-label-md text-primary-dark">Nama penerima <span class="text-danger">*</span></span>
                    <input type="text" name="nama_penerima" id="input-penerima" required maxlength="100" value="{{ $pelanggan['nama'] }}" class="{{ $input }}">
                </label>
                <label class="flex flex-col gap-1">
                    <span class="text-label-md text-primary-dark">No. HP penerima <span class="text-danger">*</span></span>
                    <input type="tel" name="no_hp_penerima" id="input-hp" required maxlength="20" inputmode="tel" pattern="^(\+62|0)8[0-9]{7,12}$" value="{{ $pelanggan['no_hp'] }}" class="{{ $input }} tabular-nums">
                </label>
            </div>
            <label class="flex flex-col gap-1">
                <span class="text-label-md text-primary-dark">Alamat lengkap <span class="text-danger">*</span></span>
                <textarea name="alamat_lengkap" id="input-alamat" required minlength="10" maxlength="255" rows="2" placeholder="Nama jalan, nomor rumah, RT/RW, patokan" class="{{ $input }}"></textarea>
            </label>
            <label class="flex items-center gap-2 text-body-md cursor-pointer">
                <input type="checkbox" name="utama" id="input-utama" value="1" class="w-4 h-4 accent-primary"> Jadikan alamat utama
            </label>
            <p id="pesan-alamat" class="hidden text-body-sm text-danger" role="alert"></p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" data-tutup-modal class="px-3 py-2.5 rounded border border-outline text-label-lg hover:bg-mint">Batal</button>
                <button type="submit" class="px-3 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Simpan Alamat</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script id="data-akun" type="application/json">{!! json_encode($dataAkun, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const D = JSON.parse($('data-akun').textContent);
            const fmtKm = (km) => km.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km';

            // Jarak tiap alamat
            document.querySelectorAll('.label-jarak').forEach((el) => {
                if (!el.dataset.lat) { el.textContent = 'Belum ada pin'; el.classList.add('text-danger'); return; }
                const km = window.jarakKm(D.toko.lat, D.toko.lng, Number(el.dataset.lat), Number(el.dataset.lng));
                el.textContent = fmtKm(km) + (km > D.jarakMaks ? ' · di luar area antar' : '');
                el.classList.add(km > D.jarakMaks ? 'text-danger' : 'text-on-surface-variant');
            });

            // ---------- Form alamat ----------
            const modal = $('modal-alamat');
            let peta = null;
            function perbaruiPin() {
                if (!peta) return;
                const c = peta.getCenter();
                $('lat').value = c.lat.toFixed(7);
                $('lng').value = c.lng.toFixed(7);
                const km = window.jarakKm(D.toko.lat, D.toko.lng, c.lat, c.lng);
                const luar = km > D.jarakMaks;
                $('info-pin').textContent = fmtKm(km) + ' dari toko' + (luar ? ' — di luar area antar (maks. ' + D.jarakMaks + ' km). Alamat tetap bisa disimpan, tapi pesanan hanya bisa diambil di toko.' : '.');
                $('info-pin').className = 'text-body-sm ' + (luar ? 'text-danger' : 'text-on-surface-variant');
            }
            function buka(a) {
                $('judul-form-alamat').textContent = a ? 'Ubah Alamat' : 'Tambah Alamat';
                $('metode-alamat').value = a ? 'PUT' : 'POST';
                $('input-label').value = a ? a.label : 'Rumah';
                if (a) {
                    $('input-penerima').value = a.nama_penerima;
                    $('input-hp').value = a.no_hp_penerima;
                    $('input-alamat').value = a.alamat_lengkap;
                    $('input-utama').checked = a.utama;
                } else { $('input-alamat').value = ''; $('input-utama').checked = D.alamat.length === 0; }
                $('form-alamat').dataset.id = a ? a.id : '';
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                const titik = a && a.lat !== null ? [a.lat, a.lng] : [D.toko.lat, D.toko.lng];
                if (!peta) {
                    peta = window.buatPeta('peta-alamat', titik[0], titik[1], 16);
                    if (peta) peta.on('moveend', perbaruiPin);
                }
                if (peta) { setTimeout(() => { peta.invalidateSize(); peta.setView(titik, 16); perbaruiPin(); }, 0); }
                else { $('info-pin').textContent = 'Peta gagal dimuat. Periksa koneksi lalu coba lagi.'; }
                $('input-label').focus();
            }
            const tutup = () => { modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); };
            $('tambah-alamat').addEventListener('click', () => buka(null));
            document.querySelectorAll('.ubah-alamat').forEach((b) => b.addEventListener('click', () => buka(D.alamat.find((a) => a.id === Number(b.dataset.id)))));
            modal.querySelectorAll('[data-tutup-modal]').forEach((b) => b.addEventListener('click', tutup));
            modal.addEventListener('click', (e) => { if (e.target === modal) tutup(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup(); });
            document.querySelectorAll('.label-cepat').forEach((b) => b.addEventListener('click', () => { $('input-label').value = b.textContent.trim(); }));

            $('lokasi-saya').addEventListener('click', function () {
                if (!navigator.geolocation || !peta) { window.tampilToast('Lokasi tidak tersedia di perangkat ini.'); return; }
                navigator.geolocation.getCurrentPosition(
                    (pos) => peta.setView([pos.coords.latitude, pos.coords.longitude], 17),
                    () => window.tampilToast('Izin lokasi ditolak. Geser peta secara manual.'),
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            });

            $('form-alamat').addEventListener('submit', function (e) {
                let pesan = '';
                if (!$('lat').value) pesan = 'Tentukan pin lokasi di peta.';
                $('pesan-alamat').textContent = pesan;
                $('pesan-alamat').classList.toggle('hidden', !pesan);
                if (pesan) { e.preventDefault(); return; }
                if (this.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: simpan alamat dibuat di MODE BACKEND.' + (D.kembaliCheckout ? '\nSetelah backend jalan, kamu kembali ke checkout.' : ''));
                    tutup();
                }
            });

            document.querySelectorAll('.hapus-alamat').forEach((b) => b.addEventListener('click', () => {
                if (confirm('Hapus alamat "' + b.dataset.label + '"?')) window.tampilToast('Tampilan saja: hapus alamat dibuat di MODE BACKEND.');
            }));
            document.querySelectorAll('.aksi-dummy').forEach((b) => b.addEventListener('click', () => window.tampilToast('Tampilan saja: dibuat di MODE BACKEND.')));
            document.querySelectorAll('.form-dummy').forEach((f) => f.addEventListener('submit', (e) => {
                if (f.getAttribute('action') === '#') { e.preventDefault(); alert('Tampilan saja: dibuat di MODE BACKEND.'); }
            }));

            if (D.bukaTambah) buka(null);
        });
    </script>
@endpush
