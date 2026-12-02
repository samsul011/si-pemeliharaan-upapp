<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => \App\Http\Middleware\EnsurePeran::class,
        ]);
        $middleware->redirectUsersTo('/');

        // Akun nonaktif dan akun vendor yang kontraknya berakhir langsung dikeluarkan.
        $middleware->web(append: [\App\Http\Middleware\PastikanAkunBerlaku::class]);

        // Percayai header X-Forwarded-* dari program di komputer yang sama
        // (tunnel cloudflared/ngrok, atau Nginx/Apache sebagai reverse proxy di server),
        // agar tautan dan CSS memakai alamat https dari tunnel/domain tersebut.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
