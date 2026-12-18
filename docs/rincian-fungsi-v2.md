<!-- Konversi Markdown dari "Rincian Fungsi dan Alur Sistem Sumber Hemart.docx" (Draft v2, 8 Des 2026). Isi tidak diubah. Jika berbeda, file .docx yang berlaku. -->

# Rincian Fungsi dan Alur Sistem Sumber Hemart

> **Perubahan 17 Desember 2026 (keputusan Cakra, belum masuk ke file .docx).** Kalau berbeda dengan isi di bawah, daftar ini yang berlaku:
>
> - **H3 transfer bank dihapus.** Online: COD dan QRIS. Kasir: tunai dan QRIS. (Juga untuk E3, H5, M1, alur 5.1–5.3.)
> - **G5:** tanpa minimal belanja antar (nilai awal 0), ongkir tetap dibayar. Owner masih bisa mengisi minimalnya.
> - **I4:** daftar barang tetap ada dan bisa dicetak, tanpa centang.
> - **I5:** nama pengantar dipilih dari daftar yang diisi owner di Pengaturan.
> - **H4:** bukti QRIS dicek kasir, bukan owner. Nama kasir yang menerima pembayaran tercatat dan tampil di laporan owner.
> - **L7 (P3) sudah dibuat:** ekspor laporan penjualan ke CSV.

Disusun oleh Cakra · 8 Desember 2026 · Draft v2 (sebagian sudah
dikonfirmasi mitra 8 Desember 2026; sisanya belum disepakati)

Sumber: wawancara mitra 30 November 2026 (narasumber Kak Prasetya,
owner), konfirmasi lanjutan dengan owner 8 Desember 2026, mockup awal
sisi customer, dan tambahan fitur dari tim: barcode, leaderboard produk
terlaris, login, penukaran minyak jelantah menjadi poin. Hal yang belum
dijawab mitra ditandai **[Asumsi]** dan dikumpulkan di bagian 10; hal
teknis yang sengaja ditunda ditandai **[Dibahas di mode backend]**.
Perubahan utama dari v1: poin hanya dari setoran minyak (bukan dari
belanja), banner promosi baru, parameter ongkir diatur di Pengaturan,
koordinat toko asli, dan akun gudang ditunda ke bagian 12.

## 1. Gambaran Sistem

Website responsive (mobile-first) untuk Sumber Hemart, grosir/minimarket
di Subang, yang menggabungkan empat hal:

- Pemesanan dan pengantaran milik toko sendiri, supaya tidak kena
  potongan aplikasi 25% seperti di GrabMart.

- Kasir (POS) dan stok yang tidak bisa minus dan bisa di-restock,
  menggantikan Osera.

- Laporan untuk owner yang bisa dibuka dari HP.

- Program tukar minyak jelantah (permintaan langsung owner): setoran
  minyak menjadi poin, poin bisa ditukar ke rupiah, dan dipromosikan
  lewat banner di beranda pelanggan.

Fakta dari wawancara yang paling mengikat desain: ±2.000 produk; satu
brand sering punya beberapa ukuran (ml) yang tertukar dan harganya beda;
ada penjualan eceran dan rencengan; stok sekarang dicatat manual di
kertas dan kurang akurat; kasir 2 orang dengan 4 scanner, 1 tablet, 1
komputer; struk wajib; Wi-Fi tersedia.

## 2. Aktor dan Hak Akses

| Aktor                          | Perangkat         | Boleh                                                                                                                                                                                          | Tidak boleh                                                                         |
|--------------------------------|-------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------------|
| Pelanggan (wajib daftar/login) | HP                | Lihat produk, memesan, bayar, melihat status dan riwayat pesanan, saldo poin dan riwayat setoran minyak (halaman Tukar Minyak)                                                                 | Melihat data pelanggan lain atau data internal toko                                 |
| Kasir (2 orang)                | Tablet / komputer | Transaksi kasir, menerima dan memproses pesanan online, mengubah status pesanan, input setoran minyak (diterima atau ditolak dengan alasan), cetak/kirim struk                                 | Mengubah harga, stok, pengaturan (termasuk tarif minyak dan nilai poin), dan banner |
| Owner (Kak Prasetya)           | HP dan komputer   | Semua fungsi: ubah harga dan stok, restock, opname, supplier, diskon, pengaturan (ongkir, titik toko, tarif minyak, nilai poin), banner promosi, laporan, akun staf, verifikasi bukti transfer | -                                                                                   |

Staf gudang tidak punya akun di MVP (keputusan 8 Desember 2026);
permintaan mitra tentang akun gudang dicatat sebagai pengembangan
selanjutnya di bagian 12. Pengantar juga tidak punya akun
**[Asumsi]**; nama pengantar dipilih kasir saat menandai pesanan
“diantar”. Wawancara 7.3 menyebut hanya owner yang boleh mengubah harga
dan stok, jadi input barang masuk juga hanya owner.

## 3. Keputusan Desain

