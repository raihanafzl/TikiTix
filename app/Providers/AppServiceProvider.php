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
        // nama hari & bulan pakai bahasa indonesia
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));

        // kalau APP_URL https, paksa semua link jadi https
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // data lokasi bioskop per kota buat header
        View::composer('layouts.navigation', function ($view) {
            $view->with('headerCinemas', Cinema::orderBy('city')->orderBy('name')->get(['id', 'name', 'city'])->groupBy('city'));
        });
    }
}
