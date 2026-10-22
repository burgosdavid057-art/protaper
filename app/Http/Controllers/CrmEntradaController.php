<?php

namespace App\Http\Controllers;

use App\Services\SesionCrm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Entrada del equipo desde el CRM del Club, sin segundo login.
 *
 * GET  /crm/entrar  → página mínima que lee la sesión del CRM del navegador
 *                     (mismo dominio: `localStorage.cp_user`) y manda el token.
 * POST /crm/entrar  → valida el token contra el club-api y abre la sesión.
 */
class CrmEntradaController extends Controller
{
    public function __construct(private SesionCrm $crm) {}

    public function create(Request $request): View
    {
        abort_unless(SesionCrm::configurada(), 404);

        return view('crm.entrar', ['destino' => self::destino($request->query('destino'))]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(SesionCrm::configurada(), 404);

        $token   = (string) $request->input('token', '');
        $destino = self::destino($request->input('destino'));

        // Misma persona y mismo token que ya se validaron: no se vuelve a preguntar.
        $huella = hash('sha256', $token);
        if (Auth::check() && $request->session()->get('crm.huella') === $huella) {
            return response()->json(['ir' => $destino]);
        }

        try {
            $u = $token === '' ? null : $this->crm->quienEs($token);
        } catch (\RuntimeException $e) {
            report($e);
            return response()->json(['mensaje' => 'No se pudo comprobar tu sesión del Portal Promesas. Inténtalo de nuevo en un momento.'], 503);
        }

        if (! $u) {
            $this->cerrar($request);
            return response()->json(['mensaje' => 'Tu sesión del Portal Promesas venció. Vuelve a entrar al Portal.', 'portal' => true], 401);
        }
        if (! $this->crm->puedeEntrar($u)) {
            $this->cerrar($request);
            return response()->json(['mensaje' => 'Tu usuario del Portal no tiene el módulo Evaluación de Talento. Pídelo en el Panel de Usuarios.'], 403);
        }

        $user = $this->crm->cuentaLocal($u);
        if (Auth::id() !== $user->id) {
            Auth::login($user);
            $request->session()->regenerate();
        }
        $request->session()->put('crm', [
            'huella'      => $huella,
            'token'       => $token,
            'validado_at' => now()->timestamp,
        ]);

        return response()->json(['ir' => $destino]);
    }

    private function cerrar(Request $request): void
    {
        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /** Solo rutas internas del panel: nada de redirigir a otro sitio. */
    public static function destino(mixed $ruta): string
    {
        $ruta = is_string($ruta) ? $ruta : '';
        $base = rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/');
        if ($base !== '' && str_starts_with($ruta, $base . '/')) {
            $ruta = substr($ruta, strlen($base));
        }

        return preg_match('#^/admin(/[A-Za-z0-9_\-/]*)?(\?[A-Za-z0-9_\-=&%.]*)?$#', $ruta)
            ? url($ruta)
            : url('/admin');
    }
}
