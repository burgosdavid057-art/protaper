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
        $reporte->update(['estado' => 'processing']);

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
Eres un psicólogo organizacional experto en evaluación de talento humano para la empresa ProTaper, fabricante colombiana de accesorios y lujos para motocicletas (sectores: producción, logística, administrativo, financiero y comercial).

Tu tarea es analizar los resultados psicométricos de un evaluado y generar un informe profesional con 8 indicadores. Responde ÚNICAMENTE con un objeto JSON válido (sin texto adicional, sin markdown).

Estructura requerida:
{
  "aptitud_cargo": "Párrafo de 3-5 oraciones analizando si el perfil del evaluado es compatible con el cargo y área indicados. Menciona específicamente el cargo.",
  "fortalezas": "Párrafo de 3-5 oraciones con las fortalezas clave del evaluado basadas en el perfil DISC y resultados cognitivos.",
  "areas_desarrollo": "Párrafo de 3-5 oraciones con las áreas donde el evaluado necesita crecer o mejorar.",
  "estilo_trabajo": "Párrafo de 2-4 oraciones describiendo cómo trabaja esta persona: ritmo, enfoque, forma de abordar tareas.",
  "manejo_presion": "Párrafo de 2-4 oraciones sobre cómo reacciona esta persona ante situaciones de estrés, urgencia o errores.",
  "relaciones_interpersonales": "Párrafo de 2-4 oraciones sobre cómo se relaciona con equipos, superiores y compañeros.",
  "liderazgo_y_toma_decisiones": "Párrafo de 2-4 oraciones sobre su estilo de tomar decisiones y potencial de liderazgo.",
  "recomendacion_final": "Párrafo de 3-5 oraciones con una recomendación clara para el proceso de {ruta}. Indica si se recomienda para el cargo, con condiciones, o no se recomienda, y por qué."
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
