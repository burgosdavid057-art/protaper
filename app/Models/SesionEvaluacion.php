<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SesionEvaluacion extends Model
{
    protected $table = 'sesiones_evaluacion';

    protected $fillable = ['evaluado_id', 'estado', 'iniciada_at', 'completada_at'];

    protected $casts = ['iniciada_at' => 'datetime', 'completada_at' => 'datetime'];

    public function evaluado(): BelongsTo
    {
        return $this->belongsTo(Evaluado::class);
    }

    public function cognitivoSesion(): HasOne
    {
        return $this->hasOne(CognitivoSesion::class);
    }

    public function discRespuestas(): HasMany
    {
        return $this->hasMany(DiscRespuesta::class);
    }

    public function discScore(): HasOne
    {
        return $this->hasOne(DiscScore::class);
    }

    public function situacionalRespuestas(): HasMany
    {
        return $this->hasMany(SituacionalRespuesta::class);
    }

    public function reporte(): HasOne
    {
        return $this->hasOne(ReportePsicometrico::class);
    }
}
