<?php

namespace App\Support;

/**
 * Nomor HP disimpan angka saja dengan awalan 0, mis. "0812-3456 7890" / "+62 812..." → "081234567890".
 */
class NoHp
{
    public static function normalisasi(?string $noHp): ?string
    {
        if ($noHp === null) {
            return null;
        }

        $angka = preg_replace('/\D/', '', $noHp);

        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        }

        return $angka === '' ? null : $angka;
    }
}
