<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SituacionalOpcion extends Model
{
    protected $table = 'situacional_opciones';

    protected $fillable = ['situacional_situacion_id', 'letra', 'texto', 'rasgo_personalidad', 'color', 'rol_sugerido'];
}
