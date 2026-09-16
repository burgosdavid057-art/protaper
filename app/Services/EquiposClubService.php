<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Los grupos (equipos) reales del Club Promesas y el ENCAJE de un candidato
 * con cada uno.
 *
 * Fuente: `cp-grupos` del club-api (público, solo lectura), en caché. Si no
 * responde, `config('equipos.respaldo')`.
 *
 * El encaje es determinístico (sin IA) y la IA lo usa como punto de partida:
 *
 *   total = 45 % etapa + 25 % horario + 10 % sede + 5 % rama + 15 % necesidad
 *
 *  - etapa:     qué tan bien sirve el candidato para Minibaloncesto, Formación
 *               o Competencia (mapa deportivo + prueba de conocimiento + DISC).
 *  - horario:   % de sesiones del grupo que caen en los días y franjas que
 *               declaró. Sin datos → 50 (no se sabe).
 *  - sede/rama: lo que declaró que prefiere. Sin datos → 70.
 *  - necesidad: cuánto le hace falta un entrenador al grupo (entrenador actual
 *               sobrecargado, grupo grande sin asistente, cupo casi lleno…).
 *
 * Una alerta de protección de menores topa el encaje de etapa en 30: ningún
 * grupo sale recomendado.
 */
class EquiposClubService
{
    public const ETAPAS = ['Minibaloncesto', 'Formación', 'Competencia'];

    public const DIAS = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

    public const FRANJAS = ['manana' => 'Mañana', 'tarde' => 'Tarde', 'noche' => 'Noche'];

    public const RAMAS = ['Masculino', 'Femenino', 'Mixto'];

    private const CACHE = 'club_grupos_v1';

    /**
     * Los grupos activos, normalizados.
     *
     * @return array<int, array<string, mixed>>
     */
    public function grupos(bool $refrescar = false): array
    {
        if ($refrescar) {
            Cache::forget(self::CACHE);
        }

        $crudos = Cache::remember(self::CACHE, now()->addMinutes((int) config('equipos.cache_min', 360)), function () {
            $vivos = $this->desdeApi();
            return $vivos ?? ['fuente' => 'respaldo', 'datos' => config('equipos.respaldo', [])];
        });

        $grupos = collect($crudos['datos'])
            ->filter(fn ($g) => ($g['activo'] ?? 1) && ! empty($g['codigo']))
            ->map(fn ($g) => $this->normalizar($g, $crudos['fuente']))
            ->values()
            ->all();

        return $this->conNecesidad($grupos);
    }

    public function fuente(): string
    {
        return $this->grupos()[0]['fuente'] ?? 'respaldo';
    }