| Topik             | Keputusan                                                                                                                                                                                                                                                         | Dasar                                                                                      |
|-------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------|
| Prioritas scope   | POS + stok + pesanan online jadi inti (P1); sasaran proyek P1 dan P2; sisi customer dibuat sederhana                                                                                                                                                              | Masalah utama mitra: Osera error dan komisi GrabMart; sasaran P1 + P2 diputuskan tim 8 Des |
| Pelacakan pesanan | Timeline status, tanpa peta live                                                                                                                                                                                                                                  | Wawancara 9.2: status “diproses, diantar, selesai” cukup                                   |
| Pembayaran        | COD, QRIS, transfer manual dengan verifikasi; tanpa payment gateway dan tanpa virtual account                                                                                                                                                                     | Wawancara 4.5 dan 6.1                                                                      |
| Ongkir            | Jarak garis lurus (Haversine) × Rp5.000/km; tarif berat, minimal order, dan area maksimal diatur owner di Pengaturan; ongkir bisa diubah manual                                                                                                                   | Wawancara 5.1; dikonfirmasi 8 Des                                                          |
| Stok              | Satu sumber data untuk kasir dan online; stok dipotong saat pesanan dibuat dan dikembalikan saat batal                                                                                                                                                            | Saran (keputusan terbuka no. 5)                                                            |
| Stok habis        | Pesanan ditolak otomatis                                                                                                                                                                                                                                          | Wawancara 5.5                                                                              |
| Satuan jual       | Eceran dan rencengan, dengan harga berbeda                                                                                                                                                                                                                        | Wawancara 3.2                                                                              |
| Akun pelanggan    | Wajib daftar dan login                                                                                                                                                                                                                                            | Wawancara 5.8                                                                              |
| Poin              | Poin hanya didapat dari setoran minyak jelantah, bukan dari belanja. Tarif minyak dan nilai poin diatur owner di Pengaturan, tidak ditulis permanen di kode; default 1 poin = Rp1.000 (1 kg = 8 poin). Poin bisa ditukar menjadi potongan belanja atau uang tunai | Permintaan owner dan konfirmasi mitra, 8 Des                                               |
| Minyak jelantah   | Tarif Rp8.000/kg; minyak wajib sudah disaring; menjadi halaman tambahan Tukar Minyak                                                                                                                                                                              | Dikonfirmasi owner, 8 Des                                                                  |
| Banner promosi    | Tabel banner sendiri di database yang sama, bukan database terpisah                                                                                                                                                                                               | Permintaan mitra 8 Des; shared hosting cukup satu database                                 |
| Akun gudang       | Tidak ada di MVP; ditunda ke pengembangan selanjutnya (bagian 12)                                                                                                                                                                                                 | Keputusan 8 Des; skema peran tidak diubah                                                  |
| Lokasi toko       | Titik toko lat -6.5538989, lng 107.7679556, dipakai untuk menghitung ongkir                                                                                                                                                                                       | Google Maps “Sumber Hemart”, 8 Des                                                         |
| Tampilan          | Warna hijau, putih, kuning; web saja, tidak ada aplikasi native                                                                                                                                                                                                   | Permintaan tim                                                                             |

## 4. Daftar Fungsi per Modul

Prioritas: **P1** wajib ada di MVP, **P2** juga menjadi sasaran proyek
dan dikerjakan setelah P1 jalan (bagian 11), **P3** tahap lanjut atau
jika ada sisa waktu.

### A. Akun dan Login

| Kode | Fungsi               | Penjelasan                                                                                        | Prioritas |
|------|----------------------|---------------------------------------------------------------------------------------------------|-----------|
| A1   | Registrasi pelanggan | Nama, nomor HP (unik), password                                                                   | P1        |
| A2   | Login dan logout     | Semua peran; setelah login diarahkan sesuai peran                                                 | P1        |
| A3   | Profil dan alamat    | Pelanggan menyimpan alamat dan titik lokasi                                                       | P1        |
| A4   | Kelola akun staf     | Owner membuat akun kasir                                                                          | P1        |
| A5   | Member walk-in       | Kasir mendaftarkan pembeli toko (nama + HP) agar bisa setor minyak jelantah dan mengumpulkan poin | P2        |

### B. Produk dan Satuan (Owner)

| Kode | Fungsi                | Penjelasan                                                                                                                                                                        | Prioritas |
|------|-----------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| B1   | Kelola produk         | Nama, brand, kategori, foto (opsional), status aktif                                                                                                                              | P1        |
| B2   | Varian ukuran         | Tiap ukuran (mis. 250 ml dan 500 ml) jadi varian terpisah dengan SKU, barcode, dan harga sendiri. Ukuran selalu ikut tampil di nama. Ini jawaban untuk masalah mili yang tertukar | P1        |
| B3   | Satuan jual           | Eceran (pcs) dan rencengan/dus, dengan isi (konversi) dan harga sendiri                                                                                                           | P1        |
| B4   | Impor produk dari CSV | Untuk ±2.000 item; ada preview dan daftar baris yang gagal                                                                                                                        | P1        |
| B5   | Edit harga            | Satuan dan massal (impor ulang CSV harga), karena data harga di file mitra belum terbaru                                                                                          | P1        |
| B6   | Berat per varian      | Dipakai menghitung ongkir berbasis kg                                                                                                                                             | P2        |
| B7   | Harga beli (modal)    | Terisi dari restock; dipakai untuk laporan laba                                                                                                                                   | P2        |
| B8   | Diskon dan promo      | Potongan nominal atau persen per varian dengan periode; aturan detail belum diketahui                                                                                             | P3        |
| B9   | Tanggal kedaluwarsa   | Belum dijawab mitra                                                                                                                                                               | P3        |

### C. Barcode

| Kode | Fungsi                          | Penjelasan                                                                                                                              | Prioritas |
|------|---------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------|-----------|
| C1   | Barcode per satuan jual         | Satu varian boleh punya lebih dari satu barcode (eceran dan rencengan beda kode); kode harus unik                                       | P1        |
| C2   | Scan di kasir                   | Scanner USB umumnya bekerja seperti keyboard: scan mengetik kode lalu Enter di kolom pencarian, jadi cukup satu input yang selalu fokus | P1        |
| C3   | Barang tanpa barcode            | Dicari lewat nama atau SKU; kode internal bisa dibuat sistem                                                                            | P1        |
| C4   | Scan di form restock dan opname | Mempercepat input                                                                                                                       | P2        |
| C5   | Scan lewat kamera tablet/HP     | Alternatif jika scanner kurang                                                                                                          | P3        |

