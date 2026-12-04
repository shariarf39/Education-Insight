<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin users with 2FA enabled must enter a TOTP code once per session.
 */
class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasTwoFactorEnabled() && ! $request->session()->get('2fa_passed')
            && ! $request->routeIs('two-factor.*', 'filament.admin.auth.logout')) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
