<?php

use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SiteMaintenance;
use App\Models\Redirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SecurityHeaders::class, SiteMaintenance::class]);
        $middleware->alias([
            'locale' => SetLocale::class,
            '2fa' => EnsureTwoFactorVerified::class,
            'page.cache' => \App\Http\Middleware\CachePublicPage::class,
        ]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 301 redirects manager: checked only when a URL would otherwise 404.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            try {
                $path = '/'.ltrim(rawurldecode($request->getPathInfo()), '/');
                $map = cache()->remember('redirects_map', 3600, fn () => Redirect::where('is_active', true)->pluck('to_path', 'from_path')->all());
                if (isset($map[$path])) {
                    $redirect = Redirect::where('from_path', $path)->first();
                    $redirect?->increment('hits');

                    return redirect($map[$path], $redirect?->status_code ?? 301);
                }
            } catch (\Throwable) {
                // fall through to the branded 404 page
            }

            if (str_starts_with($request->getPathInfo(), '/en')) {
                app()->setLocale('en');
            }

            return null;
        });
    })->create();
