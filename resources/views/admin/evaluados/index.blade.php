@extends('layouts.protaper')
@section('title', 'Evaluados — Admin')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem;">
    <div>
        <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Panel general</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">Evaluados</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Lista de Evaluados</h1>
    </div>
    <a href="{{ route('admin.antecedentes.vigencia') }}" class="btn-secondary">Antecedentes por renovar</a>
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <table class="tabla">
        <thead>
            <tr>
                <th>Participante</th>
                <th>Cargo / Área</th>
                <th style="text-align:center;">Ruta</th>
                <th style="text-align:center;">Estado</th>
                <th style="text-align:center;">Cognitivo</th>
                <th style="text-align:center;">DISC</th>
                <th>Documentos</th>
                <th style="text-align:center;">Reporte</th>
            </tr>
        </thead>
        <tbody>
            @forelse($evaluados as $evaluado)
            @php
                $sesion  = $evaluado->sesiones->first();
                $reporte = $sesion?->reporte;
            @endphp
            <tr>
                <td>
                    <div style="font-weight:600; font-size:0.88rem;">
                        {{ $evaluado->user->name }}
                        @if ($evaluado->es_prueba) <span class="badge badge-amarillo">Prueba</span> @endif
                    </div>
                    <div style="font-size:0.75rem; color:var(--texto-2);">{{ $evaluado->user->email }}</div>
                    <div style="font-size:0.73rem; color:var(--texto-3);">{{ $evaluado->tipo_documento ?? 'CC' }} {{ $evaluado->cedula }} &mdash; {{ $evaluado->ciudad }}</div>
                </td>
                <td>
                    <div style="font-weight:600; font-size:0.85rem;">{{ $evaluado->cargo }}</div>
                    <div style="font-size:0.78rem; color:var(--texto-2);">{{ $evaluado->area }}</div>
                </td>
                <td style="text-align:center;">
                    <span class="badge {{ $evaluado->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">
                        {{ $evaluado->ruta }}
                    </span>
                </td>
                <td style="text-align:center;">
                    @if($sesion && $sesion->estado === 'completada')
                        <span class="badge badge-verde">Completada</span>
                    @elseif($sesion && $sesion->estado !== 'pendiente')
                        <span class="badge badge-azul">En curso</span>
                    @else
                        <span class="badge badge-gris">Sin iniciar</span>
                    @endif
                </td>
                <td style="text-align:center; font-weight:700; font-size:0.9rem;">
                    @if($reporte && $reporte->score_cognitivo !== null)
                        <span style="color:{{ $reporte->score_cognitivo >= 70 ? 'var(--verde-dark)' : ($reporte->score_cognitivo >= 50 ? '#D97706' : '#CC2200') }}">
                            {{ number_format($reporte->score_cognitivo, 0) }}
                        </span>
                    @else
                        <span style="color:var(--texto-3);">—</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    @if($reporte && $reporte->disc_perfil_dominante)
                        <span class="badge badge-negro">{{ $reporte->disc_perfil_dominante }}</span>
                    @else
                        <span style="color:var(--texto-3); font-size:0.85rem;">—</span>
                    @endif
                </td>
                <td>
                    <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                        @if($evaluado->cv_path)
                            <a href="{{ route('admin.evaluados.doc', [$evaluado, 'cv']) }}" class="badge badge-gris" style="text-decoration:none; cursor:pointer;">CV</a>
                        @endif
                        @if($evaluado->cedula_path)
                            <a href="{{ route('admin.evaluados.doc', [$evaluado, 'cedula']) }}" class="badge badge-gris" style="text-decoration:none; cursor:pointer;">CC</a>
                        @endif
                        @if($evaluado->foto_path)
                            <a href="{{ route('admin.evaluados.doc', [$evaluado, 'foto']) }}" class="badge badge-gris" style="text-decoration:none; cursor:pointer;">Foto</a>
                        @endif
                    </div>
                </td>
                <td style="text-align:center;">
                    @if($reporte && $reporte->estado === 'completed')
                        <a href="{{ route('admin.reportes.show', $reporte) }}" class="badge badge-amarillo" style="text-decoration:none; cursor:pointer;">Ver</a>
                    @elseif($reporte && $reporte->estado === 'processing')
                        <span class="badge badge-azul">Generando</span>
                    @else
                        <span style="color:var(--texto-3); font-size:0.85rem;">—</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center; color:var(--texto-3); padding:2.5rem;">No hay evaluados registrados aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $evaluados->links() }}
@endsection
