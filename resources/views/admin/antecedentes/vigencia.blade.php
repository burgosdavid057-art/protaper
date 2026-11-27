@extends('layouts.protaper')
@section('title', 'Antecedentes por renovar — Promesas · Evaluación de Talento')
@section('content')

<div style="margin-bottom:1.25rem;">
    <a href="{{ route('admin.evaluados') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Evaluados</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; font-weight:600;">Antecedentes por renovar</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">Antecedentes por renovar</h1>
    <p class="page-subtitle" style="margin:0.35rem 0 0;">
        Personas con consultas de más de {{ config('antecedentes.vigencia_meses', 12) }} meses, y personal actual
        (Ruta B) al que le falta alguna. Al registrar la consulta nueva, la anterior queda en su historial.
    </p>
</div>

@if ($filas->isEmpty())
    <div class="card"><p style="margin:0; color:var(--texto-2);">Nadie tiene antecedentes por renovar.</p></div>
@else
<div class="table-wrap">
    <table class="tabla">
        <thead>
            <tr><th>Persona</th><th>Cargo</th><th style="text-align:center;">Ruta</th><th>Qué falta</th><th></th></tr>
        </thead>
        <tbody>
        @foreach ($filas as $f)
            @php $e = $f['evaluado']; $r = $f['resumen']; @endphp
            <tr>
                <td><strong>{{ $e->user?->name }}</strong><br><span style="font-size:.75rem; color:var(--texto-3);">{{ $e->tipo_documento ?? 'CC' }} {{ $e->cedula }}</span></td>
                <td style="font-size:.85rem;">{{ $e->cargo }}</td>
                <td style="text-align:center;"><span class="badge {{ $e->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">{{ $e->ruta }}</span></td>
                <td style="font-size:.82rem;">
                    @if (count($r['vencidas']))<div><span class="badge badge-amarillo">Vencidas</span> {{ implode(', ', $r['vencidas']) }}</div>@endif
                    @if (! $r['completo'] && $r['verificadas'] + count($r['vencidas']) < $r['total'])
                        <div style="color:var(--texto-2);">{{ $r['total'] - $r['verificadas'] - count($r['vencidas']) }} sin consultar</div>
                    @endif
                </td>
                <td><a href="{{ route('admin.evaluados.show', $e) }}#antecedentes" class="btn-secondary" style="font-size:.8rem; padding:.35rem .7rem;">Renovar</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif

@endsection
