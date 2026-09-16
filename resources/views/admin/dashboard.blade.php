@extends('layouts.protaper')
@section('title', 'Panel — Promesas · Evaluación de Talento')
@push('styles')
<style>
    .dash-head{ display:flex; justify-content:space-between; align-items:flex-end; gap:1rem; margin-bottom:1.75rem; flex-wrap:wrap; }
    .dash-kicker{ font-size:0.72rem; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:var(--texto-3); margin:0 0 0.25rem; }

    /* KPI con icono y micro-dato */
    .kpi{ position:relative; overflow:hidden; }
    .kpi .kpi-top{ display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.55rem; }
    .kpi .kpi-ico{ width:34px; height:34px; border-radius:8px; display:flex; align-items:center; justify-content:center; flex:0 0 auto; }
    .kpi .kpi-ico svg{ width:18px; height:18px; }
    .kpi .kpi-foot{ font-size:0.78rem; color:var(--texto-2); margin-top:0.45rem; }
    .kpi .kpi-foot strong{ color:var(--texto); font-weight:700; }

    /* Estado IA: barra segmentada */
    .ia-bar{ display:flex; height:10px; border-radius:var(--radio-pill); overflow:hidden; background:var(--gris-bg-2); margin:0.4rem 0 1rem; }
    .ia-bar span{ display:block; height:100%; }
    .ia-legend{ display:flex; flex-direction:column; gap:0.55rem; }
    .ia-legend-row{ display:flex; align-items:center; gap:0.6rem; font-size:0.88rem; }
    .ia-dot{ width:10px; height:10px; border-radius:50%; flex:0 0 auto; }
    .ia-legend-row .lbl{ color:var(--texto-2); }
    .ia-legend-row .val{ margin-left:auto; font-weight:700; color:var(--texto); font-variant-numeric:tabular-nums; }

    /* DISC distribución */
    .disc-row{ display:grid; grid-template-columns:130px 1fr 38px; align-items:center; gap:0.6rem; margin-bottom:0.7rem; }
    .disc-row:last-child{ margin-bottom:0; }
    .disc-row .disc-lbl{ font-size:0.85rem; font-weight:600; color:var(--texto); }
    .disc-track{ height:9px; border-radius:var(--radio-pill); background:var(--gris-bg-2); overflow:hidden; }
    .disc-track span{ display:block; height:100%; border-radius:var(--radio-pill); }
    .disc-row .disc-val{ text-align:right; font-size:0.82rem; font-weight:700; color:var(--texto-2); font-variant-numeric:tabular-nums; }

    .gauge{ display:flex; align-items:baseline; gap:0.4rem; }
    .gauge .g-val{ font-size:2.4rem; font-weight:700; letter-spacing:-0.03em; line-height:1; color:var(--texto); }
    .gauge .g-unit{ font-size:1rem; font-weight:600; color:var(--texto-3); }

    .empty-mini{ font-size:0.85rem; color:var(--texto-3); padding:0.6rem 0; }
    .rep-name{ font-weight:600; color:var(--texto); }
    .rep-sub{ font-size:0.78rem; color:var(--texto-3); }
</style>
@endpush
@section('content')

<div class="dash-head">
    <div>
        <p class="dash-kicker">Panel de administración</p>
        <h1 class="page-title" style="margin:0;">Panel general</h1>
        <p class="page-subtitle" style="margin:0.35rem 0 0;">Resumen de evaluaciones y análisis con inteligencia artificial.</p>
    </div>
    <a href="{{ route('admin.invites.create') }}" class="btn-primary">+ Nuevo proceso</a>
</div>

{{-- ── KPIs principales ─────────────────────────────────────────────── --}}
<div class="grid-4 mb-3">
    <div class="stat-card kpi">
        <div class="kpi-top">
            <span class="stat-label" style="margin:0;">Evaluados</span>
            <span class="kpi-ico" style="background:var(--ambar-bg); color:var(--ambar-dark);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
        <span class="stat-value">{{ $totalEvaluados }}</span>
        <div class="kpi-foot">Registros en todos los procesos</div>
    </div>

    <div class="stat-card kpi">
        <div class="kpi-top">
            <span class="stat-label" style="margin:0;">Completadas</span>
            <span class="kpi-ico" style="background:var(--verde-bg); color:var(--verde-dark);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </span>
        </div>
        <span class="stat-value">{{ $totalCompletadas }}</span>
        <div class="kpi-foot"><strong>{{ $tasaFinalizacion }}%</strong> de finalización</div>
    </div>

    <div class="stat-card kpi">
        <div class="kpi-top">
            <span class="stat-label" style="margin:0;">Informes IA</span>
            <span class="kpi-ico" style="background:var(--azul-bg); color:var(--azul-dark);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v1a3 3 0 0 0 0 6 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0 0-6V5a3 3 0 0 0-3-3z"/><path d="M9 13v4a3 3 0 0 0 6 0v-4"/></svg>
            </span>
        </div>
        <span class="stat-value">{{ $repCompleted }}</span>
        <div class="kpi-foot">@if($repEnCola > 0)<strong>{{ $repEnCola }}</strong> en cola@else Todos al día @endif</div>
    </div>

    <div class="stat-card kpi">
        <div class="kpi-top">
            <span class="stat-label" style="margin:0;">Procesos</span>
            <span class="kpi-ico" style="background:var(--gris-superficie); color:var(--texto-2);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </span>
        </div>
        <span class="stat-value">{{ $invitesActivos }}<span style="font-size:1rem; color:var(--texto-3); font-weight:600;">/{{ $totalInvites }}</span></span>
        <div class="kpi-foot">Links activos / totales</div>
    </div>
