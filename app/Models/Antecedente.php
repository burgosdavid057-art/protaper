<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Resultado de consultar UNA fuente de antecedentes de un candidato. */
class Antecedente extends Model
{
    protected $table = 'antecedentes';

    public const ESTADOS = [
        'pendiente'    => 'Pendiente',
        'sin_registro' => 'Sin registros',
        'con_registro' => 'Con registros',
        'no_aplica'    => 'No aplica',
    ];

    protected $fillable = [
        'evaluado_id', 'fuente', 'estado', 'observacion', 'soporte_path',
        'verificado_por', 'verificado_at', 'historial',
    ];

    protected $casts = [
        'verificado_at' => 'datetime',
        'historial'     => 'array',
    ];

    /** Hasta cuándo vale esta consulta (config/antecedentes.php, vigencia en meses). */
    public function venceEl(): ?\Illuminate\Support\Carbon
    {
        if (! $this->verificado_at || in_array($this->estado, ['pendiente', 'no_aplica'], true)) {
            return null;
        }
        $meses = (int) (config("antecedentes.fuentes.{$this->fuente}.vigencia_meses") ?? config('antecedentes.vigencia_meses', 12));

        return $this->verificado_at->copy()->addMonths($meses);
    }

    /** Pasó su vigencia: hay que volver a consultarla (personal actual, cada año). */
    public function vencida(): bool
    {
        return $this->venceEl()?->isPast() ?? false;
    }

    public function evaluado(): BelongsTo
    {
        return $this->belongsTo(Evaluado::class);
    }

    public function verificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }
}
