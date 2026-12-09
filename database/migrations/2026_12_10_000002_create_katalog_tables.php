<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog: kategori → produk → varian (ukuran, stok) → satuan (isi, harga) → barcode.
 * Stok disimpan di varian dalam satuan terkecil; satuan hanya menentukan isi dan harga jual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('slug', 120)->unique();
            $table->string('ikon', 50)->nullable()->comment('nama Material Symbols, mis. rice_bowl');
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $table->string('nama', 200)->index();
            $table->string('merek', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('aktif')->default(true)->comment('nonaktifkan, jangan hapus: riwayat masih merujuk');
            $table->timestamps();
        });

        Schema::create('varian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produk');
            $table->string('sku', 50)->unique()->comment('dibuat otomatis saat impor jika kosong');
            $table->string('ukuran', 50)->nullable()->comment('mis. 250 ml; wajib tampil di nama');
            $table->unsignedInteger('stok')->default(0)->comment('satuan terkecil; hanya diubah lewat StokService');
            $table->unsignedInteger('stok_minimum')->default(0);
            $table->unsignedInteger('berat_gram')->nullable();
            $table->unsignedInteger('harga_beli')->nullable()->comment('harga beli terakhir per satuan terkecil');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('varian_id')->constrained('varian');
            $table->string('nama', 30)->comment('eceran, rencengan, dus');
            $table->unsignedInteger('isi')->default(1)->comment('jumlah satuan terkecil per satuan ini');
            $table->unsignedInteger('harga')->comment('hanya owner yang boleh ubah');
            $table->boolean('utama')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['varian_id', 'nama']);
        });

        Schema::create('barcode', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satuan_id')->constrained('satuan')->cascadeOnDelete();
            $table->string('kode', 64)->unique()->comment('unik di seluruh varian dan satuan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barcode');
        Schema::dropIfExists('satuan');
        Schema::dropIfExists('varian');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('kategori');
    }
};
