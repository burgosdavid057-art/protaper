<?php

namespace App\Services\HojasVida;

use App\Models\HojaVida;
use Illuminate\Support\Collection;

/**
 * La terna que pidió la agencia: "las tres mejores hojas de vida (las que más
 * se acercan a los criterios), tres más o menos y tres que nada que ver", para
 * decidir a quién llevar a entrevista.
 *
 * Es RELATIVA al grupo que llegó: "las que más se acercan" son las primeras
 * del ranking aunque ninguna sea excelente. La banda absoluta (alta/media/baja)
 * va al lado para que eso se note.
 *
 *  - Con al menos 3×k hojas de vida: las k primeras, las k últimas y las k del
 *    centro de lo que queda (alrededor de la mediana).
 *  - Con menos: se reparten por tercios, sin repetir ninguna.
 *  - Una HV que no cumple un requisito excluyente va al fondo del ranking,
 *    tenga el puntaje que tenga: nunca queda entre "las más cercanas".
 */
class ClasificadorHojasVida
{
    /**
     * @param Collection<int, HojaVida> $hojas solo las analizadas
     * @return array{ranking: list<HojaVida>, mejores: list<HojaVida>, intermedias: list<HojaVida>, lejanas: list<HojaVida>}
     */
    public static function clasificar(Collection $hojas, int $porGrupo): array
    {
        $ranking = self::ordenar($hojas);
        $n = count($ranking);
        $k = max(1, $porGrupo);

        if ($n === 0) {
            return ['ranking' => [], 'mejores' => [], 'intermedias' => [], 'lejanas' => []];
        }

        if ($n >= 3 * $k) {
            $mejores = array_slice($ranking, 0, $k);
            $lejanas = array_slice($ranking, $n - $k, $k);
            // Centro de lo que queda entre las mejores y las lejanas.
            $inicio = $k;
            $fin = $n - $k;                       // exclusivo
            $centro = intdiv($inicio + $fin - 1, 2);
            $desde = max($inicio, min($centro - intdiv($k - 1, 2), $fin - $k));
            $intermedias = array_slice($ranking, $desde, $k);
        } else {
            $nMejores = (int) ceil($n / 3);
            $nLejanas = intdiv($n, 3);
            $mejores = array_slice($ranking, 0, $nMejores);
            $lejanas = $nLejanas > 0 ? array_slice($ranking, $n - $nLejanas) : [];
            $intermedias = array_slice($ranking, $nMejores, $n - $nMejores - $nLejanas);
        }

        return [
            'ranking'     => $ranking,
            'mejores'     => array_values($mejores),
            'intermedias' => array_values($intermedias),
            'lejanas'     => array_values($lejanas),
        ];
    }

    /**
     * Excluyentes al fondo; luego puntaje total, ajuste al perfil, guía y, al
     * final, orden de llegada (para que el ranking sea estable).
     *
     * @return list<HojaVida>
     */
    public static function ordenar(Collection $hojas): array
    {
        return $hojas
            ->sort(fn (HojaVida $a, HojaVida $b) => [
                (int) $a->falla_excluyente, -(int) $a->puntaje_total, -(int) $a->puntaje_perfil, -(int) $a->puntaje_guia, $a->id,
            ] <=> [
                (int) $b->falla_excluyente, -(int) $b->puntaje_total, -(int) $b->puntaje_perfil, -(int) $b->puntaje_guia, $b->id,
            ])
            ->values()
            ->all();
    }
}
