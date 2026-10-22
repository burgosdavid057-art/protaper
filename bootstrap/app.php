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
            'modulo' => \App\Http\Middleware\EnsureModulo::class,
            'crm' => \App\Http\Middleware\VerificarSesionCrm::class,
        ]);

        // Cabeceras de seguridad en todas las respuestas web.
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        // Tema del Portal. Va PREPEND (antes de la autenticación) porque el `?tema=`
        // del portal llega en la petición que auth redirige a /login: si se resolviera
        // después, el redirect ya se habría llevado el parámetro.
        $middleware->web(prepend: [
            \App\Http\Middleware\TemaPortal::class,
        ]);

        // `pp_theme` va SIN cifrar: es una preferencia de interfaz, no un dato sensible,
        // y el JS del toggle la escribe en texto plano. Si se cifrara, Laravel no podría
        // descifrar la que escribe el navegador y la descartaría en silencio.
        // Sin sesión: el equipo vuelve a entrar por el CRM cuando la instancia vive en
        // él (o la página va dentro de su iframe); los demás, al login de siempre.
        $middleware->redirectGuestsTo(function (Request $request) {
            $porCrm = \App\Services\SesionCrm::configurada()
                && (config('portal.solo_crm') || $request->header('Sec-Fetch-Dest') === 'iframe')
                && $request->is('admin', 'admin/*');

            return $porCrm
                ? route('crm.entrar', ['destino' => $request->getRequestUri()])
                : route('login');
        });

        $middleware->encryptCookies(except: [
            'pp_theme',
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
