@extends('layouts.protaper')
@section('title', 'Reporte — ' . $reporte->sesion->evaluado->user->name)
@section('content')

@php
    $evaluado = $reporte->sesion->evaluado;
    $user = $evaluado->user;
    // Perfiles que miden nivel (practicante): no hay compatibilidad ni recomendación de ingreso.
    $esNivel = !empty($reporte->extras_ia['nivel']);
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
    <div>
        <a href="{{ route('admin.reportes') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Reportes</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">{{ $user->name }}</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">{{ $esNivel ? 'Informe de nivel' : 'Informe Psicométrico' }}</h1>
        <p style="color:var(--gris-texto); font-size:0.85rem; margin-top:0.2rem;">
            {{ $user->name }} &mdash; {{ $evaluado->cargo }} / {{ $evaluado->area }}
            &mdash; {{ $evaluado->tipo_documento ?? 'CC' }} {{ $evaluado->cedula }}
        </p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
        <span class="badge {{ $evaluado->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}" style="align-self:flex-start;">
            Ruta {{ $evaluado->ruta === 'A' ? 'A — Selección' : 'B — Desarrollo' }}
        </span>
        @if($reporte->generado_at)
        <span class="badge badge-gris" style="align-self:flex-start;">
            {{ $reporte->generado_at->format('d/m/Y H:i') }}
        </span>
        @endif
        <a href="#evidencia" class="btn-secondary no-print" style="padding:.42rem .85rem; font-size:.82rem;">Ver respuestas</a>
        <button type="button" class="btn-secondary no-print" style="padding:.42rem .85rem; font-size:.82rem;"
            onclick="const r = document.documentElement, oscuro = r.classList.contains('pp-dark');
                document.querySelectorAll('details').forEach(d => d.open = true);
                r.classList.remove('pp-dark'); window.print(); if (oscuro) r.classList.add('pp-dark');">Imprimir / PDF</button
        ><form method="POST" action="{{ route('admin.reportes.regenerar', $reporte) }}" class="no-print" style="display:inline;"
            onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Regenerando…';">
            @csrf
            <button type="submit" class="btn-secondary" style="padding:.42rem .85rem; font-size:.82rem;">↻ Regenerar informe (IA)</button>
        </form>
    </div>
</div>

{{-- Perfil general — Descubrimiento de talento (Prueba General) --}}
@if($reporte->perfil_general)
@php
    $coloresHex = [
        'Turquesa' => '#0E9384', 'Azul' => '#175CD3', 'Verde' => '#067647', 'Rojo' => '#D92D20',
        'Fucsia' => '#C026D3', 'Naranja' => '#EA580C', 'Morado' => '#7A35B5', 'Amarillo' => '#CA8A04',
    ];
    // Nomenclatura corporativa oficial de las barras: cada color es una competencia.
    $coloresNombre = [
        'Azul'     => 'Pensamiento Analítico y Crítico',
        'Morado'   => 'Innovación y Eficiencia Operativa',
        'Verde'    => 'Rigor Operativo y Detalle',
        'Turquesa' => 'Ejecución y Productividad',
        'Rojo'     => 'Gestión de Crisis y Resiliencia',
        'Amarillo' => 'Liderazgo e Influencia',
        'Naranja'  => 'Mediación y Concertación',
        'Fucsia'   => 'Adaptabilidad Cultural',
    ];
    $coloresSubtitulo = [
        'Azul'     => 'Mide la capacidad de estructuración lógica, análisis de datos y resolución de problemas complejos.',
        'Morado'   => 'Mide la flexibilidad cognitiva, visión sistémica y enfoque en la eliminación de burocracia interna.',
        'Verde'    => 'Mide el apego estricto a las normas, minuciosidad en auditorías y control de calidad.',
        'Turquesa' => 'Mide la orientación al logro, constancia en procesos físicos y cumplimiento de cuotas operativas.',
        'Rojo'     => 'Mide la estabilidad emocional bajo estrés severo y resolución de contingencias en planta.',
        'Amarillo' => 'Mide la capacidad de delegar, articulación de equipos y toma de decisiones corporativas.',
        'Naranja'  => 'Mide la inteligencia social, empatía, manejo de objeciones y negociación interdepartamental.',
        'Fucsia'   => 'Mide la alineación del candidato con el propósito, dinamismo y códigos éticos de la organización.',
    ];
    $tally = $reporte->colores_perfil ?? [];
