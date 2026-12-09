<?php

use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\Owner\ImporProdukController;
use App\Http\Controllers\Owner\ProdukController;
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
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'create'])->name('login');
    Route::post('/masuk', [MasukController::class, 'store']);
    Route::view('/daftar', 'auth.daftar')->name('register');
});
Route::post('/keluar', [MasukController::class, 'destroy'])->middleware('auth')->name('logout');

// Owner: wajib login + peran owner (kasir dan pelanggan ditolak 403).
Route::middleware(['auth', 'peran:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::view('/', 'owner.dashboard')->name('dashboard');
    Route::view('/verifikasi', 'owner.verifikasi')->name('verifikasi');
    Route::view('/transaksi', 'owner.transaksi')->name('transaksi');
    Route::get('/produk', [ProdukController::class, 'index'])->name('produk');
    Route::get('/produk/tambah', [ProdukController::class, 'create'])->name('produk.tambah');
    Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
    Route::get('/produk/impor', [ImporProdukController::class, 'form'])->name('produk.impor');
    Route::post('/produk/impor', [ImporProdukController::class, 'periksa'])->name('produk.impor.pratinjau');
    Route::post('/produk/impor/simpan', [ImporProdukController::class, 'simpan'])->name('produk.impor.simpan');
    Route::get('/produk/impor/template', [ImporProdukController::class, 'template'])->name('produk.impor.template');
    Route::get('/produk/{produk}/edit', [ProdukController::class, 'edit'])->whereNumber('produk')->name('produk.edit');
    Route::put('/produk/{produk}', [ProdukController::class, 'update'])->whereNumber('produk')->name('produk.update');
    Route::view('/supplier', 'owner.supplier')->name('supplier');
    Route::view('/barang-masuk', 'owner.barang-masuk')->name('barang-masuk');
    Route::view('/stok-keluar', 'owner.stok-keluar')->name('stok-keluar');
    Route::view('/opname', 'owner.opname')->name('opname');
    Route::view('/laporan', 'owner.laporan')->name('laporan');
    Route::view('/banner', 'owner.banner')->name('banner');
    Route::view('/pengaturan', 'owner.pengaturan')->name('pengaturan');
});

// Kasir (MODE FRONTEND: tampilan saja)
Route::view('/kasir', 'kasir.pos')->name('kasir.pos');
Route::view('/kasir/pesanan', 'kasir.pesanan')->name('kasir.pesanan');
Route::view('/kasir/struk/{id}', 'kasir.struk')->whereNumber('id')->name('kasir.struk');
Route::view('/kasir/minyak-poin', 'kasir.minyak-poin')->name('kasir.minyak-poin');
Route::view('/kasir/riwayat', 'kasir.riwayat')->name('kasir.riwayat');
