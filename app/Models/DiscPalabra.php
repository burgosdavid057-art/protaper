<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscPalabra extends Model
{
    protected $table = 'disc_palabras';

    protected $fillable = ['disc_bloque_id', 'palabra', 'eje', 'orden'];
}
