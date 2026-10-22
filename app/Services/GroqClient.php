<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Cliente de Groq compartido por los informes psicométricos y el análisis de
 * hojas de vida. Concentra lo aprendido en producción:
 *
 *  - Los modelos gpt-oss RAZONAN antes de responder y ese razonamiento gasta
 *    del mismo cupo de tokens: con un tope justo cortaban el JSON a la mitad.
 *    Por eso se suma un margen y se sube el timeout.
 *  - Groq descuenta `max_tokens` del cupo por minuto ANTES de responder y
 *    rechaza ("Request too large") una petición cuyo texto + `max_tokens` pase
 *    del límite del plan (8000 TPM en el gratuito). Ver topeRespuesta().
 *  - Ante un 429 se espera lo que Groq indica y se reintenta; ante un 5xx, una
 *    pausa corta.
 */
class GroqClient implements ClienteIA
{
    private const URL = 'https://api.groq.com/openai/v1/chat/completions';

    private string $apiKey;
    private string $modelo;

    public function __construct()
    {
        $this->apiKey = (string) config('services.groq.key');
        // Groq retiró `llama-3.3-70b-versatile` (sep-2026): el modelo va en .env
        // para que el próximo retiro no exija tocar código.
        $this->modelo = (string) config('services.groq.model', 'openai/gpt-oss-120b');
    }

    public function modelo(): string
    {
        return $this->modelo;
    }

    /**
     * Una llamada de texto.
     *
     * @param float $esperaMaxima Segundos que se toleran esperando a Groq ante
     *        un 429 antes de devolver la respuesta tal cual. 150 sirve cuando la
     *        llamada corre después de responder al usuario; desde una petición
     *        del navegador conviene 0 y que el navegador reintente.
     */
    public function chat(
        string $system,
        string $user,
        float $temperatura,
        int $maxTokens,
        bool $json = false,
        ?string $esfuerzo = null,
        float $esperaMaxima = 150,
    ): Response {
        $razona = str_starts_with($this->modelo, 'openai/gpt-oss');

        $cuerpo = [
            'model'       => $this->modelo,
            'messages'    => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user],
            ],
            'temperature' => $temperatura,
            'max_tokens'  => self::topeRespuesta($system . $user, $razona ? $maxTokens + 1500 : $maxTokens),
        ];
        if ($razona) {
            // Si el tope quedó corto, razonar poco: si no, el razonamiento se
            // come la respuesta y el JSON llega cortado.
            $cuerpo['reasoning_effort'] = $cuerpo['max_tokens'] < $maxTokens + 1500
                ? 'low'
                : ($esfuerzo ?? (string) config('services.groq.reasoning_effort', 'medium'));
        }
        if ($json) {
            // Modo JSON de Groq: obliga a devolver un objeto válido.
            $cuerpo['response_format'] = ['type' => 'json_object'];
        }

        $enviar = fn (array $c) => $this->enviarConEspera($c, $razona ? 120 : 60, $esperaMaxima);

        $respuesta = $enviar($cuerpo);

        // Si el modelo no acepta el modo JSON, o lo rechaza por un JSON mal
        // formado, se repite sin él: el parseo tolerante de quien llama sigue sirviendo.
        if ($json && $respuesta->status() === 400) {
            unset($cuerpo['response_format']);
            $respuesta = $enviar($cuerpo);
        }

        return $respuesta;
    }

    /**
     * Una llamada con imagen (los modelos gpt-oss no aceptan imágenes: va con
     * un modelo de visión explícito).
     *
     * @param string $dataUrl `data:image/jpeg;base64,...`
     */
    public function vision(
        string $modelo,
        string $prompt,
        string $dataUrl,
        int $maxTokens = 500,
        bool $json = true,
        float $esperaMaxima = 150,
    ): Response {
        $cuerpo = [
            'model'       => $modelo,
            'messages'    => [[
                'role'    => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
                ],
            ]],
            'temperature' => 0.1,
            'max_tokens'  => $maxTokens,
        ];
        if ($json) {
            $cuerpo['response_format'] = ['type' => 'json_object'];
        }

        $respuesta = $this->enviarConEspera($cuerpo, 60, $esperaMaxima);
        if ($json && $respuesta->status() === 400) {
            unset($cuerpo['response_format']);
            $respuesta = $this->enviarConEspera($cuerpo, 60, $esperaMaxima);
        }

        return $respuesta;
    }

    /**
     * Tope de respuesta que cabe en UNA petición. Groq suma el texto enviado +
     * `max_tokens` y rechaza lo que pase del límite por minuto del plan, aunque
     * la respuesta real fuera corta. En producción un informe pidió 8457 con
     * límite 8000.
     *
     * El texto se estima en 1 token cada 3,3 caracteres (en estos prompts se
     * midió ~3,9; se estima a la baja para no quedarse corto) y se deja un
     * margen de 300.
     */
    public static function topeRespuesta(string $texto, int $deseado): int
    {
        $limite = (int) config('services.groq.tpm', 8000) - 300;
        $entrada = (int) ceil(mb_strlen($texto) / 3.3);

        return max(1200, min($deseado, $limite - $entrada));
    }

    /** Segundos que pide Groq antes de reintentar (entre 1 y 45). */
    public static function segundosDeEspera(Response $r): float
    {
        $cabecera = $r->header('retry-after');
        if (is_numeric($cabecera)) {
            return max(1.0, min(45.0, (float) $cabecera + 0.5));
        }
        if (preg_match('/try again in (?:(\d+)m)?([\d.]+)s/i', (string) $r->body(), $m)) {
            return max(1.0, min(45.0, (int) ($m[1] ?? 0) * 60 + (float) $m[2] + 0.5));
        }

        return 10.0;
    }

    /**
     * POST a Groq respetando el límite por minuto: ante un 429 espera lo que
     * Groq indica y reintenta, sin pasar de `$esperaMaxima` segundos en total.
     * Ante un 5xx, reintenta con una pausa corta.
     */
    private function enviarConEspera(array $cuerpo, int $timeout, float $esperaMaxima): Response
    {
        $esperado = 0.0;
        for ($intento = 0; ; $intento++) {
            $r = Http::withToken($this->apiKey)->timeout($timeout)->post(self::URL, $cuerpo);

            if ($r->status() === 429 && $intento < 5) {
                $espera = self::segundosDeEspera($r);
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
}
