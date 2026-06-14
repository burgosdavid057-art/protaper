<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscRespuesta extends Model
{
    protected $table = 'disc_respuestas';

    protected $fillable = ['sesion_evaluacion_id', 'disc_bloque_id', 'mas_id', 'menos_id'];

    public function bloque()
    {
        return $this->belongsTo(DiscBloque::class, 'disc_bloque_id');
    }

    public function palabraMas()
    {
        return $this->belongsTo(DiscPalabra::class, 'mas_id');
    }

    public function palabraMenos()
    {
        return $this->belongsTo(DiscPalabra::class, 'menos_id');
    }
}
