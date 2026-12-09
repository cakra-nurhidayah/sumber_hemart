@extends('layouts.owner')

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

    // DUMMY: pilihan nilai satuan.nama (skema: eceran, rencengan, dus). Stitch hanya menampilkan dua ini.
    $opsiSatuan = $opsiSatuan ?? ['eceran', 'rencengan'];

    // Form tambah dimulai dengan satu varian berisi satu satuan eceran.
    // Diisi controller dari old input kalau validasi gagal (supaya owner tidak mengetik ulang).
    $varianAwal = $varianAwal ?? [
        ['ukuran' => '', 'sku' => '', 'stok_minimum' => '', 'berat_gram' => '', 'satuan' => [['nama' => 'eceran', 'isi' => 1]]],
    ];

    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Tambah Produk — Sumber Hemart')
@section('active_nav', 'produk')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none lg:max-w-5xl lg:w-full lg:mx-auto">
        <div class="flex flex-col gap-1">
            <a href="{{ route('owner.produk') }}" class="inline-flex items-center gap-1 w-fit text-label-md text-mint lg:text-primary-dark hover:underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                Kembali ke Kelola Produk
            </a>
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Tambah Produk</h1>
        </div>
    </header>
@endsection

@section('content')
    <form
        id="add-product-form"
        method="POST"
        action="{{ route('owner.produk.store') }}"
        enctype="multipart/form-data"
        class="flex flex-col gap-6 w-full lg:max-w-5xl lg:mx-auto"
    >
        @csrf

        {{-- Informasi Produk (B1) --}}
        <section aria-labelledby="info-produk-title" class="bg-white rounded-md p-4 sm:p-6 shadow-card flex flex-col gap-4">
            <h2 id="info-produk-title" class="font-display text-title-md text-primary-dark">Informasi Produk</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2 flex flex-col gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="produk-nama" class="{{ $label }}">Nama Produk <span class="text-danger">*</span></label>
                        <input id="produk-nama" type="text" name="nama" required maxlength="200" value="{{ old('nama') }}" placeholder="Contoh: Minyak Goreng Tropical" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <label for="produk-merek" class="{{ $label }}">Merek</label>
                            <input id="produk-merek" type="text" name="merek" maxlength="100" value="{{ old('merek') }}" placeholder="Contoh: Tropical" class="{{ $input }}">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label for="produk-kategori" class="{{ $label }}">Kategori <span class="text-danger">*</span></label>
                            <select id="produk-kategori" name="kategori_id" required class="{{ $input }}">
                                <option value="" disabled @selected(! old('kategori_id'))>Pilih kategori</option>
                                @foreach ($kategori as $k)
                                    <option value="{{ $k['id'] }}" @selected((int) old('kategori_id') === $k['id'])>{{ $k['nama'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Foto (opsional). Validasi tipe & ukuran di sini hanya bantuan; server wajib memvalidasi ulang --}}
                <div class="flex flex-col gap-1">
                    <span class="{{ $label }}">Foto Produk (Opsional)</span>
                    <label
                        for="produk-foto"
                        class="relative flex-1 min-h-32 rounded-md border-2 border-dashed border-outline bg-mint p-3 flex flex-col items-center justify-center gap-1 text-center cursor-pointer overflow-hidden hover:bg-cream hover:border-accent transition-colors duration-state-change focus-within:ring-2 focus-within:ring-primary"
                    >
                        <img id="foto-preview" src="" alt="Pratinjau foto produk" class="hidden absolute inset-0 w-full h-full object-contain bg-white">
                        <span class="material-symbols-outlined text-[28px] text-primary" aria-hidden="true">add_photo_alternate</span>
                        <span id="foto-label" class="text-label-md text-primary-dark">Unggah Foto</span>
                        <span class="text-body-sm text-on-surface-variant">PNG atau JPG, maks. 2 MB</span>
                        <input id="produk-foto" type="file" name="foto" accept="image/png,image/jpeg" class="sr-only">
                    </label>
                    <p id="foto-error" class="hidden text-body-sm text-danger" role="alert"></p>
                    <button id="foto-hapus" type="button" class="hidden self-start text-label-md text-danger hover:underline">Hapus foto</button>
                </div>
            </div>
        </section>

        {{-- Varian Ukuran (B2) --}}
        <section aria-labelledby="varian-title" class="flex flex-col gap-3">
            <div class="flex flex-col gap-1">
                <h2 id="varian-title" class="font-display text-headline-md text-primary-dark">Varian Ukuran</h2>
                <p class="text-body-sm text-on-surface-variant">Pisahkan setiap ukuran kemasan agar stok dan harga tidak tertukar saat transaksi.</p>
            </div>

            <div id="variants-container" class="flex flex-col gap-4" data-next-v="{{ count($varianAwal) }}">
                @foreach ($varianAwal as $i => $varian)
                    <x-owner.varian-form-card :v="$i" :nomor="$i + 1" :varian="$varian" :opsi-satuan="$opsiSatuan" />
                @endforeach
            </div>

            <div>
                <button id="add-variant-btn" type="button" class="inline-flex items-center justify-center gap-1 px-4 py-2 rounded bg-white border border-primary text-primary text-label-lg hover:bg-cream transition-colors duration-state-change">
                    + Tambah Varian
                </button>
            </div>
        </section>

        {{-- Footer aksi (menempel di bawah; di mobile berada di atas bottom navigation) --}}
        <footer class="sticky bottom-16 lg:bottom-0 z-10 -mx-4 lg:mx-0 bg-white border-t border-outline-variant lg:border lg:rounded-md px-4 py-3 shadow-nav">
            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('owner.produk') }}" class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-white text-on-surface border border-outline text-label-lg hover:bg-mint transition-colors duration-state-change">
                    Batal
                </a>
                <button type="submit" class="flex-1 sm:flex-none inline-flex items-center justify-center px-6 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    Simpan Produk
                </button>
            </div>
        </footer>
    </form>

    {{-- Template untuk varian & satuan yang ditambah lewat JS --}}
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
            const form = document.getElementById('add-product-form');
            const container = document.getElementById('variants-container');
            const variantTpl = document.getElementById('variant-template');
            const satuanTpl = document.getElementById('satuan-template');

            // ---------- Varian ----------
            function renumberVariants() {
                const cards = container.querySelectorAll('.variant-card');
                cards.forEach(function (card, i) {
                    card.querySelector('.variant-number').textContent = 'Varian #' + (i + 1);
                    card.querySelector('.remove-variant-btn').disabled = cards.length === 1;
                });
            }

            document.getElementById('add-variant-btn').addEventListener('click', function () {
                const v = Number(container.dataset.nextV);
                container.dataset.nextV = v + 1;
                const html = variantTpl.innerHTML.replaceAll('__V__', v).replaceAll('__N__', '');
                container.insertAdjacentHTML('beforeend', html);
                renumberVariants();
                container.lastElementChild.querySelector('.variant-size-input').focus();
            });

            // ---------- Event delegasi di dalam kartu varian ----------
            container.addEventListener('click', function (e) {
                const card = e.target.closest('.variant-card');
                if (!card) return;

                if (e.target.closest('.remove-variant-btn')) {
                    if (container.querySelectorAll('.variant-card').length > 1) {
                        card.remove();
                        renumberVariants();
                    }
                    return;
                }

                if (e.target.closest('.add-satuan-btn')) {
                    const list = card.querySelector('.satuan-list');
                    const s = Number(list.dataset.nextS);
                    list.dataset.nextS = s + 1;
                    const html = satuanTpl.innerHTML.replaceAll('__V__', card.dataset.v).replaceAll('__S__', s);
                    list.insertAdjacentHTML('beforeend', html);
                    syncIsi(list.lastElementChild);
                    return;
                }

                if (e.target.closest('.remove-satuan-btn')) {
                    e.target.closest('.satuan-row').remove();
                    return;
                }

                if (e.target.closest('.scan-barcode-btn')) {
                    const barcode = e.target.closest('.satuan-row').querySelector('.satuan-barcode');
                    barcode.focus();
                    barcode.select();
                }
            });

            container.addEventListener('input', function (e) {
                if (e.target.classList.contains('variant-size-input')) {
                    const badge = e.target.closest('.variant-card').querySelector('.variant-size-badge');
                    badge.textContent = e.target.value.trim() || 'Ukuran baru';
                }
                if (e.target.classList.contains('input-rupiah')) {
                    const digits = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
                    e.target.value = digits ? Number(digits).toLocaleString('id-ID') : '';
                }
            });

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
                }
            });

            // Barcode scanner USB biasanya mengirim Enter setelah kode; cegah form ter-submit tidak sengaja
            form.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && e.target.classList.contains('satuan-barcode')) {
                    e.preventDefault();
                }
            });

            // ---------- Foto ----------
            const fotoInput = document.getElementById('produk-foto');
            const fotoPreview = document.getElementById('foto-preview');
            const fotoLabel = document.getElementById('foto-label');
            const fotoError = document.getElementById('foto-error');
            const fotoHapus = document.getElementById('foto-hapus');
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
                if (!file) return resetFoto();

                if (!['image/png', 'image/jpeg'].includes(file.type) || file.size > MAKS_FOTO) {
                    fotoError.textContent = 'Foto harus PNG atau JPG dan maksimal 2 MB.';
                    fotoError.classList.remove('hidden');
                    return resetFoto();
                }

                fotoPreview.src = URL.createObjectURL(file);
                fotoPreview.classList.remove('hidden');
                fotoHapus.classList.remove('hidden');
                fotoLabel.textContent = file.name;
            });

            fotoHapus.addEventListener('click', resetFoto);

            // ---------- Submit (sementara, sampai backend tersedia) ----------
            // Cegah klik ganda (produk tersimpan dua kali)
            form.addEventListener('submit', function () {
                form.querySelector('button[type="submit"]').disabled = true;
            });

            renumberVariants();
        });
    </script>
@endpush
