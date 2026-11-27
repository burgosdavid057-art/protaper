<?php

namespace App\Services;

use App\Models\CognitivoPregunta;
use App\Models\InviteLink;
use App\Models\SesionEvaluacion;
use Database\Seeders\ClubAreasSeeder;
use Database\Seeders\EntrenadorBaloncestoSeeder;
use Illuminate\Support\Str;

/**
 * Lectura de NIVEL para los perfiles que no seleccionan sino que miden en qué
 * punto llega alguien (p. ej. el practicante de desarrollo). Es determinística:
 * sale de las respuestas, no de la IA. La IA la recibe ya calculada y solo
 * redacta qué mejorar y cómo enseñarlo.
 *
 *  - Por tema de la prueba de conocimiento: aciertos y nivel.
 *  - Criterio profesional (situacional): respuestas adecuadas, mejorables y de riesgo.
 *  - Nivel general: 70 % conocimiento + 30 % criterio. Una respuesta de riesgo
 *    no deja que el nivel general sea «Avanzado».
 */
class NivelConocimientoService
{
    public const INICIAL = 'Inicial';
    public const INTERMEDIO = 'Intermedio';
    public const AVANZADO = 'Avanzado';

    /** Qué significa cada nivel para quien lo acompaña. */
    public const SIGNIFICADO = [
        self::INICIAL    => 'Necesita que se le enseñe desde la base y tareas guiadas paso a paso.',
        self::INTERMEDIO => 'Tiene la base: puede tomar tareas acotadas con revisión.',
        self::AVANZADO   => 'Domina el tema para su etapa: puede tomar tareas con más autonomía.',
    ];

    public static function nivelDe(int $pct): string
    {
        return match (true) {
            $pct >= 80 => self::AVANZADO,
            $pct >= 50 => self::INTERMEDIO,
            default    => self::INICIAL,
        };
    }

    /** Palabras de una respuesta situacional adecuada (las del mapa del Club). */
    private static function clavesAdecuadas(): array
    {
        return collect(MapaTalentoService::REGLAS_CLUB)->flatten(1)
            ->filter(fn ($r) => is_array($r) && $r[0] === 'resp')
            ->flatMap(fn ($r) => $r[1])
            ->map(fn ($c) => Str::lower(Str::ascii($c)))
            ->unique()->values()->all();
    }

    /**
     * adecuada | mejorable | riesgo. Con la clave del banco (la misma que usa la
     * evidencia del informe) se compara la letra; sin clave, por la lectura.
     */
    public static function clasificarRespuesta(?string $rasgo, ?string $letra = null, ?string $mejor = null): string
    {
        if (EvidenciaReporteService::esRiesgo((string) $rasgo)) {
            return 'riesgo';
        }
        if ($mejor !== null) {
            return $letra === $mejor ? 'adecuada' : 'mejorable';
        }
        $t = Str::lower(Str::ascii((string) $rasgo));
        foreach (self::clavesAdecuadas() as $c) {
            if (str_contains($t, $c)) {
                return 'adecuada';
            }
        }

        return 'mejorable';
    }

