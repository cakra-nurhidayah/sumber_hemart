<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tampil di beranda hanya jika aktif dan hari ini dalam periode tayang.
        Schema::create('banner', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 100);
            $table->string('gambar')->comment('nama file acak di storage');
            $table->string('tautan')->nullable()->comment('hanya path internal, mis. /tukar-minyak');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->date('mulai_tayang');
            $table->date('selesai_tayang')->nullable()->comment('kosong = tanpa batas');
            $table->foreignId('dibuat_oleh')->constrained('pengguna');
            $table->timestamps();

            $table->index(['aktif', 'mulai_tayang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner');
    }
};
