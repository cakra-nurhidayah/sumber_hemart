<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Untuk test saja. Password acak; test yang perlu login pakai actingAs().
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'no_hp' => fake()->unique()->numerify('0812########'),
            'email' => null,
            'password' => Hash::make(Str::random(16)),
            'peran' => User::PERAN_PELANGGAN,
            'aktif' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => ['peran' => User::PERAN_OWNER]);
    }

    public function kasir(): static
    {
        return $this->state(fn () => ['peran' => User::PERAN_KASIR]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
