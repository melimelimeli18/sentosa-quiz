<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
    },

    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel terminates HTTPS in front of the container; trust its forwarded headers.
        $middleware->trustProxies(at: '*');

        // ponytail: skip CSRF check for Resend webhook endpoint
        $middleware->validateCsrfTokens(except: [
            'resend/*',
        ]);

        $middleware->alias([
            'role'       => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'demo.enabled' => \App\Http\Middleware\EnsureDemoIsEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();