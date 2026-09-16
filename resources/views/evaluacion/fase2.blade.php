@extends('layouts.protaper')
@section('title', 'Fase 2 — Perfil DISC')
@push('styles')
<style>
    .wiz-topbar{
        position:sticky; top:60px; z-index:90;
        background:var(--blanco); border-bottom:1px solid var(--borde);
        margin:-2rem -1.5rem 1.5rem; padding:0.85rem 1.5rem;
        display:flex; align-items:center; gap:1.25rem; flex-wrap:wrap;
    }
    .wiz-topbar .tb-label{ color:var(--texto-2); font-size:0.75rem; font-weight:600; text-transform:uppercase; letter-spacing:0.06em; white-space:nowrap; }
    .wiz-topbar .tb-progress{ flex:1; min-width:140px; }
    .wiz-topbar .tb-count{ color:var(--texto); font-size:0.78rem; font-weight:700; white-space:nowrap; }

    .wiz-step{ display:none; }
    .wiz-step.is-active{ display:block; animation:wizfade 0.2s ease; }
    @keyframes wizfade{ from{ opacity:0; transform:translateY(6px); } to{ opacity:1; transform:none; } }

    .disc-instru{ font-size:0.92rem; color:var(--texto-2); margin-bottom:1.25rem; line-height:1.55; }
    .disc-instru strong{ color:var(--texto); }

    /* Contexto que acompaña SIEMPRE a cada bloque (la "pregunta" del DISC) */
    .disc-context{
        display:flex; align-items:flex-start; gap:0.55rem;
        font-size:0.88rem; line-height:1.5; color:var(--texto-2);
        background:var(--gris-superficie); border:1px solid var(--borde);
        border-radius:var(--radio-sm); padding:0.7rem 0.9rem; margin-bottom:1.1rem;
    }
    .disc-context strong{ color:var(--texto); }
    .disc-context .ctx-ico{ flex:0 0 auto; width:18px; height:18px; margin-top:1px; color:var(--amarillo-dark); }

    .disc-tabla{ width:100%; border-collapse:separate; border-spacing:0; }
    .disc-tabla th{
        padding:0.55rem 1rem; font-size:0.7rem; font-weight:600; letter-spacing:0.04em;
        text-transform:uppercase; text-align:center; width:88px; color:var(--texto-3);
        border-bottom:1px solid var(--borde);
    }
    .disc-tabla th.palabra-col{ text-align:left; color:var(--texto-2); }
    .disc-tabla td{ padding:0.65rem 1rem; border-bottom:1px solid var(--borde-tabla); font-size:0.98rem; font-weight:500; color:var(--texto); }
    .disc-tabla tbody tr:last-child td{ border-bottom:none; }
    .disc-tabla td.centro{ text-align:center; }

    .radio-btn{
        appearance:none; -webkit-appearance:none;
        width:30px; height:30px; border-radius:50%;
        border:2px solid var(--borde-fuerte); cursor:pointer; display:inline-block;
        position:relative; transition:all .15s; vertical-align:middle;
    }
    .radio-btn.mas:checked{ background:var(--verde); border-color:var(--verde); }
    .radio-btn.menos:checked{ background:var(--rojo); border-color:var(--rojo); }
    .radio-btn.mas:checked::after{ content:'+'; }
    .radio-btn.menos:checked::after{ content:'\2212'; }
    .radio-btn:checked::after{
        position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
        color:#fff; font-weight:900; font-size:1.1rem;
    }
    .radio-btn.mas:not(:checked):hover{ border-color:var(--verde); }
    .radio-btn.menos:not(:checked):hover{ border-color:var(--rojo); }
    tr.elegida-mas td{ background:rgba(26,122,60,0.08); }
    tr.elegida-menos td{ background:rgba(204,34,0,0.08); }

    .leyenda{ display:flex; gap:1.5rem; font-size:0.85rem; align-items:center; color:var(--texto-2); flex-wrap:wrap; }
    .leyenda-item{ display:flex; align-items:center; gap:0.45rem; }
    .dot-mas{ width:14px; height:14px; border-radius:50%; background:var(--verde); flex-shrink:0; }
    .dot-menos{ width:14px; height:14px; border-radius:50%; background:var(--rojo); flex-shrink:0; }
</style>
@endpush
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
