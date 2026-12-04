<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire prints root-relative URLs for its script and update endpoint
 * ("/livewire/update"), which break when the site lives in a sub-folder such as
 * http://localhost/Client_project/Education_Insight. This prefixes the base path.
 * No effect when the app is served from a domain root.
 */
class SubfolderLivewireFix
{
    public function handle(Request $request, Closure $next): Response
    {
        return static::fix($request, $next($request));
    }

    /** Also called from a RequestHandled listener, because Livewire injects its script after middleware. */
    public static function fix(Request $request, Response $response): Response
    {
        $base = rtrim($request->getBasePath(), '/');

        if ($base === '' || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }
        $content = $response->getContent();
        if (is_string($content) && str_contains($content, '/livewire/')) {
            $response->setContent(str_replace(
                ['src="/livewire/', 'data-update-uri="/livewire/'],
                ['src="'.$base.'/livewire/', 'data-update-uri="'.$base.'/livewire/'],
                $content
            ));
        }

        return $response;
    }
}
