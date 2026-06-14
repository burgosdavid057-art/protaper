@extends('layouts.protaper')
@section('title', 'Reportes — Admin')
@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
    <h1 style="font-size:1.4rem; font-weight:900; margin:0;">Reportes psicométricos</h1>
    <a href="{{ route('admin.dashboard') }}" style="color:#888; text-decoration:none; font-size:.9rem;">← Dashboard</a>
</div>

<div class="pt-card" style="padding:0; overflow:hidden;">
    <table style="width:100%; border-collapse:collapse;">
        <thead style="background:#0D0D0D; color:#FFE000;">
            <tr>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Evaluado</th>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Cargo / Área</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Score Cognitivo</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">DISC</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Fecha</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Informe</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reportes as $reporte)
            <tr style="border-bottom:1px solid #f0f0f0;">
                <td style="padding:.75rem 1rem;">
                    <div style="font-weight:700;">{{ $reporte->sesion->evaluado->user->name }}</div>
                    <div style="font-size:.8rem; color:#888;">{{ $reporte->sesion->evaluado->user->email }}</div>
                </td>
                <td style="padding:.75rem 1rem;">
                    {{ $reporte->sesion->evaluado->cargo }}<br>
                    <span style="font-size:.8rem; color:#888;">{{ $reporte->sesion->evaluado->area }}</span>
                </td>
                <td style="padding:.75rem 1rem; text-align:center; font-weight:900; font-size:1.1rem;">
                    {{ number_format($reporte->score_cognitivo, 0) }}
                </td>
                <td style="padding:.75rem 1rem; text-align:center;">
                    <span class="pt-badge pt-badge-black">{{ $reporte->disc_perfil_dominante }}</span>
                </td>
                <td style="padding:.75rem 1rem; text-align:center; font-size:.85rem; color:#666;">
                    {{ $reporte->generado_at?->format('d/m/Y') }}
                </td>
                <td style="padding:.75rem 1rem; text-align:center;">
                    <a href="{{ route('admin.reportes.show', $reporte) }}" class="pt-badge pt-badge-yellow" style="text-decoration:none;">Ver</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="padding:2rem; text-align:center; color:#888;">No hay reportes aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $reportes->links() }}
@endsection
