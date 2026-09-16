@extends('layouts.protaper')
@section('title', ($bloque->exists ? 'Editar' : 'Nuevo') . ' bloque DISC — Admin')
@section('content')

@php
    $editando = $bloque->exists;
    $porEje = $editando ? $bloque->palabras->keyBy('eje') : collect();
    $ejes = ['D' => 'Dominancia', 'I' => 'Influencia', 'S' => 'Estabilidad', 'C' => 'Conciencia'];
@endphp

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.cuestionarios.show', $cuestionario) }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">{{ $cuestionario->nombre }}</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">{{ $editando ? 'Editar bloque' : 'Nuevo bloque' }}</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">{{ $editando ? 'Editar bloque DISC' : 'Nuevo bloque DISC' }}</h1>
</div>

<div class="card" style="max-width:600px;">
    <div class="alert alert-info">
        Escribe <strong>4 palabras</strong>, una por cada eje. El candidato elige la que MÁS y la que MENOS lo describe; el eje (D/I/S/C) queda oculto para él.
    </div>
    <form method="POST" action="{{ $editando ? route('admin.cuestionarios.bloques.update', [$cuestionario, $bloque]) : route('admin.cuestionarios.bloques.store', $cuestionario) }}">
        @csrf
        @if($editando) @method('PUT') @endif

        @foreach($ejes as $eje => $nombre)
        <div class="form-group" style="display:flex; gap:0.7rem; align-items:center;">
            <span style="font-weight:800; width:1.4rem; color:var(--texto-2);">{{ $eje }}</span>
            <input type="text" name="palabras[{{ $eje }}]"
                value="{{ old('palabras.' . $eje, $porEje[$eje]->palabra ?? '') }}"
                class="form-input @error('palabras.' . $eje) has-error @enderror"
                placeholder="Palabra para {{ $nombre }}" required>
        </div>
        @error('palabras.' . $eje) <span class="form-error" style="margin:-0.6rem 0 0.6rem;">{{ $message }}</span> @enderror
        @endforeach

        <div style="margin-top:1.25rem; padding-top:1.1rem; border-top:1px solid var(--borde); display:flex; gap:0.6rem;">
            <button type="submit" class="btn-primary">{{ $editando ? 'Guardar cambios' : 'Agregar bloque' }}</button>
            <a href="{{ route('admin.cuestionarios.show', $cuestionario) }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</div>
@endsection
