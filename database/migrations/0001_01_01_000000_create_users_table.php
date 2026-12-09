<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema v2: tabel `users` bawaan Laravel diganti `pengguna` (keputusan 9 Des).
 * `password_reset_tokens` tidak dibuat: lupa password lewat WA ke toko (halaman Masuk).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('no_hp', 20)->unique()->comment('login; disimpan angka saja, mis. 081234567890');
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable()->comment('kosong untuk member walk-in (A5)');
            $table->enum('peran', ['owner', 'kasir', 'pelanggan'])->default('pelanggan');
            $table->unsignedInteger('saldo_poin')->default(0);
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        // Nama kolom `user_id` wajib tetap: dipakai handler session database Laravel.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('pengguna');
    }
};
