@extends('layouts.protaper')
@section('title', 'Evaluados — Admin')
@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
    <h1 style="font-size:1.4rem; font-weight:900; margin:0;">Evaluados</h1>
    <a href="{{ route('admin.dashboard') }}" style="color:#888; text-decoration:none; font-size:.9rem;">← Dashboard</a>
</div>

<div class="pt-card" style="padding:0; overflow:hidden;">
    <table style="width:100%; border-collapse:collapse;">
        <thead style="background:#0D0D0D; color:#FFE000;">
            <tr>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Nombre</th>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Cargo / Área</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Ruta</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Estado</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Score cognitivo</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Reporte</th>
            </tr>
        </thead>
        <tbody>
            @forelse($evaluados as $evaluado)
            @php
                $sesion  = $evaluado->sesiones->first();
                $reporte = $sesion?->reporte;
            @endphp
            <tr style="border-bottom:1px solid #f0f0f0;">
                <td style="padding:.75rem 1rem;">
                    <div style="font-weight:700;">{{ $evaluado->user->name }}</div>
                    <div style="font-size:.8rem; color:#888;">{{ $evaluado->user->email }}</div>
                </td>
                <td style="padding:.75rem 1rem;">
                    <div style="font-weight:600;">{{ $evaluado->cargo }}</div>
                    <div style="font-size:.8rem; color:#888;">{{ $evaluado->area }}</div>
                </td>
                <td style="padding:.75rem 1rem; text-align:center;">
                    <span class="pt-badge {{ $evaluado->ruta === 'A' ? 'pt-badge-black' : 'pt-badge-yellow' }}">
                        Ruta {{ $evaluado->ruta }}
                    </span>
                </td>
                <td style="padding:.75rem 1rem; text-align:center;">
                    @if($sesion && $sesion->estado === 'completada')
                        <span class="pt-badge pt-badge-green">Completada</span>
                    @elseif($sesion)
                        <span class="pt-badge" style="background:#f59e0b; color:#fff;">En curso</span>
                    @else
                        <span class="pt-badge" style="background:#e5e7eb; color:#555;">Sin iniciar</span>
                    @endif
                </td>
                <td style="padding:.75rem 1rem; text-align:center; font-weight:700;">
                    {{ $reporte ? number_format($reporte->score_cognitivo, 0) . '/100' : '—' }}
                </td>
                <td style="padding:.75rem 1rem; text-align:center;">
                    @if($reporte && $reporte->estado === 'completed')
                        <a href="{{ route('admin.reportes.show', $reporte) }}" class="pt-badge pt-badge-yellow" style="text-decoration:none;">Ver</a>
                    @else
                        <span style="color:#aaa; font-size:.85rem;">—</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="padding:2rem; text-align:center; color:#888;">No hay evaluados aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $evaluados->links() }}
@endsection
