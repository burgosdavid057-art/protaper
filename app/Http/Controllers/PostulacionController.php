<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use App\Models\HojaVida;
use App\Services\HojasVida\ProcesadorHojasVida;
use App\Services\HojasVida\RecepcionHojaVida;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Link público de una convocatoria: la estudiante deja sus datos y sube su
 * hoja de vida. No crea cuenta ni ve el análisis (es para la coordinación).
 */
class PostulacionController extends Controller
{
    public function show(string $token): View
    {
        $convocatoria = $this->convocatoria($token);

        if (! $convocatoria->recibeEnLinea()) {
            return view('postulacion.cerrada', compact('convocatoria'));
        }

        return view('postulacion.show', compact('convocatoria'));
    }

    public function store(Request $request, string $token, RecepcionHojaVida $recepcion): JsonResponse|RedirectResponse
    {
        $convocatoria = $this->convocatoria($token);
        if (! $convocatoria->recibeEnLinea()) {
            throw ValidationException::withMessages(['archivo' => 'Esta convocatoria ya no recibe hojas de vida.']);
        }

        // Mismas reglas de "solo letras / solo números" que el registro de candidatos.
        $datos = $request->validate([
            'nombre'        => ['required', 'string', 'max:150', 'regex:/^[\p{L}\p{M}\s.\x27-]+$/u'],
            'documento'     => ['required', 'regex:/^\d{5,15}$/'],
            'correo'        => ['required', 'email:rfc', 'max:150'],
            'celular'       => ['required', 'regex:/^[0-9()+\s-]{7,20}$/'],
            'semestre'      => ['required', 'integer', 'between:1,12'],
            'nivel'         => ['required', 'in:I,II'],
            'archivo'       => RecepcionHojaVida::reglasArchivo(),
            'consentimiento'=> ['accepted'],
        ], [
            'nombre.regex'            => 'El nombre solo puede tener letras.',
            'documento.regex'         => 'Escribe el documento solo con números, sin puntos ni comas.',
            'celular.regex'           => 'Escribe un número de celular válido.',
            'archivo.required'        => 'Adjunta tu hoja de vida.',
            'archivo.mimes'           => 'La hoja de vida debe ser PDF o Word (.docx).',
            'archivo.max'             => 'La hoja de vida no puede superar ' . (int) (config('hojas_vida.archivo.max_kb') / 1024) . ' MB.',
            'consentimiento.accepted' => 'Debes autorizar el tratamiento de tus datos para postularte.',
        ]);

        $archivo = $request->file('archivo');
        if (! RecepcionHojaVida::contenidoValido($archivo)) {
            throw ValidationException::withMessages(['archivo' => 'El archivo no es un PDF o Word válido.']);
        }
        if (RecepcionHojaVida::duplicada($convocatoria, RecepcionHojaVida::huella($archivo))) {
            throw ValidationException::withMessages(['archivo' => 'Este mismo archivo ya fue recibido en esta convocatoria.']);
        }
        if ($convocatoria->hojasVida()->where('documento', $datos['documento'])->exists()) {
            throw ValidationException::withMessages([
                'documento' => 'Ya recibimos una hoja de vida con este documento. Si necesitas cambiarla, escríbele a la coordinación de prácticas.',
            ]);
        }

        $hoja = $recepcion->guardar($convocatoria, $archivo, 'link', [
            'nombre'            => trim(preg_replace('/\s+/u', ' ', $datos['nombre'])),
            'documento'         => $datos['documento'],
            'correo'            => mb_strtolower($datos['correo']),
            'celular'           => preg_replace('/\D/', '', $datos['celular']),
            'semestre'          => (int) $datos['semestre'],
            'nivel_practica'    => $datos['nivel'],
            'consentimiento_at' => now(),
            'ip'                => $request->ip(),
        ]);

        // El análisis corre después de responder: la estudiante no espera a la IA.
        $id = $hoja->id;
        dispatch(function () use ($id) {
            if ($h = HojaVida::find($id)) {
                app(ProcesadorHojasVida::class)->procesarSiEstaLibre($h, 150);
            }
        })->afterResponse();

        $destino = route('postulacion.enviada', ['token' => $token]);

        return $request->expectsJson()
            ? response()->json(['redirect' => $destino])
            : redirect($destino);
    }

    public function enviada(string $token): View
    {
        return view('postulacion.enviada', ['convocatoria' => $this->convocatoria($token)]);
    }

    private function convocatoria(string $token): Convocatoria
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{20,64}$/', $token), 404);

        return Convocatoria::where('token', $token)->firstOrFail();
    }
}
