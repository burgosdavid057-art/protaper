<?php

namespace Database\Seeders;

use Database\Seeders\Entrenadores\Bancos;

/**
 * Convocatoria de ENTRENADORES del Club Promesas.
 *
 * Crea los cuestionarios de Entrenadores\Bancos (4 de conocimiento, 2 DISC y
 * 5 de situaciones) y un proceso por perfil. Cómo se ordenan las opciones y
 * cuándo se re-apunta un proceso: SembradorConvocatoria.
 */
class EntrenadorBaloncestoSeeder extends SembradorConvocatoria
{
    public const AREA = 'Deportiva — Baloncesto';

    // Alias para quien ya los usaba (pruebas, vistas).
    public const COGNITIVA   = Bancos::GENERAL_COG;
    public const DISC        = Bancos::DISC_CANCHA;
    public const SITUACIONAL = Bancos::GENERAL_SIT;

    /**
     * nombre del proceso => [cargo, cognitiva, disc, situacional]
     * El cargo tiene que existir en config/cargos.php.
     */
    public const PROCESOS = [
        'Convocatoria entrenadores — Minibaloncesto' => ['Entrenador de baloncesto — Minibaloncesto', Bancos::MINI_COG, Bancos::DISC_CANCHA, Bancos::MINI_SIT],
        'Convocatoria entrenadores — Formación'      => ['Entrenador de baloncesto — Formación', Bancos::GENERAL_COG, Bancos::DISC_CANCHA, Bancos::GENERAL_SIT],
        'Convocatoria entrenadores — Competencia'    => ['Entrenador de baloncesto — Competencia', Bancos::COMP_COG, Bancos::DISC_LIDERAZGO, Bancos::COMP_SIT],
        'Convocatoria general de entrenadores'       => ['Entrenador de baloncesto — Convocatoria general', Bancos::GENERAL_COG, Bancos::DISC_CANCHA, Bancos::PROTECCION_SIT],
        'Convocatoria asistentes técnicos'           => ['Asistente técnico de baloncesto', Bancos::GENERAL_COG, Bancos::DISC_CANCHA, Bancos::EQUIPO_SIT],
        'Convocatoria preparador físico'             => ['Preparador físico', Bancos::FISICA_COG, Bancos::DISC_LIDERAZGO, Bancos::EQUIPO_SIT],
    ];

    protected static function bancos(): string
    {
        return Bancos::class;
    }

    public static function procesosDefinidos(): array
    {
        return array_map(fn ($p) => [self::AREA, ...$p], self::PROCESOS);
    }
}
