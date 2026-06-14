<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CognitivoRespuesta extends Model
{
    protected $table = 'cognitivo_respuestas';

    protected $fillable = ['cognitivo_sesion_id', 'cognitivo_pregunta_id', 'respuesta_dada', 'es_correcta'];

    protected $casts = ['es_correcta' => 'boolean'];

    public function pregunta()
    {
        return $this->belongsTo(CognitivoPregunta::class, 'cognitivo_pregunta_id');
    }
}
