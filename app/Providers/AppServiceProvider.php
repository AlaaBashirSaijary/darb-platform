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
        // /up health check also pings the database, so an uptime watch catches a dead DB, not only a dead server.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Foundation\Events\DiagnosingHealth::class, function () {
            \Illuminate\Support\Facades\DB::select('select 1');
        });
        // Brute-force guard: per email+IP and per IP, so one account cannot be hammered from many addresses nor one IP spray many accounts.
        \Illuminate\Support\Facades\RateLimiter::for('login', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(6)->by('login|'.strtolower((string) $r->input('email')).'|'.$r->ip()),
            \Illuminate\Cache\RateLimiting\Limit::perMinute(30)->by('login-ip|'.$r->ip()),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('two-factor', fn (\Illuminate\Http\Request $r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('2fa|'.$r->session()->get('two_factor.id').'|'.$r->ip()),
        ]);
        \Illuminate\Support\Facades\URL::formatPathUsing(fn (string $path, $route = null) => \App\Support\LocaleLinks::formatPath($path, $route));
        // Behind an HTTPS host: generate https URLs whenever APP_URL is https
        // (not tied to APP_ENV, so hosts that auto-run `artisan migrate` without --force can use APP_ENV=staging).
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