### D. Stok

| Kode | Fungsi                      | Penjelasan                                                                                        | Prioritas |
|------|-----------------------------|---------------------------------------------------------------------------------------------------|-----------|
| D1   | Stok per varian             | Disimpan dalam satuan terkecil; menjual 1 rencengan mengurangi sebanyak isinya                    | P1        |
| D2   | Kartu stok                  | Setiap perubahan stok tercatat: jenis, jumlah, stok sebelum dan sesudah, pelaku, waktu, referensi | P1        |
| D3   | Larangan stok minus         | Transaksi ditolak jika stok tidak cukup                                                           | P1        |
| D4   | Restock (barang masuk)      | Pilih supplier, item, jumlah, harga beli; stok bertambah                                          | P1        |
| D5   | Data supplier               | Nama dan contact person wajib (wawancara 3.6), plus nomor telepon                                 | P1        |
| D6   | Stock opname                | Hitung fisik, sistem tampilkan selisih, owner menyetujui penyesuaian dengan alasan                | P1        |
| D7   | Retur ke pabrik/supplier    | Mengurangi stok dan mencatat alasan                                                               | P2        |
| D8   | Barang rusak/hilang         | Pengurangan stok dengan alasan                                                                    | P2        |
| D9   | Stok minimum dan peringatan | Batas per varian; belum dijawab mitra                                                             | P2        |

### E. Kasir (POS)

| Kode | Fungsi              | Penjelasan                                                                          | Prioritas |
|------|---------------------|-------------------------------------------------------------------------------------|-----------|
| E1   | Layar kasir         | Scan atau cari produk, keranjang, ubah jumlah, hapus item                           | P1        |
| E2   | Pilih satuan        | Eceran atau rencengan per item                                                      | P1        |
| E3   | Metode bayar        | Tunai (hitung kembalian), transfer, QRIS                                            | P1        |
| E4   | Ukuran tampil jelas | Nama varian lengkap dengan ukuran di keranjang dan struk                            | P1        |
| E5   | Cetak struk         | Lewat browser dengan CSS lebar kertas struk; merek printer belum diketahui          | P1        |
| E6   | Struk via WhatsApp  | Tombol membuka link wa.me berisi tautan struk digital                               | P2        |
| E7   | Harga terkunci      | Kasir tidak bisa mengubah harga                                                     | P1        |
| E8   | Pilih member        | Cari lewat nomor HP; dipakai untuk menukar poin menjadi potongan belanja atau tunai | P2        |
| E9   | Riwayat dan void    | Daftar transaksi hari ini; pembatalan transaksi hanya oleh owner                    | P2        |
| E10  | Kasbon pelanggan    | Mitra menjawab “ada” tapi alurnya belum dijelaskan                                  | P3        |

### F. Katalog dan Pemesanan Online

| Kode | Fungsi                    | Penjelasan                                                                                                | Prioritas |
|------|---------------------------|-----------------------------------------------------------------------------------------------------------|-----------|
| F1   | Beranda                   | Kategori, pencarian, produk terlaris; banner promosi tukar minyak (N2, P2) tampil di bagian atas bila ada | P1        |
| F2   | Detail produk             | Pilih varian ukuran dan satuan; stok habis tidak bisa dipesan                                             | P1        |
| F3   | Keranjang                 | Jumlah dan subtotal                                                                                       | P1        |
| F4   | Checkout                  | Pilih antar atau pickup, alamat, catatan, metode bayar                                                    | P1        |
| F5   | Validasi stok             | Dicek saat checkout dan saat submit; yang habis ditolak otomatis                                          | P1        |
| F6   | Riwayat pesanan           | Daftar dan detail pesanan milik pelanggan sendiri                                                         | P1        |
| F7   | Notifikasi pesanan masuk  | Di tablet kasir: bunyi dan badge, dengan polling berkala                                                  | P1        |
| F8   | Pesanan manual            | Kasir mencatat pesanan yang masuk lewat WhatsApp/telepon ke sistem yang sama                              | P2        |
| F9   | Pembatalan oleh pelanggan | Sebelum status “Disiapkan”; kebijakan belum dijawab mitra                                                 | P2        |

### G. Ongkir

| Kode | Fungsi                          | Penjelasan                                                                                                                                                                                                                  | Prioritas |
|------|---------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| G1   | Titik lokasi pelanggan          | Pelanggan menandai pin di peta (Leaflet + OpenStreetMap) . Ini hanya untuk hitung jarak, bukan pelacakan                                                                                                                    | P1        |
| G2   | Hitung ongkir                   | Jarak dari titik toko ke titik pelanggan × tarif per km (Rp5.000, diambil dari Pengaturan), dibulatkan ke atas (belum final) **[Dibahas di mode backend]**. Jarak berupa garis lurus (rumus Haversine), bukan jarak jalan | P1        |
| G3   | Tarif berat                     | Tarif per kg dan batas berat diatur owner di Pengaturan; angka dan batas motor/mobil belum diberikan mitra **[Asumsi]**                                                                                                   | P2        |
| G4   | Ubah ongkir manual              | Kasir/owner bisa menyesuaikan ongkir pada pesanan jika hitungan otomatis tidak pas                                                                                                                                          | P1        |
| G5   | Minimal order dan area maksimal | Nilai minimal belanja dan jarak antar maksimal (km) diatur owner di Pengaturan                                                                                                                                              | P1        |

### H. Pembayaran Online

