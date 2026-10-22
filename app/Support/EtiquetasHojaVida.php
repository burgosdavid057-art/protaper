<?php

namespace App\Support;

/** Textos y clases de badge del módulo de hojas de vida, en un solo lugar. */
final class EtiquetasHojaVida
{
    /** [etiqueta, clase de badge] */
    public const VEREDICTO = [
        'adecuado'    => ['Perfil adecuado', 'badge-verde'],
        'parcial'     => ['Parcialmente adecuado', 'badge-ambar'],
        'no_adecuado' => ['No se ajusta', 'badge-rojo'],
    ];

    public const BANDA = [
        'alta'  => ['Ajuste alto', 'badge-verde'],
        'media' => ['Ajuste medio', 'badge-ambar'],
        'baja'  => ['Ajuste bajo', 'badge-rojo'],
    ];

    public const CRITERIO = [
        'cumple'         => ['Cumple', 'badge-verde'],
        'parcial'        => ['Parcial', 'badge-ambar'],
        'no_cumple'      => ['No cumple', 'badge-rojo'],
        'no_verificable' => ['No verificable', 'badge-gris'],
    ];

    public const ESTADO = [
        'pendiente'  => ['En cola', 'badge-gris'],
        'procesando' => ['Analizando…', 'badge-azul'],
        'analizada'  => ['Analizada', 'badge-verde'],
        'fallida'    => ['No se pudo analizar', 'badge-rojo'],
    ];

    /** Los tres grupos que pidió la agencia. */
    public const GRUPO = [
        'mejores'     => ['Más cercanas al perfil', 'badge-verde', 'Para entrevista'],
        'intermedias' => ['Medianamente cercanas', 'badge-ambar', 'Opcionales'],
        'lejanas'     => ['Lejanas al perfil', 'badge-rojo', 'No recomendadas'],
    ];

    public const FUENTE = [
        'ia'     => 'IA',
        'vision' => 'IA (foto)',
        'regla'  => 'Regla',
    ];

    public static function badge(array $mapa, ?string $clave): string
    {
        [$texto, $clase] = $mapa[$clave] ?? [$clave ?? '—', 'badge-gris'];

        return '<span class="badge ' . e($clase) . '">' . e($texto) . '</span>';
    }

    public static function texto(array $mapa, ?string $clave): string
    {
        return $mapa[$clave][0] ?? ($clave ?? '—');
    }

    /** Color del número de un puntaje 0-100 (las mismas variables del resto). */
    public static function colorPuntaje(?int $p): string
    {
        return match (true) {
            $p === null => 'var(--texto-3)',
            $p >= 70    => 'var(--verde-dark)',
            $p >= 45    => 'var(--amarillo-dark)',
            default     => 'var(--rojo)',
        };
    }
}
