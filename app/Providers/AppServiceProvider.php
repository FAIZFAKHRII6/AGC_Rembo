<?php

namespace App\Providers;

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
        // Nama hari/bulan dalam Bahasa Indonesia (mis. "Selasa, 24 November 2026")
        \Carbon\Carbon::setLocale(config('app.locale'));
    }
}
