<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log status pesanan: hanya INSERT. */
class RiwayatStatus extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'riwayat_status';

    protected $fillable = ['penjualan_id', 'dari_status', 'ke_status', 'diubah_oleh', 'catatan'];

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
