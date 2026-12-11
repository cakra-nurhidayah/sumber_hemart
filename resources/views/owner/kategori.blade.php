@extends('layouts.owner')

{{--
    Kelola Kategori (bagian dari B1): daftar kategori + tambah/edit/hapus dalam satu halaman.
    Tidak ada layar Stitch: dirakit dari pola Supplier (daftar kiri, form kanan di xl; form buka-tutup di HP/tablet).
    Kolom `kategori`: nama, slug (unique, dibuat server dari nama), ikon (nama Material Symbols, boleh kosong).
    Kategori yang masih punya produk tidak bisa dihapus (tombol dikunci; KategoriController@destroy juga menolak).
    ?tambah=1 → form tambah langsung terbuka.
--}}

@php
    // Dari KategoriController@index: $kategori (id, nama, slug, ikon, produk_count, url_update, url_hapus), $opsiIkon.
    // $pendingVerificationCount dari View Composer (AppServiceProvider).

    $totalProduk = array_sum(array_column($kategori, 'produk_count'));
    $tanpaIkon = count(array_filter($kategori, fn ($k) => empty($k['ikon'])));

    $bukaForm = request()->boolean('tambah');
    // Isian terakhir kalau validasi server gagal (dibuka lagi lewat JS)
    $formLama = old('nama') !== null
        ? \Illuminate\Support\Arr::only(old(), ['id', 'nama', 'ikon'])
        : null;

    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Kategori — Sumber Hemart')
@section('active_nav', 'kategori')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Kategori</h1>
                <p class="text-body-md text-mint lg:text-on-surface-variant">
                    Pengelompokan produk untuk filter owner, katalog, dan beranda pelanggan.
                </p>
            </div>
            <button type="button" id="tombol-tambah" class="xl:hidden inline-flex items-center gap-1 px-4 py-2 rounded bg-accent text-on-accent lg:bg-primary lg:text-white text-label-lg hover:opacity-90 transition-opacity duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                Tambah Kategori
            </button>
        </div>
    </header>
