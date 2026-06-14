@extends('layouts.protaper')
@section('title', 'Admin — ProTaper')
@section('content')
<h1 style="font-size:1.6rem; font-weight:900; margin-bottom:1.5rem;">Panel de Administración</h1>

<div style="display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:2rem;">
    @foreach([
        ['Evaluados registrados', $totalEvaluados, '#FFE000'],
        ['Evaluaciones completadas', $totalCompletadas, '#0D0D0D'],
        ['Links de invitación', $totalInvites, '#6366f1'],
        ['Reportes generados', $totalReportes, '#16a34a'],
    ] as [$label, $val, $color])
    <div class="pt-card" style="text-align:center; border-top:4px solid {{ $color }};">
        <div style="font-size:2.5rem; font-weight:900;">{{ $val }}</div>
        <div style="font-size:.85rem; color:#666; margin-top:.25rem;">{{ $label }}</div>
    </div>
    @endforeach
</div>

<div style="display:grid; grid-template-columns:repeat(3,1fr); gap:1rem;">
    <a href="{{ route('admin.invites.create') }}" class="pt-card" style="text-decoration:none; color:inherit; display:block; text-align:center; padding:1.5rem; border:2px dashed #FFE000;">
        <div style="font-size:1.5rem; margin-bottom:.5rem;">🔗</div>
        <div style="font-weight:700;">Crear enlace de invitación</div>
        <div style="font-size:.8rem; color:#888; margin-top:.25rem;">Genera un link para un evaluado</div>
    </a>
    <a href="{{ route('admin.evaluados') }}" class="pt-card" style="text-decoration:none; color:inherit; display:block; text-align:center; padding:1.5rem;">
        <div style="font-size:1.5rem; margin-bottom:.5rem;">👤</div>
        <div style="font-weight:700;">Ver evaluados</div>
        <div style="font-size:.8rem; color:#888; margin-top:.25rem;">Lista de todos los participantes</div>
    </a>
    <a href="{{ route('admin.reportes') }}" class="pt-card" style="text-decoration:none; color:inherit; display:block; text-align:center; padding:1.5rem;">
        <div style="font-size:1.5rem; margin-bottom:.5rem;">📊</div>
        <div style="font-weight:700;">Ver reportes</div>
        <div style="font-size:.8rem; color:#888; margin-top:.25rem;">Informes psicométricos completos</div>
    </a>
</div>
@endsection
