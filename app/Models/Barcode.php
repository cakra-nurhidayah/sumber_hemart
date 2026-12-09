<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Barcode extends Model
{
    protected $table = 'barcode';

    protected $fillable = ['satuan_id', 'kode'];

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class);
    }
}
