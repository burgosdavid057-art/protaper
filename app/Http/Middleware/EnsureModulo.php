<?php

namespace App\Http\Middleware;

use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rutas de un módulo apagado en esta instancia (config('portal.modulos'))
 * responden 404, como si no existieran: la universidad no debe ver procesos
 * psicométricos del Club ni el Club convocatorias de hojas de vida.
 *
 * Uso: ->middleware('modulo:hojas_vida')
 */
class EnsureModulo
{
    public function handle(Request $request, Closure $next, string $modulo): Response
    {
        abort_unless(Portal::tieneModulo($modulo), 404);

        return $next($request);
    }
}
