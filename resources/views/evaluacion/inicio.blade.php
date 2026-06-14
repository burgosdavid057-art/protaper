@extends('layouts.protaper')
@section('title', 'Evaluación — ProTaper')
@section('content')
<div style="max-width:600px; margin:0 auto; text-align:center; padding:3rem 0;">
    <div style="font-size:2rem; font-weight:900; letter-spacing:-1px; margin-bottom:.5rem;">
        PRO<span style="color:#FFE000;">TAPER</span>
    </div>
    <h1 style="font-size:1.4rem; font-weight:700; margin-bottom:.25rem;">Bienvenido/a, {{ $evaluado->user->name }}</h1>
    <p style="color:#666; margin-bottom:2rem;">
        Evaluación para <strong>{{ $evaluado->cargo }}</strong> · {{ $evaluado->area }}<br>
        Ruta: {{ $evaluado->ruta === 'A' ? 'Selección de personal' : 'Desarrollo del empleado' }}
    </p>

    <div class="pt-card" style="text-align:left; margin-bottom:2rem;">
        <h2 style="font-size:1rem; font-weight:800; margin-bottom:1rem;">La evaluación consta de 3 fases:</h2>
        <div style="display:grid; gap:.75rem;">
            @foreach([
                ['Fase 1', 'Prueba Cognitiva', '12 preguntas · 6 minutos'],
                ['Fase 2', 'Perfil de Comportamiento (DISC)', '8 bloques · Sin límite de tiempo'],
                ['Fase 3', 'Prueba Situacional', '4 situaciones · Sin límite de tiempo'],
            ] as [$num, $nombre, $desc])
            <div style="display:flex; gap:1rem; align-items:center;">
                <div class="pt-badge pt-badge-black" style="min-width:60px; text-align:center;">{{ $num }}</div>
                <div>
                    <div style="font-weight:700;">{{ $nombre }}</div>
                    <div style="font-size:.8rem; color:#888;">{{ $desc }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <a href="{{ route('evaluacion.fase1') }}" class="pt-btn-primary" style="text-decoration:none; font-size:1rem; padding:.9rem 2.5rem;">
        Comenzar evaluación →
    </a>
</div>
@endsection
