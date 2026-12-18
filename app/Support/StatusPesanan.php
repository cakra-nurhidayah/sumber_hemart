<?php

namespace App\Support;

/**
 * Peta transisi status pesanan online di SATU tempat. Server yang memutuskan langkah berikutnya, bukan tombol di view.
 * menunggu_pembayaran → baru hanya setelah kasir mengecek pembayaran QRIS (PenjualanService::setujuiPembayaran).
 */
class StatusPesanan
{
    /** Status yang belum final (pesanan masih berjalan). */
    public const BERJALAN = ['menunggu_pembayaran', 'baru', 'disiapkan', 'diantar', 'siap_diambil'];

    /** Pelanggan boleh membatalkan sendiri hanya di status ini [Asumsi, Hal terbuka #4]. */
    public const BOLEH_BATAL_PELANGGAN = ['menunggu_pembayaran', 'baru'];

    /** Langkah maju yang sah dari kasir, atau null kalau tidak ada. */
    public static function berikutnya(string $status, string $pengambilan): ?string
    {
        return match ($status) {
            'baru' => 'disiapkan',
            'disiapkan' => $pengambilan === 'antar' ? 'diantar' : 'siap_diambil',
            'diantar', 'siap_diambil' => 'selesai',
            default => null,
        };
    }
}
