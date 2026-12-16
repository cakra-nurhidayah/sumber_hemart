@extends('layouts.pelanggan')

{{--
    Pesanan Saya (F6): hanya pesanan milik pelanggan login (where pelanggan_id = auth()->id()).
    Tab ?tab=berjalan (default) | riwayat (selesai + dibatalkan). Kartu → detail pesanan.
--}}

@php
    $label = include resource_path('views/pelanggan/partials/label-status.php');
    // Dari PesananController@index: $pesanan (tab ini, milik pelanggan login), $hitung, $paginator (10 per halaman)
    $tabAktif = request('tab') === 'riwayat' ? 'riwayat' : 'berjalan';

    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggal = function (string $t) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($t);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' · ' . $c->format('H.i');
    };
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $kelasTab = fn (bool $aktif): string => 'flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded text-label-lg transition-colors duration-state-change '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark');
@endphp

@section('title', 'Pesanan Saya — Sumber Hemart')
@section('active_nav', 'pesanan')

@section('content')
    <div class="max-w-3xl mx-auto flex flex-col gap-4">
        <h1 class="font-display text-headline-lg text-on-surface">Pesanan Saya</h1>

        <nav aria-label="Jenis pesanan" class="p-1 rounded-md bg-white shadow-card flex gap-1">
            <a href="{{ request()->fullUrlWithQuery(['tab' => null]) }}" @if ($tabAktif === 'berjalan') aria-current="page" @endif class="{{ $kelasTab($tabAktif === 'berjalan') }}">
                Berjalan
                @if ($hitung['berjalan'] > 0)
                    <span class="min-w-5 h-5 px-1 rounded-full inline-flex items-center justify-center text-label-sm tabular-nums {{ $tabAktif === 'berjalan' ? 'bg-white/25' : 'bg-accent text-on-accent' }}">{{ $hitung['berjalan'] }}</span>
                @endif
            </a>
            <a href="{{ request()->fullUrlWithQuery(['tab' => 'riwayat']) }}" @if ($tabAktif === 'riwayat') aria-current="page" @endif class="{{ $kelasTab($tabAktif === 'riwayat') }}">Riwayat</a>
        </nav>

        @if (count($pesanan) === 0)
            <div class="bg-white rounded-md shadow-card px-4 py-12 flex flex-col items-center gap-3 text-center">
                <span class="w-24 h-24 rounded-full bg-cream text-primary-dark flex items-center justify-center"><span class="material-symbols-outlined text-[48px]" aria-hidden="true">receipt_long</span></span>
                <p class="text-title-md text-on-surface">{{ $tabAktif === 'berjalan' ? 'Tidak ada pesanan yang sedang berjalan' : 'Belum ada riwayat pesanan' }}</p>
                <a href="{{ route('pelanggan.produk') }}" class="px-5 py-2.5 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Mulai Belanja</a>
            </div>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($pesanan as $p)
                    @php
                        $perluBayar = $p['status'] === 'menunggu_pembayaran' && in_array($p['pembayaran']['status'], ['menunggu', 'ditolak'], true);
                        $pertama = $p['detail'][0];
                        $lainnya = count($p['detail']) - 1;
                    @endphp
                    <li class="bg-white rounded-md shadow-card overflow-hidden">
                        <a href="{{ route('pelanggan.pesanan.detail', $p['id']) }}" class="block p-4 hover:bg-mint/50 transition-colors duration-state-change">
                            <span class="flex items-start justify-between gap-2">
                                <span class="flex flex-col min-w-0">
                                    <span class="font-mono text-mono-sm text-on-surface-variant">{{ $p['no_faktur'] }}</span>
                                    <span class="text-body-sm text-on-surface-variant">{{ $tanggal($p['created_at']) }} · {{ $p['pengambilan'] === 'antar' ? 'Diantar' : 'Ambil di toko' }}</span>
                                </span>
                                <x-owner.status-badge :variant="$label['badge'][$p['status']]" size="md">{{ $label['nama']($p) }}</x-owner.status-badge>
                            </span>
                            <span class="mt-3 flex items-center gap-3">
                                <span class="w-12 h-12 rounded-md bg-mint text-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ $label['ikon'][$p['status']] }}</span>
                                </span>
                                <span class="flex-1 min-w-0 flex flex-col">
                                    <span class="text-label-lg text-on-surface truncate">{{ $pertama['nama_barang'] }} · {{ $pertama['jumlah'] }} {{ $pertama['nama_satuan'] }}</span>
                                    <span class="text-body-sm text-on-surface-variant">{{ $lainnya > 0 ? '+' . $lainnya . ' barang lainnya' : '1 barang' }}</span>
                                </span>
                                <span class="flex flex-col items-end shrink-0">
                                    <span class="text-body-sm text-on-surface-variant">{{ $label['metode'][$p['pembayaran']['metode']] }}</span>
                                    <span class="text-title-md text-primary-dark tabular-nums">{{ $rupiah($p['total']) }}</span>
                                </span>
                            </span>
                            <span class="mt-3 pt-3 border-t border-outline-variant flex items-center justify-between text-label-lg text-primary">
                                {{ $tabAktif === 'berjalan' ? 'Lacak Pesanan' : 'Lihat Detail' }}
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_right</span>
                            </span>
                        </a>
                        @if ($perluBayar)
                            <div class="px-4 py-2.5 bg-cream flex items-center justify-between gap-2">
                                <span class="text-body-sm text-on-surface">Selesaikan pembayaran sebelum batas waktu.</span>
                                <a href="{{ route('pelanggan.bayar', $p['id']) }}" class="shrink-0 px-3 py-1.5 rounded bg-primary text-white text-label-md hover:bg-primary-dark">Bayar Sekarang</a>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($paginator->hasPages())
                <x-owner.paginasi :paginator="$paginator" satuan="pesanan" />
            @endif
        @endif
    </div>
@endsection
