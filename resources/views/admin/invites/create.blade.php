@extends('layouts.protaper')
@section('title', 'Crear proceso — Admin')
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.invites') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Procesos</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">Nuevo proceso</span>
    <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Crear proceso de evaluación</h1>
</div>

<div class="card" style="max-width:580px;">
    <form method="POST" action="{{ route('admin.invites.store') }}">
        @csrf

        @if($errors->has('fases'))
        <div class="alert alert-error" style="margin-bottom:1rem;">{{ $errors->first('fases') }}</div>
        @endif

        <div style="display:grid; gap:1.1rem;">

            @include('admin.invites._cargo_area_selects', ['invite' => null])

            <div>
                <label class="form-label">Ruta de evaluación <span style="color:var(--rojo);">*</span></label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; margin-top:0.4rem;">
                    <label style="display:flex; gap:0.6rem; align-items:flex-start; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="A" @checked(old('ruta','A') === 'A') style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta A</div>
                            <div style="font-size:0.78rem; color:var(--texto-2);">Selección de personal</div>
                        </div>
                    </label>
                    <label style="display:flex; gap:0.6rem; align-items:flex-start; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="B" @checked(old('ruta') === 'B') style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta B</div>
                            <div style="font-size:0.78rem; color:var(--texto-2);">Desarrollo del empleado</div>
                        </div>
                    </label>
                </div>
                @error('ruta') <p style="color:var(--rojo); font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Nombre del proceso <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
                <input type="text" name="nombre_evaluacion" value="{{ old('nombre_evaluacion') }}"
                    placeholder="Ej: Convocatoria junio 2026"
                    class="form-input">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <label class="form-label">Máx. participantes <span style="color:var(--rojo);">*</span></label>
                    <input type="number" name="max_uses" value="{{ old('max_uses', 1) }}" min="1" max="500"
                        class="form-input" required>
                    @error('max_uses') <p style="color:var(--rojo); font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">Expira el <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                        class="form-input">
                </div>
            </div>

            {{-- Selección de cuestionarios por fase --}}
            <div style="padding-top:0.5rem; border-top:1px solid var(--gris-borde);">
                <label class="form-label">Cuestionarios por fase <span style="color:var(--rojo);">*</span></label>
                <p style="font-size:0.78rem; color:var(--texto-2); margin:0.2rem 0 0.75rem;">
                    Elige qué cuestionario usar en cada fase. Deja "No incluir" para omitir una fase.
                    Debes seleccionar al menos uno.
                    <a href="{{ route('admin.cuestionarios') }}" target="_blank" style="color:var(--azul-dark);">Gestionar cuestionarios →</a>
                </p>
                @include('admin.invites._cuestionario_selects', ['cuestionarios' => $cuestionarios, 'invite' => null])
            </div>

            {{-- Empleados internos --}}
            <label style="display:flex; gap:0.7rem; align-items:flex-start; padding:0.85rem 1rem; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); cursor:pointer;">
                <input type="checkbox" name="es_interno" value="1" @checked(old('es_interno')) style="margin-top:2px;">
                <div>
                    <div style="font-weight:600; font-size:0.9rem;">Evaluación de empleados internos (movilidad / KPIs)</div>
                    <div style="font-size:0.78rem; color:var(--texto-2); margin-top:0.1rem;">Actívalo si evaluarás a personal que YA trabaja en la empresa. En su informe podrás ingresar el desempeño (KPI) y la IA generará el análisis de movilidad interna (sucesión, reubicación, capacitación).</div>
                </div>
            </label>

            @include('admin.invites._requisitos', ['invite' => $invite ?? null])

        </div>

        <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--gris-borde);">
            <button type="submit" class="btn-primary" style="width:100%; font-size:0.95rem; padding:0.8rem;">
                Crear proceso y generar enlace
            </button>
        </div>
    </form>
</div>
@endsection
