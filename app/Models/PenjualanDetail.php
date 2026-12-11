<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenjualanDetail extends Model
{
    protected $table = 'penjualan_detail';

    protected $fillable = ['penjualan_id', 'varian_id', 'satuan_id', 'nama_barang', 'nama_satuan', 'jumlah', 'isi', 'jumlah_stok', 'harga', 'subtotal', 'harga_modal'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'isi' => 'integer', 'jumlah_stok' => 'integer', 'harga' => 'integer', 'subtotal' => 'integer', 'harga_modal' => 'integer'];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(Varian::class);
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class);
    }
}
