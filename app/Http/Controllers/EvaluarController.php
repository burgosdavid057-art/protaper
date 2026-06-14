<?php

namespace App\Http\Controllers;

use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvaluarController extends Controller
{
    public function bienvenida(string $token)
    {
        $invite = InviteLink::where('token', $token)->firstOrFail();

        if (! $invite->isValid()) {
            abort(410, 'Este enlace ya no es válido o ha expirado.');
        }

        return view('evaluar.bienvenida', compact('invite', 'token'));
    }

    public function registro(string $token)
    {
        $invite = InviteLink::where('token', $token)->firstOrFail();

        if (! $invite->isValid()) {
            abort(410, 'Este enlace ya no es válido o ha expirado.');
        }

        return view('evaluar.registro', compact('invite', 'token'));
    }

    public function storeRegistro(Request $request, string $token)
    {
        $invite = InviteLink::where('token', $token)->firstOrFail();

        if (! $invite->isValid()) {
            abort(410, 'Este enlace ya no es válido o ha expirado.');
        }

        // Validación primero. Con peticiones AJAX (Accept: application/json),
        // un fallo devuelve JSON 422 automáticamente y el formulario NO se recarga,
        // por lo que los archivos adjuntos se conservan en el cliente.
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|min:8|confirmed',
            'cedula'           => 'required|string|max:20',
            'fecha_nacimiento' => 'required|date|before:-16 years',
            'ciudad'           => 'required|string|max:100',
            'telefono'         => 'required|string|max:30',
            'direccion'        => 'required|string|max:255',
            'cv'               => 'required|file|mimes:pdf,doc,docx|max:5120',
            'cedula_doc'       => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'foto'             => 'required|file|mimes:jpg,jpeg,png|max:3072',
            'otros'            => 'nullable|array|max:6',
            'otros.*'          => 'file|mimes:pdf,jpg,jpeg,png,zip,doc,docx|max:10240',
            'acepta_terminos'  => 'required|accepted',
        ], [
            'name.required'            => 'El nombre completo es obligatorio.',
            'email.required'           => 'El correo electrónico es obligatorio.',
            'email.unique'             => 'Este correo ya está registrado.',
            'password.min'             => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'       => 'Las contraseñas no coinciden.',
            'cedula.required'          => 'El número de cédula es obligatorio.',
            'fecha_nacimiento.before'  => 'Debe ser mayor de 16 años.',
            'telefono.required'        => 'El teléfono de contacto es obligatorio.',
            'direccion.required'       => 'La dirección de residencia es obligatoria.',
            'cv.required'              => 'La hoja de vida es obligatoria.',
            'cedula_doc.required'      => 'El documento de cédula es obligatorio.',
            'foto.required'            => 'La foto reciente es obligatoria.',
            'otros.*.mimes'            => 'Cada documento adicional debe ser PDF, imagen, ZIP o Word.',
            'otros.*.max'             => 'Cada documento adicional no puede superar 10 MB.',
            'acepta_terminos.required' => 'Debe aceptar el tratamiento de datos personales.',
            'acepta_terminos.accepted' => 'Debe aceptar el tratamiento de datos personales.',
        ]);

        // Bloqueo por IP (después de validar; con AJAX no se pierde el formulario).
        $ip = $request->ip();
        $yaRegistrado = Evaluado::where('ip_registro', $ip)
            ->where('invite_link_id', $invite->id)
            ->exists();

        if ($yaRegistrado) {
            $msg = 'Ya existe un registro desde esta dirección IP para esta convocatoria. Si cree que es un error, contacte a Gestión Humana.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'errors' => ['general' => [$msg]]], 422);
            }
            return back()->with('error', $msg)->withInput();
        }

        // Toda la persistencia en una transacción: si algo falla, no queda un
        // User huérfano que bloquee el reintento por el correo único.
        try {
            $user = DB::transaction(function () use ($request, $invite, $data, $ip) {
                $user = User::create([
                    'name'     => $data['name'],
                    'email'    => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role'     => 'evaluado',
                ]);

                $dirBase    = "docs/{$user->id}";
                $cvPath     = $request->file('cv')->storeAs($dirBase, 'cv_' . Str::uuid() . '.' . $request->file('cv')->extension(), 'local');
                $cedulaPath = $request->file('cedula_doc')->storeAs($dirBase, 'cedula_' . Str::uuid() . '.' . $request->file('cedula_doc')->extension(), 'local');
                $fotoPath   = $request->file('foto')->storeAs($dirBase, 'foto_' . Str::uuid() . '.' . $request->file('foto')->extension(), 'local');

                $otrosDocs = [];
                foreach ((array) $request->file('otros', []) as $file) {
                    if (! $file) continue;
                    $p = $file->storeAs($dirBase, 'otro_' . Str::uuid() . '.' . $file->extension(), 'local');
                    $otrosDocs[] = [
                        'path'   => $p,
                        'nombre' => $file->getClientOriginalName(),
                        'size'   => $file->getSize(),
                    ];
                }

                $evaluado = Evaluado::create([
                    'user_id'               => $user->id,
                    'invite_link_id'        => $invite->id,
                    'cedula'                => $data['cedula'],
                    'fecha_nacimiento'      => $data['fecha_nacimiento'],
                    'ciudad'                => $data['ciudad'],
                    'telefono'              => $data['telefono'],
                    'direccion'             => $data['direccion'],
                    'cargo'                 => $invite->cargo,
                    'area'                  => $invite->area,
                    'ruta'                  => $invite->ruta,
                    'ip_registro'           => $ip,
                    'acepta_terminos'       => true,
                    'terminos_aceptados_at' => now(),
                    'cv_path'               => $cvPath,
                    'cedula_path'           => $cedulaPath,
                    'foto_path'             => $fotoPath,
                    'otros_docs'            => $otrosDocs,
                ]);

                $invite->increment('uses');

                SesionEvaluacion::create([
                    'evaluado_id' => $evaluado->id,
                    'estado'      => 'pendiente',
                ]);

                return $user;
            });
        } catch (\Throwable $e) {
            report($e);
            $msg = 'No se pudo completar el registro. Por favor inténtalo de nuevo.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'errors' => ['general' => [$msg]]], 500);
            }
            return back()->with('error', $msg)->withInput();
        }

        Auth::login($user);

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('evaluacion.inicio')]);
        }

        return redirect()->route('evaluacion.inicio');
    }
}
