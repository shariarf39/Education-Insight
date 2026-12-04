<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'bn'): Response
    {
        app()->setLocale(in_array($locale, ['bn', 'en'], true) ? $locale : 'bn');
        \Illuminate\Support\Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
