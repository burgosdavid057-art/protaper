<?php

namespace App\Services\HojasVida;

/**
 * Groq pidió esperar (429: cupo de tokens por minuto agotado). No es un
 * fallo de la hoja de vida: vuelve a la cola y se reintenta en `$segundos`.
 */
class LimiteGroqException extends \RuntimeException
{
    public function __construct(public readonly float $segundos)
    {
        parent::__construct("Groq pidió esperar {$segundos} s");
    }
}
