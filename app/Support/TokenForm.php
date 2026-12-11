<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Pencegah submit ganda untuk form yang mengubah stok (klik dua kali, tombol back + kirim ulang).
 * View menaruh token acak di hidden input; server hanya memproses token yang belum pernah dipakai.
 */
class TokenForm
{
    public static function buat(): string
    {
        return (string) Str::uuid();
    }

    /** true kalau token baru (boleh diproses), false kalau sudah pernah dipakai. */
    public static function pakai(string $token): bool
    {
        return Cache::add('token-form:'.$token, true, now()->addDay());
    }

    /** Kembalikan token kalau proses gagal, supaya form yang sama boleh dikirim ulang setelah diperbaiki. */
    public static function lepas(string $token): void
    {
        Cache::forget('token-form:'.$token);
    }
}
