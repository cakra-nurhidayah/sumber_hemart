<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokKeluarDetail extends Model
{
    protected $table = 'stok_keluar_detail';

    protected $fillable = ['stok_keluar_id', 'varian_id', 'jumlah', 'harga_beli'];

    public function stokKeluar(): BelongsTo
    {
        return $this->belongsTo(StokKeluar::class);
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(Varian::class);
    }
}
