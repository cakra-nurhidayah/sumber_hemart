@extends('layouts.owner')

{{--
    Banner Promosi (N1 kelola, N2 aturan tayang). Daftar + form tambah/edit dalam satu halaman.
    Tidak ada layar Stitch: dirakit dari pola Supplier (daftar + form kanan di xl) dan unggah QRIS di Pengaturan.
    Tabel `banner` belum ada di SQL lama (rancangan v2): id, judul, gambar, tautan, urutan, aktif,
    mulai_tayang, selesai_tayang (boleh kosong), dibuat_oleh, timestamps.
    [Asumsi] rasio gambar 3:1 (disarankan 1200×400 px) — belum ada desain beranda pelanggan.
--}}

@php
    // DUMMY: nanti diganti dari controller
    $pendingVerificationCount = $pendingVerificationCount ?? 3;

    // DUMMY: hari ini (controller: today() Asia/Jakarta)
    $hariIni = $hariIni ?? '2026-12-09';

    // DUMMY: nanti diganti dari controller (Banner::with('pembuat')->orderBy('urutan')->orderBy('id'))
    // url_gambar = Storage::url($banner->gambar)
    $banner = $banner ?? [
        [
            'id' => 1, 'judul' => 'Tukar Minyak Jelantah Jadi Poin', 'gambar' => 'banner/7f3a9c1e.svg', 'url_gambar' => asset('images/dummy/banner-minyak.svg'),
            'tautan' => '/tukar-minyak', 'urutan' => 1, 'aktif' => true, 'mulai_tayang' => '2026-12-01', 'selesai_tayang' => null,
            'dibuat_oleh_nama' => 'Kak Prasetya', 'updated_at' => '2026-12-08 19:12:00',
        ],
        [
            'id' => 2, 'judul' => 'Antar ke Rumah se-Subang', 'gambar' => 'banner/b21d44f0.svg', 'url_gambar' => asset('images/dummy/banner-ongkir.svg'),
            'tautan' => '/produk', 'urutan' => 2, 'aktif' => true, 'mulai_tayang' => '2026-12-05', 'selesai_tayang' => '2026-12-31',
            'dibuat_oleh_nama' => 'Kak Prasetya', 'updated_at' => '2026-12-05 08:30:00',
        ],
        [
            'id' => 4, 'judul' => 'Belanja Hemat Akhir Tahun', 'gambar' => 'banner/c90e1a77.svg', 'url_gambar' => asset('images/dummy/banner-akhir-tahun.svg'),
            'tautan' => '/produk', 'urutan' => 3, 'aktif' => true, 'mulai_tayang' => '2026-12-20', 'selesai_tayang' => '2027-01-05',
            'dibuat_oleh_nama' => 'Kak Prasetya', 'updated_at' => '2026-12-09 07:45:00',
        ],
        [
            'id' => 3, 'judul' => 'Promo Gajian November', 'gambar' => 'banner/5e6b2d10.svg', 'url_gambar' => asset('images/dummy/banner-akhir-tahun.svg'),
            'tautan' => null, 'urutan' => 4, 'aktif' => true, 'mulai_tayang' => '2026-11-25', 'selesai_tayang' => '2026-11-30',
            'dibuat_oleh_nama' => 'Kak Prasetya', 'updated_at' => '2026-11-24 20:05:00',
        ],
        [
            'id' => 5, 'judul' => 'Setor Minyak Dobel Poin', 'gambar' => 'banner/0ad4f8e3.svg', 'url_gambar' => asset('images/dummy/banner-minyak.svg'),
            'tautan' => '/tukar-minyak', 'urutan' => 5, 'aktif' => false, 'mulai_tayang' => '2026-12-01', 'selesai_tayang' => null,
            'dibuat_oleh_nama' => 'Kak Prasetya', 'updated_at' => '2026-12-02 10:00:00',
        ],
    ];

    // Pilihan tautan internal. [Asumsi] path halaman pelanggan (belum dibuat).
    $opsiTautan = ['' => 'Tanpa tautan', '/tukar-minyak' => 'Halaman Tukar Minyak', '/produk' => 'Semua Produk'];

    // Status tayang (aturan bisnis 6: tampil jika aktif DAN hari ini di dalam periode tayang). Tanggal Y-m-d aman dibandingkan sebagai string.
    $statusBanner = function (array $b) use ($hariIni): string {
        if (!$b['aktif']) return 'nonaktif';
        if ($b['mulai_tayang'] > $hariIni) return 'terjadwal';
        if ($b['selesai_tayang'] && $b['selesai_tayang'] < $hariIni) return 'selesai';
        return 'tayang';
    };
    $infoStatus = [
        'tayang' => ['label' => 'Sedang Tayang', 'badge' => 'primary-solid'],
        'terjadwal' => ['label' => 'Terjadwal', 'badge' => 'accent'],
        'selesai' => ['label' => 'Selesai', 'badge' => 'cream'],
        'nonaktif' => ['label' => 'Nonaktif', 'badge' => 'danger'],
    ];

    $jumlahPerStatus = array_fill_keys(array_keys($infoStatus), 0);
    foreach ($banner as $b) {
        $jumlahPerStatus[$statusBanner($b)]++;
    }

    // Filter (GET ?status=). Banner hanya belasan, jadi disaring di view dari data controller.
    $filterStatus = array_key_exists((string) request('status'), $infoStatus) ? request('status') : '';
    $bannerTampil = $filterStatus ? array_values(array_filter($banner, fn ($b) => $statusBanner($b) === $filterStatus)) : $banner;

    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggal = function (string $tgl) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($tgl);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->year;
    };
    $labelTautan = fn (?string $t): string => $t ? ($opsiTautan[$t] ?? $t) : 'Tanpa tautan';

    $bukaForm = request()->boolean('tambah');
    // Isian terakhir kalau validasi server gagal (dibuka lagi lewat JS)
    $formLama = old('judul') !== null
        ? \Illuminate\Support\Arr::only(old(), ['id', 'judul', 'tautan', 'urutan', 'aktif', 'mulai_tayang', 'selesai_tayang'])
        : null;
    $urutanBerikut = count($banner) ? max(array_column($banner, 'urutan')) + 1 : 1;
    $petaUrutan = array_map(fn ($b) => ['id' => $b['id'], 'urutan' => $b['urutan'], 'judul' => $b['judul']], $banner);

    $kelasSegmen = fn (bool $aktif): string => 'inline-flex items-center justify-center gap-1 px-3 py-1.5 rounded text-label-md whitespace-nowrap transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark hover:bg-white');
    $label = 'text-label-md text-primary-dark';
    $input = 'w-full rounded border border-outline bg-white px-3 py-2 text-body-md text-on-surface placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
