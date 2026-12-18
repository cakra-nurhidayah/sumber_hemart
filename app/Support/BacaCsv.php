<?php

namespace App\Support;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Pembaca CSV bersama untuk Impor Produk dan Ubah Harga Massal: BOM, encoding Excel lama, pemisah ; , atau tab,
 * header dicocokkan dengan nama kolom (urutan bebas, kolom lain diabaikan), baris kosong dilewati.
 */
class BacaCsv
{
    /**
     * @param  array<int, string>  $kolom  kolom yang diambil
     * @param  array<int, string>  $wajib  kolom yang harus ada di header
     * @return array<int, array<string, mixed>> tiap baris: ['baris' => nomor di file] + kolom (null kalau kosong)
     *
     * @throws RuntimeException file kosong, kolom wajib tidak ada, atau terlalu banyak baris
     */
    public static function baca(string $path, array $kolom, array $wajib, int $maksBaris): array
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
        $kurang = array_diff($wajib, $header);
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
            if (count($hasil) >= $maksBaris) {
                throw new RuntimeException('File lebih dari '.number_format($maksBaris, 0, ',', '.').' baris. Pecah jadi beberapa file.');
            }

            $baris = ['baris' => $nomor];
            foreach ($kolom as $nama) {
                $i = array_search($nama, $header, true);
                $nilai = $i === false ? null : trim((string) ($data[$i] ?? ''));
                $baris[$nama] = $nilai === '' ? null : $nilai;
            }
            $hasil[] = $baris;
        }
        fclose($f);

        if (! $hasil) {
            throw new RuntimeException('File CSV tidak berisi data.');
        }

        return $hasil;
    }

    /**
     * Angka rupiah/jumlah dari sel CSV: "18500", "18.500", "18,500", "Rp 18.500", "18500,00" → 18500.
     * Kosong → null. Yang tidak jelas (mis. "1.5" atau "18.50") → false, jangan ditebak.
     */
    public static function angka(?string $nilai): int|false|null
    {
        if ($nilai === null) {
            return null;
        }
        $bersih = preg_replace('/^rp\.?/i', '', preg_replace('/\s+/u', '', $nilai));
        $bersih = preg_replace('/[.,]0{1,2}$/', '', $bersih); // desimal kosong dari Excel
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $bersih) || preg_match('/^\d{1,3}(,\d{3})+$/', $bersih)) {
            $bersih = str_replace(['.', ','], '', $bersih);
        }

        return preg_match('/^\d{1,9}$/', $bersih) ? (int) $bersih : false;
    }

    /**
     * Tulis CSV pemisah ";" dengan BOM supaya Excel Indonesia membukanya rapi. Teks yang diawali = + - @ diberi tanda '
     * di depan supaya tidak dijalankan Excel sebagai rumus.
     *
     * @param  iterable<int, array<int, mixed>>  $baris
     */
    public static function tulis(iterable $baris): string
    {
        $f = fopen('php://temp', 'r+');
        foreach ($baris as $b) {
            fputcsv($f, array_map(fn ($n) => is_string($n) && preg_match('/^[=+\-@\t\r]/', $n) ? "'".$n : $n, $b), ';', '"', '');
        }
        rewind($f);

        return "\xEF\xBB\xBF".stream_get_contents($f);
    }
}
