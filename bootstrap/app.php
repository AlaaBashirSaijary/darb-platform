<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'trainer' => \App\Http\Middleware\EnsureTrainer::class,
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
        ]);
        $middleware->redirectGuestsTo('/login');
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\SeoHeaders::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\SecurityHeaders::class);
        // Behind a host's HTTPS proxy: trust forwarded headers so URLs stay https (required for PWA).
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
