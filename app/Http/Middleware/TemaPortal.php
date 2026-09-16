<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resuelve el tema (claro/oscuro) del Portal Promesas ANTES de renderizar.
 *
 * ¿Por qué en el servidor y no solo en JS?
 * Porque el portal abre ProTaper con `?tema=dark`, y si el admin no tiene sesión
 * Laravel responde un 302 a /login: ese redirect SE LLEVA el query string y el
 * tema se perdía. El JS del layout no alcanza a verlo — para cuando corre, la
 * petición con el parámetro ya murió.
 *
 * Así que el parámetro se captura aquí y se guarda en una cookie, que sí
 * sobrevive al redirect. Además el layout puede pintar la clase en `<html>`
 * desde el servidor: cero destello de tema equivocado.
 *
 * Prioridad:  ?tema=  →  cookie pp_theme  →  config('portal.tema_defecto')
 *
 * Si nada de eso da un tema, `temaPortal` queda en null y decide el <head>:
 * localStorage del navegador y, si está vacío, el tema del SISTEMA — que es como
 * se comporta hoy el portal (sep-2026). `tema_defecto` vale 'system' por eso.
 *
 * La cookie se llama igual que la clave de localStorage del portal (`pp_theme`)
 * a propósito: es la misma preferencia, en el único transporte que cruza un
 * redirect y un cambio de origen.
 */
class TemaPortal
{
    private const VALIDOS = ['light', 'dark'];
    private const COOKIE  = 'pp_theme';
    private const DIAS    = 365;

    public function handle(Request $request, Closure $next): Response
    {
        $delParametro = $request->query('tema');
        $delParametro = in_array($delParametro, self::VALIDOS, true) ? $delParametro : null;

        $tema = $delParametro
            ?? (in_array($request->cookie(self::COOKIE), self::VALIDOS, true) ? $request->cookie(self::COOKIE) : null)
            ?? (in_array(config('portal.tema_defecto'), self::VALIDOS, true) ? config('portal.tema_defecto') : null);

        // Disponible en TODAS las vistas, incluidas las de auth y las de error.
        View::share('temaPortal', $tema);

        // Se encola ANTES de $next(): `AddQueuedCookiesToResponse` adjunta las cookies
        // en su fase de salida, y como este middleware va prepend, su fase de salida
        // corre DESPUÉS. Encolarla al final significaba que nunca se adjuntaba.
        //
        // Solo se escribe cuando llegó por URL: si no, se reescribiría en cada
        // petición y pisaría el cambio que el usuario haga con el toggle.
        if ($delParametro !== null) {
            Cookie::queue(
                self::COOKIE,
                $delParametro,
                60 * 24 * self::DIAS,
                '/', null, $request->isSecure(),
                false,      // httpOnly = false: el JS del toggle también la escribe
                false,
                'Lax'
            );
        }

        return $next($request);
    }
}
