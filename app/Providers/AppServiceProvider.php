<?php

namespace App\Providers;

use App\Models\Pelanggan;
use App\Models\Pemesanan;
use App\Models\ProdukTopUp;
use App\Policies\PelangganPolicy;
use App\Policies\PemesananPolicy;
use App\Policies\ProdukTopUpPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Pelanggan::class, PelangganPolicy::class);
        Gate::policy(Pemesanan::class, PemesananPolicy::class);
        Gate::policy(ProdukTopUp::class, ProdukTopUpPolicy::class);
    }
}
