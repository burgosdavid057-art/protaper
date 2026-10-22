<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Services\HojasVida\ClasificadorHojasVida;
use App\Services\HojasVida\ProcesadorHojasVida;
use App\Services\HojasVida\RecepcionHojaVida;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Convocatorias: lo que busca cada agencia de práctica y las hojas de vida que
 * se comparan contra ese perfil.
 */
class ConvocatoriaController extends Controller
{
    public function index(): View
    {
        $convocatorias = Convocatoria::withCount([
            'hojasVida',
            'hojasVida as analizadas_count' => fn ($q) => $q->where('estado', 'analizada'),
            'hojasVida as en_cola_count'    => fn ($q) => $q->whereIn('estado', ['pendiente', 'procesando']),
        ])->latest()->paginate(20);

        return view('admin.convocatorias.index', compact('convocatorias'));
    }

    public function create(): View
    {
        return view('admin.convocatorias.create', [
            'convocatoria' => new Convocatoria([
                'peso_guia'   => (int) config('hojas_vida.peso_guia_defecto', 40),
                'por_grupo'   => (int) config('hojas_vida.por_grupo_defecto', 3),
                'periodo'     => self::periodoActual(),
                'link_activo' => true,
                'max_envios'  => 200,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $datos['token'] = Str::random(48);
        $datos['created_by'] = $request->user()->id;

        $convocatoria = Convocatoria::create($datos);

        return redirect()->route('admin.convocatorias.show', $convocatoria)
            ->with('success', 'Convocatoria creada. Ya puedes subir hojas de vida o compartir el link con los estudiantes.');
    }

    public function show(Convocatoria $convocatoria): View
    {
        $hojas = $convocatoria->hojasVida()->orderBy('id')->get();
        $analizadas = $hojas->where('estado', 'analizada');
        $terna = ClasificadorHojasVida::clasificar($analizadas, (int) $convocatoria->por_grupo);

        return view('admin.convocatorias.show', [
            'convocatoria' => $convocatoria,
            'hojas'        => $hojas,
            'terna'        => $terna,
            'enCola'       => $hojas->whereIn('estado', ['pendiente', 'procesando'])->count(),
            'fallidas'     => $hojas->where('estado', 'fallida'),
            'grupoDe'      => self::grupoPorHoja($terna),
        ]);
    }

    public function edit(Convocatoria $convocatoria): View
    {
        return view('admin.convocatorias.edit', compact('convocatoria'));
    }

    public function update(Request $request, Convocatoria $convocatoria): RedirectResponse
    {
        $antes = $convocatoria->only(['ambito', 'requisitos', 'deseables', 'excluyentes', 'semestre_minimo', 'nivel_practica', 'descripcion', 'cargo', 'peso_guia']);
        $convocatoria->update($this->validar($request));

        // Si cambió el perfil, los análisis ya hechos quedaron contra el anterior.
        $cambioPerfil = $antes != $convocatoria->only(array_keys($antes));
        $aviso = $cambioPerfil && $convocatoria->hojasVida()->where('estado', 'analizada')->exists()
            ? ' Cambiaste el perfil: usa «Reanalizar todas» para que los resultados lo tengan en cuenta.'
            : '';

        return redirect()->route('admin.convocatorias.show', $convocatoria)
            ->with('success', 'Convocatoria actualizada.' . $aviso);
    }

    public function destroy(Convocatoria $convocatoria): RedirectResponse
    {
        // Los archivos de las estudiantes no deben quedar en disco sin registro.
        Storage::disk('local')->deleteDirectory("hv/{$convocatoria->id}");
        $convocatoria->delete();

        return redirect()->route('admin.convocatorias.index')->with('success', 'Convocatoria eliminada con sus hojas de vida.');
    }

    public function alternarLink(Convocatoria $convocatoria): RedirectResponse
    {
        $convocatoria->update(['link_activo' => ! $convocatoria->link_activo]);

        return back()->with('success', $convocatoria->link_activo ? 'El link volvió a recibir hojas de vida.' : 'El link quedó cerrado: ya no recibe hojas de vida.');
    }

    /** Vuelve a poner en cola todas las ya analizadas o fallidas. */
    public function reanalizar(Convocatoria $convocatoria): RedirectResponse
    {
        $n = $convocatoria->hojasVida()->whereIn('estado', ['analizada', 'fallida'])
            ->update(['estado' => 'pendiente', 'intentos' => 0, 'error' => null, 'procesando_desde' => null]);

        return back()->with('success', "{$n} hojas de vida volvieron a la cola de análisis.");
    }

    /**
     * AJAX: recibe UNA hoja de vida de la carga en lote. El navegador manda
     * los archivos de a uno: así no chocan los límites de PHP (archivos y
     * tamaño por petición) y cada archivo informa su propio error.
     */
    public function subir(Request $request, Convocatoria $convocatoria, RecepcionHojaVida $recepcion): JsonResponse
    {
        $request->validate([
            'archivo'    => RecepcionHojaVida::reglasArchivo(),
            // La coordinación declara que tiene la autorización de los estudiantes (Ley 1581).
            'autorizado' => ['accepted'],
        ], [
            'archivo.mimes'       => 'Solo se aceptan PDF o Word (.docx).',
            'archivo.max'         => 'El archivo supera ' . (int) (config('hojas_vida.archivo.max_kb') / 1024) . ' MB.',
            'autorizado.accepted' => 'Confirma que la coordinación tiene la autorización de los estudiantes.',
        ]);
        $archivo = $request->file('archivo');

        if (! RecepcionHojaVida::contenidoValido($archivo)) {
            return response()->json(['mensaje' => 'El contenido no corresponde a un PDF o Word válido.'], 422);
        }
        if ($ya = RecepcionHojaVida::duplicada($convocatoria, RecepcionHojaVida::huella($archivo))) {
            return response()->json(['mensaje' => 'Ya estaba cargada (mismo archivo que «' . $ya->archivo_nombre . '»).'], 422);
        }

        // consentimiento_at registra la declaración de la coordinación.
        $hoja = $recepcion->guardar($convocatoria, $archivo, 'lote', ['consentimiento_at' => now()]);

        return response()->json(['ok' => true, 'id' => $hoja->id, 'nombre' => $hoja->nombreVisible()]);
    }

    /**
     * AJAX: analiza la siguiente hoja de vida en cola. No espera a Groq: si
     * pide esperar, se le dice al navegador cuánto y él vuelve a llamar.
     */
    public function procesar(Convocatoria $convocatoria, ProcesadorHojasVida $procesador): JsonResponse
    {
        // Si el navegador se va a mitad de un análisis, que termine igual.
        ignore_user_abort(true);
        @set_time_limit(180);

        $r = $procesador->siguiente($convocatoria, 0);
        $hoja = $r['hoja'];

        return response()->json([
            'pendientes' => $r['pendientes'],
            'esperar'    => $r['esperar'],
            'hoja'       => $hoja ? [
                'id'      => $hoja->id,
                'nombre'  => $hoja->nombreVisible(),
                'estado'  => $hoja->estado,
                'puntaje' => $hoja->puntaje_total,
                'error'   => $hoja->estado === 'fallida' ? $hoja->error : null,
            ] : null,
        ]);
    }

    /** Informe consolidado para la agencia (imprimible / Guardar como PDF). */
    public function informe(Convocatoria $convocatoria): View
    {
        $analizadas = $convocatoria->hojasVida()->where('estado', 'analizada')->get();
        $terna = ClasificadorHojasVida::clasificar($analizadas, (int) $convocatoria->por_grupo);

        return view('admin.convocatorias.informe', [
            'convocatoria' => $convocatoria,
            'terna'        => $terna,
            'grupoDe'      => self::grupoPorHoja($terna),
            'sinAnalizar'  => $convocatoria->hojasVida()->where('estado', '!=', 'analizada')->count(),
        ]);
    }

    // ────────────────────────────────────────────────────────────────────

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'agencia'         => ['required', 'string', 'max:150'],
            'cargo'           => ['nullable', 'string', 'max:150'],
            'ambito'          => ['required', Rule::in(array_keys((array) config('hojas_vida.ambitos')))],
            'periodo'         => ['nullable', 'regex:/^\d{4}-[12]$/'],
            'descripcion'     => ['nullable', 'string', 'max:2000'],
            'requisitos'      => ['nullable', 'string', 'max:4000'],
            'deseables'       => ['nullable', 'string', 'max:2000'],
            'excluyentes'     => ['nullable', 'string', 'max:2000'],
            'semestre_minimo' => ['nullable', 'integer', 'between:1,12'],
            'nivel_practica'  => ['nullable', Rule::in(['I', 'II'])],
            'peso_guia'       => ['required', 'integer', 'between:0,100'],
            'por_grupo'       => ['required', 'integer', 'between:1,10'],
            'max_envios'      => ['required', 'integer', 'between:1,2000'],
            'link_activo'     => ['nullable', 'boolean'],
        ], [
            'periodo.regex' => 'El periodo va como AAAA-1 o AAAA-2 (p. ej. 2026-2).',
        ]);

        // Los textareas llegan con una frase por línea.
        $datos['requisitos'] = self::lineas($datos['requisitos'] ?? '');
        $datos['deseables'] = self::lineas($datos['deseables'] ?? '');
        $datos['excluyentes'] = self::lineas($datos['excluyentes'] ?? '');
        $datos['link_activo'] = $request->boolean('link_activo');

        return $datos;
    }

    /** @return list<string> */
    private static function lineas(string $texto): array
    {
        return collect(preg_split('/\R/u', $texto) ?: [])
            // Quita viñetas y numeración ("- ", "• ", "1. ", "2) "), no números del texto.
            ->map(fn ($l) => trim(preg_replace('/^\s*(?:[\-–•*]|\d{1,2}[.)])\s*/u', '', $l)))
            ->filter(fn ($l) => $l !== '')
            ->map(fn ($l) => Str::limit($l, 250, ''))
            ->unique()
            ->take(25)
            ->values()
            ->all();
    }

    /** 2026-2 en el segundo semestre del año, 2026-1 en el primero. */
    private static function periodoActual(): string
    {
        return now()->year . '-' . (now()->month >= 7 ? 2 : 1);
    }

    /** id de hoja => 'mejores' | 'intermedias' | 'lejanas' */
    private static function grupoPorHoja(array $terna): array
    {
        $grupo = [];
        foreach (['mejores', 'intermedias', 'lejanas'] as $g) {
            foreach ($terna[$g] as $h) {
                $grupo[$h->id] = $g;
            }
        }

        return $grupo;
    }
}
