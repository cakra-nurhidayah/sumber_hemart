<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log stok: hanya INSERT lewat StokService. */
class KartuStok extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'kartu_stok';

    protected $fillable = ['varian_id', 'jenis', 'perubahan', 'stok_sebelum', 'stok_sesudah', 'pengguna_id', 'ref_tipe', 'ref_id', 'catatan'];

    public function varian(): BelongsTo
    {
        return $this->belongsTo(Varian::class);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }
}
