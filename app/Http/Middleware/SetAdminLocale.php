<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Admin panel language: English by default, switchable to Bangla (stored in the session). */
class SetAdminLocale
{
    public const LOCALES = ['bn', 'en'];

    public const DEFAULT = 'en';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('admin_locale', self::DEFAULT);
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : self::DEFAULT);
        Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
