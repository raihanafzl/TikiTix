<?php

namespace App\Providers;

use App\Models\Cinema;
use App\Services\Midtrans\MidtransSnapGateway;
use App\Services\Midtrans\SnapGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SnapGateway::class, fn () => new MidtransSnapGateway(
            config('services.midtrans.server_key'),
            (bool) config('services.midtrans.is_production'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama hari/bulan mengikuti bahasa aplikasi (mis. "Sab, 5 Des").
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));

        // Di hosting ber-SSL (APP_URL https), semua tautan dan aset dibuat https
        // walau server/proxy meneruskan permintaan sebagai http.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Pilihan lokasi di header: bioskop dikelompokkan per kota.
        View::composer('layouts.navigation', function ($view) {
            $view->with('headerCinemas', Cinema::orderBy('city')->orderBy('name')->get(['id', 'name', 'city'])->groupBy('city'));
        });
    }
}
