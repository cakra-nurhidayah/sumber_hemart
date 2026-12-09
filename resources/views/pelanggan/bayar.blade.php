@extends('layouts.pelanggan')

{{--
    Bayar / unggah bukti (H2, H3, H5) untuk pesanan QRIS / transfer berstatus menunggu_pembayaran.
    Keadaan pembayaran (simulasi ?status=): menunggu (default) | menunggu_verifikasi | ditolak | kedaluwarsa.
    Pembayaran lunas / pesanan COD → backend redirect ke detail pesanan.
    Hanya pemilik pesanan yang boleh membuka (policy), ID di URL tidak boleh bisa ditebak-buka.
--}}

@php
    $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
    $pengaturan = $pengaturan ?? $dummy['pengaturan'];
    $keadaan = in_array(request('status'), ['menunggu_verifikasi', 'ditolak', 'kedaluwarsa'], true) ? request('status') : 'menunggu';
    // DUMMY: Penjualan milik pelanggan login + pembayaran + bukti_bayar terakhir
    $pesanan = $pesanan ?? [
        'id' => (int) request()->route('id'),
        'no_faktur' => 'SH-20261209-0051',
        'created_at' => '2026-12-09 13:20:00',
        'batas_bayar' => '2026-12-09 15:20:00',
        'total' => 121000,
        'metode' => request('metode') === 'transfer' ? 'transfer' : 'qris',
        'status_bayar' => $keadaan,
        'alasan_tolak' => $keadaan === 'ditolak' ? 'Nominal di bukti Rp 120.000, kurang Rp 1.000. Mohon transfer kekurangannya lalu unggah dua bukti dalam satu gambar.' : null,
        'url_bukti' => $keadaan === 'menunggu_verifikasi' ? '/images/dummy/banner-ongkir.svg' : null, // DUMMY: route file privat bertanda tangan
        'url_qris' => null, // DUMMY: Storage::url(pengaturan qris) — gambar diunggah owner di Pengaturan
    ];
    $sekarang = $sekarang ?? '2026-12-09 14:05:00'; // DUMMY: now('Asia/Jakarta')
    $sisaDetik = (int) max(0, \Illuminate\Support\Carbon::parse($sekarang)->diffInSeconds(\Illuminate\Support\Carbon::parse($pesanan['batas_bayar']), false));
    $rek = $pengaturan['rekening'];
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

@section('title', 'Pembayaran ' . $pesanan['no_faktur'] . ' — Sumber Hemart')
@section('active_nav', 'pesanan')
@section('header', 'sub')
@section('judul_sub', 'Pembayaran')
@section('kembali', route('pelanggan.pesanan.detail', $pesanan['id']))

