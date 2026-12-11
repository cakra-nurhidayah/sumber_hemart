<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetoranMinyak extends Model
{
    protected $table = 'setoran_minyak';

    protected $fillable = ['pengguna_id', 'berat_gram', 'tarif_per_kg', 'nilai', 'nilai_poin_rupiah', 'poin', 'status', 'alasan_tolak', 'diterima_oleh'];

    protected function casts(): array
    {
        return ['berat_gram' => 'integer', 'tarif_per_kg' => 'integer', 'nilai' => 'integer', 'nilai_poin_rupiah' => 'integer', 'poin' => 'integer'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }
}
