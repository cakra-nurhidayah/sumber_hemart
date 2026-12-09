# Prompt Stitch — Halaman Kasir

Project: **SUMBER HEMART OWNER** (`projects/14931750886707690606`), pakai design system "Sumber Hemart - Design System".
Generate lewat MCP gagal ("Precondition check failed", 9 Des 2026), jadi prompt ini ditempel manual di stitch.withgoogle.com.
Pilih device **Desktop**. Beri nama layar persis seperti judul di bawah supaya bisa dijadikan acuan di MODE FRONTEND.

---

## 1. Kasir POS dekstop

```
Screen title: "Kasir POS dekstop". Point-of-sale cashier screen for Sumber Hemart grocery store, used on a landscape tablet/computer with a USB barcode scanner. 1280px wide, full viewport height, no page scroll (panels scroll internally). All UI copy in Bahasa Indonesia. Use the existing Sumber Hemart design system exactly (light mint #E8F5ED canvas, white cards with soft green shadow, dark green #0D6E32, primary #15803D, amber #F4B41A with dark green text, cream #FEF6E0, Instrument Sans headings, Plus Jakarta Sans body, Spline Sans Mono for SKU/invoice codes, 12px card radius, 8px button radius, tabular numbers, Rupiah with dot thousands like "Rp 18.500").

Layout, 3 columns:
1) Narrow left icon rail (about 80px), dark green #0D6E32 background: store logo mark at top, then vertical nav items with icon + small label: "Kasir" (active, point_of_sale icon, highlighted), "Pesanan" (receipt_long icon, amber badge "3"), "Minyak & Poin" (water_drop icon), "Riwayat" (history icon). At bottom: cashier avatar initials "RN" and "Keluar" (logout icon).

2) Main center area (flexible width):
- Top bar: title "Kasir" with subtitle "Selasa, 9 Des 2026 • Shift Rina", and on the right a small chip "Pesanan online baru: 3" in amber.
- Large search/scan input, always focused, with qr_code_scanner icon on the left, 2px primary border, placeholder "Scan barcode atau ketik nama / SKU produk…", and a hint at the right inside the field "Enter".
- Category filter chips row: "Semua", "Sembako", "Minuman", "Makanan", "Kebutuhan Rumah".
- Grid of quick product cards (4 columns), each white card shows product name with size in bold (e.g. "Minyak Goreng 1000 ml"), SKU in mono small text, price "Rp 18.500 / pcs", stock "Stok 6" (amber badge when low, red "Habis" badge and disabled card when stock 0). Products: Minyak Goreng 1000 ml Rp 18.500 stok 6 (low); Beras Pandan Wangi 5 kg Rp 76.000 stok 28; Gula Pasir 1 kg Rp 17.500 stok 42; Mi Instan Goreng 85 g Rp 3.500 stok 120 (also "Renceng isi 10 Rp 33.000"); Teh Botol Sosro 350 ml Rp 5.000 stok 5 (low); Kopi Bubuk Kapal Api 165 g Rp 15.500 Habis; Susu UHT Full Cream 1000 ml Rp 19.000 stok 7; Sabun Cuci Piring 750 ml Rp 14.000 stok 18.

3) Right cart panel (about 400px), white, full height, sticky:
- Header "Keranjang" with "4 item" and a small text button "Kosongkan".
- Member row: selected member example "Bu Siti Aminah • 0812-3456-7890 • Saldo 24 poin" with a small "Ganti" link (empty state would be a button "Pilih Member (no. HP)" with person_search icon).
- Cart item list, each row: product name with size bold, unit segmented control ("Pcs" / "Renceng isi 10") when product has multiple units, price per unit locked with small lock icon (not editable), quantity stepper (− number +), line subtotal right-aligned, red delete icon. Items: Minyak Goreng 1000 ml 2 × Rp 18.500 = Rp 37.000; Mi Instan Goreng 85 g, unit "Renceng isi 10", 1 × Rp 33.000 = Rp 33.000; Gula Pasir 1 kg 1 × Rp 17.500 = Rp 17.500; Teh Botol Sosro 350 ml 3 × Rp 5.000 = Rp 15.000.
- Bottom summary block (cream background): "Subtotal Rp 102.500", toggle row "Pakai poin" with points input "8 poin" and "Potongan poin −Rp 8.000", then "Total" large dark green "Rp 94.500".
- Big full-width primary button "Bayar  Rp 94.500" with payments icon, and keyboard hint "F9".

Clean, dense but readable operational UI, generous touch targets (min 44px). No charts, no glassmorphism, no heavy shadows.
```

