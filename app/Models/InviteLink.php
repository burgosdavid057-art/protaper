<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InviteLink extends Model
{
    protected $fillable = [
        'created_by', 'token', 'cargo', 'area', 'ruta',
        'nombre_evaluacion', 'max_uses', 'uses', 'expires_at', 'activo',
    ];

    protected $casts = ['expires_at' => 'datetime', 'activo' => 'boolean'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluados(): HasMany
    {
        return $this->hasMany(Evaluado::class);
    }

    public function isValid(): bool
    {
        if (! $this->activo) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->uses >= $this->max_uses) return false;
        return true;
    }

    public function url(): string
    {
        return route('evaluar.registro', ['token' => $this->token]);
    }
}
