<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportePsicometrico extends Model
{
    protected $table = 'reportes_psicometricos';

    protected $fillable = [
        'sesion_evaluacion_id', 'score_cognitivo',
        'disc_perfil_dominante', 'disc_d', 'disc_i', 'disc_s', 'disc_c',
        'estado',
        'aptitud_cargo', 'fortalezas', 'areas_desarrollo', 'estilo_trabajo',
        'manejo_presion', 'relaciones_interpersonales',
        'liderazgo_y_toma_decisiones', 'recomendacion_final',
        'payload_ia', 'respuesta_ia_raw', 'pdf_path', 'generado_at',
    ];

    protected $casts = ['generado_at' => 'datetime'];

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionEvaluacion::class, 'sesion_evaluacion_id');
    }

    public function isCompleted(): bool
    {
        return $this->estado === 'completed';
    }
}
