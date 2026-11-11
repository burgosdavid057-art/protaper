<?php

namespace Database\Seeders;

use Database\Seeders\Club\Bancos;

/**
 * Convocatorias de las ÁREAS DE APOYO del Club Promesas: Administrativa,
 * Marketing, Experiencias (ventas) e Ingeniería.
 *
 * Crea los cuestionarios de Club\Bancos (5 de conocimiento, 4 DISC y 4 de
 * situaciones) y un proceso listo por cargo principal. Los coordinadores y el
 * líder técnico tienen perfil propio, pero su proceso se crea desde el panel.
 */
class ClubAreasSeeder extends SembradorConvocatoria
{
    public const ADMINISTRATIVA = 'Administrativa (Club)';
    public const MARKETING      = 'Marketing';
    public const EXPERIENCIAS   = 'Experiencias (ventas)';
    public const INGENIERIA     = 'Ingeniería';

    /** nombre del proceso => [área, cargo, cognitiva, disc, situacional] */
    public const PROCESOS = [
        'Convocatoria — Auxiliar administrativo'     => [self::ADMINISTRATIVA, 'Auxiliar administrativo del Club', Bancos::ADMIN_COG, Bancos::DISC_ADMIN, Bancos::ADMIN_SIT],
        'Convocatoria — Asistente contable y cartera' => [self::ADMINISTRATIVA, 'Asistente contable y de cartera', Bancos::ADMIN_COG, Bancos::DISC_ADMIN, Bancos::ADMIN_SIT],
        'Convocatoria — Recepción y atención'        => [self::ADMINISTRATIVA, 'Recepción y atención a familias', Bancos::ADMIN_COG, Bancos::DISC_ADMIN, Bancos::ADMIN_SIT],
        'Convocatoria — Community manager'           => [self::MARKETING, 'Community manager', Bancos::MKT_COG, Bancos::DISC_MKT, Bancos::MKT_SIT],
        'Convocatoria — Diseño gráfico y audiovisual' => [self::MARKETING, 'Diseñador gráfico y audiovisual', Bancos::MKT_COG, Bancos::DISC_MKT, Bancos::MKT_SIT],
        'Convocatoria — Pauta digital'               => [self::MARKETING, 'Analista de pauta digital', Bancos::MKT_COG, Bancos::DISC_MKT, Bancos::MKT_SIT],
        'Convocatoria — Asesor de experiencias'      => [self::EXPERIENCIAS, 'Asesor de experiencias', Bancos::EXP_COG, Bancos::DISC_EXP, Bancos::EXP_SIT],
        'Convocatoria — Eventos y torneos'           => [self::EXPERIENCIAS, 'Ejecutivo de eventos y torneos', Bancos::EXP_COG, Bancos::DISC_EXP, Bancos::EXP_SIT],
        'Convocatoria — Desarrollador de software'   => [self::INGENIERIA, 'Desarrollador de software', Bancos::DEV_COG, Bancos::DISC_ING, Bancos::ING_SIT],
        'Convocatoria — Soporte e infraestructura'   => [self::INGENIERIA, 'Ingeniero de soporte e infraestructura', Bancos::INFRA_COG, Bancos::DISC_ING, Bancos::ING_SIT],
        'Convocatoria — Analista de datos'           => [self::INGENIERIA, 'Analista de datos', Bancos::INFRA_COG, Bancos::DISC_ING, Bancos::ING_SIT],
        // No es convocatoria: mide el nivel con el que llega el practicante (Promesas y GRID).
        'Nivel — Practicante de desarrollo'          => [self::INGENIERIA, 'Practicante de desarrollo de software', Bancos::PRACT_COG, Bancos::DISC_ING, Bancos::PRACT_SIT],
    ];

    protected static function bancos(): string
    {
        return Bancos::class;
    }

    public static function procesosDefinidos(): array
    {
        return self::PROCESOS;
    }
}
