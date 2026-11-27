<?php

namespace App\Services;

use App\Models\CognitivoPregunta;
use App\Models\CognitivoRespuesta;
use App\Models\Cuestionario;
use App\Models\DiscBloque;
use App\Models\DiscPalabra;
use App\Models\DiscRespuesta;
use App\Models\InviteLink;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cuestionarios en archivo y por versiones (Administración, 25-nov).
 *
 * - Exportar e importar en CSV separado por «;» y en UTF-8 con BOM: Excel en
 *   español lo abre directo y lo guarda igual («CSV UTF-8»).
 * - Un cuestionario que ya tiene respuestas no se edita: se crea una versión
 *   nueva. Cada sesión guarda con qué versión se evaluó, así los resultados
 *   anteriores siguen siendo comparables entre sí.
 */
class CuestionarioArchivo
{
    public const COLUMNAS = [
        'cognitivo'   => ['orden', 'enunciado', 'opcion_a', 'opcion_b', 'opcion_c', 'opcion_d', 'correcta', 'categoria'],
        'disc'        => ['bloque', 'palabra', 'eje'],
        'situacional' => ['situacion', 'enunciado', 'letra', 'opcion', 'lectura', 'color', 'rol_sugerido'],
    ];

    // ── Versiones ─────────────────────────────────────────────────────────────

    /** ¿Algún candidato ya respondió este cuestionario? Entonces no se edita: se versiona. */
    public static function tieneRespuestas(Cuestionario $c): bool
    {
        return match ($c->tipo) {
            'cognitivo'   => CognitivoRespuesta::whereIn('cognitivo_pregunta_id', $c->preguntasCognitivo()->select('id'))->exists(),
            'disc'        => DiscRespuesta::whereIn('disc_bloque_id', $c->bloquesDisc()->select('id'))->exists(),
            'situacional' => SituacionalRespuesta::whereIn('situacional_situacion_id', $c->situaciones()->select('id'))->exists(),
            default       => false,
        };
    }

    /** Nombre sin el sufijo de versión («Club · Marketing · v2» → «Club · Marketing»). */
    public static function nombreBase(string $nombre): string
    {
        return trim(preg_replace('/\s*·\s*v\d+$/u', '', $nombre));
    }

    /**
     * Copia el cuestionario como versión nueva. Con $usarEnProcesos, los procesos
     * que usaban la anterior pasan a esta (los candidatos que ya empezaron siguen
     * con la suya: su sesión la guarda).
     */
    public function nuevaVersion(Cuestionario $c, bool $usarEnProcesos = false, ?array $filas = null): Cuestionario
    {
        return DB::transaction(function () use ($c, $usarEnProcesos, $filas) {
            $raiz = $c->version_de_id ?? $c->id;
            $numero = (int) Cuestionario::where('id', $raiz)->orWhere('version_de_id', $raiz)->max('version') + 1;

            $nueva = Cuestionario::create([
                'nombre'        => self::nombreBase($c->nombre) . " · v{$numero}",
                'tipo'          => $c->tipo,
                'activo'        => true,
                'version'       => $numero,
                'version_de_id' => $raiz,
            ]);
            $this->llenar($nueva, $filas ?? $this->filas($c));

            if ($usarEnProcesos) {
                $campo = "cuestionario_{$c->tipo}_id";
                InviteLink::where($campo, $c->id)->update([$campo => $nueva->id]);
            }

            return $nueva;
        });
    }

    // ── Exportar ──────────────────────────────────────────────────────────────

