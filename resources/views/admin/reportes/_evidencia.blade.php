{{--
  EVIDENCIA del informe: qué respondió el candidato y de dónde sale cada número.
  Nada de esta sección lo escribe la IA, salvo el diagnóstico por situación
  (que se marca como tal). Datos: App\Services\EvidenciaReporteService.
--}}
@php
    $ev   = app(\App\Services\EvidenciaReporteService::class)->construir($reporte);
    $cog  = $ev['cognitivo'];
    $disc = $ev['disc'];
    $sit  = $ev['situaciones'];
    $mapaExp = $ev['mapa'];
    $ejes = ['D' => 'Dominancia', 'I' => 'Influencia', 'S' => 'Estabilidad', 'C' => 'Conciencia'];
    $claseTxt = ['mejor' => 'Mejor respuesta', 'mejorable' => 'Mejorable', 'riesgo' => 'Riesgo', 'sin_clave' => 'Respondida'];
    $claseBadge = ['mejor' => 'badge-verde', 'mejorable' => 'badge-ambar', 'riesgo' => 'badge-rojo', 'sin_clave' => 'badge-gris'];
    $mmss = fn ($s) => sprintf('%d:%02d', intdiv((int) $s, 60), (int) $s % 60);
@endphp

@if ($cog || $disc || $sit)
@push('styles')
<style>
    .ev-intro{ font-size:.86rem; color:var(--texto-2); margin:-.4rem 0 1rem; }
    .ev-nav{ display:flex; flex-wrap:wrap; gap:.4rem; margin:0 0 1.25rem; }
    .ev-nav a{ font-size:.8rem; font-weight:600; padding:.3rem .7rem; border:1px solid var(--borde-fuerte); border-radius:var(--pp-r);
        background:var(--pt-superficie); color:var(--texto); }
    .ev-nav a:hover{ border-color:var(--pp-red); }
    .ev-kpis{ display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem; margin-bottom:1rem; }
    .ev-kpi{ border:1px solid var(--borde); border-radius:var(--radio); padding:.75rem .9rem; background:var(--gris-superficie); }
    .ev-kpi b{ display:block; font-family:var(--f-dis); font-size:1.45rem; font-weight:800; line-height:1.1; font-variant-numeric:tabular-nums; }
    .ev-kpi span{ font-size:.72rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--texto-2); }
    .ev-kpi small{ display:block; font-size:.74rem; color:var(--texto-2); margin-top:.2rem; }
    .ev-kpi.bien b{ color:var(--verde-dark); } .ev-kpi.alerta b{ color:var(--rojo); } .ev-kpi.medio b{ color:var(--amarillo-dark); }

    .ev-semaforo{ display:flex; flex-wrap:wrap; gap:.35rem; margin:0 0 1rem; }
    .ev-semaforo a{ display:inline-grid; place-items:center; width:34px; height:34px; border-radius:var(--pp-r);
        font-weight:800; font-size:.82rem; border:1px solid var(--borde); color:var(--texto); background:var(--pt-superficie); }
    .ev-semaforo a.mejor{ background:var(--verde-bg); border-color:var(--verde); color:var(--verde-dark); }
    .ev-semaforo a.mejorable{ background:var(--ambar-bg); border-color:var(--naranja); color:var(--ambar-dark); }
    .ev-semaforo a.riesgo{ background:var(--rojo-bg); border-color:var(--rojo); color:var(--rojo-dark); }

    .ev-sit{ border:1px solid var(--borde); border-radius:var(--radio); margin-bottom:.6rem; background:var(--pt-superficie); scroll-margin-top:120px; }
    .ev-sit.riesgo{ border-color:var(--rojo); box-shadow:inset 3px 0 0 var(--rojo); }
    .ev-sit.mejorable{ box-shadow:inset 3px 0 0 var(--naranja); }
    .ev-sit.mejor{ box-shadow:inset 3px 0 0 var(--verde); }
    .ev-sit > summary{ list-style:none; cursor:pointer; display:flex; align-items:center; gap:.6rem; padding:.7rem .9rem; }
    .ev-sit > summary::-webkit-details-marker{ display:none; }
    .ev-sit > summary::after{ content:"▸"; margin-left:auto; color:var(--texto-2); transition:transform .15s; }
    .ev-sit[open] > summary::after{ transform:rotate(90deg); }
    .ev-sit .num{ font-family:var(--f-dis); font-weight:800; min-width:1.6rem; }
    .ev-sit .tit{ font-size:.86rem; color:var(--texto); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; min-width:0; flex:1; }
    .ev-sit .cuerpo{ padding:0 .9rem .9rem; border-top:1px solid var(--borde); }
    .ev-sit .enun{ font-size:.9rem; line-height:1.55; margin:.75rem 0; font-weight:600; }
    .ev-op{ display:grid; grid-template-columns:28px 1fr; gap:.55rem; padding:.55rem .6rem; border-radius:var(--pp-r); margin-bottom:.3rem;
        border:1px solid transparent; font-size:.85rem; line-height:1.5; }
    .ev-op .l{ font-family:var(--f-dis); font-weight:800; text-align:center; }
    .ev-op .lect{ display:block; font-size:.76rem; color:var(--texto-2); margin-top:.15rem; }
    .ev-op.elegida{ border-color:var(--borde-fuerte); background:var(--gris-superficie); }
    .ev-op.elegida.es-riesgo{ border-color:var(--rojo); background:var(--rojo-bg); }
    .ev-op .marcas{ display:flex; flex-wrap:wrap; gap:.3rem; margin-top:.3rem; }
    .ev-chips{ display:flex; flex-wrap:wrap; gap:.3rem; margin:.5rem 0 0; }
    .ev-chips span{ font-size:.72rem; padding:.12rem .45rem; border-radius:var(--pp-r-sm); background:var(--a-05); border:1px solid var(--borde); }
    .ev-diag{ margin-top:.7rem; padding:.6rem .75rem; border-radius:var(--pp-r); background:var(--gris-superficie); border:1px dashed var(--borde-fuerte); font-size:.82rem; line-height:1.55; }

    .ev-temas .fila{ display:grid; grid-template-columns:170px 1fr 70px; gap:.7rem; align-items:center; margin:.45rem 0; font-size:.85rem; }
    .ev-barra{ height:9px; border-radius:999px; background:var(--gris-bg-2); overflow:hidden; }
    .ev-barra i{ display:block; height:100%; border-radius:999px; background:var(--verde); }
    .ev-barra i.medio{ background:var(--pp-warn); } .ev-barra i.bajo{ background:var(--pp-red); }
    .ev-tabla td, .ev-tabla th{ font-size:.82rem; vertical-align:top; }
    .ev-ok{ color:var(--verde-dark); font-weight:800; } .ev-no{ color:var(--rojo); font-weight:800; } .ev-na{ color:var(--texto-2); font-weight:800; }

    .ev-disc{ display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.2fr); gap:1.25rem; }
    .ev-eje{ display:grid; grid-template-columns:110px 1fr 1fr 44px; gap:.5rem; align-items:center; margin:.45rem 0; font-size:.84rem; }
    .ev-eje .b{ height:8px; border-radius:999px; background:var(--gris-bg-2); overflow:hidden; }
    .ev-eje .b i{ display:block; height:100%; }
    .ev-eje .b.mas i{ background:var(--verde); } .ev-eje .b.menos i{ background:var(--pp-red); margin-left:auto; }
    .ev-bloques{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.45rem; }
    .ev-bloque{ border:1px solid var(--borde); border-radius:var(--pp-r); padding:.45rem .55rem; font-size:.78rem; }
    .ev-bloque b{ font-size:.68rem; color:var(--texto-2); letter-spacing:.05em; }
    .ev-bloque .p{ display:flex; justify-content:space-between; gap:.3rem; padding:.1rem 0; color:var(--texto-2); }
    .ev-bloque .p.mas{ color:var(--verde-dark); font-weight:700; }
    .ev-bloque .p.menos{ color:var(--rojo); font-weight:700; text-decoration:line-through; }

    .ev-mapa{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
    .ev-comp{ border:1px solid var(--borde); border-radius:var(--radio); padding:.75rem .9rem; }
    .ev-comp h4{ margin:0 0 .4rem; display:flex; justify-content:space-between; font-size:.9rem; }
    .ev-comp h4 b{ font-family:var(--f-dis); font-size:1.1rem; }
    .ev-comp ul{ margin:0; padding-left:1rem; list-style:disc; }
    .ev-comp li{ font-size:.78rem; color:var(--texto-2); margin:.2rem 0; }
    .ev-comp li em{ font-style:normal; font-weight:700; color:var(--texto); }

    @media (max-width:900px){
        .ev-kpis{ grid-template-columns:repeat(2,minmax(0,1fr)); }
        .ev-disc, .ev-mapa{ grid-template-columns:1fr; }
        .ev-temas .fila{ grid-template-columns:110px 1fr 56px; }
        .ev-eje{ grid-template-columns:86px 1fr 1fr 34px; }
    }
    @media print{
        .ev-sit > summary::after, .ev-nav{ display:none; }
    }
</style>
@endpush

<div id="evidencia" style="scroll-margin-top:110px;"></div>
<p class="section-title mt-3">Respuestas del candidato — evidencia</p>
<p class="ev-intro">Todo lo de esta sección sale de lo que el candidato respondió, no de la IA (salvo el diagnóstico por situación, marcado como tal). Úsalo para verificar las alertas y conclusiones de arriba.</p>
<nav class="ev-nav" aria-label="Secciones de la evidencia">
    @if ($sit)<a href="#ev-situaciones">Situaciones</a>@endif
    @if ($cog)<a href="#ev-conocimiento">Prueba de conocimiento</a>@endif
    @if ($disc)<a href="#ev-disc">DISC palabra por palabra</a>@endif
    @if ($mapaExp)<a href="#ev-mapa">Cómo se calculó el mapa</a>@endif
</nav>

{{-- ── Situaciones ─────────────────────────────────────────────────────── --}}
@if ($sit)
<div class="card" id="ev-situaciones" style="scroll-margin-top:110px;">
    <p class="section-title">Situaciones · {{ $sit['total'] }} respondidas</p>
    @if ($sit['con_clave'])
    <div class="ev-kpis">
        <div class="ev-kpi bien"><span>Mejor respuesta</span><b>{{ $sit['mejores'] }} / {{ $sit['total'] }}</b>
            <small>{{ (int) round($sit['mejores'] / max(1, $sit['total']) * 100) }} % de coincidencia con la conducta esperada</small></div>
        <div class="ev-kpi medio"><span>Mejorables</span><b>{{ $sit['mejorables'] }}</b><small>No es la mejor, pero no es de riesgo</small></div>
        <div class="ev-kpi {{ $sit['riesgo'] ? 'alerta' : '' }}"><span>De riesgo</span><b>{{ $sit['riesgo'] }}</b>
            <small>{{ $sit['riesgo'] ? 'Riesgo crítico o falta ética' : 'Ninguna respuesta de riesgo' }}</small></div>
        <div class="ev-kpi"><span>Patrón</span>
            <b style="font-size:1rem; line-height:1.3;">
                @if ($sit['riesgo'] > 0) Revisar antes de avanzar
                @elseif ($sit['mejores'] >= $sit['total'] - 1) Conducta muy consistente
                @elseif ($sit['mejores'] >= $sit['total'] / 2) Consistente con brechas
                @else Conducta poco alineada
                @endif
            </b></div>
    </div>
    @else
    <div class="ev-kpis">
        <div class="ev-kpi {{ $sit['riesgo'] ? 'alerta' : '' }}"><span>De riesgo</span><b>{{ $sit['riesgo'] }}</b></div>
    </div>
    @endif

    <div class="ev-semaforo" aria-label="Resultado por situación">
        @foreach ($sit['items'] as $s)
            <a href="#sit-{{ $s['orden'] }}" class="{{ $s['clase'] }}" title="Situación {{ $s['orden'] }}: {{ $claseTxt[$s['clase']] }}">{{ $s['orden'] }}</a>
        @endforeach
    </div>

    @foreach ($sit['items'] as $s)
    <details class="ev-sit {{ $s['clase'] }}" id="sit-{{ $s['orden'] }}" @if($s['clase'] !== 'mejor') open @endif>
        <summary>
            <span class="num">{{ $s['orden'] }}</span>
            <span class="badge {{ $claseBadge[$s['clase']] }}">{{ $claseTxt[$s['clase']] }}</span>
            <span class="tit">{{ $s['enunciado'] }}</span>
        </summary>
        <div class="cuerpo">
            <p class="enun">{{ $s['enunciado'] }}</p>
            @foreach ($s['opciones'] as $o)
            <div class="ev-op {{ $o['elegida'] ? 'elegida' : '' }} {{ $o['elegida'] && $o['riesgo'] ? 'es-riesgo' : '' }}">
                <span class="l">{{ $o['letra'] }}</span>
                <div>
                    {{ $o['texto'] }}
                    <span class="lect">{{ $o['lectura'] }}</span>
                    @if ($o['elegida'] || $o['mejor'] || $o['riesgo'])
                    <div class="marcas">
                        @if ($o['elegida'])<span class="badge badge-negro">Eligió esta</span>@endif
                        @if ($o['mejor'])<span class="badge badge-verde">Respuesta esperada</span>@endif
                        @if ($o['riesgo'])<span class="badge badge-rojo">Riesgo</span>@endif
                    </div>
                    @endif
                </div>
            </div>
            @endforeach

            @if (!empty($s['suma_a']))
            <div class="ev-chips"><strong style="font-size:.74rem;">Su respuesta suma a:</strong>
                @foreach ($s['suma_a'] as $c)<span>{{ $c }}</span>@endforeach
            </div>
            @endif

            @if (!empty($s['diagnostico']))
            @php $d = $s['diagnostico']; $ruta = $d['ruta_capacitacion_recomendada'] ?? []; @endphp
            <div class="ev-diag">
                <strong>Diagnóstico (IA)</strong>
                @if (!empty($d['nivel_de_alerta']))
                    <span class="badge {{ str_starts_with(\Illuminate\Support\Str::ascii((string) $d['nivel_de_alerta']), 'Crit') ? 'badge-rojo' : ($d['nivel_de_alerta'] === 'Medio' ? 'badge-ambar' : 'badge-verde') }}">Alerta {{ $d['nivel_de_alerta'] }}</span>
                @endif
                <div style="margin-top:.3rem;">{{ $d['diagnostico_conductual'] ?? '' }}</div>
                @if (!empty($ruta['nombre_modulo']))
                <div style="margin-top:.35rem; color:var(--texto-2);">
                    Capacitación sugerida: <strong style="color:var(--texto);">{{ $ruta['nombre_modulo'] }}</strong>
                    @if (!empty($ruta['duracion_estimada'])) · {{ $ruta['duracion_estimada'] }} @endif
                    @if (!empty($ruta['objetivo_aprendizaje'])) — {{ $ruta['objetivo_aprendizaje'] }} @endif
                </div>
                @endif
            </div>
            @endif
        </div>
    </details>
    @endforeach
</div>
@endif

{{-- ── Prueba de conocimiento ──────────────────────────────────────────── --}}
@if ($cog)
<div class="card" id="ev-conocimiento" style="scroll-margin-top:110px;">
    <p class="section-title">Prueba de conocimiento · pregunta por pregunta</p>
    <div class="ev-kpis">
        <div class="ev-kpi bien"><span>Bien</span><b>{{ $cog['bien'] }} / {{ $cog['total'] }}</b><small>Puntaje {{ number_format((float) $cog['score'], 0) }}/100</small></div>
        <div class="ev-kpi {{ $cog['mal'] ? 'alerta' : '' }}"><span>Mal</span><b>{{ $cog['mal'] }}</b>
            <small>{{ $cog['sin_responder'] }} sin responder</small></div>
        <div class="ev-kpi"><span>Tiempo</span><b>{{ $mmss($cog['segundos']) }}</b>
            <small>de {{ $mmss(\App\Services\EvidenciaReporteService::TIEMPO_FASE1) }}{{ $cog['agotado'] ? ' · se le acabó el tiempo' : '' }}</small></div>
        <div class="ev-kpi"><span>Ritmo</span><b>{{ $cog['ritmo'] !== null ? $cog['ritmo'] . ' s' : '—' }}</b>
            <small>
                @if ($cog['ritmo'] !== null && $cog['ritmo'] < 10 && $cog['mal'] >= 3) Muy rápido con errores: pudo adivinar
                @elseif ($cog['ritmo'] !== null && $cog['ritmo'] < 10) Muy rápido y seguro
                @else por pregunta respondida
                @endif
            </small></div>
    </div>

    <div class="ev-temas">
        @foreach ($cog['por_tema'] as $tema => $t)
        <div class="fila">
            <span>{{ $tema }}</span>
            <span class="ev-barra"><i class="{{ $t['pct'] < 50 ? 'bajo' : ($t['pct'] < 75 ? 'medio' : '') }}" style="width:{{ max(3, $t['pct']) }}%;"></i></span>
            <b style="text-align:right; font-variant-numeric:tabular-nums;">{{ $t['bien'] }}/{{ $t['total'] }}</b>
        </div>
        @endforeach
        @if (count($cog['por_tema']) > 1)
        <p style="font-size:.8rem; color:var(--texto-2); margin:.6rem 0 0;">
            Más fuerte en <strong style="color:var(--texto);">{{ $cog['tema_fuerte'] }}</strong>;
            más débil en <strong style="color:var(--texto);">{{ $cog['tema_debil'] }}</strong>.
        </p>
        @endif
    </div>

    <details style="margin-top:1rem;" @if($cog['mal'] + $cog['sin_responder'] > 0) open @endif>
        <summary style="cursor:pointer; font-weight:700; font-size:.86rem;">Ver las {{ $cog['total'] }} preguntas</summary>
        <div class="table-wrap" style="margin-top:.6rem;">
            <table class="tabla ev-tabla">
                <thead><tr><th>#</th><th>Tema</th><th>Pregunta</th><th>Respondió</th><th>Correcta</th><th></th></tr></thead>
                <tbody>
                @foreach ($cog['items'] as $p)
                    <tr>
                        <td>{{ $p['orden'] }}</td>
                        <td style="white-space:nowrap;">{{ $p['tema'] }}</td>
                        <td>{{ $p['enunciado'] }}</td>
                        <td>{{ $p['dada'] ? $p['dada'] . '. ' . $p['dada_texto'] : '—' }}</td>
                        <td>{{ $p['correcta'] }}. {{ $p['correcta_texto'] }}</td>
                        <td>
                            @if ($p['estado'] === 'bien')<span class="ev-ok" title="Bien">✓</span>
                            @elseif ($p['estado'] === 'mal')<span class="ev-no" title="Mal">✗</span>
                            @else<span class="ev-na" title="Sin responder">—</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
@endif

{{-- ── DISC ─────────────────────────────────────────────────────────────── --}}
@if ($disc)
<div class="card" id="ev-disc" style="scroll-margin-top:110px;">
    <p class="section-title">DISC palabra por palabra</p>
    <div class="ev-disc">
        <div>
            <div class="ev-eje" style="font-size:.7rem; font-weight:700; color:var(--texto-2); text-transform:uppercase; letter-spacing:.04em;">
                <span>Eje</span><span style="text-align:right;">Menos ▼</span><span>▲ Más</span><span style="text-align:right;">Neto</span>
            </div>
            @php $maxEje = max(1, max($disc['mas']), max($disc['menos'])); @endphp
            @foreach ($ejes as $e => $nombre)
            <div class="ev-eje">
                <span><strong>{{ $e }}</strong> {{ $nombre }}</span>
                <span class="b menos"><i style="width:{{ $disc['menos'][$e] / $maxEje * 100 }}%;"></i></span>
                <span class="b mas"><i style="width:{{ $disc['mas'][$e] / $maxEje * 100 }}%;"></i></span>
                <b style="text-align:right; font-variant-numeric:tabular-nums;">{{ $disc['neto'][$e] > 0 ? '+' : '' }}{{ $disc['neto'][$e] }}</b>
            </div>
            @endforeach
            <div class="ev-kpis" style="grid-template-columns:repeat(2,minmax(0,1fr)); margin-top:1rem;">
                <div class="ev-kpi {{ $disc['coherencia'] >= 80 ? 'bien' : ($disc['coherencia'] >= 60 ? 'medio' : 'alerta') }}">
                    <span>Coherencia</span><b>{{ $disc['coherencia'] }} %</b>
                    <small>{{ $disc['choques'] ? $disc['choques'] . ' vez/veces eligió un eje como "más" y en otro bloque como "menos"' : 'Nunca se contradijo' }}</small>
                </div>
                <div class="ev-kpi">
                    <span>Lectura</span>
                    <b style="font-size:.95rem; line-height:1.35;">Más marcado: {{ $ejes[$disc['dominante']] }}<br>Menos presente: {{ $ejes[$disc['ausente']] }}</b>
                </div>
            </div>
            <p style="font-size:.78rem; color:var(--texto-2); margin:.3rem 0 0;">
                Neto = veces elegido como "me describe más" menos veces como "me describe menos". Lo esperable al azar son {{ $disc['esperado'] }} "más" por eje.
            </p>
        </div>
        <div class="ev-bloques">
            @foreach ($disc['bloques'] as $b)
            <div class="ev-bloque">
                <b>BLOQUE {{ $b['orden'] }}</b>
                @foreach ($b['palabras'] as $p)
                <div class="p {{ $p['marca'] }}">
                    <span>{{ $p['marca'] === 'mas' ? '▲ ' : ($p['marca'] === 'menos' ? '▼ ' : '') }}{{ $p['palabra'] }}</span>
                    <span>{{ $p['eje'] }}</span>
                </div>
                @endforeach
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ── Cómo se calculó el mapa ─────────────────────────────────────────── --}}
@if ($mapaExp)
<div class="card" id="ev-mapa" style="scroll-margin-top:110px;">
    <p class="section-title">Cómo se calculó el mapa de talento</p>
    <p class="ev-intro" style="margin-top:0;">Cada competencia suma partes del DISC, de la prueba de conocimiento y de las respuestas a las situaciones. Los números de situación llevan a la respuesta.</p>
    <div class="ev-mapa">
        @foreach ($mapaExp as $clave => $c)
        <div class="ev-comp">
            <h4><span>{{ (\App\Services\MapaTalentoService::COLORES_DEPORTIVO + \App\Services\MapaTalentoService::COLORES_CLUB)[$clave][0] ?? $clave }}</span><b>{{ $c['total'] }}</b></h4>
            <ul>
                @foreach ($c['partes'] as $parte)
                <li>
                    {{ $parte['texto'] }} → <em>{{ $parte['puntos'] >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($parte['puntos'], 1, ',', ''), '0'), ',') }}</em>
                    @if (!empty($parte['situaciones']))
                        · situaciones
                        @foreach ($parte['situaciones'] as $n)<a href="#sit-{{ $n }}" style="text-decoration:underline;">{{ $n }}</a>@if(!$loop->last), @endif @endforeach
                    @endif
                </li>
                @endforeach
            </ul>
        </div>
        @endforeach
    </div>
</div>
@endif
@endif
