{{--
  Informe de las ÁREAS DE APOYO del Club (administrativa, marketing,
  experiencias e ingeniería): alertas, entrevista e inducción de `extras_ia`.
  El mapa de competencias y su desglose se ven más abajo, como en todos.

  Sin hex en `style=`: todo con variables del tema (HANDOFF §5-bis).
--}}
@php
    $extras  = $reporte->extras_ia ?? [];
    $alertas = $extras['alertas'] ?? [];
@endphp

@if (!empty($alertas) || !empty($extras['preguntas_entrevista']) || !empty($extras['plan_induccion']))
@push('styles')
<style>
    .club-lista{ margin:0; padding-left:1.2rem; list-style:disc; }
    ol.club-lista{ list-style:decimal; }
    .club-lista a{ text-decoration:underline; font-weight:700; }
    .club-lista li{ margin:.35rem 0; line-height:1.55; font-size:.9rem; }
</style>
@endpush

@if (!empty($alertas))
<div class="alert alert-error mb-2">
    <strong>Alertas para la Dirección del Club</strong>
    <span style="font-weight:500;"> · redactadas por la IA a partir de las respuestas. <a href="#evidencia" style="text-decoration:underline;">Ver la evidencia</a></span>
    <ul class="club-lista" style="margin-top:.4rem;">
        {{-- "Situación 4" enlaza a la respuesta en la evidencia. --}}
        @foreach ($alertas as $a)
            <li>{!! preg_replace('/(Situaci(?:ó|o)n(?:es)?\s+)(\d+)/u', '$1<a href="#sit-$2">$2</a>', e($a)) !!}</li>
        @endforeach
    </ul>
</div>
@endif

@if (!empty($extras['preguntas_entrevista']) || !empty($extras['plan_induccion']))
<div class="grid-2 mb-2" style="align-items:start;">
    @if (!empty($extras['preguntas_entrevista']))
    <div class="card" style="margin:0;">
        <p class="section-title">Preguntas para la entrevista</p>
        <ol class="club-lista">
            @foreach ($extras['preguntas_entrevista'] as $p)<li>{{ $p }}</li>@endforeach
        </ol>
    </div>
    @endif
    @if (!empty($extras['plan_induccion']))
    <div class="card" style="margin:0;">
        <p class="section-title">Plan de inducción (primer mes)</p>
        <ol class="club-lista">
            @foreach ($extras['plan_induccion'] as $p)<li>{{ $p }}</li>@endforeach
        </ol>
    </div>
    @endif
</div>
@endif
@endif
