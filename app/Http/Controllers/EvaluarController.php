<?php

namespace App\Http\Controllers;

use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class EvaluarController extends Controller
{
    public function registro(string $token)
    {
        $invite = InviteLink::where('token', $token)->firstOrFail();

        if (! $invite->isValid()) {
            abort(410, 'Este enlace ya no es válido.');
        }

        return view('evaluar.registro', compact('invite', 'token'));
    }

    public function storeRegistro(Request $request, string $token)
    {
        $invite = InviteLink::where('token', $token)->firstOrFail();

        if (! $invite->isValid()) {
            abort(410, 'Este enlace ya no es válido.');
        }

        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|min:8|confirmed',
            'cedula'           => 'nullable|string|max:20',
            'fecha_nacimiento' => 'nullable|date',
            'ciudad'           => 'nullable|string|max:100',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'evaluado',
        ]);

        $evaluado = Evaluado::create([
            'user_id'        => $user->id,
            'invite_link_id' => $invite->id,
            'cedula'         => $data['cedula'] ?? null,
            'fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
            'ciudad'         => $data['ciudad'] ?? null,
            'cargo'          => $invite->cargo,
            'area'           => $invite->area,
            'ruta'           => $invite->ruta,
        ]);

        $invite->increment('uses');

        $sesion = SesionEvaluacion::create([
            'evaluado_id' => $evaluado->id,
            'estado'      => 'pendiente',
        ]);

        Auth::login($user);

        return redirect()->route('evaluacion.inicio');
    }
}
