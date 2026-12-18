@extends('layouts.owner')

{{--
    Ubah Harga Massal (P1). Tidak ada layar Stitch: dirakit dari pola Impor Produk (stepper, unggah, pratinjau, hasil).
    Data dari HargaMassalController@form: $langkah, $ringkasan, $berubah (maks. 200), $bermasalah (maks. 100), $hasil.
--}}

@php
    $langkahAktif = ['unggah' => 1, 'pratinjau' => 2, 'hasil' => 3][$langkah];
    $daftarLangkah = [
        ['judul' => 'Unggah', 'keterangan' => 'Pilih file CSV'],
        ['judul' => 'Pratinjau', 'keterangan' => 'Periksa harga lama & baru'],
        ['judul' => 'Hasil', 'keterangan' => 'Ringkasan perubahan'],
    ];
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $tombolGaris = 'inline-flex items-center justify-center gap-1 px-6 py-2 rounded bg-white border border-outline text-on-surface text-label-lg hover:bg-mint transition-colors duration-state-change';
    $tombolUtama = 'inline-flex items-center justify-center gap-1 px-6 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change disabled:opacity-40 disabled:cursor-not-allowed';
@endphp

@section('title', 'Ubah Harga Massal — Sumber Hemart')
@section('active_nav', 'produk')

@section('header')
    <header class="bg-primary-dark text-white px-4 pt-6 pb-6 rounded-b-lg shadow-header lg:bg-transparent lg:text-on-surface lg:px-0 lg:pt-0 lg:pb-0 lg:rounded-none lg:shadow-none lg:max-w-6xl lg:w-full lg:mx-auto">
        <div class="flex flex-col gap-1">
            <a href="{{ route('owner.produk') }}" class="inline-flex items-center gap-1 w-fit py-2 -my-2 text-label-md text-mint lg:text-primary-dark hover:underline">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                Kembali ke Kelola Produk
            </a>
            <h1 class="font-display text-headline-lg text-white lg:text-primary-dark">Ubah Harga Massal</h1>
        </div>
    </header>
@endsection

