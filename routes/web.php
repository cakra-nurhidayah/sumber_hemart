<?php

use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\Kasir\MemberController;
use App\Http\Controllers\Kasir\MinyakPoinController;
use App\Http\Controllers\Kasir\PesananKasirController;
use App\Http\Controllers\Kasir\PesananManualController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\RiwayatController;
use App\Http\Controllers\Kasir\StrukController;
use App\Http\Controllers\Kasir\VarianKasirController;
use App\Http\Controllers\Pelanggan\AkunController;
use App\Http\Controllers\Pelanggan\CheckoutController;
use App\Http\Controllers\Pelanggan\KatalogController;
use App\Http\Controllers\Pelanggan\KeranjangController;
use App\Http\Controllers\Pelanggan\PesananController;
use App\Http\Controllers\Pelanggan\TukarMinyakController;
use App\Http\Controllers\Owner\BannerController;
use App\Http\Controllers\Owner\BarangMasukController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\HargaMassalController;
use App\Http\Controllers\Owner\ImporProdukController;
use App\Http\Controllers\Owner\KategoriController;
use App\Http\Controllers\Owner\LaporanController; 
use App\Http\Controllers\Owner\OpnameController;
use App\Http\Controllers\Owner\PelangganController;
use App\Http\Controllers\Owner\PemasokController;
use App\Http\Controllers\Owner\PengaturanController;
use App\Http\Controllers\Owner\ProdukController;
use App\Http\Controllers\Owner\TransaksiController;
use App\Http\Controllers\Owner\StokKeluarController;
use App\Http\Controllers\Owner\VarianCariController;
use Illuminate\Support\Facades\Route;

// Pelanggan (MODE FRONTEND: tampilan saja)
// ---------- Pelanggan: publik (tamu boleh) ----------
Route::name('pelanggan.')->group(function () {
    Route::get('/', [KatalogController::class, 'beranda'])->name('beranda');
    Route::get('/produk', [KatalogController::class, 'index'])->name('produk');
    Route::get('/produk/{id}', [KatalogController::class, 'show'])->whereNumber('id')->name('produk.detail');
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
    Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::patch('/keranjang/{satuan}', [KeranjangController::class, 'update'])->whereNumber('satuan')->name('keranjang.update');
    Route::delete('/keranjang/{satuan}', [KeranjangController::class, 'destroy'])->whereNumber('satuan')->name('keranjang.destroy');
    Route::get('/tukar-minyak', [TukarMinyakController::class, 'index'])->name('tukar-minyak');
});

// ---------- Pelanggan: wajib login peran pelanggan (staf → 403) ----------
Route::middleware(['auth', 'peran:pelanggan'])->name('pelanggan.')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/{id}', [PesananController::class, 'show'])->whereNumber('id')->name('pesanan.detail');
    Route::get('/pesanan/{id}/status', [PesananController::class, 'status'])->whereNumber('id')->name('pesanan.status');
    Route::patch('/pesanan/{id}/batal', [PesananController::class, 'batal'])->whereNumber('id')->name('pesanan.batal');
    Route::post('/pesanan/{id}/ulang', [PesananController::class, 'ulang'])->whereNumber('id')->name('pesanan.ulang');
    Route::get('/pesanan/{id}/bayar', [PesananController::class, 'bayar'])->whereNumber('id')->name('bayar');
    Route::post('/pesanan/{id}/bukti', [PesananController::class, 'unggahBukti'])->whereNumber('id')->middleware('throttle:10,1')->name('bayar.store');
    Route::get('/pesanan/{id}/bukti/{bukti}', [PesananController::class, 'bukti'])->whereNumber(['id', 'bukti'])->name('bayar.bukti');

    Route::get('/akun', [AkunController::class, 'index'])->name('akun');
    Route::put('/akun/password', [AkunController::class, 'password'])->name('password.update');
    Route::post('/akun/alamat', [AkunController::class, 'store'])->name('alamat.store');
    Route::put('/akun/alamat/{alamat}', [AkunController::class, 'update'])->whereNumber('alamat')->name('alamat.update');
    Route::patch('/akun/alamat/{alamat}/utama', [AkunController::class, 'utama'])->whereNumber('alamat')->name('alamat.utama');
    Route::delete('/akun/alamat/{alamat}', [AkunController::class, 'destroy'])->whereNumber('alamat')->name('alamat.destroy');
});

// Masuk / Daftar semua peran. Nama 'login' dipakai middleware auth Laravel.
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'create'])->name('login');
    Route::post('/masuk', [MasukController::class, 'store']);
    Route::get('/daftar', [DaftarController::class, 'create'])->name('register');
    Route::post('/daftar', [DaftarController::class, 'store'])->middleware('throttle:6,1');
});
Route::post('/keluar', [MasukController::class, 'destroy'])->middleware('auth')->name('logout');

