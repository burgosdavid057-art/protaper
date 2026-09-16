{{--
  Informe de ENTRENADOR (cargos deportivos del Club Promesas).

  - Arquetipo y encaje por etapa: calculados (EquiposClubService), la IA solo los lee.
  - Grupos sugeridos: ranking calculado + elección y explicación de la IA
    (`asignacion_equipos`). Si la IA falló, se ven los 3 mejores del cálculo.
  - Entrevista, inducción y alertas: `extras_ia`.

  Sin hex en `style=`: todo con variables del tema (HANDOFF §5-bis).
--}}
@php
    $extras = $reporte->extras_ia ?? [];
    $asig   = $reporte->asignacion_equipos ?? null;
    $arq    = $extras['arquetipo'] ?? null;
    $etapas = $extras['encaje_por_etapa'] ?? [];
    $alertas = $extras['alertas'] ?? [];
@endphp

@if ($extras || $asig)
@push('styles')
<style>
    .ent-hero{ display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); gap:1.25rem; }
    .ent-arq{ position:relative; overflow:hidden; background:var(--pp-header); color:#fff; border-radius:var(--radio); padding:1.4rem 1.5rem; }
    .ent-arq::after{ content:""; position:absolute; right:-60px; top:-60px; width:200px; height:200px; border-radius:50%;
        background:radial-gradient(circle, var(--a-16), transparent 70%); }
    .ent-arq small{ display:block; font-size:.7rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--pp-chrome-soft); }
    .ent-arq h2{ font-family:var(--f-dis); font-size:1.9rem; font-weight:800; letter-spacing:-.02em; margin:.35rem 0 .2rem; }
    .ent-arq .lema{ color:#fff; opacity:.86; font-size:.95rem; margin:0 0 .9rem; }
    .ent-arq p.lect{ color:#e4e4e7; font-size:.88rem; line-height:1.6; margin:0; }
    .ent-arq .claves{ display:flex; flex-wrap:wrap; gap:.4rem; margin:.2rem 0 .9rem; }
    .ent-arq .claves span{ font-size:.72rem; font-weight:700; padding:.2rem .55rem; border-radius:var(--pp-r-sm);
        background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.16); }

    .etapa-fila{ display:grid; grid-template-columns:120px 1fr 44px; align-items:center; gap:.7rem; margin:.55rem 0; font-size:.86rem; }
    .etapa-fila .barra{ height:10px; border-radius:999px; background:var(--gris-bg-2); overflow:hidden; }
    .etapa-fila .barra i{ display:block; height:100%; background:var(--pp-red); border-radius:999px; }
    .etapa-fila.top .barra i{ background:var(--verde); }
    .etapa-fila b{ text-align:right; font-variant-numeric:tabular-nums; }

    .equipos{ display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1rem; }
    .equipo{ position:relative; background:var(--pt-superficie); border:1px solid var(--borde); border-radius:var(--radio);
        padding:1.1rem 1.15rem 1rem; display:flex; flex-direction:column; gap:.55rem; }
    .equipo.primero{ border-color:var(--pp-red); box-shadow:0 0 0 1px var(--pp-red) inset; }
    .equipo .puesto{ position:absolute; top:-10px; left:14px; background:var(--pp-red-solido); color:#fff;
        font-size:.68rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; padding:.18rem .5rem; border-radius:var(--pp-r-sm); }
    .equipo h3{ font-family:var(--f-dis); font-size:1.02rem; font-weight:800; margin:.2rem 0 0; line-height:1.25; }
    .equipo .meta{ font-size:.78rem; color:var(--texto-2); line-height:1.5; }
    .equipo .anillo{ --p:0; width:64px; height:64px; border-radius:50%; flex:0 0 auto;
        background:conic-gradient(var(--pp-red) calc(var(--p) * 1%), var(--gris-bg-2) 0);
        display:grid; place-items:center; }
    .equipo .anillo span{ width:50px; height:50px; border-radius:50%; background:var(--pt-superficie); display:grid; place-items:center;
        font-family:var(--f-dis); font-weight:800; font-size:1rem; font-variant-numeric:tabular-nums; }
    .equipo .cab{ display:flex; gap:.8rem; align-items:center; }
    .equipo .por{ font-size:.84rem; line-height:1.55; color:var(--texto); margin:0; }
    .equipo .obj{ font-size:.8rem; line-height:1.5; color:var(--texto-2); margin:0; padding-top:.5rem; border-top:1px dashed var(--borde); }
    .equipo .desglose{ display:flex; flex-wrap:wrap; gap:.3rem; }
    .equipo .desglose span{ font-size:.7rem; color:var(--texto-2); background:var(--gris-superficie); border:1px solid var(--borde);
        border-radius:var(--pp-r-sm); padding:.1rem .4rem; font-variant-numeric:tabular-nums; }

    .ent-lista{ margin:0; padding-left:1.2rem; list-style:disc; }
    ol.ent-lista{ list-style:decimal; }
    .ent-lista a{ text-decoration:underline; font-weight:700; }
    .ent-lista li{ margin:.35rem 0; line-height:1.55; font-size:.9rem; }

    @media (max-width:900px){
        .ent-hero, .equipos{ grid-template-columns:1fr; }
    }
</style>
@endpush

<p class="section-title mt-3">Perfil del entrenador</p>
<div class="ent-hero mb-2">
    <div class="ent-arq">
        <small>Arquetipo</small>
        <h2>{{ $arq['nombre'] ?? 'Sin definir' }}</h2>
        @if (!empty($arq['lema']))<p class="lema">{{ $arq['lema'] }}</p>@endif
        @if (!empty($arq['claves']) && !empty($reporte->mapa_talento))
            @php $defs = \App\Services\MapaTalentoService::definiciones($reporte->mapa_talento); @endphp
            <div class="claves">
                @foreach ($arq['claves'] as $k)
                    <span>{{ $defs[$k][0] ?? $k }} · {{ $reporte->mapa_talento[$k] ?? 0 }}</span>
                @endforeach
            </div>
        @endif
        @if (!empty($extras['lectura_arquetipo']))
            <p class="lect">{{ $extras['lectura_arquetipo'] }}</p>
        @endif
    </div>

    <div class="card" style="margin:0;">
        <p class="section-title">Encaje por etapa</p>
        @php $mejorEtapa = collect($etapas)->sortByDesc('puntaje')->keys()->first(); @endphp
        @foreach ($etapas as $nombre => $e)
            <div class="etapa-fila {{ $nombre === $mejorEtapa ? 'top' : '' }}">
                <span>{{ $nombre }}</span>
                <span class="barra"><i style="width:{{ (int) $e['puntaje'] }}%;"></i></span>
                <b>{{ (int) $e['puntaje'] }}</b>
            </div>
            @if (!empty($e['motivos']))
                <div style="font-size:.74rem; color:var(--texto-2); margin:-.2rem 0 .3rem 128px;">{{ implode(' · ', $e['motivos']) }}</div>
            @endif
        @endforeach
        @if (!empty($extras['etapa_recomendada']))
            <div class="alert alert-info" style="margin:1rem 0 0;"><strong>Etapa recomendada:</strong> {{ $extras['etapa_recomendada'] }}</div>
        @endif
    </div>
</div>

@if (!empty($alertas))
<div class="alert alert-error mb-2">
    <strong>Alertas para Dirección Deportiva</strong>
    <span style="font-weight:500;"> · redactadas por la IA a partir de las respuestas. <a href="#evidencia" style="text-decoration:underline;">Ver la evidencia</a></span>
    <ul class="ent-lista" style="margin-top:.4rem;">
        {{-- "Situación 4" enlaza a la respuesta en la evidencia. --}}
        @foreach ($alertas as $a)
            <li>{!! preg_replace('/(Situaci(?:ó|o)n(?:es)?\s+)(\d+)/u', '$1<a href="#sit-$2">$2</a>', e($a)) !!}</li>
        @endforeach
    </ul>
</div>
@endif

@if ($asig && !empty($asig['equipos']))
@php $bloq = !empty($asig['bloqueado']); @endphp
<p class="section-title mt-3">{{ $bloq ? 'Grupos que se habrían considerado — no asignar' : 'Grupos del Club donde podría entrenar' }}</p>
<div class="card" style="padding-bottom:1.25rem;">
    <p style="margin:0 0 1.2rem; font-size:.92rem; line-height:1.6;">
        {{ $asig['resumen'] }}
        @if (empty($asig['ia']))
            <span class="badge badge-gris" style="margin-left:.3rem;">Calculado sin IA</span>
        @endif
        @if (($asig['fuente'] ?? '') === 'respaldo')
            <span class="badge badge-gris" style="margin-left:.3rem;" title="La API del club no respondió; se usó la copia guardada de los grupos.">Grupos: copia guardada</span>
        @endif
    </p>
    <div class="equipos">
        @foreach ($asig['equipos'] as $i => $eq)
        <div class="equipo {{ $i === 0 && ! $bloq ? 'primero' : '' }}">
            <span class="puesto">{{ $bloq ? 'Solo referencia' : ($i === 0 ? 'Mejor opción' : 'Opción ' . ($i + 1)) }}</span>
            <div class="cab">
                <div class="anillo" style="--p:{{ (int) $eq['encaje'] }};"><span>{{ (int) $eq['encaje'] }}</span></div>
                <div style="min-width:0;">
                    <h3>{{ $eq['grupo'] }}</h3>
                    <span class="badge {{ str_starts_with($eq['rol'], 'Entrenador') ? 'badge-verde' : (str_starts_with($eq['rol'], 'Asistente') ? 'badge-azul' : 'badge-rojo') }}" style="margin-top:.35rem;">{{ $eq['rol'] }}</span>
                </div>
            </div>
            <div class="meta">
                {{ $eq['etapa'] }} · {{ $eq['rama'] }} · {{ $eq['edades'] }}<br>
                {{ $eq['sede'] }} · {{ $eq['horario'] }}
            </div>
            <div class="desglose" title="Encaje calculado: 45 % etapa, 25 % horario, 10 % sede, 5 % rama, 15 % necesidad del grupo">
                <span>Etapa {{ $eq['detalle']['etapa'] }}</span>
                <span>Horario {{ $eq['detalle']['horario'] }}</span>
                <span>Necesidad {{ $eq['detalle']['necesidad'] }}</span>
                @if (($eq['encaje'] ?? 0) !== ($eq['encaje_calculado'] ?? 0))
                    <span>IA {{ $eq['encaje'] > $eq['encaje_calculado'] ? '+' : '' }}{{ $eq['encaje'] - $eq['encaje_calculado'] }}</span>
                @endif
            </div>
            @if (!empty($eq['agregado_por_calculo']))
                <span class="badge badge-gris" style="align-self:flex-start;">Agregado por el cálculo</span>
            @endif
            @if (!empty($eq['cruce_con']))
                <div class="alert alert-warning" style="margin:0; padding:.45rem .65rem; font-size:.78rem;">
                    Se cruza en horario con {{ implode(', ', $eq['cruce_con']) }}: es una alternativa, no un grupo adicional.
                </div>
            @endif
            @if (!empty($eq['por_que']))<p class="por">{{ $eq['por_que'] }}</p>@endif
            @if (!empty($eq['primer_objetivo']))<p class="obj"><strong>Primer mes:</strong> {{ $eq['primer_objetivo'] }}</p>@endif
        </div>
        @endforeach
    </div>

    @if (!empty($asig['no_asignar']))
    <div style="margin-top:1.1rem; font-size:.85rem; color:var(--texto-2);">
        <strong style="color:var(--texto);">Mejor no asignarlo a:</strong>
        @foreach ($asig['no_asignar'] as $n)
            <div style="margin-top:.3rem;">{{ $n['grupo'] }} — {{ $n['razon'] }}</div>
        @endforeach
    </div>
    @endif
    <div style="margin-top:1rem;"><a class="btn-secondary" href="{{ route('admin.equipos') }}">Ver el tablero de grupos</a></div>
</div>
@endif

@if (!empty($extras['preguntas_entrevista']) || !empty($extras['plan_induccion']))
<div class="grid-2 mt-2">
    @if (!empty($extras['preguntas_entrevista']))
    <div class="card" style="margin:0;">
        <p class="section-title">Preguntas para la entrevista</p>
        <ol class="ent-lista">
            @foreach ($extras['preguntas_entrevista'] as $p)<li>{{ $p }}</li>@endforeach
        </ol>
    </div>
    @endif
    @if (!empty($extras['plan_induccion']))
    <div class="card" style="margin:0;">
        <p class="section-title">Plan de inducción · primer mes</p>
        <ul class="ent-lista">
            @foreach ($extras['plan_induccion'] as $p)<li>{{ $p }}</li>@endforeach
        </ul>
    </div>
    @endif
</div>
@endif
@endif
