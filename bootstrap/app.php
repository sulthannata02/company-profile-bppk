<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetLocale;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // alias middleware
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
        ]);

        // middleware untuk web
        $middleware->web(append: [
            SetLocale::class,
        ]);

        // kecualikan endpoint login dari CSRF untuk simulasi brute-force
        $middleware->validateCsrfTokens(except: [
            'login',
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();