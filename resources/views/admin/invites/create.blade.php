@extends('layouts.protaper')
@section('title', 'Crear proceso — Admin')
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.invites') }}" style="font-size:0.8rem; color:#888; text-decoration:none;">Procesos</a>
    <span style="color:#ccc; margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:#444; font-weight:600;">Nuevo proceso</span>
    <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Crear proceso de evaluación</h1>
</div>

<div class="card" style="max-width:580px;">
    <form method="POST" action="{{ route('admin.invites.store') }}">
        @csrf

        @if($errors->has('fases'))
        <div class="alert alert-error" style="margin-bottom:1rem;">{{ $errors->first('fases') }}</div>
        @endif

        <div style="display:grid; gap:1.1rem;">

            <div>
                <label class="form-label">Cargo a evaluar <span style="color:#CC2200;">*</span></label>
                <input type="text" name="cargo" value="{{ old('cargo') }}"
                    placeholder="Ej: Operario de producción"
                    class="form-input" required>
                @error('cargo') <p style="color:#CC2200; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Área <span style="color:#CC2200;">*</span></label>
                <select name="area" class="form-input" required>
                    <option value="">Seleccionar área...</option>
                    @foreach(['Producción','Logística','Administrativo','Financiero','Comercial','Gestión Humana','Mantenimiento','Calidad'] as $area)
                        <option value="{{ $area }}" @selected(old('area') === $area)>{{ $area }}</option>
                    @endforeach
                </select>
                @error('area') <p style="color:#CC2200; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Ruta de evaluación <span style="color:#CC2200;">*</span></label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; margin-top:0.4rem;">
                    <label style="display:flex; gap:0.6rem; align-items:flex-start; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="A" @checked(old('ruta','A') === 'A') style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta A</div>
                            <div style="font-size:0.78rem; color:#888;">Selección de personal</div>
                        </div>
                    </label>
                    <label style="display:flex; gap:0.6rem; align-items:flex-start; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="B" @checked(old('ruta') === 'B') style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta B</div>
                            <div style="font-size:0.78rem; color:#888;">Desarrollo del empleado</div>
                        </div>
                    </label>
                </div>
                @error('ruta') <p style="color:#CC2200; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Nombre del proceso <span style="color:#999; font-weight:400;">(opcional)</span></label>
                <input type="text" name="nombre_evaluacion" value="{{ old('nombre_evaluacion') }}"
                    placeholder="Ej: Convocatoria junio 2026"
                    class="form-input">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <label class="form-label">Máx. participantes <span style="color:#CC2200;">*</span></label>
                    <input type="number" name="max_uses" value="{{ old('max_uses', 1) }}" min="1" max="500"
                        class="form-input" required>
                    @error('max_uses') <p style="color:#CC2200; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label">Expira el <span style="color:#999; font-weight:400;">(opcional)</span></label>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                        class="form-input">
                </div>
            </div>

            {{-- Selección de formularios --}}
            <div style="padding-top:0.5rem; border-top:1px solid var(--gris-borde);">
                <label class="form-label">Formularios de evaluación <span style="color:#CC2200;">*</span></label>
                <p style="font-size:0.78rem; color:#888; margin:0.2rem 0 0.75rem;">
                    Selecciona los módulos que deben completar los participantes en este proceso.
                    Debes habilitar al menos uno.
                </p>
                <div style="display:grid; gap:0.5rem;">
                    @foreach([
                        ['tiene_cognitivo',   'Fase 1 — Prueba Cognitiva', '12 preguntas de razonamiento · 6 minutos cronometrados', true],
                        ['tiene_disc',        'Fase 2 — Perfil de Comportamiento DISC', '8 bloques de selección forzada · Sin límite de tiempo', true],
                        ['tiene_situacional', 'Fase 3 — Prueba de Personalidad Situacional', '4 situaciones laborales · Sin límite de tiempo', true],
                    ] as [$name, $label, $desc, $default])
                    <label style="display:flex; gap:0.75rem; align-items:flex-start; padding:0.85rem 1rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="checkbox" name="{{ $name }}" value="1"
                            @checked(old($name, $default))
                            style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">{{ $label }}</div>
                            <div style="font-size:0.75rem; color:#888; margin-top:0.1rem;">{{ $desc }}</div>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

        </div>

        <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--gris-borde);">
            <button type="submit" class="btn-primary" style="width:100%; font-size:0.95rem; padding:0.8rem;">
                Crear proceso y generar enlace
            </button>
        </div>
    </form>
</div>
@endsection
