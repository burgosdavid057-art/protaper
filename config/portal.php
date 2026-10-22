<?php

/*
|--------------------------------------------------------------------------
| Marca y módulos de la instancia
|--------------------------------------------------------------------------
| El mismo código sirve a varios clientes, cada uno en su propia instancia
| (carpeta, URL y base de datos aparte). Todo lo que identifica al cliente
| sale de aquí vía .env, así ninguna vista lleva una marca escrita a mano.
|
| Los valores por defecto son los del Club Promesas (la primera instancia):
| ProTaper se lanza desde el maestro de aplicativos del CRM
| (clubpromesas.com/club/portal.html) y sigue el sistema vivo del portal
| (sep-2026): tokens --pp-*, oscuro con `html.pp-dark`, chrome gris con borde
| del color de acento, Outfit + Inter, radios 3/5/8.
*/

$lista = static fn (string $valor): array => array_values(array_filter(array_map('trim', explode(',', $valor))));

return [
    /*
    | Marca de la cabecera. Con logo «escudo» se pinta el escudo + este texto
    | como wordmark ("Promesas." con el punto en el color de acento). Con logo
    | «horizontal» el nombre ya va dentro de la imagen y no se repite.
    */
    'marca'        => env('PORTAL_MARCA', 'Promesas'),
    'modulo'       => env('PORTAL_MODULO', 'Evaluación de Talento'),
    'modulo_corto' => env('PORTAL_MODULO_CORTO', 'Talento'),

    /*
    | Nombre legal de la institución cliente: textos al candidato y `alt` de
    | los logos.
    */
    'institucion' => env('PORTAL_INSTITUCION', 'Club Promesas Antioquia'),

    /*
    | Imágenes, relativas a /public. Vacío = no se pinta.
    |  · logo:        cabecera (escudo cuadrado u horizontal, según logo_tipo).
    |  · logo_grande: pantalla de inicio de sesión.
    |  · favicon:     pestaña del navegador e ícono en el celular.
    |  · credito:     pie "By …" del equipo que construye la plataforma.
    */
    'logo_tipo'   => env('PORTAL_LOGO_TIPO', 'escudo'),   // escudo | horizontal
    'logo'        => env('PORTAL_LOGO', 'img/promesas/escudo-64.png'),
    'logo_grande' => env('PORTAL_LOGO_GRANDE', 'img/promesas/escudo-160.png'),
    'favicon'     => env('PORTAL_FAVICON', 'img/promesas/escudo-64.png'),
    'credito'     => env('PORTAL_CREDITO', 'img/promesas/cape.png'),

    /*
    | Color de acento. Tres versiones, porque un solo tono no da contraste en
    | todos los usos (se miden contra WCAG AA, 4.5:1):
    |  · acento:        marca sin texto encima (bordes, barras, punto del logo).
    |  · solido:        fondo de botones con texto blanco.
    |  · texto:         acento usado como texto sobre fondo claro.
    |  · texto_oscuro:  acento usado como texto en el tema oscuro.
    */
    'acento' => [
        'base'         => env('PORTAL_ACENTO', '#ef4444'),
        'solido'       => env('PORTAL_ACENTO_SOLIDO', '#d53d3d'),
        'texto'        => env('PORTAL_ACENTO_TEXTO', '#d53d3d'),
        'texto_oscuro' => env('PORTAL_ACENTO_TEXTO_OSCURO', '#ef4444'),
    ],

    /*
    | Módulos activos en esta instancia (separados por coma):
    |  · evaluacion:  procesos con pruebas psicométricas, cuestionarios,
    |                 evaluados, compatibilidad e informes.
    |  · equipos:     tablero de grupos del Club.
    |  · hojas_vida:  selección de hojas de vida por convocatoria/agencia.
    | Una ruta de un módulo apagado responde 404.
    */
    'modulos' => $lista((string) env('PORTAL_MODULOS', 'evaluacion,equipos')),

    /*
    | Responsable del tratamiento de datos (Ley 1581) que ve quien se registra.
    | Es quien recibe los datos: el cliente, no el proveedor.
    */
    'responsable_datos' => env('PORTAL_RESPONSABLE_DATOS', 'Club Deportivo Promesas de Antioquia'),

    /*
    | Vuelta al portal. Vacío = no se pinta el enlace y la app funciona como
    | app independiente (hoy vive en davidburgos.dev/rrhhpromesas).
    */
    'url' => env('PORTAL_URL', 'https://clubpromesas.com/club/portal.html'),

    /*
    | Tema cuando no hay preferencia guardada: 'system' | 'light' | 'dark'.
    | 'system' = lo decide el navegador (`prefers-color-scheme`), que es como
    | se comporta el portal desde sep-2026. Forzar 'light' lo desalinearía.
    */
    'tema_defecto' => env('PORTAL_TEMA', 'system'),

    /*
    | Entrada desde el CRM del Club (SISPRO, clubpromesas.com/club/direccion.html).
    | Cuando la app vive en el mismo dominio, el CRM la abre dentro de su sección
    | «Evaluación de Talento» y la persona entra con la sesión que ya tiene allá:
    | el token de esa sesión se valida contra el club-api (`cp-quien-soy`), que
    | dice de quién es y qué módulos tiene. No se le cree nada al navegador.
    |  · crm_api:    URL del club-api. Vacío = sin entrada desde el CRM (instancias
    |                de otros clientes, o la copia de davidburgos.dev).
    |  · crm_modulo: la llave del permiso en el Panel de Usuarios del CRM.
    |  · solo_crm:   el equipo SOLO entra desde el CRM; el login con contraseña
    |                queda para los candidatos (David, 22-oct: «quitémosle ese login»).
    |  · crm_revalidar_min: cada cuánto se vuelve a preguntar al club-api si la
    |                sesión del CRM sigue viva y con el permiso.
    */
    'crm_api'           => rtrim((string) env('PORTAL_CRM_API', ''), '/'),
    'crm_modulo'        => env('PORTAL_CRM_MODULO', 'talento'),
    'solo_crm'          => (bool) env('PORTAL_SOLO_CRM', false),
    'crm_revalidar_min' => (int) env('PORTAL_CRM_REVALIDAR_MIN', 10),
];
