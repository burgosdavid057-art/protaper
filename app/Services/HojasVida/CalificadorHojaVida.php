<?php

namespace App\Services\HojasVida;

/**
 * Convierte lo que se juzgó de una hoja de vida en puntajes. Es determinista
 * a propósito: la IA dice QUÉ cumple cada criterio (con su evidencia) y los
 * números salen de aquí, con los pesos del instructivo. Así cada puntaje se
 * puede explicar y no depende de la "nota" que se le ocurra al modelo.
 */
class CalificadorHojaVida
{
    public const ESTADOS_GUIA = ['cumple', 'parcial', 'no_cumple', 'no_verificable'];
    public const ESTADOS_PERFIL = ['cumple', 'parcial', 'no_cumple'];

    private const FACTOR = ['cumple' => 1.0, 'parcial' => 0.5, 'no_cumple' => 0.0];

    /**
     * Puntaje 0-100 de la guía. Los criterios "no_verificable" salen del
     * cálculo: no se castiga a la estudiante por lo que el sistema no pudo ver.
     *
     * @param array<string, array{estado: string}> $guia
     * @param array<string, array{peso: int|float}> $criterios config('hojas_vida.criterios_guia')
     */
    public static function puntajeGuia(array $guia, array $criterios): ?int
    {
        $suma = 0.0;
        $pesos = 0.0;
        foreach ($criterios as $clave => $criterio) {
            $estado = $guia[$clave]['estado'] ?? 'no_verificable';
            if (! isset(self::FACTOR[$estado])) {
                continue;
            }
            $peso = (float) ($criterio['peso'] ?? 0);
            $suma += $peso * self::FACTOR[$estado];
            $pesos += $peso;
        }

        return $pesos > 0 ? (int) round($suma / $pesos * 100) : null;
    }

    /**
     * Puntaje 0-100 del ajuste al perfil: promedio de los requisitos ponderado
     * por su peso (principal = 1, deseable = 0,5; sin peso cuenta como 1).
     *
     * @param list<array{estado: string, peso?: float}> $perfil
     */
    public static function puntajePerfil(array $perfil): ?int
    {
        $suma = 0.0;
        $pesos = 0.0;
        foreach ($perfil as $r) {
            $peso = (float) ($r['peso'] ?? 1.0);
            $suma += $peso * (self::FACTOR[$r['estado'] ?? 'no_cumple'] ?? 0.0);
            $pesos += $peso;
        }

        return $pesos > 0 ? (int) round($suma / $pesos * 100) : null;
    }

    /**
     * Un "cumple" cuya propia evidencia dice que no hay evidencia (o que se
     * supone) no es un cumple. Pasó en producción: "Excel: cumple — se asume
     * por ser estudiante universitario, pero no hay evidencia explícita".
     * Solo se aplica a los requisitos del perfil, donde la evidencia es la
     * presencia de algo en la hoja de vida.
     */
    public static function coherente(string $estado, string $evidencia): string
    {
        $sinEvidencia = '/\b(se\s+asume|se\s+infiere|se\s+supone|se\s+presume|presumiblemente|probablemente|'
            . 'no\s+hay\s+evidencia|sin\s+evidencia|no\s+se\s+(menciona|evidencia|encuentra|indica|especifica|observa)|no\s+aparece)/iu';

        if ($estado !== 'cumple' || ! preg_match($sinEvidencia, $evidencia)) {
            return $estado;
        }

        // Si cita algo concreto de la HV, hay algo relacionado: parcial. Si no
        // cita nada, es una suposición: no cumple.
        return preg_match('/["“«][^"”»]{4,}["”»]/u', $evidencia) ? 'parcial' : 'no_cumple';
    }

    /**
     * Total ponderado. Si uno de los dos frentes no tiene datos, cuenta solo
     * el otro.
     */
    public static function puntajeTotal(?int $guia, ?int $perfil, int $pesoGuia): ?int
    {
        $pesoGuia = max(0, min(100, $pesoGuia));
        if ($guia === null && $perfil === null) {
            return null;
        }
        if ($guia === null) {
            return $perfil;
        }
        if ($perfil === null) {
            return $guia;
        }

        return (int) round($guia * $pesoGuia / 100 + $perfil * (100 - $pesoGuia) / 100);
    }

    /**
     * ¿Las citas de la evidencia están de verdad en la hoja de vida? Un
     * "cumple" se apoya en una cita; si el modelo la inventó (o lo indujo un
     * texto escondido en el documento), no vale como cumple.
     *
     * @return ?bool null si no hay citas que comprobar; true si al menos una
     *               aparece en el texto; false si ninguna aparece.
     */
    public static function citasVerificadas(string $evidencia, string $texto): ?bool
    {
        $normalizar = fn (string $s) => trim(preg_replace('/\s+/u', ' ', mb_strtolower($s)));
        preg_match_all('/["“«]([^"”»]+)["”»]/u', $evidencia, $m);

        $fragmentos = [];
        foreach ($m[1] as $cita) {
            // El modelo recorta con ".." y une pedazos con "—" o comas ("Auxiliar
            // de selección — preselección de hojas de vida, …"): se comprueba cada
            // pedazo por separado y basta con que uno esté literal en el texto.
            foreach (preg_split('/\.{2,}|…|[—–;,]/u', $cita) ?: [] as $pedazo) {
                $pedazo = $normalizar($pedazo);
                // Lo enmascarado ([número de N dígitos]) no está tal cual en el texto.
                if (mb_strlen($pedazo) >= 10 && ! str_contains($pedazo, '[')) {
                    $fragmentos[] = $pedazo;
                }
            }
        }
        if ($fragmentos === []) {
            return null;
        }

        $texto = $normalizar($texto);
        foreach ($fragmentos as $f) {
            if (str_contains($texto, $f)) {
                return true;
            }
        }

        return false;
    }

    /** "cumple" con citas que no están en la hoja de vida → parcial. */
    public static function conCitaReal(string $estado, string $evidencia, string $texto): string
    {
        return $estado === 'cumple' && self::citasVerificadas($evidencia, $texto) === false ? 'parcial' : $estado;
    }

    /** @param array{alta: int, media: int} $umbrales */
    public static function banda(?int $total, array $umbrales): ?string
    {
        if ($total === null) {
            return null;
        }

        return match (true) {
            $total >= $umbrales['alta']  => 'alta',
            $total >= $umbrales['media'] => 'media',
            default                      => 'baja',
        };
    }

    /**
     * Veredicto para la agencia. Un requisito excluyente sin cumplir manda,
     * por alto que sea el puntaje.
     */
    public static function veredicto(?string $banda, bool $fallaExcluyente): ?string
    {
        if ($fallaExcluyente) {
            return 'no_adecuado';
        }

        return match ($banda) {
            'alta'  => 'adecuado',
            'media' => 'parcial',
            'baja'  => 'no_adecuado',
            default => null,
        };
    }
}
