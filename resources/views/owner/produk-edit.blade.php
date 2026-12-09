@extends('layouts.owner')

{{--
    Edit Produk (B1, B2, B3, B5, B6). Tidak ada layar Stitch: dirakit dari "Tambah Produk dekstop".
    Satu halaman = satu produk beserta semua variannya. Link "Edit" di Kelola Produk menunjuk ke #varian-{id}.
    Varian/satuan yang sudah tersimpan tidak dihapus, hanya dinonaktifkan (riwayat transaksi merujuknya).
    Stok tidak bisa diubah di sini (hanya lewat Barang Masuk / Opname, supaya tercatat di kartu stok).
--}}

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller (Kategori::orderBy('nama')->get())
    $kategori = $kategori ?? [
        ['id' => 1, 'nama' => 'Sembako'],
        ['id' => 2, 'nama' => 'Minuman'],
        ['id' => 3, 'nama' => 'Makanan Ringan'],
        ['id' => 4, 'nama' => 'Kebutuhan Rumah'],
    ];

    // DUMMY: pilihan nilai satuan.nama (sama dengan Tambah Produk)
    $opsiSatuan = $opsiSatuan ?? ['eceran', 'rencengan'];

    // DUMMY: nanti diganti dari controller (Produk::with('varian.satuan.barcode')->findOrFail($produk))
    // Barcode diratakan ke satuan (satu kode per satuan di form, C1).
    $produk = $produk ?? [
        'id' => 4,
        'nama' => 'Kopi Bubuk Kapal Api',
        'merek' => 'Kapal Api',
        'kategori_id' => 2,
        'foto' => null,
        'aktif' => 1,
        'varian' => [
            [
                'id' => 4, 'ukuran' => '165 g', 'sku' => 'SH-MIN-0088', 'stok' => 0, 'stok_minimum' => 10,
                'berat_gram' => 170, 'harga_beli' => 13800, 'aktif' => 1,
                'satuan' => [
                    ['id' => 7, 'nama' => 'eceran', 'isi' => 1, 'harga' => 15200, 'utama' => 1, 'aktif' => 1, 'barcode' => '8991002101111'],
                    ['id' => 8, 'nama' => 'rencengan', 'isi' => 10, 'harga' => 148000, 'utama' => 0, 'aktif' => 1, 'barcode' => '8991002101128'],
                ],
            ],
            [
                'id' => 12, 'ukuran' => '25 g', 'sku' => 'SH-MIN-0089', 'stok' => 64, 'stok_minimum' => 20,
                'berat_gram' => 27, 'harga_beli' => 1450, 'aktif' => 1,
                'satuan' => [
                    ['id' => 21, 'nama' => 'eceran', 'isi' => 1, 'harga' => 1700, 'utama' => 1, 'aktif' => 1, 'barcode' => '8991002105010'],
                    ['id' => 22, 'nama' => 'rencengan', 'isi' => 10, 'harga' => 16500, 'utama' => 0, 'aktif' => 1, 'barcode' => '8991002105027'],
                ],
            ],
            [
                'id' => 13, 'ukuran' => '380 g', 'sku' => 'SH-MIN-0090', 'stok' => 0, 'stok_minimum' => 0,
                'berat_gram' => 390, 'harga_beli' => null, 'aktif' => 0,
                'satuan' => [
                    ['id' => 23, 'nama' => 'eceran', 'isi' => 1, 'harga' => 32500, 'utama' => 1, 'aktif' => 1, 'barcode' => '8991002103801'],
                ],
            ],
        ],
    ];

    // DUMMY: URL foto (Storage::url($produk->foto)); null = belum ada foto
    $urlFoto = $urlFoto ?? null;

    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Edit Produk — Sumber Hemart')
@section('active_nav', 'produk')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none lg:max-w-5xl lg:w-full lg:mx-auto">
        <div class="flex flex-col gap-1">
            <a href="{{ route('owner.produk') }}" class="inline-flex items-center gap-1 w-fit text-label-md text-mint lg:text-primary-dark hover:underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                Kembali ke Kelola Produk
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Edit Produk</h1>
                <x-owner.status-badge :variant="$produk['aktif'] ? 'primary' : 'cream'" size="md">{{ $produk['aktif'] ? 'Aktif' : 'Nonaktif' }}</x-owner.status-badge>
            </div>
            <p class="text-body-md text-mint lg:text-on-surface-variant">{{ $produk['nama'] }} · {{ count($produk['varian']) }} varian</p>
        </div>
    </header>
