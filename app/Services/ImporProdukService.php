<?php

namespace App\Services;

use App\Models\Barcode;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Varian;
use App\Support\Sku;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Impor produk dari CSV (B4). Satu baris = satu satuan jual.
 * Baris digabung jadi varian lewat SKU, atau (nama_produk + ukuran) kalau SKU kosong.
 * Varian hanya diimpor kalau SEMUA barisnya valid. Stok tidak diimpor (stok awal lewat Stock Opname).
 * Keputusan sementara: SKU yang sudah ada di database → baris dilewati (bukan update);
 * kategori yang belum ada → dibuat otomatis.
 */
class ImporProdukService
{
    public const KOLOM = ['nama_produk', 'merek', 'kategori', 'ukuran', 'sku', 'satuan', 'isi', 'harga', 'harga_beli', 'barcode', 'berat_gram', 'stok_minimum'];

    public const KOLOM_WAJIB = ['nama_produk', 'kategori', 'satuan', 'isi', 'harga'];

    public const MAKS_BARIS = 5000;

    /**
     * Baca + validasi file. Hasil: ['baris' => [...], 'ringkasan' => [...]].
     *
     * @throws RuntimeException kalau header tidak sesuai / file kosong / terlalu besar
     */
    public function periksa(string $path, string $namaFile): array
    {
        $baris = $this->baca($path);
        $this->validasiBaris($baris);
        $this->validasiGrup($baris);

        $bermasalah = count(array_filter($baris, fn ($b) => $b['alasan'] !== null));

        return [
            'baris' => $baris,
            'ringkasan' => [
                'nama_file' => $namaFile,
                'total' => count($baris),
                'valid' => count($baris) - $bermasalah,
                'bermasalah' => $bermasalah,
            ],
        ];
    }

    /** Simpan semua varian yang valid. Mengembalikan ringkasan hasil. */
    public function impor(array $baris, string $namaFile): array
    {
        $valid = array_filter($baris, fn ($b) => $b['alasan'] === null);
        $perVarian = collect($valid)->groupBy('kunci_varian');

        $hasil = ['nama_file' => $namaFile, 'berhasil' => 0, 'dilewati' => count($baris) - count($valid), 'produk_baru' => 0, 'varian_baru' => 0];

        DB::transaction(function () use ($perVarian, &$hasil) {
            $kategori = Kategori::pluck('id', 'slug');
            $produkAda = []; // "kategori_id|nama lower" => id
            $skuDipesan = [];

            foreach ($perVarian as $rows) {
                $pertama = $rows->first();

                $slug = Str::slug($pertama['kategori']);
                if (! $kategori->has($slug)) {
                    $kategori[$slug] = Kategori::create(['nama' => $pertama['kategori'], 'slug' => $slug])->id;
                }
                $kategoriId = $kategori[$slug];

                $kunciProduk = $kategoriId.'|'.mb_strtolower($pertama['nama_produk']);
                if (! isset($produkAda[$kunciProduk])) {
                    $produk = Produk::where('kategori_id', $kategoriId)->where('nama', $pertama['nama_produk'])->first();
                    if (! $produk) {
                        $produk = Produk::create(['kategori_id' => $kategoriId, 'nama' => $pertama['nama_produk'], 'merek' => $pertama['merek'], 'aktif' => true]);
                        $hasil['produk_baru']++;
                    }
                    $produkAda[$kunciProduk] = $produk->id;
                }

                $sku = $pertama['sku'] ?: Sku::buat($pertama['kategori'], $skuDipesan);
                $skuDipesan[$sku] = true;

                $varian = new Varian([
                    'produk_id' => $produkAda[$kunciProduk],
                    'sku' => $sku,
                    'ukuran' => $pertama['ukuran'],
                    'stok_minimum' => (int) ($rows->max('stok_minimum') ?? 0),
                    'berat_gram' => $rows->firstWhere('isi', 1)['berat_gram'] ?? null,
                    'aktif' => true,
                ]);
                // harga_beli per satuan terkecil: dari baris eceran, atau harga_beli satuan lain ÷ isi
                $denganHargaBeli = $rows->sortBy('isi')->first(fn ($r) => $r['harga_beli'] !== null);
                $varian->harga_beli = $denganHargaBeli ? (int) round($denganHargaBeli['harga_beli'] / $denganHargaBeli['isi']) : null;
                $varian->save();
                $hasil['varian_baru']++;

                foreach ($rows as $r) {
                    $satuan = $varian->satuan()->create([
                        'nama' => $r['satuan'],
                        'isi' => $r['isi'],
                        'harga' => $r['harga'],
                        'utama' => $r['isi'] === 1,
                        'aktif' => true,
                    ]);
                    if ($r['barcode']) {
                        $satuan->barcode()->create(['kode' => $r['barcode']]);
                    }
                    $hasil['berhasil']++;
                }
            }
        });

        return $hasil;
    }

