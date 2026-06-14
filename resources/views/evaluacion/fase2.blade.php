@extends('layouts.protaper')
@section('title', 'Fase 2 — Perfil DISC')
@push('styles')
<style>
    .disc-header-bar {
        position: sticky;
        top: 58px;
        z-index: 90;
        background: var(--blanco);
        border-bottom: 1px solid var(--gris-borde);
        padding: 0.75rem 0;
        margin-bottom: 1.25rem;
    }
    .disc-progreso-wrap {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .disc-progreso-bar {
        flex: 1;
        height: 6px;
        background: var(--gris-borde);
        border-radius: 3px;
        overflow: hidden;
    }
    .disc-progreso-fill {
        height: 100%;
        background: var(--negro);
        border-radius: 3px;
        transition: width 0.3s;
    }

    .bloque-card {
        background: var(--blanco);
        border: 1px solid var(--gris-borde);
        border-radius: 4px;
        margin-bottom: 0.75rem;
        overflow: hidden;
        transition: border-color 0.2s;
    }
    .bloque-card.completo { border-color: var(--negro); }
    .bloque-card.completo .bloque-header { background: var(--negro); }
    .bloque-card.completo .bloque-num { color: var(--amarillo); }
    .bloque-card.completo .bloque-estado { color: #888; }
    .bloque-card.completo .bloque-estado.ok { color: var(--amarillo); font-weight:700; }

    .bloque-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.65rem 1rem;
        background: #F8F8F8;
        border-bottom: 1px solid var(--gris-borde);
        transition: background 0.2s;
    }
    .bloque-num {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #666;
    }
    .bloque-estado { font-size: 0.78rem; color: #aaa; }

    .disc-tabla {
        width: 100%;
        border-collapse: collapse;
    }
    .disc-tabla th {
        padding: 0.5rem 1rem;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #888;
        text-align: center;
        width: 80px;
    }
    .disc-tabla th.palabra-col { text-align: left; color: #333; }
    .disc-tabla td {
        padding: 0.55rem 1rem;
        border-top: 1px solid #F4F4F4;
        font-size: 0.9rem;
        font-weight: 500;
    }
    .disc-tabla td.centro { text-align: center; }

    .radio-btn {
        appearance: none;
        -webkit-appearance: none;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 2px solid var(--gris-borde);
        cursor: pointer;
        display: inline-block;
        position: relative;
        transition: all 0.15s;
        vertical-align: middle;
    }
    .radio-btn.mas:checked {
        background: #1A7A3C;
        border-color: #1A7A3C;
    }
    .radio-btn.mas:checked::after {
        content: '+';
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 900;
        font-size: 1rem;
        line-height: 24px;
        text-align: center;
        width: 100%;
    }
    .radio-btn.menos:checked {
        background: #CC2200;
        border-color: #CC2200;
    }
    .radio-btn.menos:checked::after {
        content: '−';
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 900;
        font-size: 1.1rem;
        line-height: 24px;
        text-align: center;
        width: 100%;
    }
    .radio-btn.mas:not(:checked):hover { border-color: #1A7A3C; }
    .radio-btn.menos:not(:checked):hover { border-color: #CC2200; }

    /* Fila resaltada cuando está elegida */
    tr.elegida-mas td { background: rgba(26, 122, 60, 0.05); }
    tr.elegida-menos td { background: rgba(204, 34, 0, 0.05); }

    .leyenda {
        display: flex;
        gap: 1.5rem;
        font-size: 0.8rem;
        align-items: center;
        color: var(--gris-texto);
    }
    .leyenda-item { display: flex; align-items: center; gap: 0.4rem; }
    .dot-mas   { width: 12px; height: 12px; border-radius: 50%; background: #1A7A3C; flex-shrink:0; }
    .dot-menos { width: 12px; height: 12px; border-radius: 50%; background: #CC2200; flex-shrink:0; }
</style>
@endpush
@section('content')

<div class="disc-header-bar">
    <div class="disc-progreso-wrap">
        <span style="font-size:0.78rem; font-weight:700; color:#444; white-space:nowrap;">
            Fase 2 — DISC
        </span>
        <div class="disc-progreso-bar">
            <div class="disc-progreso-fill" id="barra-progreso" style="width:0%"></div>
        </div>
        <span style="font-size:0.78rem; color:#666; white-space:nowrap;" id="texto-progreso">0 / {{ $bloques->count() }}</span>
    </div>
</div>

<div class="card-tight mb-2" style="background:#F8F8F8; border:1px solid var(--gris-borde); border-radius:4px;">
    <div class="leyenda" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
        <div style="font-size:0.85rem; color:#444;">Para cada grupo, seleccione <strong>una palabra por columna</strong>. No puede elegir la misma palabra en ambas columnas.</div>
        <div class="leyenda" style="gap:1rem;">
            <div class="leyenda-item"><div class="dot-mas"></div> <span><strong>+</strong> &nbsp;Más me describe</span></div>
            <div class="leyenda-item"><div class="dot-menos"></div> <span><strong>&minus;</strong> &nbsp;Menos me describe</span></div>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('evaluacion.fase2.submit') }}" id="form-disc" onsubmit="return validarDisc()">
    @csrf

    @foreach($bloques as $idx => $bloque)
    <div class="bloque-card" id="bloque-{{ $bloque->id }}" data-bloque="{{ $bloque->id }}">
        <div class="bloque-header">
            <span class="bloque-num">Bloque {{ $loop->iteration }}</span>
            <span class="bloque-estado" id="estado-{{ $bloque->id }}">Pendiente</span>
        </div>
        <table class="disc-tabla">
            <thead>
                <tr>
                    <th class="palabra-col">Palabra</th>
                    <th style="color:#1A7A3C;">+ Más</th>
                    <th style="color:#CC2200;">&minus; Menos</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bloque->palabras as $palabra)
                <tr id="row-{{ $bloque->id }}-{{ $palabra->id }}">
                    <td>{{ $palabra->palabra }}</td>
                    <td class="centro">
                        <input
                            type="radio"
                            class="radio-btn mas"
                            name="disc[{{ $bloque->id }}][mas_id]"
                            value="{{ $palabra->id }}"
                            data-bloque="{{ $bloque->id }}"
                            data-palabra="{{ $palabra->id }}"
                            data-tipo="mas"
                            onchange="onDiscChange(this)">
                    </td>
                    <td class="centro">
                        <input
                            type="radio"
                            class="radio-btn menos"
                            name="disc[{{ $bloque->id }}][menos_id]"
                            value="{{ $palabra->id }}"
                            data-bloque="{{ $bloque->id }}"
                            data-palabra="{{ $palabra->id }}"
                            data-tipo="menos"
                            onchange="onDiscChange(this)">
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <input type="hidden" name="disc[{{ $bloque->id }}][bloque_id]" value="{{ $bloque->id }}">
    </div>
    @endforeach

    <div id="error-disc" class="alert alert-error" style="display:none; margin-top:1rem;">
        Debe completar todos los bloques antes de continuar. Verifique que cada bloque tenga una palabra seleccionada en + y otra distinta en &minus;.
    </div>

    <div style="text-align:center; padding:1.5rem 0;">
        <button type="submit" class="btn-primary" id="btn-disc" style="padding:0.8rem 2.5rem; font-size:0.95rem;">
            Continuar a la Fase 3
        </button>
    </div>
</form>

@endsection
@push('scripts')
<script>
// Estado de cada bloque: { mas: palabraId | null, menos: palabraId | null }
const estadoBloques = {};
const totalBloques = {{ $bloques->count() }};

function onDiscChange(input) {
    const bloqueId = input.dataset.bloque;
    const palabraId = input.dataset.palabra;
    const tipo = input.dataset.tipo;

    if (!estadoBloques[bloqueId]) {
        estadoBloques[bloqueId] = { mas: null, menos: null };
    }

    // Si esta palabra ya estaba en el tipo opuesto, desmarcarla
    const tipoOpuesto = tipo === 'mas' ? 'menos' : 'mas';
    if (estadoBloques[bloqueId][tipoOpuesto] === palabraId) {
        // Desmarcar el radio opuesto de la misma palabra
        const nombreOpuesto = `disc[${bloqueId}][${tipoOpuesto}_id]`;
        document.querySelectorAll(`input[name="${nombreOpuesto}"]`).forEach(r => r.checked = false);
        estadoBloques[bloqueId][tipoOpuesto] = null;
    }

    estadoBloques[bloqueId][tipo] = palabraId;

    actualizarFilas(bloqueId);
    actualizarEstadoBloque(bloqueId);
    actualizarProgreso();
}

function actualizarFilas(bloqueId) {
    const estado = estadoBloques[bloqueId] || {};
    // Quitar clases de todas las filas del bloque
    document.querySelectorAll(`tr[id^="row-${bloqueId}-"]`).forEach(row => {
        row.classList.remove('elegida-mas', 'elegida-menos');
    });
    if (estado.mas) {
        const row = document.getElementById(`row-${bloqueId}-${estado.mas}`);
        if (row) row.classList.add('elegida-mas');
    }
    if (estado.menos) {
        const row = document.getElementById(`row-${bloqueId}-${estado.menos}`);
        if (row) row.classList.add('elegida-menos');
    }
}

function bloqueCompleto(bloqueId) {
    const e = estadoBloques[bloqueId];
    return e && e.mas && e.menos && e.mas !== e.menos;
}

function actualizarEstadoBloque(bloqueId) {
    const card   = document.getElementById(`bloque-${bloqueId}`);
    const estado = document.getElementById(`estado-${bloqueId}`);
    if (bloqueCompleto(bloqueId)) {
        card.classList.add('completo');
        estado.textContent = 'Completado';
        estado.classList.add('ok');
    } else {
        card.classList.remove('completo');
        estado.textContent = 'Pendiente';
        estado.classList.remove('ok');
    }
}

function actualizarProgreso() {
    const completados = Object.keys(estadoBloques).filter(id => bloqueCompleto(id)).length;
    const pct = Math.round((completados / totalBloques) * 100);
    document.getElementById('barra-progreso').style.width = pct + '%';
    document.getElementById('texto-progreso').textContent = completados + ' / ' + totalBloques;
}

function validarDisc() {
    const incompletos = [];
    for (let i = 1; i <= totalBloques; i++) {
        // buscar inputs con data-bloque=i
        const masInputs = document.querySelectorAll(`input[data-bloque][data-tipo="mas"][name$="[mas_id]"]`);
    }

    // Verificar que todos los bloques tengan mas_id y menos_id seleccionados
    let valido = true;
    document.querySelectorAll('[data-bloque]').forEach(input => {
        // se verifica via estadoBloques
    });

    const bloquesIds = [...document.querySelectorAll('.bloque-card')].map(c => c.dataset.bloque);
    let todosCompletos = true;
    bloquesIds.forEach(id => {
        if (!bloqueCompleto(id)) todosCompletos = false;
    });

    if (!todosCompletos) {
        document.getElementById('error-disc').style.display = 'block';
        // Scroll al primer incompleto
        const primero = bloquesIds.find(id => !bloqueCompleto(id));
        if (primero) {
            document.getElementById(`bloque-${primero}`).scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return false;
    }

    document.getElementById('error-disc').style.display = 'none';
    return true;
}
</script>
@endpush
