<?php

use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\Kasir\MemberController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\RiwayatController;
use App\Http\Controllers\Kasir\StrukController;
use App\Http\Controllers\Kasir\VarianKasirController;
use App\Http\Controllers\Owner\BannerController;
use App\Http\Controllers\Owner\BarangMasukController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\ImporProdukController;
use App\Http\Controllers\Owner\KategoriController;
use App\Http\Controllers\Owner\LaporanController; 
use App\Http\Controllers\Owner\OpnameController;
use App\Http\Controllers\Owner\PemasokController;
use App\Http\Controllers\Owner\PengaturanController;
use App\Http\Controllers\Owner\ProdukController;
use App\Http\Controllers\Owner\TransaksiController;
use App\Http\Controllers\Owner\VerifikasiController;
use App\Http\Controllers\Owner\StokKeluarController;
use App\Http\Controllers\Owner\VarianCariController;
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
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi');
    Route::post('/verifikasi/setujui', [VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
    Route::post('/verifikasi/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
    Route::get('/verifikasi/bukti/{bukti}', [VerifikasiController::class, 'bukti'])->whereNumber('bukti')->name('verifikasi.bukti');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
    Route::patch('/transaksi/{penjualan}/batalkan', [TransaksiController::class, 'batalkan'])->whereNumber('penjualan')->name('transaksi.batalkan');
    Route::get('/produk', [ProdukController::class, 'index'])->name('produk');
    Route::get('/produk/tambah', [ProdukController::class, 'create'])->name('produk.tambah');
    Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
    Route::get('/produk/impor', [ImporProdukController::class, 'form'])->name('produk.impor');
    Route::post('/produk/impor', [ImporProdukController::class, 'periksa'])->name('produk.impor.pratinjau');
    Route::post('/produk/impor/simpan', [ImporProdukController::class, 'simpan'])->name('produk.impor.simpan');
    Route::get('/produk/impor/template', [ImporProdukController::class, 'template'])->name('produk.impor.template');
    Route::get('/produk/{produk}/edit', [ProdukController::class, 'edit'])->whereNumber('produk')->name('produk.edit');
    Route::put('/produk/{produk}', [ProdukController::class, 'update'])->whereNumber('produk')->name('produk.update');
    Route::get('/varian/cari', VarianCariController::class)->name('varian.cari');

    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori');
    Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
    Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->whereNumber('kategori')->name('kategori.update');
    Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->whereNumber('kategori')->name('kategori.destroy');

    Route::get('/supplier', [PemasokController::class, 'index'])->name('supplier');
    Route::post('/supplier', [PemasokController::class, 'store'])->name('supplier.store');
    Route::put('/supplier/{pemasok}', [PemasokController::class, 'update'])->whereNumber('pemasok')->name('supplier.update');
    Route::delete('/supplier/{pemasok}', [PemasokController::class, 'destroy'])->whereNumber('pemasok')->name('supplier.destroy');

    Route::get('/barang-masuk', [BarangMasukController::class, 'index'])->name('barang-masuk');
    Route::post('/barang-masuk', [BarangMasukController::class, 'store'])->name('barang-masuk.store');

    Route::get('/stok-keluar', [StokKeluarController::class, 'index'])->name('stok-keluar');
    Route::post('/stok-keluar', [StokKeluarController::class, 'store'])->name('stok-keluar.store');

    Route::get('/opname', [OpnameController::class, 'index'])->name('opname');
    Route::post('/opname', [OpnameController::class, 'store'])->name('opname.store');
    Route::put('/opname/{opname}', [OpnameController::class, 'update'])->whereNumber('opname')->name('opname.update');
    Route::post('/opname/{opname}/batal', [OpnameController::class, 'batal'])->whereNumber('opname')->name('opname.batal');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::get('/banner', [BannerController::class, 'index'])->name('banner');
    Route::post('/banner', [BannerController::class, 'store'])->name('banner.store');
    Route::put('/banner/{banner}', [BannerController::class, 'update'])->whereNumber('banner')->name('banner.update');
    Route::patch('/banner/{banner}/aktif', [BannerController::class, 'aktif'])->whereNumber('banner')->name('banner.aktif');
    Route::delete('/banner/{banner}', [BannerController::class, 'destroy'])->whereNumber('banner')->name('banner.destroy');
    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan/toko', [PengaturanController::class, 'toko'])->name('pengaturan.toko');
    Route::put('/pengaturan/ongkir', [PengaturanController::class, 'ongkir'])->name('pengaturan.ongkir');
    Route::put('/pengaturan/pembayaran', [PengaturanController::class, 'pembayaran'])->name('pengaturan.pembayaran');
    Route::put('/pengaturan/poin', [PengaturanController::class, 'poin'])->name('pengaturan.poin');
    Route::post('/staf', [PengaturanController::class, 'stafStore'])->name('staf.store');
    Route::patch('/staf/{pengguna}', [PengaturanController::class, 'stafStatus'])->whereNumber('pengguna')->name('staf.status');
});

// Kasir: wajib login + peran kasir atau owner (owner boleh bantu di kasir saat ramai [Asumsi]). Pelanggan ditolak 403.
Route::middleware(['auth', 'peran:kasir,owner'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', [PosController::class, 'index'])->name('pos');
    Route::post('/penjualan', [PosController::class, 'store'])->name('penjualan.store');
    Route::get('/varian/cari', VarianKasirController::class)->name('varian.cari');
    Route::get('/member/cari', [MemberController::class, 'cari'])->name('member.cari');
    Route::post('/member', [MemberController::class, 'store'])->name('member.store');
    Route::get('/struk/{penjualan}', [StrukController::class, 'kasir'])->whereNumber('penjualan')->name('struk');
    Route::get('/riwayat', RiwayatController::class)->name('riwayat');

    // Modul berikutnya (4. Pesanan online, 7. Minyak & poin): masih tampilan saja, tapi sudah di balik login.
    Route::view('/pesanan', 'kasir.pesanan')->name('pesanan');
    Route::view('/minyak-poin', 'kasir.minyak-poin')->name('minyak-poin');
});

// Struk digital pelanggan (E6): publik, hanya lewat tautan bertanda tangan (berlaku 30 hari) yang dikirim lewat WA.
Route::get('/struk/{penjualan}', [StrukController::class, 'digital'])->whereNumber('penjualan')->middleware('signed')->name('struk.digital');
