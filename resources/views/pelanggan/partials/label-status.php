<?php

/*
 * Label status pesanan untuk pelanggan (bahasa awam), dipakai Pesanan Saya + Detail.
 * Pakai: $label = include resource_path('views/pelanggan/partials/label-status.php');
 * Backend boleh memindahkan ini ke enum PHP (mis. App\Enums\StatusPesanan) supaya dipakai juga oleh kasir/owner.
 */

return [
    'nama' => [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'baru' => 'Pesanan Diterima',
        'disiapkan' => 'Sedang Disiapkan',
        'diantar' => 'Sedang Diantar',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ],
    'badge' => [
        'menunggu_pembayaran' => 'cream',
        'baru' => 'accent',
        'disiapkan' => 'primary',
        'diantar' => 'primary',
        'siap_diambil' => 'primary',
        'selesai' => 'primary-solid',
        'dibatalkan' => 'danger',
    ],
    'ikon' => [
        'menunggu_pembayaran' => 'payments',
        'baru' => 'receipt_long',
        'disiapkan' => 'inventory_2',
        'diantar' => 'two_wheeler',
        'siap_diambil' => 'storefront',
        'selesai' => 'task_alt',
        'dibatalkan' => 'cancel',
    ],
    'metode' => ['cod' => 'COD', 'qris' => 'QRIS', 'transfer' => 'Transfer', 'tunai' => 'Tunai'],
];
