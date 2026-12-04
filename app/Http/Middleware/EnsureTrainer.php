<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrainer
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isTrainer(), 403, __('هذه الصفحة مخصصة للمدرّبين.'));

        return $next($request);
    }
}
