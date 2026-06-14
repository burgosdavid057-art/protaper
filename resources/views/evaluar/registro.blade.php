@extends('layouts.protaper')
@section('title', 'Registro — ProTaper Evaluaciones')
@section('content')
<div class="pt-card" style="max-width:540px; margin:0 auto;">
    <div style="text-align:center; margin-bottom:2rem;">
        <span style="font-size:1.8rem; font-weight:900; letter-spacing:-1px;">PRO<span style="color:#FFE000;">TAPER</span></span>
        <p style="color:#555; margin-top:0.5rem;">Evaluación para: <strong>{{ $invite->cargo }}</strong> · {{ $invite->area }}</p>
        <div class="pt-badge pt-badge-yellow">Ruta {{ $invite->ruta === 'A' ? 'A — Selección' : 'B — Desarrollo' }}</div>
    </div>

    <form method="POST" action="{{ route('evaluar.registro.store', $token) }}">
        @csrf
        <div style="display:grid; gap:1rem;">
            <div>
                <label style="font-weight:600; font-size:.9rem;">Nombre completo *</label>
                <input type="text" name="name" value="{{ old('name') }}"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;"
                    required>
                @error('name') <p style="color:#dc2626; font-size:.8rem;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Correo electrónico *</label>
                <input type="email" name="email" value="{{ old('email') }}"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;"
                    required>
                @error('email') <p style="color:#dc2626; font-size:.8rem;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Contraseña *</label>
                <input type="password" name="password"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;"
                    required>
                @error('password') <p style="color:#dc2626; font-size:.8rem;">{{ $message }}</p> @enderror
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Confirmar contraseña *</label>
                <input type="password" name="password_confirmation"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;"
                    required>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <label style="font-weight:600; font-size:.9rem;">Cédula</label>
                    <input type="text" name="cedula" value="{{ old('cedula') }}"
                        style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;">
                </div>
                <div>
                    <label style="font-weight:600; font-size:.9rem;">Fecha de nacimiento</label>
                    <input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}"
                        style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;">
                </div>
            </div>
            <div>
                <label style="font-weight:600; font-size:.9rem;">Ciudad</label>
                <input type="text" name="ciudad" value="{{ old('ciudad') }}"
                    style="width:100%; padding:.6rem; border:1px solid #ddd; border-radius:6px; margin-top:.3rem; box-sizing:border-box;">
            </div>
        </div>
        <div style="margin-top:1.5rem; text-align:center;">
            <button type="submit" class="pt-btn-primary" style="width:100%; font-size:1rem; padding:.8rem;">
                Registrarme y comenzar evaluación
            </button>
        </div>
    </form>
</div>
@endsection
