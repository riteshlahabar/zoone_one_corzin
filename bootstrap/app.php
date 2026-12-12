<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Razorpay signs its webhook with an HMAC instead of a CSRF token.
        $middleware->validateCsrfTokens(except: ['seller/razorpay/webhook']);

        // Behind a hosting proxy that ends HTTPS (Railway), TRUSTED_PROXIES=*
        // lets Laravel see the real scheme and client IP, so links stay https
        // and login throttles key on the visitor. Left unset (shared hosting),
        // no forwarded header is believed, so an IP cannot be spoofed.
        if (($proxies = env('TRUSTED_PROXIES')) !== null && $proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // nosniff, SAMEORIGIN framing, referrer and permissions policy, HSTS.
        $middleware->web(append: [SecurityHeaders::class]);

        // A signed-in user who opens a `guest` page (login, seller register)
        // goes to their own home, not a bare `/`.
        $middleware->redirectUsersTo(
            fn (Request $request): string => route($request->user()->role->homeRoute()),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
