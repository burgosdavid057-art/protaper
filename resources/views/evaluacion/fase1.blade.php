@extends('layouts.protaper')
@section('title', 'Fase 1 — Prueba Cognitiva')
@section('content')

{{-- Barra superior: progreso + temporizador --}}
<div class="wiz-topbar">
    <span class="tb-label">Fase 1 / 3 — Cognitiva</span>
    <div class="tb-progress">
        <div class="progress-bar"><span class="progress-bar-fill" id="prog-fill" style="width:0%"></span></div>
    </div>
    <span class="tb-count" id="prog-count">1 / {{ $preguntas->count() }}</span>
    <span class="tb-guardado" id="tb-guardado" aria-live="polite"></span>
    <span class="timer-pill" id="timer-pill"><span id="timer-display">{{ sprintf('%02d:%02d', intdiv($segundosRestantes, 60), $segundosRestantes % 60) }}</span></span>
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
                <input type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $letra }}" data-q="{{ $loop->parent->index }}"
                       data-pregunta="{{ $pregunta->id }}" @checked(($guardadas[$pregunta->id] ?? null) === $letra)>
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

    /* ---------- Guardado al marcar ----------
       Cada respuesta viaja al servidor apenas se marca: si se cae el internet o se
       cierra la pestaña, lo marcado no se pierde. El envío final la vuelve a mandar. */
    const aviso = document.getElementById('tb-guardado');
    const csrf  = document.querySelector('meta[name="csrf-token"]').content;
    function guardar(input){
        aviso.textContent = 'Guardando…';
        fetch(@json(route('evaluacion.fase1.respuesta')), {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ pregunta_id: input.dataset.pregunta, respuesta: input.value })
        }).then(r => { aviso.textContent = r.ok ? 'Respuesta guardada' : ''; })
          .catch(() => { aviso.textContent = 'Sin conexión: se enviará al final'; });
    }

    document.getElementById('form-cognitivo').addEventListener('change', (e) => {
        if (!e.target.matches('input[type=radio]')) return;
        actualizarDots();
        guardar(e.target);
    });

    irA(0);

    /* ---------- Temporizador con estados de color ---------- */
    // El tiempo restante lo calcula el servidor desde que empezó la prueba:
    // recargar la página no lo reinicia.
    const TOTAL = {{ (int) $totalSegundos }};
    let segundos = {{ (int) $segundosRestantes }};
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
