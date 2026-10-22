@extends('layouts.protaper')
@section('title', 'Informe de selección — ' . $convocatoria->agencia)
@php
    use App\Support\EtiquetasHojaVida as E;
    $logo = \App\Support\Portal::imagen('logo_grande');
@endphp
@section('content')
<div class="inf">
    <div class="no-print" style="display:flex; justify-content:space-between; gap:1rem; margin-bottom:1rem;">
        <a href="{{ route('admin.convocatorias.show', $convocatoria) }}" style="font-size:0.85rem; color:var(--texto-2); text-decoration:none;">‹ Volver a la convocatoria</a>
        <button type="button" class="btn-primary" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <div class="inf-cabecera">
        <div>
            <div class="inf-meta" style="text-transform:uppercase; letter-spacing:0.06em; font-weight:700;">Informe de selección de hojas de vida</div>
            <h1>{{ $convocatoria->agencia }}</h1>
            <div class="inf-meta">
                {{ $convocatoria->cargo ? $convocatoria->cargo . ' · ' : '' }}{{ $convocatoria->nombreAmbito() }}{{ $convocatoria->periodo ? ' · Periodo ' . $convocatoria->periodo : '' }}
                · {{ now()->format('d/m/Y') }}
            </div>
        </div>
        @if($logo)<img src="{{ $logo }}" alt="{{ config('portal.institucion') }}">@endif
    </div>

    <p style="font-size:0.88rem; line-height:1.6;">
        Se analizaron <strong>{{ count($terna['ranking']) }}</strong> hojas de vida frente al perfil que pidió la agencia
        y frente al instructivo institucional de hoja de vida. Se presentan las más cercanas al perfil, las medianamente
        cercanas y las más lejanas{{ $sinAnalizar ? ' (' . $sinAnalizar . ' no se incluyen porque aún no tienen análisis)' : '' }}.
        El puntaje total pondera el perfil de la agencia ({{ 100 - $convocatoria->peso_guia }} %) y el instructivo ({{ $convocatoria->peso_guia }} %).
    </p>

    @foreach(['mejores', 'intermedias', 'lejanas'] as $g)
    <h2>{{ E::GRUPO[$g][0] }} <span class="inf-meta" style="font-weight:600;">· {{ E::GRUPO[$g][2] }}</span></h2>
    <div class="inf-grupo">
        @forelse($terna[$g] as $h)
        <div class="inf-item">
            <div class="fila">
                <div>
                    <strong style="font-size:0.95rem;">{{ $h->nombreVisible() }}</strong>
                    <span class="inf-meta">{{ $h->semestre ? ' · Semestre ' . $h->semestre : '' }}{{ $h->nivel_practica ? ' · Nivel ' . $h->nivel_practica : '' }}</span>
                </div>
                <span class="num" style="color:{{ E::colorPuntaje($h->puntaje_total) }};">{{ $h->puntaje_total }}<span class="inf-meta">/100</span></span>
            </div>
            <div style="display:flex; gap:0.35rem; flex-wrap:wrap; margin-top:0.3rem;">
                {!! E::badge(E::VEREDICTO, $h->veredicto) !!}
                <span class="inf-meta">Perfil {{ $h->puntaje_perfil ?? '—' }} · Instructivo {{ $h->puntaje_guia ?? '—' }}</span>
            </div>
            @if($h->resumen)<p>{{ $h->resumen }}</p>@endif
            @if($h->fortalezas)
                <p class="inf-meta"><strong>Fortalezas:</strong> {{ implode(' · ', array_slice($h->fortalezas, 0, 3)) }}</p>
            @endif
        </div>
        @empty
        <p class="inf-meta" style="margin:0;">Sin hojas de vida en este grupo.</p>
        @endforelse
    </div>
    @endforeach

    <h2>Ranking completo</h2>
    <div class="card" style="padding:0; overflow:hidden;">
        <table class="tabla">
            <thead><tr><th style="text-align:center;">#</th><th>Estudiante</th><th style="text-align:center;">Total</th><th style="text-align:center;">Perfil</th><th style="text-align:center;">Instructivo</th><th>Resultado</th></tr></thead>
            <tbody>
                @foreach($terna['ranking'] as $i => $h)
                <tr>
                    <td style="text-align:center; font-weight:800;">{{ $i + 1 }}</td>
                    <td style="font-size:0.86rem;">{{ $h->nombreVisible() }}</td>
                    <td style="text-align:center; font-weight:800;">{{ $h->puntaje_total }}</td>
                    <td style="text-align:center;">{{ $h->puntaje_perfil ?? '—' }}</td>
                    <td style="text-align:center;">{{ $h->puntaje_guia ?? '—' }}</td>
                    <td>{!! E::badge(E::VEREDICTO, $h->veredicto) !!}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="inf-meta" style="margin-top:1.25rem; line-height:1.6;">
        Análisis asistido por inteligencia artificial, con la evidencia de cada criterio en el informe individual de cada hoja de vida.
        Es un apoyo para decidir a quién entrevistar; la decisión final es de la agencia y de la coordinación de prácticas.
        {{ config('portal.institucion') }}.
    </p>
</div>
@endsection
