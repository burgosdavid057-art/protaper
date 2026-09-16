<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CognitivoPregunta extends Model
{
    protected $table = 'cognitivo_preguntas';

    protected $fillable = [
        'cuestionario_id', 'orden', 'enunciado', 'opcion_a', 'opcion_b', 'opcion_c', 'opcion_d',
        'respuesta_correcta', 'categoria',
    ];

    public function cuestionario(): BelongsTo
    {
        return $this->belongsTo(Cuestionario::class);
    }

    public function opciones(): array
    {
        return [
            'A' => $this->opcion_a,
            'B' => $this->opcion_b,
            'C' => $this->opcion_c,
            'D' => $this->opcion_d,
        ];
    }
}
