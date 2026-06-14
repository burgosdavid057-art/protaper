@extends('layouts.protaper')
@section('title', 'Fase 1 — Prueba Cognitiva')
@push('styles')
<style>
    .timer-bar {
        position: fixed;
        top: 58px;
        left: 0; right: 0;
        z-index: 99;
        background: var(--negro);
        border-bottom: 2px solid var(--amarillo);
        padding: 0.6rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .timer-display {
        font-size: 1.8rem;
        font-weight: 900;
        font-variant-numeric: tabular-nums;
        letter-spacing: 0.05em;
        color: var(--amarillo);
        transition: color 0.3s;
    }
    .timer-display.urgente { color: #FF4444; }
    .timer-progress {
        flex: 1;
        margin: 0 1.5rem;
        height: 6px;
        background: #333;
        border-radius: 3px;
        overflow: hidden;
    }
    .timer-progress-fill {
        height: 100%;
        background: var(--amarillo);
        border-radius: 3px;
        transition: width 1s linear, background 0.3s;
    }
    .timer-progress-fill.urgente { background: #FF4444; }
    .timer-meta { font-size: 0.78rem; color: #888; text-align:right; min-width:120px; }
    .timer-meta strong { color: #ccc; display:block; }

    .pregunta-card {
        background: var(--blanco);
        border: 1px solid var(--gris-borde);
        border-radius: 4px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 0.75rem;
    }
    .pregunta-enunciado {
        font-weight: 600;
        font-size: 0.92rem;
        margin-bottom: 0.85rem;
        line-height: 1.5;
    }
    .opcion {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--gris-borde);
        border-radius: 3px;
        cursor: pointer;
        margin-bottom: 0.4rem;
        font-size: 0.88rem;
        transition: border-color 0.12s, background 0.12s;
    }
    .opcion:hover { border-color: #aaa; background: #FAFAFA; }
    .opcion input[type=radio] { accent-color: var(--negro); flex-shrink:0; }
    .opcion:has(input:checked) {
        border-color: var(--negro);
        background: #F8F6EB;
    }
    .num-pregunta {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #888;
        margin-bottom: 0.5rem;
    }

    /* Modal de aviso tiempo agotado */
    .modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.75);
        z-index: 200;
        align-items: center;
        justify-content: center;
    }
    .modal-overlay.visible { display: flex; }
    .modal-box {
        background: var(--blanco);
        border-radius: 6px;
        padding: 2rem;
        max-width: 420px;
        width: 90%;
        text-align: center;
        border-top: 4px solid var(--negro);
    }

    body { padding-top: 56px; }
</style>
@endpush
@section('content')

{{-- Barra de timer fija --}}
<div class="timer-bar" id="timer-bar">
    <div>
        <div style="font-size:0.65rem; color:#888; text-transform:uppercase; letter-spacing:0.1em; margin-bottom:2px;">Tiempo restante</div>
        <div class="timer-display" id="timer-display">06:00</div>
    </div>
    <div class="timer-progress">
        <div class="timer-progress-fill" id="timer-fill" style="width:100%"></div>
    </div>
    <div class="timer-meta">
        <strong>Fase 1 de 3</strong>
        Prueba Cognitiva
    </div>
</div>

{{-- Modal tiempo agotado --}}
<div class="modal-overlay" id="modal-tiempo">
    <div class="modal-box">
        <div style="width:48px; height:48px; background:var(--negro); border-radius:50%; margin:0 auto 1rem; display:flex; align-items:center; justify-content:center;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#FFE000" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="6" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <h2 style="font-size:1.15rem; font-weight:900; margin-bottom:0.5rem;">Tiempo agotado</h2>
        <p style="font-size:0.88rem; color:var(--gris-texto); margin-bottom:1.5rem;">
            El tiempo disponible para la Fase 1 ha finalizado. Sus respuestas serán enviadas automáticamente.
        </p>
        <div style="width:100%; height:4px; background:var(--gris-borde); border-radius:2px; overflow:hidden; margin-bottom:0.5rem;">
            <div id="modal-bar" style="height:100%; background:var(--negro); width:100%; transition:width 3s linear;"></div>
        </div>
        <p style="font-size:0.78rem; color:#888;">Enviando en 3 segundos...</p>
    </div>
</div>

<form id="form-cognitivo" method="POST" action="{{ route('evaluacion.fase1.submit') }}">
    @csrf
    <input type="hidden" name="tiempo_agotado" id="campo-tiempo-agotado" value="0">
    <input type="hidden" name="segundos_usados" id="campo-segundos-usados" value="0">

    @foreach($preguntas as $pregunta)
    <div class="pregunta-card">
        <div class="num-pregunta">Pregunta {{ $loop->iteration }} de {{ $preguntas->count() }}</div>
        <div class="pregunta-enunciado">{{ $pregunta->enunciado }}</div>
        @foreach($pregunta->opciones() as $letra => $texto)
        <label class="opcion">
            <input type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $letra }}">
            <span><strong>{{ $letra }}.</strong>&nbsp;&nbsp;{{ $texto }}</span>
        </label>
        @endforeach
    </div>
    @endforeach

    <div style="text-align:center; padding:1.5rem 0;">
        <button type="submit" class="btn-primary" style="padding:0.8rem 2.5rem; font-size:0.95rem;" id="btn-enviar">
            Enviar respuestas
        </button>
        <p style="font-size:0.78rem; color:#888; margin-top:0.5rem;">Puede enviar antes de que el tiempo termine.</p>
    </div>
</form>

@endsection
@push('scripts')
<script>
(function() {
    const TOTAL = 360; // 6 minutos
    let segundos = TOTAL;
    let agotado = false;

    const display  = document.getElementById('timer-display');
    const fill     = document.getElementById('timer-fill');
    const timerBar = document.getElementById('timer-bar');
    const form     = document.getElementById('form-cognitivo');

    function pad(n) { return String(n).padStart(2, '0'); }

    function actualizarDisplay() {
        const m = Math.floor(segundos / 60);
        const s = segundos % 60;
        display.textContent = pad(m) + ':' + pad(s);

        const pct = (segundos / TOTAL) * 100;
        fill.style.width = pct + '%';

        const urgente = segundos <= 60;
        display.classList.toggle('urgente', urgente);
        fill.classList.toggle('urgente', urgente);

        if (urgente && !timerBar.dataset.alertado) {
            timerBar.style.borderBottomColor = '#FF4444';
            timerBar.dataset.alertado = '1';
        }
    }

    function agotar() {
        if (agotado) return;
        agotado = true;
        clearInterval(intervalo);

        document.getElementById('campo-tiempo-agotado').value = '1';
        document.getElementById('campo-segundos-usados').value = TOTAL;

        // Mostrar modal y enviar en 3 s
        const modal = document.getElementById('modal-tiempo');
        modal.classList.add('visible');
        setTimeout(() => {
            document.getElementById('modal-bar').style.width = '0%';
        }, 50);
        setTimeout(() => {
            form.submit();
        }, 3000);
    }

    const intervalo = setInterval(() => {
        if (segundos > 0) {
            segundos--;
            document.getElementById('campo-segundos-usados').value = TOTAL - segundos;
            actualizarDisplay();
        } else {
            agotar();
        }
    }, 1000);

    // Envío manual
    form.addEventListener('submit', () => {
        if (!agotado) {
            document.getElementById('campo-segundos-usados').value = TOTAL - segundos;
        }
    });

    actualizarDisplay();
})();
</script>
@endpush