| Kode | Fungsi              | Penjelasan                                                                                                            | Prioritas |
|------|---------------------|-----------------------------------------------------------------------------------------------------------------------|-----------|
| H1   | COD                 | Dibayar saat barang sampai; kasir menekan “Selesai” setelah uang diterima                                             | P1        |
| H2   | QRIS toko           | Tampil gambar QRIS dan nominal; pelanggan unggah bukti                                                                | P1        |
| H3   | Transfer bank       | Tampil rekening toko; pelanggan unggah bukti                                                                          | P1        |
| H4   | Antrian verifikasi  | Daftar bukti yang perlu dicek, approve/tolak sekali tekan dari HP owner; mitra bilang pengecekan sekarang sangat lama | P1        |
| H5   | Batas waktu bayar   | Transfer/QRIS yang melewati batas (mis. 2 jam otomatis batal dan stok kembali                                         | P2        |
| H6   | Pembayaran campuran | Potongan dari tukar poin dipakai lebih dulu, sisanya dibayar dengan metode lain                                       | P2        |

### I. Pengantaran dan Status Pesanan

| Kode | Fungsi                          | Penjelasan                                                                                                      | Prioritas |
|------|---------------------------------|-----------------------------------------------------------------------------------------------------------------|-----------|
| I1   | Status pesanan                  | Menunggu Pembayaran → Baru → Disiapkan → Diantar (atau Siap Diambil untuk pickup) → Selesai; cabang: Dibatalkan | P1        |
| I2   | Ubah status                     | Kasir mengubah status; tiap perubahan mencatat siapa dan kapan                                                  | P1        |
| I3   | Timeline untuk pelanggan        | Pelanggan melihat status terkini dan riwayat waktunya                                                           | P1        |
| I4   | Daftar siap-siap (picking list) | Daftar barang untuk gudang, dengan ukuran ditebalkan                                                            | P2        |
| I5   | Nama pengantar                  | Dipilih kasir dari daftar staf                                                                                  | P2        |

### J. Poin (dari Minyak Jelantah)

| Kode | Fungsi                   | Penjelasan                                                                                                                                                                                                                                                             | Prioritas |
|------|--------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| J1   | Poin dari setoran minyak | Poin bertambah otomatis saat setoran minyak diterima: poin = (berat × tarif minyak per kg) ÷ nilai 1 poin (default Rp1.000, jadi 1 kg = 8 poin). Pembulatan poin pecahan **[Perlu dibahas di mode backend]**. Belanja di kasir maupun online TIDAK menghasilkan poin | P2        |
| J2   | Tukar poin ke rupiah     | Dua cara (dikonfirmasi mitra 8 Des): (a) potongan belanja di kasir atau checkout online, (b) uang tunai di kasir. Nilai rupiah = poin × nilai 1 poin dari Pengaturan; minimal poin yang bisa ditukar diatur owner                                                      | P2        |
| J3   | Riwayat poin             | Pelanggan dan owner bisa melihat mutasi poin (dapat dari setoran, pakai atau tarik saat ditukar, kembali, penyesuaian)                                                                                                                                                 | P2        |

### K. Tukar Minyak Jelantah (halaman tambahan)

| Kode | Fungsi                           | Penjelasan                                                                                                                                                                                                                  | Prioritas |
|------|----------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| K1   | Tarif minyak                     | Rp8.000 per kg (dikonfirmasi mitra 8 Des), disimpan di Pengaturan dan bisa diubah owner                                                                                                                                     | P2        |
| K2   | Setoran minyak                   | Kasir memilih member, memastikan minyak sudah disaring (syarat tampil di form), menimbang, input berat, memilih diterima atau ditolak; jika ditolak wajib isi alasan. Nilai rupiah dan poin dihitung otomatis lalu disimpan | P2        |
| K3   | Halaman Tukar Minyak (pelanggan) | Berisi syarat (minyak sudah disaring), tarif per kg, nilai 1 poin, saldo poin, dan riwayat setoran (diterima/ditolak beserta alasan)                                                                                        | P2        |
| K4   | Laporan minyak                   | Total kg terkumpul, jumlah setoran diterima dan ditolak, poin beredar, poin yang sudah ditukar                                                                                                                              | P2        |
| K5   | Penjemputan saat pengantaran     | Staf mengambil minyak ketika mengantar pesanan                                                                                                                                                                              | P3        |

### L. Laporan dan Leaderboard (Owner)

| Kode | Fungsi                      | Penjelasan                                                                               | Prioritas |
|------|-----------------------------|------------------------------------------------------------------------------------------|-----------|
| L1   | Dashboard                   | Penjualan hari ini, jumlah transaksi, pesanan online berjalan, stok menipis              | P1        |
| L2   | Laporan penjualan           | Harian dan bulanan, per kanal (kasir/online) dan per metode bayar                        | P1        |
| L3   | Leaderboard produk terlaris | Periode hari/minggu/bulan, urut berdasarkan jumlah atau omzet, gabungan kasir dan online | P1        |
| L4   | Laporan stok                | Stok saat ini dan stok menipis                                                           | P1        |
| L5   | Laporan laba                | Penjualan dikurangi modal; butuh harga beli (B7)                                         | P2        |
| L6   | Akses dari HP               | Semua laporan nyaman dibuka di layar kecil (wawancara 7.2)                               | P1        |
| L7   | Ekspor CSV                  | Untuk laporan                                                                            | P3        |

### M. Pengaturan (Owner)

| Kode | Fungsi                           | Penjelasan                                                                                                                                                                            | Prioritas |
|------|----------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| M1   | Pengaturan toko                  | Info toko, titik lokasi toko (lat -6.5538989, lng 107.7679556), jam buka, batas jam pesanan terakhir, rekening, gambar QRIS                                                           | P1        |
| M2   | Pengaturan ongkir                | Tarif per km (Rp5.000), tarif per kg, minimal order, area maksimal (km)                                                                                                               | P1        |
| M3   | Pengaturan tukar minyak dan poin | Tarif minyak per kg (Rp8.000), nilai 1 poin dalam rupiah, minimal poin untuk ditukar. Default 1 poin = Rp1.000 (1 kg = 8 poin) dan minimal tukar 8 poin (Rp8.000, setara 1 kg minyak) | P2        |

### N. Banner Promosi (Owner)

| Kode | Fungsi            | Penjelasan                                                                                                                                                                             | Prioritas |
|------|-------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-----------|
| N1   | Kelola banner     | Owner menambah, mengubah, menonaktifkan, dan menghapus banner: judul, gambar, tautan opsional (mis. ke halaman Tukar Minyak), urutan, status aktif, periode tayang (mulai dan selesai) | P2        |
| N2   | Tampil di beranda | Banner aktif yang berada dalam periode tayang tampil di beranda pelanggan sesuai urutan; jika tidak ada, area banner disembunyikan                                                     | P2        |

## 5. Alur Sistem

### 5.1 Pesanan online dengan pengantaran

| Langkah | Aktor             | Proses                                                                                                                                                                                                    |
|---------|-------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| 1       | Pelanggan         | Login, cari produk, pilih varian ukuran dan satuan, masukkan ke keranjang                                                                                                                                 |
| 2       | Pelanggan         | Checkout: pilih “Antar”, pilih alamat dan pin lokasi; sistem menghitung ongkir, mengecek minimal order dan batas jam pesanan                                                                              |
| 3       | Pelanggan         | Memilih pembayaran: COD, QRIS, atau transfer (opsional tukar poin sebagai potongan belanja)                                                                                                               |
| 4       | Sistem            | Dalam satu database transaction: kunci baris stok (dan saldo poin bila dipakai), cek stok cukup, potong stok, buat pesanan. Jika ada item habis, pesanan ditolak dan pelanggan diminta mengubah keranjang |
| 5       | Sistem            | COD: status “Baru”. QRIS/transfer: status “Menunggu Pembayaran”; pelanggan unggah bukti, owner approve, status jadi “Baru”. Jika melewati batas waktu: batal dan stok kembali                             |
| 6       | Kasir             | Mendapat bunyi/badge di tablet, membuka detail pesanan                                                                                                                                                    |
| 7       | Gudang + kasir    | Barang disiapkan sesuai daftar; kasir mengubah status menjadi “Disiapkan”                                                                                                                                 |
| 8       | Kasir             | Memilih pengantar dan menekan “Sedang diantar”; pelanggan melihat statusnya                                                                                                                               |
| 9       | Pengantar + kasir | Barang sampai. Untuk COD, uang diterima di lokasi. Kasir menekan “Selesai”                                                                                                                                |
| 10      | Sistem            | Mencatat penjualan final dan menyediakan struk (cetak atau WhatsApp). Belanja tidak menambah poin                                                                                                         |

Kasus khusus: barang ternyata tidak ada padahal tercatat → kasir
mengurangi item atau membatalkan, lalu stok dikoreksi lewat opname.
Pelanggan menolak COD → pesanan dibatalkan dan stok dikembalikan.

### 5.2 Pesanan pickup

Langkah 1 sampai 7 sama seperti 5.1, tanpa ongkir dan alamat. Setelah
disiapkan, status menjadi “Siap Diambil”. Pelanggan datang, membayar di
kasir (atau sudah transfer), lalu kasir menekan “Selesai”.

### 5.3 Transaksi di kasir

| Langkah | Aktor  | Proses                                                                                                                                           |
|---------|--------|--------------------------------------------------------------------------------------------------------------------------------------------------|
| 1       | Kasir  | Scan barcode (atau cari nama); item masuk keranjang dengan ukuran tampil jelas                                                                   |
| 2       | Kasir  | Mengubah jumlah atau satuan (eceran/rencengan) bila perlu                                                                                        |
| 3       | Kasir  | Opsional: pilih member lewat nomor HP                                                                                                            |
| 4       | Kasir  | Memilih metode bayar: tunai, transfer, QRIS (member bisa memakai poin sebagai potongan belanja)                                                  |
| 5       | Sistem | Dalam database transaction: cek stok, potong stok, simpan transaksi dengan harga saat itu, catat kartu stok. Jika stok kurang, transaksi ditolak |
| 6       | Sistem | Mencetak struk atau menyiapkan tautan struk untuk WhatsApp                                                                                       |

### 5.4 Restock

1.  Owner membuka “Barang Masuk”, memilih supplier (nama dan contact
    person tersimpan).

2.  Owner scan atau cari item, mengisi jumlah dan harga beli.

3.  Sistem menambah stok, mencatat kartu stok dan memperbarui harga beli
    terakhir.

### 5.5 Stock opname

1.  Owner membuat sesi opname (seluruh toko atau per kategori).

2.  Staf menghitung fisik; owner memasukkan hasil hitung.

3.  Sistem menampilkan selisih dengan stok sistem.

4.  Owner menyetujui; sistem membuat penyesuaian stok bertanda “opname”
    lengkap dengan alasan.

### 5.6 Setoran minyak jelantah (halaman Tukar Minyak)

| Langkah | Aktor     | Proses                                                                                                                                                                                                                                                                                                                                                                                                         |
|---------|-----------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| 1       | Pelanggan | Datang ke toko membawa minyak jelantah                                                                                                                                                                                                                                                                                                                                                                         |
| 2       | Kasir     | Membuka menu “Setoran Minyak”, mencari member lewat nomor HP                                                                                                                                                                                                                                                                                                                                                   |
| 3       | Kasir     | Memastikan minyak sudah disaring (syarat tampil di form), menimbang, lalu memilih diterima atau ditolak; jika ditolak wajib mengisi alasan                                                                                                                                                                                                                                                                     |
| 4       | Sistem    | Jika diterima: nilai = berat × tarif per kg (Rp8.000), lalu poin = nilai ÷ nilai 1 poin. Contoh dengan default 1 poin = Rp1.000: 1 kg = Rp8.000 = 8 poin; 2,5 kg = Rp20.000 = 20 poin. Pembulatan poin pecahan **[Perlu dibahas di mode backend]**. Tarif, nilai, dan poin saat itu disimpan di setoran; saldo poin member bertambah dan tercatat di riwayat poin. Jika ditolak: poin 0 dan alasan tersimpan |
| 5       | Pelanggan | Melihat saldo poin dan riwayat setoran di halaman Tukar Minyak                                                                                                                                                                                                                                                                                                                                                 |

### 5.7 Menukar poin ke rupiah

1.  Dua cara penukaran berlaku (dikonfirmasi mitra 8 Desember 2026):
    potongan belanja dan uang tunai. Nilai rupiah = poin × nilai 1 poin
    dari Pengaturan (default Rp1.000).

2.  Potongan belanja: di kasir (member dipilih lewat nomor HP) atau di
    checkout online, pelanggan memilih jumlah poin yang dipakai.
    Potongan tidak boleh melebihi total belanja, dicatat di kolom
    potongan_poin pada penjualan dan di mutasi poin jenis “pakai”. Sisa
    tagihan dibayar dengan metode lain.

3.  Tukar tunai: pelanggan datang ke toko, kasir mencatat penukaran di
    sistem lalu menyerahkan uang; tercatat di mutasi poin jenis “tarik”
    (keputusan 8 Des).

4.  Untuk kedua cara: poin yang ditukar tidak boleh melebihi saldo dan
    tidak boleh kurang dari minimal tukar (default 8 poin). Saldo poin
    dikunci dan dipotong di dalam database transaction (lockForUpdate),
    sama seperti stok, lalu dicatat di riwayat poin.

5.  Jika pesanan yang memakai potongan poin dibatalkan, poin
    dikembalikan dengan entri “kembali” di riwayat.

### 5.8 Poin

1.  Poin hanya bertambah dari setoran minyak yang diterima (5.6).
    Transaksi belanja di kasir maupun online tidak menambah poin.

2.  Poin berkurang saat ditukar menjadi potongan belanja atau uang tunai
    (5.7).

3.  Perubahan tarif minyak atau nilai poin di Pengaturan hanya berlaku
    untuk setoran dan penukaran berikutnya; riwayat lama tidak dihitung
    ulang.

### 5.9 Pembatalan pesanan

Pembatalan (oleh pelanggan, kasir, atau sistem karena timeout)
mengembalikan stok dan poin yang terpakai sebagai potongan, serta
mencatat siapa yang membatalkan dan alasannya. Kebijakan mitra untuk
pesanan tidak lengkap belum dijawab (wawancara 5.6).

### 5.10 Banner promosi tukar minyak

| Langkah | Aktor     | Proses                                                                                                                |
|---------|-----------|-----------------------------------------------------------------------------------------------------------------------|
| 1       | Owner     | Membuka menu Banner, menambah banner: judul, unggah gambar, tautan opsional, urutan, periode tayang, dan status aktif |
| 2       | Sistem    | Memvalidasi gambar (tipe dan ukuran) dan menyimpannya dengan nama acak                                                |
| 3       | Pelanggan | Membuka beranda; sistem menampilkan banner yang aktif dan berada dalam periode tayang, urut sesuai nomor urutan       |
| 4       | Owner     | Mengubah atau menonaktifkan banner kapan saja; banner yang lewat periode tayang otomatis tidak tampil                 |

## 6. Aturan Bisnis dan Validasi

- Stok dan saldo poin tidak boleh minus. Pengecekan dilakukan di dalam
  database transaction dengan penguncian baris (lockForUpdate di
  Laravel) supaya dua transaksi bersamaan tidak lolos bersama.

- Uang disimpan sebagai bilangan bulat rupiah dan berat dalam gram,
  bukan desimal pecahan, supaya tidak ada selisih pembulatan.

- Setiap transaksi menyimpan harga pada saat transaksi, sehingga
  perubahan harga tidak mengubah riwayat.

- Transaksi yang sudah selesai tidak bisa diedit; koreksi lewat void
  oleh owner dengan alasan.

- Hanya owner yang boleh mengubah harga, stok, pengaturan (tarif ongkir,
  tarif minyak, nilai poin), dan banner.

- Pelanggan hanya bisa melihat pesanan, poin, dan riwayat setoran
  miliknya sendiri; staf melihat semua pesanan.

- Status pesanan hanya bisa maju sesuai urutan (tidak boleh loncat atau
  mundur tanpa alasan tercatat).

- Pesanan online hanya diterima pada jam operasional; batas jam terakhir
  diatur owner (dugaan awal 20.00, toko tutup 21.00 **[Asumsi]**).

- Barcode harus unik di seluruh varian dan satuan.

- Poin hanya berasal dari setoran minyak yang diterima; transaksi
  belanja tidak menghasilkan poin.

- Setoran minyak berstatus diterima atau ditolak. Minyak harus sudah
  disaring; setoran ditolak wajib punya alasan dan bernilai 0 poin.
  Setoran menyimpan tarif per kg, nilai rupiah, dan poin saat itu,
  sehingga perubahan pengaturan tidak mengubah riwayat.

- Ongkir = jarak garis lurus (Haversine) dari titik toko × tarif per km.
  Pesanan antar di luar area maksimal atau di bawah minimal order
  ditolak. Ongkir yang diubah manual oleh kasir/owner menjadi nilai
  final pesanan.

- Banner hanya tampil jika aktif dan tanggal hari ini berada dalam
  periode tayang.

- Tarif, nilai poin, titik toko, dan batas-batas di atas dibaca dari
  tabel pengaturan, bukan ditulis permanen di kode.

## 7. Kebutuhan Non-Fungsional dan Keamanan

- Responsive mobile-first untuk pelanggan dan owner; layar kasir
  dioptimalkan untuk tablet/komputer dan input scanner.

- Proteksi CSRF dan validasi input di setiap form; mass assignment
  dikontrol lewat fillable.

- Unggah bukti pembayaran dan gambar banner: batasi tipe dan ukuran
  file, simpan dengan nama acak, validasi di server.

- Otorisasi per peran (middleware dan policy), terutama agar pelanggan
  tidak bisa membuka pesanan orang lain lewat ubah ID di URL.

- Tautan struk digital memakai URL bertanda tangan agar tidak bisa
  ditebak.

- Backup database berkala; sistem kasir bergantung pada internet, jadi
  perlu prosedur cadangan manual jika koneksi atau hosting bermasalah.

- Demo berjalan di hosting milik tim karena toko belum punya domain atau
  hosting (wawancara 8.1). Mitra sudah mengizinkan pemakaian data produk
  asli dan penyebutan nama toko di laporan (8 Desember).

## 8. Gambaran Entitas Data (bahan ERD)

- Pengguna: pengguna (peran: owner, kasir, pelanggan; peran gudang
  ditunda, lihat bagian 12), alamat pelanggan.

- Katalog: kategori, produk, varian, satuan jual (dengan isi dan harga),
  barcode.

- Stok: supplier, barang masuk dan detailnya, kartu stok, sesi opname
  dan detailnya, retur.

- Penjualan: transaksi dan item (satu struktur untuk kasir dan online,
  dengan kolom kanal), pembayaran (boleh banyak per transaksi), bukti
  pembayaran, riwayat status pesanan. Potongan dari tukar poin disimpan
  di kolom potongan_poin.

- Tukar minyak dan poin: setoran minyak (berat, tarif, nilai, status,
  alasan tolak), mutasi poin. Saldo poin disimpan di
  pengguna.saldo_poin.

- Promosi: banner (judul, gambar, tautan, urutan, aktif, mulai tayang,
  selesai tayang), tabel baru di database yang sama.

- Pengaturan: tabel key-value untuk titik toko, tarif ongkir per km dan
  per kg, minimal order, area maksimal, jam pesan terakhir, tarif minyak
  per kg, nilai 1 poin, dan minimal tukar poin.

Perubahan skema v2 (DITERAPKAN 9 Des 2026 lewat migration Laravel;
detail dan keputusan di docs/catatan-backend.md bagian 0b):

- Tabel baru banner: id, judul, gambar, tautan (boleh kosong), urutan,
  aktif, mulai_tayang, selesai_tayang (boleh kosong), dibuat_oleh,
  created_at, updated_at.

- Pengaturan: perbarui lat_toko = -6.5538989 dan lng_toko = 107.7679556
  (tanda [MITRA]); tarif_minyak_per_kg ditandai [MITRA]; tambah
  kunci tarif_ongkir_per_kg, minimal_order, jarak_maks_km,
  nilai_poin_rupiah (default 1000), dan minimal_tukar_poin (default 8).
  Nama kunci mengikuti view (keputusan 9 Des).

- setoran_minyak: tambah kolom poin (poin yang didapat saat itu).
  mutasi_poin: tambah setoran_minyak_id agar poin bisa ditelusuri ke
  setorannya.

- Tidak dibuat di skema v2 (migration): kolom
  pengguna.saldo_minyak, tabel mutasi_minyak, dan nilai saldo_minyak
  pada enum pembayaran.metode, karena nilai minyak kini disimpan sebagai
  poin (keputusan 8 Des).

## 9. Di Luar Scope

- Pelacakan peta live (diganti timeline status).

- Virtual account dan payment gateway (mitra: jangan pakai VA;
  pembayaran diverifikasi manual).

- Aplikasi native Android/iOS.

- Pengiriman WhatsApp otomatis lewat API; MVP memakai tautan wa.me yang
  dikirim manual oleh kasir.

- Integrasi dengan Osera.

- Akun dan fitur staf gudang (ditunda, lihat bagian 12).

- Poin dari transaksi belanja (dibatalkan 8 Desember; poin hanya dari
  minyak jelantah).

- Database terpisah untuk banner; cukup tabel banner di database yang
  sama.

## 10. Asumsi dan Hal yang Perlu Dikonfirmasi ke Mitra

### 10.1 Sudah dijawab mitra atau diputuskan (8 Desember 2026)

| No  | Hal                                                  | Jawaban / keputusan                                                                                                               |
|-----|------------------------------------------------------|-----------------------------------------------------------------------------------------------------------------------------------|
| 1   | Fitur penukaran minyak jelantah dan tarifnya         | Diinginkan owner (permintaan langsung) dan menjadi halaman tambahan Tukar Minyak; tarif Rp8.000/kg sudah sesuai                   |
| 2   | Standar kualitas minyak yang diterima                | Minyak harus sudah disaring; kasir memutuskan diterima atau ditolak dengan alasan                                                 |
| 3   | Aturan perolehan poin                                | Poin hanya dari setoran minyak, bukan dari belanja; tarif minyak dan nilai poin diatur di Pengaturan                              |
| 4   | Rumus ongkir                                         | Rp5.000/km jarak garis lurus; tarif per kg, minimal order, dan area maksimal jadi parameter Pengaturan; ongkir bisa diubah manual |
| 5   | Izin memakai data produk asli dan menyebut nama toko | Sudah diizinkan mitra                                                                                                             |
| 6   | Koordinat toko                                       | lat -6.5538989, lng 107.7679556 dari Google Maps (menggantikan titik tengah Subang)                                               |
| 7   | Akun staf gudang (permintaan mitra)                  | Ditunda ke pengembangan selanjutnya (bagian 12); MVP tanpa akun gudang                                                            |
| 8   | Banner promosi tukar minyak (permintaan mitra)       | Dibuat sebagai modul N (P2) dengan tabel banner di database yang sama                                                             |
| 9   | Mekanisme tukar poin ke rupiah                       | Dua-duanya berlaku: potongan belanja dan uang tunai (dikonfirmasi mitra)                                                          |
| 10  | Nilai 1 poin                                         | Default Rp1.000 (1 kg = 8 poin), bisa diubah owner di Pengaturan                                                                  |
| 11  | Model lama saldo minyak dalam rupiah                 | Dihapus; nilai minyak disimpan sebagai poin                                                                                       |
| 12  | Deadline                                             | Diundur ke Senin, 14 Desember 2026                                                                                                |
| 13  | Pencatatan tukar poin ke tunai                       | Kasir mencatat penukaran di sistem sebagai mutasi poin jenis “tarik”                                                              |
| 14  | Minimal poin untuk ditukar                           | Default 8 poin (Rp8.000, setara 1 kg minyak), bisa diubah owner di Pengaturan                                                     |

### 10.2 Masih terbuka

| No  | Hal                                                             | Status / asumsi sementara                                                                                            |
|-----|-----------------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------|
| 1   | Tarif per kg dan batas berat motor/mobil untuk ongkir           | Angka belum diberikan; disiapkan sebagai parameter Pengaturan, sementara ongkir dikoreksi manual (G4) **[Asumsi]** |
| 2   | Data berat per produk                                           | Belum tentu ada di file; jika tidak ada, ongkir dikoreksi manual (G4)                                                |
| 3   | Jam pesanan terakhir                                            | Dugaan 20.00, toko tutup 21.00 (jawaban 5.4 membingungkan) **[Asumsi]**                                            |
| 4   | Kebijakan pesanan dibatalkan atau barang tidak lengkap          | Belum dijawab (5.6)                                                                                                  |
| 5   | Diskon dan promo yang berlaku                                   | Belum dijelaskan (4.4)                                                                                               |
| 6   | Alur kasbon                                                     | Mitra bilang ada, belum dijelaskan (4.6)                                                                             |
| 7   | Kedaluwarsa dan stok minimum                                    | Belum dijawab (3.7, 3.8)                                                                                             |
| 8   | Siapa yang memverifikasi bukti transfer                         | Sekarang owner; apakah boleh didelegasikan ke kasir                                                                  |
| 9   | Merek printer struk dan format file ekspor Osera                | Mitra akan memberi tahu                                                                                              |
| 10  | Satu rencengan berisi berapa pcs, dan apakah barcodenya berbeda | Perlu dicek di file produk                                                                                           |
| 11  | File produk final (kolom, barcode, isi rencengan, berat)        | Menunggu dikirim; sementara memakai data contoh                                                                      |
| 12  | Pembulatan poin pecahan dan pembulatan ongkir                   | **[Dibahas di mode backend]**                                                                                      |

## 11. Prioritas dan Saran Urutan Pengerjaan

Sasaran proyek sekarang P1 dan P2 (keputusan tim 8 Desember 2026); P3
tetap di luar sasaran. Deadline diundur ke Senin, 14 Desember 2026.
Jadwal di Todo List (fitur dibekukan 8 Desember, tes 9 Desember, kumpul
10 Desember) sudah usang dan perlu diperbarui tim. Progres per 8
Desember: baru tampilan (UI) sebagian halaman; backend belum dimulai.

Urutan kerja: (1) perancangan sistem final, yaitu dokumen ini dan skema
v2; (2) UI (mode frontend) untuk halaman yang belum ada, termasuk Tukar
Minyak, Pengaturan ongkir dan poin, serta Banner; (3) backend (mode
backend) per modul: produk, varian, satuan, impor CSV, barcode; stok dan
kartu stok; kasir; pesanan online dengan ongkir dan status; verifikasi
pembayaran; laporan dan leaderboard; lalu minyak jelantah, poin, dan
banner.

Saran: P1 tetap diselesaikan dan dites lebih dulu, karena minyak
jelantah dan poin menyentuh member, mutasi saldo, dan pembayaran di
kasir serta checkout. Banner paling ringan karena hanya CRUD owner dan
tampilan beranda.

## 12. Pengembangan Selanjutnya (Ditunda)

Permintaan mitra berikut sudah dicatat tetapi tidak dikerjakan di versi
ini. Skema saat ini tidak diubah; di laporan ditulis sebagai permintaan
mitra yang ditunda.

- Akun staf gudang: boleh menambah produk dan pemasok, tetapi tidak
  boleh mengedit atau menghapus.

- Produk baru dari gudang berstatus aktif = false sampai owner
  mengaktifkan. Harga dikosongkan dan hanya owner yang mengisi; produk
  tidak bisa diaktifkan jika harganya 0.

- Restock (barang masuk) oleh gudang baru menambah stok setelah owner
  menyetujui.

Rancangan skema untuk tahap itu:

- Enum peran pada pengguna ditambah nilai gudang.

- Kolom dibuat_oleh (boleh kosong) di produk dan pemasok.

- Kolom status, disetujui_oleh, dan disetujui_pada di barang_masuk,
  meniru pola persetujuan di opname. Stok dan kartu stok baru ditulis
  saat barang masuk disetujui.
