<?php

namespace App\Http\Middleware;

use App\Services\SesionCrm;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quien entró desde el CRM sigue dentro mientras su sesión del CRM siga viva y
 * conserve el módulo. Cada `crm_revalidar_min` minutos se le vuelve a preguntar
 * al club-api: si cerró sesión allá o le quitaron el permiso, aquí también sale.
 * Si el club-api no responde, se le da el beneficio de la duda hasta la próxima.
 */
class VerificarSesionCrm
{
    public function __construct(private SesionCrm $crm) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->crm_usuario_id === null || ! SesionCrm::configurada()) {
            return $next($request);
        }

        $sesion = (array) $request->session()->get('crm', []);
        $minutos = max(1, (int) config('portal.crm_revalidar_min', 10));
        if (($sesion['validado_at'] ?? 0) > now()->subMinutes($minutos)->timestamp) {
            return $next($request);
        }

        try {
            $u = $this->crm->quienEs((string) ($sesion['token'] ?? ''));
        } catch (\RuntimeException $e) {
            return $next($request);
        }

        if (! $u || (int) $u['id'] !== (int) $user->crm_usuario_id || ! $this->crm->puedeEntrar($u)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('crm.entrar', ['destino' => $request->getRequestUri()]);
        }

        $request->session()->put('crm.validado_at', now()->timestamp);

        return $next($request);
    }
}
