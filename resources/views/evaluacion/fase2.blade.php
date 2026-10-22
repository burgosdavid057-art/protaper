@extends('layouts.protaper')
@section('title', 'Fase 2 — Perfil DISC')
@section('content')

<div class="wiz-topbar">
    <span class="tb-label">Fase 2 / 3 — DISC</span>
    <div class="tb-progress">
        <div class="progress-bar"><span class="progress-bar-fill" id="prog-fill" style="width:0%"></span></div>
    </div>
    <span class="tb-count" id="prog-count">0 / {{ $bloques->count() }}</span>
</div>

<div class="card-tight mb-2" style="background:var(--gris-superficie);">
    <div class="leyenda" style="justify-content:space-between;">
        <div class="disc-instru" style="margin:0;">En cada grupo elige <strong>una palabra en (+)</strong> la que MÁS te describe y <strong>una en (&minus;)</strong> la que MENOS. No pueden ser la misma.</div>
        <div class="leyenda">
            <div class="leyenda-item"><div class="dot-mas"></div> <span><strong>+</strong> Más</span></div>
            <div class="leyenda-item"><div class="dot-menos"></div> <span><strong>&minus;</strong> Menos</span></div>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('evaluacion.fase2.submit') }}" id="form-disc" onsubmit="return validarDisc()">
    @csrf

    @foreach($bloques as $bloque)
    <div class="wiz-step {{ $loop->first ? 'is-active' : '' }}" data-step="{{ $loop->index }}" data-bloque-step="{{ $bloque->id }}">
        <div class="card" id="bloque-{{ $bloque->id }}" data-bloque="{{ $bloque->id }}">
            <div class="section-title" style="justify-content:space-between; border:none; padding:0; margin-bottom:0.85rem;">
                <span>Bloque {{ $loop->iteration }} de {{ $bloques->count() }}</span>
                <span class="badge badge-gris" id="estado-{{ $bloque->id }}">Pendiente</span>
            </div>
            <div class="disc-context">
                <svg class="ctx-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span>De estas palabras, marca la que <strong>MÁS</strong> te describe en la columna <strong>+</strong> y la que <strong>MENOS</strong> en la columna <strong>−</strong>. Deben ser palabras distintas.</span>
            </div>
            <table class="disc-tabla">
                <thead>
                    <tr>
                        <th class="palabra-col">Palabra</th>
                        <th style="color:var(--verde);">+ Más</th>
                        <th style="color:var(--rojo);">&minus; Menos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bloque->palabras as $palabra)
                    <tr id="row-{{ $bloque->id }}-{{ $palabra->id }}">
                        <td>{{ $palabra->palabra }}</td>
                        <td class="centro">
                            <input type="radio" class="radio-btn mas"
                                name="disc[{{ $bloque->id }}][mas_id]" value="{{ $palabra->id }}"
                                data-bloque="{{ $bloque->id }}" data-palabra="{{ $palabra->id }}" data-tipo="mas"
                                onchange="onDiscChange(this)">
                        </td>
                        <td class="centro">
                            <input type="radio" class="radio-btn menos"
                                name="disc[{{ $bloque->id }}][menos_id]" value="{{ $palabra->id }}"
                                data-bloque="{{ $bloque->id }}" data-palabra="{{ $palabra->id }}" data-tipo="menos"
                                onchange="onDiscChange(this)">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <input type="hidden" name="disc[{{ $bloque->id }}][bloque_id]" value="{{ $bloque->id }}">
        </div>
    </div>
    @endforeach

    <div id="error-disc" class="alert alert-error" style="display:none;">
        Debes seleccionar una palabra en <strong>+</strong> y otra distinta en <strong>&minus;</strong> en todos los bloques. Te llevamos al primero que falta.
    </div>

    <div class="wizard-nav">
        <button type="button" class="btn-ghost" id="btn-atras" disabled>&larr; Atrás</button>
        <div class="wizard-dots" id="dots"></div>
        <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn-secondary" id="btn-siguiente">Siguiente &rarr;</button>
            <button type="submit" class="btn-primary" id="btn-enviar" style="display:none;">Continuar a Fase 3</button>
        </div>
    </div>
