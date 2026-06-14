@extends('layouts.protaper')
@section('title', 'Panel — ProTaper Evaluaciones')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.75rem;">
    <div>
        <p style="font-size:0.72rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#888; margin-bottom:0.25rem;">Panel de Administración</p>
        <h1 style="font-size:1.75rem; font-weight:900; letter-spacing:-0.03em; margin:0;">Panel General</h1>
    </div>
    <a href="{{ route('admin.invites.create') }}" class="btn-primary">+ Nuevo enlace de invitación</a>
</div>

{{-- Métricas --}}
<div class="grid-4 mb-2">
    <div class="stat-card" style="border-top:3px solid var(--amarillo);">
        <div class="stat-value">{{ $totalEvaluados }}</div>
        <div class="stat-label">Evaluados registrados</div>
    </div>
    <div class="stat-card" style="border-top:3px solid var(--negro);">
        <div class="stat-value">{{ $totalCompletadas }}</div>
        <div class="stat-label">Evaluaciones completadas</div>
    </div>
    <div class="stat-card" style="border-top:3px solid #1A7A3C;">
        <div class="stat-value">{{ $totalReportes }}</div>
        <div class="stat-label">Reportes con IA generados</div>
    </div>
    <div class="stat-card" style="border-top:3px solid #2563EB;">
        <div class="stat-value">{{ $totalInvites }}</div>
        <div class="stat-label">Links de invitación activos</div>
    </div>
</div>

{{-- Accesos rápidos --}}
<div class="grid-3">
    <a href="{{ route('admin.invites.create') }}" style="text-decoration:none; color:inherit;">
        <div class="card" style="cursor:pointer; transition:border-color 0.15s; border-left:4px solid var(--amarillo);" onmouseenter="this.style.borderColor='var(--negro)'" onmouseleave="this.style.borderColor='var(--amarillo)'">
            <p style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#888; margin-bottom:0.5rem;">Acción rápida</p>
            <p style="font-size:1rem; font-weight:700; margin:0;">Crear enlace de invitación</p>
            <p style="font-size:0.8rem; color:var(--gris-texto); margin-top:0.35rem;">Generar un link personalizado por cargo, área y ruta.</p>
        </div>
    </a>
    <a href="{{ route('admin.evaluados') }}" style="text-decoration:none; color:inherit;">
        <div class="card" style="cursor:pointer; transition:border-color 0.15s; border-left:4px solid #888;" onmouseenter="this.style.borderColor='var(--negro)'" onmouseleave="this.style.borderColor='#888'">
            <p style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#888; margin-bottom:0.5rem;">Gestión</p>
            <p style="font-size:1rem; font-weight:700; margin:0;">Lista de evaluados</p>
            <p style="font-size:0.8rem; color:var(--gris-texto); margin-top:0.35rem;">Ver estado, documentos y progreso de cada participante.</p>
        </div>
    </a>
    <a href="{{ route('admin.reportes') }}" style="text-decoration:none; color:inherit;">
        <div class="card" style="cursor:pointer; transition:border-color 0.15s; border-left:4px solid #1A7A3C;" onmouseenter="this.style.borderColor='var(--negro)'" onmouseleave="this.style.borderColor='#1A7A3C'">
            <p style="font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#888; margin-bottom:0.5rem;">Resultados</p>
            <p style="font-size:1rem; font-weight:700; margin:0;">Reportes psicométricos</p>
            <p style="font-size:0.8rem; color:var(--gris-texto); margin-top:0.35rem;">Informes completos con análisis de IA por evaluado.</p>
        </div>
    </a>
</div>

@endsection