@endphp

@section('title', 'Banner Promosi — Sumber Hemart')
@section('active_nav', 'banner')
@section('pending_verifications', $pendingVerificationCount)

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Banner Promosi</h1>
                <p class="text-body-md text-mint lg:text-on-surface-variant">Banner tampil di beranda pelanggan selama aktif dan masih dalam periode tayang.</p>
            </div>
            <button type="button" id="tombol-tambah" class="xl:hidden inline-flex items-center gap-1 px-4 py-2 rounded bg-accent text-on-accent lg:bg-primary lg:text-white text-label-lg hover:opacity-90 transition-opacity duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                Tambah Banner
            </button>
        </div>
    </header>
@endsection

@section('content')
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-6 items-start">

        {{-- ================= Form tambah / edit ================= --}}
        {{-- Di bawah xl: tersembunyi sampai "Tambah Banner" / "Edit" diklik. Di xl: selalu tampil di kolom kanan. --}}
        <section
            id="kartu-form"
            aria-labelledby="judul-form"
            class="{{ $bukaForm ? '' : 'hidden' }} xl:block xl:col-span-5 xl:order-2 xl:sticky xl:top-6 scroll-mt-4 bg-white rounded-md shadow-card"
        >
            {{-- Tambah → POST owner.banner.store; edit → PUT ke data-url-update kartu (diambil JS). --}}
            <form id="form-banner" method="POST" action="{{ route('owner.banner.store') }}" data-action-tambah="{{ route('owner.banner.store') }}" enctype="multipart/form-data" class="p-4 lg:p-6 flex flex-col gap-4" novalidate>
                @csrf
                <input type="hidden" name="_method" id="form-method" value="POST">
                {{-- Hanya untuk membuka lagi mode edit kalau validasi gagal; server memakai id dari URL --}}
                <input type="hidden" name="id" id="banner-id" value="">

                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-col gap-0.5">
                        <h2 id="judul-form" class="font-display text-title-md text-primary-dark">Tambah Banner</h2>
                        <p class="text-body-sm text-on-surface-variant">Judul, gambar, dan tanggal mulai wajib diisi.</p>
                    </div>
                    <button type="button" id="tombol-tutup-form" aria-label="Tutup form" class="xl:hidden inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-mint transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                {{-- Gambar --}}
                <div class="flex flex-col gap-1">
                    <span class="{{ $label }}">Gambar Banner <span id="tanda-wajib-gambar" class="text-danger">*</span></span>
                    <label for="banner-gambar" class="relative rounded-md border-2 border-dashed border-outline bg-cream overflow-hidden cursor-pointer transition-colors duration-state-change hover:border-primary focus-within:border-primary">
                        <span class="block aspect-[3/1] w-full">
                            <img id="pratinjau-gambar" src="" alt="Pratinjau gambar banner" class="hidden w-full h-full object-cover">
                            <span id="kosong-gambar" class="w-full h-full flex flex-col items-center justify-center gap-1 text-center px-4">
                                <span class="material-symbols-outlined text-[36px] text-primary-dark" aria-hidden="true">add_photo_alternate</span>
                                <span class="text-label-md text-primary-dark">Pilih gambar</span>
                                <span class="text-body-sm text-on-surface-variant">PNG, JPG, atau WebP · maks. 2 MB · disarankan 1200×400 px</span>
                            </span>
                        </span>
                        <input id="banner-gambar" type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    </label>
                    <p id="nama-gambar" class="hidden text-body-sm text-on-surface-variant break-all"></p>
                    <p id="peringatan-rasio" class="hidden text-body-sm text-on-accent bg-cream rounded px-2 py-1" role="status"></p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="banner-judul" class="{{ $label }}">Judul <span class="text-danger">*</span></label>
                    <input id="banner-judul" name="judul" type="text" required maxlength="100" placeholder="Contoh: Tukar Minyak Jelantah Jadi Poin" class="{{ $input }}">
                    <span class="text-body-sm text-on-surface-variant">Dipakai sebagai teks alternatif gambar dan nama di daftar ini.</span>
                </div>

                {{-- Tautan: pilihan halaman toko; "Alamat lain" hanya path internal (diawali "/") --}}
                <div class="flex flex-col gap-1">
                    <label for="tautan-pilih" class="{{ $label }}">Tautan saat banner diklik</label>
                    <select id="tautan-pilih" class="{{ $input }}">
                        @foreach ($opsiTautan as $nilai => $teks)
                            <option value="{{ $nilai }}">{{ $teks }}</option>
                        @endforeach
                        <option value="__lain">Halaman lain di website toko…</option>
                    </select>
                    <div id="kotak-tautan-lain" class="hidden">
                        <input id="banner-tautan" name="tautan" type="text" maxlength="255" placeholder="/produk?kategori=sembako" class="{{ $input }} font-mono text-mono-sm">
                        <span class="text-body-sm text-on-surface-variant">Harus diawali "/" (halaman di website toko sendiri).</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1">
                        <label for="banner-mulai" class="{{ $label }}">Mulai tayang <span class="text-danger">*</span></label>
                        <input id="banner-mulai" name="mulai_tayang" type="date" required value="{{ $hariIni }}" class="{{ $input }} tabular-nums">
                    </div>
                    <div class="flex flex-col gap-1">
                        <label for="banner-selesai" class="{{ $label }}">Selesai tayang</label>
                        <input id="banner-selesai" name="selesai_tayang" type="date" min="{{ $hariIni }}" class="{{ $input }} tabular-nums">
                    </div>
                    <p class="col-span-2 -mt-2 text-body-sm text-on-surface-variant">Kosongkan tanggal selesai kalau banner tayang terus sampai dinonaktifkan.</p>
                </div>

                <div class="grid grid-cols-2 gap-4 items-end">
                    <div class="flex flex-col gap-1">
                        <label for="banner-urutan" class="{{ $label }}">Urutan <span class="text-danger">*</span></label>
                        <input id="banner-urutan" name="urutan" type="number" required min="1" max="99" step="1" value="{{ $urutanBerikut }}" class="{{ $input }} tabular-nums">
                    </div>
                    <label class="flex items-center gap-2 py-2 cursor-pointer">
                        <input type="hidden" name="aktif" value="0">
                        <input id="banner-aktif" type="checkbox" name="aktif" value="1" checked class="w-4 h-4 accent-primary">
                        <span class="text-label-lg text-on-surface">Aktif</span>
                    </label>
                    <p id="info-urutan" class="col-span-2 -mt-2 text-body-sm text-on-surface-variant">Angka kecil tampil lebih dulu di beranda.</p>
                </div>

                <p id="ringkasan-tayang" class="rounded-md bg-mint px-3 py-2 text-body-sm text-on-surface" role="status"></p>
                <p id="pesan-form" class="hidden rounded-md bg-danger-container px-3 py-2 text-body-sm text-on-danger-container" role="alert"></p>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" id="tombol-batal-edit" class="hidden px-4 py-2 rounded border border-outline text-label-lg text-on-surface hover:bg-mint transition-colors duration-state-change">Batal Edit</button>
                    <button type="submit" id="tombol-simpan" class="inline-flex items-center justify-center gap-1 px-5 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:opacity-60">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">save</span>
                        <span id="label-simpan">Simpan Banner</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- ================= Daftar banner ================= --}}
        <section aria-labelledby="judul-daftar" class="xl:col-span-7 xl:order-1 flex flex-col gap-4 min-w-0">
            <div class="bg-white rounded-md shadow-card px-4 py-3 flex flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="judul-daftar" class="text-title-md text-on-surface">Daftar Banner <span class="text-on-surface-variant font-normal tabular-nums">({{ count($banner) }})</span></h2>
                    <span class="inline-flex items-center gap-1 text-body-sm text-on-surface-variant">
                        <span class="material-symbols-outlined text-[18px] text-primary" aria-hidden="true">visibility</span>
                        {{ $jumlahPerStatus['tayang'] }} sedang tayang di beranda
                    </span>
                </div>
                <nav aria-label="Filter status banner" class="flex max-w-full overflow-x-auto p-1 rounded-md bg-mint self-start">
                    <a href="{{ request()->fullUrlWithQuery(['status' => null]) }}" @if (!$filterStatus) aria-current="true" @endif class="{{ $kelasSegmen(!$filterStatus) }}">Semua</a>
                    @foreach ($infoStatus as $k => $s)
                        <a href="{{ request()->fullUrlWithQuery(['status' => $k]) }}" @if ($filterStatus === $k) aria-current="true" @endif class="{{ $kelasSegmen($filterStatus === $k) }}">
                            {{ $s['label'] }} <span class="tabular-nums opacity-80">{{ $jumlahPerStatus[$k] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            @if (count($bannerTampil) === 0)
                <div class="bg-white rounded-md shadow-card px-4 py-10 flex flex-col items-center gap-2 text-center">
                    <span class="material-symbols-outlined text-[32px] text-on-surface-variant" aria-hidden="true">campaign</span>
                    <p class="text-body-md text-on-surface-variant">
                        {{ $filterStatus ? 'Tidak ada banner dengan status ini.' : 'Belum ada banner. Area banner di beranda pelanggan disembunyikan sampai ada banner yang tayang.' }}
                    </p>
                </div>
            @else
                <ul id="daftar-banner" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2 gap-4">
                    @foreach ($bannerTampil as $b)
                        @php
                            $status = $statusBanner($b);
                            $s = $infoStatus[$status];
                            $dataEdit = [
                                'id' => $b['id'], 'judul' => $b['judul'], 'url_gambar' => $b['url_gambar'], 'gambar' => $b['gambar'],
                                'tautan' => $b['tautan'], 'urutan' => $b['urutan'], 'aktif' => $b['aktif'],
                                'mulai_tayang' => $b['mulai_tayang'], 'selesai_tayang' => $b['selesai_tayang'],
                            ];
                        @endphp
                        <li
                            class="kartu-banner bg-white rounded-md shadow-card overflow-hidden flex flex-col transition-shadow duration-state-change"
                            data-banner="{{ json_encode($dataEdit) }}"
                            data-url-update="{{ $b['url_update'] ?? '#' }}"
                        >
                            <div class="relative aspect-[3/1] bg-mint">
                                <img src="{{ $b['url_gambar'] }}" alt="{{ $b['judul'] }}" loading="lazy" class="w-full h-full object-cover {{ $status === 'tayang' ? '' : 'opacity-60 grayscale-[40%]' }}">
                                <span class="absolute top-2 left-2"><x-owner.status-badge :variant="$s['badge']">{{ $s['label'] }}</x-owner.status-badge></span>
                                <span class="absolute top-2 right-2 inline-flex items-center justify-center min-w-7 h-7 px-1.5 rounded-full bg-white/90 text-label-md text-primary-dark tabular-nums shadow-card" title="Urutan tayang">#{{ $b['urutan'] }}</span>
                            </div>

                            <div class="p-4 flex flex-col gap-2 flex-1">
                                <h3 class="text-title-md text-on-surface">{{ $b['judul'] }}</h3>
                                <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-2 gap-y-1 text-body-sm">
                                    <dt class="text-on-surface-variant inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">date_range</span>Tayang</dt>
                                    <dd class="text-on-surface tabular-nums">{{ $tanggal($b['mulai_tayang']) }} – {{ $b['selesai_tayang'] ? $tanggal($b['selesai_tayang']) : 'seterusnya' }}</dd>
                                    <dt class="text-on-surface-variant inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">link</span>Tautan</dt>
                                    <dd class="text-on-surface truncate">{{ $labelTautan($b['tautan']) }}</dd>
                                </dl>
                                @if ($status === 'terjadwal')
                                    <p class="text-body-sm text-on-surface-variant">Mulai tampil otomatis tanggal {{ $tanggal($b['mulai_tayang']) }}.</p>
                                @elseif ($status === 'selesai')
                                    <p class="text-body-sm text-on-surface-variant">Periode tayang sudah lewat. Ubah tanggal selesai untuk menayangkan lagi.</p>
                                @endif

                                <div class="mt-auto pt-2 flex flex-wrap items-center gap-2 border-t border-outline-variant">
                                    <button type="button" class="tombol-edit inline-flex items-center gap-1 px-3 py-1.5 rounded border border-primary text-label-md text-primary hover:bg-cream transition-colors duration-state-change">
                                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ $b['url_aktif'] ?? '#' }}" class="form-aktif">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded border border-outline text-label-md text-on-surface hover:bg-mint transition-colors duration-state-change">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $b['aktif'] ? 'visibility_off' : 'visibility' }}</span>
                                            {{ $b['aktif'] ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    {{-- Hapus permanen + file gambarnya --}}
                                    <form method="POST" action="{{ $b['url_hapus'] ?? '#' }}" class="form-hapus ml-auto" data-judul="{{ $b['judul'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded text-label-md text-danger hover:bg-danger-container transition-colors duration-state-change">
                                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                                <p class="text-body-sm text-on-surface-variant">Diubah {{ $tanggal($b['updated_at']) }} oleh {{ $b['dibuat_oleh_nama'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const HARI_INI = @json($hariIni);
            const URUTAN = @json($petaUrutan);
            const URUTAN_BERIKUT = @json($urutanBerikut);
            const MAKS_BYTE = 2 * 1024 * 1024;
            const TIPE = ['image/png', 'image/jpeg', 'image/webp'];

            const kartu = document.getElementById('kartu-form');
            const form = document.getElementById('form-banner');
            const judul = document.getElementById('judul-form');
            const method = document.getElementById('form-method');
            const pesan = document.getElementById('pesan-form');
            const batalEdit = document.getElementById('tombol-batal-edit');
            const labelSimpan = document.getElementById('label-simpan');
            const fileInput = document.getElementById('banner-gambar');
            const pratinjau = document.getElementById('pratinjau-gambar');
            const kosongGambar = document.getElementById('kosong-gambar');
            const namaGambar = document.getElementById('nama-gambar');
            const peringatanRasio = document.getElementById('peringatan-rasio');
            const tandaWajibGambar = document.getElementById('tanda-wajib-gambar');
            const tautanPilih = document.getElementById('tautan-pilih');
            const tautan = document.getElementById('banner-tautan');
            const kotakTautanLain = document.getElementById('kotak-tautan-lain');
            const mulai = document.getElementById('banner-mulai');
            const selesai = document.getElementById('banner-selesai');
            const urutan = document.getElementById('banner-urutan');
            const aktif = document.getElementById('banner-aktif');
            const xl = window.matchMedia('(min-width: 1280px)');
            let idDiedit = null;
            let kartuDiedit = null;
            let urlObjek = null;

            const namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const tgl = (s) => { const [y, m, d] = s.split('-').map(Number); return d + ' ' + namaBulan[m - 1] + ' ' + y; };

            // ---------- Pratinjau gambar ----------
            function tampilGambar(src, nama) {
                pratinjau.src = src || '';
                pratinjau.classList.toggle('hidden', !src);
                kosongGambar.classList.toggle('hidden', !!src);
                kosongGambar.classList.toggle('flex', !src);
                namaGambar.textContent = nama || '';
                namaGambar.classList.toggle('hidden', !nama);
                peringatanRasio.classList.add('hidden');
            }

            fileInput.addEventListener('change', function () {
                const file = fileInput.files[0];
                pesan.classList.add('hidden');
                if (!file) return;
                if (!TIPE.includes(file.type) || file.size > MAKS_BYTE) {
                    fileInput.value = '';
                    tampilPesan(!TIPE.includes(file.type) ? 'Gambar harus PNG, JPG, atau WebP.' : 'Ukuran gambar maksimal 2 MB.');
                    return;
                }
                if (urlObjek) URL.revokeObjectURL(urlObjek);
                urlObjek = URL.createObjectURL(file);
                tampilGambar(urlObjek, file.name + ' · ' + (file.size / 1024 / 1024).toFixed(2).replace('.', ',') + ' MB');
                // Peringatan kalau rasio jauh dari 3:1 (gambar akan terpotong). Hanya saran, tidak menolak.
                pratinjau.onload = function () {
                    const rasio = pratinjau.naturalWidth / pratinjau.naturalHeight;
                    if (rasio < 2.5 || rasio > 3.5) {
                        peringatanRasio.textContent = 'Ukuran gambar ' + pratinjau.naturalWidth + '×' + pratinjau.naturalHeight + ' px bukan 3:1, sebagian gambar akan terpotong di beranda.';
                        peringatanRasio.classList.remove('hidden');
                    }
                };
            });

            // ---------- Tautan ----------
            function sinkronTautan() {
                const lain = tautanPilih.value === '__lain';
                kotakTautanLain.classList.toggle('hidden', !lain);
                if (!lain) tautan.value = tautanPilih.value;
            }
            tautanPilih.addEventListener('change', function () {
                if (tautanPilih.value === '__lain') tautan.value = '';
                sinkronTautan();
                if (tautanPilih.value === '__lain') tautan.focus();
            });

            // ---------- Ringkasan tayang + info urutan ----------
            function perbaruiRingkasan() {
                const m = mulai.value, s = selesai.value;
                selesai.min = m || HARI_INI;
                let teks;
                if (!aktif.checked) teks = 'Banner disimpan tapi tidak tampil di beranda (nonaktif).';
                else if (!m) teks = 'Isi tanggal mulai tayang.';
                else if (s && s < m) teks = 'Tanggal selesai lebih awal dari tanggal mulai.';
                else if (s && s < HARI_INI) teks = 'Periode tayang sudah lewat; banner tidak akan tampil.';
                else if (m > HARI_INI) teks = 'Mulai tampil otomatis ' + tgl(m) + (s ? ' sampai ' + tgl(s) : '') + '.';
                else teks = 'Langsung tampil di beranda' + (s ? ' sampai ' + tgl(s) : ' sampai dinonaktifkan') + '.';
                document.getElementById('ringkasan-tayang').textContent = teks;

                const bentrok = URUTAN.find((u) => u.urutan === Number(urutan.value) && u.id !== idDiedit);
                document.getElementById('info-urutan').textContent = bentrok
                    ? 'Urutan ' + urutan.value + ' sudah dipakai "' + bentrok.judul + '". Keduanya tetap tampil, diurutkan dari yang lebih dulu dibuat.'
                    : 'Angka kecil tampil lebih dulu di beranda.';
            }
            [mulai, selesai, urutan, aktif].forEach((el) => el.addEventListener('input', perbaruiRingkasan));
            aktif.addEventListener('change', perbaruiRingkasan);

            // ---------- Mode tambah / edit ----------
            function bukaForm() {
                kartu.classList.remove('hidden');
                if (!xl.matches) kartu.scrollIntoView({ behavior: 'smooth', block: 'start' });
                document.getElementById('banner-judul').focus({ preventScroll: true });
            }

            function modeTambah() {
                form.reset();
                method.value = 'POST';
                form.setAttribute('action', form.dataset.actionTambah);
                idDiedit = null;
                document.getElementById('banner-id').value = '';
                kartuDiedit?.classList.remove('ring-2', 'ring-primary');
                kartuDiedit = null;
                mulai.value = HARI_INI;
                urutan.value = URUTAN_BERIKUT;
                tautanPilih.value = '';
                tampilGambar(null, null);
                tandaWajibGambar.classList.remove('hidden');
                judul.textContent = 'Tambah Banner';
                labelSimpan.textContent = 'Simpan Banner';
                batalEdit.classList.add('hidden');
                pesan.classList.add('hidden');
                sinkronTautan();
                perbaruiRingkasan();
            }

            function modeEdit(el) {
                const d = JSON.parse(el.dataset.banner);
                modeTambah();
                idDiedit = d.id;
                document.getElementById('banner-id').value = d.id;
                kartuDiedit = el;
                el.classList.add('ring-2', 'ring-primary');
                method.value = 'PUT';
                form.setAttribute('action', el.dataset.urlUpdate);
                document.getElementById('banner-judul').value = d.judul;
                mulai.value = d.mulai_tayang;
                selesai.value = d.selesai_tayang ?? '';
                urutan.value = d.urutan;
                aktif.checked = !!d.aktif;
                const preset = [...tautanPilih.options].some((o) => o.value === (d.tautan ?? '') && o.value !== '__lain');
                tautanPilih.value = preset ? (d.tautan ?? '') : '__lain';
                tautan.value = d.tautan ?? '';
                sinkronTautan();
                tampilGambar(d.url_gambar, 'Gambar sekarang · pilih file baru untuk mengganti');
                tandaWajibGambar.classList.add('hidden'); // edit: gambar boleh tidak diganti
                judul.textContent = 'Edit Banner';
                labelSimpan.textContent = 'Simpan Perubahan';
                batalEdit.classList.remove('hidden');
                perbaruiRingkasan();
                bukaForm();
            }

            document.getElementById('tombol-tambah').addEventListener('click', function () { modeTambah(); bukaForm(); });
            document.getElementById('tombol-tutup-form').addEventListener('click', function () { modeTambah(); kartu.classList.add('hidden'); });
            batalEdit.addEventListener('click', function () { modeTambah(); if (!xl.matches) kartu.classList.add('hidden'); });
            document.getElementById('daftar-banner')?.addEventListener('click', function (e) {
                const t = e.target.closest('.tombol-edit');
                if (t) modeEdit(t.closest('.kartu-banner'));
            });

            // ---------- Validasi ringan (server tetap wajib memvalidasi) ----------
            function tampilPesan(t) {
                pesan.textContent = t;
                pesan.classList.remove('hidden');
            }

            form.addEventListener('submit', function (e) {
                sinkronTautan();
                const t = tautan.value.trim();
                let salah = '';
                if (!document.getElementById('banner-judul').value.trim()) salah = 'Judul banner wajib diisi.';
                else if (!idDiedit && !fileInput.files.length) salah = 'Pilih gambar banner.';
                else if (!mulai.value) salah = 'Tanggal mulai tayang wajib diisi.';
                else if (selesai.value && selesai.value < mulai.value) salah = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
                else if (!(Number(urutan.value) >= 1)) salah = 'Urutan minimal 1.';
                else if (tautanPilih.value === '__lain' && !/^\/(?!\/)\S*$/.test(t)) salah = 'Tautan harus diawali "/" dan tanpa spasi, misalnya /produk.';
                if (salah) {
                    e.preventDefault();
                    tampilPesan(salah);
                    return;
                }
                pesan.classList.add('hidden');
                if (form.getAttribute('action') === '#') {
                    e.preventDefault();
                    alert('Tampilan saja: penyimpanan banner dibuat di MODE BACKEND.');
                    return;
                }
                document.getElementById('tombol-simpan').disabled = true;
            });

            // ---------- Aktif / hapus ----------
            document.querySelectorAll('.form-aktif').forEach(function (f) {
                f.addEventListener('submit', function (e) {
                    if (f.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: ubah status banner dibuat di MODE BACKEND.');
                    }
                });
            });
            document.querySelectorAll('.form-hapus').forEach(function (f) {
                f.addEventListener('submit', function (e) {
                    if (!confirm('Hapus banner "' + f.dataset.judul + '" beserta gambarnya? Tidak bisa dikembalikan. Kalau hanya ingin berhenti menayangkan, pakai Nonaktifkan.')) {
                        e.preventDefault();
                        return;
                    }
                    if (f.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: hapus banner dibuat di MODE BACKEND.');
                    }
                });
            });

            modeTambah();
            if (@json($bukaForm)) bukaForm();

            // Validasi server gagal → buka lagi form dengan isian terakhir (file gambar harus dipilih ulang)
            const lama = @json($formLama);
            if (lama) {
                const el = lama.id ? [...document.querySelectorAll('.kartu-banner')].find((k) => String(JSON.parse(k.dataset.banner).id) === String(lama.id)) : null;
                el ? modeEdit(el) : (modeTambah(), bukaForm());
                document.getElementById('banner-judul').value = lama.judul ?? '';
                mulai.value = lama.mulai_tayang ?? mulai.value;
                selesai.value = lama.selesai_tayang ?? '';
                urutan.value = lama.urutan ?? urutan.value;
                aktif.checked = String(lama.aktif ?? '1') === '1';
                const preset = [...tautanPilih.options].some((o) => o.value === (lama.tautan ?? '') && o.value !== '__lain');
                tautanPilih.value = preset ? (lama.tautan ?? '') : '__lain';
                tautan.value = lama.tautan ?? '';
                sinkronTautan();
                perbaruiRingkasan();
            }
        });
    </script>
@endpush