@endphp
<div class="card mt-2" style="border-top:4px solid var(--amarillo);">
    <p class="section-title" style="margin-bottom:0.4rem;">🧭 Perfil general — Descubrimiento de talento</p>
    <p style="font-size:0.85rem; color:var(--texto-2); margin:0 0 1rem;">La IA determinó, a partir de una prueba general, hacia qué roles/áreas proyectar al candidato y de cuáles alejarlo.</p>
    @if(!empty($tally))
    @php
        $nivelAfin = fn($p) => $p >= 80 ? 'Muy Alta' : ($p >= 65 ? 'Alta' : ($p >= 50 ? 'Moderada' : ($p >= 30 ? 'Baja' : 'Muy Baja')));
        $nivelColor = fn($p) => $p >= 65 ? 'var(--verde)' : ($p >= 50 ? 'var(--amarillo-dark)' : 'var(--texto-3)');
    @endphp
    <div style="margin-bottom:1rem;">
        @foreach($tally as $color => $pct)
        @php $hex = $coloresHex[$color] ?? 'var(--texto-3)'; @endphp
        <div style="margin-bottom:1rem;">
            <div style="display:flex; align-items:baseline; justify-content:space-between; gap:0.75rem;">
                <span style="display:flex; align-items:center; gap:0.5rem; min-width:0;">
                    <span style="flex:none; width:11px; height:11px; border-radius:50%; background:{{ $hex }};"></span>
                    <span style="font-size:0.9rem; font-weight:700; color:var(--texto);">
                        <span style="color:{{ $hex }};">{{ $color }}</span> — {{ $coloresNombre[$color] ?? 'Competencia' }}
                    </span>
                </span>
                <span style="font-size:0.82rem; white-space:nowrap; flex:none;">
                    <strong style="font-variant-numeric:tabular-nums;">{{ $pct }}%</strong>
                    <span style="color:{{ $nivelColor($pct) }}; font-weight:600;">· {{ $nivelAfin($pct) }}</span>
                </span>
            </div>
            @if(!empty($coloresSubtitulo[$color]))
            <p style="font-size:0.75rem; color:var(--texto-3); margin:0.2rem 0 0.4rem 1.35rem;">{{ $coloresSubtitulo[$color] }}</p>
            @endif
            <span style="display:block; height:10px; border-radius:var(--radio-pill); background:var(--gris-bg-2); overflow:hidden; margin-left:1.35rem;">
                <span style="display:block; height:100%; width:{{ $pct }}%; background:{{ $hex }}; border-radius:var(--radio-pill);"></span>
            </span>
        </div>
        @endforeach
    </div>
    @endif
    {{-- Índice Global de Compatibilidad por área --}}
    @if(!empty($tally))
    @php $indiceAreas = \App\Services\MapaTalentoService::indicePorArea($tally); @endphp
    <div style="margin:0 0 1rem;">
        <p style="font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:var(--texto-3); margin:0 0 0.5rem;">Índice Global de Compatibilidad por área</p>
        @foreach($indiceAreas as $area => $pct)
        <div style="display:grid; grid-template-columns:190px 1fr auto; align-items:center; gap:0.6rem; margin-bottom:0.4rem;">
            <span style="font-size:0.82rem; color:var(--texto-2);">{{ $area }}</span>
            <span style="height:9px; border-radius:var(--radio-pill); background:var(--gris-bg-2); overflow:hidden;">
                <span style="display:block; height:100%; width:{{ $pct }}%; background:{{ $pct >= 65 ? 'var(--verde)' : ($pct >= 50 ? 'var(--amarillo-dark)' : 'var(--texto-3)') }}; border-radius:var(--radio-pill);"></span>
            </span>
            <span style="font-size:0.8rem; font-weight:700; text-align:right; font-variant-numeric:tabular-nums;">{{ $pct }}%</span>
        </div>
        @endforeach
    </div>
    @endif

    <div style="font-size:0.9rem; line-height:1.65; color:var(--texto); white-space:pre-line; background:var(--gris-superficie); border:1px solid var(--borde); border-radius:var(--radio-sm); padding:1rem;">{{ $reporte->perfil_general }}</div>
