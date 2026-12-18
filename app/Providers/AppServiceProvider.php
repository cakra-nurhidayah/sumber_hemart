<?php

namespace App\Providers;

use App\Models\Penjualan;
use App\Support\Keranjang;
use App\Support\Toko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Di lokal/test, lazy loading melempar error supaya N+1 ketahuan sejak awal.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Nama kasir login + badge Pesanan (pesanan baru + pembayaran QRIS yang perlu dicek) di semua halaman kasir.
        View::composer('kasir.*', function ($view) {
            if (str_starts_with($view->name(), 'kasir.partials.') || $view->name() === 'kasir.struk') {
                return;
            }

            $view->with([
                'namaKasir' => auth()->user()?->nama ?? 'Kasir',
                'pesananBaru' => array_sum(Penjualan::antreanKasir()),
            ]);
        });

        // Layout pelanggan: user login (hanya peran pelanggan; staf dianggap tamu di sini), alamat utama, badge keranjang, info toko.
        View::composer('layouts.pelanggan', function ($view) {
            $user = auth()->user();
            $view->with([
                'pelangganLogin' => $user?->isPelanggan()
                    ? ['id' => $user->id, 'nama' => $user->nama, 'no_hp' => $user->no_hp, 'saldo_poin' => $user->saldo_poin]
                    : null,
                'alamatUtama' => $user?->isPelanggan()
                    ? $user->alamat()->orderByDesc('utama')->orderBy('id')->value('alamat_lengkap')
                    : null,
                'jumlahKeranjang' => Keranjang::jumlahBaris(),
                'toko' => Toko::pengaturan(),
            ]);
        });
    }
}
