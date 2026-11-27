<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cuestionario;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalEvaluados   = Evaluado::count();
        $totalCompletadas = SesionEvaluacion::where('estado', 'completada')->count();
        $totalInvites     = InviteLink::count();
        $invitesActivos   = InviteLink::where('activo', true)->count();

        // ── Generación de informes con IA, por estado ─────────────────────────
        $porEstado    = ReportePsicometrico::selectRaw('estado, count(*) as total')
            ->groupBy('estado')->pluck('total', 'estado');
        $repCompleted  = (int) ($porEstado['completed']  ?? 0);
        $repPending    = (int) ($porEstado['pending']    ?? 0);
        $repProcessing = (int) ($porEstado['processing'] ?? 0);
        $repFailed     = (int) ($porEstado['failed']     ?? 0);
        $repEnCola     = $repPending + $repProcessing;
        $repTotal      = $repCompleted + $repEnCola + $repFailed;

        // ── Señales psicométricas agregadas (solo informes completados) ───────
        $promedioCognitivo = round((float) ReportePsicometrico::where('estado', 'completed')
            ->whereNotNull('score_cognitivo')->avg('score_cognitivo'), 1);

        // perfil_dominante puede traer 1 o varias letras (empate, p.ej. "DI"),
        // así que contamos por eje cuántos candidatos son dominantes en él.
        $perfiles  = ReportePsicometrico::where('estado', 'completed')
            ->whereNotNull('disc_perfil_dominante')
            ->pluck('disc_perfil_dominante');
        $discDist  = ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0];
        foreach ($perfiles as $perfil) {
            foreach (['D', 'I', 'S', 'C'] as $eje) {
                if (str_contains((string) $perfil, $eje)) {
                    $discDist[$eje]++;
                }
            }
        }
        $discTotal = $perfiles->count();

        // ── Tasa de finalización y actividad reciente ─────────────────────────
        $tasaFinalizacion = $totalEvaluados > 0
            ? (int) round($totalCompletadas / $totalEvaluados * 100) : 0;

        $ultimosReportes = ReportePsicometrico::with('sesion.evaluado.user')
            ->latest()->take(6)->get();

        return view('admin.dashboard', compact(
            'totalEvaluados', 'totalCompletadas', 'totalInvites', 'invitesActivos',
            'repCompleted', 'repPending', 'repProcessing', 'repFailed', 'repEnCola', 'repTotal',
            'promedioCognitivo', 'discDist', 'discTotal', 'tasaFinalizacion', 'ultimosReportes'
        ));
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
        return view('admin.invites.create', ['cuestionarios' => $this->cuestionariosSeleccionables()]);
    }

    public function storeInvite(Request $request)
    {
        $this->nulificarCuestionariosVacios($request);

        $data = $request->validate(array_merge($this->reglasInvite(), [
            'expires_at' => 'nullable|date|after:now',
            'max_uses'   => 'required|integer|min:1|max:500',
        ]));

        $this->aplicarFases($data);
        $data['es_interno'] = $request->boolean('es_interno');
        $data['pide_portafolio'] = $request->boolean('pide_portafolio');
        $data['tiene_prueba_practica'] = $request->boolean('tiene_prueba_practica');

        if (! $data['tiene_cognitivo'] && ! $data['tiene_disc'] && ! $data['tiene_situacional']) {
            return back()->withInput()->withErrors(['fases' => 'Debe seleccionar un cuestionario para al menos una fase.']);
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
        return view('admin.invites.edit', [
            'invite'        => $invite,
            'cuestionarios' => $this->cuestionariosSeleccionables(),
        ]);
    }

    public function updateInvite(Request $request, InviteLink $invite)
    {
        $this->nulificarCuestionariosVacios($request);

        $data = $request->validate(array_merge($this->reglasInvite(), [
            'expires_at' => 'nullable|date',
            'max_uses'   => 'required|integer|min:' . $invite->uses . '|max:500',
            'activo'     => 'sometimes|boolean',
        ]));

        $data['activo'] = $request->boolean('activo');
        $this->aplicarFases($data);
        $data['es_interno'] = $request->boolean('es_interno');
        $data['pide_portafolio'] = $request->boolean('pide_portafolio');
        $data['tiene_prueba_practica'] = $request->boolean('tiene_prueba_practica');

        if (! $data['tiene_cognitivo'] && ! $data['tiene_disc'] && ! $data['tiene_situacional']) {
            return back()->withInput()->withErrors(['fases' => 'Debe seleccionar un cuestionario para al menos una fase.']);
        }

        $invite->update($data);

        return redirect()->route('admin.invites.show', $invite)
            ->with('success', 'Proceso actualizado correctamente.');
    }

    /** Reglas comunes de validación de un proceso (sin las que varían entre crear/editar). */
    private function reglasInvite(): array
    {
        return [
            'cargo'                       => 'required|string|max:100',
            'area'                        => 'required|string|max:100',
            'ruta'                        => 'required|in:A,B',
            'nombre_evaluacion'           => 'nullable|string|max:200',
            'cuestionario_cognitivo_id'   => ['nullable', Rule::exists('cuestionarios', 'id')->where('tipo', 'cognitivo')],
            'minutos_cognitivo'           => 'nullable|integer|min:1|max:120',
            'cuestionario_disc_id'        => ['nullable', Rule::exists('cuestionarios', 'id')->where('tipo', 'disc')],
            'cuestionario_situacional_id' => ['nullable', Rule::exists('cuestionarios', 'id')->where('tipo', 'situacional')],
        ];
    }

    /** Una fase está habilitada si se le asignó un cuestionario. Mantiene los flags en sincronía. */
    private function aplicarFases(array &$data): void
    {
        $data['tiene_cognitivo']   = ! empty($data['cuestionario_cognitivo_id']);
        $data['tiene_disc']        = ! empty($data['cuestionario_disc_id']);
        $data['tiene_situacional'] = ! empty($data['cuestionario_situacional_id']);
    }

    /** Los selects envían "" cuando no se elige fase; lo convertimos a null. */
    private function nulificarCuestionariosVacios(Request $request): void
    {
        foreach (['cuestionario_cognitivo_id', 'cuestionario_disc_id', 'cuestionario_situacional_id'] as $campo) {
            if ($request->input($campo) === '') {
                $request->merge([$campo => null]);
            }
        }
    }

    /** Cuestionarios activos y con al menos un ítem, agrupados por tipo, para los selects. */
    private function cuestionariosSeleccionables()
    {
        return Cuestionario::where('activo', true)->orderBy('nombre')->get()
            ->filter(fn (Cuestionario $c) => $c->itemsCount() > 0)
            ->groupBy('tipo');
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

    /** Resultado de la prueba práctica (lo registra el Club; p. ej. diseñador gráfico). */
    public function guardarPruebaPractica(Request $request, Evaluado $evaluado)
    {
        $datos = $request->validate([
            'puntaje'     => 'nullable|integer|min:0|max:100',
            'resultado'   => 'required|in:aprobada,con_ajustes,no_aprobada',
            'observacion' => 'nullable|string|max:1500',
        ], [], ['resultado' => 'resultado', 'puntaje' => 'puntaje']);

        $evaluado->update(['prueba_practica' => $datos + [
            'registrado_por' => $request->user()->name,
            'registrado_at'  => now()->toIso8601String(),
        ]]);

        return back()->with('success', 'Resultado de la prueba práctica guardado.')->withFragment('prueba-practica');
    }

    /** Marca o desmarca un registro como «prueba»: no sale en el tablero de equipos. */
    public function marcarPrueba(Request $request, Evaluado $evaluado)
    {
        $evaluado->update(['es_prueba' => $request->boolean('es_prueba')]);

        return back()->with('success', $evaluado->es_prueba
            ? 'Marcado como prueba: ya no aparece en el tablero de equipos.'
            : 'Ya no está marcado como prueba.');
    }

    /**
     * Borra un registro de prueba con todo lo suyo (sesiones, respuestas, informe,
     * antecedentes y documentos). Solo los marcados como prueba: un candidato real
     * no se borra por un clic equivocado.
     */
    public function eliminarEvaluado(Evaluado $evaluado)
    {
        if (! $evaluado->es_prueba) {
            return back()->with('error', 'Solo se pueden borrar registros marcados como prueba.');
        }

        $nombre = $evaluado->user?->name ?? 'El registro';
        $user   = $evaluado->user;
        $disco  = Storage::disk('local');

        foreach ($evaluado->antecedentes as $a) {
            $disco->delete(array_values(array_filter(array_merge(
                [$a->soporte_path],
                array_column((array) $a->historial, 'soporte_path'),
            ))));
        }
        $disco->delete(array_values(array_filter(array_merge(
            [$evaluado->cv_path, $evaluado->cedula_path, $evaluado->foto_path],
            array_column((array) $evaluado->otros_docs, 'path'),
        ))));

        $evaluado->delete();   // sesiones, respuestas, informe y antecedentes caen en cascada

        // La cuenta del candidato se va con su último registro (nunca una de administración).
        if ($user && ! $user->isAdmin() && ! $user->evaluados()->exists()) {
            $disco->deleteDirectory("docs/{$user->id}");
            $user->delete();
        }

        return redirect()->route('admin.evaluados')->with('success', "{$nombre} (prueba) se borró con sus respuestas, informe y documentos.");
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

    /** Ranking de candidatos por compatibilidad con el cargo de un proceso. */
    public function compatibilidad(Request $request)
    {
        $invites   = InviteLink::orderByDesc('created_at')->get();
        $inviteSel = $request->filled('invite') ? InviteLink::find($request->integer('invite')) : null;

        $candidatos = collect();
        if ($inviteSel) {
            $candidatos = Evaluado::where('invite_link_id', $inviteSel->id)
                ->with(['user', 'sesiones' => fn ($q) => $q->latest()->with('reporte')])
                ->get()
                ->map(function ($e) {
                    $reporte = $e->sesiones->first()?->reporte;
                    return ['evaluado' => $e, 'reporte' => $reporte, 'compat' => $reporte?->compatibilidad];
                })
                ->sortByDesc(fn ($c) => $c['compat'] ?? -1)
                ->values();
        }

        return view('admin.compatibilidad', compact('invites', 'inviteSel', 'candidatos'));
    }

    /** Regenera el informe con IA (refresca el análisis: competencias, diagnóstico situacional y mapa de talento). */
    public function regenerarReporte(ReportePsicometrico $reporte)
    {
        $reporte->update(['estado' => 'pending']); // generar() solo toma pending/failed
        app(\App\Services\ReporteIAService::class)->generar($reporte);

        return redirect()->route('admin.reportes.show', $reporte)
            ->with('success', 'Informe regenerado con el análisis más reciente.');
    }

    /** Ruta B: el resultado redactado como insumo de desarrollo para la persona (se guarda en PDF). */
    public function informeDesarrollo(ReportePsicometrico $reporte)
    {
        abort_unless($reporte->estado === 'completed', 404);
        $evaluado = $reporte->sesion?->evaluado;
        abort_unless($evaluado, 404);

        return view('admin.reportes.desarrollo', compact('reporte', 'evaluado'));
    }

    /** Vuelve a proponer grupos con los grupos y necesidades de hoy (sin rehacer el informe). */
    public function recalcularEquipos(ReportePsicometrico $reporte)
    {
        $asignacion = app(\App\Services\ReporteIAService::class)->recalcularEquipos($reporte);

        return redirect()->to(route('admin.reportes.show', $reporte) . '#grupos')->with(
            $asignacion ? 'success' : 'error',
            $asignacion ? 'Grupos recalculados con los grupos y necesidades de hoy.' : 'No se pudieron recalcular los grupos de este informe.'
        );
    }

    /** Guarda el desempeño (KPI) del empleado interno y regenera el informe (módulo de movilidad interna). */
    public function guardarDesempeno(Request $request, ReportePsicometrico $reporte)
    {
        $data = $request->validate([
            'desempeno_kpi' => 'required|integer|min:0|max:100',
        ], [
            'desempeno_kpi.required' => 'Ingresa el desempeño (0 a 100).',
            'desempeno_kpi.max'      => 'El desempeño debe estar entre 0 y 100.',
        ]);

        $reporte->sesion->evaluado->update(['desempeno_kpi' => $data['desempeno_kpi']]);

        $reporte->update(['estado' => 'pending']);
        app(\App\Services\ReporteIAService::class)->generar($reporte);

        return redirect()->route('admin.reportes.show', $reporte)
            ->with('success', 'Desempeño guardado y análisis de movilidad interna regenerado.');
    }
}
