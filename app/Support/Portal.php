<?php

namespace App\Support;

/**
 * Lectura de la marca y los módulos de la instancia (config/portal.php).
 *
 * Las vistas no leen `config('portal.*')` a mano para los valores que terminan
 * dentro de CSS o de un `src`: aquí se validan, así un .env mal escrito no
 * rompe la hoja de estilos ni deja una imagen rota.
 */
final class Portal
{
    /** Acento del Club: el respaldo si el .env trae un color inválido. */
    private const ACENTO_DEFECTO = [
        'base'         => '#ef4444',
        'solido'       => '#d53d3d',
        'texto'        => '#d53d3d',
        'texto_oscuro' => '#ef4444',
    ];

    public static function tieneModulo(string $modulo): bool
    {
        return in_array($modulo, (array) config('portal.modulos', []), true);
    }

    /** Color de acento validado como hex (#rgb o #rrggbb). */
    public static function acento(string $clave): string
    {
        $valor = trim((string) config("portal.acento.{$clave}", ''));

        return preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $valor)
            ? $valor
            : (self::ACENTO_DEFECTO[$clave] ?? self::ACENTO_DEFECTO['base']);
    }

    /** URL de una imagen de marca (logo, logo_grande, favicon, credito) o null si no hay. */
    public static function imagen(string $clave): ?string
    {
        $ruta = ltrim(trim((string) config("portal.{$clave}", '')), '/');

        return $ruta === '' ? null : asset($ruta);
    }

    public static function logoHorizontal(): bool
    {
        return config('portal.logo_tipo') === 'horizontal';
    }

    /** A dónde va el administrador al entrar, según los módulos activos. */
    public static function inicioAdmin(): string
    {
        return match (true) {
            self::tieneModulo('evaluacion') => route('admin.dashboard'),
            self::tieneModulo('hojas_vida') => route('admin.convocatorias.index'),
            self::tieneModulo('equipos')    => route('admin.equipos'),
            default                         => route('profile.edit'),
        };
    }
}
