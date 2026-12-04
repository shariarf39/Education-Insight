<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Admin panel language: Bangla by default, switchable to English (stored in the session). */
class SetAdminLocale
{
    public const LOCALES = ['bn', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('admin_locale', 'bn');
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'bn');
        Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
