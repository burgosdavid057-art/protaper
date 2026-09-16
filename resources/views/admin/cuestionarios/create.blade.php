@extends('layouts.protaper')
@section('title', 'Nuevo cuestionario — Admin')
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.cuestionarios') }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">Cuestionarios</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">Nuevo</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">Nuevo cuestionario</h1>
</div>

<div class="card" style="max-width:560px;">
    <form method="POST" action="{{ route('admin.cuestionarios.store') }}">
        @csrf
        <div class="form-group">
            <label class="form-label">Nombre del cuestionario <span style="color:var(--rojo);">*</span></label>
            <input type="text" name="nombre" value="{{ old('nombre') }}" class="form-input @error('nombre') has-error @enderror"
                placeholder="Ej: Cognitiva — Cargos operativos" required>
            @error('nombre') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label class="form-label">Tipo de fase <span style="color:var(--rojo);">*</span></label>
            <div style="display:grid; gap:0.5rem;">
                @foreach([
                    ['cognitivo',   'Cognitiva', 'Preguntas con 4 opciones y una respuesta correcta.'],
                    ['disc',        'DISC', 'Bloques de palabras de selección forzada (+/−).'],
                    ['situacional', 'Situacional', 'Situaciones laborales con opciones de comportamiento.'],
                ] as [$val, $label, $desc])
                <label style="display:flex; gap:0.7rem; align-items:flex-start; padding:0.85rem 1rem; border:1px solid var(--borde-fuerte); border-radius:var(--radio-sm); cursor:pointer;">
                    <input type="radio" name="tipo" value="{{ $val }}" @checked(old('tipo')===$val) style="margin-top:2px;" required>
                    <div>
                        <div style="font-weight:600; font-size:0.9rem;">{{ $label }}</div>
                        <div style="font-size:0.78rem; color:var(--texto-2); margin-top:0.1rem;">{{ $desc }}</div>
                    </div>
                </label>
                @endforeach
            </div>
            @error('tipo') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div style="margin-top:1.25rem; padding-top:1.1rem; border-top:1px solid var(--borde);">
            <button type="submit" class="btn-primary btn-block">Crear y agregar preguntas</button>
        </div>
    </form>
</div>
@endsection
