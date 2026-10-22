<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HojaVida;
use App\Services\HojasVida\ClasificadorHojasVida;
use App\Services\HojasVida\ProcesadorHojasVida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** El informe de una hoja de vida y su archivo original. */
class HojaVidaController extends Controller
{
    public function show(HojaVida $hojaVida): View
    {
        $convocatoria = $hojaVida->convocatoria;

        // Puesto en el ranking de su convocatoria (si está analizada).
        $puesto = null;
        $total = 0;
        if ($hojaVida->analizada()) {
            $ranking = ClasificadorHojasVida::ordenar($convocatoria->hojasVida()->where('estado', 'analizada')->get());
            $total = count($ranking);
            foreach ($ranking as $i => $h) {
                if ($h->id === $hojaVida->id) {
                    $puesto = $i + 1;
                    break;
                }
            }
        }

        return view('admin.hojas.show', [
            'hoja'         => $hojaVida,
            'convocatoria' => $convocatoria,
            'criterios'    => (array) config('hojas_vida.criterios_guia'),
            'puesto'       => $puesto,
            'total'        => $total,
        ]);
    }

    /** Descarga el archivo tal como lo envió la estudiante. */
    public function archivo(HojaVida $hojaVida): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($hojaVida->archivo_path), 404);

        return Storage::disk('local')->download($hojaVida->archivo_path, $hojaVida->archivo_nombre);
    }

    public function foto(HojaVida $hojaVida): StreamedResponse
    {
        abort_unless($hojaVida->foto_path && Storage::disk('local')->exists($hojaVida->foto_path), 404);

        return Storage::disk('local')->response($hojaVida->foto_path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Repite el análisis de esta hoja de vida. Se intenta en la misma petición
     * (unos segundos); si Groq pide esperar, queda en cola y la página de la
     * convocatoria la termina.
     */
    public function reanalizar(HojaVida $hojaVida, ProcesadorHojasVida $procesador): RedirectResponse
    {
        // Atómico: si otra pestaña la tomó entre que se cargó la página y este
        // clic, no se le pisa el análisis en curso.
        $liberada = HojaVida::whereKey($hojaVida->id)->where('estado', '!=', 'procesando')
            ->update(['estado' => 'pendiente', 'intentos' => 0, 'error' => null, 'procesando_desde' => null]);
        if (! $liberada) {
            return back()->with('warning', 'Esta hoja de vida ya se está analizando.');
        }
        @set_time_limit(120);
        $esperar = $procesador->procesarSiEstaLibre($hojaVida, 25);
        $hojaVida->refresh();

        return match (true) {
            $esperar !== null              => back()->with('warning', 'La IA está ocupada en este momento: la hoja de vida quedó en cola y se analizará al abrir la convocatoria.'),
            $hojaVida->estado === 'fallida' => back()->with('error', 'No se pudo analizar: ' . $hojaVida->error),
            $hojaVida->analizada()          => back()->with('success', 'Análisis actualizado.'),
            default                        => back()->with('warning', 'Quedó en cola; se reintentará en un momento.'),
        };
    }

    public function destroy(HojaVida $hojaVida): RedirectResponse
    {
        $convocatoria = $hojaVida->convocatoria;
        Storage::disk('local')->delete(array_filter([$hojaVida->archivo_path, $hojaVida->foto_path]));
        $hojaVida->delete();

        return redirect()->route('admin.convocatorias.show', $convocatoria)->with('success', 'Hoja de vida eliminada.');
    }
}
