@extends('layouts.protaper')
@section('title', 'Reporte — ProTaper')
@section('content')
<div style="max-width:700px; margin:0 auto;">
    <!-- Header -->
    <div style="text-align:center; margin-bottom:2rem;">
        <div style="font-size:2rem; font-weight:900; letter-spacing:-1px;">PRO<span style="color:#FFE000;">TAPER</span></div>
        <p style="color:#555; margin:.25rem 0 0;">Informe Psicométrico — {{ $evaluado->user->name }}</p>
        <div class="pt-badge pt-badge-yellow" style="margin-top:.5rem;">{{ $evaluado->cargo }} · {{ $evaluado->area }}</div>
    </div>

    @if($reporte && $reporte->estado === 'completed')
        <!-- Score Cognitivo -->
        <div class="pt-card" style="margin-bottom:1rem;">
            <h2 style="font-size:1rem; font-weight:700; color:#888; text-transform:uppercase; letter-spacing:.05em; margin-bottom:1rem;">Resultados Cuantitativos</h2>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr 1fr; gap:1rem; text-align:center;">
                <div>
                    <div style="font-size:2rem; font-weight:900;">{{ number_format($reporte->score_cognitivo, 0) }}</div>
                    <div style="font-size:.75rem; color:#666;">Score Cognitivo</div>
                </div>
                <div>
                    <div style="font-size:2rem; font-weight:900; color:#e74c3c;">{{ $reporte->disc_d }}</div>
                    <div style="font-size:.75rem; color:#666;">D — Dominancia</div>
                </div>
                <div>
                    <div style="font-size:2rem; font-weight:900; color:#f39c12;">{{ $reporte->disc_i }}</div>
                    <div style="font-size:.75rem; color:#666;">I — Influencia</div>
                </div>
                <div>
                    <div style="font-size:2rem; font-weight:900; color:#27ae60;">{{ $reporte->disc_s }}</div>
                    <div style="font-size:.75rem; color:#666;">S — Estabilidad</div>
                </div>
                <div>
                    <div style="font-size:2rem; font-weight:900; color:#2980b9;">{{ $reporte->disc_c }}</div>
                    <div style="font-size:.75rem; color:#666;">C — Conciencia</div>
                </div>
            </div>
            @if($reporte->disc_perfil_dominante)
            <div style="text-align:center; margin-top:1rem;">
                <div class="pt-badge pt-badge-black">Perfil DISC dominante: {{ $reporte->disc_perfil_dominante }}</div>
            </div>
            @endif
        </div>

        <!-- Indicadores IA -->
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
        <div class="pt-card" style="margin-bottom:1rem;">
            <h3 style="font-size:1rem; font-weight:800; color:var(--pt-black); margin-bottom:.5rem; display:flex; align-items:center; gap:.5rem;">
                @if($campo === 'recomendacion_final')
                    <span style="background:#FFE000; padding:.15rem .5rem; border-radius:4px;">★</span>
                @endif
                {{ $titulo }}
            </h3>
            <p style="color:#333; line-height:1.7; margin:0;">{{ $reporte->$campo }}</p>
        </div>
        @endif
        @endforeach

    @elseif($reporte && $reporte->estado === 'processing')
        <div class="pt-card" style="text-align:center; padding:3rem;">
            <div style="font-size:2rem; margin-bottom:1rem;">⏳</div>
            <p style="font-weight:700;">Tu informe se está generando…</p>
            <p style="color:#888; font-size:.9rem;">La IA está analizando tus resultados. Recarga en unos segundos.</p>
            <script>setTimeout(() => location.reload(), 5000);</script>
        </div>
    @elseif($reporte && $reporte->estado === 'failed')
        <div class="pt-card" style="text-align:center; padding:3rem; border-left:4px solid #dc2626;">
            <p style="font-weight:700; color:#dc2626;">Error al generar el informe</p>
            <p style="color:#888; font-size:.9rem;">Hubo un problema al conectar con la IA. Contacta a Gestión Humana.</p>
        </div>
    @else
        <div class="pt-card" style="text-align:center; padding:3rem;">
            <p style="color:#888;">Preparando tu reporte…</p>
        </div>
    @endif
</div>
@endsection
