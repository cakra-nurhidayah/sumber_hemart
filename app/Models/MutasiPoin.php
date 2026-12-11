<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log poin: hanya INSERT lewat service poin. */
class MutasiPoin extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'mutasi_poin';

    protected $fillable = ['pengguna_id', 'penjualan_id', 'setoran_minyak_id', 'jenis', 'poin', 'saldo_akhir', 'nilai_rupiah', 'catatan', 'dibuat_oleh'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function setoran(): BelongsTo
    {
        return $this->belongsTo(SetoranMinyak::class, 'setoran_minyak_id');
    }
}
