{{-- Resumen de la verificación de antecedentes (el detalle está en la ficha del candidato). --}}
@php
    $evAnt = $reporte->sesion?->evaluado;
    $resAnt = $evAnt ? app(\App\Services\AntecedentesService::class)->resumen($evAnt) : null;
@endphp
@if ($resAnt)
    @php $enlaceAnt = route('admin.evaluados.show', $evAnt) . '#antecedentes'; @endphp
    @if ($resAnt['excluyente'])
        <div class="alert alert-error mb-2">
            <strong>Antecedentes: no contratable en el Club.</strong>
            Registro en inhabilidades por delitos sexuales contra menores (Ley 1918 de 2018). Prevalece sobre cualquier recomendación de este informe.
            <a href="{{ $enlaceAnt }}" style="text-decoration:underline;">Ver el detalle</a>
        </div>
    @elseif (count($resAnt['hallazgos']))
        <div class="alert alert-warning mb-2">
            <strong>Antecedentes con registros:</strong>
            {{ collect($resAnt['hallazgos'])->pluck('nombre')->join(', ', ' y ') }}.
            La decisión es de la Dirección. <a href="{{ $enlaceAnt }}" style="text-decoration:underline;">Ver el detalle</a>
        </div>
    @elseif (count($resAnt['vencidas']))
        <div class="alert alert-warning mb-2">
            <strong>Antecedentes por renovar:</strong> {{ implode(', ', $resAnt['vencidas']) }} (más de {{ config('antecedentes.vigencia_meses', 12) }} meses).
            <a href="{{ $enlaceAnt }}" style="text-decoration:underline;">Repetir la consulta</a>
        </div>
    @elseif (! $resAnt['completo'])
        <div class="alert alert-info mb-2">
            <strong>Antecedentes: {{ $resAnt['verificadas'] }} de {{ $resAnt['total'] }} fuentes verificadas.</strong>
            Antes de contratar consulta Policía, Procuraduría, Contraloría, REDAM e inhabilidades por delitos sexuales.
            <a href="{{ $enlaceAnt }}" style="text-decoration:underline;">Completar la verificación</a>
        </div>
    @else
        <div class="alert alert-success mb-2">
            <strong>Antecedentes verificados:</strong> las {{ $resAnt['total'] }} fuentes sin registros.
            <a href="{{ $enlaceAnt }}" style="text-decoration:underline;">Ver certificados</a>
        </div>
    @endif
@endif
