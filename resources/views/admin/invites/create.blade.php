@extends('layouts.protaper')
@section('title', 'Crear enlace — Admin')
@section('content')
<div style="display:flex; align-items:center; gap:1rem; margin-bottom:1.5rem;">
    <a href="{{ route('admin.dashboard') }}" style="color:#888; text-decoration:none;">← Volver</a>
    <h1 style="font-size:1.4rem; font-weight:900; margin:0;">Crear enlace de invitación</h1>
</div>

<div class="pt-card" style="max-width:560px;">
    <form method="POST" action="{{ route('admin.invites.store') }}">
        @csrf
        <div style="display:grid; gap:1rem;">
            <div>
                <label style="font-weight:600; font-size:.9rem;">Cargo a evaluar *</label>
                <input type="text" name="cargo" value="{{ old('cargo') }}" placeholder="Ej: Operario de producción"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;" required>
                @error('cargo') <p style="color:#dc2626;font-size:.8rem;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Área *</label>
                <select name="area" style="width:100%; padding:.65rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;" required>
                    <option value="">Seleccionar área...</option>
                    @foreach(['Producción','Logística','Administrativo','Financiero','Comercial','Gestión Humana','Mantenimiento','Calidad'] as $area)
                        <option value="{{ $area }}" @selected(old('area') === $area)>{{ $area }}</option>
                    @endforeach
                </select>
                @error('area') <p style="color:#dc2626;font-size:.8rem;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Ruta de evaluación *</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:.75rem; margin-top:.5rem;">
                    <label style="display:flex; gap:.5rem; padding:.75rem; border:1px solid #ddd; border-radius:6px; cursor:pointer;">
                        <input type="radio" name="ruta" value="A" @checked(old('ruta','A') === 'A')>
                        <div>
                            <div style="font-weight:700;">Ruta A</div>
                            <div style="font-size:.8rem; color:#666;">Selección de personal</div>
                        </div>
                    </label>
                    <label style="display:flex; gap:.5rem; padding:.75rem; border:1px solid #ddd; border-radius:6px; cursor:pointer;">
                        <input type="radio" name="ruta" value="B" @checked(old('ruta') === 'B')>
                        <div>
                            <div style="font-weight:700;">Ruta B</div>
                            <div style="font-size:.8rem; color:#666;">Desarrollo del empleado</div>
                        </div>
                    </label>
                </div>
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Nombre del proceso (opcional)</label>
                <input type="text" name="nombre_evaluacion" value="{{ old('nombre_evaluacion') }}" placeholder="Ej: Convocatoria junio 2026"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <label style="font-weight:600; font-size:.9rem;">Máx. usos *</label>
                    <input type="number" name="max_uses" value="{{ old('max_uses', 1) }}" min="1" max="500"
                        style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;" required>
                </div>
                <div>
                    <label style="font-weight:600; font-size:.9rem;">Expira el (opcional)</label>
                    <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}"
                        style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;">
                </div>
            </div>
        </div>
        <div style="margin-top:1.5rem;">
            <button type="submit" class="pt-btn-primary" style="width:100%; font-size:1rem; padding:.8rem;">
                Generar enlace
            </button>
        </div>
    </form>
</div>
@endsection
