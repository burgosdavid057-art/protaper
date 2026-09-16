@extends('layouts.protaper')
@section('title', 'Reportes — Admin')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem;">
    <div>
        <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Panel general</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">Reportes</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Informes Psicométricos</h1>
    </div>
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <table class="tabla">
        <thead>
            <tr>
                <th>Evaluado</th>
                <th>Cargo / Área</th>
                <th style="text-align:center;">Cognitivo</th>
                <th style="text-align:center;">DISC</th>
                <th style="text-align:center;">Ruta</th>
                <th style="text-align:center;">Fecha</th>
                <th style="text-align:center;">Informe</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reportes as $reporte)
            @php $ev = $reporte->sesion->evaluado; $sc = $reporte->score_cognitivo; @endphp
            <tr>
                <td>
                    <div style="font-weight:600; font-size:0.88rem;">{{ $ev->user->name }}</div>
                    <div style="font-size:0.75rem; color:var(--texto-2);">{{ $ev->user->email }}</div>
                </td>
                <td>
                    <div style="font-size:0.85rem; font-weight:600;">{{ $ev->cargo }}</div>
                    <div style="font-size:0.78rem; color:var(--texto-2);">{{ $ev->area }}</div>
                </td>
                <td style="text-align:center; font-weight:800;">
                    @if (is_null($sc))
                        <span style="color:var(--texto-2);">—</span>
                    @else
                    <span style="color:{{ $sc >= 70 ? 'var(--verde-dark)' : ($sc >= 50 ? 'var(--amarillo-dark)' : 'var(--rojo)') }}">
                        {{ number_format($sc, 0) }}
                    </span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <span class="badge badge-negro">{{ $reporte->disc_perfil_dominante }}</span>
                </td>
                <td style="text-align:center;">
                    <span class="badge {{ $ev->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">{{ $ev->ruta }}</span>
                </td>
                <td style="text-align:center; font-size:0.82rem; color:var(--texto-2);">
                    {{ $reporte->generado_at?->format('d/m/Y') }}
                </td>
                <td style="text-align:center;">
                    <a href="{{ route('admin.reportes.show', $reporte) }}" class="badge badge-amarillo" style="text-decoration:none; cursor:pointer;">Ver</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center; color:var(--texto-3); padding:2.5rem;">No hay reportes generados aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $reportes->links() }}
@endsection