@section('content')
    <div class="flex flex-col gap-4 w-full lg:max-w-6xl lg:mx-auto">
        <x-owner.stepper :langkah="$daftarLangkah" :aktif="$langkahAktif" label="Tahapan ubah harga" />

        {{-- ================= LANGKAH 1: UNGGAH ================= --}}
        @if ($langkah === 'unggah')
            <section aria-labelledby="unduh-title" class="bg-white rounded-md p-4 sm:p-6 shadow-card flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h2 id="unduh-title" class="font-display text-title-md text-primary-dark">1. Unduh daftar harga</h2>
                    <p class="text-body-sm text-on-surface-variant">Buka di Excel, ubah kolom <code class="font-mono text-mono-sm text-primary-dark">harga</code> saja, lalu simpan sebagai CSV. Jangan ubah kolom SKU dan satuan. Baris yang harganya sama dibiarkan atau dihapus juga boleh.</p>
                </div>
                <a href="{{ route('owner.produk.harga.unduh') }}" class="shrink-0 inline-flex items-center justify-center gap-1 px-4 py-2 rounded bg-white border border-primary text-primary text-label-lg hover:bg-cream transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                    Unduh Daftar Harga
                </a>
            </section>

            <form id="harga-unggah" method="POST" action="{{ route('owner.produk.harga.pratinjau') }}" enctype="multipart/form-data" class="bg-white rounded-md p-4 sm:p-6 shadow-card flex flex-col gap-4">
                @csrf
                <div class="flex flex-col gap-1">
                    <h2 class="font-display text-title-md text-primary-dark">2. Unggah file yang sudah diubah</h2>
                    <p class="text-body-sm text-on-surface-variant">Harga belum berubah di langkah ini. Kamu bisa memeriksa harga lama dan baru dulu.</p>
                </div>
                <label for="file-csv" class="min-h-32 rounded-md border-2 border-dashed border-outline bg-mint p-6 flex flex-col items-center justify-center gap-1 text-center cursor-pointer hover:bg-cream hover:border-accent transition-colors duration-state-change focus-within:ring-2 focus-within:ring-primary">
                    <span class="material-symbols-outlined text-[32px] text-primary" aria-hidden="true">upload_file</span>
                    <span id="csv-nama" class="text-label-lg text-primary-dark break-all">Pilih file CSV</span>
                    <span class="text-body-sm text-on-surface-variant">Format .csv, maks. 5 MB</span>
                    <input id="file-csv" type="file" name="file_csv" accept=".csv,text/csv" required class="sr-only">
                </label>
                <button id="csv-lanjut" type="submit" disabled class="{{ $tombolUtama }} self-stretch sm:self-end">Lanjut ke Pratinjau</button>
            </form>
        @endif

        {{-- ================= LANGKAH 2: PRATINJAU ================= --}}
        @if ($langkah === 'pratinjau')
            <section aria-label="Ringkasan" class="bg-cream border border-accent rounded-md p-4 shadow-card flex flex-col gap-1">
                <p class="font-display text-title-md text-primary-dark tabular-nums">
                    {{ $angka($ringkasan['berubah']) }} harga berubah, {{ $angka($ringkasan['tetap']) }} tetap, {{ $angka($ringkasan['bermasalah']) }} bermasalah
                </p>
                <p class="text-body-sm text-on-surface-variant break-all">Sumber: {{ $ringkasan['nama_file'] }} • Baris bermasalah tidak disimpan</p>
                @if ($ringkasan['peringatan'] > 0)
                    <p class="inline-flex items-start gap-1 text-body-md text-danger" role="alert">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">warning</span>
                        {{ $angka($ringkasan['peringatan']) }} harga perlu dicek lagi (ditampilkan paling atas).
                    </p>
                @endif
            </section>

            @if (count($berubah) > 0)
                <section aria-labelledby="berubah-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden">
                    <header class="px-4 py-3 border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                        <h2 id="berubah-title" class="font-display text-title-md text-primary-dark">Harga yang Berubah</h2>
                        <span class="text-body-sm text-on-surface-variant tabular-nums">Menampilkan {{ count($berubah) }} dari {{ $angka($ringkasan['berubah']) }}</span>
                    </header>
                    <ul class="divide-y divide-outline-variant">
                        @foreach ($berubah as $b)
                            <li class="px-4 py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-1 md:gap-4 {{ $b['peringatan'] ? 'bg-cream' : '' }}">
                                <span class="min-w-0 flex flex-col gap-0.5">
                                    <span class="text-body-md font-medium text-on-surface">{{ $b['nama'] }} <span class="text-on-surface-variant font-normal">· {{ ucfirst($b['satuan']) }}</span></span>
                                    <span class="font-mono text-mono-sm text-on-surface-variant">Baris {{ $angka($b['baris']) }} · {{ $b['sku'] }}</span>
                                    @if ($b['peringatan'])
                                        <span><x-owner.status-badge variant="danger" size="sm">{{ $b['peringatan'] }}</x-owner.status-badge></span>
                                    @endif
                                </span>
                                <span class="shrink-0 flex items-center gap-2 tabular-nums">
                                    <span class="text-body-md text-on-surface-variant line-through">{{ $rupiah($b['harga_lama']) }}</span>
                                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant" aria-label="menjadi">arrow_forward</span>
                                    <span class="text-label-lg text-primary-dark">{{ $rupiah($b['harga_baru']) }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (count($bermasalah) > 0)
                <section aria-labelledby="bermasalah-title" class="bg-white rounded-md shadow-card flex flex-col overflow-hidden border border-accent">
                    <header class="px-4 py-3 border-b border-accent bg-cream flex flex-wrap items-center justify-between gap-2">
                        <h2 id="bermasalah-title" class="font-display text-title-md text-primary-dark">Baris Bermasalah</h2>
                        <span class="text-body-sm text-primary-dark tabular-nums">Menampilkan {{ count($bermasalah) }} dari {{ $angka($ringkasan['bermasalah']) }}</span>
                    </header>
                    <ul class="divide-y divide-outline-variant">
                        @foreach ($bermasalah as $b)
                            <li class="px-4 py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-1 md:gap-4">
                                <span class="min-w-0 flex flex-col gap-0.5">
                                    <span class="text-body-md font-medium text-on-surface">{{ $b['nama'] ?: '(tanpa nama)' }}{{ $b['satuan'] ? ' · ' . ucfirst($b['satuan']) : '' }}</span>
                                    <span class="font-mono text-mono-sm text-on-surface-variant">Baris {{ $angka($b['baris']) }} · {{ $b['sku'] ?? 'tanpa SKU' }}</span>
                                </span>
                                <span><x-owner.status-badge variant="accent" size="sm">{{ $b['alasan'] }}</x-owner.status-badge></span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <form id="harga-simpan" method="POST" action="{{ route('owner.produk.harga.simpan') }}" class="sticky bottom-16 lg:bottom-0 z-10 -mx-4 lg:mx-0 bg-white border-t border-outline-variant lg:border lg:rounded-md px-4 py-3 shadow-nav flex items-center justify-end gap-3">
                @csrf
                <a href="{{ route('owner.produk.harga') }}" class="{{ $tombolGaris }} flex-1 sm:flex-none">Kembali</a>
                <button type="submit" @disabled($ringkasan['berubah'] === 0) class="{{ $tombolUtama }} flex-1 sm:flex-none">Simpan {{ $angka($ringkasan['berubah']) }} Harga</button>
            </form>
        @endif

        {{-- ================= LANGKAH 3: HASIL ================= --}}
        @if ($langkah === 'hasil')
            <section aria-labelledby="hasil-title" class="bg-white rounded-md p-6 shadow-card flex flex-col items-center gap-4 text-center">
                <span class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center" aria-hidden="true">
                    <span class="material-symbols-outlined text-[32px]">task_alt</span>
                </span>
                <div class="flex flex-col gap-1">
                    <h2 id="hasil-title" class="font-display text-headline-md text-primary-dark tabular-nums">{{ $angka($hasil['diubah']) }} harga diperbarui</h2>
                    <p class="text-body-sm text-on-surface-variant break-all">Dari file {{ $hasil['nama_file'] }}. {{ $angka($hasil['tetap']) }} tetap, {{ $angka($hasil['bermasalah']) }} bermasalah dan dilewati.</p>
                </div>
                @if (count($hasil['bentrok']) > 0)
                    <div class="w-full max-w-xl rounded-md bg-cream px-4 py-3 text-left text-body-md flex flex-col gap-1" role="alert">
                        <p>{{ count($hasil['bentrok']) }} harga dilewati karena sudah diubah lewat halaman lain sejak pratinjau. Unduh daftar terbaru lalu ulangi untuk barang ini:</p>
                        <ul class="list-disc pl-5 text-body-sm">
                            @foreach (array_slice($hasil['bentrok'], 0, 20) as $nama)
                                <li>{{ $nama }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <p class="text-body-sm text-on-surface-variant max-w-xl">Harga baru langsung dipakai kasir dan website. Transaksi yang sudah tercatat tidak berubah.</p>
                <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <a href="{{ route('owner.produk.harga') }}" class="{{ $tombolGaris }}">Ubah Lagi</a>
                    <a href="{{ route('owner.produk') }}" class="{{ $tombolUtama }}">Lihat Kelola Produk</a>
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('file-csv');
            input?.addEventListener('change', function () {
                const f = input.files[0];
                const ok = f && /\.csv$/i.test(f.name) && f.size <= 5 * 1024 * 1024;
                document.getElementById('csv-nama').textContent = ok ? f.name : (f ? 'File harus .csv dan maksimal 5 MB' : 'Pilih file CSV');
                document.getElementById('csv-lanjut').disabled = !ok;
            });
            document.querySelectorAll('#harga-unggah, #harga-simpan').forEach((form) => form.addEventListener('submit', () => {
                form.querySelector('button[type="submit"]').disabled = true; // cegah klik ganda
            }));
        });
    </script>
@endpush
