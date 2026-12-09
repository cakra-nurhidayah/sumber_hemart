<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    protected $table = 'satuan';

    protected $fillable = ['varian_id', 'nama', 'isi', 'harga', 'utama', 'aktif'];

    protected function casts(): array
    {
        return ['isi' => 'integer', 'harga' => 'integer', 'utama' => 'boolean', 'aktif' => 'boolean'];
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(Varian::class);
    }

    public function barcode(): HasMany
    {
        return $this->hasMany(Barcode::class);
    }
}
