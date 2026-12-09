<?php

namespace App\Providers;

use App\Models\Pembayaran;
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
    }
}
