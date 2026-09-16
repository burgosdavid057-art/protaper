@extends('layouts.protaper')
@section('title', 'Fase 1 — Prueba Cognitiva')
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

    /* Encabezado de pregunta: número arriba (kicker), enunciado destacado, luego opciones */
    .preg-num{ font-size:0.72rem; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--texto-3); margin-bottom:0.4rem; }
    .preg-enunciado{ font-size:1.2rem; font-weight:700; line-height:1.45; letter-spacing:-0.01em; color:var(--texto); padding-bottom:1.1rem; margin-bottom:1.25rem; border-bottom:1px solid var(--borde); }

    .opcion{
        display:flex; align-items:center; gap:0.8rem;
        padding:0.85rem 1.05rem; border:1px solid var(--borde-fuerte);
        border-radius:var(--radio-sm); cursor:pointer; margin-bottom:0.6rem;
        font-size:0.95rem; background:var(--blanco);
        transition:border-color .12s, background .12s, box-shadow .12s;
    }
    .opcion:hover{ border-color:var(--borde-fuerte); background:var(--gris-superficie); box-shadow:var(--sh-1); }
    .opcion input[type=radio]{ width:19px; height:19px; accent-color:var(--texto); flex-shrink:0; }
    .opcion:has(input:checked){ border-color:var(--amarillo-dark); background:var(--ambar-bg); box-shadow:inset 0 0 0 1px var(--amarillo-dark); }
    .opcion .op-letra{ font-weight:700; color:var(--texto-2); }
    .opcion:has(input:checked) .op-letra{ color:var(--ambar-dark); }

    .modal-overlay{ display:none; position:fixed; inset:0; background:rgba(0,0,0,0.8); z-index:200; align-items:center; justify-content:center; }
    .modal-overlay.visible{ display:flex; }
    .modal-box{ background:var(--blanco); border-radius:var(--radio); padding:2rem; max-width:420px; width:90%; text-align:center; border-top:6px solid var(--rojo); }
</style>
@endpush
@section('content')

{{-- Barra superior: progreso + temporizador --}}
<div class="wiz-topbar">
    <span class="tb-label">Fase 1 / 3 — Cognitiva</span>
    <div class="tb-progress">
        <div class="progress-bar"><span class="progress-bar-fill" id="prog-fill" style="width:0%"></span></div>
    </div>
    <span class="tb-count" id="prog-count">1 / {{ $preguntas->count() }}</span>
    <span class="timer-pill" id="timer-pill"><span id="timer-display">06:00</span></span>
</div>

{{-- Modal tiempo agotado --}}
<div class="modal-overlay" id="modal-tiempo">
    <div class="modal-box">
        <div style="width:48px; height:48px; background:var(--rojo); border-radius:50%; margin:0 auto 1rem; display:flex; align-items:center; justify-content:center;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FFF" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="6" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <h2 style="font-size:1.15rem; font-weight:900; margin-bottom:0.5rem;">Tiempo agotado</h2>
        <p style="font-size:0.9rem; color:var(--texto-2); margin-bottom:1.25rem;">
            El tiempo de la Fase 1 finalizó. Tus respuestas se enviarán automáticamente.
        </p>
        <div style="width:100%; height:5px; background:var(--gris-bg-2); border-radius:3px; overflow:hidden;">
            <div id="modal-bar" style="height:100%; background:var(--rojo); width:100%; transition:width 3s linear;"></div>
        </div>
    </div>
</div>

<form id="form-cognitivo" method="POST" action="{{ route('evaluacion.fase1.submit') }}">
    @csrf
    <input type="hidden" name="tiempo_agotado" id="campo-tiempo-agotado" value="0">
    <input type="hidden" name="segundos_usados" id="campo-segundos-usados" value="0">

    @foreach($preguntas as $pregunta)
    <div class="wiz-step {{ $loop->first ? 'is-active' : '' }}" data-step="{{ $loop->index }}">
        <div class="card">
            <div class="preg-num">Pregunta {{ $loop->iteration }} de {{ $preguntas->count() }}</div>
            <div class="preg-enunciado">{{ $pregunta->enunciado }}</div>
            @foreach($pregunta->opciones() as $letra => $texto)
            <label class="opcion">
                <input type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $letra }}" data-q="{{ $loop->parent->index }}">
                <span><span class="op-letra">{{ $letra }}.</span>&nbsp;&nbsp;{{ $texto }}</span>
            </label>
            @endforeach
        </div>
    </div>
    @endforeach

    {{-- Navegación del wizard --}}
    <div class="wizard-nav">
        <button type="button" class="btn-ghost" id="btn-atras" disabled>&larr; Atrás</button>
        <div class="wizard-dots" id="dots"></div>
        <div style="display:flex; gap:0.5rem;">
            <button type="button" class="btn-ghost" id="btn-saltar">Saltar</button>
            <button type="button" class="btn-secondary" id="btn-siguiente">Siguiente &rarr;</button>
            <button type="submit" class="btn-primary" id="btn-enviar" style="display:none;">Enviar respuestas</button>
        </div>
    </div>
    <p style="text-align:center; font-size:0.8rem; color:var(--texto-3); margin-top:1rem;">
        Puedes navegar entre preguntas y enviar cuando quieras, antes de que termine el tiempo.
    </p>