</div>
@endif

{{-- Movilidad interna — Empleado activo --}}
@if($evaluado->inviteLink?->es_interno)
<div class="card mt-2" style="border-top:4px solid var(--azul);">
    <p class="section-title" style="margin-bottom:0.5rem;">👔 Movilidad interna — Empleado activo</p>
    <form method="POST" action="{{ route('admin.reportes.desempeno', $reporte) }}"
        style="display:flex; gap:0.6rem; align-items:flex-end; flex-wrap:wrap; margin-bottom:1rem;"
        onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Guardando…';">
        @csrf
        <div class="form-group" style="margin:0;">
            <label class="form-label">Desempeño actual (KPI %)</label>
            <input type="number" name="desempeno_kpi" min="0" max="100" value="{{ $evaluado->desempeno_kpi }}" class="form-input" style="max-width:150px;" placeholder="0 a 100" required>
        </div>
        <button type="submit" class="btn-secondary" style="margin-bottom:0;">Guardar y regenerar</button>
    </form>
    @if(!is_null($reporte->compatibilidad_interna))
        @php $ci = (int) $reporte->compatibilidad_interna; $ciColor = $ci >= 75 ? 'var(--verde)' : ($ci >= 50 ? 'var(--amarillo-dark)' : 'var(--rojo)'); @endphp
        <div style="margin-bottom:0.75rem;">
            <strong style="color:{{ $ciColor }}; font-size:1.6rem;">{{ $ci }}</strong><span style="color:var(--texto-3);">/100 compatibilidad interna</span>
            <span style="font-size:0.78rem; color:var(--texto-3);"> · Desempeño × 0.5 + Afinidad × 0.5</span>
        </div>
    @endif
    @if($reporte->movilidad_interna)
        <div style="font-size:0.9rem; line-height:1.65; white-space:pre-line; background:var(--gris-superficie); border:1px solid var(--borde); border-radius:var(--radio-sm); padding:1rem;">{{ $reporte->movilidad_interna }}</div>
    @else
        <p style="font-size:0.85rem; color:var(--texto-3); margin:0;">Ingresa el desempeño (KPI) y guarda para generar el análisis de movilidad interna. (Requiere que el proceso use la <strong>Prueba General</strong> para tener afinidad por competencias.)</p>
    @endif
</div>
@endif

@if ($reporte->estado === 'completed')
<div class="des-enlace {{ $reporte->sesion?->evaluado?->ruta === 'B' ? 'es-ruta-b' : '' }}">
    <span>{{ $reporte->sesion?->evaluado?->ruta === 'B' ? 'Colaborador actual (Ruta B):' : '¿Es para el desarrollo de la persona?' }}</span>
    <a href="{{ route('admin.reportes.desarrollo', $reporte) }}">Ver informe de desarrollo para compartir (PDF) →</a>
</div>
@endif

{{-- Mensaje fijo (Administración, 25-nov): va en pantalla y en el PDF, en todos los informes. --}}
<div class="alert alert-info mb-2" role="note" id="aviso-insumo">
    <strong>El resultado es un insumo, no una decisión.</strong>
    Este informe ordena evidencia para la entrevista y la conversación con la persona; la decisión
    de contratar, ubicar o desarrollar la toma el Club con toda la información, no la plataforma.
