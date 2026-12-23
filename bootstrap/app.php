<?php

use App\Http\Middleware\ApplyIdentityBoundary;
use App\Http\Middleware\ApplyIdentityBoundarySessionCookie;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request): ?string {
            if ($request->expectsJson()) {
                return null;
            }

            $boundary = $request->attributes->get('identity_boundary');
            $adminHost = parse_url((string) config('app.admin_url'), PHP_URL_HOST);
            $routeName = $request->route()?->getName();

            if ($boundary === 'admin' && is_string($adminHost) && $adminHost !== '' && $request->getHost() === $adminHost) {
                return route('admin.login');
            }

            if ($boundary === 'public' && is_string($routeName) && str_starts_with($routeName, 'public.')) {
                return route('public.login');
            }

            return null;
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            $routeName = $request->route()?->getName();

            if ($request->attributes->get('identity_boundary') === 'public' && is_string($routeName) && str_starts_with($routeName, 'public.')) {
                return route('public.account');
            }

            return '/';
        });

        $middleware->prepend([
            ApplyIdentityBoundary::class,
            ApplyIdentityBoundarySessionCookie::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
