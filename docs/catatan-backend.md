# Catatan Backend — Sumber Hemart

Arsip saran backend dari setiap halaman yang dibuat di MODE FRONTEND.
Saat masuk MODE BACKEND, **baca bagian modul yang sedang dikerjakan saja**, tidak perlu seluruh file.

- Setiap halaman frontend baru → bagiannya ditambahkan di sini (format sama).
- Setelah backend satu halaman selesai → ubah status di indeks, coret/hapus poin yang sudah dikerjakan.
- Isi file ini **saran**, bukan keputusan. Poin bertanda **[Keputusan]** harus diputuskan Cakra dulu.
- Acuan tetap: `CLAUDE.md`, `docs/rincian-fungsi-v2.md`, migration di `database/migrations/` (skema v2).

Terakhir diperbarui: 9 Desember 2026 (skema v2 diterapkan lewat migration, lihat bagian 0b).

## Indeks

| Halaman | View | URL / route sekarang | Modul backend (urutan) | Status |
|---|---|---|---|---|
| [Kelola Produk](#1-kelola-produk) | `owner/produk` | `/owner/produk` · `owner.produk` | 1. Produk | Frontend selesai |
| [Tambah Produk](#2-tambah-produk) | `owner/produk-tambah` | `/owner/produk/tambah` · `owner.produk.tambah` | 1. Produk | Frontend selesai |
| [Edit Produk](#11-edit-produk) | `owner/produk-edit` | `/owner/produk/{id}/edit` · `owner.produk.edit` | 1. Produk | Frontend selesai |
| [Impor Produk CSV](#3-impor-produk-dari-csv) | `owner/produk-impor` | `/owner/produk/impor` · `owner.produk.impor` | 1. Produk | Frontend selesai |
| [Barang Masuk](#4-barang-masuk) | `owner/barang-masuk` | `/owner/barang-masuk` · `owner.barang-masuk` | 2. Stok | Frontend selesai |
| [Stock Opname](#5-stock-opname) | `owner/opname` | `/owner/opname` · `owner.opname` | 2. Stok | Frontend selesai |
| [Verifikasi Pembayaran](#6-verifikasi-pembayaran) | `owner/verifikasi` | `/owner/verifikasi` · `owner.verifikasi` | 5. Verifikasi | Frontend selesai |
| [Transaksi](#12-transaksi) | `owner/transaksi` | `/owner/transaksi` · `owner.transaksi` | 3. Kasir (riwayat + batalkan transaksi E9) | Frontend selesai |
| [Beranda Owner](#7-beranda-owner) | `owner/dashboard` | `/owner` · `owner.dashboard` | 6. Laporan | Frontend selesai |
| [Laporan](#8-laporan) | `owner/laporan` | `/owner/laporan` · `owner.laporan` | 6. Laporan (+ minyak K4) | Frontend selesai |
| [Pengaturan Toko](#9-pengaturan-toko) | `owner/pengaturan` | `/owner/pengaturan` · `owner.pengaturan` | Pengaturan (M) + akun staf (A4) | Frontend selesai |
| [Supplier](#13-supplier) | `owner/supplier` | `/owner/supplier` · `owner.supplier` | 2. Stok (pemasok D5) | Frontend selesai |
| [Stok Keluar](#14-stok-keluar) | `owner/stok-keluar` | `/owner/stok-keluar` · `owner.stok-keluar` | 2. Stok (D7, D8) | Frontend selesai |
| [Banner Promosi](#15-banner-promosi) | `owner/banner` | `/owner/banner` · `owner.banner` | 7. Banner (N1, N2) | Frontend selesai |
| [Navigasi Owner](#10-navigasi-owner) | `layouts/owner`, `components/owner/sidebar`, `owner/partials/menu-owner.php` | semua halaman owner | Navigasi | Frontend selesai |
| [Layout Kasir](#16-layout-kasir) | `layouts/kasir`, `kasir/partials/menu-kasir.php` | semua halaman kasir | Navigasi + polling pesanan (F7) | Frontend selesai |
| [Kasir POS](#17-kasir-pos) | `kasir/pos` | `/kasir` · `kasir.pos` | 3. Kasir (E1–E3, E7, J2) | Frontend selesai |
| [Struk](#18-struk) | `kasir/struk` | `/kasir/struk/{id}` · `kasir.struk` | 3. Kasir (E4–E6) | Frontend selesai |
| [Pesanan Online (kasir)](#19-pesanan-online-kasir) | `kasir/pesanan` | `/kasir/pesanan` · `kasir.pesanan` | 4. Pesanan online (G4, I1–I5) | Frontend selesai |
| [Minyak & Poin](#20-minyak--poin) | `kasir/minyak-poin` | `/kasir/minyak-poin` · `kasir.minyak-poin` | 7. Minyak & poin (K2, J1, J2b) | Frontend selesai |
| [Riwayat Hari Ini](#21-riwayat-hari-ini) | `kasir/riwayat` | `/kasir/riwayat` · `kasir.riwayat` | 3. Kasir (E9 sisi kasir, E6) | Frontend selesai |
| [Layout Pelanggan](#22-layout-pelanggan) | `layouts/pelanggan`, `pelanggan/partials/*`, `components/pelanggan/kartu-produk` | semua halaman pelanggan | Navigasi + View Composer | Frontend selesai |
| [Masuk & Daftar](#23-masuk--daftar) | `auth/masuk`, `auth/daftar`, `layouts/auth` | `/masuk` · `login`, `/daftar` · `register` | Auth (A1, A2) | Frontend selesai |
| [Beranda](#24-beranda) | `pelanggan/beranda` | `/` · `pelanggan.beranda` | 4. Pesanan online (F1) + 7. Banner (N2) | Frontend selesai |
| [Katalog](#25-katalog) | `pelanggan/produk` | `/produk` · `pelanggan.produk` | 4. Pesanan online (F1) | Frontend selesai |
| [Detail Produk](#26-detail-produk) | `pelanggan/produk-detail` | `/produk/{id}` · `pelanggan.produk.detail` | 4. Pesanan online (F2) | Frontend selesai |
| [Keranjang](#27-keranjang) | `pelanggan/keranjang` | `/keranjang` · `pelanggan.keranjang` | 4. Pesanan online (F3) | Frontend selesai |
| [Checkout](#28-checkout) | `pelanggan/checkout`, `pelanggan/partials/peta` | `/checkout` · `pelanggan.checkout` | 4. Pesanan online (F4, G1, G2, G5, H1–H3, J2a) | Frontend selesai |
| [Bayar / Unggah Bukti](#29-bayar--unggah-bukti) | `pelanggan/bayar` | `/pesanan/{id}/bayar` · `pelanggan.bayar` | 5. Verifikasi (H2, H3, H5) | Frontend selesai |
| [Pesanan Saya + Detail](#30-pesanan-saya--detail) | `pelanggan/pesanan`, `pelanggan/pesanan-detail` | `/pesanan`, `/pesanan/{id}` · `pelanggan.pesanan(.detail)` | 4. Pesanan online (F6, I3, F9) | Frontend selesai |
| [Akun & Alamat](#31-akun--alamat) | `pelanggan/akun` | `/akun` · `pelanggan.akun` | Auth (A3) + alamat (G1) | Frontend selesai |
| [Tukar Minyak (pelanggan)](#32-tukar-minyak-pelanggan) | `pelanggan/tukar-minyak` | `/tukar-minyak` · `pelanggan.tukar-minyak` | 7. Minyak & poin (K3, J3) | Frontend selesai |

Semua menu owner sudah punya halaman (tidak ada lagi label "Segera").
Semua menu kasir juga sudah punya halaman.
Semua halaman pelanggan (P1 + Tukar Minyak P2) dan Masuk/Daftar sudah punya tampilan.
**Backend:** skema v2 sudah diterapkan (migration + seeder), lihat [0b](#0b-skema-v2-diterapkan-9-des-2026). Modul berikutnya: 1. Produk.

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

Stitch: "Kelola Produk dekstop" · Modul 1 (produk/varian/satuan/barcode).

**Route yang perlu dibuat**
- `GET /owner/produk` → `ProdukController@index` (ganti `Route::view`).
- Link "Edit" per varian → `route('owner.produk.edit', produk_id)#varian-{id}`. Dummy belum punya `produk_id`, jadi sementara memakai id varian; controller wajib mengirim `produk_id`.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$kategori` | `Kategori::orderBy('nama')` |
| `$varian` (+ produk, satuan[], barcode[]) | `Varian` join produk, kategori, satuan, barcode; `paginate(10)` |
| `$totalVarian`, `$halamanAwal`, `$halamanAkhir` | paginator: `total()`, `firstItem()`, `lastItem()` |

**Saran**
- Pencarian & filter sekarang JS di sisi klien (hanya data satu halaman). Ubah jadi `<form method="GET">` dengan `q` dan `kategori_id`, pakai `withQueryString()` di paginator.
- Footer paginasi statis → ganti `{{ $varian->links() }}` atau view paginasi custom yang mengikuti desain.
- Cari juga ke tabel `barcode` (scan barcode di kolom cari harus ketemu).

---

## 2. Tambah Produk

Stitch: "Tambah Produk dekstop" · Modul 1. Komponen: `x-owner.varian-form-card`, `x-owner.satuan-form-row`.

**Route yang perlu dibuat**
- `POST /owner/produk` → `owner.produk.store` (form multipart).

**Field yang dikirim**
- `nama` (wajib, ≤200), `merek` (≤100), `kategori_id` (wajib), `foto` (PNG/JPG, ≤2 MB).
- `varian[v][ukuran|sku|stok_minimum|berat_gram]`
- `varian[v][satuan][s][utama|nama|isi|harga|barcode]` — `utama=1` untuk satuan pertama; satuan eceran `isi` readonly 1.

**Validasi (FormRequest)**
- Minimal 1 varian; tiap varian minimal 1 satuan; tepat satu satuan `utama` per varian.
- `sku` unik di tabel `varian` **dan** tidak dobel di dalam request yang sama.
- `barcode` unik di tabel `barcode` dan tidak dobel antar baris di request (scan bisa tak sengaja dobel).
- `satuan.nama` in `eceran,rencengan,dus`; tidak boleh dobel dalam satu varian. Eceran → `isi` = 1. `isi` integer ≥ 1.
- `harga` buang titik dulu → integer ≥ 1.
- `foto`: `image|mimes:jpg,jpeg,png|max:2048`, simpan dengan nama acak (`store()`), bukan nama asli file.

**Saran**
- Simpan produk + varian + satuan + barcode dalam satu `DB::transaction`.
- Form ini tidak punya input stok → stok awal 0, diisi lewat Barang Masuk atau Stock Opname (supaya tercatat di kartu stok; **[Diputuskan 9 Des]** stok awal data mitra lewat Stock Opname). Tidak ada input `harga_beli` juga; terisi dari barang masuk pertama.
- Ukuran produk wajib tampil di nama/keranjang/struk → `ukuran` sebaiknya wajib.
- **[Keputusan]** Isi rencengan dan apakah barcodenya beda dari eceran (Hal terbuka #10); data berat per produk (Hal terbuka #2).

---

## 3. Impor Produk dari CSV

Stitch: "Impor Produk dari CSV dekstop" (hanya langkah 2; langkah 1 & 3 dirakit dari pola halaman lain). Komponen: `x-owner.stepper`.

**Alur yang disarankan**
`GET unggah` → `POST file` (parsing + validasi) → simpan hasil → `GET pratinjau` → `POST impor` (hanya baris valid) → `GET hasil`.
Sekarang langkah dibaca dari `?langkah=unggah|pratinjau|hasil` (demo saja, hapus nanti).

**Route yang perlu dibuat**
- `owner.produk.impor.pratinjau` (POST file), `owner.produk.impor.simpan` (POST), unduh template CSV (GET).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$ringkasan` (nama_file, total, valid, bermasalah) | hasil parsing |
| `$pratinjau` (10 baris pertama) | hasil parsing |
| `$bermasalah` (baris, nama_produk, ukuran, sku, alasan) | hasil validasi per baris |
| `$hasil` (berhasil, dilewati, …) | hasil proses impor |
| `$kolomCsv` | format kolom: template + kolom `harga_beli` (opsional); `sku` dan `ukuran` jadi opsional, SKU dibuat otomatis jika kosong (**[Diputuskan 9 Des]**, sesuaikan view di modul produk). Data mitra dikonversi dari Excel ke CSV ini, lihat bagian 0b |

**Validasi & edge case**
- File: `mimes:csv,txt|max:5120`. Validasi tipe di server (frontend hanya cek ekstensi).
- Excel Indonesia sering menyimpan CSV dengan pemisah `;` dan ada BOM UTF-8 → deteksi delimiter & buang BOM.
- Per baris: kolom wajib kosong, harga bukan angka, ukuran kosong, barcode dobel (di dalam file **dan** di database), SKU dobel.
- 2.000 baris jangan disimpan utuh di session (cookie/session bisa membengkak) → simpan hasil parsing di file sementara/cache dengan token, session cukup simpan token.
- Proses impor dalam transaksi, insert per chunk.
- **[Keputusan]** SKU yang sudah ada: lewati, atau perbarui (upsert)? Kategori yang belum ada: buat otomatis atau tandai bermasalah?

---

## 4. Barang Masuk

Stitch: "Barang Masuk dekstop" · Modul 2 (stok). Form + riwayat dalam satu halaman.

**Route yang perlu dibuat**
- `POST /owner/barang-masuk` → `owner.barang-masuk.store`.
- Endpoint JSON pencarian varian (lihat bagian 0).

**Field yang dikirim**
- `pemasok_id`, `tanggal`, `catatan` (≤255)
- `detail[i][varian_id|jumlah|harga_beli]` — `jumlah` dan `harga_beli` **per satuan terkecil (pcs)**.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$pemasok` (id, nama, kontak, no_hp) | `Pemasok::orderBy('nama')` |
| `$varianCari` (id, nama, ukuran, sku, barcode[], stok, harga_beli) | **endpoint JSON**, jangan dari Blade |
| `$riwayatBarangMasuk` (+ detail[]) | `barang_masuk` + pemasok + pengguna + detail + varian, dipaginasi |

**Validasi (FormRequest)**
- `pemasok_id` exists; `tanggal` date, `before_or_equal:today` (atribut `max` di HTML mudah diakali).
- `detail` minimal 1; `varian_id` exists; `jumlah` integer ≥ 1; `harga_beli` buang titik → integer ≥ 0.
- Varian sama dikirim dua baris (mis. lewat request manual) → gabungkan atau tolak.

**Saran**
- Simpan lewat service stok: tambah `varian.stok`, tulis `kartu_stok` jenis `masuk` (`ref_tipe=barang_masuk`), perbarui `varian.harga_beli`.
- Hanya owner.
- Submit ganda = stok masuk dua kali → wajib dicegah di server.
- Penerimaan per dus perlu konversi ke pcs (dikali `satuan.isi`) — sekarang frontend hanya menerima pcs.
- Link "+ Supplier baru" di atas dropdown membuka `/owner/supplier?tambah=1` (bagian 13). Isian form barang masuk hilang kalau owner pindah halaman → **[Keputusan]** buka di tab baru atau terima risikonya.

---

## 5. Stock Opname

Stitch: "Stock Opname dekstop" · Modul 2 (stok). Mulai sesi + hitung + setujui + riwayat dalam satu halaman. Pratinjau tanpa sesi: `?sesi=kosong` (hapus nanti).

**Route yang perlu dibuat**
- `POST /owner/opname` → `owner.opname.store` (buat sesi draf + `opname_detail` berisi snapshot `stok_sistem`).
- `PUT /owner/opname/{opname}` → `owner.opname.update`, tombol kirim `aksi=draf` atau `aksi=setujui`.
- `POST /owner/opname/{opname}/batal` → `owner.opname.batal` (status `batal`, stok tidak diubah).

**Field yang dikirim**
- Mulai sesi: `cakupan` (`semua`/`kategori`), `kategori_id` (kosong = seluruh toko), `catatan`.
- Update: `detail[{opname_detail.id}][stok_fisik|alasan]`, `aksi`.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$kategori` | `Kategori::orderBy('nama')` |
| `$sesiAktif` | `opname` berstatus `draf` (null → tampil form Mulai Sesi) |
| `$detailOpname` (id, varian_id, nama, ukuran, sku, barcode[], kategori_id, stok_sistem, stok_fisik, alasan) | `opname_detail` + varian + produk + barcode |
| `$riwayatOpname` (+ jumlah_item, selisih[]) | `opname` status `disetujui`/`batal` + detail yang selisih |

**Penting: jangan set `stok = stok_fisik`**
`stok_sistem` difoto saat sesi dimulai, padahal kasir tetap berjualan. Menimpa stok dengan angka fisik akan menghapus penjualan selama opname.
→ Terapkan **selisih** (`stok_fisik − stok_sistem`) lewat service stok, `kartu_stok` jenis `opname` (`ref_tipe=opname`). Tolak kalau hasil minus.
**[Keputusan]** Tetap ada risiko selisih kalau barang terjual saat sedang dihitung; sarankan opname di luar jam ramai.

**Validasi & keamanan**
- Pastikan setiap id di `detail[...]` milik sesi yang diproses (cegah IDOR).
- Sesi harus berstatus `draf`; tolak setujui/batal kedua kali (`lockForUpdate` pada baris `opname`).
- `stok_fisik` integer ≥ 0 atau null (null = belum dihitung, tidak disesuaikan).
- `alasan` wajib jika selisih ≠ 0 dan `aksi=setujui`, ≤255.
- Mulai sesi: tolak kalau masih ada sesi `draf` **[Asumsi: maksimal satu]**; `kategori_id` wajib jika `cakupan=kategori`.
- Hanya owner. Isi `disetujui_oleh`, `disetujui_pada` saat disetujui.

**Skema**
- `opname.disetujui_pada` di dump: `NOT NULL DEFAULT current_timestamp ON UPDATE` → artefak, harus `nullable`.
- Ambang warna selisih (±3 kuning, lebih merah) masih hardcode di view → bisa jadi kunci `pengaturan`.

---

## 6. Verifikasi Pembayaran

Stitch: "Verifikasi Pembayaran Desktop" / "mobile" · Modul 5. Komponen: `x-owner.verification-card`, `x-owner.proof-lightbox`, `x-owner.reject-modal`. *(Halaman dibuat sebelum arsip ini ada; catatan ringkas.)*

**Route yang perlu dibuat**
- Setujui dan tolak pembayaran (TODO di `verification-card` dan `reject-modal`). Tolak mengirim `pembayaran_id` + `alasan_tolak` (wajib, ≤255).

**Data dummy → sumber**
- `$pembayaranAntrean`: `pembayaran` status `menunggu_verifikasi`, metode `qris`/`transfer`, + `bukti_bayar`, `penjualan`, `penjualan_detail`, `pengguna`.
- Waktu relatif ("12 menit lalu") dari `pembayaran.dibayar_pada`/`created_at`.
- `$notifications`.

**Saran**
- Bukti bayar berisi data pribadi → simpan di disk privat, tampilkan lewat route yang dicek otorisasinya, bukan URL publik `Storage::url`.
- Dua klik / dua tab: kunci baris pembayaran, proses hanya jika masih `menunggu_verifikasi`.
- Setujui → pesanan `menunggu_pembayaran` → `baru`.
- **[Keputusan]** Setelah ditolak: pelanggan boleh unggah ulang, atau pesanan dibatalkan (stok & poin kembali)? Siapa yang memverifikasi (Hal terbuka #8).

---

## 7. Beranda Owner

Stitch: "Beranda Owner  Desktop" / "mobile" · Modul 6 (laporan). *(Halaman dibuat sebelum arsip ini ada; catatan ringkas.)*

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$storeLocation`, `$ownerName`, `$tanggalHariIni` | pengaturan + user login + `now()` (locale `id`) |
| `$summaryCards` | agregasi penjualan hari ini, jumlah pesanan, stok menipis |
| `$totalPenjualan7Hari`, grafik 7 hari | rekap `penjualan` per hari |
| `$topProducts` | `penjualan_detail.nama_barang` + `SUM(qty)` |
| `$recentOnlineOrders` | `penjualan` kanal `online` + `pengguna.nama` |
| `$notifications`, `$hasUnreadNotifications` | sumber notifikasi **[Keputusan]** (tabel sendiri atau dihitung) |

**Saran**
- Grafik butuh `persentase_tinggi`/`is_puncak` → hitung di controller/service dari total harian, bukan di view.
- Hanya hitung penjualan berstatus selesai/dibayar (pesanan batal jangan ikut omzet).
- Route `/owner` sudah bernama `owner.dashboard` (dipakai menu). Pertahankan nama ini saat diganti ke controller.
- "Lihat Semua" di Produk Terlaris sudah menuju `owner.laporan?tab=terlaris&rentang=hari` — pakai query yang sama dengan laporan supaya angkanya konsisten.

---

## 8. Laporan

Stitch: "Laporan Desktop" / "Laporan mobile" · Modul 6 (laporan + leaderboard), tab Minyak ikut modul 7.
Satu halaman, 4 tab: Penjualan (L2 + L5), Produk Terlaris (L3), Stok (L4), Minyak Jelantah (K4).
Stitch hanya punya 3 tab dan tab Terlaris/Stok masih kosong → isi tab tersebut dan tab Minyak dirakit dari pola halaman lain.

**Route**
- `GET /owner/laporan` → `LaporanController@index` (ganti `Route::view`). Semua filter lewat query string, tidak ada POST.
- Query yang dibaca view: `tab` (penjualan|terlaris|stok|minyak), `periode` (harian|bulanan), `dari`, `sampai` (`Y-m-d` untuk harian, `Y-m` untuk bulanan), `kanal` (''|kasir|online), `rentang` (hari|minggu|bulan), `urut` (jumlah|omzet), `rentang_minyak` (bulan|semua).
- Hanya hitung data tab yang aktif kalau query berat (opsional): tab lain tetap butuh data karena semua tab dirender di satu halaman → **[Keputusan]** render semua (sederhana) atau muat per tab.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$penjualanPerPeriode` (tanggal, jumlah_transaksi, total_kasir, total_online) | `penjualan` status `selesai`, `GROUP BY DATE(selesai_pada)` / bulan, dipisah per `kanal` |
| `$ringkasanPenjualan` (total, jumlah_transaksi, rata_rata, modal, laba_kotor, item_tanpa_modal) | agregasi periode yang sama; modal = Σ `penjualan_detail.harga_modal × jumlah_stok` |
| `$penjualanPerKanal` (kanal, label, total) | `penjualan.kanal` |
| `$penjualanPerMetode` (metode, label, total) | `pembayaran.metode` status `lunas` (tunai, qris, transfer, cod) |
| `$produkTerlaris` (varian_id, nama_barang, jumlah_terjual, omzet) | `penjualan_detail` GROUP BY `varian_id`, SUM `jumlah_stok` & `subtotal`, ORDER BY sesuai `urut`, LIMIT 10 |
| `$ringkasanStok` (total_varian, stok_menipis, stok_habis, nilai_stok, varian_tanpa_harga_beli) | tabel `varian` |
| `$stokPerluRestock` (varian_id, nama, ukuran, sku, kategori_nama, stok, stok_minimum) | `varian` WHERE `stok <= stok_minimum`, urut stok naik |
| `$pengaturan` (tarif_minyak_per_kg, nilai_poin_rupiah) | tabel `pengaturan` (semua kunci ada di `PengaturanSeeder`) |
| `$ringkasanMinyak` (berat_gram_diterima, setoran_diterima, setoran_ditolak, poin_beredar, poin_ditukar) | `setoran_minyak` (rentang) + `SUM(pengguna.saldo_poin)` + `mutasi_poin` jenis `pakai`/`tarik` |
| `$setoranTerbaru` (id, created_at, pelanggan_nama, berat_gram, status, poin, alasan_tolak) | `setoran_minyak` + `pengguna`, 5 terakhir |

Di view masih ada perhitungan dummy (`array_sum`, `usort`, persentase metode). Controller kirim angka jadi; hapus perhitungan dummy itu.
Geometri grafik (`$geometri`, skala sumbu Y) dan persentase donut/bar tetap di view karena murni tampilan.

**Validasi query (FormRequest atau `$request->validate`)**
- `dari`/`sampai` format sesuai periode, `dari <= sampai`, tidak di masa depan, batasi rentang (mis. harian maks 92 hari, bulanan maks 24 bulan) supaya query tidak berat.
- Nilai di luar daftar (mis. `tab=xyz`) → pakai default; jangan lempar error 500.

**Keputusan & edge case**
- **[Keputusan]** Definisi "Total Penjualan": `penjualan.total` (termasuk ongkir, dikurangi potongan poin) atau `subtotal` saja? Saran: omzet barang = `subtotal`, ongkir ditampilkan terpisah, supaya laba tidak tercampur ongkir.
- **[Keputusan]** Kanal `manual` (F8, pesanan WA/telepon): masuk "Online", "Kasir", atau kategori sendiri? UI sekarang hanya Kasir/Online (sesuai Stitch).
- Hanya penjualan `selesai` yang dihitung; `dibatalkan` dan yang belum dibayar jangan masuk omzet. Tanggal acuan: `selesai_pada` (bukan `created_at`) supaya pesanan kemarin yang selesai hari ini masuk hari ini — tulis keputusannya di laporan.
- Pembayaran campuran (satu penjualan, dua metode): per metode dihitung dari `pembayaran.jumlah`, bukan `penjualan.total`.
- `saldo_minyak` di enum `pembayaran.metode` (skema lama) jangan ikut ditampilkan; akan dihapus di v2.
- Laba (L5, P2): item dengan `harga_modal` null tidak bisa dihitung → tampil sebagai catatan "N item belum punya harga beli". Jangan anggap modal 0 (laba jadi terlalu besar).
- Nilai stok: varian tanpa `harga_beli` dikecualikan (ada catatan di UI).
- Leaderboard: kelompokkan per `varian_id`, bukan per `nama_barang` (nama snapshot bisa berubah). Jumlah dalam pcs (`jumlah_stok`) supaya eceran & rencengan bisa dijumlah.
- Bulan berjalan dihitung sampai hari ini → grafik bulanan turun di titik terakhir; sudah ada catatan di UI.
- Zona waktu: `config/app.php` sekarang `'timezone' => 'UTC'` (hardcode, tidak baca .env). Ubah ke `'Asia/Jakarta'` supaya pengelompokan per hari tidak bergeser 7 jam — perubahan config, putuskan di MODE BACKEND.
- Performa: index `penjualan(status, selesai_pada)`, `penjualan_detail(varian_id)`; cache ringkasan bulanan kalau lambat.
- Hanya owner. Ekspor CSV (L7) P3 → belum dibuat.

---

## 9. Pengaturan Toko

Stitch: "Pengaturan Toko Desktop" / "Pengaturan Toko mobile" · fungsi M (pengaturan) + A4 (akun kasir).
Satu halaman, 5 bagian: Info Toko, Ongkir, Pembayaran, Minyak & Poin, Akun Staf. Banner TIDAK di sini (menu sendiri).
Kartu Minyak & Poin dan isi Akun Staf dirakit dari pola halaman lain (Stitch belum punya). Stitch mobile menulis Rp2.500/km → diabaikan, acuan CLAUDE.md Rp5.000/km.
Setiap kartu = form sendiri (komponen `x-owner.pengaturan-card`). Mobile: kartu terkunci, tombol Edit → Batal/Simpan. Desktop: selalu bisa diedit.

**Route** (semua `auth` + peran owner)
- `GET /owner/pengaturan` → `PengaturanController@index` (ganti `Route::view`).
- `PUT /owner/pengaturan/toko` · `owner.pengaturan.toko` — nama_toko, no_telepon, alamat_toko, jam_buka, jam_tutup, jam_pesan_terakhir.
- `PUT /owner/pengaturan/ongkir` · `owner.pengaturan.ongkir` — tarif_ongkir_per_km, tarif_ongkir_per_kg, minimal_order, jarak_maks_km, lat_toko, lng_toko.
- `PUT /owner/pengaturan/pembayaran` · `owner.pengaturan.pembayaran` (multipart) — nama_bank, no_rekening, nama_pemilik_rekening, gambar_qris (opsional).
- `PUT /owner/pengaturan/poin` · `owner.pengaturan.poin` — tarif_minyak_per_kg, nilai_poin_rupiah, minimal_tukar_poin.
- `POST /owner/staf` · `owner.staf.store` — nama, no_hp, password, password_confirmation.
- `PATCH /owner/staf/{pengguna}` · `owner.staf.status` — toggle aktif/nonaktif. Tiap action sudah ditandai `TODO backend` di view.
- Redirect balik ke `route('owner.pengaturan') . '#<id-kartu>'` + flash sukses, supaya halaman langsung ke kartu yang disimpan.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$pengaturan` (19 kunci, lihat nama field di atas + `gambar_qris`) | tabel `pengaturan` (key–value). Ambil sekali `pluck('nilai', 'kunci')`. 20 kunci sudah di `PengaturanSeeder`. **[Diputuskan 9 Des]** field `no_telepon` di form diganti `wa_toko` (satu kunci untuk owner dan pelanggan), ubah saat modul pengaturan |
| `$urlQris` | `Storage::url($pengaturan['gambar_qris'])` atau null kalau belum ada |
| `$staf` (id, nama, no_hp, peran, aktif) | `pengguna` WHERE `peran IN ('owner','kasir')`. Kolom `aktif` sudah ada di SQL lama (`pengguna.aktif`), tidak perlu kolom baru |
| `$penggunaLoginId` | `auth()->id()` (untuk badge "Anda" & sembunyikan tombol nonaktifkan diri sendiri) |
| `$subMenu` | statis, boleh tetap di view |

**Validasi (FormRequest per form)**
- Rupiah dikirim berformat titik (`5.000`) → bersihkan di `prepareForValidation()` (`preg_replace('/\D/', '', ...)`), lalu `integer|min:0`. Tarif minyak & nilai poin `min:1` (nilai poin dipakai sebagai pembagi → 0 = division by zero).
- Jam: `date_format:H:i`, `jam_tutup` after `jam_buka`, `jam_pesan_terakhir` di antara keduanya (validasi JS sudah ada, server wajib ulang).
- `lat_toko` `numeric|between:-90,90`, `lng_toko` `numeric|between:-180,180`. `jarak_maks_km` `integer|between:1,50`.
- `minimal_tukar_poin` `integer|min:1`.
- `gambar_qris`: `nullable|image|mimes:png,jpg,jpeg|max:2048`; simpan `store('qris', 'public')` (nama acak). Hapus file lama SETELAH yang baru tersimpan & pengaturan ter-update.
- `no_rekening` `digits_between:6,20`.
- Staf: `nama` `required|max:100`, `no_hp` `regex:/^08\d{8,12}$/|unique:pengguna,no_hp`, `password` `required|min:8|confirmed` → `Hash::make` (atau cast `hashed`).

**Keamanan**
- Hanya owner (middleware peran). Kasir tidak boleh mengakses route ini sama sekali (aturan mengikat).
- `peran` akun baru DIPAKSA `'kasir'` di server; jangan terima field `peran` dari request (cegah owner palsu via mass assignment) → `peran` jangan masuk `$fillable` atau set manual.
- Toggle status: tolak kalau target = owner atau `auth()->id()` (owner tidak bisa menonaktifkan diri / owner lain). Pakai route model binding + cek peran target = kasir.
- Kasir nonaktif: tolak login & putus sesi aktif (cek `aktif` di login + middleware). Jangan hapus akun → riwayat transaksi tetap punya `kasir_id`.
- Saran: middleware `password.confirm` (bawaan Laravel) sebelum ubah rekening/QRIS, karena salah ubah = uang pelanggan masuk rekening lain.
- Cache pengaturan (kalau dipakai `Cache::rememberForever`) wajib di-`forget` setiap simpan.

**Keputusan & edge case**
- Perubahan pengaturan TIDAK boleh mengubah riwayat: ongkir sudah di-snapshot di `penjualan`, tarif & poin di-snapshot di `setoran_minyak` (aturan mengikat). Pastikan semua transaksi membaca tarif saat dibuat, bukan saat ditampilkan.
- Titik toko di SQL lama masih titik tengah Subang → seeder v2 isi -6.5538989, 107.7679556.
- Pesanan yang sedang berjalan saat tarif ongkir diubah: ongkir sudah final di pesanan, tidak dihitung ulang.
- Mengubah `nilai_poin_rupiah` mengubah nilai rupiah saldo poin pelanggan yang sudah ada → tampilkan peringatan (UI sudah ada catatan) dan **[Keputusan]** apakah perlu konfirmasi tambahan.
- **[Keputusan]** Tarif per kg & batas berat motor/mobil (Hal terbuka #1) — nilai 1.000 di dummy hanya asumsi.
- **[Keputusan]** Pembulatan poin pecahan & ongkir (Hal terbuka #12). Simulasi di UI menampilkan pecahan apa adanya (mis. 2,67 poin).
- **[Keputusan]** Kasir boleh verifikasi transfer? (Hal terbuka #8) — kalau ya, perlu izin per akun di bagian Akun Staf.
- Daftar nama pengantar (dipilih kasir, I5) belum punya tempat; kandidat: bagian baru di halaman ini (tanpa akun login).
- Peta titik toko masih ilustrasi SVG statis + tautan OpenStreetMap; Leaflet (G1) belum dipasang → pasang saat modul ongkir kalau owner perlu geser pin.

---

## 10. Navigasi Owner

Tidak ada layar Stitch. Cakra memilih "Contoh B" (menu dikelompokkan) dari dua contoh pada 9 Des 2026; konfirmasi ke owner masih menyusul. Contoh A (semua menu di satu halaman) sudah dihapus.
- **Laptop:** sidebar berisi 11 menu, dibagi **Utama** (Beranda, Verifikasi, Transaksi), **Barang** (Produk, Supplier, Barang Masuk, Stok Keluar, Opname), dan **Lainnya** (Laporan, Banner, Pengaturan).
- **HP & tablet:** nav bawah berisi Beranda, Verifikasi, Produk, Laporan, dan Lainnya. Sheet "Lainnya" memuat 7 menu sisanya, tetap dikelompokkan. Tombol Lainnya menyala kalau halaman aktif ada di dalamnya.
- Mekanisme "Segera" (`href => null` → label **"Segera"** + `aria-disabled`) tetap ada di `menu-owner.php`, tapi per 9 Des semua 11 menu sudah punya halaman.

**File**
- `owner/partials/menu-owner.php`: satu-satunya daftar menu (judul grup, key, label, icon, href). `key` harus sama dengan `@section('active_nav')` di tiap halaman.
- `layouts/owner`: membangun nav bawah + sheet dari daftar itu (`$kunciBawah` menentukan 4 menu bawah).
- `components/owner/sidebar`: menerima prop `menu`.

**Backend**
- Badge Verifikasi masih dummy dan berbeda per halaman (`pending_verifications`: 3 di sebagian halaman, 5 di Verifikasi). Isi lewat View Composer untuk `layouts.owner` (lihat bagian 0); jangan dari tiap controller.
- `menu-owner.php` di-`include` dari layout. Saat backend, pindahkan ke View Composer (atau `config/`) dan kirim ke layout sebagai variabel.
- Menyembunyikan menu bukan otorisasi: setiap route owner tetap wajib dilindungi middleware peran.

---

## 11. Edit Produk

Tidak ada layar Stitch: dirakit dari "Tambah Produk dekstop" · Modul 1 (B1, B2, B3, B5, B6).
Satu halaman = satu produk + semua variannya. Komponen `x-owner.varian-form-card` dan `x-owner.satuan-form-row` dipakai bersama Tambah Produk; kalau data punya `id`, keduanya menampilkan mode edit.

**Route**
- `GET /owner/produk/{id}/edit` → `ProdukController@edit`. Saat diganti controller, ubah parameter jadi `{produk}` (route model binding) dan ganti `whereNumber('id')`.
- `PUT /owner/produk/{produk}` → `owner.produk.update` (multipart). Action masih `#` + `TODO backend` di view.

**Field yang dikirim** (sama dengan Tambah Produk, ditambah)
- `aktif` (hidden 0 + checkbox 1), `hapus_foto` (0/1), `foto` (opsional).
- `varian[v][id]` dan `varian[v][aktif]` untuk varian tersimpan. Varian baru tidak punya `id`.
- `varian[v][satuan][s][id]` dan `[aktif]` untuk satuan tersimpan. Harga punya `data-awal` (hanya untuk ringkasan perubahan di JS; jangan dipercaya server).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$produk` (id, nama, merek, kategori_id, foto, aktif, varian[]) | `Produk::with('varian.satuan.barcode')->findOrFail()` |
| `varian[]` (id, ukuran, sku, stok, stok_minimum, berat_gram, harga_beli, aktif, satuan[]) | tabel `varian`; `stok` & `harga_beli` hanya ditampilkan |
| `satuan[]` (id, nama, isi, harga, utama, aktif, barcode) | `satuan` + `barcode.kode` (satu kode per satuan di form) |
| `$urlFoto` | `Storage::url($produk->foto)` atau null |
| `$kategori`, `$opsiSatuan` | sama dengan Tambah Produk |

**Validasi (FormRequest)**
- Semua aturan Tambah Produk berlaku. Unik `sku` dan `barcode` memakai `Rule::unique(...)->ignore(id)` per baris.
- `varian[*][id]` dan `satuan[*][id]` wajib milik produk ini (`exists` + cek `produk_id`/`varian_id`), supaya owner tidak bisa mengubah varian produk lain lewat ubah id di form.
- Minimal satu varian aktif kalau produk aktif. Satuan utama (eceran) tidak boleh nonaktif selama variannya aktif.
- `stok` dan `harga_beli` TIDAK diterima dari form ini (abaikan walau dikirim). Stok hanya lewat `StokService`.

**Keputusan & edge case**
- Varian/satuan tersimpan tidak pernah dihapus, hanya `aktif = 0` (riwayat `penjualan_detail` merujuk `varian_id`/`satuan_id`). Varian/satuan baru yang dihapus sebelum simpan memang tidak pernah ada di DB.
- Satuan/varian yang tidak dikirim di request JANGAN dihapus otomatis; perlakukan hanya yang ada `id`-nya.
- Harga berubah → langsung berlaku di kasir & online. Penjualan lama aman karena harga di-snapshot. Pesanan online yang sudah dibuat tidak berubah harganya.
- Barcode diubah: kode lama dilepas, kode baru dicek unik.
- Ganti foto: simpan file baru (nama acak) → update kolom → baru hapus file lama. `hapus_foto=1` tanpa file baru → kosongkan.
- Simpan dalam satu `DB::transaction`. Dua owner/tab mengedit bersamaan: yang terakhir menang. **[Keputusan]** cukup atau perlu cek `updated_at` (optimistic lock).
- **[Keputusan]** Riwayat perubahan harga (siapa/kapan) belum ada di skema. Kalau dibutuhkan untuk laporan, perlu tabel baru di v2.

---

## 12. Transaksi

Tidak ada layar Stitch: dirakit dari pola Laporan (filter, kartu) dan Opname (modal) · fungsi E9 (riwayat + pembatalan oleh owner, istilah POS: "void"), memakai I1/I2 (status & `riwayat_status`).
Satu halaman: filter → kartu ringkasan → daftar → panel detail (`?detail={id}`): layar penuh di HP, laci kanan di tablet–lg, kolom kanan di xl.

**Route**
- `GET /owner/transaksi` → `TransaksiController@index`. Query: `rentang` (hari_ini|kemarin|7_hari|kustom), `dari`, `sampai` (Y-m-d), `kanal` (kasir|online|manual), `status` (selesai|berjalan|dibatalkan), `q`, `detail`, `page`.
- `PATCH /owner/transaksi/{penjualan}/batalkan` → `owner.transaksi.batalkan`. Field: `alasan_batal` (wajib, 10–255).
- Istilah di UI (keputusan Cakra, 9 Des 2026): tombol **"Batalkan Transaksi"**, label status **"Dibatalkan Owner"**. Kata "Void" tidak dipakai di tampilan. Di kode boleh tetap `batalkan`/`void`, asal konsisten.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$transaksi` (daftar) | `penjualan` + `pelanggan`, `kasir`, `pembayaran` (metode), count `detail`; `whereBetween(created_at)`; urut terbaru; `paginate(20)->withQueryString()` |
| `$ringkasan` (total_selesai, jumlah_selesai, jumlah_berjalan, jumlah_batal) | agregasi dengan filter yang sama (satu query `selectRaw` + `groupBy status`) |
| `$dipilih` | `Penjualan::with(['detail', 'pembayaran', 'riwayatStatus.pengguna', 'pelanggan', 'kasir'])->find(request('detail'))` |
| `dibatalkan_oleh_nama`, `riwayat_status[].oleh` | relasi ke `pengguna`; null = "Sistem" |
| `$hariIni`, `$nilaiPoinRupiah` | `today()` (Asia/Jakarta) dan tabel `pengaturan` |

Penyaringan dummy di `@php` (array_filter) harus dihapus; filter pindah ke query. Label status/kanal/metode tetap di view atau dijadikan accessor/enum.

**Validasi**
- Query: nilai di luar daftar → default (jangan error). `dari`/`sampai` `date_format:Y-m-d`, `before_or_equal:today`, `dari <= sampai`, batasi rentang (mis. maks 92 hari).
- Batalkan transaksi: FormRequest `alasan_batal` `required|string|min:10|max:255`.

**Batalkan transaksi oleh owner (logika kritis, wajib test)**
- Hanya owner (middleware + policy). Hanya transaksi `status = selesai`. Pesanan berjalan dibatalkan lewat alur status (5.9), bukan lewat tombol ini.
- Satu `DB::transaction`: `lockForUpdate` baris penjualan → cek masih `selesai` (tolak pembatalan kedua / klik ganda) → status `dibatalkan`, isi `dibatalkan_pada`, `dibatalkan_oleh`, `alasan_batal` → tulis `riwayat_status` (catatan "Dibatalkan owner") → kembalikan stok per detail `jumlah_stok` lewat `StokService` (tulis `kartu_stok`, ref ke penjualan) → kalau `potongan_poin > 0`, kembalikan poin lewat mutasi `kembali` (lock saldo).
- `selesai_pada` tetap diisi, jadi "Dibatalkan Owner" dibedakan dari "Dibatalkan" (batal sebelum selesai) dengan `selesai_pada IS NOT NULL`.
- Uang tidak dikembalikan sistem; UI sudah memberi tahu owner untuk mengembalikan langsung.
- Laporan (bagian 8) hanya menghitung `selesai`, jadi transaksi yang dibatalkan owner otomatis keluar dari omzet.

**Keputusan & edge case**
- **[Keputusan]** Batas waktu pembatalan oleh owner (mis. hanya hari yang sama, atau sebelum tutup buku)? Sekarang tanpa batas.
- **[Keputusan]** Membatalkan pesanan online yang sudah selesai: ongkir ikut dikembalikan ke pelanggan atau tidak? (Hal terbuka #4)
- **[Keputusan]** Tombol "Cetak ulang struk" (signed URL) belum ada di panel detail; tambahkan kalau owner butuh.
- Kanal `manual` tampil sebagai "Manual (WA)"; ikut keputusan kanal di Laporan.
- Pelanggan member walk-in tanpa password tetap tampil nama + no HP. Kasir yang sudah nonaktif tetap tampil namanya.
- Performa: index `penjualan(created_at)`, `penjualan(status, created_at)`; cari `no_faktur` pakai prefix (`LIKE 'SH-2026%'`) supaya index terpakai.

---

## 13. Supplier

Tidak ada layar Stitch: dirakit dari pola Pengaturan (daftar akun staf) dan Barang Masuk · fungsi D5.
Satu halaman: daftar + cari di kiri, form tambah/edit di kanan (xl). Di bawah xl form tersembunyi dan muncul di atas daftar saat "Tambah Supplier"/"Edit" diklik. `?tambah=1` membuka form langsung (dipakai link "+ Supplier baru" dari Barang Masuk dan Stok Keluar).

**Route**
- `GET /owner/supplier` → `PemasokController@index` (query `q`, `tambah`).
- `POST /owner/supplier` → `owner.supplier.store`.
- `PUT /owner/supplier/{pemasok}` → `owner.supplier.update`. Sekarang JS mengganti `_method` jadi PUT dan mengisi hidden `id`; backend ganti `data-action-edit` dengan URL update per id (mis. render `data-url-update` per baris) lalu **hapus hidden `id`** — id dari URL, bukan dari body.
- `DELETE /owner/supplier/{pemasok}` → `owner.supplier.destroy`.

**Field yang dikirim**
- `nama` (wajib, ≤150), `kontak` (contact person, wajib, ≤100), `no_hp` (opsional, ≤20), `alamat` (opsional; kolom `text`, form membatasi 255).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$pemasok` (id, nama, kontak, no_hp, alamat) | `Pemasok::orderBy('nama')` |
| `barang_masuk_count`, `stok_keluar_count` | `withCount(['barangMasuk', 'stokKeluar'])` (stok_keluar = retur, `pemasok_id` terisi) |
| `barang_masuk_max_tanggal` | `withMax('barangMasuk', 'tanggal')` |

Pencarian sekarang sisi klien (DUMMY). Backend: `where nama/kontak/no_hp LIKE %q%`. Paginasi belum perlu (pemasok sedikit).

**Validasi (FormRequest)**
- `nama` `required|string|max:150`, **tidak unik** (**[Diputuskan 9 Des]**: data mitra punya beberapa sales per perusahaan, mis. MAYORA ×3, ARTABOGA ×4).
- `kontak` `required|string|max:100`; `no_hp` `nullable|string|max:20|regex:/^[0-9+\-\s()]+$/`; `alamat` `nullable|string|max:255`.
- Trim spasi sebelum validasi.

**Hapus**
- Tolak di server kalau supplier sudah dipakai `barang_masuk` atau `stok_keluar` (FK di migration juga akan menolak, tapi beri pesan yang ramah, jangan biarkan error SQL). Tombol Hapus di UI sudah dikunci untuk kasus ini, tapi UI tidak bisa dipercaya.
- Skema v2 sudah punya `pemasok.aktif`, `produk_dipasok` (text), dan `cara_bayar` (`tunai`/`tempo`) (**[Diputuskan 9 Des]**, dari data supplier mitra). Form belum punya field `produk_dipasok` dan `cara_bayar` → tugas kecil MODE FRONTEND. No. HP mitra berformat `(+62)8…` → normalisasi ke `08…`.

**Keamanan & edge case**
- Hanya owner (middleware peran). CSRF ada di form tambah/edit/hapus.
- Tombol WhatsApp memakai `wa.me/62…` hanya kalau nomor diawali `08`; nomor lain (telepon kantor) tidak dibuatkan link.
- Edit nama supplier mengubah tampilan di riwayat barang masuk lama (riwayat join ke `pemasok`, tidak snapshot). Wajar untuk koreksi typo; kalau supplier ganti badan usaha, buat supplier baru.

---

## 14. Stok Keluar

Tidak ada layar Stitch: dirakit dari "Barang Masuk dekstop" (scan/cari, daftar barang, ringkasan menempel, riwayat) · fungsi D7 (retur ke supplier) dan D8 (rusak/hilang).
Satu halaman: form (jenis → supplier bila retur → tanggal → alasan → scan barang) + ringkasan + riwayat dengan filter jenis.

**Route**
- `GET /owner/stok-keluar` → `StokKeluarController@index` (query `jenis` = rusak|hilang|retur, `page`).
- `POST /owner/stok-keluar` → `owner.stok-keluar.store`.
- Endpoint JSON pencarian varian sama dengan Barang Masuk (bagian 0). Wajib mengembalikan **stok terbaru**.

**Field yang dikirim**
- `jenis` (rusak|hilang|retur), `pemasok_id` (hanya terkirim kalau retur; select di-`disabled` untuk jenis lain), `tanggal`, `alasan` (wajib, 5–255).
- `detail[i][varian_id|jumlah]`, `jumlah` dalam **satuan terkecil (pcs)**.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$pemasok` (id, nama, kontak) | `Pemasok::orderBy('nama')` |
| `$varianCari` (id, nama, ukuran, sku, barcode[], stok, harga_beli) | **endpoint JSON**, jangan dari Blade |
| `$riwayatStokKeluar` (id, tanggal, jenis, pemasok_nama, dibuat_oleh_nama, alasan, detail[nama, ukuran, jumlah, harga_beli]) | `stok_keluar` + pemasok + pengguna + detail + varian, urut terbaru, dipaginasi |
| `$hariIni` | `today()` Asia/Jakarta |

Filter `?jenis=` sekarang array_filter di `@php` (DUMMY) → pindah ke query.

**Validasi (FormRequest)**
- `jenis` `required|in:rusak,hilang,retur`.
- `pemasok_id` `required_if:jenis,retur|nullable|exists:pemasok,id`; untuk rusak/hilang paksa `null` walau dikirim.
- `tanggal` `required|date|before_or_equal:today`; `alasan` `required|string|min:5|max:255`.
- `detail` `required|array|min:1`; `detail.*.varian_id` `distinct|exists:varian,id`; `detail.*.jumlah` `integer|min:1`.

**Simpan (logika kritis, wajib test)**
- Hanya owner. Satu `DB::transaction` lewat `StokService` yang sama dengan kasir/barang masuk: `lockForUpdate` tiap varian → **tolak seluruh catatan kalau ada satu varian yang stoknya kurang** (jangan sebagian) → kurangi `varian.stok` → tulis `kartu_stok` jenis `rusak|hilang|retur` (enum sudah ada), `perubahan` negatif, `ref_tipe=stok_keluar`, `ref_id`, `pengguna_id`, `catatan` = alasan.
- Cek "melebihi stok" di UI hanya bantuan; stok bisa berubah karena kasir menjual di antara buka halaman dan simpan. Pesan error server harus menyebut varian mana yang kurang.
- Submit ganda = stok berkurang dua kali → tombol dikunci di UI, tapi server tetap perlu pencegahan (mis. token idempotensi di form atau cek catatan identik dalam beberapa detik).

**Keputusan & edge case**
- Kolom `stok_keluar_detail.harga_beli` (snapshot) sudah ada di skema v2 (**[Diputuskan 9 Des]**). Isi dari `varian.harga_beli` saat dicatat, supaya nilai riwayat tidak ikut berubah.
- Varian tanpa `harga_beli` tidak ikut dihitung; UI menulis "harga beli belum ada".
- Stok 0 tidak bisa dipilih. Kalau fisiknya ada tapi stok sistem 0, owner diarahkan ke Opname dulu.
- Satu alasan per catatan (sesuai skema `stok_keluar.alasan`). Alasan berbeda → catatan terpisah.
- Stok keluar tidak bisa dibatalkan/diedit dari halaman ini. **[Keputusan]** Kalau salah input, koreksi lewat Barang Masuk atau Opname, atau perlu fitur "batalkan stok keluar" (menulis `kartu_stok` balik).
- Retur ke supplier hanya mencatat barang keluar; penggantian barang dari supplier dicatat lewat Barang Masuk biasa. Uang refund dari supplier tidak dicatat sistem.
- Retur dari **pembeli** bukan fitur ini: batalkan transaksi (bagian 12) lalu, kalau barang rusak, catat Stok Keluar jenis Rusak.
- Penerimaan per dus belum ada; jumlah selalu pcs (sama dengan Barang Masuk).

---

## 15. Banner Promosi

Tidak ada layar Stitch: dirakit dari pola Supplier (daftar + form kanan di xl) dan unggah QRIS di Pengaturan · fungsi N1 (kelola) dan N2 (tampil di beranda), alur 5.10.
Satu halaman: filter status → kartu banner (pratinjau gambar, status, urutan, periode, tautan, aksi) + form tambah/edit. `?tambah=1` membuka form langsung.
**[Asumsi]** rasio gambar 3:1 (disarankan 1200×400 px) karena beranda pelanggan belum didesain. Gambar dummy: `public/images/dummy/banner-*.svg`.

**Route**
- `GET /owner/banner` → `BannerController@index` (query `status` = tayang|terjadwal|selesai|nonaktif, `tambah`).
- `POST /owner/banner` → `owner.banner.store` (multipart).
- `PUT /owner/banner/{banner}` → `owner.banner.update` (multipart, gambar opsional). URL diambil JS dari `data-url-update` tiap kartu (sekarang `#`).
- `PATCH /owner/banner/{banner}/aktif` → `owner.banner.aktif` (balik status aktif).
- `DELETE /owner/banner/{banner}` → `owner.banner.destroy`.

**Field yang dikirim**
- `judul` (wajib, ≤100), `gambar` (file; wajib saat tambah, opsional saat edit), `tautan` (opsional, path internal), `urutan` (integer 1–99), `aktif` (hidden 0 + checkbox 1), `mulai_tayang` (wajib, Y-m-d), `selesai_tayang` (opsional).

**Skema (belum ada di SQL lama → migration baru di MODE BACKEND)**
- Tabel `banner` sesuai rancangan v2: `id, judul, gambar, tautan (nullable), urutan, aktif, mulai_tayang, selesai_tayang (nullable), dibuat_oleh, timestamps`.
- **[Keputusan]** Panjang `judul`: UI membatasi 100 karakter.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$banner` (id, judul, gambar, url_gambar, tautan, urutan, aktif, mulai_tayang, selesai_tayang, dibuat_oleh_nama, updated_at) | `Banner::with('pembuat')->orderBy('urutan')->orderBy('id')`; `url_gambar` = `Storage::url($b->gambar)` |
| `$hariIni` | `today()` Asia/Jakarta (sekarang dummy `2026-12-09`) |
| `$jumlahPerStatus` | hitung dari koleksi, atau 4 query scope |
| `$opsiTautan` | statis di view; path halaman pelanggan masih **[Asumsi]** (`/tukar-minyak`, `/produk`). Ganti jadi `route()` setelah halaman pelanggan ada |

Status dihitung, bukan disimpan: `nonaktif` (aktif = 0) → `terjadwal` (mulai > hari ini) → `selesai` (selesai < hari ini) → `tayang`. Filter `?status=` sekarang array_filter di `@php` (DUMMY) → pindah ke query scope. Scope `tayang()` yang sama dipakai beranda pelanggan:
`where('aktif', 1)->whereDate('mulai_tayang', '<=', today())->where(fn ($q) => $q->whereNull('selesai_tayang')->orWhereDate('selesai_tayang', '>=', today()))->orderBy('urutan')->orderBy('id')`.

**Validasi (FormRequest)**
- `judul` `required|string|max:100`.
- `gambar`: store `required`, update `nullable`; `image|mimes:png,jpg,jpeg,webp|max:2048`. Opsional: `dimensions:min_width=600` supaya tidak pecah.
- `tautan` `nullable|string|max:255|regex:/^\/(?!\/)\S*$/` — **hanya path internal**. Tolak `//domain`, `http(s)://`, `javascript:` supaya banner tidak bisa jadi tautan phishing/XSS. **[Keputusan]** Kalau owner butuh tautan ke Instagram/WA, buat whitelist domain, jangan buka bebas.
- `urutan` `required|integer|between:1,99`; `aktif` `boolean`.
- `mulai_tayang` `required|date_format:Y-m-d`; `selesai_tayang` `nullable|date_format:Y-m-d|after_or_equal:mulai_tayang`. Tanggal mulai di masa lalu boleh (untuk edit banner lama).

**Upload & file (keamanan)**
- Simpan di disk `public` folder `banner/` dengan nama acak (`$request->file('gambar')->store('banner', 'public')`), jangan pakai nama asli. Perlu `php artisan storage:link` di hosting (shared hosting kadang tidak mengizinkan symlink → siapkan alternatif).
- Ganti gambar saat update dan hapus banner → hapus file lama (`Storage::disk('public')->delete`), setelah DB berhasil disimpan.
- Tolak SVG dari upload (bisa berisi script). Gambar dummy SVG hanya untuk tampilan.

**Keamanan & edge case**
- Hanya owner (middleware peran). Kasir tidak boleh mengubah banner (aturan bisnis).
- Urutan boleh sama; UI memberi info. Tie-breaker `id` (lebih dulu dibuat). **[Keputusan]** Kalau mau urutan unik, geser otomatis atau tolak.
- Banner lewat periode otomatis tidak tampil (tidak perlu cron); statusnya "Selesai" di daftar.
- Tidak ada banner tayang → area banner di beranda pelanggan disembunyikan (N2).
- Hapus = permanen + file ikut terhapus; UI menyarankan Nonaktifkan kalau hanya ingin berhenti tayang.
- `dibuat_oleh` hanya diisi saat create; label "Diubah … oleh …" di kartu sekarang memakai pembuat. **[Keputusan]** perlu kolom `diubah_oleh` atau cukup tampilkan pembuat.

---

## 16. Layout Kasir

Tidak ada layar Stitch (generate gagal 9 Des; prompt disimpan di `docs/prompt-stitch-kasir.md`). Dirakit dari tema owner.
- `layouts/kasir.blade.php`: rail hijau tua `w-20` di lg+, bottom nav 4 menu di bawah lg. Section: `title`, `active_nav`, `pesanan_baru`, `content`; `@stack('styles')`/`@stack('scripts')`.
- Menu dari `kasir/partials/menu-kasir.php` (pola sama dengan owner). Font + Vite dipindah ke `layouts/partials/aset-head.blade.php`, dipakai layout owner, kasir, dan struk.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$namaKasir`, inisial | `auth()->user()->nama` |
| `@section('pesanan_baru')` (badge Pesanan) | jumlah `penjualan` kanal online/manual berstatus `baru` → **View Composer** untuk `layouts.kasir` (sama seperti `pending_verifications` owner) |

**Backend**
- Group route `/kasir` dengan middleware peran `kasir,owner` **[Keputusan]** (owner boleh buka kasir atau tidak). Pelanggan wajib ditolak.
- Logout: form `.form-keluar` → `POST /logout` (sekarang `#`).
- **F7 polling:** endpoint JSON ringan mis. `GET /kasir/pesanan/ringkas` → `{baru: 3, id_terbaru: 1050}`. JS di layout (TODO) memanggil tiap ±15 detik, memperbarui `[data-badge-pesanan]`, dan berbunyi kalau `id_terbaru` naik. Browser memblokir audio sebelum ada interaksi pengguna → bunyi baru jalan setelah kasir sekali klik halaman.

---

## 17. Kasir POS

Tidak ada layar Stitch; isi mengikuti `docs/prompt-stitch-kasir.md`. Fungsi E1 (scan/cari), E2 (keranjang + satuan), E3 (bayar tunai/QRIS/transfer), E7 (member walk-in), J2 (pakai poin).
Kiri: cari/scan (`#cari-produk`, autofocus, F2) + chip kategori + grid produk. Kanan (md+) / layar penuh (mobile, tombol "Lihat Keranjang"): member, keranjang, ringkasan, Bayar (F9).
Modal: Pilih Member (+ daftar member baru), Pembayaran, Transaksi Berhasil (Cetak Struk, Kirim WA, Transaksi Baru).

**Route**
- `GET /kasir` → `KasirController@index` (`kasir.pos`).
- `GET /kasir/varian/cari?q=` → JSON varian (pakai endpoint yang sama dengan Barang Masuk/Opname, lihat bagian 0). Scan barcode: cari exact di `barcode.kode` dulu (per satuan), lalu `varian.sku`, lalu nama.
- `GET /kasir/member/cari?no_hp=` → JSON pelanggan (min. 4 digit, limit 5).
- `POST /kasir/member` → daftar member walk-in (`nama`, `no_hp`), balas JSON pelanggan baru.
- `POST /kasir/penjualan` → `kasir.penjualan.store`, balas redirect/JSON berisi `id`, `no_faktur`, kembalian.

**Field yang dikirim (`#form-bayar`)**
- `item[i][varian_id]`, `item[i][satuan_id]`, `item[i][jumlah]` (dibuat JS dari keranjang).
- `pelanggan_id` (opsional), `potongan_poin` (jumlah **poin**, bukan rupiah — server yang menghitung rupiahnya).
- `metode` = tunai|qris|transfer; `uang_diterima` (tunai, format titik ribuan → bersihkan di `prepareForValidation`).
- **Jangan terima harga, subtotal, atau total dari klien.** Server hitung ulang dari `satuan.harga` saat itu.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$varianKasir` (id, nama, ukuran, sku, kategori_id, stok, stok_minimum, satuan[id, nama, isi, harga, utama, barcode]) | awal halaman: varian terlaris/terbaru (±30) saja; sisanya lewat endpoint cari. **Jangan kirim 2.000 varian ke Blade** |
| `$kategori` | `Kategori::orderBy('nama')` (filter chip jalan di klien untuk produk yang sudah dimuat; kalau pakai endpoint, kirim `kategori_id`) |
| `$memberCari` | endpoint cari member |
| `$pengaturan` (nilai_poin_rupiah, minimal_tukar_poin) | tabel `pengaturan` |
| `$rekening` (bank, no, atas nama), QRIS | tabel `pengaturan` + file QRIS dari halaman Pengaturan |
| `$pesananBaru`, `$hariIni` | View Composer layout + `today()` |
| faktur sukses `SH-20261209-0053` | hasil `store` |

**Service `PenjualanService::buatDariKasir()` (satu `DB::transaction`)**
1. `lockForUpdate` semua `varian` di keranjang (urutkan `id` naik supaya dua kasir tidak deadlock).
2. Hitung `jumlah_stok = jumlah × satuan.isi`, gabungkan per varian (satu varian bisa muncul 2 baris: Pcs + Dus). Tolak kalau total > stok → pesan per barang.
3. Kurangi stok lewat `StokService` (tulis `kartu_stok`, `ref_tipe = penjualan`).
4. Snapshot di `penjualan_detail`: `nama_barang` (nama + ukuran), `nama_satuan`, `isi`, `jumlah_stok`, `harga`, `harga_modal`.
5. Poin: `lockForUpdate` `pengguna` member; validasi `minimal_tukar_poin ≤ poin ≤ saldo` dan `poin × nilai_poin_rupiah ≤ subtotal`; kurangi saldo + `mutasi_poin` jenis `pakai`; isi `penjualan.potongan_poin` (rupiah).
6. `pembayaran`: tunai → `uang_diterima ≥ total`, status `lunas`; QRIS/transfer → status `lunas` langsung oleh kasir **[Asumsi]** (Hal terbuka #8: kasir cek dana masuk di HP toko). `kanal = kasir`, `pengambilan = di_toko`, `status = selesai`, `kasir_id = auth()->id()`.
7. `no_faktur` `SH-YYYYMMDD-NNNN`: buat di dalam transaksi + unique index; kalau bentrok, ulangi.

**Validasi (FormRequest)**
- `item` `required|array|min:1`; `item.*.varian_id` `exists:varian,id`; `item.*.satuan_id` harus milik varian itu (cek di service); `item.*.jumlah` `integer|min:1|max:9999`.
- `metode` `in:tunai,qris,transfer` (bukan `saldo_minyak`, akan dihapus di v2). `uang_diterima` `required_if:metode,tunai|integer`.
- Member baru: `nama` `required|max:100`, `no_hp` `required|regex:/^(\+62|0)8[0-9]{7,12}$/|unique:pengguna,no_hp` (normalisasi `+62` → `0` dulu).

**Keamanan & edge case**
- Kasir tidak bisa mengubah harga (UI hanya label + ikon gembok; server tetap abaikan harga dari klien).
- Keranjang disimpan di `sessionStorage` (`sh-kasir-keranjang`) supaya tidak hilang saat refresh. Isinya bisa basi (harga/stok berubah) → server yang menentukan; kalau ditolak, tampilkan pesan dan biarkan kasir menyesuaikan.
- Submit ganda: tombol Selesaikan dikunci JS; server pakai idempotency key (hidden input UUID per keranjang) **[Keputusan]** atau cukup redirect setelah POST.
- Scan beruntun cepat: JS menahan stok per varian lintas baris, tapi stok bisa berubah karena pesanan online di detik yang sama → server tetap penentu.
- Barcode tidak ketemu → pesan di bawah kotak cari, fokus tetap di input.
- Kirim WA hanya kalau no HP member valid; isinya tautan struk **signed** (bagian 18), bukan ID mentah.
- Pesanan manual WA (F8) **ditunda**; belum ada UI.

---

## 18. Struk

Tidak ada layar Stitch. View `kasir/struk` berdiri sendiri (tanpa layout kasir), font mono, lebar kertas **58 mm** **[Asumsi]** (Hal terbuka #9; ganti ke 80 mm cukup ubah `$lebarKertas`). Fungsi E4 (cetak), E5 (struk digital WA), E6 (cetak ulang).
- `?cetak=1` → dialog print terbuka otomatis (dipakai tombol Cetak Struk di modal sukses POS).
- `?digital=1` hanya simulasi tampilan pelanggan (tanpa tombol Kembali). Backend **jangan** pakai query ini untuk menentukan mode.

**Route**
- `GET /kasir/struk/{penjualan}` → staf saja (middleware peran). Cetak ulang dari Transaksi/Riwayat juga pakai ini.
- `GET /struk/{penjualan}` → publik, **wajib** `->middleware('signed')`; tautan dibuat dengan `URL::temporarySignedRoute('struk.digital', now()->addDays(30), ...)` **[Keputusan]** masa berlaku. View sama, kirim `$digital = true`.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$toko` (nama, alamat, no_hp) | tabel `pengaturan` (alamat & WA toko masih dummy) |
| `$penjualan` (no_faktur, created_at, kasir_nama, pelanggan, detail[], subtotal, ongkir, potongan_poin, total, status) | `Penjualan::with('detail', 'pembayaran', 'pelanggan', 'kasir')` |
| `poin_dipakai` | `mutasi_poin` jenis `pakai` untuk penjualan ini |
| `pelanggan.saldo_poin` | saldo **setelah** transaksi. Untuk cetak ulang lama, saldo hari ini berbeda → **[Keputusan]** tampilkan saldo saat ini atau sembunyikan saat cetak ulang |
| `pembayaran` (metode, jumlah, uang_diterima) | tabel `pembayaran`; kembalian dihitung `uang_diterima − total` |

**Keamanan & edge case**
- Rute publik hanya lewat signed URL; ID berurutan tidak boleh bisa ditebak-buka. `<meta name="robots" content="noindex">` sudah ada.
- Struk digital menampilkan nama member; jangan tampilkan no HP lengkap.
- Transaksi dibatalkan owner → struk tetap bisa dibuka dengan cap **DIBATALKAN**.
- Nama barang + ukuran dari snapshot `penjualan_detail.nama_barang`, bukan dari `varian` saat ini.

---

## 19. Pesanan Online (kasir)

Tidak ada layar Stitch; isi mengikuti `docs/prompt-stitch-kasir.md`. Fungsi F7 (notifikasi), G4 (ubah ongkir), I1–I5 (proses status, daftar siap-siap, pengantar).
Kiri: tab status (`?tab=` baru|disiapkan|jalan|menunggu|selesai) + daftar kartu. Kanan (lg+) / layar penuh (mobile, `?detail=`): timeline, Daftar Barang (centang + Cetak Daftar), pengantaran + ongkir, pembayaran, aksi status menempel di bawah, modal Batalkan.

**Route**
- `GET /kasir/pesanan` → `PesananKasirController@index` (query `tab`, `detail`).
- `PATCH /kasir/pesanan/{penjualan}/status` → `kasir.pesanan.status` (`ke_status`, `nama_pengantar` saat diantar, `uang_diterima` checkbox saat selesai & belum lunas).
- `PATCH /kasir/pesanan/{penjualan}/ongkir` → `kasir.pesanan.ongkir` (`ongkir`, `alasan_ongkir`).
- `PATCH /kasir/pesanan/{penjualan}/batal` → `kasir.pesanan.batal` (`alasan_batal`).
- `GET /kasir/pesanan/ringkas` → JSON polling (bagian 16).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$semuaPesanan` (id, no_faktur, created_at, status, pelanggan_nama, no_hp_penerima, pengambilan, alamat_antar, jarak_km, catatan, nama_pengantar, subtotal, ongkir, potongan_poin, total, pembayaran, detail[], riwayat_status[]) | `Penjualan::whereIn('kanal', ['online','manual'])` + `pelanggan`, `pembayaran`, `detail`, `riwayatStatus.pengubah`. Tab selesai: hanya `selesai_pada` hari ini |
| `$hitungTab` | satu query `groupBy('status')` |
| `$pengantar` | **[Keputusan]** pengantar tidak punya akun: daftar nama di `pengaturan` (JSON) atau isian bebas |
| `$tarifPerKm` | `pengaturan` (Rp5.000) |
| `riwayat_status[].oleh` | `pengguna.nama` dari `diubah_oleh`; null → "Sistem" |

Catatan skema: dummy memakai `pengambilan = ambil`; enum lama `di_toko|antar|ambil` sudah cocok. `pelanggan_nama` sebaiknya dari `penjualan.nama_penerima` (snapshot).

**Transisi status (server yang memutuskan, bukan tombol)**
- Hanya maju: `baru → disiapkan → diantar` (antar) / `siap_diambil` (ambil) `→ selesai`. Simpan peta transisi sah di satu tempat (enum PHP / konstanta model); tolak loncat & mundur.
- `menunggu_pembayaran → baru` hanya lewat verifikasi owner (bagian 6), bukan dari halaman ini.
- Setiap perubahan → `riwayat_status` (`dari_status`, `ke_status`, `diubah_oleh`). Pakai `lockForUpdate` pada baris penjualan + cek status saat ini supaya dua kasir tidak memproses pesanan yang sama dua kali.
- `→ diantar` wajib `nama_pengantar`. `→ selesai` untuk COD/belum lunas wajib `uang_diterima = 1` → `pembayaran.status = lunas`, `dibayar_pada = now()`; isi `selesai_pada`.
- Centang Daftar Barang hanya bantuan visual di klien (tidak disimpan). JS memberi konfirmasi kalau masih ada yang belum dicentang.

**Ongkir (G4)**
- Boleh diubah saat `baru`/`disiapkan`, pengambilan `antar`, dan belum lunas non-COD (kalau sudah dibayar transfer/QRIS, total tidak boleh berubah). Hitung ulang `total = subtotal + ongkir − potongan_poin`.
- Kolom `penjualan.alasan_ongkir` (nullable) sudah ada di skema v2 (**[Diputuskan 9 Des]**).
- Pembulatan ongkir otomatis di UI ke ribuan ke atas — masih Hal terbuka #12.

**Batalkan (kasir)**
- Boleh untuk pesanan yang belum `selesai`. Satu `DB::transaction`: status `dibatalkan`, `dibatalkan_oleh`, `dibatalkan_pada`, `alasan_batal` (10–255), kembalikan stok lewat `StokService` (`ref_tipe = batal`), kembalikan poin (`mutasi_poin` jenis `kembali`), `riwayat_status`.
- Sudah dibayar transfer/QRIS → UI hanya memberi tahu pengembalian uang di luar sistem. **[Keputusan]** Hal terbuka #4 (kebijakan batal) — kasir boleh membatalkan pesanan lunas atau hanya owner?
- Kasir **tidak** boleh membatalkan transaksi yang sudah `selesai` (itu hak owner di Transaksi, bagian 12).

**Keamanan & edge case**
- Middleware peran kasir/owner; `{penjualan}` harus kanal online/manual (kasir tidak memproses transaksi POS di sini).
- `?detail=` ID yang tidak ada / tidak masuk kanal online → tampil kosong (sekarang) atau 404.
- Pesanan yang dibatalkan pelanggan/kedaluwarsa (`batas_bayar`) saat kasir sedang membuka detail → submit status ditolak server karena status berubah; tampilkan pesan lalu muat ulang.
- Cetak Daftar memakai `@media print` yang hanya mencetak `#daftar-siap`.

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

Tidak ada layar Stitch: dirakit dari pola owner/transaksi. Fungsi E9 sisi kasir (lihat saja) dan E6 (cetak ulang struk).
Kartu ringkasan → filter kanal `?kanal=kasir|online` + cari no faktur/member (di klien) → daftar `<details>` (rincian barang, alasan batal, Cetak Ulang Struk) → panel per metode bayar + perkiraan tunai di laci.
Tidak ada tombol batalkan: pembatalan transaksi hanya owner (bagian 12).

**Route**
- `GET /kasir/riwayat` → `RiwayatKasirController@index` (query `kanal`). Tanpa parameter tanggal: selalu hari ini (Asia/Jakarta), supaya kasir tidak menelusuri hari lain.
- Cetak ulang → `kasir.struk` (bagian 18).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$transaksi` (id, no_faktur, created_at, kanal, status, kasir_nama, pelanggan_nama, metode, subtotal, ongkir, potongan_poin, total, alasan_batal, detail[]) | `Penjualan::with('detail', 'pembayaran', 'pelanggan', 'kasir')->whereDate('created_at', today())->whereIn('status', ['selesai','dibatalkan'])`. Pesanan online yang masih berjalan tidak tampil (ada di Pesanan) |
| `metode` | `pembayaran.metode`. **[Catatan]** satu penjualan boleh punya beberapa pembayaran di skema; UI menganggap satu |
| `$tunaiTukarPoin` | `SUM` rupiah `mutasi_poin` jenis `tarik` hari ini (butuh kolom rupiah, lihat bagian 20) |
| `$perMetode`, `$ringkasan`, `$perkiraanLaci` | agregasi dari transaksi **selesai** saja |

**[Keputusan]**
- Kasir melihat semua transaksi hari ini (semua kasir, ditampilkan nama kasirnya) atau hanya miliknya? Sekarang: semua. Kalau ada 2 kasir bergantian shift, filter "hanya saya" berguna.
- "Perkiraan tunai di laci" = tunai kasir + COD selesai − tukar poin tunai, **tanpa modal awal**. Perlu fitur buka/tutup laci (modal awal, setoran ke owner)? Itu di luar rincian fungsi sekarang (cocok P3).
- COD dihitung masuk laci dengan asumsi pengantar menyetor uang ke kasir.

**Keamanan & edge case**
- Hanya peran kasir/owner. Pembatalan tidak tersedia di route kasir sama sekali (bukan sekadar disembunyikan di UI).
- Transaksi yang dibatalkan owner tetap tampil (dicoret + alasan) dan tidak dihitung di total.
- Pencarian di klien cukup karena data satu hari kecil; kalau satu hari > ±300 transaksi, pindah ke query + paginasi.


---

## 22. Layout Pelanggan

Tidak ada layar Stitch pelanggan (generate gagal). Semua halaman pelanggan dirakit dari `DESIGN.md` + pola owner/kasir **[Asumsi]**.
- `layouts/pelanggan.blade.php`: HP = header logo + cari + ikon keranjang, nav bawah 4 menu (Beranda, Pesanan, Tukar Minyak, Akun). lg+ = header penuh dengan nav, konten `max-w-6xl`, footer.
  Section: `title`, `active_nav`, `header` (`utama` | `sub`), `judul_sub`, `kembali`. Mode `sub` (tombol kembali + judul, tanpa nav bawah) untuk halaman yang punya bar aksi sendiri.
- `window.tampilToast(teks)` tersedia di semua halaman pelanggan.
- Data dummy bersama ada di `resources/views/pelanggan/partials/data-dummy.php` (pengaturan, pelanggan, kategori, produk, banner, keranjang, alamat, pesanan). **Hapus file ini** setelah semua halaman pelanggan memakai data controller.
- `pelanggan/partials/label-status.php`: label/badge/ikon status pesanan versi bahasa awam → boleh dipindah ke enum PHP supaya kasir/owner ikut memakai.
- `components/pelanggan/kartu-produk.blade.php`: kartu produk (Beranda, Katalog).
- **Perbaikan ikon seluruh aplikasi:** CSS Material Symbols kini di-import ke cascade layer `base` (`layouts/partials/aset-head.blade.php`), sehingga `text-[Npx]` pada ikon berlaku. Sebelumnya semua ikon terkunci 24px; ukuran ikon di halaman owner/kasir sekarang mengikuti ukuran yang ditulis.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$pelangganLogin` (null = tamu, simulasi `?tamu=1`) | `auth()->user()` → **View Composer** `layouts.pelanggan` |
| `$jumlahKeranjang` (`[data-badge-keranjang]`) | jumlah baris keranjang (session tamu / tabel untuk login, lihat bagian 27) → View Composer |

**Backend**
- Route pelanggan publik: `/`, `/produk`, `/produk/{id}`, `/keranjang`, `/tukar-minyak`. Wajib login + peran `pelanggan`: `/checkout`, `/pesanan*`, `/akun`.
- Nama route `login` sudah dipakai `/masuk` → middleware `auth` otomatis mengarahkan ke sana.
- Kasir/owner yang membuka halaman pelanggan: **[Keputusan]** izinkan lihat saja, atau redirect ke dashboard masing-masing.

---

## 23. Masuk & Daftar

`auth/masuk`, `auth/daftar` di `layouts/auth.blade.php` (kartu tengah, toggle lihat password `[data-toggle-password]`). Fungsi A1, A2.

**Route**
- `GET/POST /masuk` (`login`), `GET/POST /daftar` (`register`), `POST /logout`.
- Field masuk: `no_hp`, `password`, `ingat`. Field daftar: `nama`, `no_hp`, `password`, `password_confirmation`.

**Validasi**
- Normalisasi `no_hp` di `prepareForValidation()` (buang spasi/strip, `+62` → `0`) sebelum `unique:pengguna,no_hp` dan saat login.
- Daftar: `nama required|max:100`, `no_hp required|regex:/^08[0-9]{8,13}$/|unique`, `password required|min:8|confirmed`.

**Keamanan & edge case**
- `Auth::attempt(['no_hp' => ..., 'password' => ..., 'aktif' => 1])`; pesan gagal umum ("No. HP atau password salah"), jangan bocorkan apakah nomor terdaftar. Demo error: `?gagal=1`.
- Throttle login (`RateLimiter`, mis. 5 percobaan/menit per no_hp+IP). `session()->regenerate()` setelah login.
- Setelah login, redirect sesuai peran (owner → `/owner`, kasir → `/kasir`, pelanggan → `redirect()->intended('/')`).
- Member walk-in (A5) punya baris `pengguna` tanpa password. Kalau nomor itu daftar online, jangan langsung mengambil alih akun (siapa pun bisa mengetik nomor orang). UI menyuruh "minta kasir mengaktifkan akun" **[Asumsi]**. **[Keputusan]** alur aktivasi: kasir set password awal, atau OTP WA (P3).
- Lupa password: tanpa OTP; tautan WA ke toko, owner mereset password **[Asumsi]**. Butuh aksi reset password di halaman owner (belum ada).

---

## 24. Beranda

`pelanggan/beranda` di `/` (`pelanggan.beranda`). `welcome.blade.php` dibiarkan, tidak dipakai. Fungsi F1, N2.
Banner geser (scroll-snap + titik) → kartu pesanan berjalan (login saja) → info ongkir/minimal/jam → kategori → Paling Laris (8) → ajakan tukar minyak + saldo.

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$banner` | `Banner::where('aktif', 1)->where('mulai','<=',now())->where('selesai','>=',now())->orderBy('urutan')` (tabel `banner` belum ada, bagian 15) |
| pesanan berjalan | pesanan terbaru milik pelanggan dengan status bukan `selesai`/`dibatalkan` |
| `$kategori` | `kategori` (kolom `ikon` sudah ada di skema v2, isi nama Material Symbols) |
| Paling Laris | `SUM(penjualan_detail.jumlah)` 30 hari terakhir, transaksi `selesai`, limit 8. Cache ±1 jam |
| info ongkir/minimal/jam | `pengaturan` |

**Edge case**
- Tidak ada banner aktif → bagian banner tidak tampil. Gambar banner dari storage publik dengan `alt` = judul.

---

## 25. Katalog

`pelanggan/produk` di `/produk` (`pelanggan.produk`). Fungsi F1.
Query: `q` (nama/brand), `kategori` (id), `urut` (`laris` | `termurah` | `termahal` | `nama`).

**Data dummy → sumber**
- `Produk::with('varian.satuan')` + filter; harga "mulai" = harga satuan termurah dari varian yang stoknya > 0.
- Sekarang filter/sort jalan di collection (`sortBy` dengan closure). Backend: pindah ke query + `paginate(24)->withQueryString()` (TODO di view).

**Edge case**
- `q` dipakai dengan binding/`like` biasa, bukan raw SQL. Batasi panjang `q` (max 100).
- Produk nonaktif tidak tampil. Produk yang semua variannya habis tetap tampil dengan badge "Stok habis" dan diurutkan ke bawah.

---

## 26. Detail Produk

`pelanggan/produk-detail` di `/produk/{id}` (`pelanggan.produk.detail`, `whereNumber`). Fungsi F2. Halaman sendiri supaya tautannya bisa dibagikan.
Pilih ukuran (varian, chip; habis = disabled) → pilih satuan (kartu dibuat JS dari `#data-varian`, label "hemat", disabled kalau `isi` > stok) → jumlah (maks `floor(stok/isi)`) → Tambah ke Keranjang.

**Route**
- `POST /keranjang` field `satuan_id`, `jumlah` (sekarang toast demo).

**Validasi & keamanan**
- `satuan_id exists`, satuan milik varian aktif; `jumlah integer|min:1`. Server cek stok: `jumlah × isi ≤ stok varian` (dalam satuan terkecil). Harga **tidak** dikirim dari klien.
- Produk tidak ada / nonaktif → 404.

---

## 27. Keranjang

`pelanggan/keranjang` di `/keranjang`. Fungsi F3. Simulasi `?kosong=1`, `?tamu=1`.
Baris: stepper + hapus; cek stok per varian lintas baris (mis. Teh 350 ml satuan Pcs dan Dus menghitung stok yang sama); bar kemajuan minimal order; tombol checkout `aria-disabled` kalau ada error; tamu → "Masuk untuk Checkout".

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$keranjang` (satuan_id, varian_id, nama, ukuran, nama_satuan, isi, harga, jumlah, stok) | **[Diputuskan 9 Des]** session saja untuk tamu dan login, tanpa tabel `keranjang`. Harga dan stok dicek ulang saat checkout |

**Route**
- `PATCH /keranjang/{satuan_id}` (jumlah), `DELETE /keranjang/{satuan_id}`. Harga dan stok selalu diambil ulang dari DB saat render.

**Edge case**
- Harga berubah sejak dimasukkan → tampil harga terbaru (snapshot hanya saat pesanan dibuat).
- Stok kurang dari jumlah di keranjang → tombol checkout terkunci + pesan per baris (contoh dummy: Teh 6 > stok 5).
- Produk dihapus/nonaktif → baris dibuang dengan pesan.

---

## 28. Checkout

`pelanggan/checkout` di `/checkout` (login wajib). Fungsi F4, G1, G2, G5, H1–H3, J2a. Simulasi `?tutup=1` (lewat jam pesan terakhir).
Cara terima (antar disabled kalau di bawah minimal order) → alamat (jarak dihitung JS; > jarak maks = disabled) + peta Leaflet (titik toko, titik alamat, garis putus) → catatan → metode bayar (COD jadi "Bayar di Toko" saat ambil) → pakai poin → ringkasan.

**Peta (Leaflet)**
- `pelanggan/partials/peta.blade.php`: Leaflet 1.9.4 dari unpkg dengan SRI, tanpa npm. Helper `window.jarakKm`, `window.hitungOngkir`, `window.buatPeta`. Ubin OSM + atribusi wajib tampil; tile OSM punya kebijakan pemakaian wajar (cocok untuk trafik toko kecil, bukan trafik besar).
- Jarak di klien hanya tampilan. **Server menghitung ulang** jarak (Haversine dari `lat_toko/lng_toko` pengaturan), ongkir, subtotal, potongan, dan total. Nilai dari klien diabaikan.

**Route & field**
- `POST /checkout` → `pengambilan` (`antar`|`ambil`), `alamat_id` (wajib jika antar), `catatan` (max 255), `metode` (`cod`|`qris`|`transfer`), `pakai_poin` (bool), `jumlah_poin`.
- Hasil: QRIS/transfer → redirect `pelanggan.bayar` (status `menunggu_pembayaran`, `batas_bayar = now + batas_bayar_menit`). COD → status `baru`, redirect detail pesanan.

**Satu `DB::transaction`**
1. Cek jam pesan terakhir dan minimal order (antar).
2. `alamat_id` milik user (`where('pengguna_id', auth()->id())`), punya lat/lng, jarak ≤ `jarak_maks_km`.
3. Kunci varian (`lockForUpdate`), potong stok lewat StokService (tolak kalau kurang, pesan per barang).
4. Kunci saldo poin, tulis `mutasi_poin` jenis `pakai`; `potongan_poin = jumlah_poin × nilai_poin_rupiah`.
5. Simpan `penjualan` (snapshot penerima/alamat/lat/lng/jarak), `penjualan_detail` (snapshot nama + ukuran + harga), `pembayaran`, `riwayat_status`. Kosongkan keranjang.

**Validasi poin**
- `jumlah_poin` ≥ `minimal_tukar_poin`, ≤ saldo, dan potongan ≤ subtotal (ongkir tidak bisa dibayar poin) **[Asumsi]**.

**[Keputusan]**
- Pembulatan ongkir: sekarang `ceil(km × tarif / 1000) × 1000` **[Asumsi, Hal terbuka #12]**.
- Kunci `pengaturan` sudah di `PengaturanSeeder` (bagian 0b), termasuk titik toko `-6.5538989, 107.7679556`. Rekening = 3 kunci (`nama_bank`, `no_rekening`, `nama_pemilik_rekening`), bukan array `rekening` seperti dummy pelanggan.
- Tarif per kg / batas berat (Hal terbuka #1) belum dipakai di UI.

**Edge case**
- Dua pelanggan checkout barang terakhir bersamaan → lock varian, yang kedua ditolak dengan pesan stok.
- Submit ganda → tombol dikunci JS; server: redirect setelah POST, keranjang kosong membuat submit kedua gagal.
- Alamat tanpa pin (data lama) → tidak bisa dipilih untuk antar.

---

## 29. Bayar / Unggah Bukti

`pelanggan/bayar` di `/pesanan/{id}/bayar` (`pelanggan.bayar`). Fungsi H2, H3, H5.
Simulasi: `?metode=qris|transfer`, `?status=menunggu|menunggu_verifikasi|ditolak|kedaluwarsa`.
Total + tombol salin → hitung mundur ke `batas_bayar` → QRIS (gambar dari pengaturan; sekarang placeholder, bukan QR palsu) atau rekening + salin → unggah bukti (pratinjau, cek tipe/ukuran di klien).

**Route**
- `POST /pesanan/{id}/bukti` field `bukti` (file). Simpan ke tabel `bukti_bayar`, `pembayaran.status` → `menunggu_verifikasi`, muncul di Verifikasi owner (bagian 6).

**Keamanan (wajib)**
- Policy: pesanan milik `auth()->id()`, kalau bukan → 404. Hanya bisa unggah saat `menunggu_pembayaran` dan pembayaran `menunggu`/`ditolak`, metode `qris`/`transfer`, belum lewat `batas_bayar`.
- `bukti required|file|mimes:jpg,jpeg,png,webp|max:2048`. Simpan di disk **private** (`storage/app/private`) dengan nama acak (`store()`), tampilkan ke owner lewat route ber-auth, bukan URL publik.
- Hitung mundur di klien hanya tampilan; status kedaluwarsa ditentukan server (scheduler/command membatalkan pesanan lewat batas + mengembalikan stok dan poin).

**Edge case**
- Bukti ditolak → tampil `alasan_tolak`, boleh unggah ulang (batas waktu tetap atau diperpanjang? **[Keputusan]**).
- Halaman dibuka setelah lunas → redirect ke detail pesanan.

---

## 30. Pesanan Saya + Detail

`pelanggan/pesanan` (`/pesanan`, tab `?tab=berjalan|riwayat`) dan `pelanggan/pesanan-detail` (`/pesanan/{id}`). Fungsi F6, I3, F9.
Daftar: kartu (faktur, waktu, cara terima, barang pertama + jumlah lain, metode, total, badge status) + strip "Bayar Sekarang" untuk yang belum dibayar.
Detail: status + pesan → timeline (I3, tanpa peta live; langkah `menunggu_pembayaran` tidak tampil untuk COD; langkah 4 = `diantar` atau `siap_diambil`) → barang → pengantaran/ambil → pembayaran → aksi (Lihat Struk + Pesan Lagi saat selesai, Tanya Toko via WA, Batalkan).

**Data dummy → sumber**
| Variabel | Sumber |
|---|---|
| `$semuaPesanan` / `$pesanan` | `Penjualan::where('pelanggan_id', auth()->id())->whereIn('kanal', ['online','manual'])->with('detail','pembayaran','riwayatStatus')->latest()->paginate(10)` |
| `pembayaran` (satu objek) | `pembayaran` terakhir milik penjualan. **[Catatan]** skema boleh beberapa pembayaran |
| `detail[].nama_barang`, `nama_satuan` | snapshot di `penjualan_detail` |
| waktu tiap langkah timeline | `riwayat_status.ke_status` + `created_at` |

**Route**
- `PATCH /pesanan/{id}/batal` field `alasan_batal` (radio, wajib). Halaman detail memakai polling (TODO) `GET /pesanan/{id}/status` (JSON) tiap ±30 detik selama belum final.
- Lihat Struk: sekarang menunjuk `kasir.struk?digital=1` (sementara). Backend: `URL::temporarySignedRoute` ke route struk digital publik; jangan buka route kasir untuk pelanggan.
- Pesan Lagi: `POST /pesanan/{id}/ulang` → isi keranjang dengan barang yang sama memakai harga dan stok terbaru (sekarang toast).

**Keamanan & edge case**
- Policy `view`: pemilik saja; ID orang lain → **404** (bukan 403) supaya tidak membocorkan keberadaan pesanan. Test wajib: pelanggan A membuka `/pesanan/{id_milik_B}`.
- Batal hanya saat `menunggu_pembayaran`/`baru` **[Asumsi, Hal terbuka #4]**. Server cek ulang status setelah `lockForUpdate` (kasir mungkin baru mengubah ke `disiapkan`). Batal → stok kembali (StokService), poin kembali (`mutasi_poin` jenis `kembali`), tulis `riwayat_status`.
- Batal setelah unggah bukti (`menunggu_verifikasi`): UI memberi tahu refund diurus via WA. **[Keputusan]** boleh batal di kondisi ini atau tidak.

---

## 31. Akun & Alamat

`pelanggan/akun` di `/akun`. Fungsi A3 + pin peta (G1). `?tambah_alamat=1&kembali=checkout` membuka form alamat langsung dan (backend) kembali ke checkout setelah simpan.
Profil (inisial, nama, no HP, saldo poin → Tukar Minyak) → daftar alamat (jarak dari toko, label di luar area, Ubah/Jadikan utama/Hapus) → Ubah Password → Keluar.
Form alamat (sheet): peta dengan **pin tetap di tengah** (peta yang digeser; `lat`/`lng` hidden diisi dari tengah peta) + "Pakai lokasi saya" (geolocation, butuh HTTPS di hosting) → label (chip cepat) → nama & no HP penerima → alamat lengkap → utama.

**Route & field**
- `POST /akun/alamat`, `PUT /akun/alamat/{id}`, `PATCH /akun/alamat/{id}/utama`, `DELETE /akun/alamat/{id}`. Field: `label`, `nama_penerima`, `no_hp_penerima`, `alamat_lengkap`, `lat`, `lng`, `utama`, `kembali`.
- `PUT /akun/password`: `current_password` (rule `current_password`), `password min:8|confirmed`.

**Validasi & keamanan**
- `lat between:-90,90`, `lng between:-180,180`, wajib. Alamat di luar area boleh disimpan (hanya bisa ambil di toko), sesuai pesan di UI **[Asumsi]**.
- Semua aksi alamat pakai `auth()->user()->alamat()->findOrFail($id)` (bukan `Alamat::find`).
- Set utama: dalam transaksi, set `utama = 0` untuk alamat lain milik user. Alamat utama tidak bisa dihapus (tombol disembunyikan; server juga menolak).
- `kembali` hanya menerima nilai `checkout` (whitelist), jangan redirect ke URL bebas (open redirect).
- Batas 5 alamat per pelanggan **[Asumsi]**. Ganti nomor HP hanya lewat toko (nomor = username login).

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
