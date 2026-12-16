@extends('layouts.pelanggan')

{{--
    Lacak / detail pesanan pelanggan (F6, I3, F9). Timeline status tanpa peta dan tanpa nama pengantar (keputusan 16 Des 2026).
    Langkah timeline dan namanya ada di partials/label-status.php. Status diubah kasir; pembayaran diverifikasi owner.
    Policy: hanya pemilik pesanan (pelanggan_id = auth()->id()); selain itu 404, jangan 403 (tidak membocorkan bahwa ID ada).
    Batalkan (F9, P2) hanya saat status menunggu_pembayaran / baru [Asumsi, kebijakan mitra belum dijawab, Hal terbuka #4].
--}}

@php
    $label = include resource_path('views/pelanggan/partials/label-status.php');
    // Dari PesananController@show: $pesanan (milik pelanggan login; selain itu 404), $pengaturan, $urlStruk (signed, null kalau belum selesai)
    $p = $pesanan;

    if ($p) {
        $antar = $p['pengambilan'] === 'antar';
        $cod = $p['pembayaran']['metode'] === 'cod';
        $batal = $p['status'] === 'dibatalkan';
        $langkah = $label['langkah']($p);
        // Transfer/QRIS yang sudah lunas tidak bisa dibatalkan sendiri (pengembalian uang lewat toko)
        $bisaBatal = in_array($p['status'], ['menunggu_pembayaran', 'baru'], true) && !(!$cod && $p['pembayaran']['status'] === 'lunas');
        $perluBayar = $p['status'] === 'menunggu_pembayaran' && in_array($p['pembayaran']['status'], ['menunggu', 'ditolak'], true);
        $pesanStatus = [
            'menunggu_pembayaran' => $p['pembayaran']['status'] === 'menunggu_verifikasi' ? 'Bukti bayarmu sedang dicek toko.' : 'Selesaikan pembayaran lalu unggah buktinya.',
            'baru' => 'Pesananmu sudah masuk dan akan segera dikemas.',
            'disiapkan' => 'Toko sedang mengemas barang pesananmu.',
            'diantar' => 'Pesananmu sedang dalam perjalanan. Pastikan nomor HP-mu aktif.',
            'siap_diambil' => 'Pesanan sudah dikemas. Silakan ambil di toko sebelum pukul ' . str_replace(':', '.', $pengaturan['jam_tutup']) . '.',
            'selesai' => 'Terima kasih sudah belanja di ' . $pengaturan['nama_toko'] . '!',
            'dibatalkan' => 'Pesanan dibatalkan' . ($p['alasan_batal'] ? ': ' . $p['alasan_batal'] : '') . '.',
        ][$p['status']];
        $teksBayar = match ($p['pembayaran']['status']) {
            'lunas' => 'Lunas',
            'menunggu_verifikasi' => 'Bukti sedang dicek',
            'ditolak' => 'Bukti ditolak, unggah ulang',
            default => $cod ? ($antar ? 'Bayar ke pengantar saat barang sampai' : 'Bayar di kasir saat mengambil') : 'Belum dibayar',
        };
    }

    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggal = function (string $t) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($t);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->format('Y, H.i');
    };
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $linkWa = $pengaturan['wa_toko'] ? 'https://wa.me/62' . ltrim(preg_replace('/\D/', '', $pengaturan['wa_toko']), '0') . '?text=' . rawurlencode('Halo Sumber Hemart, saya mau tanya pesanan ' . ($p['no_faktur'] ?? '')) : null;
@endphp

@section('title', ($p ? 'Pesanan ' . $p['no_faktur'] : 'Pesanan tidak ditemukan') . ' — Sumber Hemart')
@section('active_nav', 'pesanan')
@section('header', 'sub')
@section('judul_sub', 'Lacak Pesanan')
@section('kembali', route('pelanggan.pesanan'))

