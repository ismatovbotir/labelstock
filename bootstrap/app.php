<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SetLocale::class, \App\Http\Middleware\HighlightStockWord::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        // Telegram authenticates with its secret header, not a CSRF token.
        $middleware->validateCsrfTokens(except: ['telegram/webhook/*', 'telegram/seller/*/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
