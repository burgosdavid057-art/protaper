<?php

namespace App\Services;

use App\Models\ReportePsicometrico;
use App\Services\CvTextoService;
use App\Services\MapaTalentoService;
use App\Services\PerfilCargoService;
use App\Support\Compatibilidad;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReporteIAService
{
    /**
     * Una llamada al modelo de la instancia (ClienteIA: Claude o Groq, con
     * reintentos ante 429/5xx y margen para el razonamiento). La
     * generación corre después de responder al candidato, así que puede
     * esperar hasta ~2,5 min un cupo libre.
     */
    private function chat(string $system, string $user, float $temperatura, int $maxTokens, bool $json = false, ?string $esfuerzo = null): \Illuminate\Http\Client\Response
    {
        return app(ClienteIA::class)->chat($system, $user, $temperatura, $maxTokens, $json, $esfuerzo);
    }

    /** Alias histórico: el cálculo vive en GroqClient. */
    public static function topeRespuesta(string $texto, int $deseado): int
    {
        return GroqClient::topeRespuesta($texto, $deseado);
    }

    /**
     * Pide un objeto JSON y lo decodifica. Si no llega un JSON legible, lo
     * vuelve a pedir una vez.
     *
     * @return array{0: ?array, 1: string} [datos, texto crudo]
     */
    private function pedirJson(string $system, string $user, float $temperatura, int $maxTokens, ?string $esfuerzo = null): array
    {
        $crudo = '';
        foreach ([0, 1] as $intento) {
            $mensaje = $intento === 0
                ? $user
                : $user . "\n\nIMPORTANTE: tu respuesta anterior no era un JSON válido. Responde SOLO el objeto JSON, sin texto antes ni después.";

            $r = $this->chat($system, $mensaje, $temperatura, $maxTokens, true, $esfuerzo);
            if ($r->failed()) {
                throw new \Exception('Error de la IA: ' . $r->body());
            }

            $crudo = (string) $r->json('choices.0.message.content');
            preg_match('/\{[\s\S]*\}/u', $crudo, $m);
            $datos = json_decode($m[0] ?? $crudo, true);
            if (is_array($datos) && $datos !== []) {
                return [$datos, $crudo];
            }
        }

        return [null, $crudo];
    }

    /** Texto limpio: une listas en líneas; null si queda vacío. */
    private function texto(mixed $valor): ?string
    {
        if (is_array($valor)) {
            $valor = collect($valor)->flatten()->map(fn ($v) => trim((string) $v))->filter()->join("\n");
        }
        $t = trim((string) $valor);

        return $t === '' ? null : $t;
    }

    /** Lista de textos: acepta lista o texto con saltos de línea. */
    private function lista(mixed $valor): ?array
    {
        if ($valor === null) {
            return null;
        }
        $items = is_array($valor) ? collect($valor)->flatten() : collect(preg_split('/\r?\n/', (string) $valor));

        return $items->map(fn ($v) => trim((string) $v, " \t-•"))->filter()->values()->all();
    }

    private const CATEGORIAS = [
        'reglamento'        => 'Reglamento',
        'tactica'           => 'Táctica',
        'metodologia'       => 'Metodología',
        'razonamiento'      => 'Cálculo y razonamiento',
        'primeros_auxilios' => 'Primeros auxilios',
        'fisiologia'        => 'Fisiología del ejercicio',
        'salud'             => 'Salud del deportista',
    ] + EvidenciaReporteService::TEMAS_CLUB;

    /**
     * «Qué mejorar» llega como lista de objetos {tema, por_que, como_ensenarle};
     * si la IA manda texto suelto, cada línea queda como tema.
     *
     * @return array<int, array{tema:string, por_que:?string, como_ensenarle:?string}>|null
     */
    private function queMejorar(mixed $valor): ?array
    {
        if (is_string($valor)) {
            $valor = $this->lista($valor);
        }
        if (! is_array($valor)) {
            return null;
        }
        $items = [];
        foreach ($valor as $v) {
            if (is_array($v)) {
                $tema = $this->texto($v['tema'] ?? null);
                if ($tema) {
                    $items[] = ['tema' => $tema, 'por_que' => $this->texto($v['por_que'] ?? null),
                        'como_ensenarle' => $this->texto($v['como_ensenarle'] ?? null)];
                }
            } elseif ($t = $this->texto($v)) {
                $items[] = ['tema' => $t, 'por_que' => null, 'como_ensenarle' => null];
            }
        }

        return $items ?: null;
    }

    /** Aciertos por tema de la prueba, tiempo y preguntas sin responder. */
    private function detalleCognitivo($sesion, $evaluado): string
    {
        $cs = $sesion->cognitivoSesion;
        if (! $cs) {
            return '   - No presentó esta prueba.';
        }

        $cid = $evaluado->inviteLink?->cuestionario_cognitivo_id;
        $preguntas = \App\Models\CognitivoPregunta::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))->get();
        $respuestas = $cs->respuestas->keyBy('cognitivo_pregunta_id');

        $lineas = $preguntas->groupBy(fn ($p) => $p->categoria ?: 'general')->map(function ($grupo, $cat) use ($respuestas) {
            $bien = $grupo->filter(fn ($p) => (bool) $respuestas->get($p->id)?->es_correcta)->count();
            $nombre = self::CATEGORIAS[$cat] ?? ucfirst(str_replace('_', ' ', (string) $cat));

            return "   - {$nombre}: {$bien} de {$grupo->count()} bien";
        })->values();

        $sinResponder = $preguntas->count() - $respuestas->count();
        if ($sinResponder > 0) {
            $lineas->push("   - Dejó {$sinResponder} pregunta(s) sin responder");
        }
        if ($cs->segundos_usados) {
            $lineas->push("   - Tiempo usado: {$cs->segundos_usados} de 360 segundos" . ($cs->tiempo_agotado ? ' (se le acabó el tiempo)' : ''));
        }

        return $lineas->join("\n");
    }

    /** Datos útiles del candidato, sin nombre ni documento. */
    private function datosCandidato($evaluado): string
    {
        $partes = [];
        if ($evaluado->fecha_nacimiento) {
            $partes[] = $evaluado->fecha_nacimiento->age . ' años';
        }
        if ($evaluado->ciudad) {
            $partes[] = 'vive en ' . $evaluado->ciudad;
        }

        $d = (array) ($evaluado->disponibilidad ?? []);
        if ($d !== []) {
            $dias = collect($d['dias'] ?? [])->map(fn ($x) => EquiposClubService::DIAS[(int) $x] ?? null)->filter()->join(', ');
            $franjas = collect($d['franjas'] ?? [])->map(fn ($x) => EquiposClubService::FRANJAS[$x] ?? null)->filter()->join(', ');
            $partes[] = 'disponible ' . ($dias ?: 'sin días') . ' · ' . ($franjas ?: 'sin franjas');
            if (! empty($d['sedes'])) {
                $partes[] = 'sedes: ' . implode(', ', $d['sedes']);
            }
            if (! empty($d['ramas'])) {
                $partes[] = 'ramas: ' . implode(', ', $d['ramas']);
            }
            if (! empty($d['etapas'])) {
                $partes[] = 'dice haber entrenado: ' . implode(', ', $d['etapas']);
            }
        } else {
            $partes[] = 'no declaró disponibilidad';
        }

        return implode(' · ', $partes);
    }

    private const ROLES = ['Entrenador principal', 'Entrenador principal o dupla', 'Asistente técnico', 'Observación (no asignar aún)'];

    /**
     * Vuelve a proponer grupos con los grupos y necesidades de HOY (Administración,
     * 25-nov: un informe de septiembre mostraba datos distintos a los del tablero).
     * Usa lo que el informe ya calculó del candidato; no repite el resto del informe.
     */
    public function recalcularEquipos(ReportePsicometrico $reporte): ?array
    {
        $evaluado = $reporte->sesion?->evaluado;
        $extras   = (array) ($reporte->extras_ia ?? []);
        $porEtapa = (array) ($extras['encaje_por_etapa'] ?? []);
        if (! $evaluado || $porEtapa === []) {
            return null;
        }

        app(EquiposClubService::class)->grupos(true);   // los grupos de hoy, no los de la caché
        $ctx = app(PerfilCargoService::class)->contexto($evaluado->area, $evaluado->cargo);
        $asignacion = $this->asignarEquipos($evaluado, $evaluado->cargo, $ctx, $porEtapa, [
            'recomendacion_final' => $reporte->recomendacion_final,
            'etapa_recomendada'   => $extras['etapa_recomendada'] ?? null,
            'alertas'             => $extras['alertas'] ?? null,
        ], $extras['arquetipo'] ?? null);

        if ($asignacion) {
            $reporte->update(['asignacion_equipos' => $asignacion]);
        }

        return $asignacion;
    }

    /**
     * A qué grupos reales del Club podría ir el candidato.
     *
     * El ranking lo calcula EquiposClubService (sin IA). La IA elige hasta 3 de
     * los 6 mejores, puede mover el encaje ±10 y explica por qué. Si la IA
     * falla, quedan los 3 mejores del cálculo: la asignación nunca se pierde.
     */
    private function asignarEquipos($evaluado, ?string $cargo, array $ctx, array $porEtapa, array $informe, ?array $arquetipo): ?array
    {
        try {
            $ranking = app(EquiposClubService::class)->ranking($porEtapa, $evaluado->disponibilidad);
            if ($ranking === []) {
                return null;
            }
            $top = array_slice(array_values(array_filter($ranking, fn ($r) => $r['detalle']['horario'] > 0)), 0, 6);
            if ($top === []) {
                $top = array_slice($ranking, 0, 3);
            }
            $porCodigo = collect($top)->keyBy('codigo');

            $recomendacion = (string) $this->texto($informe['recomendacion_final'] ?? '');
            $bloqueado = Str::startsWith(Str::lower(Str::ascii($recomendacion)), 'no se recomienda')
                || collect($porEtapa)->contains(fn ($e) => in_array('Alerta de protección de menores', $e['motivos'], true));

            $lista = collect($top)->map(fn ($r) => "- {$r['codigo']} | {$r['grupo']} | {$r['etapa']}, {$r['rama']}, {$r['edades']} | {$r['sede']}, {$r['horario']}"
                . " | encaje calculado {$r['encaje']} (etapa {$r['detalle']['etapa']}, horario {$r['detalle']['horario']}, necesidad del grupo {$r['detalle']['necesidad']})"
                . " | rol calculado: {$r['rol']} | " . implode('; ', $r['motivos']))->join("\n");

            $roles = implode(' | ', self::ROLES);
            $system = <<<PROMPT
{$ctx['evaluador']} {$ctx['organizacion']}
Ahora eres quien asigna entrenadores a los grupos del Club. Recibes el resultado de un candidato y los grupos reales con un encaje ya calculado.

REGLAS:
1. Elige como máximo 3 grupos, SOLO de la lista y por su código, del mejor al peor. La lista viene ordenada por encaje calculado: si dejas por fuera el primero, explica por qué en el resumen.
2. Puedes mover el encaje calculado como mucho 10 puntos arriba o abajo; si lo mueves, dilo en "por_que".
3. "rol" es uno de: {$roles}.
4. Si la recomendación es "No se recomienda" o hay una alerta de protección de menores, todos los roles son "Observación (no asignar aún)" y el resumen lo explica.
5. No propongas un grupo cuyo horario no calce con su disponibilidad.
6. "por_que": 2 oraciones con evidencia concreta (etapa, situaciones, horario, lo que necesita el grupo). "primer_objetivo": qué debería lograr con ese grupo en su primer mes.
7. "no_asignar": hasta 2 grupos de la lista donde NO conviene ponerlo, con la razón.
8. "resumen": 2 oraciones para Dirección Deportiva con la jugada recomendada (ej. "principal en X y dupla en Y").
9. Una persona no puede estar en dos canchas a la vez: si dos grupos entrenan el mismo día a horas que se cruzan, NO los propongas como si pudiera tomar ambos. Propón uno y, si mencionas el otro, dilo como alternativa.

Responde SOLO este JSON:
{"resumen": "…", "equipos": [{"codigo": "…", "rol": "…", "encaje": 0, "por_que": "…", "primer_objetivo": "…"}], "no_asignar": [{"codigo": "…", "razon": "…"}]}
PROMPT;

            $etapaTxt = collect($porEtapa)->map(fn ($e, $n) => "{$n} {$e['puntaje']}")->join(' · ');
            $user = "Cargo al que se postuló: {$cargo}\n"
                . "Candidato: {$this->datosCandidato($evaluado)}\n"
                . 'Arquetipo: ' . ($arquetipo['nombre'] ?? 'sin definir') . "\n"
                . "Encaje por etapa: {$etapaTxt}\n"
                . 'Etapa que recomienda el informe: ' . ($this->texto($informe['etapa_recomendada'] ?? null) ?? 'sin dato') . "\n"
                . "Recomendación final del informe: {$recomendacion}\n"
                . 'Alertas: ' . (implode('; ', $this->lista($informe['alertas'] ?? null) ?? []) ?: 'ninguna') . "\n\n"
                . "GRUPOS CANDIDATOS:\n{$lista}\n\nGenera la asignación en JSON.";

            $ia = null;
            try {
                [$ia] = $this->pedirJson($system, $user, 0.3, 1500, 'low');
            } catch (\Throwable $e) {
                Log::warning('Asignación de equipos: Groq falló — ' . $e->getMessage());
            }

            $equipos = [];
            foreach (array_slice((array) ($ia['equipos'] ?? []), 0, 3) as $e) {
                $calc = $porCodigo->get((string) ($e['codigo'] ?? ''));
                if (! $calc || collect($equipos)->contains('codigo', $calc['codigo'])) {
                    continue; // código inventado o repetido
                }
                $encaje = is_numeric($e['encaje'] ?? null) ? (int) $e['encaje'] : $calc['encaje'];
                $equipos[] = $calc + [
                    'encaje_calculado' => $calc['encaje'],
                    'por_que'          => $this->texto($e['por_que'] ?? null),
                    'primer_objetivo'  => $this->texto($e['primer_objetivo'] ?? null),
                    'rol_ia'           => in_array($e['rol'] ?? null, self::ROLES, true) ? $e['rol'] : null,
                ];
                $idx = array_key_last($equipos);
                $equipos[$idx]['encaje'] = max($calc['encaje'] - 10, min($calc['encaje'] + 10, $encaje));
                $equipos[$idx]['rol'] = $equipos[$idx]['rol_ia'] ?? $calc['rol'];
                unset($equipos[$idx]['rol_ia']);
            }

            $usoIa = $equipos !== [];
            if (! $usoIa) {
                foreach (array_slice($top, 0, 3) as $calc) {
                    $equipos[] = $calc + [
                        'encaje_calculado' => $calc['encaje'],
                        'por_que'          => implode('. ', array_slice($calc['motivos'], 0, 2)) ?: null,
                        'primer_objetivo'  => null,
                    ];
                }
            }

            // La IA puede reordenar y explicar, pero no esconder la mejor opción
            // calculada: si la omitió, entra marcada y todo se ordena por encaje.
            $mejorCalculado = $top[0];
            if ($usoIa && ! $bloqueado && ! collect($equipos)->contains('codigo', $mejorCalculado['codigo'])) {
                $equipos[] = $mejorCalculado + [
                    'encaje_calculado'     => $mejorCalculado['encaje'],
                    'por_que'              => 'El cálculo lo ubica primero (' . implode('; ', array_slice($mejorCalculado['motivos'], 0, 2)) . '), aunque la IA no lo eligió.',
                    'primer_objetivo'      => null,
                    'agregado_por_calculo' => true,
                ];
                usort($equipos, fn ($a, $b) => $b['encaje'] <=> $a['encaje']);
                $equipos = array_slice($equipos, 0, 3);
            }

            // Cruces de horario entre los propuestos: el segundo queda como alternativa.
            foreach ($equipos as $i => $e) {
                $equipos[$i]['cruce_con'] = collect(array_slice($equipos, 0, $i))
                    ->filter(fn ($previo) => EquiposClubService::seCruzan($previo, $e))
                    ->pluck('codigo')->values()->all();
            }

            if ($bloqueado) {
                foreach ($equipos as &$e) {
                    $e['rol'] = 'Observación (no asignar aún)';
                }
                unset($e);
            }

            $noAsignar = collect((array) ($ia['no_asignar'] ?? []))
                ->filter(fn ($n) => $porCodigo->has((string) ($n['codigo'] ?? '')))
                ->take(2)
                ->map(fn ($n) => [
                    'codigo' => (string) $n['codigo'],
                    'grupo'  => $porCodigo[(string) $n['codigo']]['grupo'],
                    'razon'  => $this->texto($n['razon'] ?? null),
                ])->values()->all();

            return [
                'resumen'    => $this->texto($ia['resumen'] ?? null)
                    ?? ($bloqueado ? 'No se sugiere asignarlo a ningún grupo por ahora.' : 'Asignación calculada sin la IA (no respondió).'),
                'bloqueado'  => $bloqueado,
                'equipos'    => $equipos,
                'no_asignar' => $noAsignar,
                'ia'         => $usoIa,
                'fuente'     => app(EquiposClubService::class)->fuente(),
                'calculado'  => now()->toIso8601String(),
            ];
        } catch (\Throwable $e) {
            Log::warning('Asignación de equipos error: ' . $e->getMessage());
            return null;
        }
    }

    public function generar(ReportePsicometrico $reporte): void
    {
        // Lock atómico: solo un proceso puede tomar el reporte (pending/failed -> processing).
        // Evita doble generación si el fallback del admin coincide con la tarea en background.
        $claimed = ReportePsicometrico::where('id', $reporte->id)
            ->whereIn('estado', ['pending', 'failed'])
            ->update(['estado' => 'processing']);

        if (! $claimed) {
            return; // ya está en proceso o completado por otro flujo
        }

        $reporte->refresh();

        // Con el límite por minuto de Groq, un informe puede tardar un par de
        // minutos (espera y reintenta). Que PHP no lo corte a la mitad.
        @set_time_limit(300);

        try {
            $sesion   = $reporte->sesion()->with([
                'evaluado.inviteLink',
                'cognitivoSesion.respuestas.pregunta',
                'discScore',
                'situacionalRespuestas.situacion',
                'situacionalRespuestas.opcion',
            ])->first();

            $evaluado   = $sesion->evaluado;
            $cargo      = $evaluado->cargo;
            $area       = $evaluado->area;
            $ruta       = $evaluado->ruta === 'A' ? 'Selección de personal' : 'Desarrollo del empleado';
            $cogScore   = $reporte->score_cognitivo;
            $discPerfil = $reporte->disc_perfil_dominante;
            $discD      = $reporte->disc_d;
            $discI      = $reporte->disc_i;
            $discS      = $reporte->disc_s;
            $discC      = $reporte->disc_c;

            // Situación, lo que eligió y la lectura de esa opción. Antes la IA solo
            // veía la lectura, sin saber qué había pasado ni qué respondió.
            $rasgos = $sesion->situacionalRespuestas
                ->sortBy(fn ($r) => $r->situacion->orden)
                ->map(fn ($r) => "- Situación {$r->situacion->orden}: " . Str::limit((string) $r->situacion->enunciado, 120)
                    . "\n  Eligió: " . Str::limit((string) ($r->opcion?->texto ?? '—'), 140)
                    . "\n  Lectura: {$r->rasgo_personalidad_snapshot}")
                ->join("\n");

            $cognitivoDetalle = $this->detalleCognitivo($sesion, $evaluado);
            $discMenos = $sesion->discScore
                ? "D {$sesion->discScore->d_menos} · I {$sesion->discScore->i_menos} · S {$sesion->discScore->s_menos} · C {$sesion->discScore->c_menos}"
                : 'sin dato';
            $candidato = $this->datosCandidato($evaluado);

            // Perfil de competencias requeridas del cargo (fijo en código, por cargo/área).
            $perfilCargo  = app(PerfilCargoService::class);
            $perfilBloque = $perfilCargo->bloquePrompt($area, $cargo);
            $perfilDatos  = $perfilCargo->resolver($area, $cargo);

            // Quién evalúa y para quién (Club Promesas para cargos deportivos).
            $ctx = $perfilCargo->contexto($area, $cargo);
            $principiosExtra = collect($ctx['principios'])
                ->values()
                ->map(fn ($p, $i) => ($i + 10) . '. ' . $p)
                ->join("\n");
            $deportivo = $perfilCargo->esDeportivo($area, $cargo);
            // Áreas de apoyo del Club: mismo informe ampliado que entrenadores,
            // sin etapas ni grupos.
            $club = $perfilCargo->esClub($area, $cargo);
            $ampliado = $deportivo || $club;

            // Mapa de talento (determinístico) ANTES de la IA: así el informe
            // principal ya conoce el arquetipo y el encaje por etapa.
            $discVec = ['D' => (int) $discD, 'I' => (int) $discI, 'S' => (int) $discS, 'C' => (int) $discC];
            // Lo elegido y todas las opciones de cada situación (dicen si era de protección).
            $respSit = $sesion->situacionalRespuestas->loadMissing('situacion.opciones')
                ->filter(fn ($r) => filled($r->rasgo_personalidad_snapshot))->values();
            $mapa = app(MapaTalentoService::class)->calcular(
                $cogScore !== null ? (int) round($cogScore) : null,
                $discVec,
                $area,
                $respSit->map(fn ($r) => $r->rasgo_personalidad_snapshot)->all(),
                $cargo,
                $respSit->map(fn ($r) => (string) $r->situacion?->opciones->pluck('rasgo_personalidad')->join(' | '))->all()
            );
            $arquetipo = $deportivo ? EquiposClubService::arquetipo($mapa) : null;
            $porEtapa = $deportivo
                ? app(EquiposClubService::class)->encajePorEtapa($mapa, $cogScore !== null ? (float) $cogScore : null, $discVec, (array) ($evaluado->disponibilidad['etapas'] ?? []))
                : [];
            $bloqueDeportivo = '';
            if ($deportivo) {
                $etapasTxt = collect($porEtapa)->map(fn ($e, $n) => "{$n} {$e['puntaje']}/100")->join(' · ');
                $mapaTxt = collect($mapa)->map(fn ($v, $k) => (MapaTalentoService::COLORES_DEPORTIVO[$k][0] ?? $k) . " {$v}")->join(' · ');
                $bloqueDeportivo = "\n5. LECTURA DETERMINÍSTICA (calculada, no inventada)\n"
                    . "   - Competencias de cancha (0-100): {$mapaTxt}\n"
                    . "   - Encaje por etapa: {$etapasTxt}\n"
                    . '   - Arquetipo: ' . ($arquetipo ? "{$arquetipo['nombre']} — {$arquetipo['lema']}" : 'sin definir') . "\n";
            } elseif ($club) {
                $mapaTxt = collect($mapa)->map(fn ($v, $k) => (MapaTalentoService::COLORES_CLUB[$k][0] ?? $k) . " {$v}")->join(' · ');
                $bloqueDeportivo = "\n5. LECTURA DETERMINÍSTICA (calculada, no inventada)\n"
                    . "   - Competencias del Club (0-100): {$mapaTxt}\n";
            }

            // Perfiles que miden nivel (practicante): nivel por tema calculado aquí,
            // la IA solo explica y dice qué enseñarle.
            $modoNivel = $perfilCargo->midePorNivel($area, $cargo);
            $nivel = $modoNivel
                ? app(NivelConocimientoService::class)->calcular($sesion, $evaluado->inviteLink)
                : null;
            if ($nivel) {
                $bloqueDeportivo .= NivelConocimientoService::bloquePrompt($nivel);
                $n = count($ctx['principios']) + 10;
                $principiosExtra .= "\n{$n}. ESTA EVALUACIÓN NO SELECCIONA NI DESCARTA: mide en qué nivel llega la persona para planear cómo enseñarle. Reemplaza el principio 4: en «recomendacion_final» NO escribas «Se recomienda» ni «No se recomienda»; escribe «Nivel <el calculado>. Por dónde empezar: …» en 2-3 oraciones. Tono de acompañamiento, no de filtro, pero sin inflar: lo que no sabe se dice claro. Ajusta lo que esperas a alguien en práctica, no a un profesional con años."
                    . "\n" . ($n + 1) . ". Para enseñarle, usa lo que falló de verdad (pregunta y situación concretas) y propón prácticas dentro del trabajo real del Club (CRM, GRID, ramas, revisiones, datos anonimizados), no cursos genéricos.";
            }

            // Texto del CV (si se puede extraer) para que la IA valore la experiencia.
            // Recortado: el informe entero tiene que caber en una petición a Groq (ver topeRespuesta).
            $cvTexto = app(CvTextoService::class)->extraer($evaluado->cv_path);
            $cvTexto = $cvTexto !== null ? mb_substr($cvTexto, 0, 3000) : null;
            $cvBloque = $cvTexto
                ? "4. HOJA DE VIDA (CV) — texto extraído del archivo del candidato:\n{$cvTexto}"
                : "4. HOJA DE VIDA (CV): no fue posible extraer texto del archivo (puede ser un PDF escaneado o imagen). No infieras experiencia que no esté en los datos.";

            $payload = [
                'cargo'  => $cargo,
                'area'   => $area,
                'ruta'   => $ruta,
                'score_cognitivo' => $cogScore,
                'disc_perfil'     => $discPerfil,
                'disc_d'          => $discD,
                'disc_i'          => $discI,
                'disc_s'          => $discS,
                'disc_c'          => $discC,
                'rasgos_situacionales' => $rasgos,
                'perfil_cargo'         => $perfilDatos,
            ];

            // Campos extra para cargos deportivos: lo que Dirección Deportiva necesita
            // para decidir y para la entrevista, no solo el diagnóstico.
            $camposExtra = $deportivo ? <<<'EXTRA'
,
  "interpretacion_mapa": "Máximo 4 líneas sobre las competencias de cancha: las 2 más altas y si coinciden con el cargo, un talento oculto si lo hay, y a qué otros roles podría proyectarse (Entrenador de Minibaloncesto, de Formación o de Competencia, Asistente técnico, Preparador físico, Coordinador deportivo, Estadística y scouting).",
  "lectura_arquetipo": "2-3 oraciones: cómo se ve el arquetipo calculado en ESTE candidato, con evidencia de sus respuestas. Si los datos lo contradicen, dilo.",
  "etapa_recomendada": "Minibaloncesto, Formación o Competencia (la que mejor le sirve al Club según TODOS los datos), seguida de una oración que lo justifique.",
  "preguntas_entrevista": ["LISTA de 5 preguntas para la entrevista presencial, concretas y dirigidas a verificar sus brechas y alertas (no genéricas). Puedes pedir que describa un ejercicio o cómo manejaría un caso."],
  "plan_induccion": ["LISTA de 4 pasos, uno por semana del primer mes si se contrata (ej. 'Semana 1: ...'), centrados en sus brechas."],
  "alertas": ["LISTA de alertas concretas para Dirección Deportiva (protección de menores, autocontrol, ética, conocimiento). Lista vacía si no hay ninguna."]
EXTRA : '';
            if ($club) {
                $roles = $ctx['ejemplos_roles'];
                $camposExtra = <<<EXTRA
,
  "interpretacion_mapa": "Máximo 4 líneas sobre las competencias del Club: las 2 más altas y si coinciden con el cargo, un talento oculto si lo hay, y a qué otros roles del Club podría proyectarse ({$roles}).",
  "preguntas_entrevista": ["LISTA de 5 preguntas para la entrevista presencial, concretas y dirigidas a verificar sus brechas y alertas (no genéricas). Pide casos reales: qué hizo, cómo y con qué resultado, o una prueba práctica corta del cargo."],
  "plan_induccion": ["LISTA de 4 pasos, uno por semana del primer mes si se contrata (ej. 'Semana 1: ...'), centrados en sus brechas y en los procedimientos del Club (datos personales, protocolo con menores, manejo del dinero o de los sistemas según el cargo)."],
  "alertas": ["LISTA de alertas concretas para la Dirección del Club (protección de menores y de datos, integridad, manejo del dinero, seguridad de la información, conocimiento del cargo). Lista vacía si no hay ninguna."]
EXTRA;
            }

            if ($nivel) {
                $camposExtra = <<<'EXTRA'
,
  "interpretacion_mapa": "Máximo 3 líneas sobre las competencias del Club: las 2 más altas y la más baja, y qué significan para su acompañamiento.",
  "lectura_nivel": "2-3 oraciones: en qué nivel llega y por qué, citando temas y preguntas o situaciones. Explica el NIVEL CALCULADO; no lo cambies.",
  "domina": ["LISTA de 2-4 cosas que ya sabe hacer, con evidencia (tema y pregunta, o situación)."],
  "que_mejorar": [{"tema": "lo que tiene que aprender (concreto, ej. 'Agrupar en SQL: WHERE vs HAVING')", "por_que": "qué falló, con evidencia (pregunta o situación)", "como_ensenarle": "una práctica concreta para enseñárselo dentro del trabajo del Club"}],
  "plan_aprendizaje": ["LISTA de 4 pasos, uno por semana del primer mes ('Semana 1: ...'), empezando por lo más flojo y por las reglas de datos y de producción."],
  "tareas_primer_mes": ["LISTA de 3-4 tareas reales que SÍ puede tomar ya, acordes a su nivel, con revisión."],
  "alertas": ["LISTA de alertas concretas (datos de menores, credenciales, tocar producción, ocultar errores). Lista vacía si no hay ninguna."]
EXTRA;
            }

            $systemPrompt = <<<PROMPT
{$ctx['evaluador']} {$ctx['organizacion']}

PRINCIPIOS DE EVALUACIÓN (obligatorios):
1. Sé objetivo y crítico. No infles los resultados. Un score cognitivo bajo es un riesgo real para cargos que requieren toma de decisiones o cálculo.
2. El perfil DISC incompleto o inconsistente debe señalarse explícitamente.
3. Los rasgos situacionales revelan comportamiento bajo presión — un patrón de pasividad, evasión de conflictos o baja iniciativa debe nombrarse sin eufemismos.
4. La recomendación final debe ser clara y útil para el tomador de decisión: "Se recomienda", "Se recomienda con reservas" o "No se recomienda". Nunca uses frases ambiguas como "podría considerarse". Gradúala: "No se recomienda" es para una falta ética o de riesgo crítico, o para varias brechas graves juntas; UNA alerta aislada con el resto sólido es "Se recomienda con reservas", nombrando la reserva y cómo verificarla.
5. Si el score cognitivo es menor a 50/100, es una señal de alerta para cargos técnicos o administrativos. Nómbralo.
6. Si hay contradicciones entre el DISC y los rasgos situacionales, identifícalas.
7. No uses lenguaje condescendiente ni felicitaciones. El informe es un documento técnico.
8. EVALÚA AL CANDIDATO CONTRA EL "PERFIL REQUERIDO DEL CARGO" que se entrega en el mensaje (competencias requeridas, DISC ideal, umbral cognitivo y señales de riesgo). Toda conclusión de aptitud y la recomendación final deben estar fundamentadas en ese perfil: si el score cognitivo está por debajo del umbral del cargo, dilo; si el perfil DISC se aleja del ideal del cargo, dilo.
9. SI SE INCLUYE EL TEXTO DEL CV (HOJA DE VIDA), analiza la EXPERIENCIA LABORAL y la formación relevante para el cargo. La experiencia puede COMPENSAR un puntaje cognitivo bajo (un perfil con años de experiencia comprobada en el rol puede ser apto pese a un score medio) o, al revés, un buen puntaje sin experiencia relevante debe matizarse. IMPORTANTE: si HAY texto de CV, SIEMPRE asigna un "puntaje_experiencia" numérico 0-100 (usa 0-30 si no hay experiencia relevante para el cargo, 31-60 si es parcial, 61-100 si es sólida y pertinente). Usa null ÚNICAMENTE cuando NO haya texto de CV legible.
{$principiosExtra}

Responde ÚNICAMENTE con un objeto JSON válido (sin texto adicional, sin markdown, sin bloques de código).

Estructura requerida:
{
  "ajuste_competencias": "Recorre UNA POR UNA las competencias requeridas del cargo y di si el candidato la CUMPLE, la cumple PARCIALMENTE o NO la cumple, justificando con los resultados (cognitivo/DISC/situacional). Formato: una línea por competencia, ej: 'Atención al detalle: CUMPLE — alta C en DISC. / Razonamiento numérico: NO CUMPLE — cognitivo 42/100, bajo el umbral del cargo (65).'",
  "analisis_cv": "Análisis de la experiencia laboral y formación del CV frente al cargo (3-5 oraciones). Menciona años/roles relevantes si aparecen. Si no hay CV legible, indícalo explícitamente.",
  "puntaje_experiencia": "Número entero 0-100 que califica qué tan relevante y sólida es la experiencia del CV para ESTE cargo (0-30 sin experiencia relevante, 31-60 parcial, 61-100 sólida). null SOLO si no hay CV legible.",
  "aptitud_cargo": "Análisis técnico de 3-5 oraciones sobre la compatibilidad entre el perfil evaluado y el cargo, fundamentado en el perfil requerido. Menciona el cargo por nombre. Indica explícitamente las brechas frente a las competencias requeridas y las alertas.",
  "fortalezas": "3-4 fortalezas reales identificadas en los datos, con evidencia específica de los resultados (no genérico).",
  "areas_desarrollo": "2-4 áreas de mejora concretas con impacto esperado en el desempeño del cargo. Sin eufemismos.",
  "estilo_trabajo": "Cómo trabaja esta persona: ritmo, organización, autonomía, orientación a resultados. Basado en DISC y situacional.",
  "manejo_presion": "Cómo responde ante urgencias, errores y presión. Si los rasgos situacionales muestran evasión o pasividad, señalarlo directamente.",
  "relaciones_interpersonales": "Relación con pares, superiores, clientes internos. Patrones de comunicación y colaboración.",
  "liderazgo_y_toma_decisiones": "Nivel de autonomía en decisiones, iniciativa, potencial de liderazgo. Honesto sobre limitaciones.",
  "recomendacion_final": "Recomendación clara: 'Se recomienda', 'Se recomienda con reservas [especificar cuáles]' o 'No se recomienda [razón]'. Incluir 1-2 acciones concretas para {$ctx['destinatario']} si aplica."{$camposExtra}
}

Todos los valores son TEXTO en español (cadenas), salvo "puntaje_experiencia" (número o null) y las listas que se piden explícitamente como lista.
PROMPT;

            // El DISC es de elección forzada: los cuatro ejes se reparten los bloques.
            $discTotal    = (int) $discD + (int) $discI + (int) $discS + (int) $discC;
            $discEsperado = $discTotal > 0 ? rtrim(rtrim(number_format($discTotal / 4, 1, '.', ''), '0'), '.') : '0';

            $userMessage = <<<MSG
Cargo evaluado: {$cargo}
Área: {$area}
Propósito de la evaluación: {$ruta}
Candidato: {$candidato}

{$perfilBloque}

RESULTADOS:

1. PRUEBA DE CONOCIMIENTO / COGNITIVA
   - Puntaje: {$cogScore}/100
{$cognitivoDetalle}

2. DISC (perfil de comportamiento)
   - Perfil dominante: {$discPerfil}
   - Reparto de las {$discTotal} elecciones "me describe MÁS" entre los cuatro ejes:
     D (Dominancia) {$discD} · I (Influencia) {$discI} · S (Estabilidad) {$discS} · C (Conciencia) {$discC}
   - Elecciones "me describe MENOS": {$discMenos}
   - Cómo leerlo: en cada bloque se elige UNA palabra, así que los ejes COMPITEN y suman {$discTotal}. Lo esperable al azar es {$discEsperado} por eje: por encima es un eje ALTO y por debajo, BAJO. Un eje con 3 de 8 ya es alto; no lo leas como "3 sobre 8 = bajo". Un eje muy elegido como MENOS confirma que es bajo.

3. PRUEBA SITUACIONAL (situación, respuesta elegida y su lectura):
{$rasgos}

{$cvBloque}
{$bloqueDeportivo}
Recuerda: evalúa estos resultados CONTRA el perfil requerido del cargo y considera la experiencia del CV. Cita evidencia concreta (número de situación, tema de la prueba, eje DISC).
Genera el informe en JSON.
MSG;

            $reporte->update(['payload_ia' => json_encode($payload)]);

            [$data, $content] = $this->pedirJson($systemPrompt, $userMessage, 0.3, $nivel ? 3800 : ($ampliado ? 3200 : 2000));
            $reporte->update(['respuesta_ia_raw' => $content]);

            if (! $data) {
                throw new \Exception('No se pudo parsear JSON de la IA: ' . $content);
            }

            // ¿Es una Prueba General (situacional con colores)? Determina qué llamadas de IA
            // se necesitan. Para reducir el nº de llamadas a Groq (y así evitar rate-limits
            // bajo carga), cada tipo de informe solo hace las llamadas que le sirven:
            //  - Prueba General: perfil general (+ movilidad si es interno). El resto se omite.
            //  - Test de cargo: diagnóstico situacional + interpretación de mapa.
            $esPruebaGeneral = $sesion->situacionalRespuestas->contains(fn ($r) => ! empty($r->opcion?->color));

            // Pilar 3: diagnóstico conductual por situación — solo tests de cargo. No es fatal.
            $diagnosticos = $esPruebaGeneral ? null : $this->diagnosticosSituacionales($sesion, $area, $cargo, $ctx);

            // Pilar 4: el mapa ya se calculó arriba; aquí va su interpretación (IA, no-fatal, solo cargo).
            // En cargos deportivos y del Club la interpretación ya viene en el informe
            // principal (una llamada menos: el límite de Groq es por minuto).
            $interpretacionMapa = match (true) {
                $esPruebaGeneral => null,
                $ampliado        => $this->texto($data['interpretacion_mapa'] ?? null),
                default          => $this->interpretarMapa($cargo, $mapa, $ctx),
            };

            // Cargos deportivos: a qué grupos reales del Club podría ir (no-fatal).
            $asignacion = $deportivo
                ? $this->asignarEquipos($evaluado, $cargo, $ctx, $porEtapa, $data, $arquetipo)
                : null;
            $extras = $deportivo ? array_filter([
                'arquetipo'            => $arquetipo,
                'lectura_arquetipo'    => $this->texto($data['lectura_arquetipo'] ?? null),
                'etapa_recomendada'    => $this->texto($data['etapa_recomendada'] ?? null),
                'encaje_por_etapa'     => $porEtapa,
                'preguntas_entrevista' => $this->lista($data['preguntas_entrevista'] ?? null),
                'plan_induccion'       => $this->lista($data['plan_induccion'] ?? null),
                'alertas'              => $this->lista($data['alertas'] ?? null),
            ], fn ($v) => $v !== null) : null;
            if ($club) {
                $extras = array_filter([
                    'preguntas_entrevista' => $this->lista($data['preguntas_entrevista'] ?? null),
                    'plan_induccion'       => $this->lista($data['plan_induccion'] ?? null),
                    'alertas'              => $this->lista($data['alertas'] ?? null),
                ], fn ($v) => $v !== null);
            }
            if ($nivel) {
                $extras = array_filter([
                    'nivel'             => $nivel,
                    'lectura_nivel'     => $this->texto($data['lectura_nivel'] ?? null),
                    'domina'            => $this->lista($data['domina'] ?? null),
                    'que_mejorar'       => $this->queMejorar($data['que_mejorar'] ?? null),
                    'plan_aprendizaje'  => $this->lista($data['plan_aprendizaje'] ?? null),
                    'tareas_primer_mes' => $this->lista($data['tareas_primer_mes'] ?? null),
                    'alertas'           => $this->lista($data['alertas'] ?? null),
                ], fn ($v) => $v !== null);
            }

            // Experiencia del CV (0-100 o null): se usa en la compatibilidad y en el
            // cruce HV+Color de la Prueba General.
            $expRaw  = $data['puntaje_experiencia'] ?? null;
            $experiencia = is_numeric($expRaw) ? max(0, min(100, (int) $expRaw)) : null;

            // Modo "Prueba General": si las opciones situacionales traen color, la IA
            // determina hacia qué roles/áreas proyectar al candidato y de cuáles alejarlo.
            [$perfilGeneral, $coloresPerfil] = $this->perfilGeneral($sesion, $evaluado, $cargo, $experiencia);

            // Módulo de empleados internos (movilidad interna): usa Desempeño (KPI) en vez del CV.
            [$movilidadInterna, $compatibilidadInterna] = $this->movilidadInterna($evaluado, $coloresPerfil, $area);

            // Compatibilidad con el cargo (0-100): pondera cognitivo vs umbral del cargo,
            // experiencia del CV (puede compensar el puntaje) y alertas situacionales críticas.
            $umbral  = max(1, (int) ($perfilDatos['cognitivo_min'] ?? 50));
            $cogComp = $cogScore !== null ? min(100, $cogScore / $umbral * 100) : 50;
            $expComp = $experiencia ?? 50;
            // Frases completas: con solo "critico" contaba "le falta mando en los
            // momentos críticos" como una falta grave.
            $respuestas = $sesion->situacionalRespuestas;
            $graves  = $respuestas->filter(fn ($r) => preg_match('/\b(riesgo critico|falta etica|grave)\b/', Str::lower(Str::ascii((string) $r->rasgo_personalidad_snapshot))));
            $ordenes = $graves->toBase()->map(fn ($r) => $r->situacion?->orden)->filter();
            // En cargos con menores también cuenta lo que el diagnóstico marcó como
            // crítico (p. ej. minimizar una molestia de un menor): si no, el informe
            // decía "No se recomienda" con una compatibilidad de 95.
            if ($ampliado) {
                $ordenes = $ordenes->merge(collect($diagnosticos ?? [])
                    ->filter(fn ($d) => Str::lower(Str::ascii((string) ($d['nivel_de_alerta'] ?? ''))) === 'critico')
                    ->pluck('orden'));
            }
            $crit    = max($graves->count(), $ordenes->unique()->count());
            $sitComp = $respuestas->count() > 0 ? max(0, 100 - ($crit / $respuestas->count() * 100)) : 70;
            // Pesos y tope los define Administración en Ajustes (25-nov); el informe
            // guarda con cuáles se calculó, para que siga siendo comparable.
            $pesos = Compatibilidad::pesos();
            $tope  = Compatibilidad::tope();
            $compatibilidad = (int) round(($pesos['cognitivo'] * $cogComp + $pesos['experiencia'] * $expComp + $pesos['situacional'] * $sitComp) / 100);
            $extras = (array) $extras + ['compat_pesos' => $pesos, 'compat_tope' => $tope];
            // En cargos con menores, una sola respuesta de riesgo crítico o falta
            // ética es excluyente: la compatibilidad no puede verse alta (antes
            // un "No se recomienda" podía salir con 79).
            if ($ampliado && $crit > 0 && $compatibilidad > $tope) {
                $compatibilidad = $tope;
                $extras['compat_topada'] = $crit;
            }

            // La IA a veces devuelve listas donde se pidió texto: se normaliza todo
            // a texto antes de guardar (una lista en una columna de texto rompía el guardado).
            foreach (['ajuste_competencias', 'analisis_cv', 'aptitud_cargo', 'fortalezas', 'areas_desarrollo',
                      'estilo_trabajo', 'manejo_presion', 'relaciones_interpersonales',
                      'liderazgo_y_toma_decisiones', 'recomendacion_final'] as $campo) {
                $data[$campo] = $this->texto($data[$campo] ?? null);
            }

            $reporte->update([
                'asignacion_equipos'           => $asignacion,
                'extras_ia'                    => $extras,
                'ajuste_competencias'          => $data['ajuste_competencias'] ?? null,
                'analisis_cv'                  => $data['analisis_cv'] ?? null,
                'puntaje_experiencia'          => $experiencia,
                'compatibilidad'               => $compatibilidad,
                'diagnosticos_situacionales'   => $diagnosticos,
                'mapa_talento'                 => $mapa,
                'interpretacion_mapa'          => $interpretacionMapa,
                'perfil_general'               => $perfilGeneral,
                'colores_perfil'               => $coloresPerfil,
                'movilidad_interna'            => $movilidadInterna,
                'compatibilidad_interna'       => $compatibilidadInterna,
                'aptitud_cargo'                => $data['aptitud_cargo'] ?? null,
                'fortalezas'                   => $data['fortalezas'] ?? null,
                'areas_desarrollo'             => $data['areas_desarrollo'] ?? null,
                'estilo_trabajo'               => $data['estilo_trabajo'] ?? null,
                'manejo_presion'               => $data['manejo_presion'] ?? null,
                'relaciones_interpersonales'   => $data['relaciones_interpersonales'] ?? null,
                'liderazgo_y_toma_decisiones'  => $data['liderazgo_y_toma_decisiones'] ?? null,
                'recomendacion_final'          => $data['recomendacion_final'] ?? null,
                'estado'                       => 'completed',
                'generado_at'                  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('ReporteIAService error: ' . $e->getMessage());
            $reporte->update(['estado' => 'failed']);
        }
    }

    /**
     * Pilar 3 — Para cada situación respondida en Fase 3, genera un diagnóstico
     * conductual, un nivel de alerta (Bajo/Medio/Crítico) y una ruta de
     * capacitación (microlearning). Devuelve un arreglo o null si falla.
     */
    private function diagnosticosSituacionales($sesion, string $area, ?string $cargo, array $ctx): ?array
    {
        try {
            $items = $sesion->situacionalRespuestas->map(fn ($r) => [
                'orden'     => $r->situacion->orden,
                'enunciado' => $r->situacion->enunciado,
                'opcion'    => $r->opcion->letra,
                'registro'  => $r->rasgo_personalidad_snapshot,
            ])->values();

            if ($items->isEmpty()) {
                return null;
            }

            $lista = $items->map(fn ($i) =>
                "Situación {$i['orden']} | Opción elegida: {$i['opcion']} | Registro: {$i['registro']}\nEnunciado: {$i['enunciado']}"
            )->join("\n\n");

            $system = <<<PROMPT
{$ctx['evaluador']} {$ctx['organizacion']}
Procesas las respuestas de un candidato en la "Fase 3: Situaciones Críticas" y, POR CADA situación, generas un diagnóstico conductual y una ruta de capacitación (microlearning) personalizada.

REGLAS:
1. Analiza el "Registro" de cada situación para identificar fortalezas latentes o brechas críticas.
2. Si el Registro indica "Riesgo Crítico" o "Falta Ética", el "nivel_de_alerta" DEBE ser "Crítico".
3. La capacitación debe ser microlearning: módulos cortos, prácticos y aplicables al cargo ({$cargo}).
4. Tono profesional, constructivo y equilibrado.

Responde ÚNICAMENTE con un JSON válido (sin texto adicional, sin markdown) con esta forma exacta:
{
  "diagnosticos": [
    {
      "orden": <número de la situación>,
      "diagnostico_conductual": "Análisis breve (máx 3 líneas) de cómo se comporta ante este problema.",
      "nivel_de_alerta": "Bajo | Medio | Crítico",
      "ruta_capacitacion_recomendada": {
        "nombre_modulo": "Nombre del curso corto",
        "objetivo_aprendizaje": "Qué habilidad desarrolla",
        "duracion_estimada": "Tiempo (ej. 15 minutos)"
      }
    }
  ]
}
Incluye un objeto por cada situación recibida, en el mismo orden.
PROMPT;

            $user = "Cargo: {$cargo}\nÁrea evaluada: {$area}\n\nSITUACIONES RESPONDIDAS:\n\n{$lista}\n\nGenera el arreglo de diagnósticos en JSON.";

            $response = $this->chat($system, $user, 0.3, 1800, true, 'low');

            if ($response->failed()) {
                Log::warning('Diagnóstico situacional: Groq falló — ' . $response->status());
                return null;
            }

            $content = $response->json('choices.0.message.content');
            preg_match('/\{[\s\S]*\}/u', (string) $content, $m);
            $parsed = json_decode($m[0] ?? (string) $content, true);

            $diagnosticos = $parsed['diagnosticos'] ?? null;

            return is_array($diagnosticos) && $diagnosticos !== [] ? $diagnosticos : null;
        } catch (\Throwable $e) {
            Log::warning('Diagnóstico situacional error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Pilar 4 — Interpretación estratégica del mapa de talento: detecta talento
     * oculto y sugiere rutas de carrera. Devuelve texto o null si falla (no-fatal).
     */
    private function interpretarMapa(string $cargo, array $mapa, array $ctx): ?string
    {
        try {
            // Con la etiqueta legible, no con la clave interna ("Pedagogia_Formacion").
            $defs = MapaTalentoService::definiciones($mapa);
            $porcentajes = collect($mapa)->map(fn ($v, $k) => '  ' . ($defs[$k][0] ?? $k) . ": {$v}%")->join("\n");

            $system = <<<PROMPT
Actúas como un Consultor de Estrategia de Talento. {$ctx['organizacion']}
Recibes los porcentajes de afinidad de un candidato en varias macro-competencias y redactas una interpretación que detecte talento oculto y sugiera rutas de desarrollo.

REGLAS (máximo 4 líneas):
1. Identifica las 2 competencias con mayor porcentaje y valida si coinciden con lo que exige el cargo postulado.
2. Si lo central del cargo sale bajo pero otras competencias son altas, destaca el "Talento Oculto".
3. Sugiere explícitamente a qué otros roles podría proyectarse (ej. {$ctx['ejemplos_roles']}).

Responde ÚNICAMENTE con un JSON válido: {"interpretacion_mapa_talento": "TEXTO"}
PROMPT;

            $user = "Cargo postulado: {$cargo}\n\nPorcentajes de afinidad:\n{$porcentajes}\n\nGenera la interpretación en JSON.";

            $response = $this->chat($system, $user, 0.4, 600);

            if ($response->failed()) {
                Log::warning('Interpretación mapa: Groq falló tras reintentos — ' . $response->status());
                return null;
            }

            $content = $response->json('choices.0.message.content');
            preg_match('/\{[\s\S]*\}/u', (string) $content, $m);
            $parsed = json_decode($m[0] ?? (string) $content, true);

            return $parsed['interpretacion_mapa_talento'] ?? null;
        } catch (\Throwable $e) {
            Log::warning('Interpretación mapa error: ' . $e->getMessage());
            return null;
        }
    }

    private function esRiesgo(string $color): bool
    {
        return str_contains(Str::lower(Str::ascii($color)), 'riesgo critico');
    }

    /** Limpia texto libre devuelto por la IA (quita bloques markdown y espacios sobrantes). */
    private function limpiarTexto(?string $texto): ?string
    {
        $t = trim((string) $texto);
        $t = preg_replace('/^```[a-zA-Z]*\s*|\s*```$/m', '', $t); // fences ```...```
        $t = trim($t);
        return $t === '' ? null : $t;
    }

    private function nivelAfinidad(int $pct): string
    {
        return match (true) {
            $pct >= 80 => 'Muy Alta',
            $pct >= 65 => 'Alta',
            $pct >= 50 => 'Moderada',
            $pct >= 30 => 'Baja',
            default    => 'Muy Baja',
        };
    }

    /** Arquetipos: pares de colores ambos en Afinidad Alta (>=65%). */
    private function detectarArquetipos(array $afinidad): array
    {
        $par = fn (string $a, string $b) => ($afinidad[$a] ?? 0) >= 65 && ($afinidad[$b] ?? 0) >= 65;
        $arq = [];
        if ($par('Azul', 'Morado'))      $arq[] = 'Estratega de Procesos / Mejora Continua (Azul + Morado)';
        if ($par('Turquesa', 'Rojo'))    $arq[] = 'Comandante de Operaciones / Logística Crítica (Turquesa + Rojo)';
        if ($par('Amarillo', 'Naranja')) $arq[] = 'Líder Transformacional / Facilitador de Cambio (Amarillo + Naranja)';
        if ($par('Verde', 'Azul'))       $arq[] = 'Auditor Estructural / Controller Técnico (Verde + Azul)';
        return $arq;
    }

    /**
     * Prueba General — Descubrimiento de talento (docs/PRUEBAS GENERALES + Especificación).
     * Afinidad por color = (veces elegido / veces disponible) * 100. Aplica 5 niveles,
     * detecta arquetipos (cruces de colores >=65%), señales de riesgo y el cruce HV+Color,
     * y la IA redacta los 3 bloques (Proyección / Potencial de desarrollo / Restricciones).
     *
     * @return array{0: ?string, 1: ?array}
     */
    private function perfilGeneral($sesion, $evaluado, string $cargo, ?int $experiencia): array
    {
        try {
            $picks = $sesion->situacionalRespuestas->map(fn ($r) => [
                'orden' => $r->situacion->orden,
                'color' => $r->opcion->color,
                'rol'   => $r->opcion->rol_sugerido,
            ])->filter(fn ($x) => ! empty($x['color']))->values();

            if ($picks->isEmpty()) {
                return [null, null]; // no es una prueba general (opciones sin color)
            }

            // MÁXIMO por color = nº de situaciones del cuestionario que ofrecen ese color.
            $cid = $evaluado->inviteLink?->cuestionario_situacional_id;
            $maxPorColor = [];
            if ($cid) {
                $situaciones = \App\Models\SituacionalSituacion::where('cuestionario_id', $cid)->with('opciones')->get();
                foreach ($situaciones as $s) {
                    foreach ($s->opciones as $o) {
                        if (! $o->color || $this->esRiesgo($o->color)) continue;
                        $maxPorColor[$o->color] = ($maxPorColor[$o->color] ?? 0) + 1;
                    }
                }
            }

            // Elegidos por color + banderas de riesgo.
            $elegidos = [];
            $flags = 0;
            foreach ($picks as $p) {
                if ($this->esRiesgo($p['color'])) { $flags++; continue; }
                $elegidos[$p['color']] = ($elegidos[$p['color']] ?? 0) + 1;
            }

            // Afinidad % = elegido / máximo disponible (o share del total si no hay máximo).
            $totalPicks = $picks->count();
            $afinidad = [];
            foreach ($elegidos as $color => $n) {
                $max = $maxPorColor[$color] ?? null;
                $afinidad[$color] = $max ? (int) round($n / $max * 100) : (int) round($n / $totalPicks * 100);
            }
            arsort($afinidad);

            $arquetipos = $this->detectarArquetipos($afinidad);

            $listaColores  = collect($afinidad)->map(fn ($p, $c) => "  - {$c}: {$p}% (Afinidad {$this->nivelAfinidad($p)})")->join("\n");
            $rolesElegidos = $picks->map(fn ($x) => "  - Situación {$x['orden']}: color {$x['color']} → rol sugerido: {$x['rol']}")->join("\n");
            $arqTxt        = $arquetipos ? implode('; ', $arquetipos) : 'Ninguno (no hay dos colores en Afinidad Alta simultánea).';
            $expTxt        = is_null($experiencia) ? 'No disponible (CV no legible o sin experiencia).' : "{$experiencia}/100";
            $riesgoTxt     = $flags >= 2
                ? "ALERTA: {$flags} señales de RIESGO CRÍTICO — activa el bloque de Restricciones."
                : "Señales de riesgo crítico: {$flags}.";

            $system = <<<PROMPT
Eres un Consultor de Estrategia de Talento. A partir de una "Prueba General" donde el candidato resolvió situaciones de varias áreas, generas un informe de talento MATIZADO (nunca binario). Cada color es una competencia. Niveles de afinidad: >=80 Muy Alta, 65-79 Alta, 50-64 Moderada, 30-49 Baja, <30 Muy Baja.

Redacta el informe con EXACTAMENTE estas secciones:
1. "Rol que más encaja:" — el rol/área más compatible según sus colores dominantes y los roles sugeridos (menciona roles reales, ej. KAM, Analista Financiero, Inspector de Calidad).
2. "Arquetipo estratégico:" — si se detectaron arquetipos (cruces de colores), explícalos y su implicación; si no hay, dilo brevemente.
3. "Bloque A — Áreas de proyección destacadas:" — colores con Afinidad Alta o Muy Alta (>=65%): hacia qué áreas/roles proyectarlo y por qué.
4. "Bloque B — Potencial de desarrollo:" — colores en Afinidad Moderada (50-64%): redáctalo SIN absolutos, como potencial que requiere entrenamiento/mentoría.
5. "Bloque C — Restricciones de compatibilidad:" — colores en Muy Baja (<30%) o si hay señales de riesgo: nombra áreas que NO se recomiendan (rigor/manejo crítico) de forma matizada.
6. "Cruce Hoja de Vida + Conducta:" aplica: (A) Validación empírica si experiencia >=70 y el color del área >=65; (B) Potencial si experiencia >=70 y color 50-64; (C) Habilidad oculta / pivotaje si experiencia <50 pero hay un arquetipo >=65. Si no hay CV, indícalo.

Responde EN TEXTO PLANO en español (sin JSON ni bloques de código markdown), con las secciones anteriores claramente separadas por saltos de línea.
PROMPT;

            $user = "Etiqueta del proceso: {$cargo}\nPuntaje de experiencia del CV (Match HV): {$expTxt}\n\nAFINIDAD POR COLOR (competencias):\n{$listaColores}\n\nArquetipos detectados: {$arqTxt}\n{$riesgoTxt}\n\nROLES SUGERIDOS por sus respuestas:\n{$rolesElegidos}\n\nGenera el informe de talento en texto plano.";

            $response = $this->chat($system, $user, 0.4, 2200);

            if ($response->failed()) {
                Log::warning('Perfil general: Groq falló tras reintentos — ' . $response->status());
                return [null, $afinidad];
            }

            return [$this->limpiarTexto($response->json('choices.0.message.content')), $afinidad];
        } catch (\Throwable $e) {
            Log::warning('Perfil general error: ' . $e->getMessage());
            return [null, null];
        }
    }

    /**
     * Módulo de Movilidad Interna y Auditoría de Talento (empleados activos).
     * Solo aplica si el proceso es interno (es_interno), el empleado tiene Desempeño (KPI)
     * y hay afinidad por color. Compatibilidad Interna = Desempeño×0.5 + Afinidad×0.5.
     * La IA activa 3 casos: Plan de Sucesión, Reubicación Estratégica y DNC.
     *
     * @return array{0: ?string, 1: ?int}
     */
    private function movilidadInterna($evaluado, ?array $afinidad, string $area): array
    {
        try {
            $interno   = (bool) ($evaluado->inviteLink?->es_interno);
            $desempeno = $evaluado->desempeno_kpi;

            if (! $interno || is_null($desempeno) || empty($afinidad)) {
                return [null, null];
            }

            $desempeno = max(0, min(100, (int) $desempeno));
            $afinTop   = (int) max($afinidad); // afinidad representativa (competencia más fuerte)
            $compat    = (int) round($desempeno * 0.5 + $afinTop * 0.5);
            $arquetipos = $this->detectarArquetipos($afinidad);

            $listaColores = collect($afinidad)->map(fn ($p, $c) => "  - {$c}: {$p}% (Afinidad {$this->nivelAfinidad($p)})")->join("\n");
            $arqTxt       = $arquetipos ? implode('; ', $arquetipos) : 'Ninguno (no hay dos colores en Afinidad Alta simultánea).';

            $system = <<<PROMPT
Eres consultor de talento. El evaluado es un EMPLEADO ACTIVO de la organización. Redacta un informe de MOVILIDAD INTERNA para gerencia, activando SOLO los bloques cuya condición se cumpla (si ninguno aplica plenamente, entrega la mejor lectura del caso). Niveles de afinidad: >=80 Muy Alta, 65-79 Alta, 50-64 Moderada, 30-49 Baja, <30 Muy Baja.

BLOQUES (con sus condiciones exactas):
1. "Plan de Sucesión y Promoción (High Potential)" — CONDICIÓN: Desempeño actual >= 80 Y existe un arquetipo cruzado con ambos colores >= 75%. Texto: cataloga como talento de alto potencial e indica indexarlo en el plan de sucesión para liderazgo o coordinación de área.
2. "Reubicación Estratégica (empleado correcto en el lugar equivocado)" — CONDICIÓN: Desempeño actual < 70 Y hay una afinidad >= 75% en un color asociado a OTRA área distinta a su cargo actual. Texto: sugiere un movimiento horizontal (pivoteo estratégico) nombrando esa área.
3. "Diagnóstico de Necesidades de Capacitación (DNC)" — CONDICIÓN: buen desempeño pero un color clave está en Afinidad Moderada (50-64%). Texto: recomienda priorizar capacitación en esa competencia.

Usa tono estratégico y menciona áreas/roles reales.
Responde EN TEXTO PLANO en español (sin JSON ni markdown), con los bloques que apliquen separados por saltos de línea.
PROMPT;

            $user = "Empleado interno.\nÁrea/cargo actual: {$area}\nDesempeño real (KPI): {$desempeno}/100\nCompatibilidad Interna (Desempeño×0.5 + Afinidad×0.5): {$compat}/100\n\nAFINIDAD POR COLOR (competencias):\n{$listaColores}\n\nArquetipos detectados (≥65%): {$arqTxt}\n\nGenera el informe de movilidad interna en texto plano.";

            $response = $this->chat($system, $user, 0.4, 1600);

            if ($response->failed()) {
                Log::warning('Movilidad interna: Groq falló tras reintentos — ' . $response->status());
                return [null, $compat];
            }

            return [$this->limpiarTexto($response->json('choices.0.message.content')), $compat];
        } catch (\Throwable $e) {
            Log::warning('Movilidad interna error: ' . $e->getMessage());
            return [null, null];
        }
    }
}