</form>

@endsection
@push('scripts')
<script>
const estadoBloques = {};
const bloquesIds = Array.from(document.querySelectorAll('[data-bloque-step]')).map(s => s.dataset.bloqueStep);
const totalBloques = bloquesIds.length;

/* ---------- Lógica DISC (selección +/-) ---------- */
function onDiscChange(input){
    const b = input.dataset.bloque, p = input.dataset.palabra, t = input.dataset.tipo;
    if (!estadoBloques[b]) estadoBloques[b] = { mas:null, menos:null };
    const op = t === 'mas' ? 'menos' : 'mas';
    if (estadoBloques[b][op] === p){
        document.querySelectorAll(`input[name="disc[${b}][${op}_id]"]`).forEach(r => r.checked = false);
        estadoBloques[b][op] = null;
    }
    estadoBloques[b][t] = p;
    actualizarFilas(b);
    actualizarEstadoBloque(b);
    actualizarProgreso();
}
function actualizarFilas(b){
    const e = estadoBloques[b] || {};
    document.querySelectorAll(`tr[id^="row-${b}-"]`).forEach(r => r.classList.remove('elegida-mas','elegida-menos'));
    if (e.mas){ const r = document.getElementById(`row-${b}-${e.mas}`); if (r) r.classList.add('elegida-mas'); }
    if (e.menos){ const r = document.getElementById(`row-${b}-${e.menos}`); if (r) r.classList.add('elegida-menos'); }
}
function bloqueCompleto(b){ const e = estadoBloques[b]; return e && e.mas && e.menos && e.mas !== e.menos; }
function actualizarEstadoBloque(b){
    const badge = document.getElementById(`estado-${b}`);
    if (bloqueCompleto(b)){ badge.textContent = 'Completado'; badge.className = 'badge badge-verde'; }
    else { badge.textContent = 'Pendiente'; badge.className = 'badge badge-gris'; }
}
function actualizarProgreso(){
    const done = bloquesIds.filter(bloqueCompleto).length;
    document.getElementById('prog-fill').style.width = Math.round(done/totalBloques*100) + '%';
    document.getElementById('prog-count').textContent = done + ' / ' + totalBloques;
    actualizarDots();
}

/* ---------- Wizard de paginación ---------- */
const steps = Array.from(document.querySelectorAll('.wiz-step'));
let actual = 0;
const btnAtras = document.getElementById('btn-atras');
const btnSig   = document.getElementById('btn-siguiente');
const btnEnviar= document.getElementById('btn-enviar');
const dotsWrap = document.getElementById('dots');
const dots = [];
for (let i = 0; i < totalBloques; i++){
    const d = document.createElement('button');
    d.type = 'button'; d.className = 'wizard-dot'; d.textContent = i + 1;
    d.addEventListener('click', () => irA(i));
    dotsWrap.appendChild(d); dots.push(d);
}
function actualizarDots(){
    dots.forEach((d, i) => {
        d.classList.toggle('is-active', i === actual);
        d.classList.toggle('is-done', i !== actual && bloqueCompleto(bloquesIds[i]));
    });
}
function irA(i){
    if (i < 0 || i >= totalBloques) return;
    steps[actual].classList.remove('is-active');
    actual = i;
    steps[actual].classList.add('is-active');
    btnAtras.disabled = (actual === 0);
    const ultimo = (actual === totalBloques - 1);
    btnSig.style.display = ultimo ? 'none' : '';
    btnEnviar.style.display = ultimo ? '' : 'none';
    actualizarDots();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
btnAtras.addEventListener('click', () => irA(actual - 1));
btnSig.addEventListener('click', () => irA(actual + 1));
irA(0);

function validarDisc(){
    const faltaIdx = bloquesIds.findIndex(b => !bloqueCompleto(b));
    if (faltaIdx !== -1){
        document.getElementById('error-disc').style.display = 'block';
        irA(faltaIdx);
        return false;
    }
    document.getElementById('error-disc').style.display = 'none';
    return true;
}
</script>
@endpush
