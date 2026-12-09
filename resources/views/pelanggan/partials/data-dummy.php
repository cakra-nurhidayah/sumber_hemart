<?php

/*
 * DUMMY: data bersama untuk semua halaman pelanggan (MODE FRONTEND).
 * Dipakai lewat:  $dummy = include resource_path('views/pelanggan/partials/data-dummy.php');
 * Nanti diganti dari controller / View Composer. Nama key mengikuti kolom skema SQL.
 * Hapus file ini setelah backend pelanggan selesai.
 */

return [
    // Tabel pengaturan. [ASUMSI] minimal_order, jarak_maks_km, batas_bayar_menit belum ada di SQL lama.
    'pengaturan' => [
        'nama_toko' => 'Sumber Hemart',
        'alamat_toko' => 'Jl. Otto Iskandardinata, Subang', // DUMMY: alamat asli belum ada
        'wa_toko' => '0812-2000-1234', // DUMMY: nomor asli belum ada
        'lat_toko' => -6.5538989,
        'lng_toko' => 107.7679556,
        'tarif_ongkir_per_km' => 5000,
        'jarak_maks_km' => 7,
        'minimal_order' => 25000,
        'jam_pesan_terakhir' => '20:00',
        'jam_tutup' => '21:00',
        'batas_bayar_menit' => 120,
        'tarif_minyak_per_kg' => 8000,
        'nilai_poin_rupiah' => 1000,
        'minimal_tukar_poin' => 8,
        'rekening' => ['bank' => 'BRI', 'no' => '0123-01-000123-50-1', 'atas_nama' => 'Sumber Hemart'], // DUMMY
    ],

    // auth()->user() — pelanggan yang sedang login
    'pelanggan' => ['id' => 21, 'nama' => 'Siti Aminah', 'no_hp' => '0812-3456-7890', 'saldo_poin' => 24],

    'kategori' => [
        ['id' => 1, 'nama' => 'Sembako', 'ikon' => 'rice_bowl'],
        ['id' => 2, 'nama' => 'Minuman', 'ikon' => 'local_cafe'],
        ['id' => 3, 'nama' => 'Makanan', 'ikon' => 'ramen_dining'],
        ['id' => 4, 'nama' => 'Kebutuhan Rumah', 'ikon' => 'cleaning_services'],
    ],

    // Produk aktif + varian (ukuran) + satuan aktif. Stok dalam satuan terkecil (pcs).
    // 'terjual' = SUM jumlah_stok 30 hari terakhir (untuk produk terlaris).
    'produk' => [
        ['id' => 1, 'nama' => 'Minyak Goreng', 'brand' => 'Bimoli', 'kategori_id' => 1, 'foto' => null, 'terjual' => 320, 'varian' => [
            ['id' => 2, 'ukuran' => '1000 ml', 'stok' => 6, 'stok_minimum' => 10, 'satuan' => [
                ['id' => 21, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 18500, 'utama' => true],
                ['id' => 22, 'nama' => 'Dus isi 12', 'isi' => 12, 'harga' => 216000, 'utama' => false],
            ]],
            ['id' => 11, 'ukuran' => '2000 ml', 'stok' => 14, 'stok_minimum' => 6, 'satuan' => [
                ['id' => 111, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 36000, 'utama' => true],
            ]],
        ]],
        ['id' => 2, 'nama' => 'Beras Pandan Wangi', 'brand' => 'Cap Bunga', 'kategori_id' => 1, 'foto' => null, 'terjual' => 210, 'varian' => [
            ['id' => 3, 'ukuran' => '5 kg', 'stok' => 28, 'stok_minimum' => 5, 'satuan' => [
                ['id' => 31, 'nama' => 'Karung', 'isi' => 1, 'harga' => 76000, 'utama' => true],
            ]],
        ]],
        ['id' => 3, 'nama' => 'Gula Pasir', 'brand' => 'Gulaku', 'kategori_id' => 1, 'foto' => null, 'terjual' => 190, 'varian' => [
            ['id' => 7, 'ukuran' => '1 kg', 'stok' => 42, 'stok_minimum' => 10, 'satuan' => [
                ['id' => 71, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 17500, 'utama' => true],
            ]],
        ]],
        ['id' => 4, 'nama' => 'Mi Instan Goreng', 'brand' => 'Indomie', 'kategori_id' => 3, 'foto' => null, 'terjual' => 540, 'varian' => [
            ['id' => 5, 'ukuran' => '85 g', 'stok' => 120, 'stok_minimum' => 40, 'satuan' => [
                ['id' => 51, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 3500, 'utama' => true],
                ['id' => 52, 'nama' => 'Renceng isi 10', 'isi' => 10, 'harga' => 33000, 'utama' => false],
                ['id' => 53, 'nama' => 'Dus isi 40', 'isi' => 40, 'harga' => 128000, 'utama' => false],
            ]],
        ]],
        ['id' => 5, 'nama' => 'Teh Botol', 'brand' => 'Sosro', 'kategori_id' => 2, 'foto' => null, 'terjual' => 260, 'varian' => [
            ['id' => 6, 'ukuran' => '350 ml', 'stok' => 5, 'stok_minimum' => 12, 'satuan' => [
                ['id' => 61, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 5000, 'utama' => true],
            ]],
            ['id' => 12, 'ukuran' => '450 ml', 'stok' => 0, 'stok_minimum' => 12, 'satuan' => [
                ['id' => 121, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 6500, 'utama' => true],
            ]],
        ]],
        ['id' => 6, 'nama' => 'Kopi Bubuk', 'brand' => 'Kapal Api', 'kategori_id' => 2, 'foto' => null, 'terjual' => 95, 'varian' => [
            ['id' => 4, 'ukuran' => '165 g', 'stok' => 0, 'stok_minimum' => 6, 'satuan' => [
                ['id' => 41, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 15500, 'utama' => true],
            ]],
        ]],
        ['id' => 7, 'nama' => 'Susu UHT Full Cream', 'brand' => 'Ultra Milk', 'kategori_id' => 2, 'foto' => null, 'terjual' => 120, 'varian' => [
            ['id' => 13, 'ukuran' => '250 ml', 'stok' => 36, 'stok_minimum' => 12, 'satuan' => [
                ['id' => 131, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 6000, 'utama' => true],
                ['id' => 132, 'nama' => 'Dus isi 24', 'isi' => 24, 'harga' => 138000, 'utama' => false],
            ]],
            ['id' => 9, 'ukuran' => '1000 ml', 'stok' => 7, 'stok_minimum' => 6, 'satuan' => [
                ['id' => 91, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 19000, 'utama' => true],
            ]],
        ]],
        ['id' => 8, 'nama' => 'Air Mineral', 'brand' => 'Aqua', 'kategori_id' => 2, 'foto' => null, 'terjual' => 300, 'varian' => [
            ['id' => 10, 'ukuran' => '600 ml', 'stok' => 48, 'stok_minimum' => 24, 'satuan' => [
                ['id' => 101, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 3500, 'utama' => true],
                ['id' => 102, 'nama' => 'Dus isi 24', 'isi' => 24, 'harga' => 72000, 'utama' => false],
            ]],
        ]],
        ['id' => 9, 'nama' => 'Sabun Cuci Piring', 'brand' => 'Sunlight', 'kategori_id' => 4, 'foto' => null, 'terjual' => 140, 'varian' => [
            ['id' => 8, 'ukuran' => '750 ml', 'stok' => 18, 'stok_minimum' => 6, 'satuan' => [
                ['id' => 81, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 14000, 'utama' => true],
            ]],
        ]],
        ['id' => 10, 'nama' => 'Deterjen Bubuk', 'brand' => 'Rinso', 'kategori_id' => 4, 'foto' => null, 'terjual' => 80, 'varian' => [
            ['id' => 14, 'ukuran' => '770 g', 'stok' => 22, 'stok_minimum' => 6, 'satuan' => [
                ['id' => 141, 'nama' => 'Pcs', 'isi' => 1, 'harga' => 21500, 'utama' => true],
            ]],
        ]],
    ],

    // Banner::tayang() — gambar dummy yang sama dengan halaman owner/banner
    'banner' => [
        ['id' => 1, 'judul' => 'Tukar minyak jelantah jadi poin', 'url_gambar' => '/images/dummy/banner-minyak.svg', 'tautan' => '/tukar-minyak'],
        ['id' => 2, 'judul' => 'Ongkir Rp5.000/km', 'url_gambar' => '/images/dummy/banner-ongkir.svg', 'tautan' => '/produk'],
    ],

    // Keranjang di session/DB. Satu baris = varian + satuan.
    'keranjang' => [
        ['varian_id' => 2, 'satuan_id' => 21, 'jumlah' => 2],
        ['varian_id' => 5, 'satuan_id' => 52, 'jumlah' => 1],
        ['varian_id' => 7, 'satuan_id' => 71, 'jumlah' => 1],
        ['varian_id' => 6, 'satuan_id' => 61, 'jumlah' => 6], // melebihi stok (5) → contoh peringatan
    ],

    // alamat milik pelanggan
    'alamat' => [
        ['id' => 1, 'label' => 'Rumah', 'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'alamat_lengkap' => 'Perum Griya Pagaden Blok C-7, Subang', 'lat' => -6.5701, 'lng' => 107.7781, 'utama' => true],
        ['id' => 2, 'label' => 'Rumah Ibu', 'nama_penerima' => 'Ibu Komariah', 'no_hp_penerima' => '0838-5555-0101', 'alamat_lengkap' => 'Kp. Cidahu RT 02/04, Pagaden, Subang', 'lat' => -6.5885, 'lng' => 107.7952, 'utama' => false],
        ['id' => 3, 'label' => 'Kantor', 'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'alamat_lengkap' => 'Jl. Raya Kalijati No. 40, Subang', 'lat' => -6.4930, 'lng' => 107.6600, 'utama' => false], // > 7 km → di luar area
    ],

    // Penjualan milik pelanggan login (kanal online) + detail + pembayaran + riwayat_status
    'pesanan' => [
        ['id' => 1054, 'no_faktur' => 'SH-20261209-0054', 'created_at' => '2026-12-09 14:10:00', 'status' => 'baru', 'pengambilan' => 'antar',
            'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'alamat_antar' => 'Perum Griya Pagaden Blok C-7, Subang', 'jarak_km' => 2.1, 'catatan' => null, 'nama_pengantar' => null,
            'subtotal' => 102500, 'ongkir' => 11000, 'potongan_poin' => 0, 'total' => 113500,
            'pembayaran' => ['metode' => 'cod', 'status' => 'menunggu', 'alasan_tolak' => null], 'alasan_batal' => null,
            'detail' => [
                ['nama_barang' => 'Minyak Goreng 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'harga' => 18500, 'subtotal' => 37000],
                ['nama_barang' => 'Mi Instan Goreng 85 g', 'nama_satuan' => 'Renceng isi 10', 'jumlah' => 1, 'harga' => 33000, 'subtotal' => 33000],
                ['nama_barang' => 'Gula Pasir 1 kg', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'harga' => 17500, 'subtotal' => 17500],
                ['nama_barang' => 'Teh Botol 350 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 3, 'harga' => 5000, 'subtotal' => 15000],
            ],
            'riwayat_status' => [['ke_status' => 'baru', 'created_at' => '2026-12-09 14:10:00']]],
        ['id' => 1051, 'no_faktur' => 'SH-20261209-0051', 'created_at' => '2026-12-09 13:20:00', 'status' => 'menunggu_pembayaran', 'pengambilan' => 'antar',
            'nama_penerima' => 'Ibu Komariah', 'no_hp_penerima' => '0838-5555-0101', 'alamat_antar' => 'Kp. Cidahu RT 02/04, Pagaden, Subang', 'jarak_km' => 4.9, 'catatan' => 'Rumah cat hijau dekat masjid', 'nama_pengantar' => null,
            'subtotal' => 96000, 'ongkir' => 25000, 'potongan_poin' => 0, 'total' => 121000,
            'pembayaran' => ['metode' => 'qris', 'status' => 'menunggu', 'alasan_tolak' => null], 'alasan_batal' => null,
            'detail' => [
                ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'Karung', 'jumlah' => 1, 'harga' => 76000, 'subtotal' => 76000],
                ['nama_barang' => 'Susu UHT Full Cream 250 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'harga' => 6000, 'subtotal' => 12000],
                ['nama_barang' => 'Air Mineral 600 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'harga' => 3500, 'subtotal' => 7000],
            ],
            'riwayat_status' => [['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 13:20:00']]],
        ['id' => 1050, 'no_faktur' => 'SH-20261209-0050', 'created_at' => '2026-12-09 10:58:00', 'status' => 'disiapkan', 'pengambilan' => 'antar',
            'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'alamat_antar' => 'Perum Griya Pagaden Blok C-7, Subang', 'jarak_km' => 2.1, 'catatan' => null, 'nama_pengantar' => null,
            'subtotal' => 52000, 'ongkir' => 15000, 'potongan_poin' => 8000, 'total' => 59000,
            'pembayaran' => ['metode' => 'transfer', 'status' => 'lunas', 'alasan_tolak' => null], 'alasan_batal' => null,
            'detail' => [
                ['nama_barang' => 'Susu UHT Full Cream 1000 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'harga' => 19000, 'subtotal' => 38000],
                ['nama_barang' => 'Sabun Cuci Piring 750 ml', 'nama_satuan' => 'Pcs', 'jumlah' => 1, 'harga' => 14000, 'subtotal' => 14000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-09 10:58:00'],
                ['ke_status' => 'baru', 'created_at' => '2026-12-09 11:15:00'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-09 11:30:00'],
            ]],
        ['id' => 1039, 'no_faktur' => 'SH-20261208-0039', 'created_at' => '2026-12-08 16:05:00', 'status' => 'selesai', 'pengambilan' => 'antar',
            'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'alamat_antar' => 'Perum Griya Pagaden Blok C-7, Subang', 'jarak_km' => 2.1, 'catatan' => null, 'nama_pengantar' => 'Asep',
            'subtotal' => 76000, 'ongkir' => 11000, 'potongan_poin' => 0, 'total' => 87000,
            'pembayaran' => ['metode' => 'cod', 'status' => 'lunas', 'alasan_tolak' => null], 'alasan_batal' => null,
            'detail' => [
                ['nama_barang' => 'Beras Pandan Wangi 5 kg', 'nama_satuan' => 'Karung', 'jumlah' => 1, 'harga' => 76000, 'subtotal' => 76000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'baru', 'created_at' => '2026-12-08 16:05:00'],
                ['ke_status' => 'disiapkan', 'created_at' => '2026-12-08 16:12:00'],
                ['ke_status' => 'diantar', 'created_at' => '2026-12-08 16:30:00'],
                ['ke_status' => 'selesai', 'created_at' => '2026-12-08 16:52:00'],
            ]],
        ['id' => 1031, 'no_faktur' => 'SH-20261207-0031', 'created_at' => '2026-12-07 09:10:00', 'status' => 'dibatalkan', 'pengambilan' => 'ambil',
            'nama_penerima' => 'Siti Aminah', 'no_hp_penerima' => '0812-3456-7890', 'alamat_antar' => null, 'jarak_km' => null, 'catatan' => null, 'nama_pengantar' => null,
            'subtotal' => 31000, 'ongkir' => 0, 'potongan_poin' => 0, 'total' => 31000,
            'pembayaran' => ['metode' => 'transfer', 'status' => 'menunggu', 'alasan_tolak' => null], 'alasan_batal' => 'Batas waktu bayar habis',
            'detail' => [
                ['nama_barang' => 'Kopi Bubuk 165 g', 'nama_satuan' => 'Pcs', 'jumlah' => 2, 'harga' => 15500, 'subtotal' => 31000],
            ],
            'riwayat_status' => [
                ['ke_status' => 'menunggu_pembayaran', 'created_at' => '2026-12-07 09:10:00'],
                ['ke_status' => 'dibatalkan', 'created_at' => '2026-12-07 11:10:00'],
            ]],
    ],
];
