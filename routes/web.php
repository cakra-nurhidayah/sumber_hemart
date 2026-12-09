<?php

use Illuminate\Support\Facades\Route;

// Pelanggan (MODE FRONTEND: tampilan saja)
Route::view('/', 'pelanggan.beranda')->name('pelanggan.beranda');
Route::view('/produk', 'pelanggan.produk')->name('pelanggan.produk');
Route::view('/produk/{id}', 'pelanggan.produk-detail')->whereNumber('id')->name('pelanggan.produk.detail');
Route::view('/keranjang', 'pelanggan.keranjang')->name('pelanggan.keranjang');
Route::view('/checkout', 'pelanggan.checkout')->name('pelanggan.checkout');
Route::view('/pesanan', 'pelanggan.pesanan')->name('pelanggan.pesanan');
Route::view('/pesanan/{id}', 'pelanggan.pesanan-detail')->whereNumber('id')->name('pelanggan.pesanan.detail');
Route::view('/pesanan/{id}/bayar', 'pelanggan.bayar')->whereNumber('id')->name('pelanggan.bayar');
Route::view('/akun', 'pelanggan.akun')->name('pelanggan.akun');
Route::view('/tukar-minyak', 'pelanggan.tukar-minyak')->name('pelanggan.tukar-minyak');

// Masuk / Daftar semua peran. Nama 'login' dipakai middleware auth Laravel.
Route::view('/masuk', 'auth.masuk')->name('login');
Route::view('/daftar', 'auth.daftar')->name('register');


Route::view('/owner', 'owner.dashboard')->name('owner.dashboard');
Route::view('/owner/verifikasi', 'owner.verifikasi')->name('owner.verifikasi');
Route::view('/owner/transaksi', 'owner.transaksi')->name('owner.transaksi');
Route::view('/owner/produk', 'owner.produk')->name('owner.produk');
Route::view('/owner/produk/tambah', 'owner.produk-tambah')->name('owner.produk.tambah');
Route::view('/owner/produk/impor', 'owner.produk-impor')->name('owner.produk.impor');
Route::view('/owner/produk/{id}/edit', 'owner.produk-edit')->whereNumber('id')->name('owner.produk.edit');
Route::view('/owner/supplier', 'owner.supplier')->name('owner.supplier');
Route::view('/owner/barang-masuk', 'owner.barang-masuk')->name('owner.barang-masuk');
Route::view('/owner/stok-keluar', 'owner.stok-keluar')->name('owner.stok-keluar');
Route::view('/owner/opname', 'owner.opname')->name('owner.opname');
Route::view('/owner/laporan', 'owner.laporan')->name('owner.laporan');
Route::view('/owner/banner', 'owner.banner')->name('owner.banner');
Route::view('/owner/pengaturan', 'owner.pengaturan')->name('owner.pengaturan');

// Kasir (MODE FRONTEND: tampilan saja)
Route::view('/kasir', 'kasir.pos')->name('kasir.pos');
Route::view('/kasir/pesanan', 'kasir.pesanan')->name('kasir.pesanan');
Route::view('/kasir/struk/{id}', 'kasir.struk')->whereNumber('id')->name('kasir.struk');
Route::view('/kasir/minyak-poin', 'kasir.minyak-poin')->name('kasir.minyak-poin');
Route::view('/kasir/riwayat', 'kasir.riwayat')->name('kasir.riwayat');
