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
        // Validación por tipo de campo (la barrera de seguridad real es el servidor).
        // \p{L} = letras (incl. acentos), \p{M} = tildes/diacríticos, \p{N} = dígitos.
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:120', 'regex:/^[\p{L}\p{M}\s.\x27-]+$/u'],
            'email'            => 'required|email:rfc|max:150',
            'password'         => 'required|min:8|max:100|confirmed',
            'tipo_documento'   => ['required', 'in:' . implode(',', array_keys(Evaluado::TIPOS_DOCUMENTO))],
            // Pasaporte y PPT pueden llevar letras; cédulas solo números.
            'cedula'           => ['required', $request->input('tipo_documento') === 'PA' || $request->input('tipo_documento') === 'PPT'
                ? 'regex:/^[A-Za-z0-9]{5,15}$/' : 'regex:/^\d{5,15}$/'],
            'fecha_expedicion' => 'required|date|before_or_equal:today|after:1940-01-01',
            'fecha_nacimiento' => 'required|date|before:-16 years|after:1940-01-01',
            'ciudad'           => ['required', 'string', 'max:100', 'regex:/^[\p{L}\p{M}\s.\x27-]+$/u'],
            'telefono'         => ['required', 'regex:/^[0-9()+\s-]{7,20}$/'],
            'direccion'        => ['required', 'string', 'max:255', 'regex:/^[\p{L}\p{M}\p{N}\s.,#°\-\/]+$/u'],
            // El tipo se valida por el CONTENIDO real del archivo (no por el nombre),
            // así un ejecutable renombrado a .pdf/.jpg se rechaza. La foto además debe
            // ser una imagen real y de dimensiones razonables.
            'cv'               => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cedula_doc'       => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'foto'             => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'dimensions:min_width=100,min_height=100,max_width=8000,max_height=8000', 'max:3072'],
            'otros'            => 'nullable|array|max:6',
            'otros.*'          => ['file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:10240'],
            // Diseñador gráfico y audiovisual (Administración, 25-nov): portafolio obligatorio.
            'portafolio_url'   => $invite->pide_portafolio ? ['required', 'url:http,https', 'max:500'] : ['nullable', 'url:http,https', 'max:500'],
            'acepta_terminos'  => 'required|accepted',
            'autoriza_antecedentes' => 'required|accepted',
            // Disponibilidad (solo la piden los procesos deportivos). Opcional:
            // sin ella la IA igual asigna grupos, pero sin saber si le calza el horario.
            'disponibilidad'          => 'nullable|array',
            'disponibilidad.dias'     => 'nullable|array',
            'disponibilidad.dias.*'   => 'integer|between:1,7',
            'disponibilidad.franjas'  => 'nullable|array',
            'disponibilidad.franjas.*'=> 'in:' . implode(',', array_keys(\App\Services\EquiposClubService::FRANJAS)),
            'disponibilidad.sedes'    => 'nullable|array',
            'disponibilidad.sedes.*'  => 'in:' . implode(',', array_keys(config('equipos.sedes', []))),
            'disponibilidad.ramas'    => 'nullable|array',
            'disponibilidad.ramas.*'  => 'in:' . implode(',', \App\Services\EquiposClubService::RAMAS),
            'disponibilidad.etapas'   => 'nullable|array',
            'disponibilidad.etapas.*' => 'in:' . implode(',', \App\Services\EquiposClubService::ETAPAS),
        ], [
            'name.required'            => 'El nombre completo es obligatorio.',
            'name.regex'               => 'El nombre solo puede contener letras y espacios.',
            'email.required'           => 'El correo electrónico es obligatorio.',
            'email.email'              => 'Ingresa un correo electrónico válido.',
            'password.min'             => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'       => 'Las contraseñas no coinciden.',
            'tipo_documento.required'  => 'Elige el tipo de documento.',
            'tipo_documento.in'        => 'Elige un tipo de documento válido.',
            'cedula.required'          => 'El número de documento es obligatorio.',
            'cedula.regex'             => 'El documento debe tener entre 5 y 15 caracteres, sin puntos ni espacios (la cédula, solo números).',
            'fecha_expedicion.required' => 'La fecha de expedición del documento es obligatoria.',
            'fecha_expedicion.date'    => 'Ingresa una fecha de expedición válida.',
            'fecha_expedicion.before_or_equal' => 'La fecha de expedición no puede ser futura.',
            'fecha_expedicion.after'   => 'Ingresa una fecha de expedición válida.',
            'fecha_nacimiento.before'  => 'Debe ser mayor de 16 años.',
            'fecha_nacimiento.after'   => 'Ingresa una fecha de nacimiento válida.',
            'fecha_nacimiento.date'    => 'Ingresa una fecha de nacimiento válida.',
            'ciudad.required'          => 'La ciudad de residencia es obligatoria.',
            'ciudad.regex'             => 'La ciudad solo puede contener letras y espacios.',
            'telefono.required'        => 'El teléfono de contacto es obligatorio.',
            'telefono.regex'           => 'El teléfono solo puede contener números (y los signos + ( ) -).',
            'direccion.required'       => 'La dirección de residencia es obligatoria.',
            'direccion.regex'          => 'La dirección contiene caracteres no permitidos.',
            'cv.required'              => 'La hoja de vida es obligatoria.',
            'cv.mimes'                 => 'La hoja de vida debe ser PDF o Word (.doc/.docx).',
            'cedula_doc.required'      => 'El documento de cédula es obligatorio.',
            'cedula_doc.mimes'         => 'El documento de cédula debe ser PDF o imagen (JPG/PNG).',
            'foto.required'            => 'La foto reciente es obligatoria.',
            'foto.image'               => 'La foto debe ser una imagen válida.',
            'foto.mimes'               => 'La foto debe ser JPG o PNG.',
            'foto.mimetypes'           => 'La foto debe ser una imagen JPG o PNG real.',
            'foto.dimensions'          => 'La foto debe medir entre 100 y 8000 píxeles por lado.',
            'foto.max'                 => 'La foto no puede superar 3 MB.',
            'otros.*.mimes'            => 'Cada documento adicional debe ser PDF, imagen (JPG/PNG) o Word (.docx).',
            'otros.*.max'             => 'Cada documento adicional no puede superar 10 MB.',
            'acepta_terminos.required' => 'Debe aceptar el tratamiento de datos personales.',
            'acepta_terminos.accepted' => 'Debe aceptar el tratamiento de datos personales.',
            'autoriza_antecedentes.required' => 'Debe autorizar la consulta de antecedentes: es obligatoria para trabajar en el Club.',
            'autoriza_antecedentes.accepted' => 'Debe autorizar la consulta de antecedentes: es obligatoria para trabajar en el Club.',
        ]);

        $ip = $request->ip();

        // ── Identidad de la cuenta ────────────────────────────────────────────
        // Una persona puede aplicar a VARIOS procesos (links) con el mismo correo.
        // Si el correo ya existe, se reutiliza la cuenta (validando su contraseña)
        // y solo se bloquea volver a registrarse en EL MISMO link. Las restricciones
        // de duplicado son siempre por link (invite_link_id), nunca globales.
        $cuenta = User::where('email', $data['email'])->first();

        $jsonError = function (string $msg, string $campo = 'general', int $code = 422) use ($request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'errors' => [$campo => [$msg]]], $code);
            }
            return back()->with('error', $msg)->withInput();
        };

        if ($cuenta) {
            if ($cuenta->isAdmin()) {
                return $jsonError('Este correo pertenece a una cuenta administrativa y no puede usarse para registrarse.', 'email');
            }
            if (! Hash::check($data['password'], $cuenta->password)) {
                return $jsonError('Este correo ya tiene una cuenta. Ingresa la contraseña que usaste la primera vez para aplicar a este proceso.', 'password');
            }
            // ¿Ya está registrado en ESTE proceso (link)?
            $yaEnEsteLink = Evaluado::where('user_id', $cuenta->id)
                ->where('invite_link_id', $invite->id)
                ->exists();
            if ($yaEnEsteLink) {
                return $jsonError('Ya estás registrado en este proceso de evaluación. Si crees que es un error, contacta a Gestión Humana.', 'email');
            }
        }

        // Evitar que la MISMA persona se registre dos veces en el mismo proceso.
        // Se valida por CÉDULA (no por IP): así varios candidatos pueden registrarse
        // desde la misma red/equipo de la empresa sin bloquearse entre sí.
        $yaCedula = Evaluado::where('invite_link_id', $invite->id)
            ->where('cedula', $data['cedula'])
            ->when($cuenta, fn ($q) => $q->where('user_id', '!=', $cuenta->id))
            ->exists();

        if ($yaCedula) {
            return $jsonError('Ya existe un registro con esta cédula para este proceso. Si crees que es un error, contacta a Gestión Humana.', 'cedula');
        }

        // Toda la persistencia en una transacción: si algo falla, no queda un
        // User huérfano ni documentos sin su Evaluado.
        try {
            $user = DB::transaction(function () use ($request, $invite, $data, $ip, $cuenta) {
                $user = $cuenta ?: User::create([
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
                    'cedula'                => strtoupper($data['cedula']),
                    'tipo_documento'        => $data['tipo_documento'],
                    'fecha_expedicion'      => $data['fecha_expedicion'],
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
                    'autoriza_antecedentes' => true,
                    'antecedentes_autorizados_at' => now(),
                    'antecedentes_autorizacion_origen' => 'Al registrarse',
                    'cv_path'               => $cvPath,
                    'cedula_path'           => $cedulaPath,
                    'foto_path'             => $fotoPath,
                    'otros_docs'            => $otrosDocs,
                    'disponibilidad'        => self::disponibilidad($data['disponibilidad'] ?? null),
                    'portafolio_url'        => $data['portafolio_url'] ?? null,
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

    /** Solo las listas con algo marcado; null si no declaró nada. */
    private static function disponibilidad(?array $d): ?array
    {
        $limpia = [];
        foreach (['dias', 'franjas', 'sedes', 'ramas', 'etapas'] as $k) {
            $valores = array_values(array_unique(array_filter((array) ($d[$k] ?? []), fn ($v) => $v !== null && $v !== '')));
            if ($valores !== []) {
                $limpia[$k] = $k === 'dias' ? array_map('intval', $valores) : $valores;
            }
        }

        return $limpia === [] ? null : $limpia;
    }
}
