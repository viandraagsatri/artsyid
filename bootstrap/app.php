<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ArtistMiddleware;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\ClientMiddleware;
use App\Http\Middleware\EnsureUserNotBlocked;
use App\Http\Middleware\GuestMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'webhooks/midtrans',
        ]);

        $middleware->alias([
            'client' => ClientMiddleware::class,
            'user' => ClientMiddleware::class,
            'artist' => ArtistMiddleware::class,
            'admin' => AdminMiddleware::class,
            'not_blocked' => EnsureUserNotBlocked::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
