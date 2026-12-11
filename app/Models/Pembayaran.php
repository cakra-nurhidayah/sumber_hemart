<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = ['penjualan_id', 'metode', 'jumlah', 'uang_diterima', 'status', 'dibayar_pada', 'diverifikasi_oleh', 'diverifikasi_pada', 'alasan_tolak'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'uang_diterima' => 'integer', 'dibayar_pada' => 'datetime', 'diverifikasi_pada' => 'datetime'];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(BuktiBayar::class);
    }
}
