<?php

namespace App\Http\Controllers;

use App\Models\CognitivoPregunta;
use App\Models\CognitivoRespuesta;
use App\Models\CognitivoSesion;
use App\Models\DiscBloque;
use App\Models\DiscRespuesta;
use App\Models\DiscScore;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\SituacionalRespuesta;
use App\Models\SituacionalSituacion;
use App\Services\DiscScoringService;
use App\Services\ReporteIAService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluacionController extends Controller
{
    /** Duración por defecto de la prueba de conocimiento (fase 1), en segundos. Cada proceso puede cambiarla. */
    public const TIEMPO_FASE1 = 360;

    /** Segundos de gracia tras agotarse el tiempo para aceptar una respuesta que iba en camino. */
    private const GRACIA_FASE1 = 20;

    private static function segundosFase1(?\App\Models\InviteLink $invite): int
    {
        return $invite ? $invite->segundosCognitivo() : self::TIEMPO_FASE1;
    }

    public function inicio()
    {
        $evaluado = auth()->user()->evaluado;
        $invite   = $evaluado->inviteLink;
        $sesion   = $evaluado->sesionActiva;

        if (! $sesion) {
            $sesion = SesionEvaluacion::create([
                'evaluado_id' => $evaluado->id,
                'estado'      => 'pendiente',
            ]);
        }

        // 'pendiente' arranca en la primera fase HABILITADA del proceso.
        if ($sesion->estado === 'pendiente') {
            $primer = $invite ? $invite->primerEstado() : 'fase_1';
            return redirect()->route($this->rutaDeEstado($primer));
        }

        return match ($sesion->estado) {
            'fase_1'     => redirect()->route('evaluacion.fase1'),
            'fase_2'     => redirect()->route('evaluacion.fase2'),
            'fase_3'     => redirect()->route('evaluacion.fase3'),
            'completada' => redirect()->route('evaluacion.gracias'),
            default      => view('evaluacion.inicio', compact('sesion', 'evaluado', 'invite')),
        };
    }

    /** Mapea un estado de sesión a su ruta de evaluación. */
    private function rutaDeEstado(string $estado): string
    {
        return match ($estado) {
            'fase_1'     => 'evaluacion.fase1',
            'fase_2'     => 'evaluacion.fase2',
            'fase_3'     => 'evaluacion.fase3',
            'completada' => 'evaluacion.gracias',
            default      => 'evaluacion.fase1',
        };
    }

    // ─── FASE 1: Cognitivo ────────────────────────────────────────────────────

    public function fase1()
    {
        $evaluado = auth()->user()->evaluado;
        $invite   = $evaluado->inviteLink;
        $sesion   = $this->sesionActiva($evaluado);

        // Si el proceso no incluye la fase cognitiva, saltar a la primera habilitada.
        if ($invite && ! $invite->tiene_cognitivo) {
            return redirect()->route($this->rutaDeEstado($invite->primerEstado()));
        }

        if (in_array($sesion->estado, ['fase_2', 'fase_3', 'completada'])) {
            return redirect()->route('evaluacion.inicio');
        }

        $sesion->update(['estado' => 'fase_1', 'iniciada_at' => $sesion->iniciada_at ?? now()]);

        $cognitivoSesion = $sesion->cognitivoSesion ?? CognitivoSesion::create([
            'sesion_evaluacion_id' => $sesion->id,
            'iniciada_at'          => now(),
        ]);

        $cid = $invite?->cuestionario_cognitivo_id;
        $preguntas = CognitivoPregunta::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))
            ->orderBy('orden')->get();

        // El reloj corre en el SERVIDOR: si el candidato recarga, sigue donde iba.
        // (Antes volvía a 6:00 en cada recarga y se podía ganar tiempo.)
        $totalSegundos = self::segundosFase1($invite);
        $transcurridos = (int) abs(now()->diffInSeconds($cognitivoSesion->iniciada_at ?? now()));
        $segundosRestantes = max(0, $totalSegundos - $transcurridos);

        // Lo que ya marcó (se guarda al marcar): al recargar no se pierde nada.
        $guardadas = CognitivoRespuesta::where('cognitivo_sesion_id', $cognitivoSesion->id)
            ->pluck('respuesta_dada', 'cognitivo_pregunta_id')->all();

        return view('evaluacion.fase1', compact('sesion', 'cognitivoSesion', 'preguntas', 'segundosRestantes', 'totalSegundos', 'guardadas'));
    }

    /**
     * Guarda UNA respuesta en el momento en que se marca (Administración, 25-nov):
     * si se cae el internet o se cierra la pestaña, lo marcado no se pierde.
     */
    public function guardarRespuestaFase1(Request $request)
    {
        $evaluado = auth()->user()->evaluado;
        $sesion   = $this->sesionActiva($evaluado);
        $cognitivoSesion = $sesion->cognitivoSesion;
        if (! $cognitivoSesion || $cognitivoSesion->finalizada_at) {
            return response()->json(['guardada' => false, 'motivo' => 'La prueba ya se envió.'], 409);
        }

        $transcurridos = (int) abs(now()->diffInSeconds($cognitivoSesion->iniciada_at ?? now()));
        if ($transcurridos > self::segundosFase1($evaluado->inviteLink) + self::GRACIA_FASE1) {
            return response()->json(['guardada' => false, 'motivo' => 'El tiempo terminó.'], 409);
        }

        $cid = $evaluado->inviteLink?->cuestionario_cognitivo_id;
        $pregunta = CognitivoPregunta::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))
            ->find((int) $request->input('pregunta_id'));
        $dada = (string) $request->input('respuesta');
        if (! $pregunta || ! array_key_exists($dada, $pregunta->opciones())) {
            return response()->json(['guardada' => false, 'motivo' => 'Respuesta no válida.'], 422);
        }

        CognitivoRespuesta::updateOrCreate(
            ['cognitivo_sesion_id' => $cognitivoSesion->id, 'cognitivo_pregunta_id' => $pregunta->id],
            ['respuesta_dada' => $dada, 'es_correcta' => $dada === $pregunta->respuesta_correcta],
        );

        return response()->json(['guardada' => true]);
    }

    public function submitFase1(Request $request)
    {
        $evaluado       = auth()->user()->evaluado;
        $sesion         = $this->sesionActiva($evaluado);
        $cognitivoSesion = $sesion->cognitivoSesion;

        if (! $cognitivoSesion || $cognitivoSesion->finalizada_at) {
            $invite = $evaluado->inviteLink;
            return redirect()->route($this->rutaDeEstado($invite ? $invite->siguienteEstado('fase_1') : 'fase_2'));
        }

        $cid            = $evaluado->inviteLink?->cuestionario_cognitivo_id;
        $preguntas      = CognitivoPregunta::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))
            ->get()->keyBy('id');
        // Lo que ya se guardó al marcar + lo que trae el envío (el envío manda si cambió).
        $respuestas     = CognitivoRespuesta::where('cognitivo_sesion_id', $cognitivoSesion->id)
            ->pluck('respuesta_dada', 'cognitivo_pregunta_id')->all();
        foreach ((array) $request->input('respuestas', []) as $id => $dada) {
            $respuestas[(int) $id] = (string) $dada;
        }
        $tiempoAgotado  = $request->boolean('tiempo_agotado');
        $total          = self::segundosFase1($evaluado->inviteLink);
        $segundosUsados = min($total, (int) $request->input('segundos_usados', $total));

        $correctas = 0;
        foreach ($preguntas as $pregunta) {
            $dada = $respuestas[$pregunta->id] ?? null;
            if ($dada === null || ! array_key_exists($dada, $pregunta->opciones())) continue;
            $esCorrecta = ($dada === $pregunta->respuesta_correcta);
            if ($esCorrecta) $correctas++;
            CognitivoRespuesta::updateOrCreate(
                ['cognitivo_sesion_id' => $cognitivoSesion->id, 'cognitivo_pregunta_id' => $pregunta->id],
                ['respuesta_dada' => $dada, 'es_correcta' => $esCorrecta],
            );
        }

        $score = round(($correctas / max(1, $preguntas->count())) * 100, 2);

        $cognitivoSesion->update([
            'finalizada_at'   => now(),
            'segundos_usados' => $segundosUsados,
            'tiempo_agotado'  => $tiempoAgotado,
            'correctas'       => $correctas,
            'score'           => $score,
        ]);

        $invite   = auth()->user()->evaluado->inviteLink;
        $siguiente = $invite ? $invite->siguienteEstado('fase_1') : 'fase_2';
        $sesion->update(['estado' => $siguiente]);

        return match ($siguiente) {
            'fase_2'     => redirect()->route('evaluacion.fase2'),
            'fase_3'     => redirect()->route('evaluacion.fase3'),
            'completada' => $this->completarSinFases($sesion),
            default      => redirect()->route('evaluacion.fase2'),
        };
    }

    // ─── FASE 2: DISC ────────────────────────────────────────────────────────

    public function fase2()
    {
        $evaluado = auth()->user()->evaluado;
        $invite   = $evaluado->inviteLink;
        $sesion   = $this->sesionActiva($evaluado);

        // Si el proceso no incluye DISC, saltar a la siguiente fase habilitada.
        if ($invite && ! $invite->tiene_disc) {
            return redirect()->route($this->rutaDeEstado($invite->siguienteEstado('fase_2')));
        }

        if (in_array($sesion->estado, ['fase_3', 'completada'])) {
            return redirect()->route('evaluacion.inicio');
        }

        // Si la fase cognitiva está habilitada y aún no se completó, ir a ella primero.
        if ($invite && $invite->tiene_cognitivo && ! optional($sesion->cognitivoSesion)->finalizada_at) {
            return redirect()->route('evaluacion.fase1');
        }

        if (in_array($sesion->estado, ['pendiente', 'fase_1'])) {
            $sesion->update(['estado' => 'fase_2', 'iniciada_at' => $sesion->iniciada_at ?? now()]);
        }

        $cid = $invite?->cuestionario_disc_id;
        $bloques = DiscBloque::with('palabras')
            ->when($cid, fn ($q) => $q->where('cuestionario_id', $cid))
            ->orderBy('orden')->get();

        $respondidos = $sesion->discRespuestas->pluck('disc_bloque_id')->toArray();

        return view('evaluacion.fase2', compact('sesion', 'bloques', 'respondidos'));
    }

    public function submitFase2(Request $request)
    {
        $evaluado = auth()->user()->evaluado;
        $sesion   = $this->sesionActiva($evaluado);

        // El formulario llega como disc[bloqueId][mas_id] y disc[bloqueId][menos_id].
        // El hidden disc[bloqueId][bloque_id] siempre está presente, así que NO se puede
        // confiar en count($disc): hay que validar que cada bloque traiga mas/menos distintos.
        $disc = $request->input('disc', []);
        $cid  = $evaluado->inviteLink?->cuestionario_disc_id;
        $totalBloques = DiscBloque::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))->count();

        $validas = [];
        foreach ($disc as $bloqueId => $valores) {
            $masId       = $valores['mas_id']    ?? null;
            $menosId     = $valores['menos_id']  ?? null;
            $bloqueIdVal = $valores['bloque_id'] ?? $bloqueId;
            if ($masId && $menosId && $masId !== $menosId) {
                $validas[$bloqueIdVal] = ['mas_id' => $masId, 'menos_id' => $menosId];
            }
        }

        if (count($validas) < $totalBloques) {
            return back()->with('error', 'Debe seleccionar una palabra en (+) y otra distinta en (−) en todos los bloques del perfil DISC.');
        }

        DB::transaction(function () use ($validas, $sesion) {
            foreach ($validas as $bloqueIdVal => $v) {
                DiscRespuesta::updateOrCreate(
                    ['sesion_evaluacion_id' => $sesion->id, 'disc_bloque_id' => $bloqueIdVal],
                    ['mas_id' => $v['mas_id'], 'menos_id' => $v['menos_id']]
                );
            }

            $scores = app(DiscScoringService::class)->calcular($sesion);

            DiscScore::updateOrCreate(
                ['sesion_evaluacion_id' => $sesion->id],
                $scores
            );
        });

        $invite    = auth()->user()->evaluado->inviteLink;
        $siguiente = $invite ? $invite->siguienteEstado('fase_2') : 'fase_3';
        $sesion->update(['estado' => $siguiente]);

        return match ($siguiente) {
            'fase_3'     => redirect()->route('evaluacion.fase3'),
            'completada' => $this->completarSinFases($sesion),
            default      => redirect()->route('evaluacion.fase3'),
        };
    }

    // ─── FASE 3: Situacional ─────────────────────────────────────────────────

    public function fase3()
    {
        $evaluado = auth()->user()->evaluado;
        $invite   = $evaluado->inviteLink;
        $sesion   = $this->sesionActiva($evaluado);

        if ($sesion->estado === 'completada') {
            return redirect()->route('evaluacion.gracias');
        }

        // Asegurar que las fases previas habilitadas estén completas.
        if ($invite && $invite->tiene_cognitivo && ! optional($sesion->cognitivoSesion)->finalizada_at) {
            return redirect()->route('evaluacion.fase1');
        }
        if ($invite && $invite->tiene_disc && $sesion->discRespuestas()->count() === 0) {
            return redirect()->route('evaluacion.fase2');
        }

        if ($sesion->estado !== 'fase_3') {
            $sesion->update(['estado' => 'fase_3', 'iniciada_at' => $sesion->iniciada_at ?? now()]);
        }

        $cid = $invite?->cuestionario_situacional_id;
        $situaciones = SituacionalSituacion::with('opciones')
            ->when($cid, fn ($q) => $q->where('cuestionario_id', $cid))
            ->orderBy('orden')->get();

        return view('evaluacion.fase3', compact('sesion', 'situaciones'));
    }

    public function submitFase3(Request $request)
    {
        $evaluado = auth()->user()->evaluado;
        $sesion   = $this->sesionActiva($evaluado);

        $request->validate([
            'respuestas'   => 'required|array',
            'respuestas.*' => 'required|exists:situacional_opciones,id',
        ]);

        // Exigir completitud en servidor (no depender solo del JS): deben venir
        // tantas respuestas como situaciones tenga el cuestionario del proceso.
        $cid = $evaluado->inviteLink?->cuestionario_situacional_id;
        $totalSituaciones = SituacionalSituacion::when($cid, fn ($q) => $q->where('cuestionario_id', $cid))->count();
        if (count($request->input('respuestas')) < $totalSituaciones) {
            return back()->with('error', 'Debe responder todas las situaciones antes de finalizar.');
        }

        // Guardar respuestas y crear reporte dentro de transacción
        $reporte = DB::transaction(function () use ($request, $sesion) {
            foreach ($request->input('respuestas') as $situacionId => $opcionId) {
                $opcion = \App\Models\SituacionalOpcion::findOrFail($opcionId);
                SituacionalRespuesta::updateOrCreate(
                    ['sesion_evaluacion_id' => $sesion->id, 'situacional_situacion_id' => $situacionId],
                    [
                        'situacional_opcion_id'       => $opcionId,
                        'rasgo_personalidad_snapshot' => $opcion->rasgo_personalidad,
                    ]
                );
            }

            // Refrescar relaciones para leer scores recién guardados
            $sesion->load(['cognitivoSesion', 'discScore']);

            $reporte = ReportePsicometrico::create([
                'sesion_evaluacion_id'  => $sesion->id,
                'score_cognitivo'       => $sesion->cognitivoSesion?->score,
                'disc_perfil_dominante' => $sesion->discScore?->perfil_dominante,
                'disc_d'                => $sesion->discScore?->d_mas,
                'disc_i'                => $sesion->discScore?->i_mas,
                'disc_s'                => $sesion->discScore?->s_mas,
                'disc_c'                => $sesion->discScore?->c_mas,
                'estado'                => 'pending',
            ]);

            $sesion->update(['estado' => 'completada', 'completada_at' => now()]);

            return $reporte;
        });

        // IA en segundo plano: el candidato NO espera a Groq. afterResponse()
        // ejecuta la generación DESPUÉS de enviar la respuesta HTTP (funciona en
        // PHP-FPM/Plesk sin worker de cola). El informe es solo para el admin.
        $reporteId = $reporte->id;
        dispatch(function () use ($reporteId) {
            $r = ReportePsicometrico::find($reporteId);
            if ($r) {
                app(ReporteIAService::class)->generar($r);
            }
        })->afterResponse();

        return redirect()->route('evaluacion.gracias');
    }

    public function gracias()
    {
        $evaluado = auth()->user()->evaluado;
        $sesion   = SesionEvaluacion::where('evaluado_id', $evaluado->id)
            ->where('estado', 'completada')
            ->latest()
            ->firstOrFail();

        return view('evaluacion.gracias', compact('sesion', 'evaluado'));
    }

    private function completarSinFases(SesionEvaluacion $sesion)
    {
        $sesion->load(['cognitivoSesion', 'discScore']);

        $reporte = DB::transaction(function () use ($sesion) {
            $r = ReportePsicometrico::create([
                'sesion_evaluacion_id'  => $sesion->id,
                'score_cognitivo'       => $sesion->cognitivoSesion?->score,
                'disc_perfil_dominante' => $sesion->discScore?->perfil_dominante,
                'disc_d'                => $sesion->discScore?->d_mas,
                'disc_i'                => $sesion->discScore?->i_mas,
                'disc_s'                => $sesion->discScore?->s_mas,
                'disc_c'                => $sesion->discScore?->c_mas,
                'estado'                => 'pending',
            ]);
            $sesion->update(['estado' => 'completada', 'completada_at' => now()]);
            return $r;
        });

        // IA en segundo plano (igual que submitFase3): no bloquear al candidato.
        $reporteId = $reporte->id;
        dispatch(function () use ($reporteId) {
            $r = ReportePsicometrico::find($reporteId);
            if ($r) {
                app(ReporteIAService::class)->generar($r);
            }
        })->afterResponse();

        return redirect()->route('evaluacion.gracias');
    }

    private function sesionActiva($evaluado): SesionEvaluacion
    {
        return SesionEvaluacion::where('evaluado_id', $evaluado->id)
            ->latest()
            ->firstOrFail();
    }
}
