<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un ajuste que Administración cambia desde la plataforma (tabla `ajustes`, clave → JSON). */
class Ajuste extends Model
{
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor', 'actualizado_por'];

    protected $casts = ['valor' => 'array'];

    public static function valor(string $clave, mixed $defecto = null): mixed
    {
        // Sin base (pruebas unitarias) o sin la tabla todavía (deploy antes de migrar):
        // rigen los valores de fábrica en vez de romper el informe.
        if (! app()->bound('db')) {
            return $defecto;
        }
        try {
            return static::find($clave)?->valor ?? $defecto;
        } catch (\Illuminate\Database\QueryException) {
            return $defecto;
        }
    }

    public static function guardar(string $clave, mixed $valor, ?int $usuario = null): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor, 'actualizado_por' => $usuario]);
        \Illuminate\Support\Once::flush();   // lo leído en esta petición ya no vale
    }
}
