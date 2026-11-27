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
        'tiene_cognitivo', 'tiene_disc', 'tiene_situacional', 'es_interno',
        'cuestionario_cognitivo_id', 'cuestionario_disc_id', 'cuestionario_situacional_id',
        'minutos_cognitivo', 'pide_portafolio', 'tiene_prueba_practica',
    ];

    /** Minutos de la prueba de conocimiento cuando el proceso no dice otra cosa. */
    public const MINUTOS_COGNITIVO = 6;

    protected $casts = [
        'expires_at'        => 'datetime',
        'activo'            => 'boolean',
        'tiene_cognitivo'   => 'boolean',
        'tiene_disc'        => 'boolean',
        'tiene_situacional' => 'boolean',
        'es_interno'        => 'boolean',
        'pide_portafolio'       => 'boolean',
        'tiene_prueba_practica' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cuestionarioCognitivo(): BelongsTo
    {
        return $this->belongsTo(Cuestionario::class, 'cuestionario_cognitivo_id');
    }

    public function cuestionarioDisc(): BelongsTo
    {
        return $this->belongsTo(Cuestionario::class, 'cuestionario_disc_id');
    }

    public function cuestionarioSituacional(): BelongsTo
    {
        return $this->belongsTo(Cuestionario::class, 'cuestionario_situacional_id');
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
        return route('evaluar.bienvenida', ['token' => $this->token]);
    }

    /** Duración de la prueba de conocimiento de este proceso, en segundos. */
    public function segundosCognitivo(): int
    {
        return max(1, (int) ($this->minutos_cognitivo ?: self::MINUTOS_COGNITIVO)) * 60;
    }

    public function fasesHabilitadas(): array
    {
        $fases = [];
        if ($this->tiene_cognitivo)   $fases[] = 'cognitivo';
        if ($this->tiene_disc)        $fases[] = 'disc';
        if ($this->tiene_situacional) $fases[] = 'situacional';
        return $fases;
    }

    public function primerEstado(): string
    {
        if ($this->tiene_cognitivo)   return 'fase_1';
        if ($this->tiene_disc)        return 'fase_2';
        if ($this->tiene_situacional) return 'fase_3';
        return 'completada';
    }

    public function siguienteEstado(string $actual): string
    {
        return match ($actual) {
            'fase_1' => $this->tiene_disc ? 'fase_2' : ($this->tiene_situacional ? 'fase_3' : 'completada'),
            'fase_2' => $this->tiene_situacional ? 'fase_3' : 'completada',
            default  => 'completada',
        };
    }
}
