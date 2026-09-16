<?php

namespace App\Services;

use App\Models\ReportePsicometrico;
use App\Services\CvTextoService;
use App\Services\MapaTalentoService;
use App\Services\PerfilCargoService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReporteIAService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl = 'https://api.groq.com/openai/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = (string) config('services.groq.key');
        // Groq retiró `llama-3.3-70b-versatile` (sep-2026): el modelo va en .env
        // para que el próximo retiro no exija tocar código.
        $this->model  = (string) config('services.groq.model', 'openai/gpt-oss-120b');
    }

    /**
     * Una llamada a Groq. Reintenta ante rate-limit (429) o errores transitorios.
     *
     * Los modelos gpt-oss RAZONAN antes de responder y ese razonamiento gasta
     * del mismo cupo de tokens: con el tope de antes cortaban el JSON a la
     * mitad. Por eso se suma un margen y se sube el timeout.
     */
    private function chat(string $system, string $user, float $temperatura, int $maxTokens): \Illuminate\Http\Client\Response
    {
        $razona = str_starts_with($this->model, 'openai/gpt-oss');

        $cuerpo = [
            'model'       => $this->model,
            'messages'    => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user],
            ],
            'temperature' => $temperatura,
            'max_tokens'  => $razona ? $maxTokens + 4000 : $maxTokens,
        ];
        if ($razona) {
            $cuerpo['reasoning_effort'] = (string) config('services.groq.reasoning_effort', 'medium');
        }

        return Http::withToken($this->apiKey)
            ->timeout($razona ? 120 : 60)
            ->retry(3, 2500, throw: false)
            ->post($this->baseUrl, $cuerpo);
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

            $rasgos = $sesion->situacionalRespuestas->map(
                fn($r) => "- Situación {$r->situacion->orden}: {$r->rasgo_personalidad_snapshot}"
            )->join("\n");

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

            // Texto del CV (si se puede extraer) para que la IA valore la experiencia.
            $cvTexto = app(CvTextoService::class)->extraer($evaluado->cv_path);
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
  "recomendacion_final": "Recomendación clara: 'Se recomienda', 'Se recomienda con reservas [especificar cuáles]' o 'No se recomienda [razón]'. Incluir 1-2 acciones concretas para {$ctx['destinatario']} si aplica."
}
PROMPT;

            // El DISC es de elección forzada: los cuatro ejes se reparten los bloques.
            $discTotal    = (int) $discD + (int) $discI + (int) $discS + (int) $discC;
            $discEsperado = $discTotal > 0 ? rtrim(rtrim(number_format($discTotal / 4, 1, '.', ''), '0'), '.') : '0';

            $userMessage = <<<MSG
Cargo evaluado: {$cargo}
Área: {$area}
Propósito de la evaluación: {$ruta}

{$perfilBloque}

RESULTADOS:

1. COGNITIVO
   - Score: {$cogScore}/100

2. DISC (perfil de comportamiento)
   - Perfil dominante: {$discPerfil}
   - Reparto de las {$discTotal} elecciones "me describe MÁS" entre los cuatro ejes:
     D (Dominancia) {$discD} · I (Influencia) {$discI} · S (Estabilidad) {$discS} · C (Conciencia) {$discC}
   - Cómo leerlo: en cada bloque se elige UNA palabra, así que los ejes COMPITEN y suman {$discTotal}. Lo esperable al azar es {$discEsperado} por eje: por encima es un eje ALTO y por debajo, BAJO. Un eje con 3 de 8 ya es alto; no lo leas como "3 sobre 8 = bajo".

3. PRUEBA SITUACIONAL (rasgos identificados por cada situación):
{$rasgos}

{$cvBloque}

Recuerda: evalúa estos resultados CONTRA el perfil requerido del cargo y considera la experiencia del CV.
Genera el informe psicométrico en JSON.
MSG;

            $reporte->update(['payload_ia' => json_encode($payload)]);

            $response = $this->chat($systemPrompt, $userMessage, 0.3, 2000);

            if ($response->failed()) {
                throw new \Exception('Groq API error: ' . $response->body());
            }

            $content = $response->json('choices.0.message.content');
            $reporte->update(['respuesta_ia_raw' => $content]);

            // Extraer JSON de la respuesta (puede tener texto extra)
            preg_match('/\{[\s\S]*\}/u', $content, $matches);
            $data = json_decode($matches[0] ?? $content, true);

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

            // Pilar 4: mapa de talento cruzado (determinístico) + interpretación (IA, no-fatal, solo cargo).
            $mapa = app(MapaTalentoService::class)->calcular(
                $cogScore !== null ? (int) round($cogScore) : null,
                ['D' => (int) $discD, 'I' => (int) $discI, 'S' => (int) $discS, 'C' => (int) $discC],
                $area,
                $sesion->situacionalRespuestas->pluck('rasgo_personalidad_snapshot')->filter()->values()->all(),
                $cargo
            );
            $interpretacionMapa = $esPruebaGeneral ? null : $this->interpretarMapa($cargo, $mapa, $ctx);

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
            $regs    = $sesion->situacionalRespuestas->pluck('rasgo_personalidad_snapshot');
            $crit    = $regs->filter(fn ($r) => Str::contains(Str::lower(Str::ascii((string) $r)), ['critico', 'falta etica', 'grave', 'riesgo critico']))->count();
            $sitComp = $regs->count() > 0 ? max(0, 100 - ($crit / $regs->count() * 100)) : 70;
            $compatibilidad = (int) round(0.40 * $cogComp + 0.35 * $expComp + 0.25 * $sitComp);

            $reporte->update([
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

            $response = $this->chat($system, $user, 0.3, 2000);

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
