# Catatan Backend — Sumber Hemart

Arsip saran backend dari setiap halaman yang dibuat di MODE FRONTEND.
Saat masuk MODE BACKEND, **baca bagian modul yang sedang dikerjakan saja**, tidak perlu seluruh file.

- Setiap halaman frontend baru → bagiannya ditambahkan di sini (format sama).
- Setelah backend satu halaman selesai → ubah status di indeks, coret/hapus poin yang sudah dikerjakan.
- Isi file ini **saran**, bukan keputusan. Poin bertanda **[Keputusan]** harus diputuskan Cakra dulu.
- Acuan tetap: `CLAUDE.md`, `docs/rincian-fungsi-v2.md`, migration di `database/migrations/` (skema v2).

Terakhir diperbarui: 11 Desember 2026 (backend modul 4 Pesanan online + daftar, akun & alamat, bayar).

## Indeks

| Halaman | View | URL / route sekarang | Modul backend (urutan) | Status |
|---|---|---|---|---|
| [Kelola Produk](#1-kelola-produk) | `owner/produk` | `/owner/produk` · `owner.produk` | 1. Produk | **Backend selesai** |
| [Tambah Produk](#2-tambah-produk) | `owner/produk-tambah` | `/owner/produk/tambah` · `owner.produk.tambah` | 1. Produk | **Backend selesai** |
| [Edit Produk](#11-edit-produk) | `owner/produk-edit` | `/owner/produk/{id}/edit` · `owner.produk.edit` | 1. Produk | **Backend selesai** |
| [Impor Produk CSV](#3-impor-produk-dari-csv) | `owner/produk-impor` | `/owner/produk/impor` · `owner.produk.impor` | 1. Produk | **Backend selesai** |
| [Barang Masuk](#4-barang-masuk) | `owner/barang-masuk` | `/owner/barang-masuk` · `owner.barang-masuk` | 2. Stok | **Backend selesai** |
| [Stock Opname](#5-stock-opname) | `owner/opname` | `/owner/opname` · `owner.opname` | 2. Stok | **Backend selesai** |
| [Verifikasi Pembayaran](#6-verifikasi-pembayaran) | `owner/verifikasi` | `/owner/verifikasi` · `owner.verifikasi` | 5. Verifikasi | **Backend selesai** |
| [Transaksi](#12-transaksi) | `owner/transaksi` | `/owner/transaksi` · `owner.transaksi` | 3. Kasir (riwayat + batalkan transaksi E9) | **Backend selesai** |
| [Beranda Owner](#7-beranda-owner) | `owner/dashboard` | `/owner` · `owner.dashboard` | 6. Laporan | **Backend selesai** |
| [Laporan](#8-laporan) | `owner/laporan` | `/owner/laporan` · `owner.laporan` | 6. Laporan (+ minyak K4) | **Backend selesai** |
| [Pengaturan Toko](#9-pengaturan-toko) | `owner/pengaturan` | `/owner/pengaturan` · `owner.pengaturan` | Pengaturan (M) + akun staf (A4) | **Backend selesai** |
| [Kelola Kategori](#33-kelola-kategori) | `owner/kategori` | `/owner/kategori` · `owner.kategori` | 1. Produk (bagian B1) | **Backend selesai** |
| [Supplier](#13-supplier) | `owner/supplier` | `/owner/supplier` · `owner.supplier` | 2. Stok (pemasok D5) | **Backend selesai** |
| [Stok Keluar](#14-stok-keluar) | `owner/stok-keluar` | `/owner/stok-keluar` · `owner.stok-keluar` | 2. Stok (D7, D8) | **Backend selesai** |
| [Banner Promosi](#15-banner-promosi) | `owner/banner` | `/owner/banner` · `owner.banner` | 7. Banner (N1, N2) | **Backend selesai** |
| [Navigasi Owner](#10-navigasi-owner) | `layouts/owner`, `components/owner/sidebar`, `owner/partials/menu-owner.php` | semua halaman owner | Navigasi | **Backend selesai** |
| [Layout Kasir](#16-layout-kasir) | `layouts/kasir`, `kasir/partials/menu-kasir.php` | semua halaman kasir | Navigasi + polling pesanan (F7) | **Backend selesai** |
| [Kasir POS](#17-kasir-pos) | `kasir/pos` | `/kasir` · `kasir.pos` | 3. Kasir (E1–E3, E7, J2) | **Backend selesai** |
| [Struk](#18-struk) | `kasir/struk` | `/kasir/struk/{id}` · `kasir.struk` | 3. Kasir (E4–E6) | **Backend selesai** |
| [Pesanan Online (kasir)](#19-pesanan-online-kasir) | `kasir/pesanan` | `/kasir/pesanan` · `kasir.pesanan` | 4. Pesanan online (G4, I1–I5) | **Backend selesai** |
| [Minyak & Poin](#20-minyak--poin) | `kasir/minyak-poin` | `/kasir/minyak-poin` · `kasir.minyak-poin` | 7. Minyak & poin (K2, J1, J2b) | Frontend selesai |
| [Riwayat Hari Ini](#21-riwayat-hari-ini) | `kasir/riwayat` | `/kasir/riwayat` · `kasir.riwayat` | 3. Kasir (E9 sisi kasir, E6) | **Backend selesai** |
| [Layout Pelanggan](#22-layout-pelanggan) | `layouts/pelanggan`, `pelanggan/partials/*`, `components/pelanggan/kartu-produk` | semua halaman pelanggan | Navigasi + View Composer | **Backend selesai** |
| [Masuk & Daftar](#23-masuk--daftar) | `auth/masuk`, `auth/daftar`, `layouts/auth` | `/masuk` · `login`, `/daftar` · `register` | Auth (A1, A2) | **Backend selesai** |
| [Beranda](#24-beranda) | `pelanggan/beranda` | `/` · `pelanggan.beranda` | 4. Pesanan online (F1) + 7. Banner (N2) | **Backend selesai** |
| [Katalog](#25-katalog) | `pelanggan/produk` | `/produk` · `pelanggan.produk` | 4. Pesanan online (F1) | **Backend selesai** |
| [Detail Produk](#26-detail-produk) | `pelanggan/produk-detail` | `/produk/{id}` · `pelanggan.produk.detail` | 4. Pesanan online (F2) | **Backend selesai** |
| [Keranjang](#27-keranjang) | `pelanggan/keranjang` | `/keranjang` · `pelanggan.keranjang` | 4. Pesanan online (F3) | **Backend selesai** |
| [Checkout](#28-checkout) | `pelanggan/checkout`, `pelanggan/partials/peta` | `/checkout` · `pelanggan.checkout` | 4. Pesanan online (F4, G1, G2, G5, H1–H3, J2a) | **Backend selesai** |
| [Bayar / Unggah Bukti](#29-bayar--unggah-bukti) | `pelanggan/bayar` | `/pesanan/{id}/bayar` · `pelanggan.bayar` | 5. Verifikasi (H2, H3, H5) | **Backend selesai** |
| [Pesanan Saya + Detail](#30-pesanan-saya--detail) | `pelanggan/pesanan`, `pelanggan/pesanan-detail` | `/pesanan`, `/pesanan/{id}` · `pelanggan.pesanan(.detail)` | 4. Pesanan online (F6, I3, F9) | **Backend selesai** |
| [Akun & Alamat](#31-akun--alamat) | `pelanggan/akun` | `/akun` · `pelanggan.akun` | Auth (A3) + alamat (G1) | **Backend selesai** |
| [Tukar Minyak (pelanggan)](#32-tukar-minyak-pelanggan) | `pelanggan/tukar-minyak` | `/tukar-minyak` · `pelanggan.tukar-minyak` | 7. Minyak & poin (K3, J3) | Frontend selesai |

Semua menu owner sudah punya halaman (tidak ada lagi label "Segera").
Semua menu kasir juga sudah punya halaman.
Semua halaman pelanggan (P1 + Tukar Minyak P2) dan Masuk/Daftar sudah punya tampilan.
**Backend:** skema v2 diterapkan (lihat [0b](#0b-skema-v2-diterapkan-9-des-2026)). Semua halaman owner + masuk/keluar sudah memakai data nyata (9 Des, branch `backend-owner`). Modul 3 Kasir (POS, struk, riwayat) dan modul 4 Pesanan online (katalog, keranjang, checkout, bayar, pesanan saya, akun & alamat, daftar, pesanan kasir) selesai 11 Des (branch `backend-pesanan`). Sisa: modul 7 (Minyak & Poin kasir, Tukar Minyak pelanggan).

---

## 0. Berlaku untuk semua halaman

**Pola yang sama di semua form frontend**
- Form masih `action="#"`, dan JS memunculkan `alert('Tampilan saja...')` kalau action `#`. Ganti action ke route asli; cek `getAttribute('action') === '#'` di JS boleh tetap ada (tidak aktif lagi).
- Semua form sudah ada `@csrf`. Data dummy ada di blok `@php` dengan komentar `// DUMMY:` dan pola `$var = $var ?? [...]`, jadi controller cukup mengirim variabel bernama sama dan dummy otomatis tidak terpakai. Setelah backend jalan, hapus dummy-nya.
- Input rupiah (`.input-rupiah`) dikirim berformat titik ribuan (`"16.200"`). Buang titik di `prepareForValidation()` FormRequest sebelum rule `integer`.
- Tombol simpan sudah dikunci JS setelah submit, tapi **server tetap harus tahan submit ganda** (redirect setelah POST; untuk aksi stok, cek status/idempoten).

**Arsitektur**
- Semua perubahan stok lewat SATU service (mis. `StokService`): `DB::transaction` + `lockForUpdate` pada `varian`, tolak jika hasil < 0, tulis `kartu_stok` (`stok_sebelum`, `stok_sesudah`, `ref_tipe`, `ref_id`, `pengguna_id`).
- Halaman owner: middleware peran `owner` di group route `/owner`. Kasir tidak boleh mengakses barang masuk, opname, produk (ubah harga/stok).
- `pending_verifications` (badge Verifikasi di sidebar/bottom nav) dipakai layout di semua halaman owner → kirim lewat **View Composer** untuk `layouts.owner`, bukan di tiap controller.
- Status stok (Habis / Stok Menipis / Aman) dihitung di view Kelola Produk → pindahkan ke accessor `Varian` supaya dipakai ulang (beranda, notifikasi).
- Kode tampilan seperti `OPN-20261208-04` dibentuk dari `created_at` + `id`, tidak disimpan → jadikan accessor.

**Data besar**
- ±2.000 produk. Jangan kirim semua varian ke Blade untuk pencarian/scan; buat satu endpoint JSON pencarian varian (nama/SKU/barcode, limit ~8–20) yang dipakai ulang oleh Barang Masuk, Kasir, dan Opname.
- Eager load (`with([...])`) untuk relasi produk → kategori, satuan, barcode supaya tidak N+1.

---

## 0b. Skema v2 (diterapkan 9 Des 2026)

**File**
- Migration: `0001_01_01_000000_create_users_table.php` (diubah: `users` → `pengguna` + `sessions`) dan `2026_12_10_000001` s.d. `000006` (pengaturan, katalog, stok, penjualan, poin, banner).
- Seeder: `PengaturanSeeder` (20 kunci, `firstOrCreate` supaya tidak menimpa nilai owner) dan `PenggunaSeeder` (3 akun uji, no. HP `081200000001` s.d. `003`; password dari `.env` `SEED_*_PASSWORD`).
- Database: `sumber_hemart_v2` (aplikasi), `sumber_hemart_test` (PHPUnit, diatur di `phpunit.xml`). Dump SQL lama dan DB `sumber_hemart` sudah dihapus (9 Des).
- Setup: MySQL/MariaDB XAMPP, timezone `Asia/Jakarta`, `APP_LOCALE=id`.

**Aturan teknis yang berlaku untuk semua modul**
- Model `User` tetap bernama `User` dengan `$table = 'pengguna'`, jadi `config/auth.php` tidak berubah. `saldo_poin` sengaja tidak fillable.
- Setiap model baru wajib `protected $table` (Laravel menjamakkan gaya Inggris: `Produk` → `produks`), dan FK ditulis `constrained('pengguna')` dll.
- Kolom uang, stok, dan saldo memakai `unsignedInteger`. MySQL menolak hasil minus (error 1690), jadi ini jaring kedua; service tetap harus cek dulu supaya pesan ke pengguna ramah.
- Tabel log (`kartu_stok`, `riwayat_status`, `mutasi_poin`) hanya punya `created_at` → model pakai `const UPDATED_AT = null`.
- `pengguna.no_hp` disimpan angka saja (`0812…`); normalisasi di FormRequest sebelum rule `unique`.

**Keputusan 9 Des**
| # | Keputusan |
|---|---|
| 1 | Keranjang di session, tanpa tabel `keranjang` |
| 2 | Nama kunci pengaturan mengikuti view: `jarak_maks_km`, `minimal_tukar_poin`, `wa_toko` (field `no_telepon` di form owner diganti), rekening 3 kunci terpisah |
| 3 | `mutasi_poin` + `setoran_minyak_id` (FK) + `nilai_rupiah` |
| 4 | `penjualan.alasan_ongkir` (kolom baru) |
| 5 | Migration bawaan `users` diubah langsung jadi `pengguna`; `password_reset_tokens` tidak dibuat (lupa password lewat WA) |
| 6 | Dari Excel mitra: harga jual = `STORE PRICE`, harga beli = `COSTPRICE IN` (dibulatkan ke rupiah) |
| 7 | `pemasok` + `produk_dipasok`, `cara_bayar` (`tunai`/`tempo`), `aktif`; `nama` tidak unique |
| 8 | Stok awal lewat Stock Opname; kolom `SOH` mitra tidak diimpor (terisi ±283 dari 994 baris, ada nilai janggal) |
| 9 | Sayur/buah segar (sheet `Lembar1`) dan `PAKET PROMO` tidak diimpor dulu (satuan belum jelas, tidak ada tabel bundel) |
| 10 | Impor CSV: `ukuran` opsional (diambil dari nama jika polanya jelas), SKU otomatis jika kosong, tambah kolom `harga_beli` |

Juga masuk skema: `kategori.ikon`, `stok_keluar_detail.harga_beli`, `setoran_minyak.poin` + `nilai_poin_rupiah`, tabel `banner`, metode bayar tanpa `saldo_minyak`. Sengaja tanpa tabel: daftar pengantar (isian bebas), notifikasi (dihitung), riwayat harga.

**Data mitra** (Excel di luar repo: `HARGA JUAL SUMBER HEMART HPP.xlsx`, `DATA SUPPLIER.xlsx`)
- ±994 baris produk di 19 sheet; posisi kolom sama (PLU, DESCRIPTION, SOH, COSTPRICE EXC/IN, …, STORE PRICE di kolom ke-15, GRAB PRICE, KOMPETITOR).
- 306 baris tanpa PLU; isian sampah (`done`, `BARU`); ±35 PLU muncul di dua sheet. Sebagian PLU tersimpan sebagai angka (16 PLU 12 digit, mungkin kehilangan 0 di depan).
- Tidak ada SKU dan tidak ada kolom ukuran (ukuran ada di nama, mis. `MILKU CAIR COKLAT BTL 200ML_1C12P`; `_1C12P` = 1 karton isi 12, hanya ±40 baris).
- Harga Grab, harga kompetitor, dan kolom promo tidak disimpan (promo = Hal terbuka #5).
- 33 kontak supplier; beberapa sales per perusahaan; satu entri dobel (CV JAYA "BOMA" = Unilever "Boma").
- Nilai seeder `minimal_order` 50.000 dan `jarak_maks_km` 10 ikut dummy owner (dummy pelanggan 25.000 / 7) **[Asumsi]**.

---

## 1. Kelola Produk

**Backend selesai (9 Des 2026).** `ProdukController@index`: cari SKU/ukuran/nama/merek + barcode persis, filter kategori, `paginate(10)`. Test: `tests/Feature/Owner/ProdukTest.php`.

**Sisa**
- Label status memakai accessor `Varian::status_stok`. Kalau stok minimum per varian belum diisi (default 0), varian stok 0 tampil "Habis", bukan "Menipis".

---

## 2. Tambah Produk

**Backend selesai (9 Des 2026).** `ProdukRequest` + `ProdukService::simpan()` (satu transaksi, foto nama acak, SKU otomatis `Sku::buat()` jika kosong).

**Sisa / keputusan**
- **[Keputusan]** Isi rencengan dan apakah barcodenya beda dari eceran (Hal terbuka #10); data berat per produk (Hal terbuka #2).
- Barcode: yang disimpan hanya kode pertama per satuan (UI belum mendukung banyak kode per satuan).

---

## 3. Impor Produk dari CSV

**Backend selesai (9 Des 2026).** `ImporProdukService` + `ImporProdukController` (periksa → pratinjau → simpan; hasil parse di `storage/app/private/impor/{token}.json`, token sekali pakai). Konversi Excel mitra: `scripts/konversi_excel_mitra.py` (640 baris siap, 53 perlu dicek, hasil di `storage/app/private/data-mitra`, tidak di-commit).

**Asumsi yang dipakai (bisa diubah)**
- SKU yang sudah ada **dilewati** (tidak di-upsert). Kategori yang belum ada **dibuat otomatis**.
- Baris tanpa SKU dikelompokkan per kategori + nama + ukuran; satu baris salah → seluruh varian itu dilewati.

---

## 4. Barang Masuk

**Backend selesai (9 Des 2026).** `BarangMasukController` + `StokService` (jenis `masuk`, `harga_beli` diperbarui) + `TokenForm` (cegah submit ganda). Cari varian lewat `owner.varian.cari` (JSON). Test: `StokTest`.

**Sisa / keputusan**
- Link "+ Supplier baru" membuka halaman supplier; isian form barang masuk hilang kalau owner pindah halaman → **[Keputusan]** buka di tab baru atau terima risikonya.

---

## 5. Stock Opname

**Backend selesai (9 Des 2026).** `OpnameController`: satu draf aktif (dikunci), snapshot stok sistem, simpan draf, setujui (alasan wajib per selisih, selisih lewat `StokService` jenis `opname`), batal. Detail dikirim sebagai `detail_json` (hindari batas `max_input_vars`).

**Keputusan**
- **[Keputusan]** Tetap ada risiko selisih kalau barang terjual saat sedang dihitung; sarankan opname di luar jam ramai.

---

## 6. Verifikasi Pembayaran

**Backend selesai (9 Des 2026).** `VerifikasiController`: antrean `pembayaran.status = menunggu_verifikasi` (tertua di atas), setujui → `lunas` + pesanan `menunggu_pembayaran → baru`, tolak (alasan wajib) → `ditolak`. Proses ganda ditolak (lock baris pembayaran). File bukti disajikan lewat `owner.verifikasi.bukti` dari disk private. Test: `TransaksiTest`.

**Sisa / keputusan**
- Upload bukti oleh pelanggan (bagian 29) **wajib** menyimpan file di disk `local` (private) folder `bukti/` dengan nama acak, karena route bukti membaca dari situ.
- **[Keputusan]** Setelah ditolak: sekarang pelanggan boleh unggah ulang (pesanan tetap `menunggu_pembayaran`) **[Asumsi]**. Pembatalan otomatis setelah `batas_bayar` dikerjakan di modul pesanan online. Siapa yang memverifikasi (Hal terbuka #8): sekarang hanya owner.

---

## 7. Beranda Owner

**Backend selesai (9 Des 2026).** `DashboardController` (invokable) memakai `LaporanService` yang sama dengan Laporan: penjualan & transaksi hari ini (selesai), pesanan online berjalan, stok menipis/habis, grafik 7 hari, 5 terlaris hari ini, 5 pesanan online terbaru. Test: `LaporanTest`.

**Keputusan**
- Notifikasi sekarang **dihitung** (bukti menunggu, stok menipis, pesanan baru), tanpa tabel dan tanpa status "sudah dibaca". **[Keputusan]** perlu tabel notifikasi atau cukup begini.

---

## 8. Laporan

**Backend selesai (9 Des 2026).** `LaporanController` + `LaporanService`. Semua tab dirender sekaligus. Rentang query rusak/masa depan → default; dibatasi 92 hari (harian) / 24 bulan (bulanan). Test: `LaporanTest`.

**Asumsi yang dipakai (bisa diubah)**
- Hanya penjualan `selesai`, tanggal acuan `selesai_pada`. Zona waktu `Asia/Jakarta` (`config/app.php`).
- Omzet = `subtotal` barang (ongkir dan potongan poin tidak dihitung). Laba kotor hanya dari item yang punya `harga_modal`; sisanya tampil sebagai "N item belum punya harga beli".
- Kanal `manual` digabung ke "Online". Per metode dihitung dari `pembayaran.jumlah` (status lunas), jadi termasuk ongkir.
- Terlaris: "30 Hari" = 30 hari terakhir. Minyak "Bulan Ini" = sejak tanggal 1. Poin ditukar = pakai + tarik − kembali.

**Sisa**
- Tab minyak baru berisi data setelah modul minyak & poin (kasir) dibuat. Ekspor CSV (L7) P3 → belum dibuat.
- Kalau lambat: cache ringkasan bulanan; index `penjualan(status, selesai_pada)` belum ada (yang ada `kanal, selesai_pada`).

---

## 9. Pengaturan Toko

**Backend selesai (9 Des 2026).** `PengaturanController`: 4 form (`toko`, `ongkir`, `pembayaran`, `poin`) dengan FormRequest masing-masing, QRIS nama acak, tambah kasir (peran dipaksa `kasir`), aktif/nonaktif kasir (nonaktif menghapus sesinya). `peran` & `aktif` tidak lagi di `$fillable` User. Field `no_telepon` diganti `wa_toko`. Test: `PengaturanTest`.

**Sisa / keputusan**
- Mengubah `nilai_poin_rupiah` mengubah nilai rupiah saldo poin pelanggan yang sudah ada → **[Keputusan]** apakah perlu konfirmasi tambahan (sekarang hanya catatan di UI).
- **[Keputusan]** Tarif per kg & batas berat motor/mobil (Hal terbuka #1); pembulatan poin & ongkir (Hal terbuka #12); kasir boleh verifikasi transfer (Hal terbuka #8).
- Reset password kasir/pelanggan oleh owner belum ada (dibutuhkan alur "lupa password", bagian 23).
- Konfirmasi password (`password.confirm`) sebelum mengubah pengaturan sensitif belum dipasang.

---

## 10. Navigasi Owner

Tidak ada layar Stitch. Cakra memilih "Contoh B" (menu dikelompokkan) pada 9 Des 2026; konfirmasi ke owner masih menyusul.
- **Laptop:** sidebar 12 menu: **Utama** (Beranda, Verifikasi, Transaksi), **Barang** (Produk, Kategori, Supplier, Barang Masuk, Stok Keluar, Opname), **Lainnya** (Laporan, Banner, Pengaturan).
- **HP & tablet:** nav bawah Beranda, Verifikasi, Produk, Laporan, Lainnya (sheet berisi 8 menu sisanya).
- Menu Kategori ditambah 11 Des 2026 (bagian 33).

**Backend selesai (9 Des 2026).** Badge Verifikasi diisi View Composer (`AppServiceProvider`, `pendingVerificationCount`). Nama & inisial user login di sidebar. Tombol Keluar di sidebar dan sheet Lainnya. Semua route owner di grup `auth` + `peran:owner`.

**Sisa**
- `menu-owner.php` masih di-`include` dari layout (boleh tetap; pindah ke config hanya kalau perlu).

---

## 11. Edit Produk

**Backend selesai (9 Des 2026).** `ProdukController@edit/update` memakai `ProdukService::simpan()` yang sama dengan Tambah; isian lama dipulihkan saat validasi gagal; id varian/satuan dicek milik produk ini.

**Keputusan**
- Dua owner/tab mengedit bersamaan: yang terakhir menang. **[Keputusan]** cukup atau perlu cek `updated_at` (optimistic lock).
- **[Keputusan]** Riwayat perubahan harga (siapa/kapan) belum ada di skema; perlu tabel baru kalau dibutuhkan.

---

## 12. Transaksi

**Backend selesai (9 Des 2026).** `TransaksiController`: filter rentang/kanal/status/cari di query (cari faktur pakai prefix), ringkasan per status, `paginate(20)`, panel detail. Batalkan oleh owner lewat `PenjualanService::batalkan()`: lock baris, hanya status `selesai`, stok kembali (`kartu_stok` jenis `batal`), poin kembali (`PoinService`, mutasi `kembali`), `riwayat_status` ditulis. Test: `TransaksiTest`.

**Keputusan**
- **[Keputusan]** Batas waktu pembatalan oleh owner (sekarang tanpa batas).
- **[Keputusan]** Pesanan online selesai dibatalkan: ongkir ikut dikembalikan atau tidak (Hal terbuka #4). Uang tidak dikembalikan sistem.
- **[Keputusan]** Tombol "Cetak ulang struk" (signed URL) belum ada di panel detail.

---

## 13. Supplier

**Backend selesai (9 Des 2026).** `PemasokController` CRUD; nomor HP dinormalisasi; hapus ditolak kalau supplier sudah punya riwayat barang masuk/retur. Field baru di form: `produk_dipasok`, `cara_bayar`.

---

## 14. Stok Keluar

**Backend selesai (9 Des 2026).** `StokKeluarController` + `StokService` (retur/rusak/hilang, tolak kalau stok kurang, `harga_beli` di-snapshot). `pemasok_id` hanya untuk retur.

**Keputusan**
- Stok keluar tidak bisa dibatalkan/diedit. **[Keputusan]** koreksi lewat Barang Masuk/Opname, atau perlu fitur "batalkan stok keluar".

---

## 15. Banner Promosi

**Backend selesai (9 Des 2026).** `BannerController` (index, store, update, aktif, destroy) + `BannerRequest`: tautan hanya path internal, gambar PNG/JPG/WEBP maks 2 MB (SVG ditolak), nama file acak, file lama dihapus setelah DB berhasil. Scope `Banner::tayang()` siap dipakai beranda pelanggan. Test: `BannerTest`.

**Keputusan**
- **[Keputusan]** Tautan ke Instagram/WA → whitelist domain kalau dibutuhkan.
- **[Keputusan]** Urutan boleh sama (tie-breaker `id`); `diubah_oleh` belum ada, label kartu memakai pembuat.
- `$opsiTautan` di view masih path statis (`/tukar-minyak`, `/produk`); ganti `route()` kalau path pelanggan berubah.

---

## 16. Layout Kasir

**Backend selesai (11 Des 2026).** Route `/kasir/*` di grup `auth` + `peran:kasir,owner` (owner boleh membuka kasir [Asumsi]); pelanggan 403, tamu → Masuk. View Composer `kasir.*` (`AppServiceProvider`) mengisi `namaKasir` (user login) dan `pesananBaru` (penjualan online/manual berstatus `baru`). Tombol Keluar → `logout`.

**F7 (11 Des):** layout kasir mem-polling `GET /kasir/pesanan/ringkas` (JSON `{baru}`) tiap 15 detik di semua halaman kasir: badge `[data-badge-pesanan]` diperbarui, judul tab diberi `(n)`, bunyi "ding" WebAudio (tanpa file) kalau jumlah bertambah, lalu event `pesanan-baru` (halaman Pesanan memuat ulang daftar kalau tidak sedang membuka detail). Suara baru aktif setelah kasir sekali klik di halaman (aturan browser).

**Sisa**
- Tombol Keluar hanya ada di rail (lg+); di HP/tablet portrait belum ada. Tambahkan saat MODE FRONTEND berikutnya.
- `/kasir/minyak-poin` masih `Route::view` (modul 7), tapi sudah di balik login.

---

## 17. Kasir POS

**Backend selesai (11 Des 2026).** `Kasir\PosController` (index, store), `Kasir\VarianKasirController` (JSON `?q=` / `?ids=`), `Kasir\MemberController` (cari, store), `PenjualanKasirRequest`, `MemberRequest`, `PenjualanService::buatDariKasir()` + `nomorFaktur()`, `App\Support\VarianKasir` (format data varian untuk JS). Test: `tests/Feature/Kasir/PosTest.php`, `MemberTest.php`.
- Grid awal: 30 varian terlaris 30 hari (dilengkapi varian terbaru); varian lain lewat endpoint cari (ketik ≥ 2 huruf, atau Enter untuk barcode/SKU). Keranjang dari sessionStorage dimuat ulang lewat `?ids=` supaya stok/harga terbaru.
- Simpan: harga, subtotal, potongan, total dihitung server; satuan wajib milik varian dan aktif; stok lewat `StokService` (ditolak seluruhnya kalau kurang); snapshot nama+ukuran, satuan, isi, harga, harga modal; poin lewat `PoinService` (minimal tukar, ≤ saldo setelah dikunci, ≤ subtotal); pembayaran langsung `lunas`; `riwayat_status` null → selesai. Faktur `SH-YYYYMMDD-NNNN` (baris terakhir hari itu dikunci; bentrok unique diulang maks 3×).
- Submit ganda: `TokenForm` (token sekali pakai, dilepas lagi kalau gagal). Error server tampil di atas kotak scan; keranjang tetap utuh.
- Sukses → redirect + flash `transaksiBaru` (modal Transaksi Berhasil, tautan Cetak Struk, tautan WA berisi signed URL struk digital).
- Member walk-in disimpan **tanpa password** (kolom `password` nullable khusus A5), peran `pelanggan`, no HP dinormalisasi ke `08…`.

**Sisa / [Keputusan]**
- QRIS/transfer di kasir langsung lunas setelah kasir mencentang "dana sudah masuk" [Asumsi, Hal terbuka #8].
- Uji "dua transaksi bersamaan" di PHPUnit berjalan berurutan; yang paralel sungguhan dijaga `lockForUpdate` di `StokService` / `PoinService` (belum diuji dengan request paralel).
- Gambar QRIS belum ditampilkan di modal bayar (sekarang hanya teks "minta pelanggan memindai QRIS toko di meja kasir").
- Member walk-in yang ingin belanja online perlu password → alur "minta password lewat WA ke owner" (A5) belum ada halamannya.

---

## 18. Struk

**Backend selesai (11 Des 2026).** `Kasir\StrukController`: `kasir()` di `GET /kasir/struk/{penjualan}` (staf, cetak & cetak ulang) dan `digital()` di `GET /struk/{penjualan}` (`struk.digital`, middleware `signed`, tautan `URL::temporarySignedRoute` berlaku **30 hari** [Asumsi]). Kertas 58 mm [Asumsi, Hal terbuka #9].
- Isi dari snapshot `penjualan_detail`; cap DIBATALKAN kalau dibatalkan owner.
- Sisa poin di struk = `saldo_akhir` mutasi `pakai` transaksi itu (cetak ulang tetap sama). Transaksi tanpa pemakaian poin tidak mencetak baris sisa poin.
- Alamat & WA toko dari `pengaturan` (`alamat_toko`, `wa_toko`); baris disembunyikan kalau masih kosong (owner belum mengisi).

**Sisa**
- Isi `alamat_toko` dan `wa_toko` di Pengaturan sebelum demo, supaya kepala struk lengkap.

---

## 19. Pesanan Online (kasir)

**Backend selesai (11 Des 2026).** `Kasir\PesananKasirController` (index, ringkas, status, ongkir, batal) di grup kasir (`peran:kasir,owner`). `{penjualan}` selain kanal online/manual → 404 (transaksi POS tidak diproses di sini). Logika di `PenjualanService::majukanStatus()`, `ubahOngkir()`, `batalkan()`; peta transisi di `App\Support\StatusPesanan`. Data kartu/detail lewat `App\Support\FormatPesanan` (dipakai juga halaman pelanggan). Test: `tests/Feature/Kasir/PesananOnlineTest.php`.
- Index memanggil `batalkanKedaluwarsa()` dulu (aman walau cron belum jalan). Tab baru/disiapkan/jalan/menunggu urut terlama dulu (FIFO), tab Selesai hanya `selesai_pada` hari ini, terbaru dulu. `hitungTab` satu query `groupBy('status')`.
- Status: server menolak loncat, mundur, dan tombol lama (kasir kedua menekan "Mulai Siapkan" yang sudah diproses → error "status sudah berubah"). Baris dikunci (`pembayaran → penjualan`). `diantar` wajib `nama_pengantar`; `selesai` COD wajib centang `uang_diterima` → pembayaran `lunas`; non-COD harus sudah lunas. Setiap langkah menulis `riwayat_status` (`dari_status`, `diubah_oleh`).
- Pengantar: isian bebas + `<datalist>` saran nama yang pernah dipakai 60 hari terakhir **[Asumsi]** (pengantar tidak punya akun).
- Ongkir: hanya `antar`, status `menunggu_pembayaran`/`baru`/`disiapkan`, pembayaran belum `lunas`/`menunggu_verifikasi`. Total + `pembayaran.jumlah` dihitung ulang, alasan masuk `alasan_ongkir` + catatan riwayat.
- Batal: status berjalan apa pun, stok + poin kembali. **Kasir** ditolak kalau transfer/QRIS sudah `lunas` atau `menunggu_verifikasi` (tombol diganti teks "Pembatalan hanya oleh owner"); **owner** yang membuka halaman ini boleh **[Asumsi, Hal terbuka #4]**. Uang dikembalikan di luar sistem.

**Sisa / [Keputusan]**
- **[Keputusan]** Kasir boleh membatalkan pesanan yang sudah dibayar atau tetap hanya owner (sekarang hanya owner).
- Tidak ada aksi "kembalikan ke status sebelumnya" kalau kasir salah tekan; koreksi = batal + pelanggan pesan ulang.
- Daftar dibatasi 100 baris per tab (cukup untuk toko; tambah paginasi kalau perlu).

---

## 20. Minyak & Poin

Tidak ada layar Stitch: dirakit dari pola owner (kartu form + panel samping) dan POS (cari member). Fungsi K2 (setoran), J1 (poin dari setoran), J2b (tukar poin tunai); alur 5.6 dan 5.7.
Atas: cari member (no HP ≥ 4 digit) → kartu member + saldo. Tab `?tab=setoran|tukar` (ganti tab di JS + `history.replaceState`, member tetap terpilih). Kanan (lg+) / bawah (mobile): ringkasan dan aktivitas hari ini.
Potongan belanja pakai poin (J2a) **tidak** di sini, tetapi di Kasir POS (bagian 17).

**Route**
- `GET /kasir/minyak-poin` → `MinyakPoinController@index`.
- `GET /kasir/member/cari?no_hp=` → endpoint JSON yang sama dengan POS. Daftar member baru hanya di POS (halaman ini menautkan ke sana).
- `POST /kasir/setoran-minyak` → `kasir.setoran.store`.
- `POST /kasir/poin/tarik` → `kasir.poin.tarik`.

**Field yang dikirim**
- Setoran: `pelanggan_id`, `sudah_disaring` (1), `berat_gram` (integer, dari input kg berkoma di JS), `status` = diterima|ditolak, `alasan_tolak` (wajib jika ditolak). **Tidak** mengirim nilai/poin: server yang menghitung.
- Tukar: `pelanggan_id`, `poin`, `uang_diserahkan` (1).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$pengaturan` (tarif_minyak_per_kg, nilai_poin_rupiah, minimal_tukar_poin) | tabel `pengaturan` |
| `$memberCari` | endpoint cari member |
| `$setoranHariIni` (created_at, pelanggan_nama, berat_gram, tarif_per_kg, nilai, poin, status, alasan_tolak) | `setoran_minyak` hari ini + `pengguna` |
| `$tukarHariIni` (created_at, pelanggan_nama, poin, nilai_rupiah) | `mutasi_poin` jenis `tarik` hari ini. `nilai_rupiah` **tidak ada kolomnya** → lihat skema di bawah |
| `$ringkasHariIni` | dihitung dari dua koleksi di atas |

**Skema (MODE BACKEND, migration baru)**
- `setoran_minyak.poin` dan `setoran_minyak.nilai_poin_rupiah` (snapshot) sudah ada di skema v2.
- `mutasi_poin.nilai_rupiah` (nullable) sudah ada (**[Diputuskan 9 Des]**): isi untuk `tarik` (rupiah diserahkan) dan `pakai` (potongan).
- `mutasi_poin.setoran_minyak_id` (FK nullable) sudah ada (**[Diputuskan 9 Des]**), dipakai mutasi `dapat`.
- Jangan pakai `pengguna.saldo_minyak` / `mutasi_minyak` (dihapus di v2).

**Service `PoinService` (satu tempat untuk semua perubahan saldo poin)**
- `setor()`: `DB::transaction`; hitung `nilai = berat_gram × tarif_per_kg ÷ 1000`, `poin = floor(nilai ÷ nilai_poin_rupiah)` **[Asumsi]** pembulatan ke bawah (Hal terbuka #12; UI sudah menampilkan catatan saat pecahan). Simpan setoran dengan snapshot tarif, nilai, poin. Jika diterima: `lockForUpdate` `pengguna`, tambah saldo, `mutasi_poin` jenis `dapat` (+poin, `saldo_akhir`). Ditolak: nilai 0, poin 0, tanpa mutasi.
- `tarik()`: `lockForUpdate` `pengguna`; tolak jika `poin < minimal_tukar_poin` atau `poin > saldo_poin`; kurangi saldo, `mutasi_poin` jenis `tarik` (−poin), `dibuat_oleh = kasir`.
- Fungsi `pakai()` (POS/checkout) dan `kembali()` (pembatalan) ada di service yang sama.

**Validasi (FormRequest)**
- Setoran: `pelanggan_id` `required|exists:pengguna,id` + peran `pelanggan`; `berat_gram` `required|integer|between:100,50000` **[Asumsi]** batas 0,1–50 kg; `status` `in:diterima,ditolak`; `sudah_disaring` `accepted_if:status,diterima`; `alasan_tolak` `required_if:status,ditolak|nullable|string|min:5|max:255`.
- Tukar: `poin` `required|integer|min:{minimal_tukar_poin}`; `uang_diserahkan` `accepted`. Cek saldo di service (setelah lock), bukan di FormRequest saja.

**Keamanan & edge case**
- Kasir tidak bisa mengubah tarif/nilai poin (hanya tampil). Server membaca dari `pengaturan` saat simpan; nilai dari klien diabaikan.
- Setoran dan penukaran tidak bisa diedit/dihapus kasir. **[Keputusan]** koreksi oleh owner lewat mutasi `penyesuaian` (halaman owner belum ada).
- Dua kasir menukar poin member yang sama bersamaan → `lockForUpdate` mencegah saldo minus.
- Submit ganda: tombol dikunci JS setelah "Ya, Simpan"; server redirect setelah POST.
- Alasan tolak terlihat pelanggan di halaman Tukar Minyak (K3) → hindari bahasa kasar; teks cepat sudah disediakan.
- Tukar tunai mengurangi uang laci → masuk hitungan "Perkiraan Tunai di Laci" (bagian 21).

---

## 21. Riwayat Hari Ini

**Backend selesai (11 Des 2026).** `Kasir\RiwayatController`: transaksi yang **selesai hari ini** (`selesai_pada`, Asia/Jakarta) kasir + online, termasuk yang kemudian dibatalkan owner (dicoret, tidak dihitung). Pesanan online yang batal sebelum selesai tidak tampil. Semua kasir terlihat dengan nama kasirnya [Asumsi]. `tunaiTukarPoin` = SUM `mutasi_poin.nilai_rupiah` jenis `tarik` hari ini. Tidak ada route batalkan di sisi kasir.

**Sisa / [Keputusan]**
- Filter "hanya transaksi saya" untuk shift bergantian (belum dibuat).
- Perkiraan laci tanpa modal awal; buka/tutup laci di luar rincian fungsi (P3).

---

## 22. Layout Pelanggan

**Backend selesai (11 Des 2026).** View Composer `layouts.pelanggan` (`AppServiceProvider`) mengisi `pelangganLogin` (hanya kalau peran pelanggan), `jumlahKeranjang` (baris session), dan `toko` (`App\Support\Toko::pengaturan()`). Tautan WA di footer hanya tampil kalau `wa_toko` diisi. Flash `status` / error pertama tampil sebagai toast.
- Route publik: `/`, `/produk`, `/produk/{id}`, `/keranjang`, `/tukar-minyak`. `auth` + `peran:pelanggan`: `/checkout`, `/pesanan*`, `/akun*` (kasir/owner 403 di sana, tapi boleh melihat halaman publik **[Asumsi]**).
- `pelanggan/partials/data-dummy.php` **masih dipakai `tukar-minyak`** (modul 7); hapus setelah halaman itu memakai controller.
- `pelanggan/partials/label-status.php` masih label status versi pelanggan; boleh disatukan dengan `App\Support\StatusPesanan` nanti.

---

## 23. Masuk & Daftar

**Backend selesai.** Masuk + keluar (9 Des). Daftar (11 Des): `Auth\DaftarController` + `DaftarRequest` (`POST /daftar`, throttle 6/menit). No HP dinormalisasi ke `08…`; peran dan `aktif` di-set server (`forceFill`), field `peran` dari form diabaikan. Sukses → login, `session()->regenerate()`, `redirect()->intended('/')`. Test: `KatalogAkunTest`.
- Nomor yang sudah ada (termasuk member walk-in tanpa password, A5) ditolak dengan pesan umum yang sama, jadi akun walk-in tidak bisa diambil alih lewat form daftar.

**Sisa / [Keputusan]**
- **[Keputusan]** Alur aktivasi member walk-in untuk belanja online (kasir set password awal, atau OTP WA = P3). Halaman reset password oleh owner belum ada.

---

## 24. Beranda

**Backend selesai (11 Des 2026).** `Pelanggan\KatalogController@beranda`: banner `Banner::tayang()` (bagian 15), kategori (ikon default `shopping_basket`), Paling Laris 8 produk (`App\Support\KatalogPelanggan`: jumlah terjual 30 hari, status `selesai`), pesanan berjalan terbaru milik pelanggan login, info ongkir/minimal/jam dari `pengaturan`.

**Sisa**
- Paling Laris belum di-cache (query ringan untuk data toko; tambah `Cache::remember` kalau lambat di hosting).

---

## 25. Katalog

**Backend selesai (11 Des 2026).** `KatalogController@index`: `q` (maks 100, `LIKE` di-escape; cari nama, merek, ukuran varian, SKU persis), `kategori`, `urut` (laris/termurah/termahal/nama) di query, produk yang stoknya habis diurutkan ke bawah, `paginate(20)->withQueryString()`. Hanya produk aktif yang punya varian + satuan aktif.

---

## 26. Detail Produk

**Backend selesai (11 Des 2026).** `KatalogController@show`; produk tidak ada/nonaktif → 404. Form Tambah ke Keranjang → `POST /keranjang` (`satuan_id`, `jumlah`); harga tidak dikirim dari klien.

---

## 27. Keranjang

**Backend selesai (11 Des 2026).** `App\Support\Keranjang` (session `keranjang` = `[satuan_id => jumlah]`, maks 50 baris) + `Pelanggan\KeranjangController` (index, store, update JSON, destroy JSON). Harga & stok selalu diambil ulang dari DB; baris yang produk/varian/satuannya nonaktif dibuang dengan pesan. Stok dicek lintas satuan varian yang sama (2 dus isi 12 + 7 pcs > stok 30 → ditolak). JS memakai `fetch` + `X-CSRF-TOKEN`, ubah jumlah di-debounce 400 ms.
- Tamu boleh mengisi keranjang; tombol checkout membawa ke Masuk lalu kembali ke checkout (`intended`). Keranjang tamu ikut terbawa setelah login karena session yang sama (Laravel hanya me-regenerate id session).

---

## 28. Checkout

**Backend selesai (11 Des 2026).** `Pelanggan\CheckoutController` + `CheckoutRequest` → `PenjualanService::buatOnline()` (satu `DB::transaction`). Test: `tests/Feature/Pelanggan/CheckoutTest.php`.
- GET: keranjang kosong / jumlah melebihi stok → kembali ke keranjang dengan pesan.
- Server menolak: lewat `jam_pesan_terakhir` atau sebelum `jam_buka`, antar di bawah `minimal_order`, alamat bukan milik user / tanpa pin / di luar `jarak_maks_km`, stok kurang (pesan per barang), poin di bawah minimal / melebihi saldo / melebihi subtotal.
- Server menghitung jarak (Haversine, `App\Support\Toko::jarakKm`), ongkir `ceil(km × tarif / 1000) × 1000` (sama dengan `window.hitungOngkir`), subtotal, potongan, total. Nilai dari klien diabaikan. Snapshot penerima/alamat/lat/lng/jarak (2 desimal).
- Status awal: transfer/QRIS → `menunggu_pembayaran` + `batas_bayar = now + batas_bayar_menit` → halaman Bayar. COD (atau total 0 karena poin) → `baru` → detail pesanan. Total 0 → pembayaran langsung `lunas`.
- Submit ganda: `TokenForm` (token sekali pakai; dipakai ulang → diarahkan ke Pesanan Saya). Keranjang dikosongkan setelah sukses.

**Sisa / [Keputusan]**
- Pembulatan ongkir ke Rp1.000 ke atas **[Asumsi, Hal terbuka #12]**. Tarif per kg (Hal terbuka #1) belum dipakai.
- Jam buka/tutup dibaca setiap hari sama (belum ada hari libur).

---

## 29. Bayar / Unggah Bukti

**Backend selesai (11 Des 2026).** `PesananController@bayar`, `unggahBukti` (`POST /pesanan/{id}/bukti`, throttle 10/menit), `bukti` (stream file milik pesanan itu). Logika `PenjualanService::unggahBukti()`. Test: `PesananTest`.
- `bukti required|file|mimes:jpg,jpeg,png,webp|max:2048`; disimpan di disk `local` (`storage/app/private/bukti-bayar`, nama acak); owner melihatnya lewat Verifikasi (bagian 6). File dihapus lagi kalau service menolak.
- Hanya saat `menunggu_pembayaran`, metode qris/transfer, belum lewat `batas_bayar`, pembayaran `menunggu`/`ditolak`. Sukses → `menunggu_verifikasi`; unggah lagi saat masih dicek ditolak.
- Lewat batas tanpa bukti → dibatalkan (`alasan_batal = Batas waktu bayar habis`, `dibatalkan_oleh` null = sistem), stok + poin kembali. Dua jalur: **lazy** (saat pelanggan/kasir membuka pesanan) dan command `pesanan:batalkan-kedaluwarsa` (scheduler tiap 5 menit, `routes/console.php`). Pesanan yang buktinya sedang dicek (`menunggu_verifikasi`) **tidak** dibatalkan otomatis.
- Setujui pembayaran (bagian 6) sekarang menolak pesanan yang sudah dibatalkan.

**Sisa / [Keputusan]**
- **Hosting:** scheduler butuh satu cron job `* * * * * php /path/artisan schedule:run >> /dev/null 2>&1`. Tanpa cron tetap aman karena jalur lazy, hanya stok tertahan sampai pesanan dibuka.
- **[Keputusan]** Bukti ditolak owner: batas waktu tetap (sekarang) atau diperpanjang.
- Gambar QRIS dari `pengaturan.gambar_qris`; kalau owner belum mengunggah, halaman menampilkan placeholder.

---

## 30. Pesanan Saya + Detail

**Backend selesai (11 Des 2026).** `Pelanggan\PesananController` (index tab berjalan/riwayat `paginate(10)`, show, status JSON, batal, ulang). Semua lewat `pesananMilik()`: `where pelanggan_id = auth()->id()` + kanal online/manual, selain itu **404**. Test: `PesananTest` (A tidak bisa membuka/membatalkan/mengunggah ke pesanan B).
- Detail: timeline dari `riwayat_status`; polling `GET /pesanan/{id}/status` tiap 30 detik selama belum final (berhenti saat tab tersembunyi / modal batal terbuka; reload kalau status berubah).
- Batal oleh pelanggan: status `menunggu_pembayaran` atau `baru` saja **[Asumsi, Hal terbuka #4]**, termasuk saat bukti sedang dicek; ditolak kalau transfer/QRIS sudah lunas. Stok + poin kembali, `riwayat_status` ditulis.
- Lihat Struk (selesai): `URL::temporarySignedRoute('struk.digital', 30 hari)`. Pesan Lagi: isi ulang keranjang dengan barang yang masih dijual (harga/stok terbaru).

**Sisa / [Keputusan]**
- **[Keputusan]** Batal setelah unggah bukti (`menunggu_verifikasi`) tetap diizinkan? Sekarang boleh; refund diurus lewat WA.

---

## 31. Akun & Alamat

**Backend selesai (11 Des 2026).** `Pelanggan\AkunController` (index, store/update/utama/destroy alamat, password) + `AlamatRequest`. Semua aksi lewat `auth()->user()->alamat()->findOrFail()` → alamat orang lain 404. Test: `KatalogAkunTest`.
- Maks 5 alamat **[Asumsi]** (baris user dikunci saat menambah supaya dua submit tidak melewati batas). Alamat pertama otomatis utama; set utama mengosongkan yang lain dalam transaksi; alamat utama tidak bisa dihapus.
- `kembali` hanya `checkout` (whitelist, cegah open redirect). No HP penerima dinormalisasi. Alamat di luar area boleh disimpan (hanya untuk ambil di toko).
- Ganti password: `current_password` + `min:8|confirmed`.

---

## 32. Tukar Minyak (pelanggan)

`pelanggan/tukar-minyak` di `/tukar-minyak`. Fungsi K3, J3. Tamu bisa membaca syarat & tarif (`?tamu=1`); saldo dan riwayat hanya untuk login.
Saldo poin + nomor HP untuk disebut ke kasir → tarif (Rp/kg, poin per kg, minimal tukar) → cara setor (wajib disaring) → cara pakai poin → riwayat `?riwayat=setoran|poin`.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| tarif, nilai poin, minimal tukar | `pengaturan` (`tarif_minyak_per_kg`, `nilai_poin_rupiah`, `minimal_tukar_poin`). Poin per kg = `intdiv(tarif, nilai_poin)` |
| `$setoran` (created_at, berat_gram, tarif_per_kg, nilai, poin, status, alasan_tolak) | `setoran_minyak` milik user, terbaru dulu, paginate |
| `$mutasi` (created_at, jenis, poin bertanda, saldo_akhir, catatan) | `mutasi_poin` milik user, terbaru dulu, paginate |

**[Keputusan]**
- `setoran_minyak.poin` sudah ada di skema v2 (snapshot poin saat setoran).
- Pembulatan poin pecahan: sekarang dibulatkan ke bawah **[Asumsi, Hal terbuka #12]** (mis. 1,3 kg = 10,4 → 10 poin).

**Edge case**
- Saldo yang tampil = `pengguna.saldo_poin`; harus sama dengan `saldo_akhir` mutasi terakhir (cek di test).
- Alasan tolak tampil apa adanya ke pelanggan (lihat bagian 20).

---

## 33. Kelola Kategori

**Backend selesai (11 Des 2026).** `KategoriController` (index, store, update, destroy) + `KategoriRequest`: nama di-trim, `slug = Str::slug(nama)` harus unik (abaikan diri sendiri saat edit; nama yang hanya simbol ditolak), `ikon` hanya dari `KategoriRequest::OPSI_IKON`. Hapus ditolak kalau kategori masih punya produk. Bentrok index unique saat dua simpan bersamaan ditangkap jadi pesan biasa. Test: `tests/Feature/Owner/KategoriTest.php`.
Tidak ada layar Stitch (dirakit dari pola Supplier). Menu "Kategori" di grup Barang (bagian 10).

**Sisa / [Keputusan]**
- Hapus kategori yang masih punya produk sekarang **ditolak** [Asumsi aman]. Kalau mau dipindah massal ke kategori lain, itu fitur baru.
- Ganti nama → slug ikut berubah. CSV lama yang memakai nama lama akan membuat kategori baru saat impor (peringatan sudah tampil di form edit).
- `opname.kategori_id` juga `nullOnDelete`: menghapus kategori kosong mengosongkan label kategori di riwayat opname-nya.
- Urutan tampil di beranda pelanggan masih urut nama (kolom `urutan` = perubahan skema, belum diputuskan).
- Link cepat "+ Kategori baru" di form Tambah/Edit Produk belum dibuat (bisa pakai `?tambah=1`).
- DB `sumber_hemart_v2` per 11 Des belum berisi kategori: jalankan `php artisan db:seed --class=KategoriSeeder` (aman diulang).
