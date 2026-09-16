@extends('layouts.protaper')
@section('title', 'Fase 3 — Situacional')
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

    .sit-num{ font-size:0.72rem; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--texto-3); margin-bottom:0.4rem; }
    .sit-enunciado{ font-size:1.15rem; font-weight:700; line-height:1.5; letter-spacing:-0.01em; color:var(--texto); padding-bottom:1.1rem; margin-bottom:1.25rem; border-bottom:1px solid var(--borde); }

    .opcion{
        display:flex; align-items:flex-start; gap:0.8rem;
        padding:0.85rem 1.05rem; border:1px solid var(--borde-fuerte);
        border-radius:var(--radio-sm); cursor:pointer; margin-bottom:0.6rem;
        font-size:0.95rem; line-height:1.5; background:var(--blanco);
        transition:border-color .12s, background .12s, box-shadow .12s;
    }
    .opcion:hover{ border-color:var(--borde-fuerte); background:var(--gris-superficie); box-shadow:var(--sh-1); }
    .opcion input[type=radio]{ width:19px; height:19px; accent-color:var(--texto); flex-shrink:0; margin-top:2px; }
    .opcion:has(input:checked){ border-color:var(--amarillo-dark); background:var(--ambar-bg); box-shadow:inset 0 0 0 1px var(--amarillo-dark); }
    .opcion .op-letra{ font-weight:700; color:var(--texto-2); }
    .opcion:has(input:checked) .op-letra{ color:var(--ambar-dark); }
</style>
@endpush
@section('content')

<div class="wiz-topbar">
    <span class="tb-label">Fase 3 / 3 — Situacional</span>
    <div class="tb-progress">
        <div class="progress-bar"><span class="progress-bar-fill" id="prog-fill" style="width:0%"></span></div>
    </div>
    <span class="tb-count" id="prog-count">0 / {{ $situaciones->count() }}</span>
</div>

<div class="card-tight mb-2" style="background:var(--gris-superficie);">
    <p style="margin:0; font-size:0.92rem; color:var(--texto-2); line-height:1.55;">
        Lee cada situación y elige la opción que <strong>mejor describe cómo actuarías</strong>. No hay respuestas correctas o incorrectas.
    </p>
</div>

<form method="POST" action="{{ route('evaluacion.fase3.submit') }}" id="form-sit" onsubmit="return validarSit()">
    @csrf

    @foreach($situaciones as $situacion)
    <div class="wiz-step {{ $loop->first ? 'is-active' : '' }}" data-step="{{ $loop->index }}" data-sit="{{ $situacion->id }}">
        <div class="card">
            <div class="sit-num">Situación {{ $loop->iteration }} de {{ $situaciones->count() }}</div>
            <div class="sit-enunciado">{{ $situacion->enunciado }}</div>
            @foreach($situacion->opciones as $opcion)
            <label class="opcion">
                <input type="radio" name="respuestas[{{ $situacion->id }}]" value="{{ $opcion->id }}" data-s="{{ $loop->parent->index }}">
                <span><span class="op-letra">{{ $opcion->letra }}.</span>&nbsp;&nbsp;{{ $opcion->texto }}</span>
            </label>
            @endforeach
        </div>
    </div>
    @endforeach

    <div id="error-sit" class="alert alert-error" style="display:none;">
        Te faltan situaciones por responder. Te llevamos a la primera pendiente.
    </div>

    <div class="wizard-nav">
        <button type="button" class="btn-ghost" id="btn-atras" disabled>&larr; Atrás</button>
        <div class="wizard-dots" id="dots"></div>
        <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn-ghost" id="btn-saltar">Saltar</button>
            <button type="button" class="btn-secondary" id="btn-siguiente">Siguiente &rarr;</button>
            <button type="submit" class="btn-primary" id="btn-enviar" style="display:none;">Finalizar evaluación</button>
        </div>
    </div>
</form>

@endsection
@push('scripts')
<script>
(function(){
    const steps = Array.from(document.querySelectorAll('.wiz-step'));
    const total = steps.length;
    let actual = 0;

    const progFill = document.getElementById('prog-fill');
    const progCount = document.getElementById('prog-count');
    const dotsWrap = document.getElementById('dots');
    const btnAtras = document.getElementById('btn-atras');
    const btnSig   = document.getElementById('btn-siguiente');
    const btnSaltar= document.getElementById('btn-saltar');
    const btnEnviar= document.getElementById('btn-enviar');

    const dots = [];
    for (let i = 0; i < total; i++){
        const d = document.createElement('button');
        d.type = 'button'; d.className = 'wizard-dot'; d.textContent = i + 1;
        d.addEventListener('click', () => irA(i));
        dotsWrap.appendChild(d); dots.push(d);
    }
    function respondida(i){ return !!steps[i].querySelector('input[type=radio]:checked'); }
    function contarRespondidas(){ return steps.filter((_, i) => respondida(i)).length; }
    function actualizarDots(){
        dots.forEach((d, i) => {
            d.classList.toggle('is-active', i === actual);
            d.classList.toggle('is-done', i !== actual && respondida(i));
        });
    }
    function actualizarProgreso(){
        const done = contarRespondidas();
        progFill.style.width = Math.round(done/total*100) + '%';
        progCount.textContent = done + ' / ' + total;
    }
    function irA(i){
        if (i < 0 || i >= total) return;
        steps[actual].classList.remove('is-active');
        actual = i;
        steps[actual].classList.add('is-active');
        btnAtras.disabled = (actual === 0);
        const ultimo = (actual === total - 1);
        btnSig.style.display = ultimo ? 'none' : '';
        btnSaltar.style.display = ultimo ? 'none' : '';
        btnEnviar.style.display = ultimo ? '' : 'none';
        actualizarDots();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    btnAtras.addEventListener('click', () => irA(actual - 1));
    btnSig.addEventListener('click', () => irA(actual + 1));
    btnSaltar.addEventListener('click', () => irA(actual + 1));
    document.getElementById('form-sit').addEventListener('change', (e) => {
        if (e.target.matches('input[type=radio]')){ actualizarProgreso(); actualizarDots(); }
    });
    irA(0); actualizarProgreso();

    window.validarSit = function(){
        const falta = steps.findIndex((_, i) => !respondida(i));
        if (falta !== -1){
            document.getElementById('error-sit').style.display = 'block';
            irA(falta);
            return false;
        }
        return true;
    };
})();
</script>
@endpush
