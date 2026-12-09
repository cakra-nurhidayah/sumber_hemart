<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penjualan: satu struktur untuk kasir dan online (kolom kanal).
 * Keranjang online TIDAK punya tabel (keputusan 9 Des: disimpan di session).
 */
return new class extends Migration
{
    private const STATUS = ['menunggu_pembayaran', 'baru', 'disiapkan', 'diantar', 'siap_diambil', 'selesai', 'dibatalkan'];

    public function up(): void
    {
        Schema::create('alamat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('label', 50)->default('Rumah');
            $table->string('nama_penerima', 100);
            $table->string('no_hp_penerima', 20);
            $table->text('alamat_lengkap');
            $table->decimal('lat', 10, 7)->nullable()->comment('pin peta, hanya untuk hitung jarak');
            $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('utama')->default(false);
            $table->timestamps();
        });

        Schema::create('penjualan', function (Blueprint $table) {
            $table->id();
            $table->string('no_faktur', 30)->unique()->comment('mis. SH-20261210-0001');
            $table->enum('kanal', ['kasir', 'online', 'manual']);
            $table->enum('pengambilan', ['di_toko', 'antar', 'ambil'])->default('di_toko');
            $table->enum('status', self::STATUS);
            $table->foreignId('pelanggan_id')->nullable()->comment('wajib untuk online')->constrained('pengguna');
            $table->foreignId('kasir_id')->nullable()->constrained('pengguna');
            // Snapshot alamat antar
            $table->string('nama_penerima', 100)->nullable();
            $table->string('no_hp_penerima', 20)->nullable();
            $table->text('alamat_antar')->nullable();
            $table->decimal('lat_antar', 10, 7)->nullable();
            $table->decimal('lng_antar', 10, 7)->nullable();
            $table->decimal('jarak_km', 6, 2)->nullable()->comment('garis lurus (Haversine)');
            $table->string('nama_pengantar', 100)->nullable()->comment('pengantar tidak punya akun');
            // Uang (integer rupiah)
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('ongkir')->default(0)->comment('boleh diubah manual kasir/owner');
            $table->string('alasan_ongkir')->nullable()->comment('diisi jika ongkir diubah manual');
            $table->unsignedInteger('potongan_poin')->default(0)->comment('rupiah dari tukar poin');
            $table->unsignedInteger('total')->default(0)->comment('subtotal + ongkir - potongan_poin');
            $table->text('catatan')->nullable();
            $table->timestamp('batas_bayar')->nullable()->comment('transfer/QRIS');
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('pengguna');
            $table->string('alasan_batal')->nullable()->comment('juga untuk void oleh owner');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['kanal', 'selesai_pada']);
            $table->index(['pelanggan_id', 'created_at']);
        });

        Schema::create('penjualan_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $table->foreignId('varian_id')->constrained('varian');
            $table->foreignId('satuan_id')->constrained('satuan');
            $table->string('nama_barang')->comment('snapshot nama + ukuran untuk struk');
            $table->string('nama_satuan', 30)->comment('snapshot');
            $table->unsignedInteger('jumlah')->comment('jumlah satuan yang dibeli');
            $table->unsignedInteger('isi')->comment('snapshot isi per satuan');
            $table->unsignedInteger('jumlah_stok')->comment('jumlah x isi = pengurang stok');
            $table->unsignedInteger('harga')->comment('snapshot harga saat transaksi');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('harga_modal')->nullable()->comment('snapshot modal per satuan terkecil');
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $table->enum('metode', ['tunai', 'transfer', 'qris', 'cod']);
            $table->unsignedInteger('jumlah')->comment('nominal yang menutup tagihan');
            $table->unsignedInteger('uang_diterima')->nullable()->comment('tunai: untuk hitung kembalian');
            $table->enum('status', ['menunggu', 'menunggu_verifikasi', 'lunas', 'ditolak'])->default('menunggu');
            $table->timestamp('dibayar_pada')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna');
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->string('alasan_tolak')->nullable();
            $table->timestamps();
        });

        Schema::create('bukti_bayar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran')->cascadeOnDelete();
            $table->string('file')->comment('nama file acak di storage');
            $table->timestamps();
        });

        // Log: hanya INSERT → hanya created_at.
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $table->enum('dari_status', self::STATUS)->nullable();
            $table->enum('ke_status', self::STATUS);
            $table->foreignId('diubah_oleh')->nullable()->comment('kosong = sistem')->constrained('pengguna')->nullOnDelete();
            $table->string('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('bukti_bayar');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('penjualan_detail');
        Schema::dropIfExists('penjualan');
        Schema::dropIfExists('alamat');
    }
};
