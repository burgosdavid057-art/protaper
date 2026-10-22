<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lo que busca una agencia de práctica en un periodo: contra este perfil se
 * comparan las hojas de vida que llegan (en lote o por el link público).
 */
class Convocatoria extends Model
{
    protected $table = 'convocatorias';

    protected $fillable = [
        'created_by', 'token', 'agencia', 'cargo', 'ambito', 'periodo', 'descripcion',
        'requisitos', 'deseables', 'excluyentes', 'semestre_minimo', 'nivel_practica',
        'peso_guia', 'por_grupo', 'link_activo', 'max_envios',
    ];

    protected $casts = [
        'requisitos'      => 'array',
        'deseables'       => 'array',
        'excluyentes'     => 'array',
        'link_activo'     => 'boolean',
        'semestre_minimo' => 'integer',
        'peso_guia'       => 'integer',
        'por_grupo'       => 'integer',
        'max_envios'      => 'integer',
    ];

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function hojasVida(): HasMany
    {
        return $this->hasMany(HojaVida::class);
    }

    public function nombreAmbito(): string
    {
        return (string) (config("hojas_vida.ambitos.{$this->ambito}.nombre") ?? $this->ambito);
    }

    /** El link público recibe hojas de vida mientras esté activo y con cupo. */
    public function recibeEnLinea(): bool
    {
        return $this->link_activo && $this->hojasVida()->where('origen', 'link')->count() < $this->max_envios;
    }

    public function url(): string
    {
        return route('postulacion.show', ['token' => $this->token]);
    }

    /**
     * Requisitos con los que se compara cada HV: los de la convocatoria o, si
     * no tiene, las competencias del ámbito según la guía (perfil provisional).
     *
     * @return list<string>
     */
    public function requisitosEfectivos(): array
    {
        $propios = array_values(array_filter(array_map('trim', (array) $this->requisitos)));

        return $propios !== []
            ? $propios
            : array_values((array) config("hojas_vida.ambitos.{$this->ambito}.competencias", []));
    }

    /**
     * Lo que se compara con cada HV, con su peso: los requisitos principales
     * cuentan completo y los deseables la mitad (un "plus", no lo central).
     *
     * @return list<array{texto: string, tipo: string, peso: float}>
     */
    public function criteriosPerfil(): array
    {
        $principales = array_map(fn ($t) => ['texto' => $t, 'tipo' => 'principal', 'peso' => 1.0], $this->requisitosEfectivos());
        $deseables = array_map(
            fn ($t) => ['texto' => $t, 'tipo' => 'deseable', 'peso' => 0.5],
            array_values(array_filter(array_map('trim', (array) $this->deseables)))
        );

        return array_merge($principales, $deseables);
    }

    /** @return list<string> */
    public function excluyentesEfectivos(): array
    {
        $lista = array_values(array_filter(array_map('trim', (array) $this->excluyentes)));

        // Semestre mínimo y nivel son condiciones duras de la agencia.
        if ($this->semestre_minimo) {
            $lista[] = "Cursará como mínimo el semestre {$this->semestre_minimo} durante la práctica";
        }
        if ($this->nivel_practica) {
            $lista[] = "Su nivel de práctica es {$this->nivel_practica}";
        }

        return $lista;
    }
}