@section('content')
    @if (!$p)
        <div class="bg-white rounded-md shadow-card px-4 py-12 flex flex-col items-center gap-3 text-center">
            <span class="material-symbols-outlined text-[48px] text-on-surface-variant/50" aria-hidden="true">receipt_long</span>
            <p class="text-body-md text-on-surface-variant">Pesanan tidak ditemukan.</p>
            <a href="{{ route('pelanggan.pesanan') }}" class="px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Pesanan Saya</a>
        </div>
    @else
        <div class="max-w-5xl mx-auto flex flex-col gap-4 lg:gap-6">
            <div class="hidden lg:flex flex-col gap-1">
                <a href="{{ route('pelanggan.pesanan') }}" class="inline-flex items-center gap-1 text-label-lg text-primary hover:underline self-start">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span> Pesanan Saya
                </a>
                <h1 class="font-display text-headline-lg text-on-surface">Lacak Pesanan</h1>
            </div>

            {{-- Nomor + total --}}
            <section aria-label="Ringkasan pesanan" class="bg-white rounded-md shadow-card p-4 flex flex-wrap items-center gap-3">
                <span class="w-12 h-12 rounded-md bg-mint text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[28px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">package_2</span>
                </span>
                <span class="flex-1 min-w-fit flex flex-col">
                    <span class="text-body-sm text-on-surface-variant">No. Pesanan</span>
                    <span class="font-mono text-label-lg text-on-surface whitespace-nowrap">{{ $p['no_faktur'] }}</span>
                </span>
                <span class="ml-auto flex flex-col items-end shrink-0">
                    <span class="text-body-sm text-on-surface-variant">Total Pembayaran</span>
                    <span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</span>
                </span>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-4 lg:gap-6 items-start">
            {{-- Timeline (I3) --}}
            <section aria-labelledby="judul-status" class="bg-white rounded-md shadow-card p-4 lg:p-6 flex flex-col gap-5 lg:sticky lg:top-26">
                <div class="flex items-start gap-3 rounded-md px-4 py-3 {{ $batal ? 'bg-danger-container text-on-danger-container' : ($p['status'] === 'menunggu_pembayaran' ? 'bg-cream text-on-surface' : 'bg-mint text-on-surface') }}">
                    <span class="material-symbols-outlined text-[26px] shrink-0 {{ $batal ? 'text-danger' : 'text-primary-dark' }}" aria-hidden="true">{{ $label['ikon'][$p['status']] }}</span>
                    <div class="flex flex-col gap-0.5">
                        <h2 id="judul-status" class="text-title-md {{ $batal ? '' : 'text-primary-dark' }}">{{ $label['nama']($p) }}</h2>
                        <p class="text-body-md">{{ $pesanStatus }}{{ $batal && $p['potongan_poin'] > 0 ? ' Poin yang dipakai sudah dikembalikan.' : '' }}</p>
                    </div>
                </div>

                <ol class="flex flex-col" aria-label="Riwayat status">
                    @foreach ($langkah as $l)
                        @php
                            $k = $l['keadaan'];
                            $bulat = [
                                'selesai' => 'bg-primary text-white',
                                'kini' => 'bg-white text-primary-dark border-2 border-accent ring-4 ring-cream',
                                'batal' => 'bg-danger text-white',
                                'nanti' => 'bg-white text-on-surface-variant border-2 border-outline-variant',
                            ][$k];
                        @endphp
                        <li class="relative flex gap-4 pb-6 last:pb-0" @if ($k === 'kini') aria-current="step" @endif>
                            @unless ($loop->last)
                                <span class="absolute left-4 top-8 bottom-0 w-0.5 -translate-x-1/2 {{ $k === 'selesai' && $langkah[$loop->index + 1]['keadaan'] !== 'nanti' ? 'bg-primary' : 'bg-outline-variant' }}" aria-hidden="true"></span>
                            @endunless
                            <span class="relative w-8 h-8 rounded-full flex items-center justify-center shrink-0 {{ $bulat }}">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $k === 'selesai' ? 'check' : $l['ikon'] }}</span>
                            </span>
                            <span class="flex-1 min-w-0 pt-1 flex flex-col gap-0.5">
                                <span class="text-title-md {{ $k === 'nanti' ? 'text-on-surface-variant font-normal' : ($k === 'batal' ? 'text-danger' : 'text-on-surface') }}">{{ $l['nama'] }}</span>
                                @if ($l['waktu'])
                                    <span class="text-body-sm text-on-surface-variant tabular-nums">{{ $tanggal($l['waktu']) }}</span>
                                @endif
                                @if ($k !== 'nanti')
                                    <span class="text-body-sm text-on-surface-variant">{{ $l['ket'] }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>

                @if ($perluBayar)
                    <a href="{{ route('pelanggan.bayar', $p['id']) }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
                        {{ $p['pembayaran']['status'] === 'ditolak' ? 'Unggah Ulang Bukti Bayar' : 'Bayar Sekarang' }}
                    </a>
                @endif
                @unless ($batal || $p['status'] === 'selesai')
                    <p class="inline-flex items-center gap-2 text-body-sm text-on-surface-variant">
                        <span class="w-2 h-2 rounded-full bg-primary animate-pulse" aria-hidden="true"></span>Status diperbarui otomatis
                    </p>
                @endunless
            </section>

            <div class="min-w-0 flex flex-col gap-4">
            {{-- Barang --}}
            <section aria-labelledby="judul-barang" class="bg-white rounded-md shadow-card">
                <h2 id="judul-barang" class="px-4 pt-4 pb-2 text-title-md text-on-surface">Barang ({{ count($p['detail']) }})</h2>
                <ul class="divide-y divide-outline-variant">
                    @foreach ($p['detail'] as $d)
                        <li class="px-4 py-3 flex items-center justify-between gap-3">
                            <span class="min-w-0 flex flex-col">
                                <span class="text-label-lg text-on-surface">{{ $d['nama_barang'] }}</span>
                                <span class="text-body-sm text-on-surface-variant">{{ $d['jumlah'] }} {{ $d['nama_satuan'] }} × {{ $rupiah($d['harga']) }}</span>
                            </span>
                            <span class="text-label-lg text-on-surface tabular-nums shrink-0">{{ $rupiah($d['subtotal']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                {{-- Pengiriman --}}
                <section aria-labelledby="judul-kirim" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-2 text-body-md">
                    <h2 id="judul-kirim" class="text-title-md text-on-surface">{{ $antar ? 'Pengantaran' : 'Ambil di Toko' }}</h2>
                    @if ($antar)
                        <p class="text-label-lg">{{ $p['nama_penerima'] }} · <span class="tabular-nums font-normal">{{ $p['no_hp_penerima'] }}</span></p>
                        <p class="text-on-surface-variant">{{ $p['alamat_antar'] }}</p>
                        <p class="text-body-sm text-on-surface-variant">{{ number_format($p['jarak_km'], 1, ',', '.') }} km dari toko</p>
                    @else
                        <p class="text-on-surface-variant">{{ implode(', ', array_filter([$pengaturan['nama_toko'], $pengaturan['alamat_toko']])) }}</p>
                    @endif
                    @if ($p['catatan'])
                        <p class="rounded-md bg-cream px-3 py-2 text-body-sm"><strong>Catatan:</strong> {{ $p['catatan'] }}</p>
                    @endif
                </section>

                {{-- Pembayaran --}}
                <section aria-labelledby="judul-bayar" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-1.5 text-body-md">
                    <h2 id="judul-bayar" class="text-title-md text-on-surface pb-1">Pembayaran</h2>
                    <p class="flex justify-between"><span class="text-on-surface-variant">Subtotal</span><span class="tabular-nums">{{ $rupiah($p['subtotal']) }}</span></p>
                    @if ($antar)
                        <p class="flex justify-between"><span class="text-on-surface-variant">Ongkir</span><span class="tabular-nums">{{ $rupiah($p['ongkir']) }}</span></p>
                    @endif
                    @if ($p['potongan_poin'] > 0)
                        <p class="flex justify-between"><span class="text-on-surface-variant">Potongan poin</span><span class="tabular-nums text-primary-dark">−{{ $rupiah($p['potongan_poin']) }}</span></p>
                    @endif
                    <p class="flex justify-between border-t border-outline-variant pt-1.5"><span class="text-label-lg text-primary-dark">Total</span><span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</span></p>
                    <p class="pt-1 flex flex-wrap items-center gap-1.5">
                        <x-owner.status-badge variant="mint" size="md">{{ $label['metode'][$p['pembayaran']['metode']] }}</x-owner.status-badge>
                        <x-owner.status-badge :variant="$p['pembayaran']['status'] === 'lunas' ? 'primary' : 'cream'" size="md">{{ $teksBayar }}</x-owner.status-badge>
                    </p>
                </section>
            </div>

            {{-- Aksi --}}
            <div class="flex flex-wrap items-center gap-2">
                @if ($p['status'] === 'selesai')
                    <a href="{{ $urlStruk }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded border border-outline bg-white text-label-lg text-primary-dark hover:bg-mint">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">receipt</span> Lihat Struk
                    </a>
                    <form method="POST" action="{{ route('pelanggan.pesanan.ulang', $p['id']) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">replay</span> Pesan Lagi
                        </button>
                    </form>
                @endif
                @if ($linkWa)
                    <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded border border-outline bg-white text-label-lg text-primary-dark hover:bg-mint">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chat</span> Tanya Toko
                    </a>
                @endif
                @if ($bisaBatal)
                    <button type="button" id="tombol-batal" class="ml-auto py-3 -my-3 text-label-lg text-danger hover:underline">Batalkan Pesanan</button>
                @endif
            </div>
            </div>
            </div>
        </div>

        @if ($bisaBatal)
            <div id="modal-batal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="judul-batal">
                <form id="form-batal" method="POST" action="{{ route('pelanggan.pesanan.batal', $p['id']) }}" class="w-full sm:max-w-md bg-white rounded-t-lg sm:rounded-md p-5 shadow-header flex flex-col gap-4">
                    @csrf
                    @method('PATCH')
                    <h2 id="judul-batal" class="font-display text-headline-md text-danger">Batalkan Pesanan?</h2>
                    <p class="text-body-md">{{ $p['no_faktur'] }} · {{ $rupiah($p['total']) }}.{{ $p['potongan_poin'] > 0 ? ' Poin yang dipakai akan dikembalikan.' : '' }}</p>
                    @if ($p['pembayaran']['status'] === 'menunggu_verifikasi')
                        <p class="rounded-md bg-cream px-3 py-2 text-body-sm">Kamu sudah mengunggah bukti bayar. Pengembalian uang diurus toko lewat WhatsApp.</p>
                    @endif
                    <fieldset class="flex flex-col gap-2">
                        <legend class="text-label-md text-primary-dark mb-1">Alasan <span class="text-danger">*</span></legend>
                        @foreach (['Ingin mengubah pesanan', 'Salah pilih alamat / cara terima', 'Tidak jadi beli', 'Lainnya'] as $a)
                            <label class="flex items-center gap-2 text-body-md cursor-pointer">
                                <input type="radio" name="alasan_batal" value="{{ $a }}" required class="accent-primary"> {{ $a }}
                            </label>
                        @endforeach
                    </fieldset>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" data-tutup-modal class="px-3 py-2.5 rounded border border-outline text-label-lg hover:bg-mint">Kembali</button>
                        <button type="submit" class="px-3 py-2.5 rounded bg-danger text-white text-label-lg hover:opacity-90">Ya, Batalkan</button>
                    </div>
                </form>
            </div>
        @endif
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            // Polling status tiap 30 detik selama pesanan belum final; muat ulang kalau status/pembayaran berubah
            @if ($p && !in_array($p['status'], ['selesai', 'dibatalkan'], true))
                const awal = @json(['status' => $p['status'], 'status_bayar' => $p['pembayaran']['status']]);
                setInterval(() => {
                    const m = document.getElementById('modal-batal');
                    if (document.hidden || (m && !m.classList.contains('hidden'))) return; // jangan muat ulang saat modal batal terbuka
                    fetch(@json(route('pelanggan.pesanan.status', $p['id'])), { headers: { Accept: 'application/json' } })
                        .then((r) => r.ok ? r.json() : null)
                        .then((d) => { if (d && (d.status !== awal.status || d.status_bayar !== awal.status_bayar)) location.reload(); })
                        .catch(() => {});
                }, 30000);
            @endif
            const modal = $('modal-batal');
            if (!modal) return;
            const tutup = () => { modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); $('tombol-batal').focus(); };
            $('tombol-batal').addEventListener('click', () => { modal.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); modal.querySelector('input').focus(); });
            modal.querySelector('[data-tutup-modal]').addEventListener('click', tutup);
            modal.addEventListener('click', (e) => { if (e.target === modal) tutup(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) tutup(); });
        });
    </script>
@endpush