    /** @return list<array<string,string>> una fila por pregunta / palabra / opción */
    public function filas(Cuestionario $c): array
    {
        return match ($c->tipo) {
            'cognitivo' => $c->preguntasCognitivo()->get()->map(fn ($p) => [
                'orden' => $p->orden, 'enunciado' => $p->enunciado,
                'opcion_a' => $p->opcion_a, 'opcion_b' => $p->opcion_b, 'opcion_c' => $p->opcion_c, 'opcion_d' => $p->opcion_d,
                'correcta' => $p->respuesta_correcta, 'categoria' => $p->categoria,
            ])->all(),
            'disc' => $c->bloquesDisc()->with('palabras')->get()->flatMap(fn ($b) => $b->palabras->sortBy('orden')->map(fn ($w) => [
                'bloque' => $b->orden, 'palabra' => $w->palabra, 'eje' => $w->eje,
            ]))->values()->all(),
            'situacional' => $c->situaciones()->with('opciones')->get()->flatMap(fn ($s) => $s->opciones->map(fn ($o) => [
                'situacion' => $s->orden, 'enunciado' => $s->enunciado, 'letra' => $o->letra, 'opcion' => $o->texto,
                'lectura' => $o->rasgo_personalidad, 'color' => $o->color, 'rol_sugerido' => $o->rol_sugerido,
            ]))->values()->all(),
            default => [],
        };
    }

    public function csv(Cuestionario $c): string
    {
        $columnas = self::COLUMNAS[$c->tipo];
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, $columnas, ';');
        foreach ($this->filas($c) as $fila) {
            fputcsv($f, array_map(fn ($col) => (string) ($fila[$col] ?? ''), $columnas), ';');
        }
        rewind($f);

