<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Evaluado extends Model
{
    protected $fillable = [
        'user_id', 'invite_link_id', 'cedula', 'fecha_nacimiento',
        'ciudad', 'telefono', 'direccion', 'cargo', 'area', 'ruta',
        'ip_registro', 'acepta_terminos', 'terminos_aceptados_at',
        'cv_path', 'cedula_path', 'foto_path', 'otros_docs', 'desempeno_kpi',
        'disponibilidad',
    ];

    protected $casts = [
        'fecha_nacimiento'      => 'date',
        'terminos_aceptados_at' => 'datetime',
        'acepta_terminos'       => 'boolean',
        'otros_docs'            => 'array',
        'disponibilidad'        => 'array',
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

    public function sesionActiva(): HasOne
    {
        return $this->hasOne(SesionEvaluacion::class)->latestOfMany();
    }
}
