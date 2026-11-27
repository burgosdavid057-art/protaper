<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SesionEvaluacion extends Model
{
    protected $table = 'sesiones_evaluacion';

    protected $fillable = [
        'evaluado_id', 'estado', 'iniciada_at', 'completada_at',
        'cuestionario_cognitivo_id', 'cuestionario_disc_id', 'cuestionario_situacional_id',
    ];

    protected $casts = ['iniciada_at' => 'datetime', 'completada_at' => 'datetime'];

    /**
     * Al crearse, la sesión copia los cuestionarios de su proceso: si el proceso
     * pasa a otra versión, esta sesión (y su informe) sigue con la que respondió.
     */
    protected static function booted(): void
    {
        static::creating(function (SesionEvaluacion $s) {
            $invite = Evaluado::with('inviteLink')->find($s->evaluado_id)?->inviteLink;
            foreach (['cognitivo', 'disc', 'situacional'] as $tipo) {
                $s->{"cuestionario_{$tipo}_id"} ??= $invite?->{"cuestionario_{$tipo}_id"};
            }
        });
    }

    /** El cuestionario de este tipo con que se evaluó (o el del proceso, en sesiones anteriores a guardarlo). */
    public function cuestionarioId(string $tipo): ?int
    {
        return $this->{"cuestionario_{$tipo}_id"} ?? $this->evaluado?->inviteLink?->{"cuestionario_{$tipo}_id"};
    }

    public function evaluado(): BelongsTo
    {
        return $this->belongsTo(Evaluado::class);
    }

    public function cognitivoSesion(): HasOne
    {
        return $this->hasOne(CognitivoSesion::class);
    }

    public function discRespuestas(): HasMany
    {
        return $this->hasMany(DiscRespuesta::class);
    }

    public function discScore(): HasOne
    {
        return $this->hasOne(DiscScore::class);
    }

    public function situacionalRespuestas(): HasMany
    {
        return $this->hasMany(SituacionalRespuesta::class);
    }

    public function reporte(): HasOne
    {
        return $this->hasOne(ReportePsicometrico::class);
    }
}