@endsection

@section('content')
    {{-- TODO backend: action="{{ route('owner.produk.update', $produk['id']) }}" (PUT, multipart) --}}
    <form
        id="edit-product-form"
        method="POST"
        action="#"
        enctype="multipart/form-data"
        class="flex flex-col gap-6 w-full lg:max-w-5xl lg:mx-auto"
    >
        @csrf
        @method('PUT')

        {{-- Informasi Produk (B1) --}}
        <section aria-labelledby="info-produk-title" class="bg-white rounded-md p-4 sm:p-6 shadow-card flex flex-col gap-4">
            <h2 id="info-produk-title" class="font-display text-title-md text-primary-dark">Informasi Produk</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2 flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="produk-nama" class="{{ $label }}">Nama Produk <span class="text-danger">*</span></label>
                        <input id="produk-nama" type="text" name="nama" required maxlength="200" value="{{ $produk['nama'] }}" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <label for="produk-merek" class="{{ $label }}">Merek</label>
                            <input id="produk-merek" type="text" name="merek" maxlength="100" value="{{ $produk['merek'] }}" class="{{ $input }}">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="produk-kategori" class="{{ $label }}">Kategori <span class="text-danger">*</span></label>
                            <select id="produk-kategori" name="kategori_id" required class="{{ $input }}">
                                @foreach ($kategori as $k)
                                    <option value="{{ $k['id'] }}" @selected((int) $k['id'] === (int) $produk['kategori_id'])>{{ $k['nama'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Status produk: nonaktif = tidak tampil di kasir & toko online; data & riwayat tetap ada --}}
                    <label class="flex items-start gap-3 rounded-md border border-outline-variant p-3 cursor-pointer hover:bg-mint transition-colors duration-state-change">
                        <input type="hidden" name="aktif" value="0">
                        <input id="produk-aktif" type="checkbox" name="aktif" value="1" @checked($produk['aktif']) class="mt-0.5 w-5 h-5 accent-primary shrink-0">
                        <span class="flex flex-col gap-0.5">
                            <span class="text-label-lg text-on-surface">Produk aktif</span>
                            <span class="text-body-sm text-on-surface-variant">Matikan kalau produk tidak dijual lagi. Produk tidak dihapus supaya riwayat transaksi tetap utuh.</span>
                        </span>
                    </label>
                </div>

                {{-- Foto (opsional). Validasi tipe & ukuran di sini hanya bantuan; server wajib memvalidasi ulang --}}
                <div class="flex flex-col gap-1">
                    <span class="{{ $label }}">Foto Produk (Opsional)</span>
                    <label
                        for="produk-foto"
                        class="relative flex-1 min-h-32 rounded-md border-2 border-dashed border-outline bg-mint p-3 flex flex-col items-center justify-center gap-1 text-center cursor-pointer overflow-hidden hover:bg-cream hover:border-accent transition-colors duration-state-change focus-within:ring-2 focus-within:ring-primary"
                    >
                        <img id="foto-preview" src="{{ $urlFoto ?? '' }}" alt="Foto produk" class="{{ $urlFoto ? '' : 'hidden' }} absolute inset-0 w-full h-full object-contain bg-white">
                        <span class="material-symbols-outlined text-[28px] text-primary" aria-hidden="true">add_photo_alternate</span>
                        <span id="foto-label" class="text-label-md text-primary-dark">{{ $urlFoto ? 'Ganti Foto' : 'Unggah Foto' }}</span>
                        <span class="text-body-sm text-on-surface-variant">PNG atau JPG, maks. 2 MB</span>
                        <input id="produk-foto" type="file" name="foto" accept="image/png,image/jpeg" class="sr-only">
                    </label>
                    {{-- hapus_foto=1 → server menghapus file lama & mengosongkan kolom foto --}}
                    <input id="hapus-foto" type="hidden" name="hapus_foto" value="0">
                    <p id="foto-error" class="hidden text-body-sm text-danger" role="alert"></p>
                    <button id="foto-hapus" type="button" class="{{ $urlFoto ? '' : 'hidden' }} self-start text-label-md text-danger hover:underline">Hapus foto</button>
                </div>
            </div>
        </section>

        {{-- Varian Ukuran (B2) --}}
        <section aria-labelledby="varian-title" class="flex flex-col gap-3">
            <div class="flex flex-col gap-1">
                <h2 id="varian-title" class="font-display text-headline-md text-primary-dark">Varian Ukuran</h2>
                <p class="text-body-sm text-on-surface-variant">Perubahan harga hanya berlaku untuk transaksi berikutnya. Transaksi lama tetap memakai harga saat itu.</p>
            </div>

            <div id="variants-container" class="flex flex-col gap-4" data-next-v="{{ count($produk['varian']) }}">
                @foreach ($produk['varian'] as $i => $varian)
                    <x-owner.varian-form-card :v="$i" :nomor="$i + 1" :varian="$varian" :opsi-satuan="$opsiSatuan" />
                @endforeach
            </div>

            <div>
                <button id="add-variant-btn" type="button" class="inline-flex items-center justify-center gap-1 px-4 py-2 rounded bg-white border border-primary text-primary text-label-lg hover:bg-cream transition-colors duration-state-change">
                    + Tambah Varian
                </button>
            </div>
        </section>

        {{-- Ringkasan perubahan harga (muncul kalau ada harga yang diubah) --}}
        <section id="ringkasan-harga" aria-live="polite" class="hidden bg-cream rounded-md p-4 flex flex-col gap-2">
            <h2 class="flex items-center gap-2 text-label-lg text-primary-dark">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">sell</span>
                Harga yang akan berubah
            </h2>
            <ul id="daftar-perubahan-harga" class="flex flex-col gap-1 text-body-sm text-on-surface"></ul>
        </section>

        {{-- Footer aksi (menempel di bawah; di mobile berada di atas bottom navigation) --}}
        <footer class="sticky bottom-16 lg:bottom-0 z-10 -mx-4 lg:mx-0 bg-white border-t border-outline-variant lg:border lg:rounded-md px-4 py-3 shadow-nav">
            <div class="flex items-center justify-between gap-3">
                <span id="tanda-ubah" class="hidden sm:inline-flex items-center gap-1 text-label-md text-on-surface-variant invisible">
                    <span class="w-2 h-2 rounded-full bg-accent" aria-hidden="true"></span>
                    Ada perubahan yang belum disimpan
                </span>
                <div class="flex flex-1 sm:flex-none items-center justify-end gap-3">
                    <a href="{{ route('owner.produk') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-white text-on-surface border border-outline text-label-lg hover:bg-mint transition-colors duration-state-change">
                        Batal
                    </a>
                    <button id="tombol-simpan" type="submit" class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </footer>
    </form>

    {{-- Template untuk varian & satuan baru (belum punya id → bisa dihapus) --}}
    <template id="variant-template">
        <x-owner.varian-form-card v="__V__" nomor="__N__" :opsi-satuan="$opsiSatuan" />
    </template>
    <template id="satuan-template">
        <x-owner.satuan-form-row v="__V__" s="__S__" :satuan="['nama' => 'rencengan', 'isi' => '']" :opsi-satuan="$opsiSatuan" :removable="true" />
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('edit-product-form');
            const container = document.getElementById('variants-container');
            const variantTpl = document.getElementById('variant-template');
            const satuanTpl = document.getElementById('satuan-template');
            const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
            let adaPerubahan = false;
            let sedangSubmit = false;

            function tandaiUbah() {
                adaPerubahan = true;
                document.getElementById('tanda-ubah').classList.remove('invisible');
            }

            // ---------- Varian ----------
            function renumberVariants() {
                container.querySelectorAll('.variant-card').forEach(function (card, i) {
                    card.querySelector('.variant-number').textContent = 'Varian #' + (i + 1);
                });
                // Varian baru boleh dihapus selama masih ada varian lain
                const jumlah = container.querySelectorAll('.variant-card').length;
                container.querySelectorAll('.remove-variant-btn').forEach((b) => { b.disabled = jumlah === 1; });
            }

            document.getElementById('add-variant-btn').addEventListener('click', function () {
                const v = Number(container.dataset.nextV);
                container.dataset.nextV = v + 1;
                container.insertAdjacentHTML('beforeend', variantTpl.innerHTML.replaceAll('__V__', v).replaceAll('__N__', ''));
                renumberVariants();
                tandaiUbah();
                container.lastElementChild.querySelector('.variant-size-input').focus();
            });

            // Varian tersimpan: nonaktif ⇄ aktif (tidak dihapus)
            function setAktifVarian(card, aktif) {
                card.dataset.aktif = aktif ? '1' : '0';
                card.querySelector('.varian-aktif').value = aktif ? 1 : 0;
                card.querySelector('.badge-nonaktif').classList.toggle('hidden', aktif);
                card.querySelector('.toggle-aktif-varian .label-toggle').textContent = aktif ? 'Nonaktifkan' : 'Aktifkan lagi';
                card.querySelector('.toggle-aktif-varian .ikon-toggle').textContent = aktif ? 'block' : 'undo';
            }

            function setAktifSatuan(row, aktif) {
                row.dataset.aktif = aktif ? '1' : '0';
                row.querySelector('.satuan-aktif').value = aktif ? 1 : 0;
                const btn = row.querySelector('.toggle-aktif-satuan');
                btn.querySelector('.label-toggle').textContent = aktif ? 'Nonaktifkan' : 'Aktifkan';
                btn.querySelector('.material-symbols-outlined').textContent = aktif ? 'block' : 'undo';
            }

            container.addEventListener('click', function (e) {
                const card = e.target.closest('.variant-card');
                if (!card) return;

                if (e.target.closest('.remove-variant-btn')) {
                    if (container.querySelectorAll('.variant-card').length > 1) {
                        card.remove();
                        renumberVariants();
                        tandaiUbah();
                        perbaruiRingkasanHarga();
                    }
                    return;
                }

                if (e.target.closest('.toggle-aktif-varian')) {
                    const aktif = card.dataset.aktif !== '1';
                    if (!aktif && !confirm('Nonaktifkan varian ini? Varian tidak bisa dijual di kasir dan toko online, tapi riwayatnya tetap ada.')) return;
                    setAktifVarian(card, aktif);
                    tandaiUbah();
                    return;
                }

                if (e.target.closest('.add-satuan-btn')) {
                    const list = card.querySelector('.satuan-list');
                    const s = Number(list.dataset.nextS);
                    list.dataset.nextS = s + 1;
                    list.insertAdjacentHTML('beforeend', satuanTpl.innerHTML.replaceAll('__V__', card.dataset.v).replaceAll('__S__', s));
                    syncIsi(list.lastElementChild);
                    tandaiUbah();
                    return;
                }

                if (e.target.closest('.remove-satuan-btn')) {
                    e.target.closest('.satuan-row').remove();
                    tandaiUbah();
                    perbaruiRingkasanHarga();
                    return;
                }

                if (e.target.closest('.toggle-aktif-satuan')) {
                    const row = e.target.closest('.satuan-row');
                    setAktifSatuan(row, row.dataset.aktif !== '1');
                    tandaiUbah();
                    return;
                }

                if (e.target.closest('.scan-barcode-btn')) {
                    const barcode = e.target.closest('.satuan-row').querySelector('.satuan-barcode');
                    barcode.focus();
                    barcode.select();
                }
            });

            container.addEventListener('input', function (e) {
                tandaiUbah();
                if (e.target.classList.contains('variant-size-input')) {
                    e.target.closest('.variant-card').querySelector('.variant-size-badge').textContent = e.target.value.trim() || 'Ukuran baru';
                }
                if (e.target.classList.contains('input-rupiah')) {
                    const digits = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    e.target.value = digits ? Number(digits).toLocaleString('id-ID') : '';
                    perbaruiRingkasanHarga();
                }
            });

            form.querySelector('section[aria-labelledby="info-produk-title"]').addEventListener('input', tandaiUbah);
            form.querySelector('section[aria-labelledby="info-produk-title"]').addEventListener('change', tandaiUbah);

            // Eceran = satuan terkecil → isi dikunci 1
            function syncIsi(row) {
                const nama = row.querySelector('.satuan-nama');
                const isi = row.querySelector('.satuan-isi');
                const isEceran = nama.value === 'eceran';
                isi.readOnly = isEceran;
                if (isEceran) isi.value = 1;
                else if (isi.value === '1') isi.value = '';
            }

            container.addEventListener('change', function (e) {
                if (e.target.classList.contains('satuan-nama')) {
                    syncIsi(e.target.closest('.satuan-row'));
                    tandaiUbah();
                }
            });

            // Barcode scanner USB mengirim Enter setelah kode; cegah form ter-submit tidak sengaja
            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.classList.contains('satuan-barcode')) e.preventDefault();
            });

            // ---------- Ringkasan perubahan harga (B5) ----------
            function perubahanHarga() {
                const hasil = [];
                container.querySelectorAll('.input-rupiah[data-awal]').forEach(function (inp) {
                    const baru = Number(inp.value.replace(/\D/g, ''));
                    const awal = Number(inp.dataset.awal);
                    if (baru && baru !== awal) {
                        const card = inp.closest('.variant-card');
                        const row = inp.closest('.satuan-row');
                        hasil.push({
                            nama: card.querySelector('.variant-size-input').value + ' · ' + row.querySelector('.satuan-nama').selectedOptions[0].text,
                            awal, baru,
                        });
                    }
                });
                return hasil;
            }

            function perbaruiRingkasanHarga() {
                const daftar = perubahanHarga();
                const box = document.getElementById('ringkasan-harga');
                box.classList.toggle('hidden', daftar.length === 0);
                document.getElementById('daftar-perubahan-harga').innerHTML = daftar.map((d) =>
                    '<li class="flex flex-wrap gap-x-2"><span class="font-semibold">' + d.nama.replace(/</g, '&lt;') + '</span>'
                    + '<span class="text-on-surface-variant line-through tabular-nums">' + rupiah(d.awal) + '</span>'
                    + '<span aria-hidden="true">→</span><span class="font-semibold text-primary-dark tabular-nums">' + rupiah(d.baru) + '</span>'
                    + (d.baru < d.awal ? '<span class="text-label-sm text-danger">turun</span>' : '') + '</li>'
                ).join('');
            }

            // ---------- Foto ----------
            const fotoInput = document.getElementById('produk-foto');
            const fotoPreview = document.getElementById('foto-preview');
            const fotoLabel = document.getElementById('foto-label');
            const fotoError = document.getElementById('foto-error');
            const fotoHapus = document.getElementById('foto-hapus');
            const hapusFoto = document.getElementById('hapus-foto');
            const MAKS_FOTO = 2 * 1024 * 1024;

            function resetFoto() {
                fotoInput.value = '';
                fotoPreview.src = '';
                fotoPreview.classList.add('hidden');
                fotoHapus.classList.add('hidden');
                fotoLabel.textContent = 'Unggah Foto';
            }

            fotoInput.addEventListener('change', function () {
                const file = fotoInput.files[0];
                fotoError.classList.add('hidden');
                if (!file) return;

                if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > MAKS_FOTO) {
                    fotoError.textContent = 'Foto harus PNG atau JPG dan maksimal 2 MB.';
                    fotoError.classList.remove('hidden');
                    fotoInput.value = '';
                    return;
                }

                hapusFoto.value = '0';
                fotoPreview.src = URL.createObjectURL(file);
                fotoPreview.classList.remove('hidden');
                fotoHapus.classList.remove('hidden');
                fotoLabel.textContent = file.name;
            });

            fotoHapus.addEventListener('click', function () {
                resetFoto();
                hapusFoto.value = '1';
                tandaiUbah();
            });

            // ---------- Submit ----------
            form.addEventListener('submit', function (e) {
                const daftar = perubahanHarga();
                if (daftar.length && !confirm('Simpan ' + daftar.length + ' perubahan harga? Harga baru langsung dipakai di kasir dan toko online.')) {
                    e.preventDefault();
                    return;
                }
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: penyimpanan perubahan produk dibuat di MODE BACKEND.');
                    return;
                }
                sedangSubmit = true;
                document.getElementById('tombol-simpan').disabled = true;
            });

            window.addEventListener('beforeunload', function (e) {
                if (adaPerubahan && !sedangSubmit) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            renumberVariants();
        });
    </script>
@endpush