    /** Isi template CSV (header + 2 contoh). */
    public function template(): string
    {
        $baris = [
            self::KOLOM,
            ['Minyak Goreng Tropical', 'Tropical', 'Bahan Masak', '1000 ml', '', 'eceran', '1', '18500', '16900', '8992753101201', '1020', '8'],
            ['Minyak Goreng Tropical', 'Tropical', 'Bahan Masak', '1000 ml', '', 'dus', '12', '216000', '202800', '', '', ''],
        ];

        $f = fopen('php://temp', 'r+');
        foreach ($baris as $b) {
            fputcsv($f, $b, ';', '"', '');
        }
        rewind($f);

        return "\xEF\xBB\xBF".stream_get_contents($f); // BOM supaya Excel membaca UTF-8
    }

    private function baca(string $path): array
    {
        $isi = file_get_contents($path);
        if ($isi === false || trim($isi) === '') {
            throw new RuntimeException('File CSV kosong.');
        }
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        if (! mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252'); // CSV dari Excel lama
        }

        $barisPertama = strtok($isi, "\n");
        $pemisah = collect([';', ',', "\t"])->sortByDesc(fn ($p) => substr_count($barisPertama, $p))->first();

        $f = fopen('php://temp', 'r+');
        fwrite($f, $isi);
        rewind($f);

        $header = array_map(fn ($h) => Str::snake(trim(mb_strtolower((string) $h))), fgetcsv($f, null, $pemisah, '"', '') ?: []);
        $kurang = array_diff(self::KOLOM_WAJIB, $header);
        if ($kurang) {
            throw new RuntimeException('Kolom wajib tidak ditemukan: '.implode(', ', $kurang).'. Pakai template CSV.');
        }

        $hasil = [];
        $nomor = 1; // baris 1 = header
        while (($data = fgetcsv($f, null, $pemisah, '"', '')) !== false) {
            $nomor++;
            if ($data === [null] || implode('', $data) === '') {
                continue; // baris kosong
            }
            if (count($hasil) >= self::MAKS_BARIS) {
                throw new RuntimeException('File lebih dari '.number_format(self::MAKS_BARIS, 0, ',', '.').' baris. Pecah jadi beberapa file.');
            }

            $kolom = [];
            foreach (self::KOLOM as $nama) {
                $i = array_search($nama, $header, true);
                $nilai = $i === false ? null : trim((string) ($data[$i] ?? ''));
                $kolom[$nama] = $nilai === '' ? null : $nilai;
            }
            $hasil[] = ['baris' => $nomor] + $kolom + ['alasan' => null];
        }
        fclose($f);

        if (! $hasil) {
            throw new RuntimeException('File CSV tidak berisi data.');
        }

        return $hasil;
    }

