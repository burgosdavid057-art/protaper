<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cuestionario extends Model
{
    protected $table = 'cuestionarios';

    protected $fillable = ['nombre', 'tipo', 'activo', 'version', 'version_de_id'];

    protected $casts = ['activo' => 'boolean', 'version' => 'integer'];

    public const TIPOS = ['cognitivo', 'disc', 'situacional'];

    public function preguntasCognitivo(): HasMany
    {
        return $this->hasMany(CognitivoPregunta::class)->orderBy('orden');
    }

    public function bloquesDisc(): HasMany
    {
        return $this->hasMany(DiscBloque::class)->orderBy('orden');
    }

    public function situaciones(): HasMany
    {
        return $this->hasMany(SituacionalSituacion::class)->orderBy('orden');
    }

    /** Cantidad de ítems (preguntas/bloques/situaciones) según el tipo. */
    public function itemsCount(): int
    {
        return match ($this->tipo) {
            'cognitivo'   => $this->preguntasCognitivo()->count(),
            'disc'        => $this->bloquesDisc()->count(),
            'situacional' => $this->situaciones()->count(),
            default       => 0,
        };
    }

    public function tipoLabel(): string
    {
        return match ($this->tipo) {
            'cognitivo'   => 'Cognitiva',
            'disc'        => 'DISC',
            'situacional' => 'Situacional',
            default       => ucfirst($this->tipo),
        };
    }
}
