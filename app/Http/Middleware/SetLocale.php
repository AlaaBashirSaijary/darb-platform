<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    /** Order: session choice → member preference → browser language → app default. */
    public function handle(Request $request, Closure $next)
    {
        $supported = array_keys(config('app.locales'));
        $route = $request->route();

        // Public pages: the URL alone decides the language (/en/... = English, otherwise Arabic) so crawlers get stable content.
        if ($route && \App\Support\LocaleLinks::isLocalizedName($route->getName())) {
            $locale = str_starts_with($route->getName(), 'en.') ? 'en' : config('app.default_locale');
            app()->setLocale($locale);

            return $next($request);
        }

        $locale = $request->session()->get('locale');

        if (! in_array($locale, $supported, true)) {
            $locale = $request->user()?->locale;
        }
        if (! in_array($locale, $supported, true)) {
            $locale = $request->headers->has('Accept-Language') ? $request->getPreferredLanguage($supported) : null;
        }
        if (! in_array($locale, $supported, true)) {
            $locale = config('app.default_locale');
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
