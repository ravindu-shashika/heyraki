<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;

/*
| Local APP_URL=http://127.0.0.1:8000        → API at /api/categories
| Prod  APP_URL=https://…/api (folder)       → API at /api/categories (no /api/api)
| Override anytime with API_PREFIX=api or API_PREFIX=
*/
$appPath = trim((string) parse_url((string) env('APP_URL', ''), PHP_URL_PATH), '/');
$apiPrefix = env('API_PREFIX');
if ($apiPrefix === null) {
    $apiPrefix = $appPath === 'api' ? '' : 'api';
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: $apiPrefix,
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            HandleCors::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            function (Request $request): bool {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return true;
                }

                // When API_PREFIX is empty (prod under /api folder)
                return $request->is([
                    'health',
                    'banners',
                    'banners/*',
                    'categories',
                    'brands',
                    'products',
                    'products/*',
                    'orders',
                    'orders/*',
                ]);
            },
        );
    })->create();