Opsional (setelah layar di atas jadi, pakai "edit" di layar yang sama): tambahkan **modal Bayar**:

```
Add a centered payment modal over the POS screen titled "Pembayaran", showing "Total tagihan Rp 94.500". Payment method segmented buttons: "Tunai", "QRIS", "Transfer". For Tunai: input "Uang diterima" with quick amount buttons "Uang pas", "Rp 100.000", "Rp 50.000", "Rp 20.000", and a large "Kembalian Rp 5.500" in dark green on cream. Footer buttons: secondary "Batal" and primary "Selesaikan Transaksi". Keep the same design system.
```

---

## 2. Pesanan Online Kasir dekstop

```
Screen title: "Pesanan Online Kasir dekstop". Online order handling screen for cashiers of Sumber Hemart grocery store, landscape tablet/computer, 1280px wide. All UI copy in Bahasa Indonesia. Same Sumber Hemart design system (light mint canvas, white cards, dark green #0D6E32, primary #15803D, amber #F4B41A with dark green text, cream #FEF6E0, Instrument Sans headings, Plus Jakarta Sans body, Spline Sans Mono for invoice numbers, tabular numbers, Rupiah with dot thousands).

Same narrow dark green left icon rail as the POS screen with "Pesanan" active (badge "3").

Main area, 2 columns:
1) Order list column (about 420px):
- Title "Pesanan Online" and a small live indicator "Diperbarui otomatis • 10 detik lalu".
- Status tabs with counts: "Baru 3" (amber badge), "Disiapkan 2", "Diantar / Siap Diambil 2", "Menunggu Bayar 1", "Selesai Hari Ini 9".
- Order cards list: invoice number in mono (e.g. "SH-20261209-0047"), customer name, time "10.42", item count "5 item", total "Rp 128.000", delivery type chip ("Antar • 2,4 km" or "Ambil di toko"), payment chip ("COD", "QRIS • Lunas", "Transfer • Lunas"). First card selected (highlighted border). Newest card has a small "BARU" pill.

2) Order detail panel (white card, remaining width):
- Header: "SH-20261209-0047", customer "Bu Rini Kartika • 0813-2222-1010", status badge "Baru".
- Status timeline (horizontal stepper): Menunggu Pembayaran → Baru → Disiapkan → Diantar → Selesai, with times under completed steps.
- Picking list section "Daftar Barang" with checkbox per item for preparing, product names with size bold: "Beras Pandan Wangi 5 kg × 1", "Minyak Goreng 1000 ml × 2", "Gula Pasir 1 kg × 2", "Mi Instan Goreng 85 g — Renceng isi 10 × 1", "Teh Botol Sosro 350 ml × 6". Button "Cetak Daftar" (print icon).
- Delivery section: address "Jl. Otto Iskandardinata No. 12, Subang", distance "2,4 km (garis lurus)", note from customer "Titip di pos satpam". Ongkir row "Ongkir Rp 12.000" with small "Ubah" link. Pengantar dropdown "Pilih pengantar" (e.g. "Asep", "Dadan").
- Payment summary: Subtotal, Ongkir, Potongan poin, Total "Rp 128.000", method "COD — bayar saat barang sampai".
- Sticky action footer: secondary destructive text button "Batalkan Pesanan", and big primary button "Mulai Siapkan" (next status action). Explain with small helper text "Status hanya bisa maju berurutan".

Clean, scannable operational UI, touch targets at least 44px, no charts, no heavy shadows.
```
