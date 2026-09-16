<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Refresca la copia de respaldo de los grupos del Club (config/equipos.php →
| 'respaldo') desde la API. Sin correos ni nombres: solo lo que la asignación
| necesita. Reescribe SOLO el bloque `respaldo`.
*/
Artisan::command('equipos:respaldo', function () {
    $url = (string) config('equipos.api_url');
    $r = \Illuminate\Support\Facades\Http::timeout(15)->acceptJson()->get($url);
    $datos = $r->json('data');
    if (! $r->successful() || ! is_array($datos) || $datos === []) {
        $this->error("La API no respondió ({$r->status()}).");
        return 1;
    }

    $campos = ['codigo', 'nombre', 'programa', 'genero', 'anio_min', 'anio_max', 'edad_min', 'edad_max',
        'sede', 'cancha', 'coach_id', 'coach_sec_id', 'capacidad_max', 'matriculados'];
    $php = fn ($v) => $v === null ? 'null' : (is_int($v) || is_float($v) ? (string) $v : var_export((string) $v, true));

    $filas = [];
    foreach ($datos as $g) {
        if (empty($g['activo'])) {
            continue;
        }
        $pares = implode(', ', array_map(fn ($k) => "'{$k}' => " . $php($g[$k] ?? null), $campos));
        $ses = implode(', ', array_map(fn ($s) => '[' . implode(', ', array_map(
            fn ($k) => "'{$k}' => " . $php($s[$k] ?? null), ['dia_semana', 'hora_inicio', 'hora_fin', 'sede', 'cancha']
        )) . ']', $g['sesiones'] ?? []));
        $filas[] = "        [{$pares},\n            'sesiones' => [{$ses}]],";
    }

    $archivo = config_path('equipos.php');
    $contenido = file_get_contents($archivo);
    $cuerpo = implode("\n", $filas);
    $nuevo = preg_replace_callback(
        "/('respaldo' => \\[\\r?\\n).*?(\\r?\\n    \\],\\r?\\n\\];)/s",
        fn ($m) => $m[1] . $cuerpo . $m[2],
        $contenido,
        1,
        $n
    );
    if ($n !== 1) {
        $this->error('No encontré el bloque respaldo en config/equipos.php.');
        return 1;
    }
    $nuevo = preg_replace('/copia del \d{4}-\d{2}-\d{2}/', 'copia del ' . now()->toDateString(), $nuevo);
    file_put_contents($archivo, $nuevo);
    $this->info(count($filas) . ' grupos guardados en config/equipos.php. Si usas config:cache, vuelve a correrlo.');
})->purpose('Guarda una copia de los grupos del Club para cuando la API no responda');
