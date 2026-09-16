@extends('layouts.protaper')
@section('title', 'Inicio de evaluación — Promesas · Evaluación de Talento')
@section('content')

<div style="max-width:620px; margin:0 auto; text-align:center; padding:2rem 0;">
    <h1 style="font-size:1.4rem; font-weight:900; margin-bottom:0.25rem;">
        Bienvenido/a, {{ $evaluado->user->name }}
    </h1>
    <p style="color:var(--gris-texto); margin-bottom:2rem; font-size:0.9rem;">
        Evaluación para <strong>{{ $evaluado->cargo }}</strong> &mdash; {{ $evaluado->area }}<br>
        Ruta: {{ $evaluado->ruta === 'A' ? 'Selección de personal' : 'Desarrollo del empleado' }}
    </p>

    <div class="card" style="text-align:left; margin-bottom:2rem;">
        <p class="section-title">La evaluación consta de 3 fases</p>
        <div style="display:grid; gap:0.75rem;">
            @foreach([
                ['Fase 1', 'Prueba Cognitiva', '12 preguntas · 6 minutos'],
                ['Fase 2', 'Perfil de Comportamiento (DISC)', '8 bloques · Sin límite de tiempo'],
                ['Fase 3', 'Prueba Situacional', '4 situaciones · Sin límite de tiempo'],
            ] as [$num, $nombre, $desc])
            <div style="display:flex; gap:1rem; align-items:center; padding:0.75rem; border:1px solid var(--gris-borde); border-radius:3px;">
                <div class="badge badge-negro" style="min-width:56px; text-align:center; white-space:nowrap;">{{ $num }}</div>
                <div>
                    <div style="font-weight:700; font-size:0.9rem;">{{ $nombre }}</div>
                    <div style="font-size:0.78rem; color:var(--texto-2); margin-top:0.1rem;">{{ $desc }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <a href="{{ route('evaluacion.fase1') }}" class="btn-primary" style="text-decoration:none; font-size:0.95rem; padding:0.85rem 2.5rem;">
        Comenzar evaluacion
    </a>
</div>
@endsection
