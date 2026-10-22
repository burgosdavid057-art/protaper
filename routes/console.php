<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Analiza las hojas de vida en cola (módulo hojas_vida). Sirve por consola o
| como tarea programada de Plesk cada pocos minutos, para que la cola avance
| aunque nadie tenga abierta la convocatoria. Respeta las esperas de Groq.
|
|   php artisan hv:procesar              (todas las convocatorias)
|   php artisan hv:procesar 3 --max=10   (solo la 3, hasta 10 hojas)
*/
Artisan::command('hv:procesar {convocatoria? : id de la convocatoria} {--max=50 : máximo de hojas de vida por corrida}', function () {
    $procesador = app(\App\Services\HojasVida\ProcesadorHojasVida::class);
    $id = $this->argument('convocatoria');
    $convocatorias = \App\Models\Convocatoria::query()
        ->when($id, fn ($q) => $q->whereKey($id))
        ->whereHas('hojasVida', fn ($q) => $q->whereIn('estado', ['pendiente', 'procesando']))
        ->get();

    $max = max(1, (int) $this->option('max'));
    $hechas = 0;
    foreach ($convocatorias as $c) {
        $esperasSeguidas = 0;
        while ($hechas < $max) {
            $r = $procesador->siguiente($c, 60);
            if (! $r['hoja']) {
                break;
            }
            if ($r['esperar'] !== null) {
                if (++$esperasSeguidas > 10) {
                    $this->warn('Groq sigue sin cupo; se deja para la próxima corrida.');
                    break 2;
                }
                $this->line("  Groq pidió esperar {$r['esperar']} s…");
                \Illuminate\Support\Sleep::for((int) ceil($r['esperar'] * 1000))->milliseconds();
                continue;
            }
            $esperasSeguidas = 0;
            $hechas++;
            $h = $r['hoja'];
            $this->line("  [{$c->agencia}] {$h->nombreVisible()}: {$h->estado}" . ($h->puntaje_total !== null ? " ({$h->puntaje_total}/100)" : '') . ($h->error ? " — {$h->error}" : ''));
        }
    }
    $this->info("{$hechas} hojas de vida procesadas.");
})->purpose('Analiza las hojas de vida que están en cola');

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
