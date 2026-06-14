<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CognitivoSesion extends Model
{
    protected $table = 'cognitivo_sesiones';

    protected $fillable = [
        'sesion_evaluacion_id', 'iniciada_at', 'finalizada_at',
        'segundos_usados', 'tiempo_agotado', 'correctas', 'total_preguntas', 'score',
    ];

    protected $casts = [
        'iniciada_at' => 'datetime',
        'finalizada_at' => 'datetime',
        'tiempo_agotado' => 'boolean',
    ];

    public function sesionEvaluacion(): BelongsTo
    {
        return $this->belongsTo(SesionEvaluacion::class);
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(CognitivoRespuesta::class);
    }
}
