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
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'evaluado' => \App\Http\Middleware\EnsureEvaluado::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Renderizar JSON (p. ej. errores de validación 422) cuando el cliente lo
        // pide explícitamente — necesario para el registro vía fetch/AJAX, que de
        // lo contrario recibiría un redirect HTML y perdería los archivos cargados.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
