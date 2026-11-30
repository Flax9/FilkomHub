<?php

use App\Core\Http\Middleware\EnsureRole;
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
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        // Di deployment, Caddy (HTTPS) meneruskan permintaan ke nginx di host yang sama. Percayai header
        // X-Forwarded-* agar URL, aset, dan pengalihan dibuat dengan https dan domain publik. Aman karena
        // nginx dan app hanya terbuka di 127.0.0.1 VM (docs/deployment.md, prasyarat P1).
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
