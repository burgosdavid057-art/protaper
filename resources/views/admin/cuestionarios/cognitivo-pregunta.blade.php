@extends('layouts.protaper')
@section('title', ($pregunta->exists ? 'Editar' : 'Nueva') . ' pregunta — Admin')
@section('content')

@php $editando = $pregunta->exists; @endphp

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.cuestionarios.show', $cuestionario) }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">{{ $cuestionario->nombre }}</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">{{ $editando ? 'Editar pregunta' : 'Nueva pregunta' }}</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">{{ $editando ? 'Editar pregunta' : 'Nueva pregunta' }}</h1>
</div>

<div class="card" style="max-width:640px;">
    <form method="POST" action="{{ $editando ? route('admin.cuestionarios.preguntas.update', [$cuestionario, $pregunta]) : route('admin.cuestionarios.preguntas.store', $cuestionario) }}">
        @csrf
        @if($editando) @method('PUT') @endif

        <div class="form-group">
            <label class="form-label">Enunciado <span style="color:var(--rojo);">*</span></label>
            <textarea name="enunciado" class="form-input @error('enunciado') has-error @enderror" rows="3"
                placeholder="Escribe la pregunta..." required>{{ old('enunciado', $pregunta->enunciado) }}</textarea>
            @error('enunciado') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <label class="form-label">Opciones y respuesta correcta <span style="color:var(--rojo);">*</span></label>
        <p style="font-size:0.78rem; color:var(--texto-2); margin:0 0 0.6rem;">Marca el círculo de la opción correcta.</p>

        @foreach(['A','B','C','D'] as $letra)
            @php $campo = 'opcion_' . strtolower($letra); @endphp
            <div class="form-group" style="display:flex; gap:0.6rem; align-items:center;">
                <input type="radio" name="respuesta_correcta" value="{{ $letra }}"
                    @checked(old('respuesta_correcta', $pregunta->respuesta_correcta) === $letra)
                    title="Marcar {{ $letra }} como correcta"
                    style="width:20px; height:20px; accent-color:var(--verde); flex:0 0 auto;">
                <span style="font-weight:700; width:1.1rem; color:var(--texto-2);">{{ $letra }}</span>
                <input type="text" name="{{ $campo }}" value="{{ old($campo, $pregunta->$campo) }}"
                    class="form-input @error($campo) has-error @enderror" placeholder="Opción {{ $letra }}" required>
            </div>
        @endforeach
        @error('respuesta_correcta') <span class="form-error" style="margin-bottom:0.6rem;">{{ $message }}</span> @enderror

        <div class="form-group" style="margin-top:0.5rem;">
            <label class="form-label">Categoría <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
            <input type="text" name="categoria" value="{{ old('categoria', $pregunta->categoria) }}" class="form-input"
                placeholder="Ej: Razonamiento numérico">
            @error('categoria') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div style="margin-top:1.25rem; padding-top:1.1rem; border-top:1px solid var(--borde); display:flex; gap:0.6rem;">
            <button type="submit" class="btn-primary">{{ $editando ? 'Guardar cambios' : 'Agregar pregunta' }}</button>
            <a href="{{ route('admin.cuestionarios.show', $cuestionario) }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
@endsection