</div>

{{-- ── Análisis con IA ──────────────────────────────────────────────── --}}
<p class="section-title">Análisis con inteligencia artificial</p>
<div class="grid-3 mb-3">

    {{-- Estado de generación --}}
    <div class="card" style="margin:0;">
        <p class="dash-kicker">Generación de informes</p>
        @if($repTotal > 0)
            <div class="ia-bar">
                @if($repCompleted)  <span style="width:{{ $repCompleted / $repTotal * 100 }}%; background:var(--verde);"></span>   @endif
                @if($repProcessing) <span style="width:{{ $repProcessing / $repTotal * 100 }}%; background:var(--azul);"></span>    @endif
                @if($repPending)    <span style="width:{{ $repPending / $repTotal * 100 }}%; background:var(--amarillo-dark);"></span> @endif
                @if($repFailed)     <span style="width:{{ $repFailed / $repTotal * 100 }}%; background:var(--rojo);"></span>      @endif
            </div>
            <div class="ia-legend">
                <div class="ia-legend-row"><span class="ia-dot" style="background:var(--verde);"></span><span class="lbl">Listos</span><span class="val">{{ $repCompleted }}</span></div>
                <div class="ia-legend-row"><span class="ia-dot" style="background:var(--azul);"></span><span class="lbl">Generando</span><span class="val">{{ $repProcessing }}</span></div>
                <div class="ia-legend-row"><span class="ia-dot" style="background:var(--amarillo-dark);"></span><span class="lbl">En cola</span><span class="val">{{ $repPending }}</span></div>
                <div class="ia-legend-row"><span class="ia-dot" style="background:var(--rojo);"></span><span class="lbl">Con error</span><span class="val">{{ $repFailed }}</span></div>
            </div>
            @if($repFailed > 0)
                <p class="kpi-foot" style="margin-top:0.9rem;">Los informes con error se regeneran automáticamente al abrirlos.</p>
            @endif
        @else
            <p class="empty-mini">Aún no se han generado informes con IA.</p>
        @endif
    </div>

    {{-- Promedio cognitivo --}}
    <div class="card" style="margin:0;">
        <p class="dash-kicker">Promedio cognitivo</p>
        <div class="gauge" style="margin:0.6rem 0 0.5rem;">
            <span class="g-val">{{ $repCompleted > 0 ? $promedioCognitivo : '—' }}</span>
            @if($repCompleted > 0)<span class="g-unit">/ 100</span>@endif
        </div>
        @if($repCompleted > 0)
            <div class="progress-bar" style="margin-bottom:0.6rem;">
                <span class="progress-bar-fill {{ $promedioCognitivo < 50 ? 'is-low' : ($promedioCognitivo >= 75 ? 'is-high' : 'is-mid') }}" style="width:{{ min(100, $promedioCognitivo) }}%;"></span>
            </div>
            <p class="kpi-foot">Media de aciertos en la prueba cognitiva sobre <strong>{{ $repCompleted }}</strong> informe(s).</p>
        @else
            <p class="empty-mini">Sin datos suficientes todavía.</p>
        @endif
    </div>

    {{-- Distribución DISC --}}
    <div class="card" style="margin:0;">
        <p class="dash-kicker">Perfiles DISC dominantes</p>
        @php
            $discMeta = [
                'D' => ['Dominante (D)',   'var(--rojo)'],
                'I' => ['Influyente (I)',  'var(--amarillo-dark)'],
                'S' => ['Estable (S)',     'var(--verde)'],
                'C' => ['Concienzudo (C)', 'var(--azul)'],
            ];
        @endphp
        @if($discTotal > 0)
            <div style="margin-top:0.6rem;">
                @foreach($discMeta as $k => $meta)
                    @php $n = (int) ($discDist[$k] ?? 0); $pct = $discTotal > 0 ? round($n / $discTotal * 100) : 0; @endphp
                    <div class="disc-row">
                        <span class="disc-lbl">{{ $meta[0] }}</span>
                        <span class="disc-track"><span style="width:{{ $pct }}%; background:{{ $meta[1] }};"></span></span>
                        <span class="disc-val">{{ $n }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="empty-mini">Sin perfiles DISC calculados todavía.</p>
        @endif
    </div>
</div>

{{-- ── Últimos informes ─────────────────────────────────────────────── --}}
<div class="card mb-3" style="padding:0; overflow:hidden;">
    <div style="display:flex; align-items:center; justify-content:space-between; padding:1rem 1.3rem; border-bottom:1px solid var(--borde);">
        <p class="dash-kicker" style="margin:0;">Últimos informes</p>
        <a href="{{ route('admin.reportes') }}" style="font-size:0.82rem; font-weight:600; color:var(--azul-dark);">Ver todos →</a>
    </div>
    @if($ultimosReportes->isEmpty())
        <p style="text-align:center; color:var(--texto-3); padding:2rem;">Aún no hay informes generados.</p>
    @else
        <table class="tabla">
            <thead>
                <tr>
                    <th>Candidato</th>
                    <th style="text-align:center;">Cognitivo</th>
                    <th style="text-align:center;">DISC</th>
                    <th style="text-align:center;">Estado IA</th>
                    <th style="text-align:right;">Acción</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ultimosReportes as $r)
                    @php
                        $u = $r->sesion?->evaluado?->user;
                        $ev = $r->sesion?->evaluado;
                        $estadoBadge = match($r->estado) {
                            'completed'  => ['badge-verde', 'Listo'],
                            'processing' => ['badge-azul', 'Generando'],
                            'pending'    => ['badge-gris', 'En cola'],
                            'failed'     => ['badge-rojo', 'Con error'],
                            default      => ['badge-gris', $r->estado],
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="rep-name">{{ $u->name ?? 'Candidato' }}</div>
                            <div class="rep-sub">{{ $ev->cargo ?? '—' }}@if($ev && $ev->area) · {{ $ev->area }}@endif</div>
                        </td>
                        <td style="text-align:center;">
                            @if(!is_null($r->score_cognitivo))
                                <span style="font-weight:700;">{{ rtrim(rtrim(number_format($r->score_cognitivo, 1), '0'), '.') }}</span><span style="color:var(--texto-3);">/100</span>
                            @else <span style="color:var(--texto-3);">—</span> @endif
                        </td>
                        <td style="text-align:center;">
                            @if($r->disc_perfil_dominante)
                                <span class="badge badge-gris">{{ $r->disc_perfil_dominante }}</span>
                            @else <span style="color:var(--texto-3);">—</span> @endif
                        </td>
                        <td style="text-align:center;"><span class="badge {{ $estadoBadge[0] }}">{{ $estadoBadge[1] }}</span></td>
                        <td style="text-align:right;">
                            <a href="{{ route('admin.reportes.show', $r) }}" class="badge badge-negro" style="text-decoration:none;">Ver informe</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- ── Accesos rápidos ──────────────────────────────────────────────── --}}
