<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Keeps private / utility pages out of search results and declares that content varies by language. */
class SeoHeaders
{
    public const PRIVATE_PATHS = [
        'trainer*', 'admin*', 'security*', 'forgot-password', 'reset-password/*', 'two-factor-challenge', 'email/*', 'live*', 'messages*', 'login', 'register', 'my', 'profile', 'cron*', 'offline', 'lang/*', 'logout',
        'certificates/*', 'registrations/*', 'enrollments/*', 'courses/*/lessons/*', 'media/*', 'trainings/*/resources/*',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('Vary', trim($response->headers->get('Vary', '').', Accept-Language', ', '));
        if ($request->is(self::PRIVATE_PATHS)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
