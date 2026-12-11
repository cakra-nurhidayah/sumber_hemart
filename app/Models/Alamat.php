<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alamat extends Model
{
    protected $table = 'alamat';

    protected $fillable = ['pengguna_id', 'label', 'nama_penerima', 'no_hp_penerima', 'alamat_lengkap', 'lat', 'lng', 'utama'];

    protected function casts(): array
    {
        return ['utama' => 'boolean'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }
}
