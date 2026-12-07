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
        // No stored choice: follow the page the visitor came from (/en/... → English), otherwise the site default (Arabic).
        // The browser's Accept-Language is deliberately ignored so Arabic-site visitors on English browsers are not switched.
        if (! in_array($locale, $supported, true) && $request->isMethod('GET')) {
            $ref = parse_url((string) $request->headers->get('referer'));
            if (($ref['host'] ?? null) === $request->getHost() && preg_match('#^/en(/|$)#', $ref['path'] ?? '')) {
                $locale = 'en';
                $request->session()->put('locale', 'en');
            }
        }
        if (! in_array($locale, $supported, true)) {
            $locale = config('app.default_locale');
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
