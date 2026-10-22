<?php

/*
 * Entrada de Evaluación de Talento en el hosting del Club (Banahosting, cPanel).
 *
 * El docroot (clubpromesas.com/club/talento) solo tiene lo público. La aplicación
 * —código, .env, base de datos, hojas de vida subidas— vive FUERA, en
 * ~/talento-app, igual que los datos del Mathatlon y del Portal de Entrenadores
 * (~/mathatlon-data, ~/portal-coaches-data). Ver despliegue/club/LEEME.md.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// ~/clubpromesas.com/club/talento → ~ → ~/talento-app
$app_dir = dirname(__DIR__, 3) . '/talento-app';

if (file_exists($maintenance = $app_dir . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $app_dir . '/vendor/autoload.php';

/** @var Application $app */
$app = require_once $app_dir . '/bootstrap/app.php';

// Lo público (build/, img/) está aquí, no en ~/talento-app/public.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
