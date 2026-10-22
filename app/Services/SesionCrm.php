<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * La sesión del CRM del Club como única puerta del equipo.
 *
 * El navegador manda el token de su sesión del CRM (`cp_user.token`). Del objeto
 * `cp_user` no se usa nada más: el usuario, el rol y los módulos los escribe el
 * navegador y cualquiera los cambia en la consola. Lo que vale es lo que responde
 * el club-api a `cp-quien-soy` con ese token, leído de su base.
 */
class SesionCrm
{
    /** Roles del CRM que administran (no son coach aunque tengan coach_id). Igual que SP_ROLES_ADMIN. */
    private const ROLES_ADMIN = ['siteadmin', 'admin', 'direccion'];

    public static function configurada(): bool
    {
        return (string) config('portal.crm_api') !== '';
    }

    /**
     * ¿De quién es este token? null si el CRM dice que no hay sesión.
     *
     * @return array{id:int, usuario:string, nombre:string, rol:string, modulos:?array, coach_id:mixed}|null
     * @throws \RuntimeException si el club-api no responde (no es lo mismo que «no hay sesión»).
     */
    public function quienEs(string $token): ?array
    {
        if (! preg_match('/^[A-Za-z0-9._\-]{16,200}$/', $token)) {
            return null;
        }

        try {
            $r = Http::withToken($token)->acceptJson()->timeout(8)
                ->get(config('portal.crm_api') . '/cp-quien-soy');
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new \RuntimeException('El CRM no respondió.', 0, $e);
        }

        if (in_array($r->status(), [401, 403], true)) {
            return null;
        }
        if (! $r->successful()) {
            throw new \RuntimeException('El CRM respondió ' . $r->status() . '.');
        }

        $u = $r->json('user');
        if (! is_array($u) || empty($u['id'])) {
            return null;
        }
        // `modulos` llega como lista (o null). Si algún día llegara como texto JSON, se decodifica.
        if (is_string($u['modulos'] ?? null)) {
            $u['modulos'] = json_decode($u['modulos'], true);
        }

        return $u;
    }

    /**
     * ¿Esta persona del CRM entra a Talento? siteadmin siempre; los demás, solo si
     * tienen la casilla del módulo marcada. A diferencia del Portal, `modulos` vacío
     * (null) NO es «acceso total»: aquí hay hojas de vida y antecedentes, y el
     * permiso tiene que haberlo dado alguien a propósito. Un coach no entra aunque
     * tenga la casilla (mismo criterio que SP_NUNCA_COACH en el CRM).
     */
    public function puedeEntrar(array $u): bool
    {
        $rol = (string) ($u['rol'] ?? '');
        if ($rol === 'siteadmin') {
            return true;
        }
        $esCoach = $rol === 'coach' || (($u['coach_id'] ?? null) !== null && ! in_array($rol, self::ROLES_ADMIN, true));
        if ($esCoach) {
            return false;
        }

        return is_array($u['modulos'] ?? null)
            && in_array((string) config('portal.crm_modulo'), $u['modulos'], true);
    }

    /** La cuenta local de esta persona: se crea la primera vez y se actualiza el nombre. */
    public function cuentaLocal(array $u): User
    {
        // `crm_usuario_id` no es asignable en masa: se busca y se fija a mano.
        $user = User::where('crm_usuario_id', (int) $u['id'])->first() ?? new User;
        $user->forceFill([
            'crm_usuario_id' => (int) $u['id'],
            'name'           => trim((string) ($u['nombre'] ?? '')) ?: (string) ($u['usuario'] ?? 'Equipo del Club'),
            'role'           => 'admin',
        ]);
        if (! $user->exists) {
            // Sin contraseña utilizable: esta cuenta solo entra desde el CRM.
            $user->forceFill([
                'email'    => 'crm-' . (int) $u['id'] . '@crm.clubpromesas.local',
                'password' => Str::random(64),
            ]);
        }
        $user->save();

        return $user;
    }
}
