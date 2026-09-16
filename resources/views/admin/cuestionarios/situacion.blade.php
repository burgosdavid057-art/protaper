@extends('layouts.protaper')
@section('title', ($situacion->exists ? 'Editar' : 'Nueva') . ' situación — Admin')
@section('content')

@php
    $editando = $situacion->exists;
    $porLetra = $editando ? $situacion->opciones->keyBy('letra') : collect();
@endphp

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.cuestionarios.show', $cuestionario) }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">{{ $cuestionario->nombre }}</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">{{ $editando ? 'Editar situación' : 'Nueva situación' }}</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">{{ $editando ? 'Editar situación' : 'Nueva situación' }}</h1>
</div>

<div class="card" style="max-width:680px;">
    <div class="alert alert-info">
        Escribe el enunciado y <strong>4 opciones</strong> de comportamiento. El <strong>rasgo</strong> de cada opción es el dato oculto que la IA usa para el análisis (no lo ve el candidato).
    </div>
    <form method="POST" action="{{ $editando ? route('admin.cuestionarios.situaciones.update', [$cuestionario, $situacion]) : route('admin.cuestionarios.situaciones.store', $cuestionario) }}">
        @csrf
        @if($editando) @method('PUT') @endif

        <div class="form-group">
            <label class="form-label">Enunciado de la situación <span style="color:var(--rojo);">*</span></label>
            <textarea name="enunciado" rows="2" class="form-input @error('enunciado') has-error @enderror"
                placeholder="Describe la situación laboral..." required>{{ old('enunciado', $situacion->enunciado) }}</textarea>
            @error('enunciado') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        @foreach(['A','B','C','D'] as $letra)
        <div style="border:1px solid var(--borde); border-radius:var(--radio-sm); padding:0.85rem 1rem; margin-bottom:0.7rem;">
            <div style="font-weight:700; font-size:0.85rem; color:var(--texto-2); margin-bottom:0.5rem;">Opción {{ $letra }}</div>
            <div class="form-group" style="margin-bottom:0.6rem;">
                <input type="text" name="opciones[{{ $letra }}][texto]"
                    value="{{ old('opciones.' . $letra . '.texto', $porLetra[$letra]->texto ?? '') }}"
                    class="form-input @error('opciones.' . $letra . '.texto') has-error @enderror"
                    placeholder="Texto de la opción {{ $letra }} (lo que ve el candidato)" required>
                @error('opciones.' . $letra . '.texto') <span class="form-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-group" style="margin-bottom:0.6rem;">
                <input type="text" name="opciones[{{ $letra }}][rasgo]"
                    value="{{ old('opciones.' . $letra . '.rasgo', $porLetra[$letra]->rasgo_personalidad ?? '') }}"
                    class="form-input @error('opciones.' . $letra . '.rasgo') has-error @enderror"
                    placeholder="Rasgo oculto (ej: proactivo_colaborativo) — para la IA" required>
                @error('opciones.' . $letra . '.rasgo') <span class="form-error">{{ $message }}</span> @enderror
            </div>
            {{-- Prueba General (opcional): color/competencia y rol sugerido --}}
            <div style="display:grid; grid-template-columns:1fr 1.4fr; gap:0.6rem; margin:0;">
                <select name="opciones[{{ $letra }}][color]" class="form-input">
                    <option value="">— Color / competencia (opcional) —</option>
                    @foreach(\App\Http\Controllers\Admin\CuestionarioController::COLORES as $col)
                        <option value="{{ $col }}" @selected(old('opciones.' . $letra . '.color', $porLetra[$letra]->color ?? '') === $col)>{{ $col }}</option>
                    @endforeach
                </select>
                <input type="text" name="opciones[{{ $letra }}][rol]"
                    value="{{ old('opciones.' . $letra . '.rol', $porLetra[$letra]->rol_sugerido ?? '') }}"
                    class="form-input" placeholder="Rol sugerido (opcional, ej: Analista de Costos)">
            </div>
        </div>
        @endforeach

        <p style="font-size:0.78rem; color:var(--texto-3); margin:0.75rem 0 0;">El <strong>color</strong> y el <strong>rol sugerido</strong> solo se usan en la <strong>Prueba General de descubrimiento de talento</strong>. Déjalos vacíos para una situación normal.</p>

        <div style="margin-top:1.25rem; padding-top:1.1rem; border-top:1px solid var(--borde); display:flex; gap:0.6rem;">
            <button type="submit" class="btn-primary">{{ $editando ? 'Guardar cambios' : 'Agregar situación' }}</button>
            <a href="{{ route('admin.cuestionarios.show', $cuestionario) }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
@endsection
