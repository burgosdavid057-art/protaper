<?php

namespace App\Http\Controllers;

use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        // ── Bloqueo por IP ─────────────────────────────────────────────────
        $ip = $request->ip();
        $yaRegistrado = Evaluado::where('ip_registro', $ip)
            ->where('invite_link_id', $invite->id)
            ->exists();

        if ($yaRegistrado) {
            return back()->with('error', 'Ya existe un registro desde esta dirección IP para esta convocatoria. Si cree que esto es un error, contacte a Gestión Humana.');
        }

        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|min:8|confirmed',
            'cedula'           => 'required|string|max:20',
            'fecha_nacimiento' => 'required|date|before:-16 years',
            'ciudad'           => 'required|string|max:100',
            'cv'               => 'required|file|mimes:pdf,doc,docx|max:5120',
            'cedula_doc'       => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'foto'             => 'required|file|mimes:jpg,jpeg,png|max:3072',
            'otros'            => 'nullable|file|mimes:pdf,jpg,jpeg,png,zip|max:10240',
            'acepta_terminos'  => 'required|accepted',
        ], [
            'cedula.required'          => 'El número de cédula es obligatorio.',
            'fecha_nacimiento.before'  => 'Debe ser mayor de 16 años.',
            'cv.required'              => 'La hoja de vida es obligatoria.',
            'cedula_doc.required'      => 'El documento de cédula es obligatorio.',
            'foto.required'            => 'La foto reciente es obligatoria.',
            'acepta_terminos.required' => 'Debe aceptar el tratamiento de datos personales.',
            'acepta_terminos.accepted' => 'Debe aceptar el tratamiento de datos personales.',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'evaluado',
        ]);

        $dirBase = "docs/{$user->id}";
        $cvPath       = $request->file('cv')->storeAs($dirBase, 'cv_' . Str::uuid() . '.' . $request->file('cv')->extension(), 'local');
        $cedulaPath   = $request->file('cedula_doc')->storeAs($dirBase, 'cedula_' . Str::uuid() . '.' . $request->file('cedula_doc')->extension(), 'local');
        $fotoPath     = $request->file('foto')->storeAs($dirBase, 'foto_' . Str::uuid() . '.' . $request->file('foto')->extension(), 'local');
        $otrosPath    = null;
        if ($request->hasFile('otros')) {
            $otrosPath = $request->file('otros')->storeAs($dirBase, 'otros_' . Str::uuid() . '.' . $request->file('otros')->extension(), 'local');
        }

        $evaluado = Evaluado::create([
            'user_id'               => $user->id,
            'invite_link_id'        => $invite->id,
            'cedula'                => $data['cedula'],
            'fecha_nacimiento'      => $data['fecha_nacimiento'],
            'ciudad'                => $data['ciudad'],
            'cargo'                 => $invite->cargo,
            'area'                  => $invite->area,
            'ruta'                  => $invite->ruta,
            'ip_registro'           => $ip,
            'acepta_terminos'       => true,
            'terminos_aceptados_at' => now(),
            'cv_path'               => $cvPath,
            'cedula_path'           => $cedulaPath,
            'foto_path'             => $fotoPath,
        ]);

        $invite->increment('uses');

        SesionEvaluacion::create([
            'evaluado_id' => $evaluado->id,
            'estado'      => 'pendiente',
        ]);

        Auth::login($user);

        return redirect()->route('evaluacion.inicio');
    }
}
