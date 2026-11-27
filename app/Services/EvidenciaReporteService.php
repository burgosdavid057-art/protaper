<?php

namespace App\Services;

use App\Models\CognitivoPregunta;
use App\Models\DiscBloque;
use App\Models\ReportePsicometrico;
use App\Models\SituacionalSituacion;
use Database\Seeders\ClubAreasSeeder;
use Database\Seeders\EntrenadorBaloncestoSeeder;
use Illuminate\Support\Str;

/**
 * La EVIDENCIA de un informe: qué respondió el candidato en cada prueba y
 * cómo se llegó a cada número. Todo sale de la base (nada de IA), para que
 * quien lee el informe pueda verificar las conclusiones de la IA.
 */
class EvidenciaReporteService
{
    public const TEMAS = [
        'reglamento'        => 'Reglamento',
        'tactica'           => 'Táctica',
        'metodologia'       => 'Metodología',
        'razonamiento'      => 'Cálculo y razonamiento',
        'primeros_auxilios' => 'Primeros auxilios',
        'fisiologia'        => 'Fisiología del ejercicio',
        'salud'             => 'Salud del deportista',
        'razonamiento_numerico' => 'Razonamiento numérico',
        'razonamiento_logico'   => 'Razonamiento lógico',
        'razonamiento_verbal'   => 'Razonamiento verbal',
    ];

    /** Temas de las pruebas de conocimiento de las áreas del Club (Club\Bancos). */
    public const TEMAS_CLUB = [
        'contabilidad'      => 'Contabilidad y cartera',
        'ofimatica'         => 'Hojas de cálculo',
        'normativa'         => 'Normativa (datos, consumidor, DIAN)',
        'servicio'          => 'Servicio a familias',
        'redaccion'         => 'Redacción',
        'metricas'          => 'Métricas de pauta',
        'marketing_digital' => 'Marketing digital',
        'contenido'         => 'Contenido y marca',
        'ventas'            => 'Ventas',
        'negociacion'       => 'Negociación',
        'seguridad'         => 'Seguridad de la información',
        'programacion'      => 'Programación',
        'bases_datos'       => 'Bases de datos',
        'infraestructura'   => 'Infraestructura',
        'datos'             => 'Análisis de datos',
        'soporte'           => 'Soporte a usuarios',
    ];

    public const TIEMPO_FASE1 = 360;

    public function construir(ReportePsicometrico $reporte): array
    {
        $sesion = $reporte->sesion()->with([
            'evaluado.inviteLink.cuestionarioSituacional',
            'cognitivoSesion.respuestas',
            'discRespuestas',
            'situacionalRespuestas',
        ])->first();
        $invite = $sesion?->evaluado?->inviteLink;

        $ambito = app(PerfilCargoService::class)->ambito($sesion?->evaluado?->area, $sesion?->evaluado?->cargo);
        $situaciones = $this->situaciones($reporte, $sesion, $invite, $ambito);
        $reglas = MapaTalentoService::reglasDe($ambito);

        return [
            'cognitivo'   => $this->cognitivo($sesion, $invite),
            'disc'        => $this->disc($sesion, $invite),
            'situaciones' => $situaciones,
            'mapa'        => $reglas !== null && $reporte->score_cognitivo !== null
                ? MapaTalentoService::explicar(
                    $reglas,
                    (int) round($reporte->score_cognitivo),
                    ['D' => (int) $reporte->disc_d, 'I' => (int) $reporte->disc_i, 'S' => (int) $reporte->disc_s, 'C' => (int) $reporte->disc_c],
                    collect($situaciones['items'] ?? [])->mapWithKeys(fn ($s) => [$s['orden'] => $s['lectura']])->all(),
                    collect($situaciones['items'] ?? [])->mapWithKeys(fn ($s) => [$s['orden'] => collect($s['opciones'] ?? [])->pluck('lectura')->join(' | ')])->all()
                )
                : null,
        ];
    }