    /**
     * @return array{temas: array<int, array>, criterio: ?array, general: array}
     */
    public function calcular(SesionEvaluacion $sesion, ?InviteLink $invite): array
    {
        $cuestionarioCognitivoId = $sesion->cuestionarioId('cognitivo') ?? $invite?->cuestionario_cognitivo_id;
        $temas = [];
        $bienTotal = 0;
        $total = 0;

        $cs = $sesion->cognitivoSesion;
        if ($cs && $cuestionarioCognitivoId) {
            $respuestas = $cs->respuestas->keyBy('cognitivo_pregunta_id');
            $preguntas = CognitivoPregunta::where('cuestionario_id', $cuestionarioCognitivoId)->orderBy('orden')->get();
            $nombres = EvidenciaReporteService::TEMAS_CLUB + EvidenciaReporteService::TEMAS;

            foreach ($preguntas->groupBy(fn ($p) => $p->categoria ?: 'general') as $cat => $grupo) {
                $bien = $grupo->filter(fn ($p) => (bool) $respuestas->get($p->id)?->es_correcta)->count();
                $pct = (int) round($bien / max(1, $grupo->count()) * 100);
                $temas[] = [
                    'clave'  => $cat,
                    'nombre' => $nombres[$cat] ?? Str::ucfirst(str_replace('_', ' ', (string) $cat)),
                    'bien'   => $bien,
                    'total'  => $grupo->count(),
                    'pct'    => $pct,
                    'nivel'  => self::nivelDe($pct),
                    // Lo que falló (o dejó en blanco): de ahí sale qué enseñarle.
                    'fallos' => $grupo->reject(fn ($p) => (bool) $respuestas->get($p->id)?->es_correcta)
                        ->map(fn ($p) => ['orden' => $p->orden, 'enunciado' => Str::limit((string) $p->enunciado, 140),
                            'sin_responder' => ! $respuestas->has($p->id)])
                        ->values()->all(),
                ];
                $bienTotal += $bien;
                $total += $grupo->count();
            }
            // Primero lo más flojo: es por donde se empieza a enseñar.
            usort($temas, fn ($a, $b) => [$a['pct'], $a['nombre']] <=> [$b['pct'], $b['nombre']]);
        }

        $criterio = null;
        $resp = $sesion->situacionalRespuestas;
        if ($resp->isNotEmpty()) {
            $mejores = (EntrenadorBaloncestoSeeder::mejores() + ClubAreasSeeder::mejores())[$invite?->cuestionarioSituacional?->nombre ?? ''] ?? [];
            $por = ['adecuada' => [], 'mejorable' => [], 'riesgo' => []];
            foreach ($resp->sortBy(fn ($r) => $r->situacion?->orden) as $r) {
                $orden = (int) ($r->situacion?->orden ?? 0);
                $por[self::clasificarRespuesta($r->rasgo_personalidad_snapshot, $r->opcion?->letra, $mejores[$orden] ?? null)][] = $orden;
            }
            $n = $resp->count();
            // Una de riesgo resta el doble que una mejorable.
            $pct = (int) max(0, round((count($por['adecuada']) + 0.5 * count($por['mejorable']) - 0.5 * count($por['riesgo'])) / $n * 100));
            $criterio = [
                'adecuadas'  => count($por['adecuada']),
                'mejorables' => count($por['mejorable']),
                'riesgo'     => count($por['riesgo']),
                'total'      => $n,
                'pct'        => $pct,
                'nivel'      => self::nivelDe($pct),
                'mejorable_en' => array_values(array_filter($por['mejorable'])),
                'riesgo_en'    => array_values(array_filter($por['riesgo'])),
            ];
        }

        $pctCog = $total > 0 ? (int) round($bienTotal / $total * 100) : null;
        $pctGeneral = match (true) {
            $pctCog !== null && $criterio !== null => (int) round(0.7 * $pctCog + 0.3 * $criterio['pct']),
            $pctCog !== null                       => $pctCog,
            $criterio !== null                     => $criterio['pct'],
            default                                => 0,
        };
        $nivel = self::nivelDe($pctGeneral);
        if ($nivel === self::AVANZADO && ($criterio['riesgo'] ?? 0) > 0) {
            $nivel = self::INTERMEDIO;
        }

        return [
            'temas'    => $temas,
            'criterio' => $criterio,
            'general'  => [
                'pct'           => $pctGeneral,
                'nivel'         => $nivel,
                'conocimiento'  => $pctCog,
                'significado'   => self::SIGNIFICADO[$nivel],
                'topado_por_riesgo' => $nivel !== self::nivelDe($pctGeneral),
            ],
        ];
    }

    /** El bloque que recibe la IA: ya calculado, para que no lo invente. */
    public static function bloquePrompt(array $nivel): string
    {
        $g = $nivel['general'];
        $lineas = ["\n6. NIVEL CALCULADO (determinístico; NO lo cambies, explícalo)",
            "   - Nivel general: {$g['nivel']} ({$g['pct']}/100)" . ($g['topado_por_riesgo'] ? ' — no llega a Avanzado por una respuesta de riesgo' : ''),
            '   - Escala: Inicial < 50 · Intermedio 50-79 · Avanzado ≥ 80 (para alguien en su etapa)'];
        foreach ($nivel['temas'] as $t) {
            $lineas[] = "   - {$t['nombre']}: {$t['nivel']} ({$t['bien']} de {$t['total']})";
            foreach ($t['fallos'] as $f) {
                $lineas[] = "       · Falló la pregunta {$f['orden']}" . ($f['sin_responder'] ? ' (sin responder)' : '') . ": {$f['enunciado']}";
            }
        }
        if ($c = $nivel['criterio']) {
            $lineas[] = "   - Criterio profesional (situaciones): {$c['nivel']} — {$c['adecuadas']} adecuadas, {$c['mejorables']} mejorables, {$c['riesgo']} de riesgo de {$c['total']}"
                . ($c['mejorable_en'] ? '; mejorables en ' . implode(', ', $c['mejorable_en']) : '')
                . ($c['riesgo_en'] ? '; de riesgo en ' . implode(', ', $c['riesgo_en']) : '');
        }

        return implode("\n", $lineas) . "\n";
    }
}
