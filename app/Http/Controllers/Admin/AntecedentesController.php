<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Antecedente;
use App\Models\Evaluado;
use App\Services\AntecedentesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Verificación de antecedentes desde la ficha del candidato.
 *
 * El Club consulta en la página oficial (con CAPTCHA, a mano) y registra aquí
 * el resultado y el certificado. Sin la autorización del candidato no se
 * registra nada (Ley 1581 de 2012).
 */
class AntecedentesController extends Controller
{
    /** Autorización que el candidato firmó en papel (candidatos anteriores a este módulo). */
    public function autorizar(Request $request, Evaluado $evaluado)
    {
        $request->validate([
            'confirmo' => 'accepted',
        ], [
            'confirmo.accepted' => 'Confirma que tienes la autorización firmada por el candidato.',
        ]);

        if (! $evaluado->autoriza_antecedentes) {
            $evaluado->update([
                'autoriza_antecedentes'            => true,
                'antecedentes_autorizados_at'      => now(),
                'antecedentes_autorizacion_origen' => Str::limit('En papel, registrada por ' . $request->user()->name, 120, ''),
            ]);
        }

        return back()->with('success', 'Autorización registrada. Ya puedes registrar los antecedentes.')->withFragment('antecedentes');
    }

    public function guardar(Request $request, Evaluado $evaluado, string $fuente)
    {
        abort_unless(array_key_exists($fuente, AntecedentesService::fuentes()), 404);

        if (! $evaluado->autoriza_antecedentes) {
            return back()->with('error', 'El candidato no ha autorizado la consulta de antecedentes.')->withFragment('antecedentes');
        }

        $data = $request->validate([
            'estado'      => ['required', Rule::in(array_keys(Antecedente::ESTADOS))],
            'observacion' => ['nullable', 'string', 'max:1000'],
            'soporte'     => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'estado.in'      => 'Elige un resultado válido.',
            'soporte.mimes'  => 'El certificado debe ser PDF o imagen (JPG/PNG).',
            'soporte.max'    => 'El certificado no puede superar 5 MB.',
        ]);

        // Un hallazgo sin explicación no le sirve a quien decide.
        if ($data['estado'] === 'con_registro' && blank($data['observacion'] ?? null)) {
            return back()->withErrors(["observacion_{$fuente}" => 'Describe qué registro apareció.'])->withInput()->withFragment("ant-{$fuente}");
        }

        $antecedente = Antecedente::firstOrNew(['evaluado_id' => $evaluado->id, 'fuente' => $fuente]);

        if ($request->hasFile('soporte')) {
            $archivo = $request->file('soporte');
            $nuevo = $archivo->storeAs("antecedentes/{$evaluado->id}", $fuente . '_' . Str::uuid() . '.' . $archivo->extension(), 'local');
            if ($antecedente->soporte_path) {
                Storage::disk('local')->delete($antecedente->soporte_path);
            }
            $antecedente->soporte_path = $nuevo;
        }

        $pendiente = $data['estado'] === 'pendiente';
        $antecedente->fill([
            'estado'         => $data['estado'],
            'observacion'    => $data['observacion'] ?? null,
            'verificado_por' => $pendiente ? null : $request->user()->id,
            'verificado_at'  => $pendiente ? null : now(),
        ])->save();

        $nombre = AntecedentesService::fuentes()[$fuente]['nombre'];

        return back()->with('success', "Guardado: {$nombre}.")->withFragment("ant-{$fuente}");
    }

    public function soporte(Evaluado $evaluado, string $fuente)
    {
        $antecedente = Antecedente::where('evaluado_id', $evaluado->id)->where('fuente', $fuente)->first();
        $path = $antecedente?->soporte_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, "antecedentes_{$fuente}_{$evaluado->cedula}." . pathinfo($path, PATHINFO_EXTENSION));
    }
}
