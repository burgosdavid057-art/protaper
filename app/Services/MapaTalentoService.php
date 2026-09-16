<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Pilar 4 — Mapa de talento cruzado (8 colores).
 *
 * Calcula el % de afinidad del candidato en 8 macro-competencias a partir de
 * los datos reales que SÍ tenemos de él (cognitivo, vector DISC, registros
 * situacionales y su área). Como cada candidato realiza el examen de UNA sola
 * área, la matriz original del documento (que cruza varias áreas) se adapta a
 * una heurística v1 combinando esas señales. Es determinística (sin IA).
 */
class MapaTalentoService
{
    /** Las 8 macro-competencias (clave => [etiqueta, color CSS]). */
    public const COLORES = [
        'Azul_Comercial'        => ['Comercial y Ventas', '#175CD3'],
        'Verde_Servicio'        => ['Servicio al Cliente', '#067647'],
        'Naranja_Tecnico'       => ['Técnica y Operativa', '#B54708'],
        'Morado_Administrativo' => ['Administrativa', '#7A35B5'],
        'Rojo_Liderazgo'        => ['Liderazgo y Gestión', '#D92D20'],
        'Amarillo_Analisis'     => ['Análisis y Resolución', '#CA8A04'],
        'Turquesa_Innovacion'   => ['Innovación', '#0E9384'],
        'Gris_Procesos'         => ['Cumplimiento y Procesos', '#475467'],
    ];

    /**
     * @param array{D:int,I:int,S:int,C:int} $disc  conteo de "+" por eje
     * @param string[] $registros  rasgo_personalidad_snapshot de cada respuesta situacional
     * @return array<string,int>  porcentaje 0-100 por color
     */
    public function calcular(?int $cognitivo, array $disc, ?string $area, array $registros): array
    {
        $cog = max(0, min(100, (int) ($cognitivo ?? 0)));

        $discTotal = array_sum([$disc['D'] ?? 0, $disc['I'] ?? 0, $disc['S'] ?? 0, $disc['C'] ?? 0]);
        $discPct = fn (string $eje) => $discTotal > 0 ? (int) round(($disc[$eje] ?? 0) / $discTotal * 100) : 0;

        $areaKey = Str::lower(Str::ascii((string) $area));
        $areaEs = fn (array $claves) => collect($claves)->contains(fn ($c) => str_contains($areaKey, $c)) ? 100 : 0;

        // % de respuestas situacionales cuyo registro contiene alguna palabra clave.
        $regs = collect($registros)->map(fn ($r) => Str::lower(Str::ascii((string) $r)));
        $kw = function (array $palabras) use ($regs): int {
            if ($regs->isEmpty()) return 0;
            $claves = collect($palabras)->map(fn ($p) => Str::lower(Str::ascii($p)));
            $hits = $regs->filter(fn ($r) => $claves->contains(fn ($c) => str_contains($r, $c)))->count();
            return (int) round($hits / $regs->count() * 100);
        };

        $cap = fn (float $v) => (int) max(0, min(100, round($v)));

        return [
            'Amarillo_Analisis'     => $cap($cog),
            'Azul_Comercial'        => $cap(0.5 * $discPct('I') + 0.5 * $areaEs(['comercial'])),
            'Verde_Servicio'        => $cap(0.5 * $discPct('S') + 0.5 * $kw(['cliente', 'empat', 'servicial', 'inteligencia emocional', 'fidelizaci', 'conciliador'])),
            'Naranja_Tecnico'       => $cap(0.5 * $areaEs(['produccion', 'logistica']) + 0.5 * $cog),
            'Morado_Administrativo' => $cap(0.5 * $areaEs(['administrativo', 'financiero']) + 0.5 * $cog),
            'Rojo_Liderazgo'        => $cap(0.5 * $discPct('D') + 0.5 * $kw(['socio estrategico', 'proactiv', 'lider', 'mediacion', 'resolucion autonoma', 'asertivo'])),
            'Turquesa_Innovacion'   => $cap(0.7 * $kw(['innovaci', 'adaptable', 'adopcion tecnologica', 'pensamiento critico', 'analitico', 'retroalimentaci', 'mejora', 'optimiza']) + 0.3 * $discPct('I')),
            'Gris_Procesos'         => $cap(0.5 * $discPct('C') + 0.5 * max($areaEs(['calidad', 'mantenimiento']), $kw(['responsabilidad', 'calidad', 'cumplimiento', 'disciplinad', 'rigor', 'integridad']))),
        ];
    }

    /**
     * Índice Global de Compatibilidad por área (Prueba General). Cruza la afinidad
     * por color del candidato con las competencias (colores) que representan cada
     * área de la empresa, devolviendo un % por área (promedio de sus colores).
     *
     * @param array<string,int> $colores  afinidad por color (0-100)
     * @return array<string,int>  % por área, ordenado desc
     */
    public static function indicePorArea(array $colores): array
    {
        $areasColores = [
            'Innovación / Mejora Continua' => ['Morado', 'Azul'],
            'Producción'                   => ['Turquesa', 'Verde', 'Azul'],
            'Logística y Despachos'        => ['Rojo', 'Turquesa', 'Verde'],
            'Comercial y Ventas'           => ['Fucsia', 'Naranja', 'Morado'],
            'Financiera y Costos'          => ['Azul', 'Verde', 'Naranja'],
            'Calidad y Mantenimiento'      => ['Verde', 'Azul', 'Morado'],
            'Gestión Humana'               => ['Amarillo', 'Naranja', 'Verde'],
            'Administrativa'               => ['Morado', 'Verde', 'Amarillo'],
        ];

        $indice = [];
        foreach ($areasColores as $area => $cols) {
            $suma = 0;
            foreach ($cols as $c) {
                $suma += (int) ($colores[$c] ?? 0);
            }
            $indice[$area] = (int) round($suma / max(1, count($cols)));
        }
        arsort($indice);

        return $indice;
    }
}
