<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscBloque extends Model
{
    protected $table = 'disc_bloques';

    protected $fillable = ['cuestionario_id', 'orden'];

    public function cuestionario(): BelongsTo
    {
        return $this->belongsTo(Cuestionario::class);
    }

    public function palabras(): HasMany
    {
        return $this->hasMany(DiscPalabra::class)->orderBy('orden');
    }
}
