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
     * Las 8 macro-competencias de los cargos DEPORTIVOS (entrenadores). Las de
     * arriba son de empresa ("Comercial y Ventas", "Administrativa") y no le
     * dicen nada a quien contrata un entrenador.
     */
    public const COLORES_DEPORTIVO = [
        'Tactica_Juego'         => ['Lectura táctica del juego', '#175CD3'],
        'Pedagogia_Formacion'   => ['Pedagogía y formación', '#067647'],
        'Liderazgo_Grupo'       => ['Liderazgo de grupo', '#D92D20'],
        'Comunicacion_Motiv'    => ['Comunicación y motivación', '#DC6803'],
        'Autocontrol_Emocional' => ['Autocontrol emocional', '#0E9384'],
        'Relacion_Familias'     => ['Relación con familias', '#7A35B5'],
        'Planificacion_Metodo'  => ['Planificación y método', '#CA8A04'],
        'Proteccion_Etica'      => ['Protección de menores y ética', '#475467'],
    ];

    /**
     * Las 8 competencias de las ÁREAS DE APOYO del Club (administrativa,
     * marketing, experiencias e ingeniería).
     */
    public const COLORES_CLUB = [
        'Servicio_Familias'   => ['Servicio a familias y clientes', '#067647'],
        'Comunicacion'        => ['Comunicación', '#DC6803'],
        'Organizacion_Metodo' => ['Organización y método', '#CA8A04'],
        'Analisis_Criterio'   => ['Análisis y criterio', '#175CD3'],
        'Creatividad_Mejora'  => ['Creatividad y mejora', '#0E9384'],
        'Resultados'          => ['Orientación a resultados', '#D92D20'],
        'Trabajo_Equipo'      => ['Trabajo en equipo', '#7A35B5'],
        'Etica_Datos'         => ['Ética, datos y protección de menores', '#475467'],
    ];

    /**
     * Definiciones [etiqueta, color] de un mapa ya guardado. Se deducen por las
     * claves, así un informe viejo se sigue mostrando con las suyas.
     *
     * @param array<string,int> $mapa
     * @return array<string,array{0:string,1:string}>
     */
    public static function definiciones(array $mapa): array
    {
        return match (true) {
            array_intersect_key(self::COLORES_DEPORTIVO, $mapa) !== [] => self::COLORES_DEPORTIVO,
            array_intersect_key(self::COLORES_CLUB, $mapa) !== []      => self::COLORES_CLUB,
            default                                                     => self::COLORES,
        };
    }

    /** Reglas del mapa según el ámbito del cargo (null = mapa de empresa, sin desglose). */
    public static function reglasDe(string $ambito): ?array
    {
        return match ($ambito) {
            'deportivo' => self::REGLAS_DEPORTIVO,
            'club'      => self::REGLAS_CLUB,
            default     => null,
        };
    }

    /**
     * @param array{D:int,I:int,S:int,C:int} $disc  conteo de "+" por eje
     * @param string[] $registros  rasgo_personalidad_snapshot de cada respuesta situacional
     * @param array<int|string,string> $opciones  con las mismas claves: las lecturas de TODAS las
     *        opciones de esa situación (dicen de qué tema es; ver la regla 'tema')
     * @return array<string,int>  porcentaje 0-100 por color
     */
    public function calcular(?int $cognitivo, array $disc, ?string $area, array $registros, ?string $cargo = null, array $opciones = []): array
    {
        $reglas = self::reglasDe(app(PerfilCargoService::class)->ambito($area, $cargo));
        if ($reglas !== null) {
            return array_map(fn ($e) => $e['total'], self::explicar($reglas, $cognitivo, $disc, $registros, $opciones));
        }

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
     * Mapa de un entrenador. Misma idea que el de empresa —mezclar las señales
     * que sí hay—, con palabras clave de cancha. Los registros situacionales
     * los escribe Entrenadores\Bancos usando a propósito estas palabras: si
     * cambias unas, revisa las otras.
     *
     * `Proteccion_Etica` sale de lo que el candidato respondió en las situaciones
     * de protección (Administración, 25-nov: antes partía de una base fija de 60
     * más el DISC C) y descuenta DOS veces el % de respuestas de riesgo crítico.
     *
     * Cada competencia suma partes:
     *   ['disc', eje, peso]       → peso × eje DISC (escalado ×2, tope 100)
     *   ['cog', peso]             → peso × prueba de conocimiento
     *   ['resp', claves, peso]    → peso × % de respuestas con esas palabras
     *   ['base', puntos]          → puntos fijos
     *   ['tema', tema, buena, peso] → peso × % de las situaciones de ese tema (alguna de
     *                                 sus opciones lo menciona) respondidas con la opción
     *                                 que lo muestra. Sin situaciones del tema: 50 neutro.
     *   ['riesgo', claves, peso]  → peso (negativo) × % de respuestas de riesgo
     */
    public const REGLAS_DEPORTIVO = [
        'Tactica_Juego'         => [['cog', 0.7], ['resp', ['tactic', 'lectura de juego', 'ajuste'], 0.3]],
        'Pedagogia_Formacion'   => [['disc', 'S', 0.4], ['resp', ['pedagog', 'formativ', 'ensena', 'progresi', 'aprendizaje'], 0.6]],
        'Liderazgo_Grupo'       => [['disc', 'D', 0.4], ['resp', ['lider', 'autoridad', 'asertiv', 'firmeza'], 0.6]],
        'Comunicacion_Motiv'    => [['disc', 'I', 0.4], ['resp', ['comunica', 'motiva', 'escucha', 'empat', 'dialogo'], 0.6]],
        'Autocontrol_Emocional' => [['disc', 'S', 0.3], ['resp', ['autocontrol', 'calma', 'control emocional'], 0.7]],
        'Relacion_Familias'     => [['disc', 'I', 0.3], ['resp', ['familia', 'acudiente', 'mediaci'], 0.7]],
        'Planificacion_Metodo'  => [['disc', 'C', 0.4], ['cog', 0.3], ['resp', ['planific', 'metodo', 'protocolo', 'registro'], 0.3]],
        // Lo que respondió en las situaciones de protección; una respuesta de riesgo en 8 descuenta 50.
        'Proteccion_Etica'      => [['tema', self::TEMA_PROTECCION, ['proteccion de menores', 'protocolo', 'protege', 'etica deportiva'], 1.0], ['riesgo', ['riesgo critico', 'falta etica'], -2.0]],
    ];

    /**
     * Reglas del mapa de las áreas de apoyo del Club. Las palabras clave las
     * usan a propósito las opciones buenas de Club\Bancos (y las evitan las
     * malas): si cambias unas, revisa las otras.
     */
    public const REGLAS_CLUB = [
        'Servicio_Familias'   => [['disc', 'S', 0.3], ['resp', ['servicio', 'familia', 'cliente', 'empat'], 0.7]],
        'Comunicacion'        => [['disc', 'I', 0.4], ['resp', ['comunica', 'claridad', 'transparen', 'escucha'], 0.6]],
        'Organizacion_Metodo' => [['disc', 'C', 0.4], ['cog', 0.2], ['resp', ['organiza', 'planific', 'metodo', 'procedimiento', 'trazab'], 0.4]],
        'Analisis_Criterio'   => [['cog', 0.6], ['resp', ['analiza', 'metrica', 'evidencia', 'criterio'], 0.4]],
        'Creatividad_Mejora'  => [['disc', 'I', 0.3], ['resp', ['creativ', 'innova', 'propuesta', 'mejora'], 0.7]],
        'Resultados'          => [['disc', 'D', 0.4], ['resp', ['resultado', 'cierre', 'iniciativa', 'proactiv'], 0.6]],
        'Trabajo_Equipo'      => [['disc', 'S', 0.3], ['resp', ['colabora', 'coordina', 'trabajo en equipo'], 0.7]],
        // Igual que en entrenadores: una respuesta de riesgo en 8 descuenta 50.
        'Etica_Datos'         => [['tema', self::TEMA_ETICA_DATOS, ['confidencial', 'habeas data', 'autorizaci', 'proteccion de datos', 'integridad', 'proteccion de menores'], 1.0], ['riesgo', ['riesgo critico', 'falta etica'], -2.0]],
    ];

    /** Una situación es «de protección» (o de ética y datos) si alguna de sus opciones lo menciona. */
    private const TEMA_PROTECCION  = ['proteccion de menores', 'proteccion del menor', 'riesgo critico', 'menor', 'falta etica'];
    private const TEMA_ETICA_DATOS = ['riesgo critico', 'falta etica', 'confidencial', 'habeas data', 'proteccion de datos', 'menor'];

    private const EJES = ['D' => 'Dominancia', 'I' => 'Influencia', 'S' => 'Estabilidad', 'C' => 'Conciencia'];

    /**
     * El mapa deportivo con su desglose: de dónde sale cada punto y qué
     * respuestas sumaron. Lo usa el informe para que el admin pueda verificarlo.
     *
     * @param array{D:int,I:int,S:int,C:int} $disc
     * @param array<int|string,string> $registros  lectura de cada respuesta (la clave, si hay, es el nº de situación)
     * @return array<string, array{total:int, partes:array<int,array{texto:string, puntos:float, situaciones?:array}>}>
     */
    public static function explicarDeportivo(?int $cognitivo, array $disc, array $registros, array $opciones = []): array
    {
        return self::explicar(self::REGLAS_DEPORTIVO, $cognitivo, $disc, $registros, $opciones);
    }

    /**
     * Desglose de un mapa con reglas (REGLAS_DEPORTIVO o REGLAS_CLUB).
     *
     * @param array{D:int,I:int,S:int,C:int} $disc
     * @param array<int|string,string> $registros
     * @param array<int|string,string> $opciones  mismas claves: todas las opciones de esa situación
     * @return array<string, array{total:int, partes:array<int,array{texto:string, puntos:float, situaciones?:array}>}>
     */
    public static function explicar(array $reglasMapa, ?int $cognitivo, array $disc, array $registros, array $opciones = []): array
    {
        $cog = max(0, min(100, (int) ($cognitivo ?? 0)));
        $discTotal = array_sum([$disc['D'] ?? 0, $disc['I'] ?? 0, $disc['S'] ?? 0, $disc['C'] ?? 0]);
        // Con 8 bloques un eje muy marcado ronda la mitad de las marcas: se
        // escala ×2 y se topa en 100 para que ese perfil no se quede en 50.
        $discPct = fn (string $eje) => $discTotal > 0 ? min(100, (int) round(($disc[$eje] ?? 0) / $discTotal * 200)) : 0;

        // Cada competencia aparece, como mucho, en la mitad de las situaciones:
        // acertar esa mitad ya es el 100 %. Contra el total, el candidato ideal
        // se quedaba en 40-50 en todo.
        $regs = collect($registros)->map(fn ($r) => Str::lower(Str::ascii((string) $r)));
        $esperadas = max(1, (int) ceil($regs->count() / 2));
        $coinciden = function (array $palabras) use ($regs): array {
            $claves = array_map(fn ($p) => Str::lower(Str::ascii($p)), $palabras);
            return $regs->filter(fn ($r) => collect($claves)->contains(fn ($c) => str_contains($r, $c)))->keys()->all();
        };

        $salida = [];
        foreach ($reglasMapa as $clave => $reglas) {
            $partes = [];
            foreach ($reglas as $regla) {
                switch ($regla[0]) {
                    case 'disc':
                        $v = $discPct($regla[1]);
                        $partes[] = ['texto' => round($regla[2] * 100) . " % × DISC {$regla[1]} (" . self::EJES[$regla[1]] . ": {$v})", 'puntos' => $regla[2] * $v];
                        break;
                    case 'cog':
                        $partes[] = ['texto' => round($regla[1] * 100) . " % × prueba de conocimiento ({$cog})", 'puntos' => $regla[1] * $cog];
                        break;
                    case 'resp':
                    case 'riesgo':
                        $sits = $coinciden($regla[1]);
                        $v = $regs->isEmpty() ? 0 : (int) min(100, round(count($sits) / $esperadas * 100));
                        $partes[] = [
                            'texto'       => $regla[0] === 'resp'
                                ? round($regla[2] * 100) . ' % × respuestas que lo muestran (' . count($sits) . " de {$esperadas} esperadas: {$v})"
                                : 'Descuento por respuestas de riesgo (' . count($sits) . '): −' . abs($regla[2]) . " × {$v}",
                            'puntos'      => $regla[2] * $v,
                            'situaciones' => $sits,
                        ];
                        break;
                    case 'base':
                        $partes[] = ['texto' => "Base de {$regla[1]} puntos", 'puntos' => (float) $regla[1]];
                        break;
                    case 'tema':
                        [, $tema, $buena, $peso] = $regla;
                        $norm = fn (array $ps) => array_map(fn ($p) => Str::lower(Str::ascii($p)), $ps);
                        $deTema = $regs->keys()->filter(function ($k) use ($opciones, $regs, $tema, $norm) {
                            $texto = Str::lower(Str::ascii((string) ($opciones[$k] ?? $regs[$k])));
                            return collect($norm($tema))->contains(fn ($c) => str_contains($texto, $c));
                        })->values();
                        $bien = $deTema->filter(function ($k) use ($regs, $buena, $norm) {
                            return ! str_contains($regs[$k], 'riesgo critico')
                                && collect($norm($buena))->contains(fn ($c) => str_contains($regs[$k], $c));
                        })->values()->all();
                        $v = $deTema->isEmpty() ? 50 : (int) round(count($bien) / $deTema->count() * 100);
                        $partes[] = [
                            'texto'       => $deTema->isEmpty()
                                ? 'Sin situaciones de este tema en el cuestionario: 50 (neutro)'
                                : round($peso * 100) . ' % × situaciones de este tema bien resueltas (' . count($bien) . " de {$deTema->count()}: {$v})",
                            'puntos'      => $peso * $v,
                            'situaciones' => $bien,
                        ];
                        break;
                }
            }
            $salida[$clave] = [
                'total'  => (int) max(0, min(100, round(array_sum(array_column($partes, 'puntos'))))),
                'partes' => $partes,
            ];
        }

        return $salida;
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
