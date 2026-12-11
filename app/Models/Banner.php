<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banner extends Model
{
    protected $table = 'banner';

    protected $fillable = ['judul', 'gambar', 'tautan', 'urutan', 'aktif', 'mulai_tayang', 'selesai_tayang', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer', 'mulai_tayang' => 'date', 'selesai_tayang' => 'date'];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Aktif dan hari ini dalam periode tayang. Dipakai beranda pelanggan. */
    public function scopeTayang(Builder $query): Builder
    {
        $hariIni = today()->toDateString();

        return $query->where('aktif', true)
            ->whereDate('mulai_tayang', '<=', $hariIni)
            ->where(fn ($q) => $q->whereNull('selesai_tayang')->orWhereDate('selesai_tayang', '>=', $hariIni))
            ->orderBy('urutan')->orderBy('id');
    }

    /** nonaktif | terjadwal | selesai | tayang (dihitung, tidak disimpan). */
    public function getStatusAttribute(): string
    {
        $hariIni = today();

        return match (true) {
            ! $this->aktif => 'nonaktif',
            $this->mulai_tayang->gt($hariIni) => 'terjadwal',
            $this->selesai_tayang !== null && $this->selesai_tayang->lt($hariIni) => 'selesai',
            default => 'tayang',
        };
    }
}
