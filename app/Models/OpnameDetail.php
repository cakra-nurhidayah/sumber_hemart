<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpnameDetail extends Model
{
    protected $table = 'opname_detail';

    protected $fillable = ['opname_id', 'varian_id', 'stok_sistem', 'stok_fisik', 'alasan'];

    protected function casts(): array
    {
        return ['stok_sistem' => 'integer', 'stok_fisik' => 'integer'];
    }

    public function opname(): BelongsTo
    {
        return $this->belongsTo(Opname::class);
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(Varian::class);
    }
}