</div>

{{-- Prueba práctica y portafolio (cargos que los piden, p. ej. diseño). --}}
@php $evPP = $reporte->sesion?->evaluado; @endphp
@if ($evPP && ($evPP->prueba_practica || $evPP->portafolio_url))
<div class="alert alert-info mb-2">
    @if ($evPP->prueba_practica)
        <strong>Prueba práctica:</strong>
        {{ ['aprobada' => 'aprobada', 'con_ajustes' => 'aprobada con ajustes', 'no_aprobada' => 'no aprobada'][$evPP->prueba_practica['resultado']] ?? '' }}{{ isset($evPP->prueba_practica['puntaje']) ? ' · ' . $evPP->prueba_practica['puntaje'] . '/100' : '' }}.
    @elseif ($evPP->inviteLink?->tiene_prueba_practica)
        <strong>Prueba práctica:</strong> sin resultado todavía.
    @endif
    @if ($evPP->portafolio_url)
        <a href="{{ $evPP->portafolio_url }}" target="_blank" rel="noopener noreferrer" style="text-decoration:underline;">Ver portafolio ↗</a>
    @endif
    <a href="{{ route('admin.evaluados.show', $evPP) }}#prueba-practica" style="text-decoration:underline;">Registrar o ver detalle</a>
</div>
@endif

{{-- Antecedentes (Policía, Procuraduría, Contraloría, REDAM, Ley 1918) --}}
@include('admin.reportes._antecedentes')

{{-- Compatibilidad con el cargo --}}
@if(!is_null($reporte->compatibilidad) && ! $esNivel)
@php
    $comp = (int) $reporte->compatibilidad;
    $compColor = $comp >= 75 ? 'var(--verde)' : ($comp >= 50 ? 'var(--amarillo-dark)' : 'var(--rojo)');
@endphp
<div class="card mb-2" style="border-left:4px solid {{ $compColor }};">
    <div style="display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap;">
        <div>
            <div style="font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:0.06em; color:var(--texto-3);">Compatibilidad con el cargo</div>
            <div style="display:flex; align-items:baseline; gap:0.3rem;">
                <span style="font-size:2.4rem; font-weight:700; letter-spacing:-0.03em; color:{{ $compColor }};">{{ $comp }}</span>
                <span style="font-size:1rem; color:var(--texto-3); font-weight:600;">/100</span>
            </div>
        </div>
        <div style="flex:1; min-width:180px;">
            <div class="progress-bar" style="margin-bottom:0.5rem;">
                <span class="progress-bar-fill {{ $comp < 50 ? 'is-low' : ($comp >= 75 ? 'is-high' : 'is-mid') }}" style="width:{{ $comp }}%;"></span>
            </div>
            <div style="font-size:0.8rem; color:var(--texto-2);">
                Combina aptitud cognitiva vs. el umbral del cargo, experiencia del CV
                @if(!is_null($reporte->puntaje_experiencia)) (<strong>{{ $reporte->puntaje_experiencia }}/100</strong>) @endif
                y el comportamiento situacional.
                @php $pesosUsados = $reporte->extras_ia['compat_pesos'] ?? \App\Support\Compatibilidad::PESOS_DEFECTO; @endphp
                <span style="color:var(--texto-3);">Pesos con que se calculó: conocimiento {{ $pesosUsados['cognitivo'] }} %, experiencia {{ $pesosUsados['experiencia'] }} %, situaciones {{ $pesosUsados['situacional'] }} %.</span>
            </div>
            @if (!empty($reporte->extras_ia['compat_topada']))
            <div style="font-size:0.8rem; color:var(--rojo); font-weight:600; margin-top:.35rem;">
                Topada en {{ $reporte->extras_ia['compat_tope'] ?? 35 }}: {{ $reporte->extras_ia['compat_topada'] }} respuesta(s) de riesgo crítico o falta ética (del banco o marcadas así en el diagnóstico), que en cargos con menores son excluyentes.
                <a href="#ev-situaciones" style="text-decoration:underline;">Ver cuáles</a>
            </div>
            @endif
        </div>
    </div>
