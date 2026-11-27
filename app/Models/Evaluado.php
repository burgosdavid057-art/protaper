<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Evaluado extends Model
{
    protected $fillable = [
        'user_id', 'invite_link_id', 'cedula', 'tipo_documento', 'fecha_expedicion', 'fecha_nacimiento',
        'ciudad', 'telefono', 'direccion', 'cargo', 'area', 'ruta', 'es_prueba',
        'ip_registro', 'acepta_terminos', 'terminos_aceptados_at',
        'cv_path', 'cedula_path', 'foto_path', 'otros_docs', 'desempeno_kpi',
        'disponibilidad', 'portafolio_url', 'prueba_practica',
        'autoriza_antecedentes', 'antecedentes_autorizados_at', 'antecedentes_autorizacion_origen',
    ];

    /** Tipos de documento que acepta el registro (y que piden las consultas oficiales). */
    public const TIPOS_DOCUMENTO = [
        'CC'  => 'Cédula de ciudadanía',
        'CE'  => 'Cédula de extranjería',
        'PPT' => 'Permiso por protección temporal',
        'PA'  => 'Pasaporte',
    ];

    protected $casts = [
        'fecha_nacimiento'      => 'date',
        'terminos_aceptados_at' => 'datetime',
        'acepta_terminos'       => 'boolean',
        'otros_docs'            => 'array',
        'disponibilidad'        => 'array',
        'fecha_expedicion'      => 'date',
        'autoriza_antecedentes' => 'boolean',
        'es_prueba'             => 'boolean',
        'prueba_practica'       => 'array',
        'antecedentes_autorizados_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviteLink(): BelongsTo
    {
        return $this->belongsTo(InviteLink::class);
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionEvaluacion::class);
    }

    public function antecedentes(): HasMany
    {
        return $this->hasMany(Antecedente::class);
    }

    public function sesionActiva(): HasOne
    {
        return $this->hasOne(SesionEvaluacion::class)->latestOfMany();
    }
}
