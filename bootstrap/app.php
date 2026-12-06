<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'api/contact-site',
        ]);
    })
    ->withMiddleware(function (Middleware $middleware) {
        // 🔒 FIX O2SWITCH : Indique à Laravel de faire confiance au Reverse Proxy SSL d'o2switch
        $middleware->trustProxies(at: '*');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = fn (Request $request): bool => $request->is('api', 'api/*')
            || $request->routeIs('api.*.download')
            || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($wantsJson);
        $exceptions->render(function (Throwable $exception, Request $request) use ($wantsJson) {
            if (
                $wantsJson($request)
                || $exception instanceof AuthenticationException
                || $exception instanceof ValidationException
                || $exception instanceof HttpResponseException
            ) {
                return null;
            }

            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;

            if ($status < 400 || $status >= 600) {
                return null;
            }

            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

            return response()->view('errors.http', ['status' => $status], $status, $headers)->prepare($request);
        });
    })->create();
