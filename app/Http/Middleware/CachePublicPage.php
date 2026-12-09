<?php

namespace App\Http\Middleware;

use App\Services\ContentCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-page cache for anonymous visitors (homepage, sections, articles…).
 *
 * - Only GET, only guests, only HTML 200 responses.
 * - Skipped when the session carries flash data / errors (e.g. "comment received")
 *   or the visitor has poll-vote cookies (their page differs).
 * - The CSRF token is replaced by a placeholder before storing and the visitor's
 *   own token is put back when serving, so comment/newsletter/poll forms keep working.
 * - The key includes the ContentCache version, so publishing or editing anything
 *   invalidates every cached page at once. TTL is short as a safety net.
 */
class CachePublicPage
{
    // Any content change bumps ContentCache::version() and so invalidates pages instantly;
    // the TTL only bounds how stale relative times ("5 minutes ago") can get.
    public const TTL = 600;

    protected const TOKEN = '__EI_CSRF_TOKEN__';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cacheable($request)) {
            return $next($request);
        }

        $key = 'page:'.ContentCache::version().':'.sha1($request->fullUrl());

        if ($html = Cache::get($key)) {
            return response(str_replace(self::TOKEN, csrf_token(), $html))
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('X-Page-Cache', 'HIT');
        }

        $response = $next($request);

        if ($response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $response->headers->has('X-Robots-Tag')
            && is_string($content = $response->getContent())) {
            Cache::put($key, str_replace(csrf_token(), self::TOKEN, $content), self::TTL);
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    protected function cacheable(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->user() || app()->runningUnitTests()) {
            return false;
        }
        if ($request->query('preview') || $request->is('search', 'en/search')) {
            return false;
        }
        $session = $request->hasSession() ? $request->session() : null;
        if ($session && ($session->has('errors') || $session->has('_old_input') || ! empty($session->get('_flash.old')) || ! empty($session->get('_flash.new')))) {
            return false;
        }
        foreach (array_keys($request->cookies->all()) as $cookie) {
            if (str_starts_with($cookie, 'poll_')) {
                return false;
            }
        }

        return true;
    }
}