    private function cognitivo($sesion, $invite): ?array
    {
        $cs = $sesion?->cognitivoSesion;
        if (! $cs) {
            return null;
        }

        $cid = $sesion?->cuestionarioId('cognitivo') ?? $invite?->cuestionario_cognitivo_id;
        $preguntas = CognitivoPregunta::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))->orderBy('orden')->get();
        $respuestas = $cs->respuestas->keyBy('cognitivo_pregunta_id');

        $items = $preguntas->map(function ($p) use ($respuestas) {
            $r = $respuestas->get($p->id);
            $dada = $r?->respuesta_dada;

            return [
                'orden'          => $p->orden,
                'tema'           => (self::TEMAS + self::TEMAS_CLUB)[$p->categoria] ?? ucfirst(str_replace('_', ' ', (string) ($p->categoria ?: 'general'))),
                'enunciado'      => $p->enunciado,
                'dada'           => $dada,
                'dada_texto'     => $dada ? $p->{'opcion_' . strtolower($dada)} : null,
                'correcta'       => $p->respuesta_correcta,
                'correcta_texto' => $p->{'opcion_' . strtolower($p->respuesta_correcta)},
                'estado'         => $dada === null ? 'sin_responder' : ($r->es_correcta ? 'bien' : 'mal'),
            ];
        })->values();

        $porTema = $items->groupBy('tema')->map(fn ($g) => [
            'bien'  => $g->where('estado', 'bien')->count(),
            'total' => $g->count(),
            'pct'   => (int) round($g->where('estado', 'bien')->count() / max(1, $g->count()) * 100),
        ])->sortBy('pct')->all();

        $bien = $items->where('estado', 'bien')->count();
        $segundos = (int) $cs->segundos_usados;

        return [
            'score'         => $cs->score,
            'bien'          => $bien,
            'mal'           => $items->where('estado', 'mal')->count(),
            'sin_responder' => $items->where('estado', 'sin_responder')->count(),
            'total'         => $items->count(),
            'segundos'      => $segundos,
            'agotado'       => (bool) $cs->tiempo_agotado,
            // Ritmo: segundos por pregunta respondida. Muy rápido y con errores = adivinó.
            'ritmo'         => $items->count() > 0 && $segundos > 0 ? (int) round($segundos / max(1, $items->count() - $items->where('estado', 'sin_responder')->count())) : null,
            'por_tema'      => $porTema,
            'tema_fuerte'   => collect($porTema)->sortByDesc('pct')->keys()->first(),
            'tema_debil'    => collect($porTema)->keys()->first(),
            'items'         => $items->all(),
        ];
    }

    private function disc($sesion, $invite): ?array
    {
        $respuestas = $sesion?->discRespuestas ?? collect();
        if ($respuestas->isEmpty()) {
            return null;
        }

        $cid = $sesion?->cuestionarioId('disc') ?? $invite?->cuestionario_disc_id;
        $bloques = DiscBloque::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))->with('palabras')->orderBy('orden')->get()->keyBy('id');

        $mas = ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0];
        $menos = $mas;
        $filas = [];
        foreach ($respuestas as $r) {
            $b = $bloques->get($r->disc_bloque_id);
            if (! $b) {
                continue;
            }
            $pm = $b->palabras->firstWhere('id', $r->mas_id);
            $pn = $b->palabras->firstWhere('id', $r->menos_id);
            if ($pm) $mas[$pm->eje]++;
            if ($pn) $menos[$pn->eje]++;
            $filas[] = [
                'orden'    => $b->orden,
                'palabras' => $b->palabras->sortBy('orden')->map(fn ($p) => [
                    'palabra' => $p->palabra,
                    'eje'     => $p->eje,
                    'marca'   => $p->id === $r->mas_id ? 'mas' : ($p->id === $r->menos_id ? 'menos' : null),
                ])->values()->all(),
            ];
        }
        usort($filas, fn ($a, $b) => $a['orden'] <=> $b['orden']);

        $total = max(1, array_sum($mas));
        $neto = [];
        foreach ($mas as $eje => $n) {
            $neto[$eje] = $n - $menos[$eje];
        }
        // Coherencia: un eje que elige como "más" en unos bloques y como "menos"
        // en otros resta. 100 = nunca se contradice.
        $choques = array_sum(array_map(fn ($e) => min($mas[$e], $menos[$e]), array_keys($mas)));
        arsort($neto);

        return [
            'bloques'    => $filas,
            'mas'        => $mas,
            'menos'      => $menos,
            'neto'       => $neto,
            'esperado'   => round($total / 4, 1),
            'coherencia' => (int) round((1 - $choques / $total) * 100),
            'choques'    => $choques,
            'dominante'  => array_key_first($neto),
            'ausente'    => array_key_last($neto),
        ];
    }

    private function situaciones(ReportePsicometrico $reporte, $sesion, $invite, string $ambito = 'deportivo'): ?array
    {
        $respuestas = $sesion?->situacionalRespuestas ?? collect();
        if ($respuestas->isEmpty()) {
            return null;
        }

        $cid = $sesion?->cuestionarioId('situacional') ?? $invite?->cuestionario_situacional_id;
        $situaciones = SituacionalSituacion::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))
            ->with('opciones')->orderBy('orden')->get()->keyBy('id');

        // Cuál era la mejor respuesta: solo se sabe en los cuestionarios de los bancos
        // (entrenadores y áreas del Club), no en los que se crean desde el panel.
        $mejores = (EntrenadorBaloncestoSeeder::mejores() + ClubAreasSeeder::mejores())[$invite?->cuestionarioSituacional?->nombre ?? ''] ?? null;
        $diagnosticos = collect($reporte->diagnosticos_situacionales ?? [])->keyBy(fn ($d) => (int) ($d['orden'] ?? 0));

        $items = [];
        foreach ($respuestas as $r) {
            $s = $situaciones->get($r->situacional_situacion_id);
            if (! $s) {
                continue;
            }
            $lectura = (string) $r->rasgo_personalidad_snapshot;
            $riesgo = self::esRiesgo($lectura);
            $mejor = $mejores[$s->orden] ?? null;
            $elegida = $s->opciones->firstWhere('id', $r->situacional_opcion_id);

            $clase = match (true) {
                $riesgo                                   => 'riesgo',
                $mejor !== null && $elegida?->letra === $mejor => 'mejor',
                $mejor !== null                           => 'mejorable',
                default                                   => 'sin_clave',
            };

            $items[] = [
                'orden'       => $s->orden,
                'enunciado'   => $s->enunciado,
                'elegida'     => $elegida?->letra,
                'mejor'       => $mejor,
                'clase'       => $clase,
                'lectura'     => $lectura,
                'suma_a'      => self::competenciasQueSuma($lectura, $ambito),
                'diagnostico' => $diagnosticos->get($s->orden),
                'opciones'    => $s->opciones->sortBy('letra')->map(fn ($o) => [
                    'letra'   => $o->letra,
                    'texto'   => $o->texto,
                    'lectura' => $o->rasgo_personalidad,
                    'elegida' => $o->id === $r->situacional_opcion_id,
                    'mejor'   => $o->letra === $mejor,
                    'riesgo'  => self::esRiesgo((string) $o->rasgo_personalidad),
                ])->values()->all(),
            ];
        }
        usort($items, fn ($a, $b) => $a['orden'] <=> $b['orden']);

        $cuenta = collect($items)->countBy('clase');

        return [
            'con_clave' => $mejores !== null,
            'mejores'   => (int) ($cuenta['mejor'] ?? 0),
            'mejorables'=> (int) ($cuenta['mejorable'] ?? 0),
            'riesgo'    => (int) ($cuenta['riesgo'] ?? 0),
            'total'     => count($items),
            'items'     => $items,
        ];
    }

    public static function esRiesgo(string $lectura): bool
    {
        return (bool) preg_match('/riesgo critico|falta etica/', Str::lower(Str::ascii($lectura)));
    }

    /** Competencias del mapa (deportivo o del Club) a las que suma una lectura, por sus palabras clave. */
    public static function competenciasQueSuma(string $lectura, string $ambito = 'deportivo'): array
    {
        $reglasMapa = MapaTalentoService::reglasDe($ambito);
        if ($reglasMapa === null) {
            return [];
        }
        $etiquetas = $ambito === 'club' ? MapaTalentoService::COLORES_CLUB : MapaTalentoService::COLORES_DEPORTIVO;
        $r = Str::lower(Str::ascii($lectura));
        $nombres = [];
        foreach ($reglasMapa as $clave => $reglas) {
            foreach ($reglas as $regla) {
                if ($regla[0] !== 'resp') {
                    continue;
                }
                foreach ($regla[1] as $palabra) {
                    if (str_contains($r, Str::lower(Str::ascii($palabra)))) {
                        $nombres[] = $etiquetas[$clave][0];
                        continue 3;
                    }
                }
            }
        }

        return $nombres;
    }
}
