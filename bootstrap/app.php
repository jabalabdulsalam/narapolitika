<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Services\PublicArticleService;
use App\Services\SeoService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        // Easypanel's Traefik terminates HTTPS in front of the container.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [AddSecurityHeaders::class]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Public pages get the site's own error page; the dashboard, auth, and Livewire keep Laravel's.
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $status = $response->statusCode();
            $request = $response->request;
            $isDashboard = $request->is('dashboard', 'dashboard/*', 'livewire*', 'login', 'logout', 'forgot-password', 'reset-password/*');
            $showsDebugPage = $status >= 500 && config('app.debug');

            if ($isDashboard || $showsDebugPage || $request->expectsJson() || ! in_array($status, [403, 404, 500, 503], true)) {
                return null;
            }

            return $response
                ->render('Error', [
                    'status' => $status,
                    'latest' => rescue(fn () => app(PublicArticleService::class)->latest(6), [], report: false),
                    'seo' => rescue(fn () => app(SeoService::class)->error($status), null, report: false),
                ])
                ->usingMiddleware(HandleInertiaRequests::class)
                ->withSharedData();
        });
    })->create();
