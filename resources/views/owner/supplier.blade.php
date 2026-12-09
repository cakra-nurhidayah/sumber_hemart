@extends('layouts.owner')

{{--
    Supplier (D5): daftar pemasok + tambah/edit/hapus dalam satu halaman.
    Tidak ada layar Stitch: dirakit dari pola Pengaturan (Akun Staf) dan Barang Masuk.
    Tabel `pemasok` tidak punya kolom `aktif` → supplier yang sudah punya riwayat tidak bisa dihapus (tombol dikunci).
    ?tambah=1 → form tambah langsung terbuka (dipakai link "+ Supplier baru" dari Barang Masuk / Stok Keluar).
--}}

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: nanti diganti dari controller
    // Pemasok::withCount(['barangMasuk', 'stokKeluar'])->withMax('barangMasuk', 'tanggal')->orderBy('nama')
    $pemasok = $pemasok ?? [
        [
            'id' => 2, 'nama' => 'CV Jaya Pangan Subang', 'kontak' => 'Bu Dewi Lestari', 'no_hp' => '0813-9876-5432',
            'alamat' => 'Jl. Raya Pagaden No. 21, Subang',
            'barang_masuk_count' => 9, 'stok_keluar_count' => 1, 'barang_masuk_max_tanggal' => '2026-12-05',
        ],
        [
            'id' => 3, 'nama' => 'Distributor Sembako Pantura', 'kontak' => 'Pak Agus Santoso', 'no_hp' => '0852-1122-3344',
            'alamat' => 'Kawasan Pergudangan Pamanukan Blok B-4',
            'barang_masuk_count' => 4, 'stok_keluar_count' => 0, 'barang_masuk_max_tanggal' => '2026-12-01',
        ],
        [
            'id' => 1, 'nama' => 'PT Sumber Makmur Abadi', 'kontak' => 'Pak Hendra Wijaya', 'no_hp' => '0812-2345-6789',
            'alamat' => null,
            'barang_masuk_count' => 12, 'stok_keluar_count' => 2, 'barang_masuk_max_tanggal' => '2026-12-07',
        ],
        [
            'id' => 4, 'nama' => 'Toko Grosir Berkah', 'kontak' => 'Pak Ujang', 'no_hp' => null,
            'alamat' => 'Pasar Baru Subang Kios A-12',
            'barang_masuk_count' => 0, 'stok_keluar_count' => 0, 'barang_masuk_max_tanggal' => null,
        ],
    ];

    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggal = function (string $tgl) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($tgl);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->year;
    };
    $inisial = fn (string $nama): string => strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), array_slice(preg_split('/\s+/', preg_replace('/^(PT|CV|UD|Toko)\s+/i', '', $nama)), 0, 2))));
    // Nomor WhatsApp: 08xx → 628xx (wa.me hanya menerima kode negara, tanpa 0/tanda baca)
    $nomorWa = function (?string $hp): ?string {
        $d = preg_replace('/\D/', '', (string) $hp);
        return str_starts_with($d, '08') ? '62' . substr($d, 1) : null;
    };

    $bukaForm = request()->boolean('tambah');
    // Isian terakhir kalau validasi server gagal (dibuka lagi lewat JS)
    $formLama = old('nama') !== null || old('kontak') !== null
        ? \Illuminate\Support\Arr::only(old(), ['id', 'nama', 'kontak', 'no_hp', 'alamat', 'produk_dipasok', 'cara_bayar'])
        : null;

    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Supplier — Sumber Hemart')
@section('active_nav', 'supplier')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Supplier</h1>
                <p class="text-body-md text-mint lg:text-on-surface-variant">Data pemasok untuk Barang Masuk dan retur di Stok Keluar.</p>
            </div>
            <button type="button" id="tombol-tambah" class="xl:hidden inline-flex items-center gap-1 px-4 py-2 rounded bg-accent text-on-accent lg:bg-primary lg:text-white text-label-lg hover:opacity-90 transition-opacity duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                Tambah Supplier
            </button>
        </div>
    </header>
