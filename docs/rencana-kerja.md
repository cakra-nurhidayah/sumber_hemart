# Rencana Kerja — Sumber Hemart

Daftar yang masih harus dikerjakan, urut dari atas. Disusun 17 Desember 2026 setelah kode dari dua laptop digabung.
Centang (`[x]`) kalau selesai. Satu poin dipegang satu orang supaya file yang sama tidak diubah berdua.

**Posisi sekarang:** semua halaman owner, kasir, dan pelanggan sudah memakai data nyata; 121 test lolos.
Yang belum ada: data toko, perbaikan tampilan, uji menyeluruh, dan hosting.

> `CLAUDE.md` masih menulis deadline 14 Desember 2026, yang sudah lewat. Isi tanggal barunya di sana.

## 1. Samakan kode (hari ini)

- [ ] 1.1 Commit dan push kode gabungan ke `frontend-pelanggan`.
- [ ] 1.2 Teman pull sebelum mulai mengerjakan apa pun.
- [ ] 1.3 Bagi tugas: satu orang bagian 2 (tampilan), satu orang bagian 3 (data).

## 2. Perbaikan tampilan (sisa dari 14 temuan)

Nomor dalam kurung = nomor temuan asli. Temuan 1 (tampilannya) dan 2 sudah selesai.

**Wajib sebelum data produk ditampilkan**
- [ ] 2.1 (7) Produk tanpa ukuran tampil "—". Kosongkan saja. **275 dari 640** produk mitra tidak punya ukuran.
- [ ] 2.2 (8) Titik nyasar di keranjang kalau merek kosong. **Semua 640** produk mitra tidak punya merek.

**Wajib sebelum demo**
- [ ] 2.3 (3) Isian checkout hilang saat server menolak: catatan, cara terima, alamat, metode bayar, dan poin.
- [ ] 2.4 (4) Pesanan COD yang dibatalkan masih berlabel "Bayar ke pengantar".
- [ ] 2.5 (5) Pesan validasi berbahasa Inggris → buat `lang/id/validation.php`.
- [ ] 2.6 (1) Pesan tolak dari server saat toko belum buka (`PenjualanService::simpanOnline()`), samakan dengan tampilannya.
- [ ] 2.7 (12) Kasir tanpa produk: beri keterangan.
- [ ] 2.8 (13) Teks "Ukuran: Ukuran baru", "−Rp 0", dan "Habis" yang tercoret.

**Kalau sempat**
- [ ] 2.9 (6) Halaman 403/404 sendiri: logo, teks Indonesia, tombol kembali.
- [ ] 2.10 (9) Kolom tanggal Laporan terlalu sempit di tablet.
- [ ] 2.11 (10) Ikon gepeng di Pengaturan dan detail pesanan kasir.
- [ ] 2.12 (11) Menu Pengaturan di sidebar owner tersembunyi di laptop kecil.
- [ ] 2.13 (14) Hapus `welcome.blade.php` dan `public/images/dummy`.

## 2b. Temuan audit 17 Desember (dicoba dengan 640 produk mitra di database test)

**Sebelum website dipublikasikan**
- [ ] 2b.1 Rokok (57 produk) dan Obat & Kesehatan (26 produk) ikut tampil di website. PP 28/2024 Pasal 434 melarang jual rokok lewat situs web tanpa verifikasi umur; obat juga diatur BPOM. Usul: kedua kategori hanya dijual di kasir. Sekarang belum ada penanda "hanya kasir". **[Keputusan]**
- [ ] 2b.2 Perbarui package (`composer update`, tetap Laravel 12): `composer audit` menemukan celah di Laravel, Symfony, dan Guzzle. Jalankan semua test sesudahnya.

**Sebelum impor data**
- [ ] 2b.3 Impor file yang sama dua kali menggandakan 167 produk tanpa barcode. Tolak kalau kategori + nama + ukuran sudah ada.
- [ ] 2b.4 19 nama produk masih memuat ukuran yang tidak terbaca (mis. `Kl65Ml`). Pindahkan ke kolom ukuran.

**Fungsi P2 yang belum lengkap**
- [ ] 2b.5 (G3, B6) "Tarif berat per kg" di Pengaturan bisa diisi tapi tidak memengaruhi ongkir. Pakai, atau sembunyikan isiannya.
- [ ] 2b.6 (J3) Owner belum bisa melihat riwayat poin pelanggan, padahal bisa mengoreksinya.

**Kecil**
- [ ] 2b.7 (D2) Kartu stok tercatat tapi belum ada halaman untuk melihatnya.
- [ ] 2b.8 (A3) Pelanggan tidak bisa mengubah namanya sendiri.
- [ ] 2b.9 Deadlock saat ±4 transaksi tepat bersamaan (1 dari 40 gagal, stok tetap benar). Tambah percobaan ulang dan pesan yang ramah.

## 2c. Revisi 17 Desember (selesai)

Rinciannya di `catatan-backend.md` bagian 0d.