</div>
@endif

{{-- Entrenadores: arquetipo, etapa, grupos del Club, entrevista e inducción.
     Áreas de apoyo del Club: alertas, entrevista e inducción. --}}
@php $ambitoInforme = app(\App\Services\PerfilCargoService::class)->ambito($reporte->sesion?->evaluado?->area, $reporte->sesion?->evaluado?->cargo); @endphp
@if ($esNivel)
    @include('admin.reportes._nivel')
@elseif ($ambitoInforme === 'club')
    @include('admin.reportes._club')
@else
    @include('admin.reportes._entrenador')
@endif

{{-- Métricas cuantitativas --}}
<div class="grid-2 mb-2" style="align-items:start;">
    <div class="card">
        <p class="section-title">Resultado Cognitivo</p>
        @php
            $sc = $reporte->score_cognitivo;
            // El umbral es el del cargo (PerfilCargoService), no un 70 fijo: un
            // entrenador de Minibaloncesto pide 50 y uno de Competencia, 65.
            $umbralCog = (int) (app(\App\Services\PerfilCargoService::class)
                ->resolver($reporte->sesion?->evaluado?->area, $reporte->sesion?->evaluado?->cargo)['cognitivo_min'] ?? 70);
            $nivelCog = $sc >= $umbralCog ? 'alto' : ($sc >= $umbralCog - 15 ? 'medio' : 'bajo');
        @endphp
        <div style="display:flex; align-items:center; gap:1.25rem;">
            <div class="score-pill" style="background:{{ $nivelCog === 'alto' ? '#D4EDDA' : ($nivelCog === 'medio' ? '#FEF9C3' : '#FCE8E8') }};
                color:{{ $nivelCog === 'alto' ? '#1A5C2E' : ($nivelCog === 'medio' ? '#78350F' : '#7F1D1D') }};">
                {{ number_format($sc, 0) }}<span style="font-size:1rem; font-weight:400;">/100</span>
            </div>
            <div>
                <div style="font-size:0.88rem; font-weight:700; color:{{ $nivelCog === 'alto' ? 'var(--verde-dark)' : ($nivelCog === 'medio' ? 'var(--amarillo-dark)' : 'var(--rojo)') }};">
                    @if($nivelCog === 'alto') Cumple el umbral del cargo
                    @elseif($nivelCog === 'medio') Por debajo del umbral
                    @else Muy por debajo — alerta
                    @endif
                </div>
                <div style="font-size:0.78rem; color:var(--texto-2); margin-top:0.2rem;">
                    Umbral del cargo: &ge; {{ $umbralCog }} puntos
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <p class="section-title">Perfil DISC</p>
        <div style="margin-bottom:0.75rem;">
            <span style="font-size:1.1rem; font-weight:900; letter-spacing:0.05em;">{{ $reporte->disc_perfil_dominante }}</span>
            <span style="font-size:0.78rem; color:var(--texto-2); margin-left:0.5rem;">Perfil dominante</span>
        </div>
        @php
            // Elección forzada: los cuatro ejes se reparten los bloques. "3/8" se
            // leía como nota baja cuando en realidad es un eje dominante.
            $discTotal = max(1, (int) $reporte->disc_d + (int) $reporte->disc_i + (int) $reporte->disc_s + (int) $reporte->disc_c);
        @endphp
        @foreach(['D' => ['Dominancia','#CC2200'], 'I' => ['Influencia','#D97706'], 'S' => ['Estabilidad','var(--verde-dark)'], 'C' => ['Conciencia','#2563EB']] as $eje => [$nombre, $color])
        @php $val = $reporte->{'disc_' . strtolower($eje)}; $pct = round(($val / $discTotal) * 100); @endphp
        <div class="disc-bar-wrap">
            <div class="disc-bar-label">
                <span>{{ $eje }} &mdash; {{ $nombre }}</span>
                <span>{{ $val }} de {{ $discTotal }}</span>
            </div>
            <div class="disc-bar-track">
                <div class="disc-bar-fill" style="width:{{ $pct }}%; background:{{ $color }};"></div>
            </div>
        </div>
        @endforeach
        <p style="font-size:0.75rem; color:var(--texto-2); margin:0.6rem 0 0;">
            Los cuatro ejes se reparten las {{ $discTotal }} elecciones: lo esperable es
            {{ rtrim(rtrim(number_format($discTotal / 4, 1, ',', ''), '0'), ',') }} por eje. Por encima, el eje es alto.
        </p>
        <p class="disc-advertencia" role="note">
            <strong>El DISC describe un estilo de comportamiento, no una capacidad.</strong>
            Ningún perfil es mejor que otro y por sí solo no sirve para declarar a alguien apto o no apto para un cargo.
        </p>
    </div>