<p class="section-title">Accesos rápidos</p>
<div class="grid-4">
    <a href="{{ route('admin.invites') }}" class="card" style="margin:0; border-left:4px solid var(--amarillo);">
        <p class="dash-kicker">Procesos</p>
        <p style="font-size:1rem; font-weight:700; margin:0;">Procesos de evaluación</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin-top:0.35rem;">Crear y gestionar procesos por cargo, área, ruta y formularios.</p>
    </a>
    <a href="{{ route('admin.cuestionarios') }}" class="card" style="margin:0; border-left:4px solid var(--azul);">
        <p class="dash-kicker">Formularios</p>
        <p style="font-size:1rem; font-weight:700; margin:0;">Cuestionarios</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin-top:0.35rem;">Crear y editar las preguntas de cada fase y reutilizarlas en procesos.</p>
    </a>
    <a href="{{ route('admin.evaluados') }}" class="card" style="margin:0; border-left:4px solid var(--texto-3);">
        <p class="dash-kicker">Gestión</p>
        <p style="font-size:1rem; font-weight:700; margin:0;">Lista de evaluados</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin-top:0.35rem;">Ver estado, documentos y progreso de cada participante.</p>
    </a>
    <a href="{{ route('admin.reportes') }}" class="card" style="margin:0; border-left:4px solid var(--verde);">
        <p class="dash-kicker">Resultados</p>
        <p style="font-size:1rem; font-weight:700; margin:0;">Reportes psicométricos</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin-top:0.35rem;">Informes completos con análisis de IA por evaluado.</p>
    </a>
    <a href="{{ route('admin.compatibilidad') }}" class="card" style="margin:0; border-left:4px solid var(--rojo);">
        <p class="dash-kicker">Ranking</p>
        <p style="font-size:1rem; font-weight:700; margin:0;">Compatibilidad por cargo</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin-top:0.35rem;">Mejores candidatos por proceso, considerando puntaje y experiencia del CV.</p>
    </a>
</div>

@endsection