@section('content')
    <div class="max-w-xl mx-auto flex flex-col gap-4">
        <h1 class="hidden lg:block font-display text-headline-lg text-primary-dark">Pembayaran</h1>

        {{-- Status + batas waktu --}}
        @if ($keadaan === 'kedaluwarsa')
            <section class="bg-white rounded-md shadow-card p-5 flex flex-col items-center gap-2 text-center">
                <span class="material-symbols-outlined text-[48px] text-danger" aria-hidden="true">timer_off</span>
                <h2 class="font-display text-headline-md text-danger">Batas waktu bayar habis</h2>
                <p class="text-body-md text-on-surface-variant">Pesanan {{ $pesanan['no_faktur'] }} dibatalkan otomatis dan poin yang dipakai sudah dikembalikan. Silakan pesan ulang.</p>
                <a href="{{ route('pelanggan.produk') }}" class="mt-2 px-5 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Belanja Lagi</a>
            </section>
        @else
            <section class="bg-white rounded-md shadow-card p-4 flex flex-col items-center gap-1 text-center">
                <span class="font-mono text-mono-sm text-on-surface-variant">{{ $pesanan['no_faktur'] }}</span>
                <p class="text-body-md text-on-surface-variant">Total yang harus dibayar</p>
                <p class="flex items-center gap-2">
                    <span class="font-display text-display-md-mobile lg:text-display-md text-primary-dark tabular-nums">{{ $rupiah($pesanan['total']) }}</span>
                    <button type="button" class="salin p-1.5 rounded-full text-primary hover:bg-mint" data-salin="{{ $pesanan['total'] }}" aria-label="Salin nominal">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">content_copy</span>
                    </button>
                </p>
                <p class="text-body-sm text-on-surface-variant">Bayar tepat sesuai nominal supaya cepat dicek.</p>
                @if ($keadaan !== 'menunggu_verifikasi')
                    <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-cream px-3 py-1 text-label-md text-primary-dark">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">schedule</span>
                        Sisa waktu <span id="hitung-mundur" class="tabular-nums" data-sisa="{{ $sisaDetik }}">--:--:--</span>
                    </p>
                @endif
            </section>

            @if ($keadaan === 'menunggu_verifikasi')
                <section class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-full bg-cream text-primary-dark flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">hourglass_top</span>
                        </span>
                        <div class="flex flex-col">
                            <h2 class="text-title-md text-primary-dark">Bukti bayar sedang dicek</h2>
                            <p class="text-body-sm text-on-surface-variant">Toko akan memeriksa pembayaranmu. Status pesanan berubah jadi "Pesanan Diterima" setelah disetujui.</p>
                        </div>
                    </div>
                    <img src="{{ $pesanan['url_bukti'] }}" alt="Bukti bayar yang kamu unggah" class="w-full max-h-72 object-contain rounded-md bg-mint">
                    <a href="{{ route('pelanggan.pesanan.detail', $pesanan['id']) }}" class="self-center px-5 py-2.5 rounded border border-outline text-label-lg text-primary-dark hover:bg-mint">Lihat Detail Pesanan</a>
                </section>
            @else
                @if ($keadaan === 'ditolak')
                    <p class="rounded-md bg-danger-container text-on-danger-container px-4 py-3 text-body-md" role="alert">
                        <strong>Bukti bayar ditolak.</strong> {{ $pesanan['alasan_tolak'] }}
                    </p>
                @endif

                {{-- Cara bayar --}}
                <section aria-labelledby="judul-cara" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                    <h2 id="judul-cara" class="text-title-md text-primary-dark">{{ $pesanan['metode'] === 'qris' ? 'Scan QRIS' : 'Transfer ke Rekening Toko' }}</h2>
                    @if ($pesanan['metode'] === 'qris')
                        <div class="self-center w-full max-w-64 aspect-square rounded-md border border-outline-variant bg-mint flex items-center justify-center overflow-hidden">
                            @if ($pesanan['url_qris'])
                                <img src="{{ $pesanan['url_qris'] }}" alt="QRIS {{ $pengaturan['nama_toko'] }}" class="w-full h-full object-contain">
                            @else
                                <span class="flex flex-col items-center gap-2 px-4 text-center">
                                    <span class="material-symbols-outlined text-[96px] text-primary/40" aria-hidden="true">qr_code_2</span>
                                    <span class="text-body-sm text-on-surface-variant">Gambar QRIS toko (diunggah owner di Pengaturan)</span>
                                </span>
                            @endif
                        </div>
                        <ol class="list-decimal pl-5 text-body-md text-on-surface flex flex-col gap-1">
                            <li>Buka aplikasi bank / dompet digital, pilih bayar QRIS.</li>
                            <li>Scan kode di atas (atau simpan screenshot lalu unggah dari galeri di aplikasi).</li>
                            <li>Masukkan nominal <strong>{{ $rupiah($pesanan['total']) }}</strong>, lalu bayar.</li>
                            <li>Screenshot bukti berhasil, unggah di bawah.</li>
                        </ol>
                    @else
                        <dl class="rounded-md bg-mint px-4 py-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-body-md">
                            <dt class="text-on-surface-variant">Bank</dt>
                            <dd class="text-label-lg">{{ $rek['bank'] }}</dd>
                            <dt class="text-on-surface-variant">No. rekening</dt>
                            <dd class="flex items-center gap-1">
                                <span class="font-mono text-label-lg tabular-nums">{{ $rek['no'] }}</span>
                                <button type="button" class="salin p-1 rounded-full text-primary hover:bg-white" data-salin="{{ preg_replace('/\D/', '', $rek['no']) }}" aria-label="Salin nomor rekening">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_copy</span>
                                </button>
                            </dd>
                            <dt class="text-on-surface-variant">Atas nama</dt>
                            <dd class="text-label-lg">{{ $rek['atas_nama'] }}</dd>
                        </dl>
                        <p class="text-body-sm text-on-surface-variant">Pastikan nama penerima di aplikasi bank sama dengan di atas sebelum transfer.</p>
                    @endif
                </section>

                {{-- Unggah bukti --}}
                {{-- TODO backend: action="{{ route('pelanggan.bayar.store', $pesanan['id']) }}" (POST multipart) --}}
                <form id="form-bukti" method="POST" action="#" enctype="multipart/form-data" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
                    @csrf
                    <h2 class="text-title-md text-primary-dark">{{ $keadaan === 'ditolak' ? 'Unggah Ulang Bukti Bayar' : 'Unggah Bukti Bayar' }}</h2>
                    <label for="bukti" class="group flex flex-col items-center justify-center gap-2 rounded-md border-2 border-dashed border-outline px-4 py-6 text-center cursor-pointer hover:border-primary hover:bg-mint transition-colors duration-state-change">
                        <img id="pratinjau-bukti" alt="Pratinjau bukti bayar" class="hidden max-h-56 rounded object-contain">
                        <span id="kosong-bukti" class="flex flex-col items-center gap-1">
                            <span class="material-symbols-outlined text-[40px] text-primary" aria-hidden="true">add_photo_alternate</span>
                            <span class="text-label-lg text-primary-dark">Pilih foto / screenshot</span>
                            <span class="text-body-sm text-on-surface-variant">JPG, PNG, atau WebP · maks. 2 MB</span>
                        </span>
                        <span id="nama-bukti" class="hidden text-body-sm text-on-surface-variant"></span>
                    </label>
                    <input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png,image/webp" required class="sr-only">
                    <p id="pesan-bukti" class="hidden text-body-sm text-danger" role="alert"></p>
                    <button type="submit" id="kirim-bukti" disabled class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">upload</span>
                        Kirim Bukti Bayar
                    </button>
                </form>
            @endif
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);

            // Salin ke clipboard
            document.querySelectorAll('.salin').forEach((b) => b.addEventListener('click', async function () {
                try { await navigator.clipboard.writeText(b.dataset.salin); window.tampilToast('Disalin: ' + b.dataset.salin); }
                catch (e) { window.tampilToast('Gagal menyalin, salin manual ya.'); }
            }));

            // Hitung mundur batas bayar (tampilan; pembatalan otomatis dilakukan server/scheduler)
            const el = $('hitung-mundur');
            if (el) {
                let sisa = Number(el.dataset.sisa);
                const dua = (n) => String(n).padStart(2, '0');
                const tik = () => {
                    el.textContent = dua(Math.floor(sisa / 3600)) + ':' + dua(Math.floor(sisa % 3600 / 60)) + ':' + dua(sisa % 60);
                    if (sisa <= 0) { el.textContent = 'habis'; return; }
                    sisa -= 1;
                    setTimeout(tik, 1000);
                };
                tik();
            }

            // Pratinjau + validasi file (server tetap validasi tipe & ukuran)
            const input = $('bukti');
            if (input) {
                input.addEventListener('change', function () {
                    const f = input.files[0];
                    let pesan = '';
                    if (!f) pesan = '';
                    else if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) pesan = 'File harus gambar JPG, PNG, atau WebP.';
                    else if (f.size > 2 * 1024 * 1024) pesan = 'Ukuran file maksimal 2 MB. Coba screenshot ulang.';
                    $('pesan-bukti').textContent = pesan;
                    $('pesan-bukti').classList.toggle('hidden', !pesan);
                    const ok = f && !pesan;
                    $('kirim-bukti').disabled = !ok;
                    $('pratinjau-bukti').classList.toggle('hidden', !ok);
                    $('kosong-bukti').classList.toggle('hidden', !!ok);
                    $('nama-bukti').classList.toggle('hidden', !ok);
                    if (ok) {
                        $('pratinjau-bukti').src = URL.createObjectURL(f);
                        $('nama-bukti').textContent = f.name + ' · ketuk untuk ganti';
                    }
                });
                $('form-bukti').addEventListener('submit', function (e) {
                    if (this.getAttribute('action') === '#') {
                        e.preventDefault();
                        alert('Tampilan saja: unggah bukti dibuat di MODE BACKEND.');
                        location.href = location.pathname + '?status=menunggu_verifikasi';
                        return;
                    }
                    $('kirim-bukti').disabled = true;
                });
            }
        });
    </script>
@endpush