@endsection

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-6 items-start">

        {{-- ================= Form tambah / edit ================= --}}
        {{-- Di bawah xl: tersembunyi sampai "Tambah Kategori" / "Edit" diklik. Di xl: selalu tampil di kolom kanan. --}}
        <section
            id="kartu-form"
            aria-labelledby="judul-form"
            class="{{ $bukaForm ? '' : 'hidden' }} xl:block xl:col-span-5 xl:order-2 xl:sticky xl:top-6 scroll-mt-4 bg-white rounded-md shadow-card"
        >
            {{-- Tambah → POST owner.kategori.store; edit → PUT ke url_update baris (id dari URL, bukan dari body). --}}
            <form id="form-kategori" method="POST" action="{{ route('owner.kategori.store') }}" data-action-tambah="{{ route('owner.kategori.store') }}" class="p-4 lg:p-6 flex flex-col gap-4" novalidate>
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">
                {{-- Hanya untuk membuka kembali mode edit kalau validasi gagal; server tidak memakainya --}}
                <input type="hidden" name="id" id="form-id" value="">

                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-col gap-0.5">
                        <h2 id="judul-form" class="font-display text-title-md text-primary-dark">Tambah Kategori</h2>
                        <p class="text-body-sm text-on-surface-variant">Nama wajib diisi dan tidak boleh sama dengan kategori lain.</p>
                    </div>
                    <button type="button" id="tombol-tutup-form" aria-label="Tutup form" class="xl:hidden inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-mint transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                {{-- Pratinjau seperti kartu kategori di beranda pelanggan --}}
                <div class="flex items-center gap-3 rounded-md bg-mint px-3 py-3">
                    <span class="w-12 h-12 rounded-md bg-white text-primary flex items-center justify-center shrink-0 shadow-card">
                        <span id="pratinjau-ikon" class="material-symbols-outlined text-[28px]" aria-hidden="true">shopping_basket</span>
                    </span>
                    <div class="flex flex-col min-w-0">
                        <span class="text-label-sm uppercase tracking-wide text-on-surface-variant">Pratinjau di beranda</span>
                        <span id="pratinjau-nama" class="text-title-md text-on-surface truncate">Nama kategori</span>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="kat-nama" class="{{ $label }}">Nama Kategori <span class="text-danger">*</span></label>
                    <input id="kat-nama" name="nama" type="text" required maxlength="100" autocomplete="off" placeholder="Contoh: Perlengkapan Bayi" class="{{ $input }}">
                    <p id="peringatan-nama" class="hidden text-body-sm text-danger" role="alert"></p>
                </div>

                <fieldset class="flex flex-col gap-2">
                    <legend class="{{ $label }} mb-1">Ikon</legend>
                    <p class="text-body-sm text-on-surface-variant -mt-1">Tampil di beranda pelanggan dan pengganti foto produk. Boleh dikosongkan.</p>
                    <div id="pilihan-ikon" class="grid grid-cols-5 sm:grid-cols-7 xl:grid-cols-5 2xl:grid-cols-7 gap-1.5">
                        <label class="relative cursor-pointer" title="Tanpa ikon">
                            <input type="radio" name="ikon" value="" class="peer sr-only" checked>
                            <span class="flex flex-col items-center gap-0.5 rounded border border-outline-variant px-1 py-2 text-on-surface-variant transition-colors duration-state-change hover:bg-mint peer-checked:border-primary peer-checked:bg-primary-container peer-checked:text-on-primary-container peer-focus-visible:ring-2 peer-focus-visible:ring-primary">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">block</span>
                                <span class="text-label-sm truncate max-w-full">Tanpa</span>
                            </span>
                        </label>
                        @foreach ($opsiIkon as $ikon => $nama)
                            <label class="relative cursor-pointer" title="{{ $nama }}">
                                <input type="radio" name="ikon" value="{{ $ikon }}" class="peer sr-only">
                                <span class="flex flex-col items-center gap-0.5 rounded border border-outline-variant px-1 py-2 text-primary-dark transition-colors duration-state-change hover:bg-mint peer-checked:border-primary peer-checked:bg-primary-container peer-checked:text-on-primary-container peer-focus-visible:ring-2 peer-focus-visible:ring-primary">
                                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $ikon }}</span>
                                    <span class="text-label-sm truncate max-w-full">{{ $nama }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <p id="info-edit" class="hidden rounded-md bg-cream px-3 py-2 text-body-sm text-primary-dark">
                    Mengganti nama juga mengubah nama kategori di semua produknya. Impor CSV berikutnya mencocokkan kategori dengan nama baru.
                </p>

                <p id="pesan-form" class="hidden rounded-md bg-danger-container px-3 py-2 text-body-sm text-on-danger-container" role="alert"></p>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" id="tombol-batal-edit" class="hidden px-4 py-2 rounded border border-outline text-label-lg text-on-surface hover:bg-mint transition-colors duration-state-change">Batal Edit</button>
                    <button type="submit" id="tombol-simpan" class="inline-flex items-center justify-center gap-1 px-5 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">save</span>
                        <span id="label-simpan">Simpan Kategori</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- ================= Daftar kategori ================= --}}
        <section aria-labelledby="judul-daftar" class="xl:col-span-7 xl:order-1 bg-white rounded-md shadow-card flex flex-col">
            <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 border-b border-outline-variant">
                <div class="flex flex-col gap-0.5">
                    <h2 id="judul-daftar" class="text-title-md text-on-surface">Daftar Kategori <span class="text-on-surface-variant font-normal tabular-nums">({{ count($kategori) }})</span></h2>
                    <p class="text-body-sm text-on-surface-variant">
                        <span class="tabular-nums">{{ number_format($totalProduk, 0, ',', '.') }}</span> produk terkelompok
                        @if ($tanpaIkon > 0)
                            · <span class="text-primary-dark font-semibold tabular-nums">{{ $tanpaIkon }}</span> belum punya ikon
                        @endif
                    </p>
                </div>
                {{-- Pencarian sisi klien: kategori hanya belasan–puluhan, semua sudah termuat --}}
                <label class="relative sm:w-64">
                    <span class="sr-only">Cari kategori</span>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                    <input id="cari-kategori" type="search" placeholder="Cari nama kategori" class="{{ $input }} pl-10">
                </label>
            </header>

            @if (count($kategori) === 0)
                <div class="px-4 py-12 flex flex-col items-center gap-2 text-center">
                    <span class="material-symbols-outlined text-[40px] text-primary/40" aria-hidden="true">category</span>
                    <p class="text-title-md text-on-surface">Belum ada kategori</p>
                    <p class="text-body-md text-on-surface-variant">Tambahkan kategori dulu sebelum menambah produk.</p>
                </div>
            @endif

            <ul id="daftar-kategori" class="divide-y divide-outline-variant">
                @foreach ($kategori as $k)
                    @php
                        $punyaProduk = $k['produk_count'] > 0;
                        $dataEdit = ['id' => $k['id'], 'nama' => $k['nama'], 'slug' => $k['slug'], 'ikon' => $k['ikon'], 'url_update' => $k['url_update']];
                    @endphp
                    <li
                        class="baris-kategori px-4 py-3 flex flex-col sm:flex-row sm:items-center gap-3"
                        data-cari="{{ mb_strtolower($k['nama']) }}"
                        data-kategori="{{ json_encode($dataEdit) }}"
                    >
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <span class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 {{ $k['ikon'] ? 'bg-mint text-primary' : 'bg-cream text-on-surface-variant' }}" aria-hidden="true">
                                <span class="material-symbols-outlined text-[22px]">{{ $k['ikon'] ?: 'shopping_basket' }}</span>
                            </span>
                            <div class="flex flex-col gap-0.5 min-w-0">
                                <span class="text-title-md text-on-surface">{{ $k['nama'] }}</span>
                                <span class="flex flex-wrap items-center gap-1.5">
                                    @if ($punyaProduk)
                                        <x-owner.status-badge variant="mint">{{ number_format($k['produk_count'], 0, ',', '.') }} produk</x-owner.status-badge>
                                    @else
                                        <x-owner.status-badge variant="cream">Belum ada produk</x-owner.status-badge>
                                    @endif
                                    @unless ($k['ikon'])
                                        <x-owner.status-badge variant="cream">Belum ada ikon</x-owner.status-badge>
                                    @endunless
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($punyaProduk)
                                <a href="{{ route('owner.produk', ['kategori_id' => $k['id']]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline text-label-md text-primary-dark hover:bg-mint transition-colors duration-state-change">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory_2</span>
                                    Lihat Produk
                                </a>
                            @endif
                            <button type="button" class="tombol-edit inline-flex items-center gap-1 px-3 py-1.5 rounded border border-primary text-label-md text-primary hover:bg-cream transition-colors duration-state-change">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                                Edit
                            </button>
                            {{-- Server tetap menolak kalau kategori masih punya produk --}}
                            <form method="POST" action="{{ $k['url_hapus'] }}" class="form-hapus" data-nama="{{ $k['nama'] }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    @disabled($punyaProduk)
                                    title="{{ $punyaProduk ? 'Tidak bisa dihapus: masih ada produk di kategori ini. Pindahkan produknya dulu.' : 'Hapus kategori' }}"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded text-label-md text-danger hover:bg-danger-container transition-colors duration-state-change disabled:text-on-surface-variant/50 disabled:hover:bg-transparent disabled:cursor-not-allowed"
                                >
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <p id="cari-kosong" class="hidden px-4 py-10 text-center text-body-md text-on-surface-variant">Kategori tidak ditemukan.</p>

            <footer class="px-4 py-3 border-t border-outline-variant text-body-sm text-on-surface-variant">
                Kategori yang masih punya produk tidak bisa dihapus. Pindahkan produknya ke kategori lain lewat Edit Produk dulu.
            </footer>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const kartu = document.getElementById('kartu-form');
            const form = document.getElementById('form-kategori');
            const judul = document.getElementById('judul-form');
            const method = document.getElementById('form-method');
            const idInput = document.getElementById('form-id');
            const nama = document.getElementById('kat-nama');
            const pesan = document.getElementById('pesan-form');
            const peringatanNama = document.getElementById('peringatan-nama');
            const infoEdit = document.getElementById('info-edit');
            const batalEdit = document.getElementById('tombol-batal-edit');
            const labelSimpan = document.getElementById('label-simpan');
            const pratinjauIkon = document.getElementById('pratinjau-ikon');
            const pratinjauNama = document.getElementById('pratinjau-nama');
            const xl = window.matchMedia('(min-width: 1280px)');
            const semuaBaris = Array.from(document.querySelectorAll('.baris-kategori'));
            let barisDiedit = null;

            // Mirip Str::slug() Laravel untuk cek nama ganda di klien. Server tetap wajib cek unique pada `slug`.
            function slug(teks) {
                return teks.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            }

            function setIkon(nilai) {
                const radio = form.querySelector('input[name="ikon"][value="' + (nilai || '') + '"]');
                (radio || form.querySelector('input[name="ikon"][value=""]')).checked = true;
                perbaruiPratinjau();
            }

            function perbaruiPratinjau() {
                const ikon = form.querySelector('input[name="ikon"]:checked')?.value;
                pratinjauIkon.textContent = ikon || 'shopping_basket'; // beranda memakai shopping_basket kalau kosong
                pratinjauNama.textContent = nama.value.trim() || 'Nama kategori';
            }

            // Nama yang slug-nya sama dengan kategori lain → ditolak server (slug unique)
            function cekNamaGanda() {
                const s = slug(nama.value.trim());
                const idSendiri = idInput.value;
                const ganda = s && semuaBaris.find(function (b) {
                    const d = JSON.parse(b.dataset.kategori);
                    return d.slug === s && String(d.id) !== idSendiri;
                });
                if (ganda) {
                    peringatanNama.textContent = 'Sudah ada kategori "' + JSON.parse(ganda.dataset.kategori).nama + '".';
                    peringatanNama.classList.remove('hidden');
                } else {
                    peringatanNama.classList.add('hidden');
                }
                return !ganda;
            }

            function bukaForm() {
                kartu.classList.remove('hidden');
                if (!xl.matches) kartu.scrollIntoView({ behavior: 'smooth', block: 'start' });
                nama.focus({ preventScroll: true });
            }

            function modeTambah() {
                form.reset();
                method.value = 'POST';
                idInput.value = '';
                form.setAttribute('action', form.dataset.actionTambah);
                judul.textContent = 'Tambah Kategori';
                labelSimpan.textContent = 'Simpan Kategori';
                batalEdit.classList.add('hidden');
                infoEdit.classList.add('hidden');
                pesan.classList.add('hidden');
                peringatanNama.classList.add('hidden');
                barisDiedit?.classList.remove('bg-cream');
                barisDiedit = null;
                perbaruiPratinjau();
            }

            function modeEdit(baris) {
                const d = JSON.parse(baris.dataset.kategori);
                modeTambah();
                barisDiedit = baris;
                baris.classList.add('bg-cream');
                method.value = 'PUT';
                idInput.value = d.id;
                form.setAttribute('action', d.url_update);
                nama.value = d.nama;
                setIkon(d.ikon);
                judul.textContent = 'Edit Kategori';
                labelSimpan.textContent = 'Simpan Perubahan';
                batalEdit.classList.remove('hidden');
                infoEdit.classList.remove('hidden');
                bukaForm();
            }

            nama.addEventListener('input', function () {
                perbaruiPratinjau();
                cekNamaGanda();
            });
            document.getElementById('pilihan-ikon').addEventListener('change', perbaruiPratinjau);

            document.getElementById('tombol-tambah').addEventListener('click', function () {
                modeTambah();
                bukaForm();
            });
            document.getElementById('tombol-tutup-form').addEventListener('click', function () {
                modeTambah();
                kartu.classList.add('hidden');
            });
            batalEdit.addEventListener('click', function () {
                modeTambah();
                if (!xl.matches) kartu.classList.add('hidden');
            });

            document.getElementById('daftar-kategori').addEventListener('click', function (e) {
                const tombol = e.target.closest('.tombol-edit');
                if (tombol) modeEdit(tombol.closest('.baris-kategori'));
            });

            // ---------- Validasi ringan (server tetap wajib memvalidasi) ----------
            form.addEventListener('submit', function (e) {
                let salah = '';
                if (!nama.value.trim()) salah = 'Nama kategori wajib diisi.';
                else if (!slug(nama.value.trim())) salah = 'Nama kategori harus memuat huruf atau angka.';
                else if (!cekNamaGanda()) salah = 'Nama kategori sudah dipakai. Pakai nama lain.';
                if (salah) {
                    e.preventDefault();
                    pesan.textContent = salah;
                    pesan.classList.remove('hidden');
                    return;
                }
                pesan.classList.add('hidden');
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: penyimpanan kategori dibuat di MODE BACKEND.');
                    return;
                }
                document.getElementById('tombol-simpan').disabled = true;
            });

            // ---------- Hapus ----------
            document.querySelectorAll('.form-hapus').forEach(function (f) {
                f.addEventListener('submit', function (e) {
                    if (!confirm('Hapus kategori "' + f.dataset.nama + '"? Data yang dihapus tidak bisa dikembalikan.')) {
                        e.preventDefault();
                        return;
                    }
                    if (f.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: hapus kategori dibuat di MODE BACKEND.');
                    }
                });
            });

            // ---------- Cari (sisi klien) ----------
            const cari = document.getElementById('cari-kategori');
            cari.addEventListener('input', function () {
                const q = cari.value.trim().toLowerCase();
                let tampil = 0;
                semuaBaris.forEach(function (b) {
                    const cocok = !q || b.dataset.cari.includes(q);
                    b.hidden = !cocok; // atribut hidden (bukan class): baris memakai class flex
                    if (cocok) tampil++;
                });
                document.getElementById('cari-kosong').classList.toggle('hidden', tampil > 0 || semuaBaris.length === 0);
            });

            perbaruiPratinjau();
            if (@json($bukaForm)) bukaForm();

            // Validasi server gagal → buka lagi form (mode tambah/edit) dengan isian terakhir
            const lama = @json($formLama);
            if (lama) {
                const baris = lama.id ? semuaBaris.find((b) => String(JSON.parse(b.dataset.kategori).id) === String(lama.id)) : null;
                baris ? modeEdit(baris) : (modeTambah(), bukaForm());
                nama.value = lama.nama ?? '';
                setIkon(lama.ikon);
            }
        });
    </script>
@endpush
