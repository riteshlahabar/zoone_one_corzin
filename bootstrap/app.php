<?php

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
