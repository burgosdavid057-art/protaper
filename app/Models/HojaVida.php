<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una hoja de vida recibida en una convocatoria, con el texto extraído y el
 * resultado del análisis (puntajes, veredicto y la evidencia de cada criterio).
 */
class HojaVida extends Model
{
    protected $table = 'hojas_vida';

    public const ESTADOS = ['pendiente', 'procesando', 'analizada', 'fallida'];

    protected $fillable = [
        'convocatoria_id', 'origen',
        'archivo_path', 'archivo_nombre', 'archivo_ext', 'archivo_bytes', 'archivo_hash', 'foto_path',
        'nombre', 'documento', 'correo', 'celular', 'semestre', 'nivel_practica', 'consentimiento_at', 'ip',
        'texto', 'hechos',
        'estado', 'procesando_desde', 'intentos', 'error',
        'puntaje_guia', 'puntaje_perfil', 'puntaje_total', 'banda', 'veredicto', 'falla_excluyente',
        'guia', 'perfil', 'excluyentes', 'fortalezas', 'mejoras', 'alertas', 'resumen', 'modelo', 'analizada_at',
    ];

    // El texto completo y la ruta del archivo no salen en JSON por accidente.
    protected $hidden = ['texto', 'archivo_path', 'foto_path', 'ip'];

    protected $casts = [
        'hechos'            => 'array',
        'guia'              => 'array',
        'perfil'            => 'array',
        'excluyentes'       => 'array',
        'fortalezas'        => 'array',
        'mejoras'           => 'array',
        'alertas'           => 'array',
        'falla_excluyente'  => 'boolean',
        'consentimiento_at' => 'datetime',
        'procesando_desde'  => 'datetime',
        'analizada_at'      => 'datetime',
        'semestre'          => 'integer',
        'puntaje_guia'      => 'integer',
        'puntaje_perfil'    => 'integer',
        'puntaje_total'     => 'integer',
        'intentos'          => 'integer',
        'archivo_bytes'     => 'integer',
    ];

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class);
    }

    /** Nombre para mostrar: el declarado/detectado o, si no hay, el del archivo. */
    public function nombreVisible(): string
    {
        if ($this->nombre) {
            return $this->nombre;
        }
        $base = pathinfo($this->archivo_nombre, PATHINFO_FILENAME);

        return trim(preg_replace('/^HV\.?\s*/i', '', $base)) ?: $base;
    }

    public function analizada(): bool
    {
        return $this->estado === 'analizada';
    }
}
