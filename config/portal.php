<?php

/*
|--------------------------------------------------------------------------
| Integración con el Portal Promesas
|--------------------------------------------------------------------------
| ProTaper se lanza desde el maestro de aplicativos del CRM
| (clubpromesas.com/club/portal.html), igual que el resto de los módulos, y
| sigue el sistema vivo del portal (sep-2026): tokens --pp-*, oscuro con
| `html.pp-dark`, chrome gris con borde rojo, Outfit + Inter, radios 3/5/8 y
| wordmark de texto del Club en vez de logo propio.
*/

return [
    /*
    | Marca de la cabecera. Se desarrolla PARA el Club Promesas, así que la
    | cabecera lleva su wordmark, no el de ProTaper.
    */
    'marca'        => env('PORTAL_MARCA', 'Promesas'),
    'modulo'       => env('PORTAL_MODULO', 'Evaluación de Talento'),
    'modulo_corto' => env('PORTAL_MODULO_CORTO', 'Talento'),

    /*
    | Responsable del tratamiento de datos (Ley 1581) que ve el candidato al
    | registrarse. Es quien recibe los datos: el Club, no el proveedor.
    */
    'responsable_datos' => env('PORTAL_RESPONSABLE_DATOS', 'Club Deportivo Promesas de Antioquia'),

    /*
    | Vuelta al portal. Vacío = no se pinta el enlace y ProTaper funciona como
    | app independiente (que es como está hoy en davidburgos.dev/protaper).
    */
    'url' => env('PORTAL_URL', 'https://clubpromesas.com/club/portal.html'),

    /*
    | Tema cuando no hay preferencia guardada: 'system' | 'light' | 'dark'.
    | 'system' = lo decide el navegador (`prefers-color-scheme`), que es como
    | se comporta el portal desde sep-2026. Forzar 'light' lo desalinearía.
    */
    'tema_defecto' => env('PORTAL_TEMA', 'system'),
];