</div>

{{-- Mapa de talento cruzado — 8 colores (Pilar 4) --}}
@if(!empty($reporte->mapa_talento))
@php
    $mapa    = $reporte->mapa_talento;
    $colores = \App\Services\MapaTalentoService::definiciones($mapa);
    $axes    = array_keys($colores);
    $n       = count($axes);
    $cx = 210; $cy = 180; $R = 130;
    // Polígono de datos
    $dataPts = [];
    $axisInfo = [];
    foreach ($axes as $i => $key) {
        $ang = deg2rad($i * (360 / $n) - 90);
        $val = max(0, min(100, (int) ($mapa[$key] ?? 0))) / 100;
        $dataPts[] = round($cx + cos($ang) * $R * $val, 1) . ',' . round($cy + sin($ang) * $R * $val, 1);
        $cosv = cos($ang);
        $anchor = $cosv > 0.3 ? 'start' : ($cosv < -0.3 ? 'end' : 'middle');
        $axisInfo[$key] = [
            'ex' => round($cx + cos($ang) * $R, 1), 'ey' => round($cy + sin($ang) * $R, 1),
            'lx' => round($cx + cos($ang) * ($R + 14), 1), 'ly' => round($cy + sin($ang) * ($R + 14), 1),
            'anchor' => $anchor,
        ];
    }
    $dataPolygon = implode(' ', $dataPts);
    // Anillos de referencia (25/50/75/100)
    $rings = [];
    foreach ([0.25, 0.5, 0.75, 1.0] as $s) {
        $rp = [];
        foreach ($axes as $i => $key) {
            $ang = deg2rad($i * (360 / $n) - 90);
            $rp[] = round($cx + cos($ang) * $R * $s, 1) . ',' . round($cy + sin($ang) * $R * $s, 1);
        }
        $rings[] = implode(' ', $rp);
    }
