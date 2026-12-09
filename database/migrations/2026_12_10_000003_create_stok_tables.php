<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok: pemasok, barang masuk, opname, stok keluar, kartu stok.
 * Semua perubahan varian.stok lewat StokService dan tercatat di kartu_stok.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Satu baris = satu kontak sales; satu perusahaan boleh punya beberapa baris (data mitra).
        Schema::create('pemasok', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150)->comment('nama perusahaan; sengaja tidak unique');
            $table->string('kontak', 100)->comment('nama sales / contact person');
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->text('produk_dipasok')->nullable()->comment('merek / daftar produk');
            $table->enum('cara_bayar', ['tunai', 'tempo'])->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemasok_id')->constrained('pemasok');
            $table->foreignId('dibuat_oleh')->constrained('pengguna');
            $table->date('tanggal');
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('barang_masuk_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_masuk_id')->constrained('barang_masuk')->cascadeOnDelete();
            $table->foreignId('varian_id')->constrained('varian');
            $table->unsignedInteger('jumlah')->comment('satuan terkecil');
            $table->unsignedInteger('harga_beli')->comment('per satuan terkecil');
            $table->timestamps();
        });

        Schema::create('opname', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->nullable()->comment('kosong = seluruh toko')->constrained('kategori')->nullOnDelete();
            $table->enum('status', ['draf', 'disetujui', 'batal'])->default('draf');
            $table->foreignId('dibuat_oleh')->constrained('pengguna');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('pengguna');
            $table->timestamp('disetujui_pada')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('opname_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opname_id')->constrained('opname')->cascadeOnDelete();
            $table->foreignId('varian_id')->constrained('varian');
            $table->unsignedInteger('stok_sistem')->comment('stok menurut sistem saat sesi dibuat');
            $table->unsignedInteger('stok_fisik')->nullable()->comment('kosong = belum dihitung');
            $table->string('alasan')->nullable();
            $table->timestamps();

            $table->unique(['opname_id', 'varian_id']);
        });

        Schema::create('stok_keluar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemasok_id')->nullable()->comment('diisi untuk retur')->constrained('pemasok')->nullOnDelete();
            $table->enum('jenis', ['retur', 'rusak', 'hilang']);
            $table->foreignId('dibuat_oleh')->constrained('pengguna');
            $table->date('tanggal');
            $table->string('alasan');
            $table->timestamps();
        });

        Schema::create('stok_keluar_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stok_keluar_id')->constrained('stok_keluar')->cascadeOnDelete();
            $table->foreignId('varian_id')->constrained('varian');
            $table->unsignedInteger('jumlah')->comment('satuan terkecil');
            $table->unsignedInteger('harga_beli')->nullable()->comment('snapshot varian.harga_beli saat dicatat');
            $table->timestamps();
        });

        // Log: hanya INSERT, tidak pernah UPDATE/DELETE → hanya created_at.
        Schema::create('kartu_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('varian_id')->constrained('varian');
            $table->enum('jenis', ['masuk', 'jual', 'batal', 'opname', 'retur', 'rusak', 'hilang']);
            $table->integer('perubahan')->comment('bertanda: + masuk, - keluar');
            $table->unsignedInteger('stok_sebelum');
            $table->unsignedInteger('stok_sesudah');
            $table->foreignId('pengguna_id')->nullable()->comment('kosong = sistem')->constrained('pengguna')->nullOnDelete();
            $table->string('ref_tipe', 50)->nullable()->comment('penjualan | barang_masuk | stok_keluar | opname');
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['varian_id', 'created_at']);
            $table->index(['ref_tipe', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kartu_stok');
        Schema::dropIfExists('stok_keluar_detail');
        Schema::dropIfExists('stok_keluar');
        Schema::dropIfExists('opname_detail');
        Schema::dropIfExists('opname');
        Schema::dropIfExists('barang_masuk_detail');
        Schema::dropIfExists('barang_masuk');
        Schema::dropIfExists('pemasok');
    }
};
