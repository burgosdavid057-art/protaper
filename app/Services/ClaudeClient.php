<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Messages\Base64ImageSource;
use Anthropic\Messages\ImageBlockParam;
use Anthropic\Messages\Message;
use Anthropic\Messages\TextBlockParam;
use Anthropic\RequestOptions;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Sleep;
use Psr\Http\Client\ClientInterface;

/**
 * Cliente de Claude (Anthropic) con la misma cara que GroqClient.
 *
 * Diferencias con Groq que se resuelven aquí y no en quien llama:
 *  - Haiku 5.5 piensa siempre (thinking adaptativo) y ese pensamiento sale del
 *    mismo `max_tokens`: se suma un margen para que no corte el JSON.
 *  - No acepta `temperature` distinta de la de fábrica (400): no se envía.
 *  - No hay "modo JSON": se pide en el system y de la respuesta se toma el
 *    objeto { … } (a veces llega entre ```json … ```).
 *  - Los 429 y 5xx los reintenta este cliente, no el SDK, para respetar
 *    `$esperaMaxima` igual que con Groq.
 */
class ClaudeClient implements ClienteIA
{
    /** Margen de tokens para el pensamiento antes de la respuesta. */
    private const MARGEN_PENSAMIENTO = 6000;

    /** Tope sin streaming: más arriba el SDK pide streaming por los timeouts. */
    private const TOPE_TOKENS = 16000;

    private Client $cliente;
    private string $modelo;

    public function __construct(?ClientInterface $transporter = null)
    {
        $this->modelo = (string) config('services.anthropic.model', 'claude-haiku-5-5');
        $this->cliente = new Client(
            apiKey: (string) config('services.anthropic.key'),
            requestOptions: RequestOptions::with(timeout: 120, maxRetries: 0, transporter: $transporter),
            openTelemetry: false,
        );
    }

    public function modelo(): string
    {
        return $this->modelo;
    }

    public function chat(
        string $system,
        string $user,
        float $temperatura,
        int $maxTokens,
        bool $json = false,
        ?string $esfuerzo = null,
        float $esperaMaxima = 150,
    ): Response {
        if ($json) {
            $system .= "\n\nResponde únicamente con un objeto JSON válido, sin texto antes ni después y sin bloques de código.";
        }

        return $this->enviarConEspera([
            'system'   => $system,
            'messages' => [['role' => 'user', 'content' => $user]],
        ], $maxTokens, $json, $esfuerzo, $esperaMaxima);
    }

    /** `$modelo` es el de visión de Groq: Claude ve imágenes con el mismo modelo. */
    public function vision(
        string $modelo,
        string $prompt,
        string $dataUrl,
        int $maxTokens = 500,
        bool $json = true,
        float $esperaMaxima = 150,
    ): Response {
        if (! preg_match('#^data:(image/(?:jpeg|png|gif|webp));base64,(.+)$#s', $dataUrl, $m)) {
            return self::respuesta(400, ['error' => ['message' => 'Imagen no soportada (se espera JPEG, PNG, GIF o WEBP en base64).']]);
        }

        return $this->enviarConEspera([
            'messages' => [[
                'role'    => 'user',
                'content' => [
                    ImageBlockParam::with(source: Base64ImageSource::with(data: $m[2], mediaType: $m[1])),
                    TextBlockParam::with(text: $prompt),
                ],
            ]],
        ], $maxTokens, $json, 'low', $esperaMaxima);
    }

    /**
     * Llama a la API y traduce el resultado a una respuesta con la forma de
     * Groq. Ante un 429 espera lo que pide `retry-after` sin pasar de
     * `$esperaMaxima`; ante un 5xx (o 529, sobrecarga) reintenta dos veces.
     */
    private function enviarConEspera(array $peticion, int $maxTokens, bool $json, ?string $esfuerzo, float $esperaMaxima): Response
    {
        $parametros = $peticion + [
            'model'        => $this->modelo,
            'maxTokens'    => min(self::TOPE_TOKENS, $maxTokens + self::MARGEN_PENSAMIENTO),
            'outputConfig' => ['effort' => $esfuerzo ?? (string) config('services.anthropic.effort', 'medium')],
        ];
        if ($workspace = (string) config('services.anthropic.workspace')) {
            $parametros['workspaceID'] = $workspace;
        }

        $esperado = 0.0;
        for ($intento = 0; ; $intento++) {
            $r = $this->enviar($parametros, $json);

            if ($r->status() === 429 && $intento < 5) {
                $espera = GroqClient::segundosDeEspera($r);
            } elseif ($r->serverError() && $intento < 2) {
                $espera = 3.0;
            } else {
                return $r;
            }

            if ($esperado + $espera > $esperaMaxima) {
                return $r;
            }
            $esperado += $espera;
            Sleep::for((int) ceil($espera * 1000))->milliseconds();
        }
    }

    private function enviar(array $parametros, bool $json): Response
    {
        try {
            $mensaje = $this->cliente->messages->create(...$parametros);
        } catch (APIStatusException $e) {
            $original = $e->response;

            return new Response(new Psr7Response(
                (int) $e->status,
                $original ? $original->getHeaders() : [],
                $original ? (string) $original->getBody() : json_encode(['error' => ['message' => $e->getMessage()]]),
            ));
        } catch (APIConnectionException $e) {
            // Sin respuesta (red o timeout): se trata como un 5xx para reintentar.
            return self::respuesta(503, ['error' => ['message' => 'Sin conexión con la API de Claude: ' . $e->getMessage()]]);
        }

        if ($mensaje->stopReason === 'refusal') {
            return self::respuesta(422, ['error' => ['message' => 'Claude declinó responder esta solicitud.']]);
        }

        $texto = self::texto($mensaje);
        if ($json && preg_match('/\{[\s\S]*\}/u', $texto, $m)) {
            $texto = $m[0];
        }

        return self::respuesta(200, [
            'model'   => $mensaje->model,
            'choices' => [['message' => ['role' => 'assistant', 'content' => $texto], 'finish_reason' => $mensaje->stopReason]],
            'usage'   => ['prompt_tokens' => $mensaje->usage->inputTokens, 'completion_tokens' => $mensaje->usage->outputTokens],
        ]);
    }

    /** Une los bloques de texto (los de pensamiento no se muestran). */
    private static function texto(Message $mensaje): string
    {
        $partes = [];
        foreach ($mensaje->content as $bloque) {
            if ($bloque->type === 'text') {
                $partes[] = $bloque->text;
            }
        }

        return trim(implode("\n", $partes));
    }

    private static function respuesta(int $estado, array $cuerpo): Response
    {
        return new Response(new Psr7Response($estado, ['Content-Type' => 'application/json'], json_encode($cuerpo, JSON_UNESCAPED_UNICODE)));
    }
}
