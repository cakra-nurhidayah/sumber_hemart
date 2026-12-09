# Sumber Hemart — Design System (`DESIGN.md`)

> Diekstrak dari Stitch project **SUMBER HEMART OWNER** (`projects/14931750886707690606` — *Sumber Hemart - Design System*).

## Overview

**Sumber Hemart** adalah design system mobile-first (dan desktop operasional) untuk aplikasi operasional toko grosir dan minimarket di Subang, Indonesia. Antarmuka dirancang hangat, praktis, terpercaya, dan mudah dipindai pada pencahayaan toko yang terang—memadukan kartu putih bersih di atas kanvas mint lembut, hijau gelap untuk angka penting dan header, hijau emerald untuk aksi utama, serta aksen kuning-krem untuk hal yang butuh perhatian segera.

---

## 1. Palet Warna (Color Palette)

### Pemetaan Theme Tailwind (`resources/css/app.css` `@theme`)

| Tailwind Token | Stitch Token | Hex | Kegunaan |
| :--- | :--- | :--- | :--- |
| `primary` | `primary` | `#15803D` | Tombol aksi utama, tab navigasi aktif, tautan interaktif |
| `primary-dark` | `dark-green` | `#0D6E32` | Latar top header / sidebar, judul seksi, angka utama, teks di atas kuning/cream |
| `mint` | `light-mint` / `surface` | `#E8F5ED` | Latar kanvas halaman utama agar tampilan lega dan tenang |
| `accent` | `amber-yellow` | `#F4B41A` | Aksen, highlight grafik, badge verifikasi/stok menipis (teks di atasnya wajib `#0D6E32` / `#0B5A29`, jangan putih) |
| `cream` | `cream` | `#FEF6E0` | Kartu sekunder, latar alert peringatan, header tabel, baris tersorot |
| `danger` | `error` | `#C62828` | Khusus aksi destruktif (tolak, hapus) dan status stok habis |

### Token Warna Lengkap (Brand, Surface, & Semantic)

| Token | Hex | Kontras / Pasangan |
| :--- | :--- | :--- |
| `dark-green` | `#0D6E32` | `on-dark-green`: `#FFFFFF` |
| `primary` | `#15803D` | `on-primary`: `#FFFFFF` |
| `primary-container` | `#C5FFCA` | `on-primary-container`: `#00210A` |
| `light-mint` | `#E8F5ED` | — |
| `amber-yellow` | `#F4B41A` | `on-amber-yellow`: `#0B5A29` (atau `#0D6E32`) |
| `cream` | `#FEF6E0` | `on-cream`: `#0D6E32` |
| `error` | `#C62828` | `on-error`: `#FFFFFF` |
| `error-container` | `#FFEDEA` | `on-error-container`: `#410003` |
| `surface` | `#E8F5ED` | `on-surface`: `#141E15` |
| `surface-card` | `#FFFFFF` | `on-surface-card`: `#141E15` |
| `on-surface-variant` | `#3F493F` | Teks sekunder, label, ikon non-aktif |
| `outline` | `#C3C8BF` | Border input & tombol sekunder |
| `outline-variant` | `#DFE4DB` | Garis pemisah tabel, daftar, dan border halus |

---

## 2. Tipografi (Typography)

### Font Families

- **Display / Headline / Title**: `'Instrument Sans', sans-serif` (weights: `600`, `700`) — untuk judul halaman, nama seksi, dan angka finansial (disarankan `tabular-nums`).
- **Body / Label**: `'Plus Jakarta Sans', sans-serif` (weights: `400`, `500`, `600`, `700`) — untuk teks isi, nama produk, dan label navigasi.
- **Monospace**: `'Spline Sans Mono', monospace` (weight: `500`) — untuk kode struk dan SKU produk.

### Skala Tipe (Type Scale)

| Token | Font Family | Size | Weight | Line Height | Letter Spacing |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `display-md` | Instrument Sans | `36px` | `700` | `44px` | `-0.5px` |
| `display-md-mobile` | Instrument Sans | `24px` | `700` | `30px` | `-0.25px` |
| `headline-lg` | Instrument Sans | `22px` | `700` | `28px` | `-0.25px` |
| `headline-md` | Instrument Sans | `18px` | `700` | `24px` | `0px` |
| `title-md` | Instrument Sans | `16px` | `600` | `22px` | `0px` |
| `body-lg` | Plus Jakarta Sans | `15px` | `500` | `22px` | `0px` |
| `body-md` | Plus Jakarta Sans | `14px` | `400` | `20px` | `0px` |
| `body-sm` | Plus Jakarta Sans | `12px` | `400` | `16px` | `0px` |
| `label-lg` | Plus Jakarta Sans | `14px` | `600` | `20px` | `0px` |
| `label-md` | Plus Jakarta Sans | `12px` | `600` | `16px` | `0.1px` |
| `label-sm` | Plus Jakarta Sans | `11px` | `600` | `14px` | `0.2px` |
| `mono-sm` | Spline Sans Mono | `12px` | `500` | `16px` | `0px` |

---

## 3. Border Radius

| Token | Nilai | Penggunaan |
| :--- | :--- | :--- |
| `sm` | `4px` | Kontrol kecil, tag ringkas |
| `DEFAULT` | `8px` | Tombol, input form, badge/tag satuan |
| `md` | `12px` | Kartu utama, kontainer alert, panel daftar, tabel |
| `lg` | `16px` | Kontainer besar, sudut bawah top header mobile (`rounded-b-lg`) |
| `full` | `9999px` | Pill badge, tombol ikon bulat, avatar |

---

## 4. Shadow & Elevation

Gunakan bayangan ambien bernuansa hijau gelap yang sangat lembut, tanpa drop shadow berat, glassmorphism, atau backdrop blur:

| Peran | CSS `box-shadow` | Catatan |
| :--- | :--- | :--- |
| **Card / Alert / List Surface** | `0 2px 8px rgba(13, 110, 50, 0.06)` | Permukaan kartu `#FFFFFF` di atas kanvas `#E8F5ED` |
| **Top Header** | `0 2px 8px rgba(13, 110, 50, 0.12)` | Header solid `#0D6E32` |
| **Bottom Navigation Bar** | `0 -2px 10px rgba(13, 110, 50, 0.06)` | Navigasi bawah tetap dengan border atas `1px` `outline-variant` |
| **Active Sidebar Item** | `0 2px 8px rgba(0, 0, 0, 0.12)` | Item menu aktif pada sidebar desktop `#0D6E32` |

---

## 5. Spacing & Motion (Referensi Tambahan)

### Spacing
- `gutter-xs`: `4px`
- `gutter-sm`: `8px`
- `gutter-md`: `12px`
- `gutter-lg`: `16px`
- `gutter-xl`: `24px`
- `section`: `20px`
- `page-margin`: `16px`

### Motion
- `state-change`: `120ms` `ease-out` (delay `0ms`)
- `surface-enter`: `220ms` `cubic-bezier(0.2, 0, 0, 1)` (delay `0ms`)
- `surface-exit`: `150ms` `cubic-bezier(0.3, 0, 1, 1)` (delay `0ms`)
