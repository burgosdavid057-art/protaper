<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscBloque extends Model
{
    protected $table = 'disc_bloques';

    protected $fillable = ['orden'];

    public function palabras(): HasMany
    {
        return $this->hasMany(DiscPalabra::class)->orderBy('orden');
    }
}