@endphp
<p class="section-title mt-3">Mapa de talento cruzado</p>
<div class="card">
    <p style="font-size:0.85rem; color:var(--texto-2); margin:0 0 1rem;">Afinidad del candidato en 8 macro-competencias, más allá del cargo al que postuló. Útil para detectar talento que se puede aprovechar en otros roles.</p>
    <div style="display:flex; gap:1.5rem; flex-wrap:wrap; align-items:center;">
        <div style="flex:1 1 340px; min-width:300px;">
            {{-- Margen a los lados: las etiquetas largas ("Ética, datos y protección de menores") se cortaban. --}}
            <svg viewBox="-70 0 560 360" style="width:100%; height:auto;">
                @foreach($rings as $ring)
                    <polygon points="{{ $ring }}" fill="none" stroke="var(--borde)" stroke-width="1"></polygon>
                @endforeach
                @foreach($axisInfo as $info)
                    <line x1="{{ $cx }}" y1="{{ $cy }}" x2="{{ $info['ex'] }}" y2="{{ $info['ey'] }}" stroke="var(--borde)" stroke-width="1"></line>
                @endforeach
                <polygon points="{{ $dataPolygon }}" style="fill:var(--a-16);stroke:var(--pp-red);stroke-width:2"></polygon>
                @foreach($axes as $i => $key)
                    @php $info = $axisInfo[$key]; @endphp
                    <circle cx="{{ explode(',', $dataPts[$i])[0] }}" cy="{{ explode(',', $dataPts[$i])[1] }}" r="3" fill="{{ $colores[$key][1] }}"></circle>
                    @php $lineas = explode("
", wordwrap($colores[$key][0], 20, "
")); @endphp
                    <text x="{{ $info['lx'] }}" y="{{ $info['ly'] }}" text-anchor="{{ $info['anchor'] }}" dominant-baseline="middle" font-size="9.5" font-weight="600" fill="var(--texto-2)">
                        @foreach ($lineas as $j => $linea)<tspan x="{{ $info['lx'] }}" dy="{{ $j === 0 ? (-0.6 * (count($lineas) - 1)) . 'em' : '1.2em' }}">{{ $linea }}</tspan>@endforeach
                    </text>
                @endforeach
            </svg>
        </div>
        <div style="flex:1 1 240px; min-width:220px;">
            @foreach($axes as $key)
            @php $pct = (int) ($mapa[$key] ?? 0); @endphp
            <div style="display:grid; grid-template-columns:14px 1fr 38px; align-items:center; gap:0.6rem; margin-bottom:0.55rem;">
                <span style="width:12px; height:12px; border-radius:3px; background:{{ $colores[$key][1] }};"></span>
                <span style="font-size:0.82rem; color:var(--texto-2);">{{ $colores[$key][0] }}</span>
                <span style="font-size:0.82rem; font-weight:700; text-align:right; font-variant-numeric:tabular-nums;">{{ $pct }}%</span>
            </div>
            @endforeach
        </div>
    </div>
    @if($reporte->interpretacion_mapa)
    <div class="alert alert-info" style="margin:1.25rem 0 0;">
        <strong>Interpretación estratégica:</strong> {{ $reporte->interpretacion_mapa }}
    </div>
    @endif
</div>
@endif

{{-- Perfil requerido del cargo (contra el que evaluó la IA) --}}
@php $perfil = app(\App\Services\PerfilCargoService::class)->resolver($evaluado->area, $evaluado->cargo); @endphp
<div class="card mt-3">
    <p class="section-title" style="margin-bottom:0.6rem;">Perfil requerido del cargo · {{ $perfil['nombre'] }}</p>
    <p style="font-size:0.85rem; color:var(--texto-2); margin:0 0 0.75rem;">{{ $perfil['resumen'] }}</p>
    <div style="display:flex; flex-wrap:wrap; gap:0.4rem; margin-bottom:0.75rem;">
        @foreach($perfil['competencias'] as $comp)
            <span class="badge badge-gris">{{ $comp }}</span>
        @endforeach
    </div>
    <div style="font-size:0.82rem; color:var(--texto-2); line-height:1.6;">
        <div><strong>DISC ideal:</strong> {{ $perfil['disc_ideal'] }}</div>
        <div><strong>Umbral cognitivo:</strong> {{ $perfil['cognitivo_min'] }}/100</div>
    </div>
</div>

{{-- Indicadores IA --}}
@php
$indicadores = [
    'ajuste_competencias'         => 'Ajuste a las competencias del cargo',
    'analisis_cv'                 => 'Experiencia (análisis del CV)',
    'aptitud_cargo'               => 'Aptitud para el cargo',
    'fortalezas'                  => 'Fortalezas identificadas',
    'areas_desarrollo'            => 'Áreas de desarrollo',
    'estilo_trabajo'              => 'Estilo de trabajo',
    'manejo_presion'              => 'Manejo de presión y adversidad',
    'relaciones_interpersonales'  => 'Relaciones interpersonales',
    'liderazgo_y_toma_decisiones' => 'Liderazgo y toma de decisiones',
    'recomendacion_final'         => $esNivel ? 'Por dónde empezar' : 'Recomendación final',
];
if ($esNivel) {
    // «Aptitud para el cargo» y «Experiencia» no aplican a quien está aprendiendo.
    $indicadores['ajuste_competencias'] = 'Competencias del perfil';
    unset($indicadores['analisis_cv'], $indicadores['aptitud_cargo']);
}
@endphp

<p class="section-title mt-3">Análisis por indicador — generado por IA</p>

@foreach($indicadores as $campo => $titulo)
@if($reporte->$campo)
<div class="indicador-card {{ $campo === 'recomendacion_final' ? 'recomendacion' : '' }}">
    <div class="indicador-header">{{ $titulo }}</div>
    <div class="indicador-body" @if($campo === 'ajuste_competencias') style="white-space:pre-line;" @endif>{{ $reporte->$campo }}</div>
</div>
@endif
@endforeach

{{-- Diagnóstico por situación + microlearning (Pilar 3). Si hay respuestas
     situacionales, el diagnóstico se muestra dentro de cada situación en la
     evidencia (abajo) y esta sección sobra. --}}
@php $hayEvidenciaSituacional = $reporte->sesion->situacionalRespuestas()->exists(); @endphp
@if(!empty($reporte->diagnosticos_situacionales) && ! $hayEvidenciaSituacional)
<p class="section-title mt-3">Diagnóstico por situación y ruta de capacitación — IA</p>
@php
    $alertaMeta = [
        'Crítico' => ['badge-rojo', 'var(--rojo)'],
        'Critico' => ['badge-rojo', 'var(--rojo)'],
        'Medio'   => ['badge-amarillo', 'var(--amarillo-dark)'],
        'Bajo'    => ['badge-verde', 'var(--verde)'],
    ];
@endphp
@foreach($reporte->diagnosticos_situacionales as $d)
    @php
        $nivel = $d['nivel_de_alerta'] ?? 'Bajo';
        $meta  = $alertaMeta[$nivel] ?? ['badge-gris', 'var(--texto-3)'];
        $ruta  = $d['ruta_capacitacion_recomendada'] ?? [];
    @endphp
    <div class="card" style="margin-bottom:1rem; border-left:4px solid {{ $meta[1] }};">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; margin-bottom:0.5rem;">
            <span style="font-size:0.72rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:var(--texto-3);">Situación {{ $d['orden'] ?? '?' }}</span>
            <span class="badge {{ $meta[0] }}">Alerta: {{ $nivel }}</span>
        </div>
        <div style="font-size:0.9rem; line-height:1.6; color:var(--texto); margin-bottom:0.75rem;">{{ $d['diagnostico_conductual'] ?? '' }}</div>
        @if(!empty($ruta))
        <div style="background:var(--gris-superficie); border:1px solid var(--borde); border-radius:var(--radio-sm); padding:0.75rem 0.9rem;">
            <div style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em; color:var(--azul-dark); margin-bottom:0.3rem;">
                📚 Microlearning recomendado @if(!empty($ruta['duracion_estimada']))· {{ $ruta['duracion_estimada'] }}@endif
            </div>
            <div style="font-weight:600; font-size:0.9rem;">{{ $ruta['nombre_modulo'] ?? '' }}</div>
            @if(!empty($ruta['objetivo_aprendizaje']))
            <div style="font-size:0.82rem; color:var(--texto-2); margin-top:0.2rem;">{{ $ruta['objetivo_aprendizaje'] }}</div>
            @endif
        </div>
        @endif
    </div>
@endforeach
@endif

{{-- Evidencia: qué respondió y de dónde sale cada número --}}
@include('admin.reportes._evidencia')

@endsection
