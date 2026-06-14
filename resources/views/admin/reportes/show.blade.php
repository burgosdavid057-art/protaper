@extends('layouts.protaper')
@section('title', 'Reporte — Admin')
@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
    <div>
        <a href="{{ route('admin.reportes') }}" style="color:#888; text-decoration:none; font-size:.9rem;">← Reportes</a>
        <h1 style="font-size:1.4rem; font-weight:900; margin:.25rem 0 0;">
            {{ $reporte->sesion->evaluado->user->name }}
        </h1>
        <p style="color:#666; margin:0;">{{ $reporte->sesion->evaluado->cargo }} · {{ $reporte->sesion->evaluado->area }}
            · <span class="pt-badge {{ $reporte->sesion->evaluado->ruta === 'A' ? 'pt-badge-black' : 'pt-badge-yellow' }}">Ruta {{ $reporte->sesion->evaluado->ruta }}</span>
        </p>
    </div>
</div>

<div class="pt-card" style="margin-bottom:1rem;">
    <h2 style="font-size:.9rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#888; margin-bottom:1rem;">Resultados cuantitativos</h2>
    <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:1rem; text-align:center;">
        <div>
            <div style="font-size:2.2rem; font-weight:900;">{{ number_format($reporte->score_cognitivo, 0) }}<span style="font-size:1rem;">/100</span></div>
            <div style="font-size:.75rem; color:#666;">Cognitivo</div>
        </div>
        @foreach(['D'=>'e74c3c','I'=>'f39c12','S'=>'27ae60','C'=>'2980b9'] as $eje => $color)
        <div>
            <div style="font-size:2.2rem; font-weight:900; color:#{{ $color }};">{{ $reporte->{'disc_'.strtolower($eje)} }}<span style="font-size:1rem;">/8</span></div>
            <div style="font-size:.75rem; color:#666;">{{ $eje }} {{ ['D'=>'Dominancia','I'=>'Influencia','S'=>'Estabilidad','C'=>'Conciencia'][$eje] }}</div>
        </div>
        @endforeach
    </div>
    <div style="text-align:center; margin-top:1rem;">
        <span class="pt-badge pt-badge-black" style="font-size:.9rem;">Perfil DISC: {{ $reporte->disc_perfil_dominante }}</span>
    </div>
</div>

@php
$indicadores = [
    'aptitud_cargo'               => 'Aptitud para el cargo',
    'fortalezas'                  => 'Fortalezas',
    'areas_desarrollo'            => 'Áreas de desarrollo',
    'estilo_trabajo'              => 'Estilo de trabajo',
    'manejo_presion'              => 'Manejo de presión',
    'relaciones_interpersonales'  => 'Relaciones interpersonales',
    'liderazgo_y_toma_decisiones' => 'Liderazgo y toma de decisiones',
    'recomendacion_final'         => 'Recomendación final',
];
@endphp

@foreach($indicadores as $campo => $titulo)
@if($reporte->$campo)
<div class="pt-card" style="margin-bottom:.75rem;">
    <h3 style="font-weight:800; font-size:.95rem; margin-bottom:.5rem;
        @if($campo === 'recomendacion_final') color:#0D0D0D; border-left:4px solid #FFE000; padding-left:.75rem; @endif">
        {{ $titulo }}
    </h3>
    <p style="color:#333; line-height:1.7; margin:0;">{{ $reporte->$campo }}</p>
</div>
@endif
@endforeach
@endsection
