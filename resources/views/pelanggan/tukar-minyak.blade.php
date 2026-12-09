@extends('layouts.pelanggan')

{{--
    Tukar Minyak (K3) + riwayat poin (J3). Tamu boleh membaca syarat & tarif; saldo dan riwayat hanya untuk yang login.
    Semua angka (tarif per kg, nilai 1 poin, minimal tukar) dari tabel pengaturan.
    Tab riwayat ?riwayat=setoran (default) | poin.
--}}

@php
    $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
    // DUMMY: nanti diganti dari controller
    $pengaturan = $pengaturan ?? $dummy['pengaturan'];
    $pelangganLogin = request()->boolean('tamu') ? null : ($pelanggan ?? $dummy['pelanggan']);

    // DUMMY: setoran_minyak milik pelanggan, terbaru dulu
    $setoran = $setoran ?? [
        ['id' => 313, 'created_at' => '2026-12-09 11:05:00', 'berat_gram' => 3000, 'tarif_per_kg' => 8000, 'nilai' => 24000, 'poin' => 24, 'status' => 'diterima', 'alasan_tolak' => null],
        ['id' => 288, 'created_at' => '2026-11-28 16:40:00', 'berat_gram' => 1500, 'tarif_per_kg' => 8000, 'nilai' => 0, 'poin' => 0, 'status' => 'ditolak', 'alasan_tolak' => 'Belum disaring, masih ada endapan'],
        ['id' => 251, 'created_at' => '2026-11-20 09:15:00', 'berat_gram' => 2000, 'tarif_per_kg' => 8000, 'nilai' => 16000, 'poin' => 16, 'status' => 'diterima', 'alasan_tolak' => null],
    ];
    // DUMMY: mutasi_poin milik pelanggan, terbaru dulu (poin bertanda, saldo_akhir)
    $mutasi = $mutasi ?? [
        ['created_at' => '2026-12-09 11:05:00', 'jenis' => 'dapat', 'poin' => 24, 'saldo_akhir' => 24, 'catatan' => 'Setoran minyak 3 kg'],
        ['created_at' => '2026-12-09 10:58:00', 'jenis' => 'pakai', 'poin' => -8, 'saldo_akhir' => 0, 'catatan' => 'Potongan pesanan SH-20261209-0050'],
        ['created_at' => '2026-12-02 15:20:00', 'jenis' => 'tarik', 'poin' => -8, 'saldo_akhir' => 8, 'catatan' => 'Tukar tunai Rp 8.000 di kasir'],
        ['created_at' => '2026-11-20 09:15:00', 'jenis' => 'dapat', 'poin' => 16, 'saldo_akhir' => 16, 'catatan' => 'Setoran minyak 2 kg'],
    ];

    $tabRiwayat = request('riwayat') === 'poin' ? 'poin' : 'setoran';
    $poinPerKg = intdiv($pengaturan['tarif_minyak_per_kg'], $pengaturan['nilai_poin_rupiah']);
    $namaJenis = ['dapat' => 'Dapat poin', 'pakai' => 'Potongan belanja', 'tarik' => 'Tukar tunai', 'kembali' => 'Poin dikembalikan', 'penyesuaian' => 'Penyesuaian toko'];
    $ikonJenis = ['dapat' => 'water_drop', 'pakai' => 'shopping_bag', 'tarik' => 'payments', 'kembali' => 'undo', 'penyesuaian' => 'tune'];

    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $tanggal = function (string $t) use ($namaBulan): string {
        $c = \Illuminate\Support\Carbon::parse($t);
        return $c->day . ' ' . $namaBulan[$c->month - 1] . ' ' . $c->year;
    };
    $kg = fn (int $gram): string => rtrim(rtrim(number_format($gram / 1000, 2, ',', '.'), '0'), ',') . ' kg';
    $rupiah = fn (int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
    $kelasTab = fn (bool $aktif): string => 'flex-1 inline-flex items-center justify-center px-3 py-2 rounded text-label-lg transition-colors duration-state-change '
        . ($aktif ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary-dark');
@endphp

@section('title', 'Tukar Minyak Jelantah — Sumber Hemart')
@section('active_nav', 'tukar-minyak')

@section('content')
    <div class="max-w-3xl mx-auto flex flex-col gap-4">
        <h1 class="font-display text-headline-lg text-primary-dark">Tukar Minyak Jelantah</h1>

        {{-- ===== Saldo / ajakan masuk ===== --}}
        @if ($pelangganLogin)
            <section aria-label="Saldo poin" class="rounded-md bg-primary text-white p-5 shadow-card flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-col">
                    <span class="text-label-md text-white/80">Saldo poinmu</span>
                    <span class="font-display text-display-md tabular-nums">{{ $pelangganLogin['saldo_poin'] }} <span class="text-headline-md">poin</span></span>
                    <span class="text-body-sm text-white/80">Senilai {{ $rupiah($pelangganLogin['saldo_poin'] * $pengaturan['nilai_poin_rupiah']) }}</span>
                </div>
                <div class="rounded-md bg-white/15 px-4 py-3 flex flex-col gap-0.5 text-body-sm">
                    <span class="text-label-md">Saat setor, sebutkan nomor HP:</span>
                    <span class="font-display text-headline-md tabular-nums">{{ $pelangganLogin['no_hp'] }}</span>
                </div>
            </section>
        @else
            <section class="rounded-md bg-cream p-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-body-md text-on-surface">Masuk atau daftar dulu supaya poin dari setoranmu tercatat.</p>
                <div class="flex gap-2">
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark">Masuk</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded border border-outline bg-white text-label-lg text-primary-dark hover:bg-mint">Daftar</a>
                </div>
            </section>
        @endif

        {{-- ===== Tarif ===== --}}
        <section aria-label="Tarif" class="grid grid-cols-3 gap-2">
            <div class="bg-white rounded-md shadow-card px-3 py-3 flex flex-col items-center text-center gap-0.5">
                <span class="text-body-sm text-on-surface-variant">Tarif minyak</span>
                <span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $rupiah($pengaturan['tarif_minyak_per_kg']) }}</span>
                <span class="text-body-sm text-on-surface-variant">per kg</span>
            </div>
            <div class="bg-white rounded-md shadow-card px-3 py-3 flex flex-col items-center text-center gap-0.5">
                <span class="text-body-sm text-on-surface-variant">1 kg minyak</span>
                <span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $poinPerKg }} poin</span>
                <span class="text-body-sm text-on-surface-variant">1 poin = {{ $rupiah($pengaturan['nilai_poin_rupiah']) }}</span>
            </div>
            <div class="bg-white rounded-md shadow-card px-3 py-3 flex flex-col items-center text-center gap-0.5">
                <span class="text-body-sm text-on-surface-variant">Minimal tukar</span>
                <span class="font-display text-headline-md text-primary-dark tabular-nums">{{ $pengaturan['minimal_tukar_poin'] }} poin</span>
                <span class="text-body-sm text-on-surface-variant">sekali tukar</span>
            </div>
        </section>

        {{-- ===== Cara ===== --}}
        <section aria-labelledby="judul-cara" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-4">
            <h2 id="judul-cara" class="text-title-md text-primary-dark">Cara Setor</h2>
            <ol class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach ([
                    ['filter_alt', 'Saring dulu', 'Minyak wajib disaring: tanpa sisa makanan, endapan, atau air.'],
                    ['propane_tank', 'Bawa ke toko', 'Pakai botol / jeriken tertutup. Sebutkan nomor HP-mu ke kasir.'],
                    ['scale', 'Ditimbang', 'Kasir menimbang dan memeriksa. Poin langsung masuk ke akunmu.'],
                ] as $i => [$ikon, $judul, $teks])
                    <li class="flex sm:flex-col items-start gap-3 rounded-md bg-mint p-3">
                        <span class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center shrink-0 relative">
                            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $ikon }}</span>
                            <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-accent text-on-accent text-label-sm flex items-center justify-center">{{ $i + 1 }}</span>
                        </span>
                        <span class="flex flex-col">
                            <span class="text-label-lg text-on-surface">{{ $judul }}</span>
                            <span class="text-body-sm text-on-surface-variant">{{ $teks }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
            <p class="rounded-md bg-danger-container text-on-danger-container px-3 py-2 text-body-sm">
                <strong>Minyak yang belum disaring akan ditolak</strong> dan tidak mendapat poin. Alasan penolakan bisa kamu lihat di riwayat.
            </p>
        </section>

        {{-- ===== Pakai poin ===== --}}
        <section aria-labelledby="judul-pakai" class="bg-white rounded-md shadow-card p-4 flex flex-col gap-3">
            <h2 id="judul-pakai" class="text-title-md text-primary-dark">Pakai Poinmu</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-[24px] text-primary" aria-hidden="true">shopping_bag</span>
                    <p class="text-body-md"><strong>Potongan belanja</strong> saat checkout online atau di kasir toko.</p>
                </div>
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-[24px] text-primary" aria-hidden="true">payments</span>
                    <p class="text-body-md"><strong>Uang tunai</strong> di kasir toko, minimal {{ $pengaturan['minimal_tukar_poin'] }} poin.</p>
                </div>
            </div>
        </section>

        {{-- ===== Riwayat (J3) ===== --}}
        @if ($pelangganLogin)
            <section aria-labelledby="judul-riwayat" class="flex flex-col gap-3">
                <h2 id="judul-riwayat" class="font-display text-headline-md text-primary-dark">Riwayat</h2>
                <nav aria-label="Jenis riwayat" class="p-1 rounded-md bg-white shadow-card flex gap-1">
                    <a href="{{ request()->fullUrlWithQuery(['riwayat' => null]) }}" @if ($tabRiwayat === 'setoran') aria-current="page" @endif class="{{ $kelasTab($tabRiwayat === 'setoran') }}">Setoran Minyak</a>
                    <a href="{{ request()->fullUrlWithQuery(['riwayat' => 'poin']) }}" @if ($tabRiwayat === 'poin') aria-current="page" @endif class="{{ $kelasTab($tabRiwayat === 'poin') }}">Mutasi Poin</a>
                </nav>

                @if ($tabRiwayat === 'setoran')
                    @if (count($setoran) === 0)
                        <p class="bg-white rounded-md shadow-card px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada setoran. Yuk kumpulkan minyak jelantahmu!</p>
                    @else
                        <ul class="bg-white rounded-md shadow-card divide-y divide-outline-variant">
                            @foreach ($setoran as $s)
                                <li class="px-4 py-3 flex items-start gap-3">
                                    <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 {{ $s['status'] === 'diterima' ? 'bg-mint text-primary' : 'bg-danger-container text-danger' }}">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $s['status'] === 'diterima' ? 'water_drop' : 'block' }}</span>
                                    </span>
                                    <span class="flex-1 min-w-0 flex flex-col">
                                        <span class="text-label-lg text-on-surface">{{ $kg($s['berat_gram']) }} · {{ $s['status'] === 'diterima' ? 'Diterima' : 'Ditolak' }}</span>
                                        <span class="text-body-sm text-on-surface-variant">{{ $tanggal($s['created_at']) }}{{ $s['status'] === 'diterima' ? ' · ' . $rupiah($s['tarif_per_kg']) . '/kg = ' . $rupiah($s['nilai']) : '' }}</span>
                                        @if ($s['status'] === 'ditolak')
                                            <span class="text-body-sm text-danger">Alasan: {{ $s['alasan_tolak'] }}</span>
                                        @endif
                                    </span>
                                    <span class="text-label-lg tabular-nums shrink-0 {{ $s['poin'] > 0 ? 'text-primary-dark' : 'text-on-surface-variant' }}">+{{ $s['poin'] }} poin</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    @if (count($mutasi) === 0)
                        <p class="bg-white rounded-md shadow-card px-4 py-8 text-center text-body-md text-on-surface-variant">Belum ada mutasi poin.</p>
                    @else
                        <ul class="bg-white rounded-md shadow-card divide-y divide-outline-variant">
                            @foreach ($mutasi as $m)
                                <li class="px-4 py-3 flex items-start gap-3">
                                    <span class="w-9 h-9 rounded-full bg-mint text-primary flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $ikonJenis[$m['jenis']] }}</span>
                                    </span>
                                    <span class="flex-1 min-w-0 flex flex-col">
                                        <span class="text-label-lg text-on-surface">{{ $namaJenis[$m['jenis']] }}</span>
                                        <span class="text-body-sm text-on-surface-variant">{{ $tanggal($m['created_at']) }} · {{ $m['catatan'] }}</span>
                                    </span>
                                    <span class="flex flex-col items-end shrink-0">
                                        <span class="text-label-lg tabular-nums {{ $m['poin'] > 0 ? 'text-primary-dark' : 'text-danger' }}">{{ $m['poin'] > 0 ? '+' : '−' }}{{ abs($m['poin']) }}</span>
                                        <span class="text-body-sm text-on-surface-variant tabular-nums">saldo {{ $m['saldo_akhir'] }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </section>
        @endif
    </div>
@endsection