    /** @return array{fuente:string, datos:array}|null */
    private function desdeApi(): ?array
    {
        $url = (string) config('equipos.api_url');
        if ($url === '') {
            return null;
        }

        try {
            $r = Http::timeout(8)->acceptJson()->get($url);
            $datos = $r->json('data');
            if ($r->successful() && is_array($datos) && $datos !== []) {
                // Solo lo que se usa: nada de correos.
                $limpios = array_map(fn ($g) => array_intersect_key($g, array_flip([
                    'codigo', 'nombre', 'programa', 'genero', 'anio_min', 'anio_max', 'edad_min', 'edad_max',
                    'sede', 'cancha', 'coach_id', 'coach_sec_id', 'coach_nombre', 'coach_sec_nombre',
                    'capacidad_max', 'matriculados', 'activo', 'sesiones',
                ])), $datos);

                return ['fuente' => 'api', 'datos' => $limpios];
            }
        } catch (\Throwable $e) {
            Log::warning('EquiposClubService: cp-grupos no respondió — ' . $e->getMessage());
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function normalizar(array $g, string $fuente): array
    {
        $sesiones = collect($g['sesiones'] ?? [])->map(fn ($s) => [
            'dia'    => (int) $s['dia_semana'],
            'inicio' => substr((string) $s['hora_inicio'], 0, 5),
            'fin'    => substr((string) $s['hora_fin'], 0, 5),
            'franja' => self::franja((string) $s['hora_inicio']),
            'sede'   => self::sede((string) ($s['sede'] ?? $g['sede'] ?? '')),
        ])->values()->all();

        $cupo = max(1, (int) ($g['capacidad_max'] ?? 0));
        $matriculados = (int) ($g['matriculados'] ?? 0);

        return [
            'codigo'          => (string) $g['codigo'],
            'nombre'          => (string) $g['nombre'],
            'etapa'           => self::etapa((string) ($g['programa'] ?? '')),
            'rama'            => (string) ($g['genero'] ?? 'Mixto'),
            'anios'           => ($g['anio_min'] ?? null) === ($g['anio_max'] ?? null)
                                    ? (string) $g['anio_min']
                                    : ($g['anio_min'] ?? '?') . '–' . ($g['anio_max'] ?? '?'),
            'edades'          => ($g['edad_min'] ?? null) === ($g['edad_max'] ?? null)
                                    ? ($g['edad_min'] ?? '?') . ' años'
                                    : ($g['edad_min'] ?? '?') . '–' . ($g['edad_max'] ?? '?') . ' años',
            'sede'            => self::sede((string) ($g['sede'] ?? '')),
            'cancha'          => (string) ($g['cancha'] ?? ''),
            'sesiones'        => $sesiones,
            'horario'         => self::horarioTexto($sesiones),
            'coach_id'        => $g['coach_id'] ?? null,
            'coach_nombre'    => $g['coach_nombre'] ?? null,
            'tiene_asistente' => ! empty($g['coach_sec_id']) || ! empty($g['coach_sec_nombre']),
            'cupo'            => $cupo,
            'matriculados'    => $matriculados,
            'ocupacion'       => (int) round($matriculados / $cupo * 100),
            'fuente'          => $fuente,
        ];
    }

    /**
     * Necesidad de entrenador (0-100) y sus motivos, grupo por grupo.
     *
     * @param array<int, array<string, mixed>> $grupos
     * @return array<int, array<string, mixed>>
     */
    private function conNecesidad(array $grupos): array
    {
        $cargas = collect($grupos)->whereNotNull('coach_id')->countBy('coach_id');
        $maxima = (int) config('equipos.carga_maxima', 3);

        return array_map(function ($g) use ($cargas, $maxima) {
            $puntos = 0;
            $motivos = [];
            $carga = $g['coach_id'] !== null ? (int) ($cargas[$g['coach_id']] ?? 1) : 0;

            if ($g['coach_id'] === null) {
                $puntos += 60;
                $motivos[] = 'No tiene entrenador asignado';
            } elseif ($carga > $maxima) {
                $puntos += min(45, 15 + 5 * ($carga - $maxima));
                $motivos[] = "Su entrenador lleva {$carga} grupos";
            }
            if (! $g['tiene_asistente'] && $g['matriculados'] >= 15) {
                $puntos += 20;
                $motivos[] = "{$g['matriculados']} deportistas y sin asistente";
            }
            if ($g['ocupacion'] >= 80) {
                $puntos += 15;
                $motivos[] = "Cupo al {$g['ocupacion']} %";
            }
            if ($g['matriculados'] === 0) {
                $puntos += 10;
                $motivos[] = 'Grupo en arranque (sin inscritos todavía)';
            }
            if ($g['etapa'] === 'Competencia') {
                $puntos += 5;
            }

            $g['carga_coach'] = $carga;
            $g['necesidad'] = min(100, $puntos);
            $g['necesidad_motivos'] = $motivos;

            return $g;
        }, $grupos);
    }

    /**
     * Encaje del candidato con cada ETAPA (0-100).
     *
     * @param array<string,int> $mapa     mapa deportivo (MapaTalentoService::COLORES_DEPORTIVO)
     * @param array{D:int,I:int,S:int,C:int} $disc
     * @param string[] $etapasExperiencia  etapas que declaró haber entrenado
     * @return array<string, array{puntaje:int, motivos:string[]}>
     */
    public function encajePorEtapa(array $mapa, ?float $cognitivo, array $disc, array $etapasExperiencia = []): array
    {
        $m = fn (string $k) => (int) ($mapa[$k] ?? 0);
        $cog = fn (int $umbral) => $cognitivo === null ? 50 : min(100, $cognitivo / $umbral * 100);

        $total = max(1, array_sum($disc));
        $eje = fn (string $e) => (int) round(($disc[$e] ?? 0) / $total * 100);
        // Qué tan cerca está el DISC del ideal de cada etapa (ver PerfilCargoService).
        $discFit = [
            'Minibaloncesto' => min(100, ($eje('S') + $eje('I')) * 1.4),
            'Formación'      => min(100, ($eje('S') + $eje('I') + 0.5 * $eje('D')) * 1.2),
            'Competencia'    => min(100, ($eje('D') + 0.7 * $eje('C')) * 1.6),
        ];

        $base = [
            'Minibaloncesto' => 0.30 * $m('Pedagogia_Formacion') + 0.20 * $m('Comunicacion_Motiv') + 0.10 * $m('Autocontrol_Emocional')
                              + 0.10 * $m('Relacion_Familias') + 0.10 * $m('Proteccion_Etica') + 0.10 * $cog(50) + 0.10 * $discFit['Minibaloncesto'],
            'Formación'      => 0.20 * $m('Pedagogia_Formacion') + 0.15 * $m('Liderazgo_Grupo') + 0.15 * $m('Planificacion_Metodo')
                              + 0.10 * $m('Autocontrol_Emocional') + 0.10 * $m('Tactica_Juego') + 0.10 * $m('Proteccion_Etica')
                              + 0.10 * $cog(55) + 0.10 * $discFit['Formación'],
            'Competencia'    => 0.25 * $m('Tactica_Juego') + 0.15 * $m('Liderazgo_Grupo') + 0.15 * $m('Planificacion_Metodo')
                              + 0.10 * $m('Autocontrol_Emocional') + 0.05 * $m('Proteccion_Etica') + 0.20 * $cog(65) + 0.10 * $discFit['Competencia'],
        ];

        $alertaProteccion = isset($mapa['Proteccion_Etica']) && $m('Proteccion_Etica') < 40;
        $declaradas = collect($etapasExperiencia)->map(fn ($e) => self::etapa((string) $e))->all();

        $salida = [];
        foreach ($base as $etapa => $valor) {
            $motivos = [];
            if (in_array($etapa, $declaradas, true)) {
                $valor += 10;
                $motivos[] = 'Declara experiencia en esta etapa';
            }
            if ($alertaProteccion) {
                $valor = min($valor, 30);
                $motivos[] = 'Alerta de protección de menores';
            }
            $salida[$etapa] = ['puntaje' => (int) max(0, min(100, round($valor))), 'motivos' => $motivos];
        }

        return $salida;
    }

    /**
     * Grupos ordenados por encaje con el candidato.
     *
     * @param array<string, array{puntaje:int}> $porEtapa  salida de encajePorEtapa()
     * @param array|null $disp  disponibilidad declarada (dias, franjas, sedes, ramas)
     * @return array<int, array<string, mixed>>
     */
    public function ranking(array $porEtapa, ?array $disp, ?array $grupos = null): array
    {
        $grupos ??= $this->grupos();
        $dias    = array_map('intval', (array) ($disp['dias'] ?? []));
        $franjas = (array) ($disp['franjas'] ?? []);
        $sedes   = array_map(fn ($s) => self::sede((string) $s), (array) ($disp['sedes'] ?? []));
        $ramas   = (array) ($disp['ramas'] ?? []);

        $filas = array_map(function ($g) use ($porEtapa, $dias, $franjas, $sedes, $ramas) {
            $motivos = [];
            $etapa = (int) ($porEtapa[$g['etapa']]['puntaje'] ?? 0);

            if ($dias === [] && $franjas === []) {
                $horario = 50;
                $motivos[] = 'Sin disponibilidad declarada';
            } else {
                $calzan = collect($g['sesiones'])->filter(fn ($s) =>
                    ($dias === [] || in_array($s['dia'], $dias, true))
                    && ($franjas === [] || in_array($s['franja'], $franjas, true))
                )->count();
                $horario = (int) round($calzan / max(1, count($g['sesiones'])) * 100);
                $motivos[] = $horario === 100
                    ? 'Su horario calza con todas las sesiones'
                    : ($horario === 0 ? 'No calza con su disponibilidad' : "Calza con el {$horario} % de las sesiones");
            }

            $sede = $sedes === [] ? 70 : (in_array($g['sede'], $sedes, true) ? 100 : 30);
            if ($sedes !== [] && $sede === 30) {
                $motivos[] = "Prefiere otra sede (el grupo entrena en {$g['sede']})";
            }
            $rama = $ramas === [] ? 70 : (in_array($g['rama'], $ramas, true) ? 100 : 40);

            $total = (int) round(0.45 * $etapa + 0.25 * $horario + 0.10 * $sede + 0.05 * $rama + 0.15 * $g['necesidad']);
            // Sin horario compatible no se puede entrenar ese grupo, por bueno que sea el resto.
            if ($horario === 0) {
                $total = min($total, 35);
            }

            return [
                'codigo'     => $g['codigo'],
                'grupo'      => $g['nombre'],
                'etapa'      => $g['etapa'],
                'rama'       => $g['rama'],
                'sede'       => $g['sede'],
                'horario'    => $g['horario'],
                'edades'     => $g['edades'],
                'sesiones'   => $g['sesiones'],
                'encaje'     => max(0, min(100, $total)),
                'detalle'    => ['etapa' => $etapa, 'horario' => $horario, 'sede' => $sede, 'rama' => $rama, 'necesidad' => $g['necesidad']],
                'rol'        => self::rol($etapa, $total, $g),
                'motivos'    => array_values(array_merge($motivos, $g['necesidad_motivos'])),
            ];
        }, $grupos);

        usort($filas, fn ($a, $b) => $b['encaje'] <=> $a['encaje']);

        return $filas;
    }

    /** ¿Dos grupos tienen sesiones el mismo día con horas que se pisan? */
    public static function seCruzan(array $a, array $b): bool
    {
        foreach ($a['sesiones'] ?? [] as $x) {
            foreach ($b['sesiones'] ?? [] as $y) {
                if ($x['dia'] === $y['dia'] && $x['inicio'] < $y['fin'] && $y['inicio'] < $x['fin']) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Rol sugerido para el candidato en ese grupo. */
    public static function rol(int $etapa, int $total, array $grupo): string
    {
        if ($etapa >= 70 && $total >= 60) {
            return $grupo['coach_id'] === null || ($grupo['carga_coach'] ?? 0) > (int) config('equipos.carga_maxima', 3)
                ? 'Entrenador principal'
                : 'Entrenador principal o dupla';
        }
        if ($etapa >= 50 && $total >= 45) {
            return 'Asistente técnico';
        }

        return 'No asignar por ahora';
    }

    /**
     * Arquetipo del entrenador según sus dos competencias más altas.
     *
     * @param array<string,int> $mapa
     * @return array{nombre:string, lema:string, claves:string[]}|null
     */
    public static function arquetipo(array $mapa): ?array
    {
        if (! isset($mapa['Pedagogia_Formacion'])) {
            return null;
        }

        $arquetipos = [
            ['El Formador',        'Enseña jugando y hace que todos aprendan.',                 ['Pedagogia_Formacion', 'Comunicacion_Motiv']],
            ['El Estratega',       'Lee el juego y lo convierte en plan.',                      ['Tactica_Juego', 'Planificacion_Metodo']],
            ['El Líder sereno',    'Manda con calma cuando el partido quema.',                  ['Liderazgo_Grupo', 'Autocontrol_Emocional']],
            ['El Puente',          'Une al equipo con las familias y el club.',                 ['Comunicacion_Motiv', 'Relacion_Familias']],
            ['El Guardián',        'Cuida al deportista antes que al marcador.',                ['Proteccion_Etica', 'Pedagogia_Formacion']],
            ['El Competidor',      'Prepara al grupo para ganar sin atajos.',                   ['Tactica_Juego', 'Liderazgo_Grupo']],
            ['El Organizador',     'Todo con método, registro y seguimiento.',                  ['Planificacion_Metodo', 'Proteccion_Etica']],
            ['El Motivador',       'Contagia energía y sostiene al grupo en las malas.',        ['Comunicacion_Motiv', 'Liderazgo_Grupo']],
        ];

        $mejor = null;
        foreach ($arquetipos as [$nombre, $lema, $claves]) {
            $valor = ($mapa[$claves[0]] ?? 0) + ($mapa[$claves[1]] ?? 0);
            if ($mejor === null || $valor > $mejor['valor']) {
                $mejor = ['nombre' => $nombre, 'lema' => $lema, 'claves' => $claves, 'valor' => $valor];
            }
        }

        // Si ni sus dos mejores competencias pasan de 55 en promedio, todavía no hay un estilo claro.
        if ($mejor['valor'] / 2 < 55) {
            return ['nombre' => 'Perfil en construcción', 'lema' => 'Todavía no muestra un estilo dominante.', 'claves' => $mejor['claves']];
        }
        unset($mejor['valor']);

        return $mejor;
    }

    public static function etapa(string $programa): string
    {
        $p = Str::lower(Str::ascii($programa));

        return match (true) {
            str_contains($p, 'mini') => 'Minibaloncesto',
            str_contains($p, 'form') => 'Formación',
            str_contains($p, 'comp') => 'Competencia',
            default                  => 'Formación',
        };
    }

    /** La API escribe "María Luisa" y "Maria Luisa": se unifica. */
    public static function sede(string $sede): string
    {
        $s = Str::lower(Str::ascii(trim($sede)));

        return match (true) {
            str_contains($s, 'maria luisa') => 'María Luisa',
            str_contains($s, 'belen')       => 'Belén',
            default                         => trim($sede),
        };
    }

    public static function franja(string $hora): string
    {
        $h = (int) substr($hora, 0, 2);

        return $h < 12 ? 'manana' : ($h < 18 ? 'tarde' : 'noche');
    }

    /** "Lun y Mié 16:00–17:30" o, si cambian las horas, cada sesión. */
    public static function horarioTexto(array $sesiones): string
    {
        if ($sesiones === []) {
            return 'Sin horario';
        }
        $horas = collect($sesiones)->map(fn ($s) => "{$s['inicio']}–{$s['fin']}")->unique();
        if ($horas->count() === 1) {
            $dias = collect($sesiones)->map(fn ($s) => self::DIAS[$s['dia']] ?? '?')->unique()->values()->all();
            $ultimo = array_pop($dias);

            return ($dias ? implode(', ', $dias) . ' y ' : '') . $ultimo . ' ' . $horas->first();
        }

        return collect($sesiones)->map(fn ($s) => (self::DIAS[$s['dia']] ?? '?') . " {$s['inicio']}–{$s['fin']}")->join(' · ');
    }
}