</form>

@endsection
@push('scripts')
<script>
(function(){
    /* ---------- Wizard de paginación ---------- */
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

    // Crear dots
    const dots = [];
    for (let i = 0; i < total; i++){
        const d = document.createElement('button');
        d.type = 'button';
        d.className = 'wizard-dot';
        d.textContent = i + 1;
        d.addEventListener('click', () => irA(i));
        dotsWrap.appendChild(d);
        dots.push(d);
    }

    function preguntaRespondida(i){
        return !!steps[i].querySelector('input[type=radio]:checked');
    }

    function actualizarDots(){
        dots.forEach((d, i) => {
            d.classList.toggle('is-active', i === actual);
            d.classList.toggle('is-done', i !== actual && preguntaRespondida(i));
        });
    }

    function irA(i){
        if (i < 0 || i >= total) return;
        steps[actual].classList.remove('is-active');
        actual = i;
        steps[actual].classList.add('is-active');

        // progreso por posición
        const pct = Math.round(((actual + 1) / total) * 100);
        progFill.style.width = pct + '%';
        progCount.textContent = (actual + 1) + ' / ' + total;

        btnAtras.disabled = (actual === 0);
        const esUltima = (actual === total - 1);
        btnSig.style.display    = esUltima ? 'none' : '';
        btnSaltar.style.display = esUltima ? 'none' : '';
        btnEnviar.style.display = esUltima ? '' : 'none';

        actualizarDots();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    btnAtras.addEventListener('click', () => irA(actual - 1));
    btnSig.addEventListener('click',   () => irA(actual + 1));
    btnSaltar.addEventListener('click',() => irA(actual + 1));

    // al responder, refrescar dots (y avanzar suave opcionalmente no)
    document.getElementById('form-cognitivo').addEventListener('change', (e) => {
        if (e.target.matches('input[type=radio]')) actualizarDots();
    });

    irA(0);

    /* ---------- Temporizador con estados de color ---------- */
    // El tiempo restante lo calcula el servidor desde que empezó la prueba:
    // recargar la página no lo reinicia.
    const TOTAL = {{ \App\Http\Controllers\EvaluacionController::TIEMPO_FASE1 }};
    let segundos = {{ (int) ($segundosRestantes ?? \App\Http\Controllers\EvaluacionController::TIEMPO_FASE1) }};
    let agotado = false;
    const display = document.getElementById('timer-display');
    const pill    = document.getElementById('timer-pill');
    const form    = document.getElementById('form-cognitivo');
    const pad = n => String(n).padStart(2,'0');

    function pintarTimer(){
        display.textContent = pad(Math.floor(segundos/60)) + ':' + pad(segundos%60);
        pill.classList.remove('is-warning','is-urgent');
        if (segundos <= 60)       pill.classList.add('is-urgent');
        else if (segundos <= 120) pill.classList.add('is-warning');
    }

    function agotar(){
        if (agotado) return;
        agotado = true;
        clearInterval(intervalo);
        document.getElementById('campo-tiempo-agotado').value = '1';
        document.getElementById('campo-segundos-usados').value = TOTAL;
        document.getElementById('modal-tiempo').classList.add('visible');
        setTimeout(() => { document.getElementById('modal-bar').style.width = '0%'; }, 50);
        setTimeout(() => { form.submit(); }, 3000);
    }

    const intervalo = setInterval(() => {
        if (segundos > 0){
            segundos--;
            document.getElementById('campo-segundos-usados').value = TOTAL - segundos;
            pintarTimer();
        } else { agotar(); }
    }, 1000);

    form.addEventListener('submit', () => {
        if (!agotado) document.getElementById('campo-segundos-usados').value = TOTAL - segundos;
    });

    pintarTimer();
    if (segundos <= 0) agotar();
})();
</script>
@endpush
