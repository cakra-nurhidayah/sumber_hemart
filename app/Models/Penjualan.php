<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    protected $table = 'penjualan';

    protected $fillable = [
        'no_faktur', 'kanal', 'pengambilan', 'status', 'pelanggan_id', 'kasir_id',
        'nama_penerima', 'no_hp_penerima', 'alamat_antar', 'lat_antar', 'lng_antar', 'jarak_km', 'nama_pengantar',
        'subtotal', 'ongkir', 'alasan_ongkir', 'potongan_poin', 'total', 'catatan',
        'batas_bayar', 'selesai_pada', 'dibatalkan_pada', 'dibatalkan_oleh', 'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'ongkir' => 'integer',
            'potongan_poin' => 'integer',
            'total' => 'integer',
            'batas_bayar' => 'datetime',
            'selesai_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PenjualanDetail::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->orderBy('id');
    }

    public function mutasiPoin(): HasMany
    {
        return $this->hasMany(MutasiPoin::class);
    }
}
