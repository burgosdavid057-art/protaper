<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportePsicometrico;
use App\Services\EquiposClubService;
use Illuminate\Http\Request;

/**
 * Tablero de grupos del Club: qué tanto necesita entrenador cada grupo y qué
 * candidatos evaluados le propone la IA.
 */
class EquiposController extends Controller
{
    public function index(Request $request, EquiposClubService $equipos)
    {
        $grupos = collect($equipos->grupos());
        $etapa = in_array($request->query('etapa'), EquiposClubService::ETAPAS, true) ? $request->query('etapa') : null;

        // Candidatos propuestos por grupo, a partir de los informes ya generados.
        $propuestas = [];
        ReportePsicometrico::where('estado', 'completed')
            ->whereNotNull('asignacion_equipos')
            ->with('sesion.evaluado.user')
            ->latest('generado_at')
            ->get()
            ->each(function ($r) use (&$propuestas) {
                $evaluado = $r->sesion?->evaluado;
                // Los registros de prueba no se proponen para ningún grupo.
                if (! $evaluado || $evaluado->es_prueba) {
                    return;
                }
                foreach ((array) ($r->asignacion_equipos['equipos'] ?? []) as $i => $eq) {
                    $propuestas[$eq['codigo']][] = [
                        'reporte'  => $r->id,
                        'nombre'   => $evaluado->user?->name ?? 'Candidato',
                        'cargo'    => $evaluado->cargo,
                        'encaje'   => (int) $eq['encaje'],
                        'rol'      => $eq['rol'],
                        'opcion'   => $i + 1,
                        'bloqueado' => (bool) ($r->asignacion_equipos['bloqueado'] ?? false),
                    ];
                }
            });
        foreach ($propuestas as &$lista) {
            usort($lista, fn ($a, $b) => [$a['bloqueado'], -$a['encaje']] <=> [$b['bloqueado'], -$b['encaje']]);
        }
        unset($lista);

        $resumen = [
            'grupos'       => $grupos->count(),
            'necesitan'    => $grupos->where('necesidad', '>=', 40)->count(),
            'deportistas'  => $grupos->sum('matriculados'),
            'con_propuesta'=> $grupos->filter(fn ($g) => ! empty($propuestas[$g['codigo']]))->count(),
        ];

        $visibles = $grupos
            ->when($etapa, fn ($c) => $c->where('etapa', $etapa))
            ->sortByDesc('necesidad')
            ->groupBy('etapa')
            ->sortBy(fn ($v, $k) => array_search($k, EquiposClubService::ETAPAS, true));

        return view('admin.equipos', [
            'porEtapa'   => $visibles,
            'propuestas' => $propuestas,
            'resumen'    => $resumen,
            'etapa'      => $etapa,
            'fuente'     => $grupos->first()['fuente'] ?? 'respaldo',
        ]);
    }

    public function refrescar(EquiposClubService $equipos)
    {
        $grupos = $equipos->grupos(refrescar: true);
        $fuente = $grupos[0]['fuente'] ?? 'respaldo';

        return redirect()->route('admin.equipos')->with(
            $fuente === 'api' ? 'success' : 'warning',
            $fuente === 'api'
                ? 'Grupos actualizados desde el club (' . count($grupos) . ').'
                : 'La API del club no respondió: se muestra la copia guardada.'
        );
    }
}
