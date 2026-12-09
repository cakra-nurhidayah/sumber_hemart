"""
Konversi file "HARGA JUAL SUMBER HEMART HPP.xlsx" (mitra) -> CSV template impor produk.

Pemakaian (butuh openpyxl, alat bantu sekali jalan, bukan dependensi aplikasi):
    python scripts/konversi_excel_mitra.py "D:/.../HARGA JUAL SUMBER HEMART HPP.xlsx" storage/app/private/data-mitra

Menghasilkan:
    produk-mitra.csv  -> diunggah di Owner > Kelola Produk > Impor CSV
    perlu-dicek.csv   -> baris yang TIDAK ikut (harga kosong / di bawah modal / dobel), cek manual bersama mitra

Aturan (catatan-backend bagian 0b, keputusan 9 Des):
- harga jual = STORE PRICE (kolom O), harga beli = COSTPRICE IN (kolom F)
- SOH tidak diimpor (stok awal lewat Stock Opname)
- sheet sayur segar (Lembar1), PAKET PROMO, PROMO AKHIR BULAN, Sheet4 tidak diimpor
- SKU dikosongkan (dibuat otomatis saat impor); PLU angka dipakai sebagai barcode
"""
import csv
import re
import sys
from pathlib import Path

import openpyxl

KATEGORI = {
    'CIGARETTE': 'Rokok',
    'PRODUCT BARU': 'Lainnya',
    'SEASONAL': 'Musiman',
    'FROZEN FOOD': 'Makanan Beku',
    'MEDICINE': 'Obat & Kesehatan',
    'BEVERAGE': 'Minuman',
    'NON FOOD CT': 'Kebutuhan Rumah',
    'NON FOOD': 'Kebutuhan Rumah',
    'SEASONING': 'Bumbu',
    'NOODLES & PASTA': 'Mi & Pasta',
    'COOKING NEED': 'Bahan Masak',
    'BREAKFAST, TEA & COFFEE': 'Sarapan, Teh & Kopi',
    'FOOD': 'Makanan',
    'PRODUK INTI': 'Sembako',
    'Lembar5': 'Makanan Beku',
}
KOLOM = ['nama_produk', 'merek', 'kategori', 'ukuran', 'sku', 'satuan', 'isi', 'harga', 'harga_beli', 'barcode', 'berat_gram', 'stok_minimum']
SATUAN_UKURAN = {'ML': 'ml', 'L': 'L', 'LT': 'L', 'LTR': 'L', 'KG': 'kg', 'GR': 'g', 'G': 'g', 'GRAM': 'g'}
POLA_UKURAN = re.compile(r'(?<![A-Z0-9])(\d+(?:[.,]\d+)?)\s?(ML|LTR|LT|L|KG|GRAM|GR|G)(?![A-Z])', re.I)


def angka(nilai):
    if isinstance(nilai, (int, float)):
        return round(nilai)
    try:
        return round(float(str(nilai).replace(',', '.')))
    except (TypeError, ValueError):
        return None


def pecah_nama(deskripsi):
    nama = re.sub(r'_\d+[A-Z]+\d+[A-Z]*(?![A-Z0-9])', '', str(deskripsi), flags=re.I).strip()  # buang kode kemasan "_1C12P", "_1B10P"
    cocok = list(POLA_UKURAN.finditer(nama))
    ukuran = ''
    if cocok:
        m = cocok[-1]
        ukuran = f"{m.group(1).replace(',', '.')} {SATUAN_UKURAN[m.group(2).upper()]}"
        nama = (nama[:m.start()] + nama[m.end():]).strip()
    nama = re.sub(r'\s{2,}', ' ', nama).strip(' -')
    return nama.title(), ukuran


def barcode_dari_plu(plu):
    if plu is None:
        return ''
    teks = str(int(plu)) if isinstance(plu, float) else str(plu).strip()
    return teks if re.fullmatch(r'\d{4,64}', teks) else ''


def main(path_xlsx, folder_keluar):
    wb = openpyxl.load_workbook(path_xlsx, read_only=True, data_only=True)
    hasil, cek = [], []
    kunci_dipakai, barcode_dipakai = set(), set()

    for ws in wb.worksheets:
        kategori = KATEGORI.get(ws.title.strip())
        if not kategori:
            continue
        for no_baris, r in enumerate(ws.iter_rows(min_row=3, values_only=True), start=3):
            r = list(r) + [None] * 17
            if not isinstance(r[0], (int, float)) or not r[2]:
                continue  # judul seksi / baris kosong
            nama, ukuran = pecah_nama(r[2])
            harga, harga_beli = angka(r[14]), angka(r[5])
            barcode = barcode_dari_plu(r[1])
            asal = f'{ws.title}!{no_baris}'
            kunci = (kategori, nama.lower(), ukuran.lower())

            alasan = None
            if not harga:
                alasan = 'STORE PRICE kosong'
            elif harga_beli and harga < harga_beli:
                alasan = f'Harga jual {harga} di bawah modal {harga_beli}'
            elif kunci in kunci_dipakai:
                alasan = 'Nama + ukuran dobel'
            elif barcode and barcode in barcode_dipakai:
                alasan = f'PLU/barcode {barcode} dobel'

            if alasan:
                cek.append({'asal': asal, 'deskripsi': r[2], 'alasan': alasan})
                continue
            kunci_dipakai.add(kunci)
            if barcode:
                barcode_dipakai.add(barcode)
            hasil.append({
                'nama_produk': nama, 'merek': '', 'kategori': kategori, 'ukuran': ukuran, 'sku': '',
                'satuan': 'eceran', 'isi': 1, 'harga': harga, 'harga_beli': harga_beli or '',
                'barcode': barcode, 'berat_gram': '', 'stok_minimum': '',
            })

    keluar = Path(folder_keluar)
    keluar.mkdir(parents=True, exist_ok=True)
    with open(keluar / 'produk-mitra.csv', 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.DictWriter(f, fieldnames=KOLOM, delimiter=';')
        w.writeheader()
        w.writerows(hasil)
    with open(keluar / 'perlu-dicek.csv', 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.DictWriter(f, fieldnames=['asal', 'deskripsi', 'alasan'], delimiter=';')
        w.writeheader()
        w.writerows(cek)
    print(f'{len(hasil)} baris siap impor, {len(cek)} baris perlu dicek -> {keluar}')


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    main(sys.argv[1], sys.argv[2])
