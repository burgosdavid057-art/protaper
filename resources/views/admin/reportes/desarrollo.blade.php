@extends('layouts.protaper')
@section('title', 'Informe de desarrollo — ' . ($evaluado->user->name ?? ''))
@section('content')
{{--
  Ruta B (Administración, 25-nov): el resultado de un colaborador actual,
  redactado como insumo de desarrollo para conversarlo con la persona. Sale del
  mismo informe, pero deja por fuera lo que es de selección: compatibilidad,
  recomendación de contratación, alertas y antecedentes. Se guarda en PDF con
  «Imprimir».
--}}
@php
    $texto = fn ($v) => trim((string) $v) !== '' ? $v : null;
    $plan = collect($reporte->diagnosticos_situacionales ?? [])
        ->map(fn ($d) => $d['ruta_capacitacion_recomendada'] ?? null)
        ->filter(fn ($m) => is_array($m) && ! empty($m['nombre_modulo']))
        ->unique('nombre_modulo')->values();
    $ejes = ['D' => 'Dominancia', 'I' => 'Influencia', 'S' => 'Estabilidad', 'C' => 'Conciencia'];
@endphp

<div class="des-acciones">
    <a href="{{ route('admin.reportes.show', $reporte) }}" class="btn-secondary">← Informe completo</a>
    <button type="button" class="btn-primary" onclick="window.print()">Imprimir / guardar PDF</button>
</div>

<article class="des-hoja">
    <header class="des-cab">
        <p class="des-kicker">Club Promesas · Informe de desarrollo</p>
        <h1>{{ $evaluado->user->name }}</h1>
        <p>{{ $evaluado->cargo }} · {{ $reporte->generado_at?->timezone('America/Bogota')->format('d/m/Y') }}</p>
    </header>

    <div class="des-nota">
        <strong>Este informe es un insumo para tu desarrollo, no una calificación ni una decisión.</strong>
        Resume lo que mostraron tus respuestas para conversarlo con tu líder y acordar qué fortalecer.
        El DISC describe un estilo de trabajo: ningún perfil es mejor que otro.
    </div>

    @if ($t = $texto($reporte->fortalezas))
        <section><h2>Lo que haces bien</h2><p>{{ $t }}</p></section>
    @endif

    @if ($t = $texto($reporte->areas_desarrollo))
        <section><h2>Lo que puedes fortalecer</h2><p>{{ $t }}</p></section>
    @endif

    <section>
        <h2>Tu estilo de trabajo</h2>
        <p class="des-disc">
            Estilo predominante: <strong>{{ $ejes[$reporte->disc_perfil_dominante] ?? $reporte->disc_perfil_dominante }}</strong>
            @foreach ($ejes as $eje => $nombre)
                <span>{{ $nombre }} {{ (int) $reporte->{'disc_' . strtolower($eje)} }}</span>
            @endforeach
        </p>
        @if ($t = $texto($reporte->estilo_trabajo))<p>{{ $t }}</p>@endif
        @if ($t = $texto($reporte->manejo_presion))<p><strong>Bajo presión:</strong> {{ $t }}</p>@endif
        @if ($t = $texto($reporte->relaciones_interpersonales))<p><strong>Con el equipo:</strong> {{ $t }}</p>@endif
        @if ($t = $texto($reporte->liderazgo_y_toma_decisiones))<p><strong>Liderazgo y decisiones:</strong> {{ $t }}</p>@endif
    </section>

    @if ($reporte->score_cognitivo !== null)
        <section>
            <h2>Conocimientos del cargo</h2>
            <p>En la prueba de conocimiento respondiste bien el <strong>{{ (int) round($reporte->score_cognitivo) }} %</strong> de las preguntas.</p>
        </section>
    @endif

    @if ($plan->isNotEmpty())
        <section>
            <h2>Plan de desarrollo sugerido</h2>
            <ol class="des-plan">
                @foreach ($plan as $m)
                    <li>
                        <strong>{{ $m['nombre_modulo'] }}</strong>
                        @if (! empty($m['objetivo_aprendizaje'])) — {{ $m['objetivo_aprendizaje'] }} @endif
                        @if (! empty($m['duracion_estimada'])) <span>({{ $m['duracion_estimada'] }})</span> @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <footer class="des-pie">
        Acordado con: ______________________ &nbsp;&nbsp; Fecha de seguimiento: ______________
    </footer>
</article>

@endsection
