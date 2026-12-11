<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StokKeluar extends Model
{
    protected $table = 'stok_keluar';

    protected $fillable = ['pemasok_id', 'jenis', 'dibuat_oleh', 'tanggal', 'alasan'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(StokKeluarDetail::class);
    }
}
