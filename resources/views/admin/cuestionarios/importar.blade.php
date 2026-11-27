@extends('layouts.protaper')
@section('title', 'Importar cuestionario — Admin')
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.cuestionarios') }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">Cuestionarios</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">Importar</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">
        {{ $base ? 'Versión nueva de «' . $base->nombre . '»' : 'Importar cuestionario' }}
    </h1>
    <p class="page-subtitle" style="margin:0.35rem 0 0;">
        Arma las preguntas en Excel y guárdalas como <strong>CSV UTF-8</strong>. Lo más fácil: exporta un cuestionario
        del mismo tipo, cámbialo y vuelve a subirlo.
    </p>
</div>

@if(session('errores_archivo'))
<div class="alert alert-error importar-errores">
    <strong>El archivo tiene {{ count(session('errores_archivo')) }} {{ count(session('errores_archivo')) === 1 ? 'problema' : 'problemas' }}; no se creó nada:</strong>
    <ul>
        @foreach(array_slice(session('errores_archivo'), 0, 30) as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<div class="card" style="max-width:760px;">
    <form method="POST" action="{{ route('admin.cuestionarios.importar.store') }}" enctype="multipart/form-data">
        @csrf
        @if($base)
            <input type="hidden" name="version_de" value="{{ $base->id }}">
            <p style="margin-top:0;">Tipo: <strong>{{ $base->tipoLabel() }}</strong>. Se creará como versión nueva; la actual no cambia.</p>
            <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; margin-bottom:1rem;">
                <input type="checkbox" name="usar_en_procesos" value="1" @checked(old('usar_en_procesos', true))>
                Usarla en los procesos que hoy tienen «{{ $base->nombre }}»
            </label>
        @else
            <div class="form-group">
                <label class="form-label" for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" class="form-input" required maxlength="150">
                @error('nombre')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="tipo">Tipo</label>
                <select id="tipo" name="tipo" class="form-input" required>
                    <option value="cognitivo" @selected(old('tipo') === 'cognitivo')>Cognitiva (conocimiento)</option>
                    <option value="disc" @selected(old('tipo') === 'disc')>DISC</option>
                    <option value="situacional" @selected(old('tipo') === 'situacional')>Situacional</option>
                </select>
            </div>
        @endif

        <div class="form-group">
            <label class="form-label" for="archivo">Archivo CSV</label>
            <input type="file" id="archivo" name="archivo" accept=".csv,text/csv" class="form-input" required>
            @error('archivo')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary">Importar</button>
    </form>
</div>

<div class="card importar-columnas" style="max-width:760px; margin-top:1.5rem;">
    <p class="section-title" style="margin-top:0;">Columnas que espera cada tipo</p>
    <dl>
        <dt>Cognitiva</dt>
        <dd><code>orden; enunciado; opcion_a; opcion_b; opcion_c; opcion_d; correcta; categoria</code> — una fila por pregunta; <code>correcta</code> es A, B, C o D.</dd>
        <dt>DISC</dt>
        <dd><code>bloque; palabra; eje</code> — cuatro filas por bloque, una por eje (D, I, S, C).</dd>
        <dt>Situacional</dt>
        <dd><code>situacion; enunciado; letra; opcion; lectura; color; rol_sugerido</code> — una fila por opción; el enunciado se repite en las opciones de la misma situación.</dd>
    </dl>
</div>
@endsection
