<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tukar minyak jelantah → poin. Model lama saldo_minyak / mutasi_minyak sengaja TIDAK dibuat (keputusan 8 Des).
 * Saldo ada di pengguna.saldo_poin; semua perubahan saldo lewat satu service + mutasi_poin.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Menyimpan snapshot tarif, nilai rupiah, nilai 1 poin, dan poin saat itu.
        Schema::create('setoran_minyak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->comment('member penyetor')->constrained('pengguna');
            $table->unsignedInteger('berat_gram');
            $table->unsignedInteger('tarif_per_kg')->comment('snapshot');
            $table->unsignedInteger('nilai')->default(0)->comment('rupiah; 0 jika ditolak');
            $table->unsignedInteger('nilai_poin_rupiah')->comment('snapshot nilai 1 poin');
            $table->unsignedInteger('poin')->default(0)->comment('poin yang didapat; 0 jika ditolak');
            $table->enum('status', ['diterima', 'ditolak']);
            $table->string('alasan_tolak')->nullable();
            $table->foreignId('diterima_oleh')->comment('kasir yang memproses')->constrained('pengguna');
            $table->timestamps();

            $table->index(['pengguna_id', 'created_at']);
        });

        // Log: hanya INSERT → hanya created_at.
        Schema::create('mutasi_poin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna');
            $table->foreignId('penjualan_id')->nullable()->constrained('penjualan')->nullOnDelete();
            $table->foreignId('setoran_minyak_id')->nullable()->constrained('setoran_minyak')->nullOnDelete();
            $table->enum('jenis', ['dapat', 'pakai', 'kembali', 'tarik', 'penyesuaian']);
            $table->integer('poin')->comment('bertanda: + tambah, - kurang');
            $table->unsignedInteger('saldo_akhir');
            $table->unsignedInteger('nilai_rupiah')->nullable()->comment('rupiah yang diserahkan/dipotong (tarik, pakai)');
            $table->string('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pengguna_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_poin');
        Schema::dropIfExists('setoran_minyak');
    }
};
