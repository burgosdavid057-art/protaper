<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SituacionalRespuesta extends Model
{
    protected $table = 'situacional_respuestas';

    protected $fillable = [
        'sesion_evaluacion_id', 'situacional_situacion_id',
        'situacional_opcion_id', 'rasgo_personalidad_snapshot',
    ];

    public function situacion()
    {
        return $this->belongsTo(SituacionalSituacion::class, 'situacional_situacion_id');
    }

    public function opcion()
    {
        return $this->belongsTo(SituacionalOpcion::class, 'situacional_opcion_id');
    }
}
