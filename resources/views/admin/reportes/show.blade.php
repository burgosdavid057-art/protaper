@extends('layouts.protaper')
@section('title', 'Reporte — ' . $reporte->sesion->evaluado->user->name)
@push('styles')
<style>
    .indicador-card {
        border: 1px solid var(--gris-borde);
        border-radius: 4px;
        margin-bottom: 0.75rem;
        overflow: hidden;
    }
    .indicador-header {
        background: #F8F8F8;
        border-bottom: 1px solid var(--gris-borde);
        padding: 0.6rem 1rem;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #555;
    }
    .indicador-body {
        padding: 0.9rem 1rem;
        font-size: 0.88rem;
        line-height: 1.65;
        color: #222;
    }
    .indicador-card.recomendacion .indicador-header {
        background: var(--negro);
        color: var(--amarillo);
        border-color: var(--negro);
    }
    .score-pill {
        display: inline-block;
        padding: 0.3rem 0.85rem;
        border-radius: 3px;
        font-size: 1.4rem;
        font-weight: 900;
        line-height: 1;
    }
    .disc-bar-wrap { margin-bottom: 0.6rem; }
    .disc-bar-label {
        display: flex;
        justify-content: space-between;
        font-size: 0.78rem;
        margin-bottom: 0.25rem;
        font-weight: 600;
    }
    .disc-bar-track { height: 10px; background: #EBEBEB; border-radius: 2px; overflow: hidden; }
    .disc-bar-fill  { height: 100%; border-radius: 2px; }
</style>
@endpush
@section('content')

@php
    $evaluado = $reporte->sesion->evaluado;
    $user = $evaluado->user;
@endphp

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
    <div>
        <a href="{{ route('admin.reportes') }}" style="font-size:0.8rem; color:#888; text-decoration:none;">Reportes</a>
        <span style="color:#ccc; margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:#444; font-weight:600;">{{ $user->name }}</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Informe Psicométrico</h1>
        <p style="color:var(--gris-texto); font-size:0.85rem; margin-top:0.2rem;">
            {{ $user->name }} &mdash; {{ $evaluado->cargo }} / {{ $evaluado->area }}
            &mdash; CC {{ $evaluado->cedula }}
        </p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <span class="badge {{ $evaluado->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}" style="align-self:flex-start;">
            Ruta {{ $evaluado->ruta === 'A' ? 'A — Selección' : 'B — Desarrollo' }}
        </span>
        @if($reporte->generado_at)
        <span class="badge badge-gris" style="align-self:flex-start;">
            {{ $reporte->generado_at->format('d/m/Y H:i') }}
        </span>
        @endif
    </div>
</div>

{{-- Métricas cuantitativas --}}
<div class="grid-2 mb-2" style="align-items:start;">
    <div class="card">
        <p class="section-title">Resultado Cognitivo</p>
        @php $sc = $reporte->score_cognitivo; @endphp
        <div style="display:flex; align-items:center; gap:1.25rem;">
            <div class="score-pill" style="background:{{ $sc >= 70 ? '#D4EDDA' : ($sc >= 50 ? '#FEF9C3' : '#FCE8E8') }};
                color:{{ $sc >= 70 ? '#1A5C2E' : ($sc >= 50 ? '#78350F' : '#7F1D1D') }};">
                {{ number_format($sc, 0) }}<span style="font-size:1rem; font-weight:400;">/100</span>
            </div>
            <div>
                <div style="font-size:0.88rem; font-weight:700; color:{{ $sc >= 70 ? '#1A7A3C' : ($sc >= 50 ? '#D97706' : '#CC2200') }};">
                    @if($sc >= 70) Nivel alto
                    @elseif($sc >= 50) Nivel medio
                    @else Nivel bajo — alerta
                    @endif
                </div>
                <div style="font-size:0.78rem; color:#888; margin-top:0.2rem;">
                    Umbral recomendado: &ge; 70 puntos
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <p class="section-title">Perfil DISC</p>
        <div style="margin-bottom:0.75rem;">
            <span style="font-size:1.1rem; font-weight:900; letter-spacing:0.05em;">{{ $reporte->disc_perfil_dominante }}</span>
            <span style="font-size:0.78rem; color:#888; margin-left:0.5rem;">Perfil dominante</span>
        </div>
        @foreach(['D' => ['Dominancia','#CC2200'], 'I' => ['Influencia','#D97706'], 'S' => ['Estabilidad','#1A7A3C'], 'C' => ['Conciencia','#2563EB']] as $eje => [$nombre, $color])
        @php $val = $reporte->{'disc_' . strtolower($eje)}; $pct = round(($val / 8) * 100); @endphp
        <div class="disc-bar-wrap">
            <div class="disc-bar-label">
                <span>{{ $eje }} &mdash; {{ $nombre }}</span>
                <span>{{ $val }}/8</span>
            </div>
            <div class="disc-bar-track">
                <div class="disc-bar-fill" style="width:{{ $pct }}%; background:{{ $color }};"></div>
            </div>
        </div>
        @endforeach
    </div>
</div>

{{-- Indicadores IA --}}
@php
$indicadores = [
    'aptitud_cargo'               => 'Aptitud para el cargo',
    'fortalezas'                  => 'Fortalezas identificadas',
    'areas_desarrollo'            => 'Áreas de desarrollo',
    'estilo_trabajo'              => 'Estilo de trabajo',
    'manejo_presion'              => 'Manejo de presión y adversidad',
    'relaciones_interpersonales'  => 'Relaciones interpersonales',
    'liderazgo_y_toma_decisiones' => 'Liderazgo y toma de decisiones',
    'recomendacion_final'         => 'Recomendación final',
];
@endphp

<p class="section-title mt-3">Análisis por indicador — generado por IA</p>

@foreach($indicadores as $campo => $titulo)
@if($reporte->$campo)
<div class="indicador-card {{ $campo === 'recomendacion_final' ? 'recomendacion' : '' }}">
    <div class="indicador-header">{{ $titulo }}</div>
    <div class="indicador-body">{{ $reporte->$campo }}</div>
</div>
@endif
@endforeach

@endsection
