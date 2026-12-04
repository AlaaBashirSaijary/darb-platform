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
        $locale = $request->session()->get('locale');

        if (! in_array($locale, $supported, true)) {
            $locale = $request->user()?->locale;
        }
        if (! in_array($locale, $supported, true)) {
            $locale = $request->headers->has('Accept-Language') ? $request->getPreferredLanguage($supported) : null;
        }
        if (! in_array($locale, $supported, true)) {
            $locale = config('app.locale');
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
