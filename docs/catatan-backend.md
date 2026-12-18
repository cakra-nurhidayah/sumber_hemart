# Catatan Backend — Sumber Hemart

Arsip saran backend dari setiap halaman yang dibuat di MODE FRONTEND.
Saat masuk MODE BACKEND, **baca bagian modul yang sedang dikerjakan saja**, tidak perlu seluruh file.

- Setiap halaman frontend baru → bagiannya ditambahkan di sini (format sama).
- Setelah backend satu halaman selesai → ubah status di indeks, coret/hapus poin yang sudah dikerjakan.
- Isi file ini **saran**, bukan keputusan. Poin bertanda **[Keputusan]** harus diputuskan Cakra dulu.
- Acuan tetap: `CLAUDE.md`, `docs/rincian-fungsi-v2.md`, migration di `database/migrations/` (skema v2).

Terakhir diperbarui: 17 Desember 2026 (revisi kasir & pembayaran, lihat [0d](#0d-revisi-cakra-17-des-2026); asumsi untuk keputusan yang belum terjawab, lihat [0c](#0c-asumsi-keputusan-17-des-2026); ubah harga massal; pesanan manual WA/telepon).

## Indeks

| Halaman | View | URL / route sekarang | Modul backend (urutan) | Status |
|---|---|---|---|---|
| [Kelola Produk](#1-kelola-produk) | `owner/produk` | `/owner/produk` · `owner.produk` | 1. Produk | **Backend selesai** |
| [Tambah Produk](#2-tambah-produk) | `owner/produk-tambah` | `/owner/produk/tambah` · `owner.produk.tambah` | 1. Produk | **Backend selesai** |
| [Edit Produk](#11-edit-produk) | `owner/produk-edit` | `/owner/produk/{id}/edit` · `owner.produk.edit` | 1. Produk | **Backend selesai** |
| [Impor Produk CSV](#3-impor-produk-dari-csv) | `owner/produk-impor` | `/owner/produk/impor` · `owner.produk.impor` | 1. Produk | **Backend selesai** |
| [Ubah Harga Massal](#35-ubah-harga-massal) | `owner/produk-harga` | `/owner/produk/harga` · `owner.produk.harga` | 1. Produk | **Backend selesai** |
| [Barang Masuk](#4-barang-masuk) | `owner/barang-masuk` | `/owner/barang-masuk` · `owner.barang-masuk` | 2. Stok | **Backend selesai** |
| [Stock Opname](#5-stock-opname) | `owner/opname` | `/owner/opname` · `owner.opname` | 2. Stok | **Backend selesai** |
| [Verifikasi Pembayaran](#6-verifikasi-pembayaran) | `kasir/pesanan` (tab Cek Pembayaran) | `/kasir/pesanan?tab=cek` · `kasir.pesanan` | 5. Verifikasi | **Backend selesai** (pindah dari owner 17 Des) |
| [Transaksi](#12-transaksi) | `owner/transaksi` | `/owner/transaksi` · `owner.transaksi` | 3. Kasir (riwayat + batalkan transaksi E9) | **Backend selesai** |
| [Beranda Owner](#7-beranda-owner) | `owner/dashboard` | `/owner` · `owner.dashboard` | 6. Laporan | **Backend selesai** |
| [Laporan](#8-laporan) | `owner/laporan` | `/owner/laporan` · `owner.laporan`, `.ekspor` | 6. Laporan (+ minyak K4, ekspor L7) | **Backend selesai** |
| [Pengaturan Toko](#9-pengaturan-toko) | `owner/pengaturan` | `/owner/pengaturan` · `owner.pengaturan` | Pengaturan (M) + akun staf (A4) | **Backend selesai** |
| [Kelola Kategori](#33-kelola-kategori) | `owner/kategori` | `/owner/kategori` · `owner.kategori` | 1. Produk (bagian B1) | **Backend selesai** |
| [Supplier](#13-supplier) | `owner/supplier` | `/owner/supplier` · `owner.supplier` | 2. Stok (pemasok D5) | **Backend selesai** |
| [Stok Keluar](#14-stok-keluar) | `owner/stok-keluar` | `/owner/stok-keluar` · `owner.stok-keluar` | 2. Stok (D7, D8) | **Backend selesai** |
| [Banner Promosi](#15-banner-promosi) | `owner/banner` | `/owner/banner` · `owner.banner` | 7. Banner (N1, N2) | **Backend selesai** |
| [Pelanggan (owner)](#34-pelanggan-owner) | `owner/pelanggan`, `owner/partials/modal-password` | `/owner/pelanggan` · `owner.pelanggan` | Auth (atur password, aktivasi A5) | **Backend selesai** |
| [Navigasi Owner](#10-navigasi-owner) | `layouts/owner`, `components/owner/sidebar`, `owner/partials/menu-owner.php` | semua halaman owner | Navigasi | **Backend selesai** |
| [Layout Kasir](#16-layout-kasir) | `layouts/kasir`, `kasir/partials/menu-kasir.php` | semua halaman kasir | Navigasi + polling pesanan (F7) | **Backend selesai** |
| [Kasir POS](#17-kasir-pos) | `kasir/pos` | `/kasir` · `kasir.pos` | 3. Kasir (E1–E3, E7, J2) | **Backend selesai** |
| [Struk](#18-struk) | `kasir/struk` | `/kasir/struk/{id}` · `kasir.struk` | 3. Kasir (E4–E6) | **Backend selesai** |
| [Pesanan Online (kasir)](#19-pesanan-online-kasir) | `kasir/pesanan` | `/kasir/pesanan` · `kasir.pesanan` | 4. Pesanan online (G4, I1–I5) | **Backend selesai** |
| [Catat Pesanan WA/Telepon](#36-catat-pesanan-watelepon) | `kasir/pesanan-tambah` | `/kasir/pesanan/tambah` · `kasir.pesanan.tambah` | 4. Pesanan online (F8) | **Backend selesai** |
| [Minyak & Poin](#20-minyak--poin) | `kasir/minyak-poin` | `/kasir/minyak-poin` · `kasir.minyak-poin` | 7. Minyak & poin (K2, J1, J2b) | **Backend selesai** |
| [Riwayat Hari Ini](#21-riwayat-hari-ini) | `kasir/riwayat` | `/kasir/riwayat` · `kasir.riwayat` | 3. Kasir (E9 sisi kasir, E6) | **Backend selesai** |
| [Layout Pelanggan](#22-layout-pelanggan) | `layouts/pelanggan`, `pelanggan/partials/*`, `components/pelanggan/kartu-produk` | semua halaman pelanggan | Navigasi + View Composer | **Backend selesai** |
| [Masuk & Daftar](#23-masuk--daftar) | `auth/masuk`, `auth/daftar`, `layouts/auth` | `/masuk` · `login`, `/daftar` · `register` | Auth (A1, A2) | **Backend selesai** |
| [Beranda](#24-beranda) | `pelanggan/beranda` | `/` · `pelanggan.beranda` | 4. Pesanan online (F1) + 7. Banner (N2) | **Backend selesai** |
| [Katalog](#25-katalog) | `pelanggan/produk` | `/produk` · `pelanggan.produk` | 4. Pesanan online (F1) | **Backend selesai** |
| [Detail Produk](#26-detail-produk) | `pelanggan/produk-detail` | `/produk/{id}` · `pelanggan.produk.detail` | 4. Pesanan online (F2) | **Backend selesai** |
| [Keranjang](#27-keranjang) | `pelanggan/keranjang` | `/keranjang` · `pelanggan.keranjang` | 4. Pesanan online (F3) | **Backend selesai** |
| [Checkout](#28-checkout) | `pelanggan/checkout`, `pelanggan/partials/peta` | `/checkout` · `pelanggan.checkout` | 4. Pesanan online (F4, G1, G2, G5, H1, H2, J2a) | **Backend selesai** |
| [Bayar / Unggah Bukti](#29-bayar--unggah-bukti) | `pelanggan/bayar` | `/pesanan/{id}/bayar` · `pelanggan.bayar` | 5. Verifikasi (H2, H5) | **Backend selesai** |
| [Pesanan Saya + Detail](#30-pesanan-saya--detail) | `pelanggan/pesanan`, `pelanggan/pesanan-detail` | `/pesanan`, `/pesanan/{id}` · `pelanggan.pesanan(.detail)` | 4. Pesanan online (F6, I3, F9) | **Backend selesai** |
| [Akun & Alamat](#31-akun--alamat) | `pelanggan/akun` | `/akun` · `pelanggan.akun` | Auth (A3) + alamat (G1) | **Backend selesai** |
| [Tukar Minyak (pelanggan)](#32-tukar-minyak-pelanggan) | `pelanggan/tukar-minyak` | `/tukar-minyak` · `pelanggan.tukar-minyak` | 7. Minyak & poin (K3, J3) | **Backend selesai** |

Semua menu owner sudah punya halaman (tidak ada lagi label "Segera").
Semua menu kasir juga sudah punya halaman.
Semua halaman pelanggan (P1 + Tukar Minyak P2) dan Masuk/Daftar sudah punya tampilan.
**Backend:** skema v2 diterapkan (lihat [0b](#0b-skema-v2-diterapkan-9-des-2026)). Semua halaman owner + masuk/keluar sudah memakai data nyata (9 Des, branch `backend-owner`). Modul 3 Kasir (POS, struk, riwayat) dan modul 4 Pesanan online (katalog, keranjang, checkout, bayar, pesanan saya, akun & alamat, daftar, pesanan kasir) selesai 11 Des (branch `backend-pesanan`). Modul 7 Minyak & Poin + Tukar Minyak selesai 11 Des (branch `backend-minyak`). **Semua halaman sudah memakai data nyata; tidak ada lagi `Route::view`.** Sisa pekerjaan = poin [Keputusan] di tiap bagian + uji menyeluruh sebelum demo.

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
- Status stok (Habis / Stok Menipis / Aman) dihitung di view Kelola Produk → pindahkan ke accessor `Varian` supaya dipakai ulang (beranda, notifikasi).
- Kode tampilan seperti `OPN-20261208-04` dibentuk dari `created_at` + `id`, tidak disimpan → jadikan accessor.

**Data besar**
- ±2.000 produk. Jangan kirim semua varian ke Blade untuk pencarian/scan; buat satu endpoint JSON pencarian varian (nama/SKU/barcode, limit ~8–20) yang dipakai ulang oleh Barang Masuk, Kasir, dan Opname.
- Eager load (`with([...])`) untuk relasi produk → kategori, satuan, barcode supaya tidak N+1.
- **16 Des 2026:** data DUMMY di semua view owner sudah dihapus. Variabel wajib dikirim controller; kalau lupa, halaman error (bukan menampilkan data palsu).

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
| 2 | Nama kunci pengaturan mengikuti view: `jarak_maks_km`, `minimal_tukar_poin`, `wa_toko` (field `no_telepon` di form owner diganti). Kunci rekening dihapus 17 Des (0d) |
| 3 | `mutasi_poin` + `setoran_minyak_id` (FK) + `nilai_rupiah` |
| 4 | `penjualan.alasan_ongkir` (kolom baru) |
| 5 | Migration bawaan `users` diubah langsung jadi `pengguna`; `password_reset_tokens` tidak dibuat (lupa password lewat WA) |
| 6 | Dari Excel mitra: harga jual = `STORE PRICE`, harga beli = `COSTPRICE IN` (dibulatkan ke rupiah) |
| 7 | `pemasok` + `produk_dipasok`, `cara_bayar` (`tunai`/`tempo`), `aktif`; `nama` tidak unique |
| 8 | Stok awal lewat Stock Opname; kolom `SOH` mitra tidak diimpor (terisi ±283 dari 994 baris, ada nilai janggal) |
| 9 | Sayur/buah segar (sheet `Lembar1`) dan `PAKET PROMO` tidak diimpor dulu (satuan belum jelas, tidak ada tabel bundel) |
| 10 | Impor CSV: `ukuran` opsional (diambil dari nama jika polanya jelas), SKU otomatis jika kosong, tambah kolom `harga_beli` |

Juga masuk skema: `kategori.ikon`, `stok_keluar_detail.harga_beli`, `setoran_minyak.poin` + `nilai_poin_rupiah`, tabel `banner`, metode bayar tanpa `saldo_minyak`. Sengaja tanpa tabel: daftar pengantar (kunci `daftar_pengantar` di `pengaturan`, 0d), notifikasi (dihitung), riwayat harga.

**Data mitra** (Excel di luar repo: `HARGA JUAL SUMBER HEMART HPP.xlsx`, `DATA SUPPLIER.xlsx`)
- ±994 baris produk di 19 sheet; posisi kolom sama (PLU, DESCRIPTION, SOH, COSTPRICE EXC/IN, …, STORE PRICE di kolom ke-15, GRAB PRICE, KOMPETITOR).
- 306 baris tanpa PLU; isian sampah (`done`, `BARU`); ±35 PLU muncul di dua sheet. Sebagian PLU tersimpan sebagai angka (16 PLU 12 digit, mungkin kehilangan 0 di depan).
- Tidak ada SKU dan tidak ada kolom ukuran (ukuran ada di nama, mis. `MILKU CAIR COKLAT BTL 200ML_1C12P`; `_1C12P` = 1 karton isi 12, hanya ±40 baris).
- Harga Grab, harga kompetitor, dan kolom promo tidak disimpan (promo = Hal terbuka #5).
- 33 kontak supplier; beberapa sales per perusahaan; satu entri dobel (CV JAYA "BOMA" = Unilever "Boma").
- Nilai seeder `minimal_order` 0 (17 Des, 0d) dan `jarak_maks_km` 10 ikut dummy owner **[Asumsi]**.

---

## 0c. Asumsi keputusan (17 Des 2026)

Cakra meminta semua keputusan yang belum terjawab diisi asumsi dulu. **Semua isi bagian ini [Asumsi], bukan jawaban mitra.**
Yang bertanda **(tanya mitra)** wajib dikonfirmasi ke Kak Prasetya sebelum website dipakai toko.

**Kebijakan toko**
- **(tanya mitra)** Pembatalan: pesanan yang sudah dibayar hanya dibatalkan owner, tanpa batas waktu. Ongkir kembali kalau barang belum diantar. Uang dikembalikan di luar sistem.
- **(tanya mitra)** Barang tidak lengkap: kasir menghubungi pelanggan; kalau tidak sepakat, pesanan dibatalkan lalu dibuat ulang.
- **(tanya mitra)** Pembayaran QRIS online dan di toko dicek kasir (0d). Kasir harus bisa melihat notifikasi uang masuk.
- **(tanya mitra)** Jam pesanan online 07.00–20.00 setiap hari, tanpa hari libur.
- **(tanya mitra)** Tanpa minimal belanja antar (0d), jarak maksimal 10 km.
- Ongkir barang berat: tarif per kg Rp0, kasir mengoreksi ongkir manual.
- Rencengan: isi diketik per produk; barcode hanya diisi kalau berbeda dari eceran (kode yang sama ditolak).
- Sayur segar dan paket promo tidak dijual di website dulu. Diskon, kasbon, dan kedaluwarsa tidak dibuat.
- Stok minimum diisi owner; kalau kosong, peringatan baru muncul saat stok habis. Struk untuk printer 58 mm.

**Aturan sistem**
- Ongkir dibulatkan ke atas ke Rp1.000. Poin dibulatkan ke bawah, berat setoran 0,1–50 kg.
- Bukti ditolak → pelanggan mendapat minimal 60 menit sejak ditolak untuk unggah ulang (bagian 6 dan 29).
- Pelanggan tidak bisa membatalkan saat buktinya sedang dicek (bagian 30).
- QRIS hanya muncul kalau gambar QRIS sudah diisi (bagian 28).
- Omzet = harga barang saja. Impor produk melewati SKU lama. Kategori yang berisi produk tidak bisa dihapus.
- Struk digital 30 hari, maksimal 5 alamat, nama pengantar tidak tampil ke pelanggan, staf tidak bisa checkout.
- Saat nilai poin diubah, cukup catatan di layar. Opname dilakukan di luar jam ramai.

**Ditunda (tidak dikerjakan sebelum demo)**
- Filter "transaksi saya", batalkan stok keluar, riwayat harga, tabel notifikasi, pengaman edit bersamaan, urutan kategori,
  tautan banner ke IG/WA, mengurangi barang di pesanan, halaman kartu stok, riwayat poin per member, isian deskripsi produk.

---

## 0d. Revisi Cakra (17 Des 2026)

Keputusan Cakra, menggantikan bagian lain yang berbeda. Tidak ada perubahan skema database.

| Hal | Sekarang |
|---|---|
| Minimal belanja antar | `minimal_order` = 0 → berapa pun diantar, ongkir tetap dibayar. Owner masih bisa mengisinya; kalau > 0 teks dan pengecekannya muncul lagi. **Database lama harus diubah manual di Pengaturan** (seeder tidak menimpa) |
| Transfer bank (H3) | Dihapus dari checkout, POS, catat pesanan, dan Pengaturan; server menolak `metode=transfer`. Online: COD + QRIS. Kasir: tunai + QRIS. Enum `transfer` di database dan labelnya dibiarkan untuk transaksi lama |
| Pengantar (I5) | Dropdown di kasir dari `pengaturan.daftar_pengantar` (satu nama per baris, diisi owner). Server menolak nama di luar daftar. Daftar kosong → kasir mengetik bebas |
| Alasan ongkir | Opsional; perubahan tetap tercatat di `riwayat_status`. Alasan **pembatalan** tetap wajib |
| Centang dihapus | Daftar siap-siap, "uang sudah diterima" (COD), dan "dana QRIS sudah masuk" (POS). Centang di Minyak & Poin tetap ada |
| COD selesai | Tombol "Uang Diterima & Selesai" = pembayaran `lunas`. Konsekuensi: salah tekan tidak bisa dibatalkan kasir |
| Cek pembayaran QRIS (H4) | Dari owner ke **kasir**: tab Cek Pembayaran (bagian 6). Nama kasir penerima tampil di Transaksi, Laporan (Per Kasir), dan ekspor |
| Ekspor laporan (L7) | `GET /owner/laporan/ekspor`, CSV |
| Beranda owner | Kartu "Transaksi" → "Transaksi Hari Ini" |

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
- **17 Des 2026:** pembaca CSV pindah ke `App\Support\BacaCsv` (dipakai juga Ubah Harga Massal). Angka sekarang dibaca ketat: `18,000` = 18.000 dan `18500.00` = 18.500 (dulu terbaca 18 dan 1.850.000); yang ambigu seperti `18.50` masuk baris bermasalah.

---

## 4. Barang Masuk

**Backend selesai (9 Des 2026).** `BarangMasukController` + `StokService` (jenis `masuk`, `harga_beli` diperbarui) + `TokenForm` (cegah submit ganda). Cari varian lewat `owner.varian.cari` (JSON). Test: `StokTest`.
- **17 Des 2026:** "+ Supplier baru" dibuka di tab baru. Saat owner kembali ke tab ini, daftar supplier dimuat ulang dan yang baru langsung terpilih; isian form tidak hilang (`owner/partials/supplier-tab-baru`, dipakai juga Stok Keluar).

---

## 5. Stock Opname

**Backend selesai (9 Des 2026).** `OpnameController`: satu draf aktif (dikunci), snapshot stok sistem, simpan draf, setujui (alasan wajib per selisih, selisih lewat `StokService` jenis `opname`), batal. Detail dikirim sebagai `detail_json` (hindari batas `max_input_vars`).

**Keputusan**
- **[Keputusan]** Tetap ada risiko selisih kalau barang terjual saat sedang dihitung; sarankan opname di luar jam ramai.

---

## 6. Verifikasi Pembayaran

**Dipindah dari owner ke kasir (17 Des 2026, keputusan Cakra).** Halaman `owner/verifikasi`, `VerifikasiController`, dan menunya dihapus. Sekarang tab **Cek Pembayaran** di Pesanan Online kasir (bagian 19). Owner tetap bisa membantu lewat "Buka Kasir".

- Route: `PATCH /kasir/pesanan/{id}/bayar/terima` (`kasir.pesanan.bayar.terima`), `.../bayar/tolak`, dan `GET /kasir/bukti-bayar/{bukti}` (`kasir.bukti-bayar`, disk privat, hanya kasir dan owner).
- Terima → pembayaran `lunas`, pesanan `menunggu_pembayaran → baru`, `kasir_id` + `diverifikasi_oleh` = kasir yang menekan. Tolak (alasan 5–255 karakter) → `ditolak`, pelanggan bisa mengunggah lagi.
- Baris dikunci: dua kasir menekan bersamaan, yang kedua ditolak. `bukti_id` ikut dikirim; kalau sementara itu ada bukti baru, server menolak supaya bukti barunya dilihat dulu.
- **`penjualan.kasir_id` = kasir yang menerima pembayaran** (POS: yang melayani; QRIS online: yang menerima; COD: yang menekan "Uang Diterima & Selesai"). Pencatat pesanan WA tetap ada di `riwayat_status`. Pesanan online yang selesai sebelum perubahan ini kosong → tampil "Kasir belum tercatat" di Laporan.
- Bukti yang belum dicek: pesanannya belum bisa dibatalkan siapa pun (tolak buktinya dulu). Setelah lunas, pembatalan tetap hanya owner karena uangnya harus dikembalikan.
- Bukti ditolak → `batas_bayar` = yang lebih lama antara batas semula dan 60 menit dari sekarang **[Asumsi]** (`PenjualanService::MENIT_UNGGAH_ULANG`).
- File bukti tidak ada → tampil peringatan, bukan gambar contoh.
- Test: `PesananOnlineTest`, `PesananManualTest`, `TransaksiTest`.

**Syarat di toko (tanya mitra):** kasir harus bisa melihat uang masuk (aplikasi/notifikasi QRIS atau soundbox). Kalau hanya HP owner yang menerima notifikasi, kasir cuma bisa melihat foto, dan foto bisa diedit.

---

## 7. Beranda Owner

**Backend selesai (9 Des 2026).** `DashboardController` (invokable) memakai `LaporanService` yang sama dengan Laporan: penjualan & transaksi hari ini (selesai), pesanan online berjalan, stok menipis/habis, grafik 7 hari, 5 terlaris hari ini, 5 pesanan online terbaru. Test: `LaporanTest`.

**Keputusan**
- Notifikasi sekarang **dihitung** (stok menipis, pesanan baru), tanpa tabel dan tanpa status "sudah dibaca". **[Keputusan]** perlu tabel notifikasi atau cukup begini.

---

## 8. Laporan

**Backend selesai (9 Des 2026).** `LaporanController` + `LaporanService`. Semua tab dirender sekaligus. Rentang query rusak/masa depan → default; dibatasi 92 hari (harian) / 24 bulan (bulanan). Test: `LaporanTest`.

**Asumsi yang dipakai (bisa diubah)**
- Hanya penjualan `selesai`, tanggal acuan `selesai_pada`. Zona waktu `Asia/Jakarta` (`config/app.php`).
- Omzet = `subtotal` barang (ongkir dan potongan poin tidak dihitung). **Keputusan 16 Des 2026:** Transaksi memakai definisi yang sama, ongkir & potongan poin disebut terpisah di bawah kartu. Tanggal acuan tetap beda: Transaksi `created_at`, Laporan `selesai_pada`. Laba kotor hanya dari item yang punya `harga_modal`; sisanya tampil sebagai "N item belum punya harga beli".
- Kanal `manual` digabung ke "Online". Per metode dihitung dari `pembayaran.jumlah` (status lunas), jadi termasuk ongkir dan sudah dikurangi potongan poin (ada keterangannya di kartu).
- Terlaris: "30 Hari" = 30 hari terakhir. Minyak "Bulan Ini" = sejak tanggal 1. Poin ditukar = pakai + tarik − kembali.

**Ekspor (L7, 17 Des 2026).** Tombol "Ekspor Laporan" memakai form filter yang sama (`formaction`), jadi mengikuti tanggal dan kanal. `LaporanController::ekspor()` → `LaporanService::barisEkspor()` → `BacaCsv::tulis()` (pemisah `;`, BOM, pengaman rumus Excel). Satu baris per transaksi `selesai` + baris TOTAL yang sama dengan kartu ringkasan. Modal/laba kosong = ada barang tanpa harga modal. Hanya tab Penjualan. Ada kolom Kasir.

**Per Kasir (17 Des 2026).** `LaporanService::perKasir()`: jumlah transaksi, tunai + COD, QRIS, dan total uang per `penjualan.kasir_id`, ikut filter tanggal dan kanal. Totalnya sama dengan Per Metode Bayar.

**Sisa**
- Tab minyak baru berisi data setelah modul minyak & poin (kasir) dibuat.
- Kalau lambat: cache ringkasan bulanan; index `penjualan(status, selesai_pada)` belum ada (yang ada `kanal, selesai_pada`).

---

## 9. Pengaturan Toko

**Backend selesai (9 Des 2026).** `PengaturanController`: 5 form (`toko`, `ongkir`, `pengantar`, `pembayaran`, `poin`) dengan FormRequest masing-masing, QRIS nama acak (form Pembayaran hanya QRIS sejak 17 Des), tambah kasir (peran dipaksa `kasir`), aktif/nonaktif kasir (nonaktif menghapus sesinya). `peran` & `aktif` tidak lagi di `$fillable` User. Field `no_telepon` diganti `wa_toko`. Test: `PengaturanTest`.

**Sisa / keputusan**
- Mengubah `nilai_poin_rupiah` mengubah nilai rupiah saldo poin pelanggan yang sudah ada → **[Keputusan]** apakah perlu konfirmasi tambahan (sekarang hanya catatan di UI).
- **[Keputusan]** Tarif per kg & batas berat motor/mobil (Hal terbuka #1); pembulatan poin & ongkir (Hal terbuka #12).
- Reset password kasir: tombol "Atur Password" di Akun Staf (bagian 34).
- Konfirmasi password (`password.confirm`) sebelum mengubah pengaturan sensitif belum dipasang.

---

## 10. Navigasi Owner

Tidak ada layar Stitch. Cakra memilih "Contoh B" (menu dikelompokkan) pada 9 Des 2026; konfirmasi ke owner masih menyusul.
- **Laptop:** sidebar 13 menu: **Utama** (Beranda, Transaksi, Buka Kasir), **Barang** (Produk, Kategori, Supplier, Barang Masuk, Stok Keluar, Opname), **Lainnya** (Laporan, Pelanggan, Banner, Pengaturan).
- **HP & tablet:** nav bawah Beranda, Transaksi, Produk, Laporan, Lainnya (sheet berisi 9 menu sisanya).
- Menu Kategori ditambah 11 Des 2026 (bagian 33).

**Backend selesai (9 Des 2026).** Menu dan badge Verifikasi dihapus 17 Des (bagian 6). Nama & inisial user login di sidebar. Tombol Keluar di sidebar dan sheet Lainnya. Semua route owner di grup `auth` + `peran:owner`.

**Sisa**
- `menu-owner.php` masih di-`include` dari layout (boleh tetap; pindah ke config hanya kalau perlu).
- **16 Des 2026:** menu "Buka Kasir" → `/kasir`. Di layout kasir, owner melihat menu ke-5 "Owner" untuk kembali (`menu-kasir.php`). Logo toko menggantikan ikon di sidebar.

---

## 11. Edit Produk

**Backend selesai (9 Des 2026).** `ProdukController@edit/update` memakai `ProdukService::simpan()` yang sama dengan Tambah; isian lama dipulihkan saat validasi gagal; id varian/satuan dicek milik produk ini.

**Keputusan**
- Dua owner/tab mengedit bersamaan: yang terakhir menang. **[Keputusan]** cukup atau perlu cek `updated_at` (optimistic lock).
- **[Keputusan]** Riwayat perubahan harga (siapa/kapan) belum ada di skema; perlu tabel baru kalau dibutuhkan.

---

## 12. Transaksi

**Backend selesai (9 Des 2026).** `TransaksiController`: filter rentang/kanal/status/cari di query (cari faktur pakai prefix), ringkasan per status, `paginate(20)`, panel detail. Batalkan oleh owner lewat `PenjualanService::batalkan()`: lock baris, hanya status `selesai`, stok kembali (`kartu_stok` jenis `batal`), poin kembali (`PoinService`, mutasi `kembali`), `riwayat_status` ditulis. Test: `TransaksiTest`.
- **17 Des 2026:** tombol "Cetak Ulang Struk" di panel detail (`kasir.struk?cetak=1`, tab baru), untuk transaksi yang pernah selesai.

**Keputusan**
- **[Keputusan]** Batas waktu pembatalan oleh owner (sekarang tanpa batas).
- **[Keputusan]** Pesanan online selesai dibatalkan: ongkir ikut dikembalikan atau tidak (Hal terbuka #4). Uang tidak dikembalikan sistem.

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
- Rasio gambar **16:9, disarankan 1280×720 px** (keputusan 16 Des, sebelumnya 3:1); rasio lain diterima dengan peringatan dan terpotong di beranda.

**Keputusan**
- **[Keputusan]** Tautan ke Instagram/WA → whitelist domain kalau dibutuhkan.
- **[Keputusan]** Urutan boleh sama (tie-breaker `id`); `diubah_oleh` belum ada, label kartu memakai pembuat.
- `$opsiTautan` di view masih path statis (`/tukar-minyak`, `/produk`); ganti `route()` kalau path pelanggan berubah.

---

## 16. Layout Kasir

**Backend selesai (11 Des 2026).** Route `/kasir/*` di grup `auth` + `peran:kasir,owner` (owner boleh membuka kasir [Asumsi]); pelanggan 403, tamu → Masuk. View Composer `kasir.*` (`AppServiceProvider`) mengisi `namaKasir` (user login) dan `pesananBaru` (penjualan online/manual berstatus `baru`). Tombol Keluar → `logout`.

**F7 (11 Des):** layout kasir mem-polling `GET /kasir/pesanan/ringkas` (JSON `{baru}`) tiap 15 detik di semua halaman kasir: badge `[data-badge-pesanan]` diperbarui, judul tab diberi `(n)`, bunyi "ding" WebAudio (tanpa file) kalau jumlah bertambah, lalu event `pesanan-baru` (halaman Pesanan memuat ulang daftar kalau tidak sedang membuka detail). Suara baru aktif setelah kasir sekali klik di halaman (aturan browser).

**Sisa**
- Tombol Keluar ada di rail (lg+) dan di menu bawah HP (17 Des); keduanya minta konfirmasi. Owner yang membuka kasir melihat tombol "Owner" di tempat itu.
- Badge pesanan memakai atribut `hidden` (bukan kelas `hidden`, yang kalah oleh `inline-flex` komponen badge).

---

## 17. Kasir POS

**Backend selesai (11 Des 2026).** `Kasir\PosController` (index, store), `Kasir\VarianKasirController` (JSON `?q=` / `?ids=`), `Kasir\MemberController` (cari, store), `PenjualanKasirRequest`, `MemberRequest`, `PenjualanService::buatDariKasir()` + `nomorFaktur()`, `App\Support\VarianKasir` (format data varian untuk JS). Test: `tests/Feature/Kasir/PosTest.php`, `MemberTest.php`.
- Grid awal: 30 varian terlaris 30 hari (dilengkapi varian terbaru); varian lain lewat endpoint cari (ketik ≥ 2 huruf, atau Enter untuk barcode/SKU). Keranjang dari sessionStorage dimuat ulang lewat `?ids=` supaya stok/harga terbaru.
- Simpan: harga, subtotal, potongan, total dihitung server; satuan wajib milik varian dan aktif; stok lewat `StokService` (ditolak seluruhnya kalau kurang); snapshot nama+ukuran, satuan, isi, harga, harga modal; poin lewat `PoinService` (minimal tukar, ≤ saldo setelah dikunci, ≤ subtotal); pembayaran langsung `lunas`; `riwayat_status` null → selesai. Faktur `SH-YYYYMMDD-NNNN` (baris terakhir hari itu dikunci; bentrok unique diulang maks 3×).
- Submit ganda: `TokenForm` (token sekali pakai, dilepas lagi kalau gagal). Error server tampil di atas kotak scan; keranjang tetap utuh.
- Sukses → redirect + flash `transaksiBaru` (modal Transaksi Berhasil, tautan Cetak Struk, tautan WA berisi signed URL struk digital).
- Member walk-in disimpan **tanpa password** (kolom `password` nullable khusus A5), peran `pelanggan`, no HP dinormalisasi ke `08…`.

**Sisa / [Keputusan]**
- QRIS di kasir langsung lunas saat kasir menekan Selesaikan; layar mengingatkan cek dana masuk dulu [Asumsi, Hal terbuka #8].
- Uji "dua transaksi bersamaan" di PHPUnit berjalan berurutan; yang paralel sungguhan dijaga `lockForUpdate` di `StokService` / `PoinService` (belum diuji dengan request paralel).
- Gambar QRIS di modal bayar diambil dari `pengaturan.gambar_qris` (11 Des); kalau owner belum mengunggah, tampil teks "pindai QRIS di meja kasir". Unggah QRIS di Pengaturan sebelum demo.
- Member walk-in yang ingin belanja online minta password ke toko → owner mengaturnya (bagian 34).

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

**Backend selesai (11 Des 2026).** `Kasir\PesananKasirController` (index, ringkas, status, ongkir, batal, setujuiBayar, tolakBayar, bukti) di grup kasir (`peran:kasir,owner`). `{penjualan}` selain kanal online/manual → 404 (transaksi POS tidak diproses di sini). Logika di `PenjualanService::majukanStatus()`, `ubahOngkir()`, `batalkan()`; peta transisi di `App\Support\StatusPesanan`. Data kartu/detail lewat `App\Support\FormatPesanan` (dipakai juga halaman pelanggan). Test: `tests/Feature/Kasir/PesananOnlineTest.php`.
- Index memanggil `batalkanKedaluwarsa()` dulu (aman walau cron belum jalan). Tab cek/baru/disiapkan/jalan/menunggu urut terlama dulu (FIFO), tab Selesai hanya `selesai_pada` hari ini, terbaru dulu. `hitungTab` satu query `groupBy('status')` + satu hitungan bukti yang belum dicek (dikeluarkan dari tab Menunggu Bayar). Badge dan polling = pesanan baru + bukti yang perlu dicek (`Penjualan::antreanKasir()`).
- Status: server menolak loncat, mundur, dan tombol lama (kasir kedua menekan "Mulai Siapkan" yang sudah diproses → error "status sudah berubah"). Baris dikunci (`pembayaran → penjualan`). `diantar` wajib `nama_pengantar` dari daftar owner; `selesai` COD → pembayaran `lunas`; non-COD harus sudah lunas. Setiap langkah menulis `riwayat_status` (`dari_status`, `diubah_oleh`).
- Pengantar: dropdown dari `Toko::pengantar()` (bagian 0d). Isiannya di kartu Pengantar, terhubung ke `#form-status` lewat atribut `form`.
- Tampilan (17 Des, gambar Cakra): sidebar diam, daftar dan detail di-scroll terpisah; detail satu kolom: alamat → daftar barang → pengantar → total harga; tombol aksi menempel di bawah. Di HP/tablet daftar dan detail bergantian.
- Ongkir: hanya `antar`, status `menunggu_pembayaran`/`baru`/`disiapkan`, pembayaran belum `lunas`/`menunggu_verifikasi`. Total + `pembayaran.jumlah` dihitung ulang, alasan (opsional) masuk `alasan_ongkir` + catatan riwayat.
- Batal: status berjalan apa pun, stok + poin kembali. Bukti belum dicek (`menunggu_verifikasi`) → ditolak untuk semua. QRIS sudah `lunas` → kasir ditolak (tombol diganti teks); **owner** yang membuka halaman ini boleh **[Asumsi, Hal terbuka #4]**. Uang dikembalikan di luar sistem.

**Sisa / [Keputusan]**
- **[Keputusan]** Kasir boleh membatalkan pesanan yang sudah dibayar atau tetap hanya owner (sekarang hanya owner).
- Tidak ada aksi "kembalikan ke status sebelumnya" kalau kasir salah tekan; koreksi = batal + pelanggan pesan ulang.
- **17 Des 2026:** pesanan manual (bagian 36) berlabel "WA/Telepon". Selama belum dibayar, kasir bisa mengirim tagihan lewat WA dan mengunggah bukti. Pesanan manual bisa tanpa pin → `jarak_km` null.
- Daftar dibatasi 100 baris per tab (cukup untuk toko; tambah paginasi kalau perlu).

---

## 20. Minyak & Poin

**Backend selesai (11 Des 2026).** `Kasir\MinyakPoinController` (index, setor, tarik) + `SetoranMinyakRequest`, `TarikPoinRequest`; logika di `PoinService::setor()` dan `tarik()` (keduanya lewat `mutasi()` yang mengunci saldo). Route: `GET /kasir/minyak-poin`, `POST /kasir/setoran-minyak` (`kasir.setoran.store`), `POST /kasir/poin/tarik` (`kasir.poin.tarik`). Cari member memakai endpoint POS `kasir.member.cari`. Test: `tests/Feature/Kasir/MinyakPoinTest.php`.
- Setoran: kasir hanya mengirim member, `berat_gram` (0,1–50 kg **[Asumsi]**), status, centang disaring, alasan tolak. Server membaca tarif & nilai poin dari `pengaturan` saat itu dan menyimpan snapshot (`tarif_per_kg`, `nilai`, `nilai_poin_rupiah`, `poin`); nilai/poin dari klien diabaikan. `poin = floor(nilai ÷ nilai_poin_rupiah)` **[Asumsi, Hal terbuka #12]**. Diterima → mutasi `dapat` (+poin, `setoran_minyak_id`, catatan "Setoran minyak X kg"). Ditolak → nilai 0, poin 0, tanpa mutasi. Diterima wajib centang disaring.
- Setoran sangat kecil (mis. 0,1 kg = Rp800) tercatat diterima dengan 0 poin, tanpa mutasi.
- Tukar tunai: minimal `minimal_tukar_poin`, ≤ saldo (dicek setelah lock), centang uang diserahkan; mutasi `tarik` (−poin, `nilai_rupiah`, `dibuat_oleh`). Ikut terhitung "tunai keluar" di Riwayat Hari Ini (bagian 21).
- Hanya member peran pelanggan yang aktif. `TokenForm` mencegah klik ganda/refresh mencatat dua kali. Setelah simpan (atau validasi gagal) member yang sama tetap terpilih dengan saldo terbaru.

**Sisa / [Keputusan]**
- **[Keputusan]** Koreksi setoran/penukaran yang salah: kasir tidak bisa mengedit/menghapus; perlu halaman owner untuk mutasi `penyesuaian` (belum ada).
- **[Keputusan]** Pembulatan poin pecahan (sekarang ke bawah) dan batas berat 0,1–50 kg.

---

## 21. Riwayat Hari Ini

**Backend selesai (11 Des 2026).** `Kasir\RiwayatController`: transaksi yang **selesai hari ini** (`selesai_pada`, Asia/Jakarta) kasir + online, termasuk yang kemudian dibatalkan owner (dicoret, tidak dihitung). Pesanan online yang batal sebelum selesai tidak tampil. Semua kasir terlihat dengan nama kasirnya [Asumsi]. `tunaiTukarPoin` = SUM `mutasi_poin.nilai_rupiah` jenis `tarik` hari ini. Tidak ada route batalkan di sisi kasir.

**Sisa / [Keputusan]**
- **[Keputusan]** Filter "hanya transaksi saya" untuk shift bergantian: pesanan online tidak punya `kasir_id`, dan uang COD dipegang pengantar. Perlu diputuskan dulu (a) online ikut kasir yang menyelesaikan atau tidak, (b) ringkasan laci ikut tersaring atau tetap seluruh toko.
- Perkiraan laci tanpa modal awal; buka/tutup laci di luar rincian fungsi (P3).

---

## 22. Layout Pelanggan

**Backend selesai (11 Des 2026).** View Composer `layouts.pelanggan` (`AppServiceProvider`) mengisi `pelangganLogin` (hanya kalau peran pelanggan), `alamatUtama` (teks alamat utama, null = tamu / belum ada), `jumlahKeranjang` (baris session), dan `toko` (`App\Support\Toko::pengaturan()`). Tautan WA di footer hanya tampil kalau `wa_toko` diisi. Flash `status` / error pertama tampil sebagai toast.
- Route publik: `/`, `/produk`, `/produk/{id}`, `/keranjang`, `/tukar-minyak`. `auth` + `peran:pelanggan`: `/checkout`, `/pesanan*`, `/akun*` (kasir/owner 403 di sana, tapi boleh melihat halaman publik **[Asumsi]**).
- **Desain ulang 16 Des 2026** (acuan foto mitra "frontend user", branch `frontend-pelanggan`, tahap 1 dari 7): logo mitra `public/images/logo-sumber-hemart.png`, kanvas putih khusus pelanggan (`DESIGN.md` = mint; disetujui, owner/kasir tetap mint), kartu putih diberi garis tepi dari `<main>`.
  - Menu HP: Beranda, Kategori, Keranjang, Pesanan, Akun. Tukar Minyak dibuka dari kartu di Beranda dan Akun; di laptop tetap ada di baris menu. `active_nav` baru: `kategori` (katalog + detail produk).
  - Tidak ada lonceng notifikasi karena belum ada sumber datanya.
- `pelanggan/partials/data-dummy.php` sudah dihapus (11 Des); semua halaman pelanggan memakai controller.
- `pelanggan/partials/label-status.php` masih label status versi pelanggan; boleh disatukan dengan `App\Support\StatusPesanan` nanti.

---

## 23. Masuk & Daftar

**Backend selesai.** Masuk + keluar (9 Des). Daftar (11 Des): `Auth\DaftarController` + `DaftarRequest` (`POST /daftar`, throttle 6/menit). No HP dinormalisasi ke `08…`; peran dan `aktif` di-set server (`forceFill`), field `peran` dari form diabaikan. Sukses → login, `session()->regenerate()`, `redirect()->intended('/')`. Test: `KatalogAkunTest`.
- Nomor yang sudah ada (termasuk member walk-in tanpa password, A5) ditolak dengan pesan umum yang sama, jadi akun walk-in tidak bisa diambil alih lewat form daftar.
- **Desain ulang 16 Des 2026** (tahap 6): `layouts/auth` memakai logo toko, laptop dua kolom (panel merek | form). Dipakai semua peran, jadi login owner/kasir ikut berubah. Field dan route tetap.

**Sisa / [Keputusan]**
- Lupa password dan aktivasi member walk-in: owner lewat menu Pelanggan (bagian 34).

---

## 24. Beranda

**Backend selesai (11 Des 2026).** `Pelanggan\KatalogController@beranda`: banner `Banner::tayang()` (bagian 15), kategori (ikon default `shopping_basket`), Paling Laris 8 produk (`App\Support\KatalogPelanggan`: jumlah terjual 30 hari, status `selesai`), pesanan berjalan terbaru milik pelanggan login, info ongkir/minimal/jam dari `pengaturan`.

**Desain ulang 16 Des 2026** (tahap 2): kategori bulat (urut `id`), banner 16:9 (laptop: info toko di sampingnya, panah kalau banner > 1), "Paling Laris" jadi "Produk Pilihan" (datanya tetap terlaris 30 hari). Kartu produk: satu ukuran + satu satuan → `POST /keranjang` langsung (jumlah 1); selain itu tombol ke detail. Test: `KatalogAkunTest`.
- URL disk `public` di `config/filesystems.php` sekarang `/storage` (relatif domain, bukan `APP_URL`), karena gambar 404 saat dibuka lewat `127.0.0.1:8000`. Kalau aplikasi dipasang di subfolder hosting, nilai ini harus disesuaikan.

**Sisa**
- Produk Pilihan belum di-cache (query ringan untuk data toko; tambah `Cache::remember` kalau lambat di hosting).

---

## 25. Katalog

**Backend selesai (11 Des 2026).** `KatalogController@index`: `q` (maks 100, `LIKE` di-escape; cari nama, merek, ukuran varian, SKU persis), `kategori`, `urut` (laris/termurah/termahal/nama) di query, produk yang stoknya habis diurutkan ke bawah, `paginate(20)->withQueryString()`. Hanya produk aktif yang punya varian + satuan aktif.

**Desain ulang 16 Des 2026** (tahap 3): kategori di samping kiri (laptop) / chip geser (HP), tautan "Hapus pencarian". Ganti kategori membuang `page` dari URL (dulu kategori baru bisa terbuka di halaman kosong).

---

## 26. Detail Produk

**Backend selesai (11 Des 2026).** `KatalogController@show`; produk tidak ada/nonaktif → 404. Form Tambah ke Keranjang → `POST /keranjang` (`satuan_id`, `jumlah`); harga tidak dikirim dari klien.

**Desain ulang 16 Des 2026** (tahap 3): foto utuh (`object-contain`), label stok, `deskripsi` tampil kalau diisi; `$kategori` sekarang membawa `ikon`.
- **[Keputusan]** Form produk owner belum punya isian `deskripsi`, jadi bagian "Tentang Produk" baru muncul kalau isian itu ditambahkan.

---

## 27. Keranjang

**Backend selesai (11 Des 2026).** `App\Support\Keranjang` (session `keranjang` = `[satuan_id => jumlah]`, maks 50 baris) + `Pelanggan\KeranjangController` (index, store, update JSON, destroy JSON). Harga & stok selalu diambil ulang dari DB; baris yang produk/varian/satuannya nonaktif dibuang dengan pesan. Stok dicek lintas satuan varian yang sama (2 dus isi 12 + 7 pcs > stok 30 → ditolak). JS memakai `fetch` + `X-CSRF-TOKEN`, ubah jumlah di-debounce 400 ms.
- Tamu boleh mengisi keranjang; tombol checkout membawa ke Masuk lalu kembali ke checkout (`intended`). Keranjang tamu ikut terbawa setelah login karena session yang sama (Laravel hanya me-regenerate id session).

**Desain ulang 16 Des 2026** (tahap 4): `Keranjang::baris()` menambah `foto` (URL, null = tampil ikon) dan `ikon` kategori; komponen `pelanggan/foto-produk`. Request ubah/hapus dikirim berurutan (isi keranjang ada di session, request bersamaan bisa saling menimpa), dan tombol checkout menunggu perubahan jumlah terakhir tersimpan.

---

## 28. Checkout

**Backend selesai (11 Des 2026).** `Pelanggan\CheckoutController` + `CheckoutRequest` → `PenjualanService::buatOnline()` (satu `DB::transaction`). Test: `tests/Feature/Pelanggan/CheckoutTest.php`.
- GET: keranjang kosong / jumlah melebihi stok → kembali ke keranjang dengan pesan.
- Server menolak: lewat `jam_pesan_terakhir` atau sebelum `jam_buka`, antar di bawah `minimal_order`, alamat bukan milik user / tanpa pin / di luar `jarak_maks_km`, stok kurang (pesan per barang), poin di bawah minimal / melebihi saldo / melebihi subtotal.
- Server menghitung jarak (Haversine, `App\Support\Toko::jarakKm`), ongkir `ceil(km × tarif / 1000) × 1000` (sama dengan `window.hitungOngkir`), subtotal, potongan, total. Nilai dari klien diabaikan. Snapshot penerima/alamat/lat/lng/jarak (2 desimal).
- Status awal: QRIS → `menunggu_pembayaran` + `batas_bayar = now + batas_bayar_menit` → halaman Bayar. COD (atau total 0 karena poin) → `baru` → detail pesanan. Total 0 → pembayaran langsung `lunas`.
- Submit ganda: `TokenForm` (token sekali pakai; dipakai ulang → diarahkan ke Pesanan Saya). Keranjang dikosongkan setelah sukses.
- **Desain ulang 16 Des 2026** (tahap 4): tombol Ambil/Antar, kartu metode bayar (COD, QRIS), ringkasan berfoto. `$item` menambah `foto` dan `ikon`. Nama field form tidak berubah.
- Pesan toko tutup di halaman checkout dibedakan (17 Des 2026): sebelum `jam_buka` → "belum dibuka, bisa pesan mulai pukul …"; lewat `jam_pesan_terakhir` → "sudah ditutup, pesan lagi besok".
- **17 Des 2026:** QRIS hanya tampil kalau `gambar_qris` sudah diisi (`Toko::metodeOnline()`), dan server menolak yang tidak tersedia. **Unggah QRIS di Pengaturan sebelum demo**, kalau tidak pelanggan hanya melihat COD.

**Sisa / [Keputusan]**
- Pembulatan ongkir ke Rp1.000 ke atas **[Asumsi, Hal terbuka #12]**. Tarif per kg (Hal terbuka #1) belum dipakai.
- Jam buka/tutup dibaca setiap hari sama (belum ada hari libur).

---

## 29. Bayar / Unggah Bukti

**Backend selesai (11 Des 2026).** `PesananController@bayar`, `unggahBukti` (`POST /pesanan/{id}/bukti`, throttle 10/menit), `bukti` (stream file milik pesanan itu). Logika `PenjualanService::unggahBukti()`. Test: `PesananTest`.
- `bukti required|file|mimes:jpg,jpeg,png,webp|max:2048`; disimpan di disk `local` (`storage/app/private/bukti-bayar`, nama acak); kasir melihatnya di tab Cek Pembayaran (bagian 6). File dihapus lagi kalau service menolak.
- Hanya saat `menunggu_pembayaran`, metode qris, belum lewat `batas_bayar`, pembayaran `menunggu`/`ditolak`. Sukses → `menunggu_verifikasi`; unggah lagi saat masih dicek ditolak.
- Lewat batas tanpa bukti → dibatalkan (`alasan_batal = Batas waktu bayar habis`, `dibatalkan_oleh` null = sistem), stok + poin kembali. Dua jalur: **lazy** (saat pelanggan/kasir membuka pesanan) dan command `pesanan:batalkan-kedaluwarsa` (scheduler tiap 5 menit, `routes/console.php`). Pesanan yang buktinya sedang dicek (`menunggu_verifikasi`) **tidak** dibatalkan otomatis.
- Setujui pembayaran (bagian 6) sekarang menolak pesanan yang sudah dibatalkan.

**Sisa / [Keputusan]**
- **Hosting:** scheduler butuh satu cron job `* * * * * php /path/artisan schedule:run >> /dev/null 2>&1`. Tanpa cron tetap aman karena jalur lazy, hanya stok tertahan sampai pesanan dibuka.
- Bukti ditolak: batas waktu diperpanjang minimal 60 menit (17 Des, bagian 6).
- Gambar QRIS dari `pengaturan.gambar_qris`; kalau belum diisi owner, halaman meminta pelanggan menghubungi toko dulu.
- **Desain ulang 16 Des 2026** (tahap 5): laptop dua kolom (cara bayar | unggah bukti). Controller dan field tidak berubah.

---

## 30. Pesanan Saya + Detail

**Backend selesai (11 Des 2026).** `Pelanggan\PesananController` (index tab berjalan/riwayat `paginate(10)`, show, status JSON, batal, ulang). Semua lewat `pesananMilik()`: `where pelanggan_id = auth()->id()` + kanal online/manual, selain itu **404**. Test: `PesananTest` (A tidak bisa membuka/membatalkan/mengunggah ke pesanan B).
- **Desain ulang 16 Des 2026** (tahap 5, keputusan tim): halaman detail jadi **Lacak Pesanan**, tanpa peta dan **tanpa nama pengantar** (kasir tetap mengisinya untuk toko). Nama langkah di `pelanggan/partials/label-status.php`, nilai `status` di database tidak berubah:
  - Pesanan Diterima (`created_at`) → Pembayaran Berhasil (`baru`) → Pesanan Dikemas (`disiapkan`) → Pesanan Diantar (`diantar`) → Pesanan Telah Sampai (`selesai`).
  - COD: tanpa Pembayaran Berhasil, `baru` = Pesanan Diterima. Ambil di toko: Siap Diambil (`siap_diambil`) → Sudah Diambil (`selesai`).
  - Semua langkah, termasuk Pembayaran Berhasil, diubah kasir.
- Detail: timeline dari `riwayat_status`; polling `GET /pesanan/{id}/status` tiap 30 detik selama belum final (berhenti saat tab tersembunyi / modal batal terbuka; reload kalau status berubah).
- Batal oleh pelanggan: status `menunggu_pembayaran` atau `baru` saja **[Asumsi, Hal terbuka #4]**; ditolak kalau bukti QRIS sedang dicek atau sudah lunas (17 Des), pelanggan diminta menghubungi toko. Stok + poin kembali, `riwayat_status` ditulis.
- Lihat Struk (selesai): `URL::temporarySignedRoute('struk.digital', 30 hari)`. Pesan Lagi: isi ulang keranjang dengan barang yang masih dijual (harga/stok terbaru).

---

## 31. Akun & Alamat

**Backend selesai (11 Des 2026).** `Pelanggan\AkunController` (index, store/update/utama/destroy alamat, password) + `AlamatRequest`. Semua aksi lewat `auth()->user()->alamat()->findOrFail()` → alamat orang lain 404. Test: `KatalogAkunTest`.
- Maks 5 alamat **[Asumsi]** (baris user dikunci saat menambah supaya dua submit tidak melewati batas). Alamat pertama otomatis utama; set utama mengosongkan yang lain dalam transaksi; alamat utama tidak bisa dihapus.
- `kembali` hanya `checkout` (whitelist, cegah open redirect). No HP penerima dinormalisasi. Alamat di luar area boleh disimpan (hanya untuk ambil di toko).
- Ganti password: `current_password` + `min:8|confirmed`.
- **Desain ulang 16 Des 2026** (tahap 6): laptop dua kolom (profil, poin, pesanan | alamat, password, keluar). Panel password terbuka sendiri kalau ada error password. Data controller tetap.

---

## 32. Tukar Minyak (pelanggan)

**Backend selesai (11 Des 2026).** `Pelanggan\TukarMinyakController@index` (route publik `pelanggan.tukar-minyak`). Tamu/staf melihat syarat & tarif dari `pengaturan`; pelanggan login melihat saldo (`pengguna.saldo_poin`) dan riwayat milik sendiri saja (`where pengguna_id = auth id`): tab `?riwayat=setoran|poin`, hanya tab aktif yang di-query, `paginate(10)`. Test: `tests/Feature/Pelanggan/TukarMinyakTest.php` (riwayat orang lain tidak tampil; saldo = `saldo_akhir` mutasi terakhir).
- Alasan tolak tampil apa adanya ke pelanggan (teks cepat di kasir sudah sopan).
- **Desain ulang 16 Des 2026** (tahap 6): pelanggan login di laptop melihat info di kiri dan riwayat di kanan. Data controller tetap.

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

---

## 34. Pelanggan (owner)

**Backend selesai (16 Des 2026).** `Owner\PelangganController`: `index` (`?q=` nama / nomor HP, `?status=belum` = belum punya password, `paginate(20)`) dan `password` (`PUT /owner/pengguna/{id}/password`, `AturPasswordRequest`). Tidak ada layar Stitch (pola Supplier). Test: `tests/Feature/Owner/PelangganTest.php`.
- Dipakai untuk lupa password dan aktivasi member walk-in (A5, `password` null). Tombol yang sama ada di Pengaturan → Akun Staf untuk kasir.
- **Keputusan 16 Des 2026:** hanya owner, karena poin bernilai uang. Kalau owner ingin kasir juga boleh, itu perubahan otorisasi.
- **Koreksi Poin** (`POST /owner/pelanggan/{id}/poin`, `KoreksiPoinRequest`, `PoinService::koreksi()`): tambah/kurangi + alasan wajib → mutasi `penyesuaian`, alasan terlihat pelanggan. Saldo tidak bisa minus, token form mencegah klik ganda, khusus owner. Berat minyak di Laporan dan "Tunai keluar" kasir tidak ikut berubah.
- Tombol "Tukar Poin" (aktif kalau saldo ≥ `minimal_tukar_poin`) membuka `/kasir/minyak-poin?tab=tukar&member={id}` dengan pelanggan itu sudah terpilih; penukaran tetap lewat `PoinService::tarik()` supaya tercatat di `mutasi_poin`.
- Akun berperan owner ditolak (403). Setelah diganti: semua sesi akun itu dihapus dan `remember_token` diganti.
- Password acak dibuat di browser, dikirim sekali, disimpan sebagai hash, tidak pernah ditampilkan lagi.

**Sisa**
- Tidak ada catatan siapa/kapan password diatur, dan pelanggan tidak dipaksa menggantinya saat login pertama (keduanya butuh kolom baru).
- Owner lupa password sendiri belum ada alurnya (reset lewat server).

---

## 35. Ubah Harga Massal

**Backend selesai (17 Des 2026).** `Owner\HargaMassalController` + `HargaMassalService`, pola sama dengan Impor CSV (unggah → pratinjau → simpan). Khusus owner. Tidak ada layar Stitch (pola Impor Produk). Test: `tests/Feature/Owner/HargaMassalTest.php`.
- Tombol "Ubah Harga" di Kelola Produk. File daftar harga bisa diunduh dulu (`owner.produk.harga.unduh`), diubah di Excel, lalu diunggah lagi.
- Kolom wajib `sku`, `satuan`, `harga`; kolom lain diabaikan. Baris dicocokkan dari SKU + nama satuan.
- Pratinjau menandai harga yang berubah ≥ 50% atau di bawah harga beli. Tidak ditolak, owner yang memutuskan.
- Harga yang diubah orang lain setelah pratinjau dilewati, tidak ditimpa. Hasil periksa disimpan di `storage/app/private/harga/{token}.json`, sekali pakai.

**Sisa**
- Tidak ada riwayat harga (ditunda, bagian 0c). Harga di transaksi lama tetap aman karena di-snapshot.

---

## 36. Catat Pesanan WA/Telepon

**Backend selesai (17 Des 2026).** `Kasir\PesananManualController` (create, store, bukti) + `PesananManualRequest` → `PenjualanService::buatManual()` (F8). Penyimpanan pesanan online dan manual memakai method yang sama (`simpanPesanan()`). Tidak ada layar Stitch (pola POS + Checkout). Test: `tests/Feature/Kasir/PesananManualTest.php`.
- `kanal = manual`, `kasir_id` = pencatat, `pelanggan_id` opsional (member dipilih dari nomor HP; pesanannya muncul di Pesanan Saya). Harga dan total dihitung server, stok dipotong saat disimpan.
- Setelah tersimpan alurnya sama dengan pesanan online: COD → `baru`; QRIS → `menunggu_pembayaran`.
- Bukti bayar diunggah kasir di detail pesanan (`POST /kasir/pesanan/{id}/bukti`, hanya kanal manual, aturan file sama dengan bagian 29), lalu pindah ke tab Cek Pembayaran untuk dicek uang masuknya.
- Ongkir: dengan pin → otomatis; kasir boleh mengisi nilai lain (alasan opsional); di luar `jarak_maks_km` ditolak. Tanpa pin → diisi kasir.

**[Asumsi]**
- Minimal order antar berlaku kalau owner mengisinya (> 0). `jam_pesan_terakhir` tidak dicek karena kasir yang memutuskan.
- Poin tidak bisa dipakai di pesanan manual.

**Sisa**
- Tautan pendek Google Maps (`maps.app.goo.gl`) tidak memuat koordinat; kasir membukanya dulu lalu menyalin koordinat.
- Tanpa pin, jarak maksimal tidak bisa dicek sistem.
