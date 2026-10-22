<?php

namespace App\Services;

use Illuminate\Http\Client\Response;

/**
 * Lo que necesitan los informes y el análisis de hojas de vida de un modelo de
 * lenguaje. Hay dos: GroqClient y ClaudeClient; cuál se usa lo decide
 * `IA_PROVEEDOR` en el .env (AppServiceProvider).
 *
 * Las dos devuelven la respuesta con la forma de Groq (`choices.0.message.content`)
 * y el mismo código HTTP, así quien llama no sabe cuál respondió: un 429 trae
 * `retry-after` y GroqClient::segundosDeEspera() sirve para ambos.
 */
interface ClienteIA
{
    /** Modelo que queda anotado en el informe. */
    public function modelo(): string;

    /**
     * @param float $esperaMaxima Segundos que se toleran esperando ante un 429
     *        antes de devolver la respuesta tal cual (0 desde el navegador).
     */
    public function chat(
        string $system,
        string $user,
        float $temperatura,
        int $maxTokens,
        bool $json = false,
        ?string $esfuerzo = null,
        float $esperaMaxima = 150,
    ): Response;

    /** @param string $dataUrl `data:image/jpeg;base64,...` */
    public function vision(
        string $modelo,
        string $prompt,
        string $dataUrl,
        int $maxTokens = 500,
        bool $json = true,
        float $esperaMaxima = 150,
    ): Response;
}