    private function validasiBaris(array &$baris): void
    {
        $skuDb = Varian::whereIn('sku', array_filter(array_column($baris, 'sku')))->pluck('sku')->map(fn ($s) => mb_strtolower($s))->flip();
        $barcodeDb = Barcode::whereIn('kode', array_filter(array_column($baris, 'barcode')))->pluck('kode')->flip();
        $barcodeFile = [];

        foreach ($baris as &$b) {
            $b['satuan'] = $b['satuan'] !== null ? mb_strtolower($b['satuan']) : null;
            foreach (['isi', 'harga', 'harga_beli', 'berat_gram', 'stok_minimum'] as $angka) {
                $b[$angka] = $this->angka($b[$angka]);
            }
            if ($b['satuan'] === 'eceran' && $b['isi'] === null) {
                $b['isi'] = 1;
            }
            $b['barcode'] = $b['barcode'] !== null ? preg_replace('/\s+/', '', $b['barcode']) : null;

            $b['alasan'] = match (true) {
                $b['nama_produk'] === null => 'Nama produk kosong',
                mb_strlen($b['nama_produk']) > 200 => 'Nama produk terlalu panjang',
                $b['kategori'] === null => 'Kategori kosong',
                $b['ukuran'] !== null && mb_strlen($b['ukuran']) > 50 => 'Ukuran terlalu panjang',
                ! in_array($b['satuan'], ['eceran', 'rencengan', 'dus'], true) => 'Satuan harus eceran, rencengan, atau dus',
                $b['isi'] === false || $b['isi'] === null || $b['isi'] < 1 => 'Isi harus angka minimal 1',
                $b['satuan'] === 'eceran' && $b['isi'] !== 1 => 'Isi eceran harus 1',
                $b['harga'] === null => 'Harga kosong',
                $b['harga'] === false || $b['harga'] < 1 => 'Harga bukan angka',
                in_array(false, [$b['harga_beli'], $b['berat_gram'], $b['stok_minimum']], true) => 'Harga beli / berat / stok minimum bukan angka',
                $b['sku'] !== null && ! preg_match('/^[A-Za-z0-9._-]{1,50}$/', $b['sku']) => 'Format SKU tidak sesuai',
                $b['sku'] !== null && $skuDb->has(mb_strtolower($b['sku'])) => 'SKU sudah ada di database',
                $b['barcode'] !== null && ! preg_match('/^[A-Za-z0-9-]{1,64}$/', $b['barcode']) => 'Format barcode tidak sesuai',
                $b['barcode'] !== null && ($barcodeDb->has($b['barcode']) || isset($barcodeFile[$b['barcode']])) => 'Barcode duplikat',
                default => null,
            };

            if ($b['barcode'] !== null) {
                $barcodeFile[$b['barcode']] = true;
            }
            $b['kunci_varian'] = $b['sku'] !== null
                ? 'sku:'.mb_strtolower($b['sku'])
                : 'nama:'.mb_strtolower($b['kategori'].'|'.$b['nama_produk'].'|'.$b['ukuran']);
        }
    }

    /** Aturan per varian: tepat satu satuan isi 1, nama satuan tidak dobel; satu baris salah → seluruh varian dilewati. */
    private function validasiGrup(array &$baris): void
    {
        $grup = [];
        foreach ($baris as $i => $b) {
            $grup[$b['kunci_varian']][] = $i;
        }

        foreach ($grup as $indeks) {
            $rows = array_map(fn ($i) => $baris[$i], $indeks);
            $alasanGrup = match (true) {
                count(array_filter($rows, fn ($r) => $r['isi'] === 1)) !== 1 => 'Varian harus punya tepat satu satuan eceran (isi 1)',
                count(array_unique(array_column($rows, 'satuan'))) !== count($rows) => 'Satuan dobel dalam satu varian',
                count(array_unique(array_map(fn ($r) => mb_strtolower($r['nama_produk'].'|'.$r['ukuran']), $rows))) > 1 => 'SKU sama dipakai produk/ukuran berbeda',
                default => null,
            };
            $adaSalah = $alasanGrup !== null || count(array_filter($rows, fn ($r) => $r['alasan'] !== null)) > 0;

            foreach ($indeks as $i) {
                if ($baris[$i]['alasan'] === null && $adaSalah) {
                    $baris[$i]['alasan'] = $alasanGrup ?? 'Dilewati: baris lain di varian ini bermasalah';
                }
            }
        }
    }

    /** "18.500" / "Rp 18.500" → 18500; kosong → null; bukan angka → false. */
    private function angka(?string $nilai): int|false|null
    {
        if ($nilai === null) {
            return null;
        }
        $bersih = preg_replace('/^rp\.?\s*/i', '', $nilai);
        $bersih = str_replace(['.', ' '], '', $bersih);
        $bersih = preg_replace('/,0+$/', '', $bersih); // "18500,00"

        return preg_match('/^\d{1,9}$/', $bersih) ? (int) $bersih : false;
    }
}
