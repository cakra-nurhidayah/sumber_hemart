<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pesanan transfer/QRIS lewat batas_bayar tanpa bukti → dibatalkan, stok & poin kembali.
// Di shared hosting butuh satu cron job: * * * * * php /path/ke/artisan schedule:run
// (Tanpa cron tetap aman: pesanan juga dibatalkan saat dibuka pelanggan/kasir.)
Artisan::command('pesanan:batalkan-kedaluwarsa', function (\App\Services\PenjualanService $service) {
    $this->info($service->batalkanKedaluwarsa().' pesanan dibatalkan.');
})->purpose('Batalkan pesanan online yang lewat batas bayar');

\Illuminate\Support\Facades\Schedule::command('pesanan:batalkan-kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();
