@extends('layouts.protaper')
@section('title', 'Informe Psicométrico')
@section('content')

<div style="max-width:720px; margin:0 auto;">

    <div style="margin-bottom:1.75rem;">
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0 0 0.25rem;">Informe Psicométrico</h1>
        <p style="color:var(--gris-texto); font-size:0.88rem; margin:0;">
            {{ $evaluado->user->name }} &mdash; {{ $evaluado->cargo }} / {{ $evaluado->area }}
        </p>
    </div>

    @if($reporte && $reporte->estado === 'completed')

        {{-- Métricas --}}
        <div class="card" style="margin-bottom:1rem;">
            <p class="section-title">Resultados cuantitativos</p>
            <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:1rem; text-align:center;">
                <div>
                    <div style="font-size:2rem; font-weight:900; line-height:1;">{{ number_format($reporte->score_cognitivo, 0) }}</div>
                    <div style="font-size:0.72rem; color:#777; margin-top:0.2rem; text-transform:uppercase; letter-spacing:0.05em;">Cognitivo</div>
                </div>
                @foreach(['D' => ['#CC2200','Dominancia'], 'I' => ['#D97706','Influencia'], 'S' => ['#1A7A3C','Estabilidad'], 'C' => ['#2563EB','Conciencia']] as $eje => [$color, $nombre])
                <div>
                    <div style="font-size:2rem; font-weight:900; color:{{ $color }}; line-height:1;">{{ $reporte->{'disc_'.strtolower($eje)} }}</div>
                    <div style="font-size:0.72rem; color:#777; margin-top:0.2rem; text-transform:uppercase; letter-spacing:0.05em;">{{ $eje }} &mdash; {{ $nombre }}</div>
                </div>
                @endforeach
            </div>
            @if($reporte->disc_perfil_dominante)
            <div style="text-align:center; margin-top:1rem; padding-top:1rem; border-top:1px solid var(--gris-borde);">
                <span class="badge badge-negro">Perfil dominante: {{ $reporte->disc_perfil_dominante }}</span>
            </div>
            @endif
        </div>

        {{-- Indicadores --}}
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

        @foreach($indicadores as $campo => $titulo)
        @if($reporte->$campo)
        <div class="card" style="margin-bottom:0.75rem; {{ $campo === 'recomendacion_final' ? 'border-left:4px solid var(--negro);' : '' }}">
            <p class="section-title">{{ $titulo }}</p>
            <p style="color:#222; line-height:1.7; margin:0; font-size:0.9rem;">{{ $reporte->$campo }}</p>
        </div>
        @endif
        @endforeach

    @elseif($reporte && $reporte->estado === 'processing')
        <div class="card" style="text-align:center; padding:3rem;">
            <div style="font-size:1rem; font-weight:700; margin-bottom:0.5rem;">Generando informe</div>
            <p style="color:#888; font-size:0.9rem;">La IA está analizando tus resultados. Esta página se actualizará automáticamente.</p>
            <script>setTimeout(() => location.reload(), 5000);</script>
        </div>
    @elseif($reporte && $reporte->estado === 'failed')
        <div class="alert-error">
            <strong>Error al generar el informe.</strong> Hubo un problema al conectar con el servicio de análisis. Contacta a Gestión Humana.
        </div>
    @else
        <div class="card" style="text-align:center; padding:3rem;">
            <p style="color:#888;">Preparando tu reporte…</p>
        </div>
    @endif
</div>
@endsection
