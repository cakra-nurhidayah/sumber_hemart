<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opname extends Model
{
    protected $table = 'opname';

    protected $fillable = ['kategori_id', 'status', 'dibuat_oleh', 'disetujui_oleh', 'disetujui_pada', 'catatan'];

    protected function casts(): array
    {
        return ['disetujui_pada' => 'datetime'];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(OpnameDetail::class);
    }

    /** Kode tampilan, tidak disimpan: OPN-20261208-04. */
    public function getKodeAttribute(): string
    {
        return 'OPN-'.$this->created_at?->format('Ymd').'-'.str_pad((string) $this->id, 2, '0', STR_PAD_LEFT);
    }
}
