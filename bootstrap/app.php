<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // In production, Caddy and Nginx pass on the visitor's address and the fact that HTTPS was used.
        // On Vercel the proxy has no fixed address, so Dockerfile.vercel sets TRUSTED_PROXIES to *.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ?: ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16']);

        $middleware->encryptCookies(except: ['sidebar_state', 'locale']);

        $middleware->web(append: [
            SecurityHeaders::class,
            SetLocale::class,
            EnsureUserIsActive::class,
            RequireTwoFactor::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // The error is still logged. People are told that the email was not sent instead of seeing a crash page.
        $exceptions->render(function (TransportExceptionInterface $exception, Request $request): ?Response {
            if ($request->expectsJson()) {
                return null;
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => __('ui.errors.mail')]);

            return back(status: 303);
        });

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            if ($request->expectsJson() || (config('app.debug') && $status >= 500) || ! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            if ($status === 419) {
                return back()->withErrors(['email' => __('ui.errors.419')]);
            }

            return Inertia::render('error', ['status' => $status])->toResponse($request)->setStatusCode($status);
        });
    })->create();