// Owner: wajib login + peran owner (kasir dan pelanggan ditolak 403).
Route::middleware(['auth', 'peran:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
    Route::patch('/transaksi/{penjualan}/batalkan', [TransaksiController::class, 'batalkan'])->whereNumber('penjualan')->name('transaksi.batalkan');
    Route::get('/produk', [ProdukController::class, 'index'])->name('produk');
    Route::get('/produk/tambah', [ProdukController::class, 'create'])->name('produk.tambah');
    Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
    Route::get('/produk/impor', [ImporProdukController::class, 'form'])->name('produk.impor');
    Route::post('/produk/impor', [ImporProdukController::class, 'periksa'])->name('produk.impor.pratinjau');
    Route::post('/produk/impor/simpan', [ImporProdukController::class, 'simpan'])->name('produk.impor.simpan');
    Route::get('/produk/impor/template', [ImporProdukController::class, 'template'])->name('produk.impor.template');
    Route::get('/produk/harga', [HargaMassalController::class, 'form'])->name('produk.harga');
    Route::post('/produk/harga', [HargaMassalController::class, 'periksa'])->name('produk.harga.pratinjau');
    Route::post('/produk/harga/simpan', [HargaMassalController::class, 'simpan'])->name('produk.harga.simpan');
    Route::get('/produk/harga/unduh', [HargaMassalController::class, 'unduh'])->name('produk.harga.unduh');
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
    Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');
    Route::get('/banner', [BannerController::class, 'index'])->name('banner');
    Route::post('/banner', [BannerController::class, 'store'])->name('banner.store');
    Route::put('/banner/{banner}', [BannerController::class, 'update'])->whereNumber('banner')->name('banner.update');
    Route::patch('/banner/{banner}/aktif', [BannerController::class, 'aktif'])->whereNumber('banner')->name('banner.aktif');
    Route::delete('/banner/{banner}', [BannerController::class, 'destroy'])->whereNumber('banner')->name('banner.destroy');
    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan/toko', [PengaturanController::class, 'toko'])->name('pengaturan.toko');
    Route::put('/pengaturan/ongkir', [PengaturanController::class, 'ongkir'])->name('pengaturan.ongkir');
    Route::put('/pengaturan/pengantar', [PengaturanController::class, 'pengantar'])->name('pengaturan.pengantar');
    Route::put('/pengaturan/pembayaran', [PengaturanController::class, 'pembayaran'])->name('pengaturan.pembayaran');
    Route::put('/pengaturan/poin', [PengaturanController::class, 'poin'])->name('pengaturan.poin');
    Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan');
    Route::post('/pelanggan/{pengguna}/poin', [PelangganController::class, 'koreksiPoin'])->whereNumber('pengguna')->name('pelanggan.poin');
    Route::put('/pengguna/{pengguna}/password', [PelangganController::class, 'password'])->whereNumber('pengguna')->name('pengguna.password');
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

    // Pesanan online + pesanan manual dari WA/telepon (F8), minyak & poin
    Route::get('/pesanan', [PesananKasirController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/tambah', [PesananManualController::class, 'create'])->name('pesanan.tambah');
    Route::post('/pesanan', [PesananManualController::class, 'store'])->name('pesanan.store');
    Route::post('/pesanan/{penjualan}/bukti', [PesananManualController::class, 'bukti'])->whereNumber('penjualan')->name('pesanan.bukti');
    Route::get('/pesanan/ringkas', [PesananKasirController::class, 'ringkas'])->name('pesanan.ringkas');
    Route::patch('/pesanan/{penjualan}/status', [PesananKasirController::class, 'status'])->whereNumber('penjualan')->name('pesanan.status');
    Route::patch('/pesanan/{penjualan}/ongkir', [PesananKasirController::class, 'ongkir'])->whereNumber('penjualan')->name('pesanan.ongkir');
    Route::patch('/pesanan/{penjualan}/batal', [PesananKasirController::class, 'batal'])->whereNumber('penjualan')->name('pesanan.batal');
    Route::patch('/pesanan/{penjualan}/bayar/terima', [PesananKasirController::class, 'setujuiBayar'])->whereNumber('penjualan')->name('pesanan.bayar.terima');
    Route::patch('/pesanan/{penjualan}/bayar/tolak', [PesananKasirController::class, 'tolakBayar'])->whereNumber('penjualan')->name('pesanan.bayar.tolak');
    Route::get('/bukti-bayar/{bukti}', [PesananKasirController::class, 'bukti'])->whereNumber('bukti')->name('bukti-bayar');
    Route::get('/minyak-poin', [MinyakPoinController::class, 'index'])->name('minyak-poin');
    Route::post('/setoran-minyak', [MinyakPoinController::class, 'setor'])->name('setoran.store');
    Route::post('/poin/tarik', [MinyakPoinController::class, 'tarik'])->name('poin.tarik');
});

// Struk digital pelanggan (E6): publik, hanya lewat tautan bertanda tangan (berlaku 30 hari) yang dikirim lewat WA.
Route::get('/struk/{penjualan}', [StrukController::class, 'digital'])->whereNumber('penjualan')->middleware('signed')->name('struk.digital');
