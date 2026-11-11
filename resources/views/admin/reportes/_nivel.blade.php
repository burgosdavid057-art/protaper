{{--
  Informe de NIVEL (perfiles con 'proposito' => 'nivel', hoy el practicante de
  desarrollo): no selecciona, dice en qué nivel llega y qué enseñarle.
  - El nivel por tema y el general son determinísticos (NivelConocimientoService).
  - Qué domina, qué mejorar, plan y tareas: redactados por la IA sobre ese cálculo.

  Sin hex en `style=`: todo con variables del tema (HANDOFF §5-bis).
--}}
@php
    $extras  = $reporte->extras_ia ?? [];
    $nivel   = $extras['nivel'];
    $g       = $nivel['general'];
    $clase   = fn (string $n) => 'is-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($n));
    $alertas = $extras['alertas'] ?? [];
    // «3, 5» con enlace a cada situación de la evidencia.
    $sits = fn (array $ordenes) => implode(', ', array_map(fn ($o) => '<a href="#sit-' . (int) $o . '">' . (int) $o . '</a>', $ordenes));
@endphp

<div class="card mb-2 nivel-card {{ $clase($g['nivel']) }}">
    <div class="nivel-cabeza">
        <div>
            <div class="nivel-rotulo">Nivel con que llega</div>
            <div class="nivel-grande">{{ $g['nivel'] }}</div>
            <div class="nivel-pct">{{ $g['pct'] }}/100 · {{ $g['significado'] }}</div>
        </div>
        <div class="nivel-escala" aria-label="Escala de nivel">
            @foreach ([\App\Services\NivelConocimientoService::INICIAL => '< 50', \App\Services\NivelConocimientoService::INTERMEDIO => '50–79', \App\Services\NivelConocimientoService::AVANZADO => '≥ 80'] as $n => $rango)
                <span class="nivel-paso {{ $clase($n) }} {{ $n === $g['nivel'] ? 'activo' : '' }}">{{ $n }}<small>{{ $rango }}</small></span>
            @endforeach
        </div>
    </div>
    @if (!empty($extras['lectura_nivel']))
        <p class="nivel-lectura">{{ $extras['lectura_nivel'] }}</p>
    @endif
    @if ($g['topado_por_riesgo'])
        <p class="nivel-nota">Por puntaje llegaría a Avanzado, pero una respuesta de riesgo en las situaciones lo deja en Intermedio. <a href="#ev-situaciones">Ver cuál</a></p>
    @endif
    <p class="nivel-nota">No es una prueba de ingreso: mide por dónde empezar a enseñarle. Calculado con 70 % la prueba de conocimiento y 30 % el criterio en las situaciones.</p>
</div>

