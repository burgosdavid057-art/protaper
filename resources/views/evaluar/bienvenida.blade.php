@extends('layouts.protaper')
@section('title', 'Información antes de iniciar — Promesas · Evaluación de Talento')
@push('styles')
<style>
    .fase-info {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        padding: 1rem;
        border: 1px solid var(--gris-borde);
        border-radius: 4px;
        margin-bottom: 0.75rem;
    }
    .fase-num {
        background: var(--negro);
        color: #fff;
        font-weight: 900;
        font-size: 0.85rem;
        width: 32px;
        height: 32px;
        border-radius: 3px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .fase-info h3 { font-size: 0.92rem; font-weight: 700; margin-bottom: 0.2rem; }
    .fase-info p  { font-size: 0.82rem; color: var(--gris-texto); margin: 0; }
    .regla { display: flex; gap: 0.75rem; align-items: flex-start; padding: 0.65rem 0; border-bottom: 1px solid #F0F0F0; font-size: 0.88rem; }
    .regla:last-child { border-bottom: none; }
    .regla-icono { width: 6px; height: 6px; background: var(--amarillo); border-radius: 1px; flex-shrink: 0; margin-top: 6px; }

    .countdown-ring {
        position: relative;
        width: 100px;
        height: 100px;
        margin: 0 auto;
    }
    .countdown-ring svg { transform: rotate(-90deg); }
    .countdown-ring .num {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: flex-direction;
        flex-direction: column;
        justify-content: center;
        text-align: center;
    }
    .countdown-ring .num span { font-size: 2rem; font-weight: 900; line-height: 1; }
    .countdown-ring .num small { font-size: 0.65rem; color: var(--texto-2); letter-spacing: 0.05em; text-transform: uppercase; }
</style>
@endpush
@section('content')
<div style="max-width: 680px; margin: 0 auto;">

    <div class="card mb-2">
        <div style="display:flex; align-items:flex-start; gap:1.5rem;">
            <div style="flex:1;">
                <p class="section-title">Proceso de evaluación</p>
                <h1 class="page-title">Antes de comenzar</h1>
                <p class="page-subtitle mt-1">
                    Ha sido convocado/a a presentar una evaluación psicométrica para el cargo de
                    <strong>{{ $invite->cargo }}</strong> en el área de <strong>{{ $invite->area }}</strong>.
                    Lea con atención la siguiente información.
                </p>
            </div>
            <div style="background:var(--gris-superficie); border:1px solid var(--gris-borde); border-radius:4px; padding:1rem 1.25rem; text-align:center; min-width:130px;">
                <div style="font-size:0.7rem; color:var(--texto-2); text-transform:uppercase; letter-spacing:0.07em; margin-bottom:0.35rem;">Ruta</div>
                <div class="badge badge-negro" style="font-size:0.8rem;">{{ $invite->ruta === 'A' ? 'Selección' : 'Desarrollo' }}</div>
            </div>
        </div>
    </div>

    @php
        // Solo las fases que tiene ESTE proceso, con el número real de ítems de
        // sus cuestionarios (antes decía "4 escenarios" aunque fueran 8).
        $deportivo = app(\App\Services\PerfilCargoService::class)->esDeportivo($invite->area, $invite->cargo);
        $cuantos = fn ($c) => $c?->itemsCount();
        $fases = [];
        if ($invite->tiene_cognitivo) {
            $n = $cuantos($invite->cuestionarioCognitivo);
            $fases[] = ['Prueba de conocimiento',
                ($n ? "{$n} preguntas" : 'Preguntas') . ($deportivo
                    ? ' sobre reglamento, táctica, metodología de entrenamiento y razonamiento aplicado.'
                    : ' de razonamiento numérico, lógico y verbal.')
                . ' Tiene <strong>6 minutos exactos</strong>. El formulario se envía automáticamente al terminar el tiempo.'];
        }
        if ($invite->tiene_disc) {
            $n = $cuantos($invite->cuestionarioDisc);
            $fases[] = ['Perfil de comportamiento — DISC',
                ($n ? "{$n} bloques" : 'Bloques') . ' de 4 palabras. Para cada bloque elija la que <strong>más</strong> lo describe y la que <strong>menos</strong> lo describe. No hay tiempo límite.'];
        }
        if ($invite->tiene_situacional) {
            $n = $cuantos($invite->cuestionarioSituacional);
            $fases[] = ['Situaciones',
                ($n ? "{$n} " : '') . ($deportivo ? 'situaciones de cancha y del club' : 'escenarios laborales')
                . '. Seleccione la opción que refleje su respuesta más natural. No hay tiempo límite.'];
        }
    @endphp
    <div class="card mb-2">
        <p class="section-title">Estructura de la evaluación</p>
        @foreach ($fases as $i => [$titulo, $texto])
        <div class="fase-info" @if($loop->last) style="margin-bottom:0;" @endif>
            <div class="fase-num">{{ $i + 1 }}</div>
            <div>
                <h3>{{ $titulo }}</h3>
                <p>{!! $texto !!}</p>
            </div>
        </div>
        @endforeach
    </div>

    <div class="card mb-2">
        <p class="section-title">Reglas importantes</p>
        <div class="regla"><div class="regla-icono"></div><span>Realice la prueba en un lugar tranquilo, sin interrupciones.</span></div>
        <div class="regla"><div class="regla-icono"></div><span>No recargue ni cierre la página durante la Fase 1. El temporizador no se detiene.</span></div>
        <div class="regla"><div class="regla-icono"></div><span>Responda con honestidad. No existen respuestas correctas e incorrectas en las Fases 2 y 3.</span></div>
        <div class="regla"><div class="regla-icono"></div><span>La evaluación solo puede presentarse una vez por participante.</span></div>
        <div class="regla"><div class="regla-icono"></div><span>Una vez iniciada la Fase 1, el tiempo no se puede pausar.</span></div>
    </div>

    <div class="card" style="background: var(--negro); border-color:var(--texto);">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem;">
            <div>
                <p style="color:rgba(255,255,255,0.72); font-size:0.75rem; text-transform:uppercase; letter-spacing:0.07em; margin-bottom:0.35rem;">Cuando esté listo</p>
                <p style="color:var(--blanco); font-size:0.92rem; margin:0;">Complete el registro para iniciar la evaluación.</p>
            </div>
            <a href="{{ route('evaluar.registro', $token) }}" class="btn-primary" style="font-size:0.95rem; padding:0.75rem 2rem;">
                Continuar al registro
            </a>
        </div>
    </div>

</div>
@endsection
