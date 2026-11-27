<?php

namespace App\Services;

use App\Models\Antecedente;
use App\Models\Evaluado;
use Illuminate\Support\Collection;

/**
 * Estado de la verificación de antecedentes de un candidato.
 *
 * Nunca se le pasa a la IA: son datos sensibles y la decisión la toma una
 * persona. El informe solo muestra el resumen junto a la recomendación.
 */
class AntecedentesService
{
    /** @return array<string, array> clave => definición de config/antecedentes.php */
    public static function fuentes(): array
    {
        return config('antecedentes.fuentes', []);
    }

    /**
     * Una fila por fuente (las que no se han consultado salen como pendientes).
     *
     * @return Collection<string, Antecedente>
     */
    public function filas(Evaluado $evaluado): Collection
    {
        $guardadas = $evaluado->antecedentes()->with('verificador')->get()->keyBy('fuente');

        return collect(self::fuentes())->map(
            fn ($def, $clave) => $guardadas->get($clave) ?? new Antecedente(['fuente' => $clave, 'estado' => 'pendiente'])
        );
    }

    /**
     * @return array{autorizado:bool, total:int, verificadas:int, completo:bool, vencidas:string[],
     *               hallazgos:array<int,array{fuente:string,nombre:string,observacion:?string,excluyente:bool}>,
     *               excluyente:bool}
     */
    public function resumen(Evaluado $evaluado): array
    {
        $fuentes = self::fuentes();
        $filas = $this->filas($evaluado);
        // Una consulta vencida (más de un año) ya no cuenta como verificada.
        $vencidas    = $filas->filter(fn ($a) => $a->vencida())->keys()->all();
        $verificadas = $filas->filter(fn ($a) => $a->estado !== 'pendiente' && ! $a->vencida())->count();

        $hallazgos = $filas->filter(fn ($a) => $a->estado === 'con_registro')
            ->map(fn ($a, $clave) => [
                'fuente'      => $clave,
                'nombre'      => $fuentes[$clave]['nombre'],
                'observacion' => $a->observacion,
                'excluyente'  => (bool) ($fuentes[$clave]['excluyente'] ?? false),
            ])->values()->all();

        return [
            'autorizado'  => (bool) $evaluado->autoriza_antecedentes,
            'total'       => count($fuentes),
            'verificadas' => $verificadas,
            'completo'    => $verificadas === count($fuentes),
            'vencidas'    => array_map(fn ($c) => $fuentes[$c]['nombre'], $vencidas),
            'hallazgos'   => $hallazgos,
            'excluyente'  => collect($hallazgos)->contains('excluyente', true),
        ];
    }
}