        return stream_get_contents($f);
    }

    // ── Importar ──────────────────────────────────────────────────────────────

    /**
     * Lee y valida un CSV. Devuelve [filas, errores]; si hay errores no se crea nada.
     *
     * @return array{0: list<array<string,string>>, 1: list<string>}
     */
    public function leer(string $contenido, string $tipo): array
    {
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');   // Excel «CSV (delimitado por comas)»
        }
        $lineas = preg_split('/\r\n|\r|\n/', trim($contenido));
        if (count($lineas) < 2) {
            return [[], ['El archivo está vacío o solo tiene encabezados.']];
        }
        $sep = substr_count($lineas[0], ';') >= substr_count($lineas[0], ',') ? ';' : ',';
        $cab = array_map(fn ($h) => Str::snake(Str::ascii(trim((string) $h))), str_getcsv($lineas[0], $sep));
        $faltan = array_diff(self::COLUMNAS[$tipo], $cab, ['color', 'rol_sugerido', 'categoria']);
        if ($faltan) {
            return [[], ['Faltan columnas: ' . implode(', ', $faltan) . '. Exporta un cuestionario de este tipo para ver el formato.']];
        }

        $filas = [];
        foreach (array_slice($lineas, 1) as $i => $linea) {
            if (trim($linea) === '' || trim($linea, " ;,\t") === '') {
                continue;
            }
            $valores = str_getcsv($linea, $sep);
            $fila = [];
            foreach ($cab as $j => $col) {
                $fila[$col] = trim((string) ($valores[$j] ?? ''));
            }
            $fila['_linea'] = $i + 2;
            $filas[] = $fila;
        }

        return [$filas, $this->validar($filas, $tipo)];
    }

    /** @return list<string> */
    private function validar(array $filas, string $tipo): array
    {
        $errores = [];
        if ($filas === []) {
            return ['El archivo no trae filas.'];
        }

        if ($tipo === 'cognitivo') {
            foreach ($filas as $f) {
                $l = "Línea {$f['_linea']}";
                if ($f['enunciado'] === '') $errores[] = "{$l}: falta el enunciado.";
                $ops = [$f['opcion_a'], $f['opcion_b'], $f['opcion_c'], $f['opcion_d']];
                if (in_array('', $ops, true)) $errores[] = "{$l}: faltan opciones (A, B, C y D).";
                elseif (count(array_unique(array_map('mb_strtolower', $ops))) < 4) $errores[] = "{$l}: hay opciones repetidas.";
                if (! in_array(strtoupper($f['correcta']), ['A', 'B', 'C', 'D'], true)) $errores[] = "{$l}: «correcta» debe ser A, B, C o D.";
            }
        }

        if ($tipo === 'disc') {
            foreach (collect($filas)->groupBy('bloque') as $bloque => $palabras) {
                $ejes = $palabras->pluck('eje')->map(fn ($e) => strtoupper($e))->sort()->values()->all();
                if ($ejes !== ['C', 'D', 'I', 'S']) {
                    $errores[] = "Bloque {$bloque}: necesita 4 palabras, una por cada eje D, I, S y C (trae: " . implode(', ', $ejes) . ').';
                }
                foreach ($palabras as $p) {
                    if ($p['palabra'] === '') $errores[] = "Línea {$p['_linea']}: falta la palabra.";
                }
            }
        }

        if ($tipo === 'situacional') {
            foreach (collect($filas)->groupBy('situacion') as $sit => $opciones) {
                if ($opciones->first(fn ($o) => $o['enunciado'] !== '') === null) $errores[] = "Situación {$sit}: falta el enunciado.";
                if ($opciones->count() < 2) $errores[] = "Situación {$sit}: necesita al menos 2 opciones.";
                $letras = $opciones->pluck('letra')->map(fn ($x) => strtoupper($x));
                if ($letras->duplicates()->isNotEmpty() || $letras->contains(fn ($x) => ! preg_match('/^[A-F]$/', $x))) {
                    $errores[] = "Situación {$sit}: las letras deben ser A, B, C… sin repetirse.";
                }
                foreach ($opciones as $o) {
                    if ($o['opcion'] === '' || $o['lectura'] === '') $errores[] = "Línea {$o['_linea']}: falta la opción o su lectura.";
                }
            }
        }

        return array_values(array_unique($errores));
    }

    /** Crea un cuestionario nuevo con las filas ya validadas. */
    public function crear(string $nombre, string $tipo, array $filas): Cuestionario
    {
        return DB::transaction(function () use ($nombre, $tipo, $filas) {
            $c = Cuestionario::create(['nombre' => $nombre, 'tipo' => $tipo, 'activo' => true, 'version' => 1]);
            $this->llenar($c, $filas);

            return $c;
        });
    }

    private function llenar(Cuestionario $c, array $filas): void
    {
        if ($c->tipo === 'cognitivo') {
            foreach (array_values($filas) as $i => $f) {
                CognitivoPregunta::create([
                    'cuestionario_id' => $c->id, 'orden' => (int) ($f['orden'] ?? 0) ?: $i + 1, 'enunciado' => $f['enunciado'],
                    'opcion_a' => $f['opcion_a'], 'opcion_b' => $f['opcion_b'], 'opcion_c' => $f['opcion_c'], 'opcion_d' => $f['opcion_d'],
                    'respuesta_correcta' => strtoupper($f['correcta']), 'categoria' => ($f['categoria'] ?? '') ?: null,
                ]);
            }
        }

        if ($c->tipo === 'disc') {
            foreach (collect($filas)->groupBy('bloque')->values() as $i => $palabras) {
                $bloque = DiscBloque::create(['cuestionario_id' => $c->id, 'orden' => $i + 1]);
                foreach ($palabras->values() as $j => $p) {
                    DiscPalabra::create(['disc_bloque_id' => $bloque->id, 'palabra' => $p['palabra'], 'eje' => strtoupper($p['eje']), 'orden' => $j + 1]);
                }
            }
        }

        if ($c->tipo === 'situacional') {
            foreach (collect($filas)->groupBy('situacion')->values() as $i => $opciones) {
                $sit = SituacionalSituacion::create([
                    'cuestionario_id' => $c->id, 'orden' => $i + 1,
                    'enunciado' => $opciones->first(fn ($o) => ($o['enunciado'] ?? '') !== '')['enunciado'],
                ]);
                foreach ($opciones as $o) {
                    SituacionalOpcion::create([
                        'situacional_situacion_id' => $sit->id, 'letra' => strtoupper($o['letra']), 'texto' => $o['opcion'],
                        'rasgo_personalidad' => $o['lectura'], 'color' => ($o['color'] ?? '') ?: null, 'rol_sugerido' => ($o['rol_sugerido'] ?? '') ?: null,
                    ]);
                }
            }
        }
    }
}
