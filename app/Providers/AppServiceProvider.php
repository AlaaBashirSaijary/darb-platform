<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        \Illuminate\Support\Facades\URL::formatPathUsing(fn (string $path, $route = null) => \App\Support\LocaleLinks::formatPath($path, $route));
        // Behind an HTTPS host: generate https URLs whenever APP_URL is https
        // (not tied to APP_ENV, so hosts that auto-run `artisan migrate` without --force can use APP_ENV=staging).
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
