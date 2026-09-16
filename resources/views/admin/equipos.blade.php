@extends('layouts.protaper')
@section('title', 'Equipos — Promesas · Evaluación de Talento')
@push('styles')
<style>
    .eq-kpis{ display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; margin-bottom:1.25rem; }
    .eq-filtros{ display:flex; flex-wrap:wrap; gap:.45rem; margin:0 0 1.25rem; }
    .eq-filtros a{ display:inline-flex; align-items:center; min-height:34px; padding:0 .8rem; border-radius:var(--pp-r);
        border:1px solid var(--borde-fuerte); background:var(--pt-superficie); font-size:.84rem; font-weight:600; color:var(--texto); }
    .eq-filtros a.on{ background:var(--pp-red-solido); border-color:var(--pp-red-solido); color:#fff; }

    .eq-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(310px,1fr)); gap:1rem; margin-bottom:1.75rem; }
    .grupo{ background:var(--pt-superficie); border:1px solid var(--borde); border-radius:var(--radio); padding:1.05rem 1.1rem;
        display:flex; flex-direction:column; gap:.65rem; }
    .grupo .top{ display:flex; justify-content:space-between; gap:.6rem; align-items:flex-start; }
    .grupo h3{ font-family:var(--f-dis); font-size:1rem; font-weight:800; margin:0; line-height:1.25; }
    .grupo .cod{ font-size:.7rem; font-weight:800; letter-spacing:.06em; color:var(--texto-2); }
    .grupo .meta{ font-size:.8rem; color:var(--texto-2); line-height:1.5; }
    .grupo .cupo{ height:6px; border-radius:999px; background:var(--gris-bg-2); overflow:hidden; }
    .grupo .cupo i{ display:block; height:100%; background:var(--verde); }
    .grupo .cupo i.lleno{ background:var(--pp-warn); }

    .necesidad{ flex:0 0 auto; text-align:center; min-width:62px; padding:.35rem .4rem; border-radius:var(--pp-r); border:1px solid var(--borde); }
    .necesidad b{ display:block; font-family:var(--f-dis); font-size:1.25rem; font-weight:800; line-height:1; font-variant-numeric:tabular-nums; }
    .necesidad small{ font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--texto-2); }
    .necesidad.alta{ border-color:var(--pp-red); background:var(--a-10); }
    .necesidad.alta b{ color:var(--pp-red-txt); }
    .motivos{ margin:0; padding-left:1rem; font-size:.78rem; color:var(--texto-2); }

    .propuestos{ border-top:1px dashed var(--borde); padding-top:.6rem; }
    .propuestos p{ margin:0 0 .35rem; font-size:.72rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--texto-2); }
    .cand{ display:flex; align-items:center; gap:.55rem; padding:.35rem .45rem; margin:0 -.45rem; border-radius:var(--pp-r); }
    .cand:hover{ background:var(--row-hover); }
    .cand .n{ flex:1; min-width:0; font-size:.86rem; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .cand .n small{ display:block; font-weight:500; color:var(--texto-2); font-size:.74rem; }
    .cand .pct{ font-family:var(--f-dis); font-weight:800; font-variant-numeric:tabular-nums; }
    .vacio{ font-size:.8rem; color:var(--texto-2); }

    @media (max-width:760px){ .eq-kpis{ grid-template-columns:repeat(2,minmax(0,1fr)); } }
</style>
@endpush
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap;">
    <div>
        <p class="section-title" style="border:0; padding:0; margin-bottom:.4rem;">Asignación de entrenadores</p>
        <h1 class="page-title">Grupos del Club</h1>
        <p class="page-subtitle">Qué tanto necesita entrenador cada grupo y qué candidatos le propone la IA.</p>
    </div>
    <form method="POST" action="{{ route('admin.equipos.refrescar') }}">
        @csrf
        <button type="submit" class="btn-secondary">↻ Actualizar grupos</button>
    </form>
</div>

@if ($fuente === 'respaldo')
    <div class="alert alert-warning">La API del club no respondió: se muestra la copia guardada de los grupos (16-sep-2026).</div>
@endif

<div class="eq-kpis">
    <div class="stat-card"><span class="stat-value">{{ $resumen['grupos'] }}</span><span class="stat-label">Grupos activos</span></div>
    <div class="stat-card"><span class="stat-value">{{ $resumen['necesitan'] }}</span><span class="stat-label">Necesitan entrenador</span></div>
    <div class="stat-card"><span class="stat-value">{{ $resumen['deportistas'] }}</span><span class="stat-label">Deportistas inscritos</span></div>
    <div class="stat-card"><span class="stat-value">{{ $resumen['con_propuesta'] }}</span><span class="stat-label">Grupos con candidato</span></div>
</div>

<nav class="eq-filtros" aria-label="Filtrar por etapa">
    <a href="{{ route('admin.equipos') }}" class="{{ $etapa ? '' : 'on' }}">Todas</a>
    @foreach (\App\Services\EquiposClubService::ETAPAS as $e)
        <a href="{{ route('admin.equipos', ['etapa' => $e]) }}" class="{{ $etapa === $e ? 'on' : '' }}">{{ $e }}</a>
    @endforeach
</nav>

@foreach ($porEtapa as $nombreEtapa => $grupos)
<p class="section-title">{{ $nombreEtapa }} · {{ $grupos->count() }} {{ $grupos->count() === 1 ? 'grupo' : 'grupos' }}</p>
<div class="eq-grid">
    @foreach ($grupos as $g)
    @php $cands = $propuestas[$g['codigo']] ?? []; @endphp
    <article class="grupo">
        <div class="top">
            <div style="min-width:0;">
                <span class="cod">{{ $g['codigo'] }}</span>
                <h3>{{ $g['nombre'] }}</h3>
            </div>
            <div class="necesidad {{ $g['necesidad'] >= 40 ? 'alta' : '' }}" title="Qué tanto necesita un entrenador (0-100)">
                <b>{{ $g['necesidad'] }}</b><small>Necesidad</small>
            </div>
        </div>
        <div class="meta">
            {{ $g['rama'] }} · {{ $g['edades'] }} · nacidos {{ $g['anios'] }}<br>
            {{ $g['sede'] }} {{ $g['cancha'] }} · {{ $g['horario'] }}<br>
            Entrenador: {{ $g['coach_nombre'] ?? ($g['coach_id'] ? 'asignado' : 'sin asignar') }}
            @if ($g['carga_coach'] > 1) ({{ $g['carga_coach'] }} grupos) @endif
            · {{ $g['tiene_asistente'] ? 'con asistente' : 'sin asistente' }}
        </div>
        <div>
            <div style="display:flex; justify-content:space-between; font-size:.74rem; color:var(--texto-2); margin-bottom:.25rem;">
                <span>Inscritos</span><span>{{ $g['matriculados'] }} / {{ $g['cupo'] }}</span>
            </div>
            <div class="cupo"><i class="{{ $g['ocupacion'] >= 80 ? 'lleno' : '' }}" style="width:{{ min(100, $g['ocupacion']) }}%;"></i></div>
        </div>
        @if (!empty($g['necesidad_motivos']))
            <ul class="motivos">@foreach ($g['necesidad_motivos'] as $m)<li>{{ $m }}</li>@endforeach</ul>
        @endif
        <div class="propuestos">
            <p>Candidatos propuestos</p>
            @forelse (array_slice($cands, 0, 4) as $c)
                <a class="cand" href="{{ route('admin.reportes.show', $c['reporte']) }}">
                    <span class="n">{{ $c['nombre'] }}<small>{{ $c['rol'] }} · opción {{ $c['opcion'] }}</small></span>
                    @if ($c['bloqueado'])
                        <span class="badge badge-rojo">No asignar</span>
                    @else
                        <span class="pct">{{ $c['encaje'] }}</span>
                    @endif
                </a>
            @empty
                <span class="vacio">Todavía nadie. Envía un enlace de convocatoria desde <a href="{{ route('admin.invites') }}" style="text-decoration:underline;">Procesos</a>.</span>
            @endforelse
        </div>
    </article>
    @endforeach
</div>
@endforeach

@endsection
