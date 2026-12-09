<?php

/*
 * Satu sumber daftar menu kasir (rail di laptop/tablet landscape, nav bawah di HP/tablet).
 * key harus sama dengan @section('active_nav') di tiap halaman kasir.
 * 'href' => null artinya halamannya belum dibuat → tampil "Segera".
 */

return [
    ['key' => 'kasir', 'label' => 'Kasir', 'icon' => 'point_of_sale', 'href' => route('kasir.pos')],
    ['key' => 'pesanan', 'label' => 'Pesanan', 'icon' => 'receipt_long', 'href' => route('kasir.pesanan')],
    ['key' => 'minyak-poin', 'label' => 'Minyak & Poin', 'icon' => 'water_drop', 'href' => route('kasir.minyak-poin')],
    ['key' => 'riwayat', 'label' => 'Riwayat', 'icon' => 'history', 'href' => route('kasir.riwayat')],
];
