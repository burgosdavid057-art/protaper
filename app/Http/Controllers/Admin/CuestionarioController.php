<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CognitivoPregunta;
use App\Models\Cuestionario;
use App\Models\DiscBloque;
use App\Models\DiscPalabra;
use App\Models\InviteLink;
use App\Models\SituacionalOpcion;
use App\Models\SituacionalSituacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CuestionarioController extends Controller
{
    // ─── Cuestionarios ────────────────────────────────────────────────────────

    public function index()
    {
        $cuestionarios = Cuestionario::orderBy('tipo')->orderBy('nombre')->get();
        return view('admin.cuestionarios.index', compact('cuestionarios'));
    }

    public function create()
    {
        return view('admin.cuestionarios.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'tipo'   => 'required|in:cognitivo,disc,situacional',
        ]);

        $cuestionario = Cuestionario::create($data + ['activo' => true]);

        return redirect()->route('admin.cuestionarios.show', $cuestionario)
            ->with('success', 'Cuestionario creado. Ahora agrega sus preguntas.');
    }

    public function show(Cuestionario $cuestionario)
    {
        $cuestionario->load([
            'preguntasCognitivo',
            'bloquesDisc.palabras',
            'situaciones.opciones',
        ]);
        return view('admin.cuestionarios.show', compact('cuestionario'));
    }

    public function update(Request $request, Cuestionario $cuestionario)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'activo' => 'sometimes|boolean',
        ]);
        $data['activo'] = $request->boolean('activo');
        $cuestionario->update($data);

        return back()->with('success', 'Cuestionario actualizado.');
    }

    public function destroy(Cuestionario $cuestionario)
    {
        $enUso = InviteLink::where('cuestionario_cognitivo_id', $cuestionario->id)
            ->orWhere('cuestionario_disc_id', $cuestionario->id)
            ->orWhere('cuestionario_situacional_id', $cuestionario->id)
            ->exists();

        if ($enUso) {
            return back()->with('error', 'No se puede eliminar: este cuestionario está en uso por uno o más procesos.');
        }

        $cuestionario->delete(); // las preguntas quedan con cuestionario_id nulo
        return redirect()->route('admin.cuestionarios')->with('success', 'Cuestionario eliminado.');
    }

    // ─── Preguntas cognitivas ───────────────────────────────────────────────────

    public function createPregunta(Cuestionario $cuestionario)
    {
        abort_unless($cuestionario->tipo === 'cognitivo', 404);
        return view('admin.cuestionarios.cognitivo-pregunta', compact('cuestionario'))
            ->with('pregunta', new CognitivoPregunta());
    }

    public function storePregunta(Request $request, Cuestionario $cuestionario)
    {
        abort_unless($cuestionario->tipo === 'cognitivo', 404);
        $data = $this->validarPregunta($request);

        $data['cuestionario_id'] = $cuestionario->id;
        $data['orden'] = ((int) $cuestionario->preguntasCognitivo()->max('orden')) + 1;
        CognitivoPregunta::create($data);

        return redirect()->route('admin.cuestionarios.show', $cuestionario)
            ->with('success', 'Pregunta agregada.');
    }

    public function editPregunta(Cuestionario $cuestionario, CognitivoPregunta $pregunta)
    {
        abort_unless($cuestionario->tipo === 'cognitivo' && $pregunta->cuestionario_id === $cuestionario->id, 404);
        return view('admin.cuestionarios.cognitivo-pregunta', compact('cuestionario', 'pregunta'));
    }

    public function updatePregunta(Request $request, Cuestionario $cuestionario, CognitivoPregunta $pregunta)
    {
        abort_unless($cuestionario->tipo === 'cognitivo' && $pregunta->cuestionario_id === $cuestionario->id, 404);
        $pregunta->update($this->validarPregunta($request));

        return redirect()->route('admin.cuestionarios.show', $cuestionario)
            ->with('success', 'Pregunta actualizada.');
    }

    public function destroyPregunta(Cuestionario $cuestionario, CognitivoPregunta $pregunta)
    {
        abort_unless($pregunta->cuestionario_id === $cuestionario->id, 404);
        $pregunta->delete();

        return back()->with('success', 'Pregunta eliminada.');
    }

    private function validarPregunta(Request $request): array
    {
        return $request->validate([
            'enunciado'          => 'required|string|max:1000',
            'opcion_a'           => 'required|string|max:255',
            'opcion_b'           => 'required|string|max:255',
            'opcion_c'           => 'required|string|max:255',
            'opcion_d'           => 'required|string|max:255',
            'respuesta_correcta' => 'required|in:A,B,C,D',
            'categoria'          => 'nullable|string|max:100',
        ], [
            'respuesta_correcta.in'       => 'Selecciona cuál opción (A–D) es la correcta.',
            'respuesta_correcta.required' => 'Selecciona cuál opción (A–D) es la correcta.',
        ]);
    }

    // ─── Bloques DISC ────────────────────────────────────────────────────────
    // Cada bloque tiene 4 palabras, una por eje (D/I/S/C). El eje es oculto al evaluado.

    private const EJES = ['D', 'I', 'S', 'C'];

    public function createBloque(Cuestionario $cuestionario)
    {
        abort_unless($cuestionario->tipo === 'disc', 404);
        return view('admin.cuestionarios.disc-bloque', compact('cuestionario'))->with('bloque', new DiscBloque());
    }

    public function storeBloque(Request $request, Cuestionario $cuestionario)
    {
        abort_unless($cuestionario->tipo === 'disc', 404);
        $palabras = $this->validarBloque($request);

        DB::transaction(function () use ($cuestionario, $palabras) {
            $bloque = DiscBloque::create([
                'cuestionario_id' => $cuestionario->id,
                'orden'           => ((int) $cuestionario->bloquesDisc()->max('orden')) + 1,
            ]);
            foreach (self::EJES as $i => $eje) {
                DiscPalabra::create([
                    'disc_bloque_id' => $bloque->id,
                    'palabra'        => $palabras[$eje],
                    'eje'            => $eje,
                    'orden'          => $i + 1,
                ]);
            }
        });

        return redirect()->route('admin.cuestionarios.show', $cuestionario)->with('success', 'Bloque agregado.');
    }

    public function editBloque(Cuestionario $cuestionario, DiscBloque $bloque)
    {
        abort_unless($cuestionario->tipo === 'disc' && $bloque->cuestionario_id === $cuestionario->id, 404);
        $bloque->load('palabras');
        return view('admin.cuestionarios.disc-bloque', compact('cuestionario', 'bloque'));
    }

    public function updateBloque(Request $request, Cuestionario $cuestionario, DiscBloque $bloque)
    {
        abort_unless($cuestionario->tipo === 'disc' && $bloque->cuestionario_id === $cuestionario->id, 404);
        $palabras = $this->validarBloque($request);

        DB::transaction(function () use ($bloque, $palabras) {
            foreach (self::EJES as $i => $eje) {
                DiscPalabra::updateOrCreate(
                    ['disc_bloque_id' => $bloque->id, 'eje' => $eje],
                    ['palabra' => $palabras[$eje], 'orden' => $i + 1]
                );
            }
        });

        return redirect()->route('admin.cuestionarios.show', $cuestionario)->with('success', 'Bloque actualizado.');
    }

    public function destroyBloque(Cuestionario $cuestionario, DiscBloque $bloque)
    {
        abort_unless($bloque->cuestionario_id === $cuestionario->id, 404);
        $bloque->delete(); // cascada elimina las palabras
        return back()->with('success', 'Bloque eliminado.');
    }

    private function validarBloque(Request $request): array
    {
        $data = $request->validate([
            'palabras'   => 'required|array',
            'palabras.D' => 'required|string|max:60',
            'palabras.I' => 'required|string|max:60',
            'palabras.S' => 'required|string|max:60',
            'palabras.C' => 'required|string|max:60',
        ], [
            'palabras.*.required' => 'Cada eje (D, I, S, C) debe tener una palabra.',
        ]);
        return $data['palabras'];
    }

    // ─── Situaciones ───────────────────────────────────────────────────────────
    // Cada situación tiene un enunciado y 4 opciones (A-D), con un rasgo oculto por opción.

    private const LETRAS = ['A', 'B', 'C', 'D'];

    public function createSituacion(Cuestionario $cuestionario)
    {
        abort_unless($cuestionario->tipo === 'situacional', 404);
        return view('admin.cuestionarios.situacion', compact('cuestionario'))->with('situacion', new SituacionalSituacion());
    }

    public function storeSituacion(Request $request, Cuestionario $cuestionario)
    {
        abort_unless($cuestionario->tipo === 'situacional', 404);
        [$enunciado, $opciones] = $this->validarSituacion($request);

        DB::transaction(function () use ($cuestionario, $enunciado, $opciones) {
            $situacion = SituacionalSituacion::create([
                'cuestionario_id' => $cuestionario->id,
                'orden'           => ((int) $cuestionario->situaciones()->max('orden')) + 1,
                'enunciado'       => $enunciado,
            ]);
            foreach (self::LETRAS as $letra) {
                SituacionalOpcion::create([
                    'situacional_situacion_id' => $situacion->id,
                    'letra'                    => $letra,
                    'texto'                    => $opciones[$letra]['texto'],
                    'rasgo_personalidad'       => $opciones[$letra]['rasgo'],
                    'color'                    => $opciones[$letra]['color'] ?? null,
                    'rol_sugerido'             => $opciones[$letra]['rol'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.cuestionarios.show', $cuestionario)->with('success', 'Situación agregada.');
    }

    public function editSituacion(Cuestionario $cuestionario, SituacionalSituacion $situacion)
    {
        abort_unless($cuestionario->tipo === 'situacional' && $situacion->cuestionario_id === $cuestionario->id, 404);
        $situacion->load('opciones');
        return view('admin.cuestionarios.situacion', compact('cuestionario', 'situacion'));
    }

    public function updateSituacion(Request $request, Cuestionario $cuestionario, SituacionalSituacion $situacion)
    {
        abort_unless($cuestionario->tipo === 'situacional' && $situacion->cuestionario_id === $cuestionario->id, 404);
        [$enunciado, $opciones] = $this->validarSituacion($request);

        DB::transaction(function () use ($situacion, $enunciado, $opciones) {
            $situacion->update(['enunciado' => $enunciado]);
            foreach (self::LETRAS as $letra) {
                SituacionalOpcion::updateOrCreate(
                    ['situacional_situacion_id' => $situacion->id, 'letra' => $letra],
                    [
                        'texto'              => $opciones[$letra]['texto'],
                        'rasgo_personalidad' => $opciones[$letra]['rasgo'],
                        'color'              => $opciones[$letra]['color'] ?? null,
                        'rol_sugerido'       => $opciones[$letra]['rol'] ?? null,
                    ]
                );
            }
        });

        return redirect()->route('admin.cuestionarios.show', $cuestionario)->with('success', 'Situación actualizada.');
    }

    public function destroySituacion(Cuestionario $cuestionario, SituacionalSituacion $situacion)
    {
        abort_unless($situacion->cuestionario_id === $cuestionario->id, 404);
        $situacion->delete(); // cascada elimina las opciones
        return back()->with('success', 'Situación eliminada.');
    }

    /** Colores disponibles para la Prueba General (mapean a competencias). */
    public const COLORES = ['Turquesa', 'Azul', 'Verde', 'Rojo', 'Fucsia', 'Naranja', 'Morado', 'Amarillo', 'Riesgo Crítico'];

    /** @return array{0:string,1:array} [enunciado, opciones por letra] */
    private function validarSituacion(Request $request): array
    {
        $reglas = ['enunciado' => 'required|string|max:1000', 'opciones' => 'required|array'];
        foreach (['A', 'B', 'C', 'D'] as $l) {
            $reglas["opciones.{$l}.texto"] = 'required|string|max:500';
            $reglas["opciones.{$l}.rasgo"] = 'required|string|max:255';
            $reglas["opciones.{$l}.color"] = ['nullable', 'string', \Illuminate\Validation\Rule::in(self::COLORES)];
            $reglas["opciones.{$l}.rol"]   = 'nullable|string|max:150';
        }

        $data = $request->validate($reglas, [
            'opciones.*.texto.required' => 'Cada opción (A–D) debe tener un texto.',
            'opciones.*.rasgo.required' => 'Cada opción debe tener un rasgo de personalidad.',
        ]);

        return [$data['enunciado'], $data['opciones']];
    }
}
