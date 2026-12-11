<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangMasukDetail extends Model
{
    protected $table = 'barang_masuk_detail';

    protected $fillable = ['barang_masuk_id', 'varian_id', 'jumlah', 'harga_beli'];

    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class);
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(Varian::class);
    }
}
