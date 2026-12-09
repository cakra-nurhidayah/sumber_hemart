<?php

namespace App\Exceptions;

use RuntimeException;

/** Dilempar StokService kalau ada varian yang stoknya akan minus. Pesannya menyebut varian yang kurang. */
class StokTidakCukupException extends RuntimeException
{
    /** @param  array<int, string>  $kekurangan  daftar "Nama 1 kg (stok 3, butuh 5)" */
    public function __construct(public readonly array $kekurangan)
    {
        parent::__construct('Stok tidak cukup: '.implode('; ', $kekurangan).'.');
    }
}