- [x] 2c.1 Tanpa minimal belanja antar, transfer bank dihapus, alasan ongkir opsional.
- [x] 2c.2 Pesanan kasir: satu kolom memanjang, dropdown pengantar, tanpa centang.
- [x] 2c.3 Ekspor laporan penjualan (CSV) dan kartu "Transaksi Hari Ini".
- [x] 2c.4 Cek pembayaran QRIS pindah dari owner ke kasir; nama kasir tampil di Transaksi, Laporan (Per Kasir), dan ekspor.

## 3. Isi data toko

Database aplikasi masih kosong. Tanpa bagian ini katalog, kasir, dan checkout tidak bisa didemokan.

- [ ] 3.1 Pengaturan: nomor WA, alamat toko, gambar QRIS, daftar pengantar. Minta ke mitra. Selama QRIS kosong, checkout hanya menampilkan COD. Database yang dibuat sebelum 17 Des: ubah Minimal order jadi 0.
- [ ] 3.2 Impor `produk-mitra.csv`. Sudah dicek pembaca impor: 640 baris valid, 0 bermasalah.
- [ ] 3.3 Periksa 53 baris di `perlu-dicek.csv`: 16 harga jual kosong, 16 nama + ukuran dobel, 15 barcode dobel, 6 harga jual di bawah modal.
- [ ] 3.4 Isi stok awal. Impor **tidak** mengisi stok, jadi semua produk tampil "Habis" sampai diisi lewat Barang Masuk atau Stock Opname. Untuk demo cukup ±30 produk.
- [ ] 3.5 Lengkapi ±30 produk demo: foto, stok minimum, dan satuan rencengan/dus. Di file mitra semuanya eceran, jadi harga grosir belum ada sama sekali.
- [ ] 3.6 Isi 1–2 supplier dan 1 banner (1280×720).

## 4. Uji menyeluruh

- [ ] 4.1 Pesanan online COD: daftar → belanja → antar → selesai.
- [ ] 4.2 Pesanan QRIS: unggah bukti → ditolak → unggah ulang → disetujui → selesai.
- [ ] 4.3 Pesanan WA/telepon: catat → kirim tagihan → unggah bukti → cek pembayaran.
- [ ] 4.4 Kasir: scan barcode dengan alat asli, tunai + kembalian, cetak struk 58 mm, struk lewat WA.
- [ ] 4.5 Minyak: setoran diterima dan ditolak, tukar poin jadi potongan dan tunai.
- [ ] 4.6 Stok: barang masuk, retur, opname; cocokkan dengan kartu stok dan laporan.
- [ ] 4.7 Dua HP membeli stok terakhir bersamaan: hanya satu yang berhasil.
- [ ] 4.8 Buka semua halaman di HP, tablet, dan laptop dengan data asli.

## 5. Hosting

- [ ] 5.1 Pilih hosting: PHP 8.2+, MySQL, dan cron job.
- [ ] 5.2 `.env` di server: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` memakai https, `SESSION_SECURE_COOKIE=true`. Jangan di-commit.
- [ ] 5.3 Jalankan `npm run build` lalu unggah `public/build` (folder itu tidak ikut GitHub).
- [ ] 5.4 `migrate`, seeder (sebelum `config:cache`, karena `PenggunaSeeder` membaca `.env` langsung), `storage:link`, dan password baru yang kuat untuk semua akun.
- [ ] 5.5 Cron `schedule:run` tiap menit (pembatalan otomatis pesanan yang lewat batas bayar).
- [ ] 5.6 Backup database sebelum demo dan coba pulihkan sekali.

## 6. Tanya Kak Prasetya

Sekarang masih asumsi kita (rinciannya di `catatan-backend.md` bagian 0c).

- [ ] 6.1 Pembatalan pesanan yang sudah dibayar, dan ongkirnya kembali atau tidak.
- [ ] 6.2 Barang tidak lengkap: diganti, dikurangi, atau batal?
- [ ] 6.3 Bukti QRIS sekarang dicek kasir. Apakah kasir bisa melihat uang masuk (aplikasi/notifikasi QRIS atau soundbox)?
- [ ] 6.4 Jam pesanan 07.00–20.00, tanpa minimal belanja antar, tanpa transfer bank (hanya COD dan QRIS), dan jarak maksimal 10 km.
- [ ] 6.5 Merek dan ukuran kertas printer struk.
- [ ] 6.6 Tarif antar barang berat. Sekarang dikoreksi manual oleh kasir; tarif per kg di Pengaturan belum ikut dihitung.

## 7. Dokumen dan pengumpulan

- [ ] 7.1 Perbarui `Memori-Proyek-Sumber-Hemart.docx`.
- [ ] 7.2 Ganti `README.md` bawaan Laravel: isi proyek dan cara menjalankan, tanpa password.
- [ ] 7.3 PR `frontend-pelanggan` → `main`. `main` sudah tertinggal jauh.
- [ ] 7.4 Siapkan akun dan urutan demo, lalu latihan sekali dari awal sampai akhir.
- [ ] 7.5 Laporan: tulis asumsi dan fitur yang ditunda apa adanya.

## Tidak dikerjakan dulu

Diskon, kasbon, kedaluwarsa, peran gudang, payment gateway, scan kamera, riwayat harga, batalkan stok keluar, dan sisanya di `catatan-backend.md` bagian 0c.
