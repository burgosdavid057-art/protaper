@extends('layouts.protaper')
@section('title', 'Fase 3 — Situacional')
@section('content')
<div class="pt-card" style="margin-bottom:1.5rem;">
    <div class="pt-badge pt-badge-black">Fase 3 de 3</div>
    <h1 style="margin:.5rem 0 .25rem; font-size:1.4rem; font-weight:900;">Prueba de Personalidad Situacional</h1>
    <p style="color:#666; font-size:.9rem;">Lee cada situación con atención y elige la opción que mejor describe cómo actuarías.</p>
</div>

<form method="POST" action="{{ route('evaluacion.fase3.submit') }}">
    @csrf
    @foreach($situaciones as $situacion)
    <div class="pt-card" style="margin-bottom:1rem;">
        <p style="font-weight:700; margin-bottom:1rem;">
            Situación {{ $loop->iteration }}: {{ $situacion->enunciado }}
        </p>
        <div style="display:grid; gap:.5rem;">
            @foreach($situacion->opciones as $opcion)
            <label style="display:flex; align-items:flex-start; gap:.75rem; padding:.75rem; border:1px solid #e5e7eb; border-radius:8px; cursor:pointer; transition:background .12s;">
                <input type="radio" name="respuestas[{{ $situacion->id }}]" value="{{ $opcion->id }}"
                       style="margin-top:.2rem; accent-color:#FFE000;"
                       required>
                <span><strong>{{ $opcion->letra }}.</strong> {{ $opcion->texto }}</span>
            </label>
            @endforeach
        </div>
    </div>
    @endforeach

    <div style="text-align:center; margin-top:1.5rem;">
        <button type="submit" class="pt-btn-primary" style="font-size:1rem; padding:.8rem 2rem;">
            Finalizar evaluación →
        </button>
    </div>
</form>
@endsection
