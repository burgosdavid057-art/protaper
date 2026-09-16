<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas web.
 * - nosniff: evita que el navegador adivine el tipo MIME (defensa ante archivos servidos).
 * - SAMEORIGIN: evita clickjacking (que la página se embeba en un iframe ajeno).
 * - Referrer-Policy / Permissions-Policy: reducen fuga de información y permisos del navegador.
 * (No se aplica CSP estricta porque el sistema de diseño usa estilos/scripts inline.)
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        return $response;
    }
}
