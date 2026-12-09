<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun uji untuk lokal/demo. Password dibaca dari .env (SEED_*_PASSWORD), tidak pernah ditulis di kode.
 * Akun yang password-nya kosong di .env dilewati.
 */
class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['nama' => 'Owner Sumber Hemart', 'no_hp' => '081200000001', 'peran' => User::PERAN_OWNER, 'env' => 'SEED_OWNER_PASSWORD'],
            ['nama' => 'Kasir Uji', 'no_hp' => '081200000002', 'peran' => User::PERAN_KASIR, 'env' => 'SEED_KASIR_PASSWORD'],
            ['nama' => 'Pelanggan Uji', 'no_hp' => '081200000003', 'peran' => User::PERAN_PELANGGAN, 'env' => 'SEED_PELANGGAN_PASSWORD'],
        ];

        foreach ($akun as $a) {
            $password = env($a['env']);

            if (blank($password) || strlen($password) < 8) {
                $this->command?->warn("{$a['env']} kosong/kurang dari 8 karakter di .env, akun {$a['peran']} dilewati.");

                continue;
            }

            User::firstOrCreate(
                ['no_hp' => $a['no_hp']],
                ['nama' => $a['nama'], 'peran' => $a['peran'], 'password' => $password, 'aktif' => true],
            );
        }
    }
}
