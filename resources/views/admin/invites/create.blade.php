@extends('layouts.protaper')
@section('title', 'Crear enlace — Admin')
@section('content')

<div style="display:flex; align-items:flex-end; gap:1.5rem; margin-bottom:1.5rem;">
    <div>
        <a href="{{ route('admin.invites') }}" style="font-size:0.8rem; color:#888; text-decoration:none;">Invitaciones</a>
        <span style="color:#ccc; margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:#444; font-weight:600;">Nuevo enlace</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Crear enlace de invitación</h1>
    </div>
</div>

@if(session('success'))
<div class="alert-success" style="margin-bottom:1.25rem;">{{ session('success') }}</div>
@endif

<div class="card" style="max-width:560px;">
    <form method="POST" action="{{ route('admin.invites.store') }}">
        @csrf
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
                            <div style="font-size:0.78rem; color:#666;">Selección de personal</div>
                        </div>
                    </label>
                    <label style="display:flex; gap:0.6rem; align-items:flex-start; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="B" @checked(old('ruta') === 'B') style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta B</div>
                            <div style="font-size:0.78rem; color:#666;">Desarrollo del empleado</div>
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
                    <label class="form-label">Máx. usos <span style="color:#CC2200;">*</span></label>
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

        </div>

        <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--gris-borde);">
            <button type="submit" class="btn-primary" style="width:100%; font-size:0.95rem; padding:0.8rem;">
                Generar enlace
            </button>
        </div>
    </form>
</div>
@endsection
