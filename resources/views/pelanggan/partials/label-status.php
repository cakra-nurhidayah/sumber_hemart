<?php

/*
 * Label status pesanan untuk pelanggan, dipakai Pesanan Saya + Lacak Pesanan (keputusan 16 Des 2026).
 * Pakai: $label = include resource_path('views/pelanggan/partials/label-status.php');
 *   $label['nama']($pesanan)    → nama status sekarang
 *   $label['langkah']($pesanan) → baris timeline: nama, ket, ikon, waktu, keadaan (selesai | kini | nanti | batal)
 * $pesanan = array dari App\Support\FormatPesanan::data().
 *
 * Langkah: Pesanan Diterima → Pembayaran Berhasil → Pesanan Dikemas → Pesanan Diantar → Pesanan Telah Sampai.
 * COD dibayar saat barang sampai, jadi tanpa langkah Pembayaran Berhasil. Ambil di toko: Siap Diambil → Sudah Diambil.
 * Nama pengantar dan peta sengaja tidak ditampilkan ke pelanggan.
 */

$bayarDulu = fn (array $p): bool => in_array($p['pembayaran']['metode'], ['qris', 'transfer'], true);

$nama = function (array $p) use ($bayarDulu): string {
    $antar = $p['pengambilan'] === 'antar';

    return match ($p['status']) {
        'menunggu_pembayaran' => $p['pembayaran']['status'] === 'menunggu_verifikasi' ? 'Pembayaran Sedang Dicek' : 'Menunggu Pembayaran',
        'baru' => $bayarDulu($p) ? 'Pembayaran Berhasil' : 'Pesanan Diterima',
        'disiapkan' => 'Pesanan Dikemas',
        'diantar' => 'Pesanan Diantar',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => $antar ? 'Pesanan Telah Sampai' : 'Sudah Diambil',
        default => 'Pesanan Dibatalkan',
    };
};

$langkah = function (array $p) use ($bayarDulu, $nama): array {
    $antar = $p['pengambilan'] === 'antar';
    $waktu = collect($p['riwayat_status'])->pluck('created_at', 'ke_status');
    $menungguBayar = $p['status'] === 'menunggu_pembayaran';

    // 'ke' = status yang menandai langkah ini tercapai
    $semua = [['ke' => 'dibuat', 'nama' => 'Pesanan Diterima', 'ket' => 'Pesananmu sudah masuk ke toko.', 'ikon' => 'receipt_long', 'waktu' => $p['created_at']]];
    if ($bayarDulu($p)) {
        $semua[] = [
            'ke' => 'baru',
            'nama' => $menungguBayar ? $nama($p) : 'Pembayaran Berhasil',
            'ket' => match (true) {
                ! $menungguBayar => 'Pembayaranmu sudah dicek toko.',
                $p['pembayaran']['status'] === 'menunggu_verifikasi' => 'Toko sedang mengecek bukti bayarmu.',
                $p['pembayaran']['status'] === 'ditolak' => 'Bukti bayar ditolak. Unggah ulang buktinya.',
                default => 'Bayar lalu unggah buktinya.',
            },
            'ikon' => 'payments',
            'waktu' => $waktu->get('baru'),
        ];
    }
    $semua[] = ['ke' => 'disiapkan', 'nama' => 'Pesanan Dikemas', 'ket' => 'Toko menyiapkan dan mengemas barangmu.', 'ikon' => 'inventory_2', 'waktu' => $waktu->get('disiapkan')];
    $semua[] = $antar
        ? ['ke' => 'diantar', 'nama' => 'Pesanan Diantar', 'ket' => 'Pesanan dalam perjalanan ke alamatmu.', 'ikon' => 'local_shipping', 'waktu' => $waktu->get('diantar')]
        : ['ke' => 'siap_diambil', 'nama' => 'Siap Diambil', 'ket' => 'Pesanan bisa diambil di toko.', 'ikon' => 'storefront', 'waktu' => $waktu->get('siap_diambil')];
    $semua[] = ['ke' => 'selesai', 'nama' => $antar ? 'Pesanan Telah Sampai' : 'Sudah Diambil', 'ket' => 'Terima kasih sudah belanja!', 'ikon' => 'task_alt', 'waktu' => $waktu->get('selesai')];

    // Dibatalkan: hanya langkah yang sempat tercapai, ditutup langkah merah
    if ($p['status'] === 'dibatalkan') {
        $tercapai = array_map(fn ($l) => $l + ['keadaan' => 'selesai'], array_filter($semua, fn ($l) => $l['waktu'] !== null));

        return [...$tercapai, [
            'ke' => 'dibatalkan', 'nama' => 'Pesanan Dibatalkan', 'ket' => $p['alasan_batal'] ?: 'Pesanan ini dibatalkan.',
            'ikon' => 'close', 'waktu' => $waktu->get('dibatalkan'), 'keadaan' => 'batal',
        ]];
    }

    // Diterima, dibayar, dan sampai = sudah terjadi (centang); menunggu bayar, dikemas, diantar, siap diambil = sedang berlangsung
    $kini = match ($p['status']) {
        'menunggu_pembayaran' => 'baru',
        'disiapkan', 'diantar', 'siap_diambil' => $p['status'],
        default => null,
    };

    return array_map(fn ($l) => $l + ['keadaan' => $l['ke'] === $kini ? 'kini' : ($l['waktu'] !== null ? 'selesai' : 'nanti')], $semua);
};

return [
    'nama' => $nama,
    'langkah' => $langkah,
    'badge' => [
        'menunggu_pembayaran' => 'cream',
        'baru' => 'primary',
        'disiapkan' => 'accent',
        'diantar' => 'accent',
        'siap_diambil' => 'accent',
        'selesai' => 'primary-solid',
        'dibatalkan' => 'danger',
    ],
    'ikon' => [
        'menunggu_pembayaran' => 'payments',
        'baru' => 'receipt_long',
        'disiapkan' => 'inventory_2',
        'diantar' => 'local_shipping',
        'siap_diambil' => 'storefront',
        'selesai' => 'task_alt',
        'dibatalkan' => 'cancel',
    ],
    'metode' => ['cod' => 'COD', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'tunai' => 'Tunai'],
];
