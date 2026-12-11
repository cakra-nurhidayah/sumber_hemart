<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun semua peran (owner, kasir, pelanggan) di tabel `pengguna`.
 * Nama class tetap `User` supaya config/auth.php bawaan tidak perlu diubah.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const PERAN_OWNER = 'owner';
    public const PERAN_KASIR = 'kasir';
    public const PERAN_PELANGGAN = 'pelanggan';

    protected $table = 'pengguna';

    /**
     * `saldo_poin` sengaja tidak fillable: hanya boleh berubah lewat service poin (lockForUpdate + mutasi_poin).
     * `peran` dan `aktif` juga tidak fillable: diset manual oleh kode (cegah pelanggan/kasir jadi owner lewat mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'no_hp',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'saldo_poin' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function alamat(): HasMany
    {
        return $this->hasMany(Alamat::class, 'pengguna_id');
    }

    public function isPelanggan(): bool
    {
        return $this->peran === self::PERAN_PELANGGAN;
    }
}
