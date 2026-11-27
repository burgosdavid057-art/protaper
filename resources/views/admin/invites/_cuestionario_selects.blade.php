@php
    $fases = [
        ['cognitivo',   'cuestionario_cognitivo_id',   'Fase 1 — Cognitiva',   'Preguntas cronometradas de razonamiento.'],
        ['disc',        'cuestionario_disc_id',        'Fase 2 — DISC',        'Perfil de comportamiento (selección forzada).'],
        ['situacional', 'cuestionario_situacional_id', 'Fase 3 — Situacional', 'Situaciones laborales de personalidad.'],
    ];
@endphp
<div style="display:grid; gap:0.85rem;">
    @foreach($fases as [$tipo, $campo, $label, $desc])
        @php
            $opciones = $cuestionarios[$tipo] ?? collect();
            $actual   = old($campo, $invite->$campo ?? null);
        @endphp
        <div style="padding:0.85rem 1rem; border:1px solid var(--gris-borde); border-radius:var(--radio-sm);">
            <div style="font-weight:700; font-size:0.88rem;">{{ $label }}</div>
            <div style="font-size:0.75rem; color:var(--texto-2); margin:0.1rem 0 0.55rem;">{{ $desc }}</div>
            @if($opciones->isEmpty())
                <p style="font-size:0.8rem; color:var(--ambar-dark); margin:0;">
                    No hay cuestionarios de este tipo con preguntas.
                    <a href="{{ route('admin.cuestionarios.create') }}" target="_blank" style="color:var(--azul-dark);">Crear uno →</a>
                </p>
            @else
                <select name="{{ $campo }}" class="form-input">
                    <option value="">— No incluir esta fase —</option>
                    @foreach($opciones as $c)
                        <option value="{{ $c->id }}" @selected((string) $actual === (string) $c->id)>
                            {{ $c->nombre }} ({{ $c->itemsCount() }} ítems)
                        </option>
                    @endforeach
                </select>
                @if ($tipo === 'cognitivo')
                    {{-- Tiempo por proceso (Administración, 25-nov). Vacío = 6 minutos. --}}
                    <label class="form-label" for="minutos_cognitivo" style="margin-top:.65rem;">Tiempo de la prueba (minutos)</label>
                    <input type="number" id="minutos_cognitivo" name="minutos_cognitivo" class="form-input" min="1" max="120"
                           style="max-width:9rem;" placeholder="{{ \App\Models\InviteLink::MINUTOS_COGNITIVO }}"
                           value="{{ old('minutos_cognitivo', $invite->minutos_cognitivo ?? '') }}">
                    @error('minutos_cognitivo')<p style="color:var(--rojo); font-size:.78rem; margin:.25rem 0 0;">{{ $message }}</p>@enderror
                @endif
            @endif
        </div>
    @endforeach
</div>
