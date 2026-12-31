<?php

namespace App\Providers;

use App\Services\CardPayment;
use App\Services\Payment;
use App\Services\WeatherClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Payment::class, CardPayment::class);

        $this->app->singleton(WeatherClient::class, fn () => new WeatherClient(
            key: config('services.weather.key'),
        ));
    }

    public function boot(): void
    {
        // everything is registered already, you can use other services
    }
}
