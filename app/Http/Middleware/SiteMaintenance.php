<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Maintenance mode controlled from Settings; staff can still browse the site. */
class SiteMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (setting('maintenance_mode') === '1'
            && ! $request->is(config('portal.admin_path').'*', 'livewire/*', 'login', 'up')
            && $request->user()?->type !== 'staff') {
            return response()->view('errors.503', [], 503);
        }

        return $next($request);
    }
}
