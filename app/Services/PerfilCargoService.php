<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Perfiles de competencias requeridas por cargo/área (fijos en código).
 *
 * La IA usa estos perfiles para juzgar si las habilidades del candidato
 * son las necesarias para el cargo. La resolución es:
 *   1) coincidencia por cargo específico (texto libre normalizado)  ← extensible
 *   2) coincidencia por área (las 4 familias en producción)
 *   3) perfil genérico de respaldo
 *
 * Para agregar un cargo puntual, añade una entrada en self::$porCargo con la
 * MISMA estructura que los perfiles de área.
 */
class PerfilCargoService
{
    /** Perfiles por cargo específico (texto libre, normalizado sin acentos/min.). Vacío por defecto. */
    private static array $porCargo = [
        // 'auxiliar de bodega' => [ ... misma estructura ... ],
    ];

    /** Perfiles por área (las 4 familias en producción). */
    private static array $porArea = [
        'logistica' => [
            'nombre'        => 'Logística',
            'resumen'       => 'Cargos de cadena de suministro, bodega, inventarios y despachos en una planta de accesorios para motocicletas.',
            'competencias'  => [
                'Organización y planeación de inventarios y despachos',
                'Atención al detalle y precisión en conteos/registros',
                'Cumplimiento estricto de procesos y normas de seguridad',
                'Gestión de tiempos y cumplimiento de entregas',
                'Capacidad de trabajo bajo presión operativa',
                'Coordinación con producción y proveedores',
                'Capacidad numérica básica (control de stock)',
            ],
            'disc_ideal'    => 'Alta C (cumplimiento y precisión) y S (constancia/confiabilidad); D moderada para resolver imprevistos; I baja-media.',
            'cognitivo_min' => 55,
            'riesgos'       => 'Baja atención al detalle, desorganización, dificultad para seguir procedimientos, descuido en seguridad.',
        ],
        'administrativo' => [
            'nombre'        => 'Administrativo',
            'resumen'       => 'Cargos de apoyo administrativo, gestión documental y soporte a las áreas internas.',
            'competencias'  => [
                'Organización documental y del puesto de trabajo',
                'Atención al detalle y bajo margen de error',
                'Manejo de herramientas ofimáticas',
                'Comunicación escrita clara',
                'Confiabilidad y manejo de información confidencial',
                'Gestión del tiempo y multitarea',
                'Servicio al cliente interno',
            ],
            'disc_ideal'    => 'Alta C y S; I media para el trato; D baja-media.',
            'cognitivo_min' => 60,
            'riesgos'       => 'Errores por descuido, dificultad para seguir instrucciones, desorganización, baja confiabilidad.',
        ],
        'financiero' => [
            'nombre'        => 'Financiero',
            'resumen'       => 'Cargos de contabilidad, tesorería, costos y análisis financiero. Alto rigor numérico.',
            'competencias'  => [
                'Razonamiento numérico y analítico',
                'Precisión, rigor y exactitud en cifras',
                'Conciliaciones y control de cuentas',
                'Pensamiento crítico y detección de inconsistencias',
                'Ética e integridad en el manejo de recursos',
                'Atención al detalle',
                'Manejo de presión en cierres y plazos',
            ],
            'disc_ideal'    => 'Muy alta C (precisión/normas); S media; D media para decisiones; I baja.',
            'cognitivo_min' => 65,
            'riesgos'       => 'Score cognitivo bajo (riesgo alto en este cargo), baja precisión, impulsividad, atajos éticos.',
        ],
        'comercial' => [
            'nombre'        => 'Comercial',
            'resumen'       => 'Cargos de ventas, atención a clientes/distribuidores y desarrollo de negocio.',
            'competencias'  => [
                'Orientación a resultados y al cierre de ventas',
                'Comunicación persuasiva',
                'Relacionamiento e influencia',
                'Resiliencia ante el rechazo y tolerancia a la frustración',
                'Negociación',
                'Iniciativa y autonomía',
                'Orientación al cliente',
            ],
            'disc_ideal'    => 'Alta I (influencia) y D (orientación a resultados); S media-baja; C media.',
            'cognitivo_min' => 50,
            'riesgos'       => 'Baja iniciativa, evasión del conflicto, perfil demasiado pasivo (alta S/C con baja D/I), baja tolerancia a la frustración.',
        ],
    ];

    private static array $generico = [
        'nombre'        => 'General',
        'resumen'       => 'Cargo operativo/administrativo general en planta de accesorios para motocicletas.',
        'competencias'  => [
            'Cumplimiento de procesos y normas de seguridad',
            'Atención al detalle',
            'Trabajo en equipo',
            'Responsabilidad y confiabilidad',
            'Adaptación y disposición al aprendizaje',
        ],
        'disc_ideal'    => 'Perfil equilibrado con buena C y S; D e I según las funciones específicas.',
        'cognitivo_min' => 50,
        'riesgos'       => 'Baja confiabilidad, dificultad para seguir procesos, baja disposición al trabajo en equipo.',
    ];

    /** Devuelve el perfil de competencias para un cargo/área dados. */
    public function resolver(?string $area, ?string $cargo = null): array
    {
        $cargoKey = self::normalizar($cargo);
        if ($cargoKey !== '' && isset(self::$porCargo[$cargoKey])) {
            return self::$porCargo[$cargoKey];
        }

        $areaKey = self::normalizar($area);
        foreach (self::$porArea as $clave => $perfil) {
            if ($areaKey !== '' && str_contains($areaKey, $clave)) {
                return $perfil;
            }
        }

        return self::$generico;
    }

    /** Bloque de texto listo para inyectar en el prompt de la IA. */
    public function bloquePrompt(?string $area, ?string $cargo = null): string
    {
        $p = $this->resolver($area, $cargo);
        $competencias = collect($p['competencias'])->map(fn ($c) => "   - {$c}")->join("\n");

        return <<<TXT
PERFIL REQUERIDO DEL CARGO (familia: {$p['nombre']}):
{$p['resumen']}

Competencias/habilidades requeridas para este cargo:
{$competencias}

Perfil DISC ideal para el cargo: {$p['disc_ideal']}
Umbral cognitivo esperado: {$p['cognitivo_min']}/100
Señales de riesgo específicas del cargo: {$p['riesgos']}
TXT;
    }

    private static function normalizar(?string $valor): string
    {
        return trim(Str::lower(Str::ascii((string) $valor)));
    }
}
