<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // En la instancia del Club el equipo entra SOLO desde el Portal Promesas:
        // una cuenta de administración no abre sesión con contraseña aquí.
        if (config('portal.solo_crm') && Auth::user()->isAdmin()) {
            Auth::guard('web')->logout();
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'El equipo del Club entra desde el Portal Promesas, en el módulo Evaluación de Talento.',
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $home = $user->isAdmin() ? \App\Support\Portal::inicioAdmin() : route('evaluacion.inicio');

        return redirect()->intended($home);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
