<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render termina el HTTPS en su proxy: confiar en X-Forwarded-* para generar URLs https.
        $middleware->trustProxies(at: '*');

        // CORS: HandleCors ya va en el stack global de Laravel 12; los orígenes se leen de config/cors.php.
        $middleware->alias([
            'permiso' => \App\Http\Middleware\VerificarPermiso::class,
            'rol' => \App\Http\Middleware\VerificarRol::class,
        ]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/sistema');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // RNF-16: la API siempre responde en JSON, incluso ante errores.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
