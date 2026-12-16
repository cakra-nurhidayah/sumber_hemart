<?php

/*
 * Daftar menu owner (satu-satunya sumber), dikelompokkan Utama / Barang / Lainnya.
 * Dipakai `layouts.owner`: sidebar laptop + nav bawah HP + sheet "Lainnya".
 * 'href' => null artinya halamannya belum dibuat → tampil "Segera". Isi route()-nya begitu halaman jadi.
 */

return [
    [
        'judul' => 'Utama',
        'item' => [
            ['key' => 'beranda', 'label' => 'Beranda', 'icon' => 'home', 'href' => route('owner.dashboard')],
            ['key' => 'verifikasi', 'label' => 'Verifikasi', 'icon' => 'verified', 'href' => route('owner.verifikasi')],
            ['key' => 'transaksi', 'label' => 'Transaksi', 'icon' => 'receipt_long', 'href' => route('owner.transaksi')],
            ['key' => 'buka-kasir', 'label' => 'Buka Kasir', 'icon' => 'point_of_sale', 'href' => route('kasir.pos')],
        ],
    ],
    [
        'judul' => 'Barang',
        'item' => [
            ['key' => 'produk', 'label' => 'Produk', 'icon' => 'inventory_2', 'href' => route('owner.produk')],
            ['key' => 'kategori', 'label' => 'Kategori', 'icon' => 'category', 'href' => route('owner.kategori')],
            ['key' => 'supplier', 'label' => 'Supplier', 'icon' => 'handshake', 'href' => route('owner.supplier')],
            ['key' => 'barang-masuk', 'label' => 'Barang Masuk', 'icon' => 'local_shipping', 'href' => route('owner.barang-masuk')],
            ['key' => 'stok-keluar', 'label' => 'Stok Keluar', 'icon' => 'outbox', 'href' => route('owner.stok-keluar')],
            ['key' => 'opname', 'label' => 'Opname', 'icon' => 'fact_check', 'href' => route('owner.opname')],
        ],
    ],
    [
        'judul' => 'Lainnya',
        'item' => [
            ['key' => 'laporan', 'label' => 'Laporan', 'icon' => 'bar_chart', 'href' => route('owner.laporan')],
            ['key' => 'pelanggan', 'label' => 'Pelanggan', 'icon' => 'groups', 'href' => route('owner.pelanggan')],
            ['key' => 'banner', 'label' => 'Banner', 'icon' => 'campaign', 'href' => route('owner.banner')],
            ['key' => 'pengaturan', 'label' => 'Pengaturan', 'icon' => 'settings', 'href' => route('owner.pengaturan')],
        ],
    ],
];
