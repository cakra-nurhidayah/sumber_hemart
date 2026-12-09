<!DOCTYPE html>
<html lang="id">
{{--
    Struk (E4, E5, E6). Satu view untuk dua kegunaan:
    - Cetak dari kasir: route('kasir.struk', id) (+ ?cetak=1 → dialog print otomatis). Hanya staf.
    - Struk digital pelanggan lewat WhatsApp: backend buat route publik terpisah dengan URL::signedRoute (CLAUDE.md), render view yang sama.
    [Asumsi] kertas 58 mm (merek printer belum diketahui, Hal terbuka #9). Ganti ke 80 mm cukup ubah $lebarKertas.
--}}
@php
    // DUMMY: nanti diganti dari controller (Penjualan::with('detail', 'pembayaran', 'pelanggan', 'kasir')->findOrFail($id))
    $toko = $toko ?? ['nama' => 'Sumber Hemart', 'alamat' => 'Jl. Otto Iskandardinata, Subang', 'no_hp' => '0812-2000-1234'];
    $penjualan = $penjualan ?? [
        'id' => (int) request()->route('id'),
        'no_faktur' => 'SH-20261209-0053',
        'kanal' => 'kasir',
        'created_at' => '2026-12-09 14:32:10',
        'kasir_nama' => 'Rina Nuraeni',
        'pelanggan' => ['nama' => 'Siti Aminah', 'no_hp' => '0812-3456-7890', 'saldo_poin' => 16],
        'detail' => [
            ['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'harga' => 18500, 'subtotal' => 37000],
            ['nama_barang' => 'Mi Instan Goreng 85 g', 'nama_satuan' => 'Renceng isi 10', 'jumlah' => 1, 'harga' => 33000, 'subtotal' => 33000],
            ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'harga' => 17500, 'subtotal' => 17500],
            ['nama_barang' => 'Teh Botol Sosro 350 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 3, 'harga' => 5000, 'subtotal' => 15000],
        ],
        'subtotal' => 102500,
        'ongkir' => 0,
        'potongan_poin' => 8000,
        'poin_dipakai' => 8,
        'total' => 94500,
        'pembayaran' => ['metode' => 'tunai', 'jumlah' => 94500, 'uang_diterima' => 100000],
        'status' => 'selesai',
    ];

    $lebarKertas = '58mm';
    $digital = request()->boolean('digital'); // DUMMY: backend tentukan dari route publik bertanda tangan
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $waktu = \Illuminate\Support\Carbon::parse($penjualan['created_at']);
    $waktuTeks = $waktu->day . ' ' . $namaBulan[$waktu->month - 1] . ' ' . $waktu->year . ' ' . $waktu->format('H.i');
    $labelMetode = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'cod' => 'COD'];
    $bayar = $penjualan['pembayaran'];
    $kembalian = $bayar['metode'] === 'tunai' && $bayar['uang_diterima'] ? $bayar['uang_diterima'] - $penjualan['total'] : null;
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Struk digital publik: jangan diindeks mesin pencari --}}
    <meta name="robots" content="noindex, nofollow">
    <title>Struk {{ $penjualan['no_faktur'] }} — {{ $toko['nama'] }}</title>
    @include('layouts.partials.aset-head')
    <style>
        @page { size: {{ $lebarKertas }} auto; margin: 0; }
        @media print {
            html, body { background: #fff !important; }
            .kertas { width: {{ $lebarKertas }} !important; max-width: none !important; box-shadow: none !important; border-radius: 0 !important; margin: 0 !important; padding: 3mm !important; }
        }
    </style>
</head>
<body class="bg-mint text-on-surface font-body antialiased print:bg-white">
    <main class="min-h-dvh flex flex-col items-center gap-4 px-4 py-6 print:p-0 print:block">
        {{-- Tombol (tidak ikut tercetak) --}}
        <div class="w-full max-w-sm flex flex-wrap items-center justify-between gap-2 print:hidden">
            @unless ($digital)
                <a href="{{ route('kasir.pos') }}" class="inline-flex items-center gap-1 text-label-lg text-primary hover:underline">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
                    Kembali ke Kasir
                </a>
            @else
                <span class="text-label-lg text-primary-dark">Struk Digital</span>
            @endunless
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1 px-4 py-2 rounded bg-primary text-white text-label-lg hover:bg-primary-dark transition-colors duration-state-change">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
                {{ $digital ? 'Simpan / Cetak' : 'Cetak' }}
            </button>
        </div>

        {{-- Kertas struk: font mono supaya kolom angka rata --}}
        <article class="kertas w-full max-w-sm bg-white rounded-md shadow-card px-5 py-6 font-mono text-[12px] leading-[1.45] text-on-surface">
            <header class="text-center flex flex-col gap-0.5 pb-2">
                <h1 class="font-display text-[16px] font-bold tracking-wide">{{ strtoupper($toko['nama']) }}</h1>
                <p>{{ $toko['alamat'] }}</p>
                <p>WA {{ $toko['no_hp'] }}</p>
            </header>

            <div class="border-t border-dashed border-on-surface/60 py-2 flex flex-col">
                <p class="flex justify-between gap-2"><span>No</span><span>{{ $penjualan['no_faktur'] }}</span></p>
                <p class="flex justify-between gap-2"><span>Waktu</span><span>{{ $waktuTeks }}</span></p>
                <p class="flex justify-between gap-2"><span>Kasir</span><span>{{ $penjualan['kasir_nama'] }}</span></p>
                @if ($penjualan['pelanggan'])
                    <p class="flex justify-between gap-2"><span>Member</span><span class="text-right">{{ $penjualan['pelanggan']['nama'] }}</span></p>
                @endif
            </div>

            {{-- Item: nama + ukuran di baris sendiri (E4), lalu satuan, jumlah × harga, subtotal --}}
            <ul class="border-t border-dashed border-on-surface/60 py-2 flex flex-col gap-1.5">
                @foreach ($penjualan['detail'] as $d)
                    <li>
                        <p class="font-semibold">{{ $d['nama_barang'] }}</p>
                        <p class="flex justify-between gap-2">
                            <span>{{ $d['jumlah'] }} {{ $d['nama_satuan'] }} x {{ $angka($d['harga']) }}</span>
                            <span class="tabular-nums">{{ $angka($d['subtotal']) }}</span>
                        </p>
                    </li>
                @endforeach
            </ul>

            <div class="border-t border-dashed border-on-surface/60 py-2 flex flex-col">
                <p class="flex justify-between"><span>Subtotal</span><span class="tabular-nums">{{ $angka($penjualan['subtotal']) }}</span></p>
                @if ($penjualan['ongkir'] > 0)
                    <p class="flex justify-between"><span>Ongkir</span><span class="tabular-nums">{{ $angka($penjualan['ongkir']) }}</span></p>
                @endif
                @if ($penjualan['potongan_poin'] > 0)
                    <p class="flex justify-between"><span>Potongan poin ({{ $penjualan['poin_dipakai'] }})</span><span class="tabular-nums">-{{ $angka($penjualan['potongan_poin']) }}</span></p>
                @endif
                <p class="flex justify-between text-[14px] font-bold pt-1"><span>TOTAL</span><span class="tabular-nums">{{ $angka($penjualan['total']) }}</span></p>
                <p class="flex justify-between"><span>{{ $labelMetode[$bayar['metode']] ?? $bayar['metode'] }}</span><span class="tabular-nums">{{ $angka($bayar['uang_diterima'] ?? $bayar['jumlah']) }}</span></p>
                @if ($kembalian !== null)
                    <p class="flex justify-between"><span>Kembali</span><span class="tabular-nums">{{ $angka($kembalian) }}</span></p>
                @endif
            </div>

            @if ($penjualan['pelanggan'])
                <p class="border-t border-dashed border-on-surface/60 pt-2 text-center">Sisa poin: {{ $penjualan['pelanggan']['saldo_poin'] }}<br>Tukar minyak jelantah jadi poin!</p>
            @endif

            @if ($penjualan['status'] === 'dibatalkan')
                <p class="mt-2 border-2 border-on-surface text-center font-bold py-1">DIBATALKAN</p>
            @endif

            <footer class="border-t border-dashed border-on-surface/60 mt-2 pt-2 text-center">
                <p>Terima kasih sudah berbelanja</p>
            </footer>
        </article>

        @if ($digital)
            <p class="max-w-sm text-center text-body-sm text-on-surface-variant print:hidden">Struk ini dikirim lewat WhatsApp oleh {{ $toko['nama'] }}. Tautan hanya berlaku untuk transaksi ini.</p>
        @endif
    </main>

    @if (request()->boolean('cetak') && !$digital)
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
