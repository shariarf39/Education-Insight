<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // CSP for the public site. The admin panel (Livewire/Filament) and Vite dev server are excluded.
        if (! $request->is(config('portal.admin_path').'*', 'livewire/*') && ! app()->isLocal()) {
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // 'unsafe-eval' is required by Alpine.js (it compiles x-show / x-data expressions at runtime).
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com https://www.google-analytics.com https://pagead2.googlesyndication.com https://*.googlesyndication.com https://connect.facebook.net https://challenges.cloudflare.com https://cdn.onesignal.com https://*.adtrafficquality.google",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob: https:",
                "font-src 'self' data:",
                "frame-src https://www.youtube.com https://www.youtube-nocookie.com https://www.facebook.com https://*.doubleclick.net https://googleads.g.doubleclick.net https://challenges.cloudflare.com https://platform.twitter.com https://*.googlesyndication.com",
                "connect-src 'self' https://www.google-analytics.com https://*.onesignal.com https://*.googlesyndication.com",
                "frame-ancestors 'self'",
                "base-uri 'self'",
                "form-action 'self'",
            ]));
        }

        return $response;
    }
}
