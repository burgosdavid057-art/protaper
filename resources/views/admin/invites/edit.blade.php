@extends('layouts.protaper')
@section('title', 'Editar proceso — Admin')
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.invites.show', $invite) }}" style="font-size:0.8rem; color:#888; text-decoration:none;">
        Procesos / {{ $invite->nombre_evaluacion ?: $invite->cargo }}
    </a>
    <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Editar proceso</h1>
</div>

<div class="card" style="max-width:560px;">
    <form method="POST" action="{{ route('admin.invites.update', $invite) }}">
        @csrf @method('PUT')

        @if($errors->has('fases'))
        <div class="alert alert-error" style="margin-bottom:1rem;">{{ $errors->first('fases') }}</div>
        @endif

        <div style="display:grid; gap:1.1rem;">

            <div>
                <label class="form-label">Estado del proceso</label>
                <label style="display:flex; gap:0.6rem; align-items:center; padding:0.65rem 0.75rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                    <input type="checkbox" name="activo" value="1" @checked(old('activo', $invite->activo))>
                    <span style="font-size:0.88rem;">Proceso activo (acepta nuevos registros)</span>
                </label>
            </div>

            <div>
                <label class="form-label">Cargo <span style="color:#CC2200;">*</span></label>
                <input type="text" name="cargo" value="{{ old('cargo', $invite->cargo) }}" class="form-input" required>
                @error('cargo') <p style="color:#CC2200; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="form-label">Área <span style="color:#CC2200;">*</span></label>
                <select name="area" class="form-input" required>
                    @foreach(['Producción','Logística','Administrativo','Financiero','Comercial','Gestión Humana','Mantenimiento','Calidad'] as $area)
                        <option value="{{ $area }}" @selected(old('area', $invite->area) === $area)>{{ $area }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label">Ruta <span style="color:#CC2200;">*</span></label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; margin-top:0.4rem;">
                    <label style="display:flex; gap:0.6rem; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="A" @checked(old('ruta', $invite->ruta) === 'A')>
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta A</div>
                            <div style="font-size:0.78rem; color:#888;">Selección de personal</div>
                        </div>
                    </label>
                    <label style="display:flex; gap:0.6rem; padding:0.85rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer;">
                        <input type="radio" name="ruta" value="B" @checked(old('ruta', $invite->ruta) === 'B')>
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">Ruta B</div>
                            <div style="font-size:0.78rem; color:#888;">Desarrollo del empleado</div>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="form-label">Nombre del proceso <span style="color:#999; font-weight:400;">(opcional)</span></label>
                <input type="text" name="nombre_evaluacion" value="{{ old('nombre_evaluacion', $invite->nombre_evaluacion) }}"
                    class="form-input" placeholder="Ej: Convocatoria junio 2026">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                <div>
                    <label class="form-label">Máx. usos <span style="color:#CC2200;">*</span></label>
                    <input type="number" name="max_uses" value="{{ old('max_uses', $invite->max_uses) }}"
                        min="{{ $invite->uses }}" max="500" class="form-input" required>
                    <p style="font-size:0.75rem; color:#888; margin-top:0.25rem;">Mínimo: {{ $invite->uses }} (ya usados)</p>
                </div>
                <div>
                    <label class="form-label">Expira el <span style="color:#999; font-weight:400;">(opcional)</span></label>
                    <input type="datetime-local" name="expires_at"
                        value="{{ old('expires_at', $invite->expires_at?->format('Y-m-d\TH:i')) }}"
                        class="form-input">
                </div>
            </div>

            {{-- Formularios habilitados --}}
            <div>
                <label class="form-label">Formularios de evaluación <span style="color:#CC2200;">*</span></label>
                <p style="font-size:0.78rem; color:#888; margin:0.2rem 0 0.75rem;">
                    Selecciona los módulos que deben completar los participantes en este proceso.
                    Nota: cambiar esto solo afecta a nuevos participantes que aún no han iniciado.
                </p>
                <div style="display:grid; gap:0.5rem;">
                    @foreach([
                        ['tiene_cognitivo',   'Fase 1 — Prueba Cognitiva', '12 preguntas · 6 minutos cronometrados', $invite->tiene_cognitivo],
                        ['tiene_disc',        'Fase 2 — Perfil de Comportamiento DISC', '8 bloques · Sin límite de tiempo', $invite->tiene_disc],
                        ['tiene_situacional', 'Fase 3 — Prueba de Personalidad Situacional', '4 situaciones · Sin límite de tiempo', $invite->tiene_situacional],
                    ] as [$name, $label, $desc, $checked])
                    <label style="display:flex; gap:0.75rem; align-items:flex-start; padding:0.85rem 1rem; border:1px solid var(--gris-borde); border-radius:3px; cursor:pointer; background:{{ old($name, $checked) ? '#FAFAFA' : 'white' }}">
                        <input type="checkbox" name="{{ $name }}" value="1"
                            @checked(old($name, $checked))
                            style="margin-top:2px;">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem;">{{ $label }}</div>
                            <div style="font-size:0.75rem; color:#888;">{{ $desc }}</div>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

        </div>

        <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--gris-borde); display:flex; gap:0.75rem;">
            <button type="submit" class="btn-primary" style="flex:1;">Guardar cambios</button>
            <a href="{{ route('admin.invites.show', $invite) }}" class="btn-secondary" style="text-decoration:none; flex:1; text-align:center;">Cancelar</a>
        </div>
    </form>
</div>
@endsection
