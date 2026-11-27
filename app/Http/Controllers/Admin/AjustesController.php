<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Services\PerfilCargoService;
use App\Support\Compatibilidad;
use Illuminate\Http\Request;

/**
 * Ajustes de la compatibilidad (Administración, 25-nov): pesos de cada parte,
 * tope por riesgo en cargos con menores y mínimo cognitivo de cada cargo. Rigen
 * para los informes que se generen o regeneren desde que se guardan.
 */
class AjustesController extends Controller
{
    public function index(PerfilCargoService $perfiles)
    {
        return view('admin.ajustes', [
            'pesos'   => Compatibilidad::pesos(),
            'tope'    => Compatibilidad::tope(),
            'cargos'  => $perfiles->cargosConMinimo(),
            'defecto' => ['pesos' => Compatibilidad::PESOS_DEFECTO, 'tope' => Compatibilidad::TOPE_DEFECTO],
        ]);
    }

    public function guardar(Request $request, PerfilCargoService $perfiles)
    {
        $claves = array_column($perfiles->cargosConMinimo(), 'clave');

        $datos = $request->validate([
            'pesos.cognitivo'   => 'required|integer|min:0|max:100',
            'pesos.experiencia' => 'required|integer|min:0|max:100',
            'pesos.situacional' => 'required|integer|min:0|max:100',
            'tope'              => 'required|integer|min:0|max:100',
            'minimos'           => 'array',
            'minimos.*'         => 'nullable|integer|min:0|max:100',
        ], [], [
            'pesos.cognitivo' => 'peso cognitivo', 'pesos.experiencia' => 'peso de experiencia',
            'pesos.situacional' => 'peso situacional', 'tope' => 'tope por riesgo', 'minimos.*' => 'mínimo',
        ]);

        $pesos = array_map('intval', $datos['pesos']);
        if (array_sum($pesos) !== 100) {
            return back()->withInput()->withErrors(['pesos' => 'Los tres pesos tienen que sumar 100 (hoy suman ' . array_sum($pesos) . ').']);
        }

        // Solo se guardan los mínimos que se apartan del de fábrica.
        $defectos = array_column($perfiles->cargosConMinimo(), 'defecto', 'clave');
        $minimos = [];
        foreach ((array) ($datos['minimos'] ?? []) as $clave => $valor) {
            if (in_array($clave, $claves, true) && $valor !== null && (int) $valor !== $defectos[$clave]) {
                $minimos[$clave] = (int) $valor;
            }
        }

        $usuario = $request->user()->id;
        Ajuste::guardar('compatibilidad.pesos', $pesos, $usuario);
        Ajuste::guardar('compatibilidad.tope_riesgo', (int) $datos['tope'], $usuario);
        Ajuste::guardar('cargos.cognitivo_min', $minimos, $usuario);

        return redirect()->route('admin.ajustes')
            ->with('success', 'Ajustes guardados. Rigen para los informes que se generen o regeneren desde ahora.');
    }
}