@endsection

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-6 items-start">

        {{-- ================= Form tambah / edit ================= --}}
        {{-- Di bawah xl: tersembunyi sampai "Tambah Supplier" / "Edit" diklik. Di xl: selalu tampil di kolom kanan. --}}
        <section
            id="kartu-form"
            aria-labelledby="judul-form"
            class="{{ $bukaForm ? '' : 'hidden' }} xl:block xl:col-span-5 xl:order-2 xl:sticky xl:top-6 scroll-mt-4 bg-white rounded-md shadow-card"
        >
            {{-- Tambah → POST owner.supplier.store; edit → PUT ke url_update baris (id dari URL, bukan dari body). --}}
            <form id="form-supplier" method="POST" action="{{ route('owner.supplier.store') }}" data-action-tambah="{{ route('owner.supplier.store') }}" class="p-4 lg:p-6 flex flex-col gap-4" novalidate>
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">
                {{-- Hanya untuk membuka kembali mode edit kalau validasi gagal; server tidak memakainya --}}
                <input type="hidden" name="id" id="form-id" value="">

                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-col gap-0.5">
                        <h2 id="judul-form" class="font-display text-title-md text-primary-dark">Tambah Supplier</h2>
                        <p class="text-body-sm text-on-surface-variant">Nama dan contact person wajib diisi.</p>
                    </div>
                    <button type="button" id="tombol-tutup-form" aria-label="Tutup form" class="xl:hidden inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-mint transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="sup-nama" class="{{ $label }}">Nama Supplier <span class="text-danger">*</span></label>
                    <input id="sup-nama" name="nama" type="text" required maxlength="150" placeholder="Contoh: CV Jaya Pangan Subang" class="{{ $input }}">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="sup-kontak" class="{{ $label }}">Contact Person <span class="text-danger">*</span></label>
                        <input id="sup-kontak" name="kontak" type="text" required maxlength="100" placeholder="Contoh: Bu Dewi" class="{{ $input }}">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="sup-hp" class="{{ $label }}">No. HP / Telepon</label>
                        <input id="sup-hp" name="no_hp" type="tel" inputmode="tel" maxlength="20" placeholder="0812-xxxx-xxxx" class="{{ $input }} tabular-nums">
                    </div>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="sup-alamat" class="{{ $label }}">Alamat</label>
                    <textarea id="sup-alamat" name="alamat" rows="2" maxlength="255" placeholder="Opsional" class="{{ $input }}"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 xl:grid-cols-1 2xl:grid-cols-3 gap-4">
                    <div class="sm:col-span-2 xl:col-span-1 2xl:col-span-2 flex flex-col gap-1">
                        <label for="sup-produk" class="{{ $label }}">Produk yang Dipasok</label>
                        <input id="sup-produk" name="produk_dipasok" type="text" maxlength="500" placeholder="Contoh: Roma, Kopiko, Le Minerale" class="{{ $input }}">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="sup-bayar" class="{{ $label }}">Cara Bayar</label>
                        <select id="sup-bayar" name="cara_bayar" class="{{ $input }}">
                            <option value="">Belum diisi</option>
                            <option value="tunai">Tunai</option>
                            <option value="tempo">Tempo</option>
                        </select>
                    </div>
                </div>

                <p id="pesan-form" class="hidden rounded-md bg-danger-container px-3 py-2 text-body-sm text-on-danger-container" role="alert"></p>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" id="tombol-batal-edit" class="hidden px-4 py-2 rounded border border-outline text-label-lg text-on-surface hover:bg-mint transition-colors duration-state-change">Batal Edit</button>
                    <button type="submit" id="tombol-simpan" class="inline-flex items-center justify-center gap-1 px-5 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">save</span>
                        <span id="label-simpan">Simpan Supplier</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- ================= Daftar supplier ================= --}}
        <section aria-labelledby="judul-daftar" class="xl:col-span-7 xl:order-1 bg-white rounded-md shadow-card flex flex-col">
            <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 border-b border-outline-variant">
                <h2 id="judul-daftar" class="text-title-md text-on-surface">Daftar Supplier <span class="text-on-surface-variant font-normal tabular-nums">({{ count($pemasok) }})</span></h2>
                {{-- DUMMY: pencarian sisi klien. Backend: GET ?q= (nama / kontak / no_hp) --}}
                <label class="relative sm:w-64">
                    <span class="sr-only">Cari supplier</span>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                    <input id="cari-supplier" type="search" placeholder="Cari nama atau kontak" class="{{ $input }} pl-10">
                </label>
            </header>

            <ul id="daftar-supplier" class="divide-y divide-outline-variant">
                @foreach ($pemasok as $p)
                    @php
                        $punyaRiwayat = ($p['barang_masuk_count'] + $p['stok_keluar_count']) > 0;
                        $wa = $nomorWa($p['no_hp']);
                        $dataEdit = ['id' => $p['id'], 'nama' => $p['nama'], 'kontak' => $p['kontak'], 'no_hp' => $p['no_hp'], 'alamat' => $p['alamat'],
                            'produk_dipasok' => $p['produk_dipasok'] ?? null, 'cara_bayar' => $p['cara_bayar'] ?? null, 'url_update' => $p['url_update'] ?? '#'];
                    @endphp
                    <li
                        class="baris-supplier px-4 py-3 flex flex-col sm:flex-row sm:items-start xl:flex-col 2xl:flex-row gap-3"
                        data-cari="{{ strtolower($p['nama'] . ' ' . $p['kontak'] . ' ' . $p['no_hp']) }}"
                        data-supplier="{{ json_encode($dataEdit) }}"
                    >
                        <div class="flex items-start gap-3 flex-1 min-w-0">
                            <span class="w-10 h-10 rounded-full bg-mint text-primary-dark flex items-center justify-center text-label-md font-semibold shrink-0" aria-hidden="true">{{ $inisial($p['nama']) }}</span>
                            <div class="flex flex-col gap-0.5 min-w-0">
                                <span class="text-title-md text-on-surface">{{ $p['nama'] }}</span>
                                <span class="text-body-sm text-on-surface-variant">
                                    {{ $p['kontak'] }}{{ $p['no_hp'] ? ' · ' : '' }}<span class="tabular-nums whitespace-nowrap">{{ $p['no_hp'] }}</span>
                                </span>
                                @if ($p['alamat'])
                                    <span class="text-body-sm text-on-surface-variant">{{ $p['alamat'] }}</span>
                                @endif
                                <span class="flex flex-wrap gap-1.5 pt-1">
                                    @if ($p['barang_masuk_count'] > 0)
                                        <x-owner.status-badge variant="mint">{{ $p['barang_masuk_count'] }}× barang masuk · terakhir {{ $tanggal($p['barang_masuk_max_tanggal']) }}</x-owner.status-badge>
                                    @else
                                        <x-owner.status-badge variant="cream">Belum pernah barang masuk</x-owner.status-badge>
                                    @endif
                                    @if ($p['stok_keluar_count'] > 0)
                                        <x-owner.status-badge variant="mint">{{ $p['stok_keluar_count'] }}× retur</x-owner.status-badge>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pl-13 sm:pl-0 xl:pl-13 2xl:pl-0 shrink-0">
                            @if ($wa)
                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline text-label-md text-primary-dark hover:bg-mint transition-colors duration-state-change">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
                                    WhatsApp
                                </a>
                            @endif
                            <button type="button" class="tombol-edit inline-flex items-center gap-1 px-3 py-1.5 rounded border border-primary text-label-md text-primary hover:bg-cream transition-colors duration-state-change">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                                Edit
                            </button>
                            {{-- Server tetap menolak kalau supplier sudah punya riwayat --}}
                            <form method="POST" action="{{ $p['url_hapus'] ?? '#' }}" class="form-hapus" data-nama="{{ $p['nama'] }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    @disabled($punyaRiwayat)
                                    title="{{ $punyaRiwayat ? 'Tidak bisa dihapus: sudah punya riwayat barang masuk/retur' : 'Hapus supplier' }}"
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

            <p id="cari-kosong" class="hidden px-4 py-10 text-center text-body-md text-on-surface-variant">Supplier tidak ditemukan.</p>

            <footer class="px-4 py-3 border-t border-outline-variant text-body-sm text-on-surface-variant">
                Supplier yang sudah punya riwayat barang masuk atau retur tidak bisa dihapus, supaya riwayat stok tetap utuh.
            </footer>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const kartu = document.getElementById('kartu-form');
            const form = document.getElementById('form-supplier');
            const judul = document.getElementById('judul-form');
            const method = document.getElementById('form-method');
            const idInput = document.getElementById('form-id');
            const pesan = document.getElementById('pesan-form');
            const batalEdit = document.getElementById('tombol-batal-edit');
            const labelSimpan = document.getElementById('label-simpan');
            const xl = window.matchMedia('(min-width: 1280px)');
            let barisDiedit = null;

            function bukaForm() {
                kartu.classList.remove('hidden');
                if (!xl.matches) kartu.scrollIntoView({ behavior: 'smooth', block: 'start' });
                document.getElementById('sup-nama').focus({ preventScroll: true });
            }

            function modeTambah() {
                form.reset();
                method.value = 'POST';
                idInput.value = '';
                form.setAttribute('action', form.dataset.actionTambah);
                judul.textContent = 'Tambah Supplier';
                labelSimpan.textContent = 'Simpan Supplier';
                batalEdit.classList.add('hidden');
                pesan.classList.add('hidden');
                barisDiedit?.classList.remove('bg-cream');
                barisDiedit = null;
            }

            function modeEdit(baris) {
                const d = JSON.parse(baris.dataset.supplier);
                modeTambah();
                barisDiedit = baris;
                baris.classList.add('bg-cream');
                method.value = 'PUT';
                idInput.value = d.id;
                form.setAttribute('action', d.url_update);
                document.getElementById('sup-nama').value = d.nama;
                document.getElementById('sup-kontak').value = d.kontak;
                document.getElementById('sup-hp').value = d.no_hp ?? '';
                document.getElementById('sup-alamat').value = d.alamat ?? '';
                document.getElementById('sup-produk').value = d.produk_dipasok ?? '';
                document.getElementById('sup-bayar').value = d.cara_bayar ?? '';
                judul.textContent = 'Edit Supplier';
                labelSimpan.textContent = 'Simpan Perubahan';
                batalEdit.classList.remove('hidden');
                bukaForm();
            }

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

            document.getElementById('daftar-supplier').addEventListener('click', function (e) {
                const tombol = e.target.closest('.tombol-edit');
                if (tombol) modeEdit(tombol.closest('.baris-supplier'));
            });

            // ---------- Validasi ringan (server tetap wajib memvalidasi) ----------
            form.addEventListener('submit', function (e) {
                const nama = document.getElementById('sup-nama').value.trim();
                const kontak = document.getElementById('sup-kontak').value.trim();
                const hp = document.getElementById('sup-hp').value.trim();
                let salah = '';
                if (!nama || !kontak) salah = 'Nama supplier dan contact person wajib diisi.';
                else if (hp && !/^[0-9+\-\s()]{6,20}$/.test(hp)) salah = 'Nomor HP hanya boleh berisi angka, spasi, +, -, atau tanda kurung.';
                if (salah) {
                    e.preventDefault();
                    pesan.textContent = salah;
                    pesan.classList.remove('hidden');
                    return;
                }
                pesan.classList.add('hidden');
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: penyimpanan supplier dibuat di MODE BACKEND.');
                    return;
                }
                document.getElementById('tombol-simpan').disabled = true;
            });

            // ---------- Hapus ----------
            document.querySelectorAll('.form-hapus').forEach(function (f) {
                f.addEventListener('submit', function (e) {
                    if (!confirm('Hapus supplier "' + f.dataset.nama + '"? Data yang dihapus tidak bisa dikembalikan.')) {
                        e.preventDefault();
                        return;
                    }
                    if (f.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: hapus supplier dibuat di MODE BACKEND.');
                    }
                });
            });

            // ---------- Cari (sisi klien; supplier hanya puluhan, semua sudah termuat) ----------
            const cari = document.getElementById('cari-supplier');
            cari.addEventListener('input', function () {
                const q = cari.value.trim().toLowerCase();
                let tampil = 0;
                document.querySelectorAll('.baris-supplier').forEach(function (b) {
                    const cocok = !q || b.dataset.cari.includes(q);
                    b.hidden = !cocok; // atribut hidden (bukan class): baris memakai class flex
                    if (cocok) tampil++;
                });
                document.getElementById('cari-kosong').classList.toggle('hidden', tampil > 0);
            });

            if (@json($bukaForm)) bukaForm();

            // Validasi server gagal → buka lagi form (mode tambah/edit) dengan isian terakhir
            const lama = @json($formLama);
            if (lama) {
                const baris = lama.id ? Array.from(document.querySelectorAll('.baris-supplier')).find((b) => String(JSON.parse(b.dataset.supplier).id) === String(lama.id)) : null;
                baris ? modeEdit(baris) : (modeTambah(), bukaForm());
                document.getElementById('sup-nama').value = lama.nama ?? '';
                document.getElementById('sup-kontak').value = lama.kontak ?? '';
                document.getElementById('sup-hp').value = lama.no_hp ?? '';
                document.getElementById('sup-alamat').value = lama.alamat ?? '';
                document.getElementById('sup-produk').value = lama.produk_dipasok ?? '';
                document.getElementById('sup-bayar').value = lama.cara_bayar ?? '';
            }
        });
    </script>
@endpush
