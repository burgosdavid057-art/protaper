@extends('layouts.protaper')
@section('title', 'Fase 1 — Cognitivo')
@push('styles')
<style>
    .pregunta-card { background:#fff; border-radius:10px; padding:1.5rem; margin-bottom:1rem; box-shadow:0 1px 6px rgba(0,0,0,.05); }
    .opcion-label { display:flex; align-items:center; gap:.75rem; padding:.6rem .75rem; border-radius:6px; cursor:pointer; transition:background .12s; }
    .opcion-label:hover { background:#fffce0; }
    .opcion-label input[type=radio]:checked + span { font-weight:700; }
    input[type=radio]:checked ~ .opcion-label, .opcion-label:has(input[type=radio]:checked) { background:#fffce0; }
    #timer { font-size:2rem; font-weight:900; color:var(--pt-black); }
    #timer.urgente { color:#dc2626; }
</style>
@endpush
@section('content')
<div x-data="cronometro()" x-init="init()" style="position:relative;">
    <!-- Header -->
    <div class="pt-card" style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.5rem;">
        <div>
            <div class="pt-badge pt-badge-black">Fase 1 de 3</div>
            <h1 style="margin:.5rem 0 0; font-size:1.4rem; font-weight:900;">Prueba Cognitiva</h1>
            <p style="color:#666; font-size:.9rem; margin:0;">Responde las {{ $preguntas->count() }} preguntas. Tiempo máximo: 6 minutos.</p>
        </div>
        <div style="text-align:center;">
            <div id="timer" x-text="displayTime()" :class="{ 'urgente': segundosRestantes <= 60 }">06:00</div>
            <p style="font-size:.75rem; color:#888; margin:0;">tiempo restante</p>
        </div>
    </div>

    <form id="form-cognitivo" method="POST" action="{{ route('evaluacion.fase1.submit') }}">
        @csrf
        <input type="hidden" name="tiempo_agotado" x-bind:value="tiempoAgotado ? '1' : '0'">
        <input type="hidden" name="segundos_usados" x-bind:value="360 - segundosRestantes">

        @foreach($preguntas as $pregunta)
        <div class="pregunta-card">
            <p style="font-weight:700; margin-bottom:1rem;">{{ $loop->iteration }}. {{ $pregunta->enunciado }}</p>
            <div>
                @foreach($pregunta->opciones() as $letra => $texto)
                <label class="opcion-label">
                    <input type="radio" name="respuestas[{{ $pregunta->id }}]" value="{{ $letra }}">
                    <span><strong>{{ $letra }}.</strong> {{ $texto }}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach

        <div style="text-align:center; margin-top:1.5rem;">
            <button type="submit" class="pt-btn-primary" style="font-size:1rem; padding:.8rem 2rem;">
                Enviar respuestas →
            </button>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script>
function cronometro() {
    return {
        segundosRestantes: 360,
        tiempoAgotado: false,
        intervalo: null,
        init() {
            this.intervalo = setInterval(() => {
                if (this.segundosRestantes > 0) {
                    this.segundosRestantes--;
                } else {
                    this.tiempoAgotado = true;
                    clearInterval(this.intervalo);
                    document.getElementById('form-cognitivo').submit();
                }
            }, 1000);
        },
        displayTime() {
            const m = Math.floor(this.segundosRestantes / 60).toString().padStart(2,'0');
            const s = (this.segundosRestantes % 60).toString().padStart(2,'0');
            return m + ':' + s;
        }
    }
}
</script>
@endpush
