<?php

namespace App\Providers;

use App\Models\Pembayaran;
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

        // Badge Verifikasi di sidebar/nav bawah semua halaman owner (catatan-backend bagian 0 & 10).
        View::composer('owner.*', function ($view) {
            if (str_starts_with($view->name(), 'owner.partials.')) {
                return;
            }

            $view->with('pendingVerificationCount', Pembayaran::where('status', 'menunggu_verifikasi')->count());
        });

        // Nama kasir login + badge Pesanan (pesanan online/manual berstatus "baru") di semua halaman kasir.
        View::composer('kasir.*', function ($view) {
            if (str_starts_with($view->name(), 'kasir.partials.') || $view->name() === 'kasir.struk') {
                return;
            }

            $view->with([
                'namaKasir' => auth()->user()?->nama ?? 'Kasir',
                'pesananBaru' => Penjualan::whereIn('kanal', ['online', 'manual'])->where('status', 'baru')->count(),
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
