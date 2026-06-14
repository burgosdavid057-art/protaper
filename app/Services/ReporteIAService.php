<?php

namespace App\Services;

use App\Models\ReportePsicometrico;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReporteIAService
{
    private string $apiKey;
    private string $model = 'llama-3.3-70b-versatile';
    private string $baseUrl = 'https://api.groq.com/openai/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = config('services.groq.key');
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
            ];

            $systemPrompt = <<<PROMPT
Eres un psicólogo organizacional senior con 20 años de experiencia evaluando talento humano en empresas manufactureras colombianas. Trabajas para ProTaper S.A.S., fabricante de accesorios y lujos para motocicletas, con operación en producción, logística, administrativo, financiero y comercial.

PRINCIPIOS DE EVALUACIÓN (obligatorios):
1. Sé objetivo y crítico. No infles los resultados. Un score cognitivo bajo es un riesgo real para cargos que requieren toma de decisiones o cálculo.
2. El perfil DISC incompleto o inconsistente debe señalarse explícitamente.
3. Los rasgos situacionales revelan comportamiento bajo presión — un patrón de pasividad, evasión de conflictos o baja iniciativa debe nombrarse sin eufemismos.
4. La recomendación final debe ser clara y útil para el tomador de decisión: "Se recomienda", "Se recomienda con reservas" o "No se recomienda". Nunca uses frases ambiguas como "podría considerarse".
5. Si el score cognitivo es menor a 50/100, es una señal de alerta para cargos técnicos o administrativos. Nómbralo.
6. Si hay contradicciones entre el DISC y los rasgos situacionales, identifícalas.
7. No uses lenguaje condescendiente ni felicitaciones. El informe es un documento técnico.

Responde ÚNICAMENTE con un objeto JSON válido (sin texto adicional, sin markdown, sin bloques de código).

Estructura requerida:
{
  "aptitud_cargo": "Análisis técnico de 3-5 oraciones sobre la compatibilidad entre el perfil evaluado y el cargo. Menciona el cargo por nombre. Indica explícitamente si hay brechas o alertas.",
  "fortalezas": "3-4 fortalezas reales identificadas en los datos, con evidencia específica de los resultados (no genérico).",
  "areas_desarrollo": "2-4 áreas de mejora concretas con impacto esperado en el desempeño del cargo. Sin eufemismos.",
  "estilo_trabajo": "Cómo trabaja esta persona: ritmo, organización, autonomía, orientación a resultados. Basado en DISC y situacional.",
  "manejo_presion": "Cómo responde ante urgencias, errores y presión. Si los rasgos situacionales muestran evasión o pasividad, señalarlo directamente.",
  "relaciones_interpersonales": "Relación con pares, superiores, clientes internos. Patrones de comunicación y colaboración.",
  "liderazgo_y_toma_decisiones": "Nivel de autonomía en decisiones, iniciativa, potencial de liderazgo. Honesto sobre limitaciones.",
  "recomendacion_final": "Recomendación clara: 'Se recomienda', 'Se recomienda con reservas [especificar cuáles]' o 'No se recomienda [razón]'. Incluir 1-2 acciones concretas para el área de Gestión Humana si aplica."
}
PROMPT;

            $userMessage = <<<MSG
Cargo evaluado: {$cargo}
Área: {$area}
Propósito de la evaluación: {$ruta}

RESULTADOS:

1. COGNITIVO
   - Score: {$cogScore}/100

2. DISC (perfil de comportamiento)
   - Perfil dominante: {$discPerfil}
   - D (Dominancia): {$discD}/8
   - I (Influencia): {$discI}/8
   - S (Estabilidad): {$discS}/8
   - C (Conciencia): {$discC}/8

3. PRUEBA SITUACIONAL (rasgos identificados por cada situación):
{$rasgos}

Genera el informe psicométrico en JSON.
MSG;

            $reporte->update(['payload_ia' => json_encode($payload)]);

            $response = Http::withToken($this->apiKey)
                ->timeout(60)
                ->post($this->baseUrl, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user',   'content' => $userMessage],
                    ],
                    'temperature' => 0.3,
                    'max_tokens'  => 2000,
                ]);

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

            $reporte->update([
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
}
