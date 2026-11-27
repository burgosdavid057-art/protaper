{{-- Portafolio y prueba práctica (Administración, 25-nov; diseñador gráfico y audiovisual). --}}
@php
    $invitePP = $evaluado->inviteLink;
    $pp = $evaluado->prueba_practica;
    $resultadosPP = ['aprobada' => 'Aprobada', 'con_ajustes' => 'Aprobada con ajustes', 'no_aprobada' => 'No aprobada'];
@endphp
@if ($evaluado->portafolio_url || $invitePP?->pide_portafolio || $invitePP?->tiene_prueba_practica || $pp)
<div class="card mb-2" id="prueba-practica" style="scroll-margin-top:110px;">
    <p class="section-title">Portafolio y prueba práctica</p>

    <p style="font-size:.88rem; margin:0 0 1rem;">
        <strong>Portafolio:</strong>
        @if ($evaluado->portafolio_url)
            <a href="{{ $evaluado->portafolio_url }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($evaluado->portafolio_url, 70) }} ↗</a>
        @else
            <span style="color:var(--texto-3);">no lo envió (se registró antes de que el proceso lo pidiera)</span>
        @endif
    </p>

    @if ($invitePP?->tiene_prueba_practica || $pp)
        @if ($pp)
            <p style="font-size:.88rem; margin:0 0 .75rem;">
                <span class="badge {{ ['aprobada' => 'badge-verde', 'con_ajustes' => 'badge-amarillo', 'no_aprobada' => 'badge-rojo'][$pp['resultado']] ?? 'badge-gris' }}">{{ $resultadosPP[$pp['resultado']] ?? $pp['resultado'] }}</span>
                @if (isset($pp['puntaje'])) <strong style="margin-left:.4rem;">{{ $pp['puntaje'] }}/100</strong> @endif
                <span style="color:var(--texto-3); font-size:.78rem; margin-left:.4rem;">
                    Registrado por {{ $pp['registrado_por'] ?? '—' }} el {{ \Illuminate\Support\Carbon::parse($pp['registrado_at'])->timezone('America/Bogota')->format('d/m/Y') }}
                </span>
            </p>
            @if (! empty($pp['observacion']))<p style="font-size:.85rem; white-space:pre-line; margin:0 0 1rem;">{{ $pp['observacion'] }}</p>@endif
        @endif

        <form method="POST" action="{{ route('admin.evaluados.prueba_practica', $evaluado) }}" class="pp-form">
            @csrf
            <label>
                <span class="form-label">Resultado</span>
                <select name="resultado" class="form-input" required>
                    @foreach ($resultadosPP as $valor => $texto)
                        <option value="{{ $valor }}" @selected(old('resultado', $pp['resultado'] ?? null) === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="form-label">Puntaje (opcional)</span>
                <input type="number" name="puntaje" class="form-input" min="0" max="100" value="{{ old('puntaje', $pp['puntaje'] ?? '') }}">
            </label>
            <label class="pp-obs">
                <span class="form-label">Observación</span>
                <textarea name="observacion" class="form-input" rows="2" maxlength="1500" placeholder="Qué entregó, qué tal resolvió el brief, qué hay que ajustar.">{{ old('observacion', $pp['observacion'] ?? '') }}</textarea>
            </label>
            <button type="submit" class="btn-primary">{{ $pp ? 'Actualizar resultado' : 'Guardar resultado' }}</button>
        </form>
    @endif
</div>
@endif
