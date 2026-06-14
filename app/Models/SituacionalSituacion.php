<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SituacionalSituacion extends Model
{
    protected $table = 'situacional_situaciones';

    protected $fillable = ['orden', 'enunciado'];

    public function opciones(): HasMany
    {
        return $this->hasMany(SituacionalOpcion::class)->orderBy('letra');
    }
}
