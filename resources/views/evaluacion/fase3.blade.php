@extends('layouts.protaper')
@section('title', 'Fase 3 — Situacional')
@section('content')

<div class="card" style="margin-bottom:1.5rem;">
    <span class="badge badge-negro">Fase 3 de 3</span>
    <h1 style="margin:0.6rem 0 0.25rem; font-size:1.4rem; font-weight:900;">Prueba de Personalidad Situacional</h1>
    <p style="color:var(--gris-texto); font-size:0.88rem;">Lee cada situacion con atención y elige la opción que mejor describe cómo actuarías.</p>
</div>

<form method="POST" action="{{ route('evaluacion.fase3.submit') }}">
    @csrf
    @foreach($situaciones as $situacion)
    <div class="card" style="margin-bottom:1rem;">
        <p style="font-weight:700; margin-bottom:1rem; font-size:0.92rem; line-height:1.55;">
            Situacion {{ $loop->iteration }}: {{ $situacion->enunciado }}
        </p>
        <div style="display:grid; gap:0.5rem;">
            @foreach($situacion->opciones as $opcion)
            <label style="display:flex; align-items:flex-start; gap:0.75rem; padding:0.75rem 1rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                <input type="radio" name="respuestas[{{ $situacion->id }}]" value="{{ $opcion->id }}"
                    style="margin-top:0.2rem; accent-color:var(--negro);" required>
                <span style="font-size:0.88rem; line-height:1.55;">
                    <strong>{{ $opcion->letra }}.</strong> {{ $opcion->texto }}
                </span>
            </label>
            @endforeach
        </div>
    </div>
    @endforeach

    <div style="text-align:center; margin-top:1.5rem; margin-bottom:2rem;">
        <button type="submit" class="btn-primary" style="font-size:0.95rem; padding:0.8rem 2.5rem;">
            Finalizar evaluación
        </button>
    </div>
</form>
@endsection
