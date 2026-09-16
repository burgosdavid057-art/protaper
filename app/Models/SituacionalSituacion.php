<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SituacionalSituacion extends Model
{
    protected $table = 'situacional_situaciones';

    protected $fillable = ['cuestionario_id', 'orden', 'enunciado'];

    public function cuestionario(): BelongsTo
    {
        return $this->belongsTo(Cuestionario::class);
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(SituacionalOpcion::class)->orderBy('letra');
    }
}
