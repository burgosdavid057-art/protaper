<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'totalEvaluados'   => Evaluado::count(),
            'totalCompletadas' => SesionEvaluacion::where('estado', 'completada')->count(),
            'totalInvites'     => InviteLink::count(),
            'totalReportes'    => ReportePsicometrico::where('estado', 'completed')->count(),
        ]);
    }

    // ─── Invites CRUD ────────────────────────────────────────────────────────

    public function invites()
    {
        $invites = InviteLink::withCount('evaluados')
            ->with('creator')
            ->latest()
            ->paginate(20);
        return view('admin.invites.index', compact('invites'));
    }

    public function showInvite(InviteLink $invite)
    {
        $invite->load(['creator', 'evaluados.user', 'evaluados.sesiones' => function ($q) {
            $q->latest()->with('reporte');
        }]);
        return view('admin.invites.show', compact('invite'));
    }

    public function createInvite()
    {
        return view('admin.invites.create');
    }

    public function storeInvite(Request $request)
    {
        $data = $request->validate([
            'cargo'               => 'required|string|max:100',
            'area'                => 'required|string|max:100',
            'ruta'                => 'required|in:A,B',
            'nombre_evaluacion'   => 'nullable|string|max:200',
            'max_uses'            => 'required|integer|min:1|max:500',
            'expires_at'          => 'nullable|date|after:now',
            'tiene_cognitivo'     => 'sometimes|boolean',
            'tiene_disc'          => 'sometimes|boolean',
            'tiene_situacional'   => 'sometimes|boolean',
        ]);

        // Asegurar que al menos una fase esté habilitada
        $data['tiene_cognitivo']   = $request->boolean('tiene_cognitivo');
        $data['tiene_disc']        = $request->boolean('tiene_disc');
        $data['tiene_situacional'] = $request->boolean('tiene_situacional');

        if (! $data['tiene_cognitivo'] && ! $data['tiene_disc'] && ! $data['tiene_situacional']) {
            return back()->withInput()->withErrors(['fases' => 'Debe habilitar al menos una fase de evaluación.']);
        }

        $invite = InviteLink::create(array_merge($data, [
            'created_by' => auth()->id(),
            'token'      => Str::random(48),
        ]));

        return redirect()->route('admin.invites.show', $invite)
            ->with('success', 'Proceso creado. URL: ' . $invite->url());
    }

    public function editInvite(InviteLink $invite)
    {
        return view('admin.invites.edit', compact('invite'));
    }

    public function updateInvite(Request $request, InviteLink $invite)
    {
        $data = $request->validate([
            'cargo'               => 'required|string|max:100',
            'area'                => 'required|string|max:100',
            'ruta'                => 'required|in:A,B',
            'nombre_evaluacion'   => 'nullable|string|max:200',
            'max_uses'            => 'required|integer|min:' . $invite->uses . '|max:500',
            'expires_at'          => 'nullable|date',
            'activo'              => 'sometimes|boolean',
            'tiene_cognitivo'     => 'sometimes|boolean',
            'tiene_disc'          => 'sometimes|boolean',
            'tiene_situacional'   => 'sometimes|boolean',
        ]);

        $data['activo']            = $request->boolean('activo');
        $data['tiene_cognitivo']   = $request->boolean('tiene_cognitivo');
        $data['tiene_disc']        = $request->boolean('tiene_disc');
        $data['tiene_situacional'] = $request->boolean('tiene_situacional');

        if (! $data['tiene_cognitivo'] && ! $data['tiene_disc'] && ! $data['tiene_situacional']) {
            return back()->withInput()->withErrors(['fases' => 'Debe habilitar al menos una fase.']);
        }

        $invite->update($data);

        return redirect()->route('admin.invites.show', $invite)
            ->with('success', 'Proceso actualizado correctamente.');
    }

    public function destroyInvite(InviteLink $invite)
    {
        // Solo eliminar si no tiene evaluados registrados
        if ($invite->evaluados()->count() > 0) {
            return back()->with('error', 'No se puede eliminar un proceso con participantes registrados.');
        }
        $invite->delete();
        return redirect()->route('admin.invites')->with('success', 'Proceso eliminado.');
    }

    public function toggleInvite(InviteLink $invite)
    {
        $invite->update(['activo' => ! $invite->activo]);
        return back()->with('success', $invite->activo ? 'Proceso activado.' : 'Proceso desactivado.');
    }

    // ─── Evaluados ───────────────────────────────────────────────────────────

    public function evaluados()
    {
        $evaluados = Evaluado::with(['user', 'sesiones' => fn($q) => $q->latest()->with('reporte')])
            ->latest()
            ->paginate(20);
        return view('admin.evaluados.index', compact('evaluados'));
    }

    public function showEvaluado(Evaluado $evaluado)
    {
        $evaluado->load([
            'user', 'inviteLink',
            'sesiones' => fn($q) => $q->with(['reporte', 'cognitivoSesion', 'discScore']),
        ]);
        $sesion  = $evaluado->sesiones->first();
        $reporte = $sesion?->reporte;
        return view('admin.evaluados.show', compact('evaluado', 'sesion', 'reporte'));
    }

    public function descargarDoc(Evaluado $evaluado, string $tipo)
    {
        $campo = match($tipo) {
            'cv'     => 'cv_path',
            'cedula' => 'cedula_path',
            'foto'   => 'foto_path',
            default  => null,
        };

        if (! $campo || ! $evaluado->$campo) abort(404);

        $path = $evaluado->$campo;
        if (! Storage::disk('local')->exists($path)) abort(404);

        return Storage::disk('local')->download(
            $path,
            $tipo . '_' . $evaluado->cedula . '.' . pathinfo($path, PATHINFO_EXTENSION)
        );
    }

    public function descargarOtroDoc(Evaluado $evaluado, int $index)
    {
        $docs = $evaluado->otros_docs ?? [];
        $doc  = $docs[$index] ?? null;

        $path = is_array($doc) ? ($doc['path'] ?? null) : $doc;
        if (! $path || ! Storage::disk('local')->exists($path)) abort(404);

        $nombre = is_array($doc) && ! empty($doc['nombre'])
            ? $doc['nombre']
            : 'documento_' . ($index + 1) . '.' . pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, $nombre);
    }

    // ─── Reportes ────────────────────────────────────────────────────────────

    public function reportes()
    {
        $reportes = ReportePsicometrico::with(['sesion.evaluado.user'])
            ->where('estado', 'completed')
            ->latest()
            ->paginate(20);
        return view('admin.reportes.index', compact('reportes'));
    }

    public function reporte(ReportePsicometrico $reporte)
    {
        // Recuperar un 'processing' colgado (el proceso en background murió antes de
        // terminar): tras 2 min sin avanzar, se considera fallido y se puede regenerar.
        if ($reporte->estado === 'processing'
            && $reporte->updated_at && $reporte->updated_at->lt(now()->subMinutes(2))) {
            $reporte->update(['estado' => 'failed']);
        }

        // Fallback: si la generación en segundo plano no corrió (pendiente o falló),
        // generar ahora de forma síncrona — el admin sí puede esperar.
        if (in_array($reporte->estado, ['pending', 'failed'], true)) {
            app(\App\Services\ReporteIAService::class)->generar($reporte);
            $reporte->refresh();
        }

        $reporte->load(['sesion.evaluado.user', 'sesion.cognitivoSesion', 'sesion.discScore']);
        return view('admin.reportes.show', compact('reporte'));
    }
}
