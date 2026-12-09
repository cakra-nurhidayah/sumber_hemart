<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * `stok` dan `harga_beli` sengaja tidak fillable: stok hanya berubah lewat StokService,
 * harga_beli diperbarui dari barang masuk / impor.
 */
class Varian extends Model
{
    protected $table = 'varian';

    protected $fillable = ['produk_id', 'sku', 'ukuran', 'stok_minimum', 'berat_gram', 'aktif'];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'berat_gram' => 'integer',
            'harga_beli' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function satuan(): HasMany
    {
        return $this->hasMany(Satuan::class);
    }

    public function barcode(): HasManyThrough
    {
        return $this->hasManyThrough(Barcode::class, Satuan::class);
    }

    public function kartuStok(): HasMany
    {
        return $this->hasMany(KartuStok::class);
    }

    /** habis | menipis | aman — dipakai Kelola Produk, beranda, laporan. */
    public function getStatusStokAttribute(): string
    {
        if ($this->stok <= 0) {
            return 'habis';
        }

        return $this->stok <= $this->stok_minimum ? 'menipis' : 'aman';
    }

    /** Nama lengkap untuk struk / pencarian: "Minyak Goreng Tropical 1000 ml". */
    public function getNamaLengkapAttribute(): string
    {
        return trim(($this->produk?->nama ?? '').' '.($this->ukuran ?? ''));
    }
}
