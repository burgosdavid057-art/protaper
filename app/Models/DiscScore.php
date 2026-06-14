<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscScore extends Model
{
    protected $table = 'disc_scores';

    protected $fillable = [
        'sesion_evaluacion_id',
        'd_mas', 'i_mas', 's_mas', 'c_mas',
        'd_menos', 'i_menos', 's_menos', 'c_menos',
        'perfil_dominante',
    ];
}
