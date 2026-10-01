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
        'verificado_por', 'verificado_at',
    ];

    protected $casts = [
        'verificado_at' => 'datetime',
    ];

    public function evaluado(): BelongsTo
    {
        return $this->belongsTo(Evaluado::class);
    }

    public function verificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }
}
