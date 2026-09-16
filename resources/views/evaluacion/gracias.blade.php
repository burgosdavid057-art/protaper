@extends('layouts.protaper')
@section('title', 'Evaluación finalizada — Promesas · Evaluación de Talento')
@section('content')

<div style="max-width:620px; margin:2rem auto 0;">
    <div class="card" style="text-align:center; padding:2.5rem 2rem; border-top:6px solid var(--amarillo);">

        <div style="width:64px; height:64px; margin:0 auto 1.25rem; background:var(--negro); border-radius:50%; display:flex; align-items:center; justify-content:center;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" style="stroke:var(--pp-red)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 6L9 17l-5-5"/>
            </svg>
        </div>

        <h1 style="font-size:1.6rem; font-weight:900; letter-spacing:-0.02em; margin:0 0 0.5rem;">
            Gracias, {{ $evaluado->user->name }}
        </h1>
        <p style="font-size:1rem; color:var(--texto-2); margin:0 0 1.5rem; line-height:1.6;">
            Has completado satisfactoriamente la evaluación para el cargo de
            <strong>{{ $evaluado->cargo }}</strong>. Tus respuestas fueron registradas correctamente.
        </p>

        <div style="background:var(--gris-superficie); border:1.5px solid var(--borde); border-radius:var(--radio); padding:1.25rem; text-align:left; margin-bottom:1.5rem;">
            <p class="section-title" style="margin-bottom:0.75rem;">¿Qué sigue?</p>
            <ul style="margin:0; padding-left:1.1rem; font-size:0.9rem; color:var(--texto-2); line-height:1.7;">
                <li>El equipo de Gestión Humana revisará tu evaluación y tu documentación.</li>
                <li>Si tu perfil avanza en el proceso, te contactaremos a través de los datos
                    de contacto que registraste (correo y teléfono).</li>
                <li>No es necesario que realices ninguna acción adicional en esta plataforma.</li>
            </ul>
        </div>

        <p style="font-size:0.82rem; color:var(--texto-3); margin:0;">
            Ya puedes cerrar esta ventana. Agradecemos tu interés y el tiempo dedicado.
        </p>

        <div style="margin-top:1.5rem;">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-ghost">Cerrar sesión</button>
            </form>
        </div>
    </div>
</div>
@endsection
