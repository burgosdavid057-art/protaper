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
            @endif
        </div>
    @endforeach
</div>