<div class="grid-2 mb-2" style="align-items:start;">
    <div class="card" style="margin:0;">
        <p class="section-title">Nivel por tema</p>
        <p class="nivel-sub">De lo más flojo a lo más fuerte: el orden en que conviene enseñarle.</p>
        @foreach ($nivel['temas'] as $t)
            <div class="nivel-tema">
                <div class="nivel-tema-fila">
                    <span class="nivel-tema-nombre">{{ $t['nombre'] }}</span>
                    <span class="nivel-chip {{ $clase($t['nivel']) }}">{{ $t['nivel'] }}</span>
                    <span class="nivel-tema-cuenta">{{ $t['bien'] }} de {{ $t['total'] }}</span>
                </div>
                <div class="progress-bar"><span class="progress-bar-fill {{ $t['pct'] < 50 ? 'is-low' : ($t['pct'] >= 80 ? 'is-high' : 'is-mid') }}" style="width:{{ max(3, $t['pct']) }}%;"></span></div>
                @if (!empty($t['fallos']))
                    <div class="nivel-fallos">Falló: @foreach ($t['fallos'] as $f)<a href="#ev-conocimiento" title="{{ $f['enunciado'] }}">pregunta {{ $f['orden'] }}{{ $f['sin_responder'] ? ' (en blanco)' : '' }}</a>{{ $loop->last ? '' : ', ' }}@endforeach</div>
                @endif
            </div>
        @endforeach
        @if ($c = $nivel['criterio'])
            <div class="nivel-tema nivel-criterio">
                <div class="nivel-tema-fila">
                    <span class="nivel-tema-nombre">Criterio profesional</span>
                    <span class="nivel-chip {{ $clase($c['nivel']) }}">{{ $c['nivel'] }}</span>
                    <span class="nivel-tema-cuenta">{{ $c['adecuadas'] }} de {{ $c['total'] }} bien</span>
                </div>
                <div class="progress-bar"><span class="progress-bar-fill {{ $c['pct'] < 50 ? 'is-low' : ($c['pct'] >= 80 ? 'is-high' : 'is-mid') }}" style="width:{{ max(3, $c['pct']) }}%;"></span></div>
                <div class="nivel-fallos">
                    Situaciones del día a día.
                    @if ($c['mejorable_en']) Mejorable en: {!! $sits($c['mejorable_en']) !!}. @endif
                    @if ($c['riesgo_en']) <strong class="nivel-riesgo">De riesgo en: {!! $sits($c['riesgo_en']) !!}.</strong> @endif
                </div>
            </div>
        @endif
    </div>

    <div class="card" style="margin:0;">
        <p class="section-title">Ya sabe</p>
        @if (!empty($extras['domina']))
            <ul class="club-lista">@foreach ($extras['domina'] as $d)<li>{{ $d }}</li>@endforeach</ul>
        @else
            <p class="nivel-sub">La IA no lo detalló; mira el nivel por tema.</p>
        @endif
        @if (!empty($extras['tareas_primer_mes']))
            <p class="section-title" style="margin-top:1.1rem;">Tareas que puede tomar ya</p>
            <ul class="club-lista">@foreach ($extras['tareas_primer_mes'] as $t)<li>{{ $t }}</li>@endforeach</ul>
        @endif
    </div>
</div>

@if (!empty($extras['que_mejorar']))
<div class="card mb-2">
    <p class="section-title">Qué mejorar y cómo enseñarle</p>
    <div class="nivel-mejoras">
        @foreach ($extras['que_mejorar'] as $i => $m)
            <div class="nivel-mejora">
                <div class="nivel-mejora-tema"><span class="nivel-num">{{ $i + 1 }}</span>{{ $m['tema'] }}</div>
                @if (!empty($m['por_que']))<p><b>Por qué:</b> {!! preg_replace('/(Situaci(?:ó|o)n(?:es)?\s+)(\d+)/u', '$1<a href="#sit-$2">$2</a>', e($m['por_que'])) !!}</p>@endif
                @if (!empty($m['como_ensenarle']))<p><b>Cómo enseñarle:</b> {{ $m['como_ensenarle'] }}</p>@endif
            </div>
        @endforeach
    </div>
</div>
@endif

@if (!empty($extras['plan_aprendizaje']) || !empty($alertas))
<div class="grid-2 mb-2" style="align-items:start;">
    @if (!empty($extras['plan_aprendizaje']))
    <div class="card" style="margin:0;">
        <p class="section-title">Plan del primer mes</p>
        <ol class="club-lista">@foreach ($extras['plan_aprendizaje'] as $p)<li>{{ $p }}</li>@endforeach</ol>
    </div>
    @endif
    @if (!empty($alertas))
    <div class="alert alert-error" style="margin:0;">
        <strong>Para vigilar en el acompañamiento</strong>
        <ul class="club-lista" style="margin-top:.4rem;">
            @foreach ($alertas as $a)
                <li>{!! preg_replace('/(Situaci(?:ó|o)n(?:es)?\s+)(\d+)/u', '$1<a href="#sit-$2">$2</a>', e($a)) !!}</li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endif
