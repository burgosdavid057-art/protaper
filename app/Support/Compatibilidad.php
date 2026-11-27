<?php

namespace App\Support;

use App\Models\Ajuste;

/**
 * Cómo se calcula la compatibilidad con el cargo. Los valores de fábrica son
 * los de siempre (40/35/25 y tope de 35); Administración los cambia en
 * Ajustes (25-nov). Cada informe guarda con qué valores se calculó.
 */
final class Compatibilidad
{
    public const PESOS_DEFECTO = ['cognitivo' => 40, 'experiencia' => 35, 'situacional' => 25];
    public const TOPE_DEFECTO  = 35;

    /** @return array{cognitivo:int, experiencia:int, situacional:int} suman 100 */
    public static function pesos(): array
    {
        $pesos = (array) Ajuste::valor('compatibilidad.pesos', []);
        $pesos = array_map('intval', array_intersect_key($pesos + self::PESOS_DEFECTO, self::PESOS_DEFECTO));

        return array_sum($pesos) === 100 ? $pesos : self::PESOS_DEFECTO;
    }

    /** Hasta dónde puede llegar la compatibilidad con una respuesta de riesgo en cargos con menores. */
    public static function tope(): int
    {
        return max(0, min(100, (int) Ajuste::valor('compatibilidad.tope_riesgo', self::TOPE_DEFECTO)));
    }

    /** @return array<string,int> clave del cargo → mínimo cognitivo cambiado por Administración */
    public static function minimos(): array
    {
        // Se lee una vez por petición: el perfil del cargo se resuelve muchas veces por página.
        return once(fn () => array_map('intval', (array) Ajuste::valor('cargos.cognitivo_min', [])));
    }
}
