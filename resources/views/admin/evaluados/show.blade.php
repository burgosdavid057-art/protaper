@extends('layouts.protaper')
@section('title', 'Evaluado — ' . $evaluado->user->name)
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
    <div>
        @if($evaluado->inviteLink)
        <a href="{{ route('admin.invites.show', $evaluado->inviteLink) }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">
            {{ $evaluado->inviteLink->nombre_evaluacion ?: $evaluado->inviteLink->cargo }}
        </a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        @endif
        <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">{{ $evaluado->user->name }}</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">
            {{ $evaluado->user->name }}
        </h1>
        <p style="color:var(--gris-texto); font-size:0.85rem; margin-top:0.2rem;">
            {{ $evaluado->cargo }} &mdash; {{ $evaluado->area }} &mdash; {{ $evaluado->tipo_documento ?? 'CC' }} {{ $evaluado->cedula }}
        </p>
    </div>
    <div class="ficha-acciones">
        <div>
            @if ($evaluado->es_prueba)
                <span class="badge badge-amarillo">Prueba</span>
            @endif
            <span class="badge {{ $evaluado->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">
                Ruta {{ $evaluado->ruta === 'A' ? 'A — Selección' : 'B — Desarrollo' }}
            </span>
        </div>
        {{-- Registros de prueba (Administración, 25-nov): no salen en el tablero de
             equipos y son los únicos que se pueden borrar. --}}
        <form method="POST" action="{{ route('admin.evaluados.prueba', $evaluado) }}">
            @csrf
            <input type="hidden" name="es_prueba" value="{{ $evaluado->es_prueba ? 0 : 1 }}">
            <button type="submit" class="btn-secondary">
                {{ $evaluado->es_prueba ? 'Quitar marca de prueba' : 'Marcar como prueba' }}
            </button>
        </form>
        @if ($evaluado->es_prueba)
        <form method="POST" action="{{ route('admin.evaluados.destroy', $evaluado) }}"
              onsubmit="return confirm('¿Borrar este registro de prueba con sus respuestas, informe y documentos? No se puede deshacer.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-secondary" style="color:var(--rojo); border-color:var(--rojo);">Borrar registro de prueba</button>
        </form>
        @endif
    </div>
</div>

<div class="grid-2 mb-2" style="align-items:start;">
    {{-- Datos personales --}}
    <div class="card">
        <p class="section-title">Datos personales</p>
        <table style="width:100%; font-size:0.85rem; border-collapse:collapse;">
            @foreach([
                ['Nombre completo', $evaluado->user->name],
                ['Correo', $evaluado->user->email],
                ['Teléfono', $evaluado->telefono],
                ['Documento', ($evaluado->tipo_documento ?? 'CC') . ' ' . $evaluado->cedula],
                ['Fecha de expedición', $evaluado->fecha_expedicion?->format('d/m/Y')],
                ['Fecha de nacimiento', $evaluado->fecha_nacimiento?->format('d/m/Y')],
                ['Ciudad', $evaluado->ciudad],
                ['Dirección', $evaluado->direccion],
                ['Registro', $evaluado->created_at->format('d/m/Y H:i')],
                ['IP de registro', $evaluado->ip_registro],
                ['Términos aceptados', $evaluado->acepta_terminos ? $evaluado->terminos_aceptados_at?->format('d/m/Y H:i') : 'No'],
            ] as [$k, $v])
            <tr style="border-bottom:1px solid var(--gris-borde);">
                <td style="padding:0.5rem 0.25rem; color:var(--texto-2); width:40%;">{{ $k }}</td>
                <td style="padding:0.5rem 0.25rem; font-weight:600; word-break:break-all;">{{ $v ?? '—' }}</td>
            </tr>
            @endforeach
        </table>
    </div>

    {{-- Documentos --}}
    <div class="card">
        <p class="section-title">Documentos adjuntos</p>
        <div style="display:grid; gap:0.6rem;">
            @foreach([
                ['CV / Hoja de vida', $evaluado->cv_path, 'cv'],
                ['Documento de identidad', $evaluado->cedula_path, 'cedula'],
                ['Fotografía', $evaluado->foto_path, 'foto'],
            ] as [$nombre, $path, $tipo])
            <div style="display:flex; justify-content:space-between; align-items:center; padding:0.65rem 0; border-bottom:1px solid var(--gris-borde);">
                <div>
                    <div style="font-size:0.85rem; font-weight:600;">{{ $nombre }}</div>
                    <div style="font-size:0.75rem; color:var(--texto-3);">{{ $path ? pathinfo($path, PATHINFO_EXTENSION) . ' · disponible' : 'No cargado' }}</div>
                </div>
                @if($path)
                <a href="{{ route('admin.evaluados.doc', [$evaluado, $tipo]) }}"
                    class="badge badge-negro" style="text-decoration:none;">Descargar</a>
                @else
                <span class="badge badge-gris">Pendiente</span>
                @endif
            </div>
            @endforeach

            {{-- Otros documentos (múltiples) --}}
            @php $otros = $evaluado->otros_docs ?? []; @endphp
            @if(count($otros))
            <div style="padding-top:0.65rem;">
                <div style="font-size:0.85rem; font-weight:700; margin-bottom:0.5rem;">Documentos adicionales</div>
                <div style="display:flex; flex-direction:column; gap:0.4rem;">
                    @foreach($otros as $i => $doc)
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                        <span style="font-size:0.82rem; color:var(--texto-2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            {{ is_array($doc) ? ($doc['nombre'] ?? 'Documento '.($i+1)) : 'Documento '.($i+1) }}
                        </span>
                        <a href="{{ route('admin.evaluados.otros', [$evaluado, $i]) }}" class="badge badge-negro" style="text-decoration:none;">Descargar</a>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Antecedentes: Policía, Procuraduría, Contraloría, REDAM y Ley 1918 --}}
@include('admin.evaluados._prueba_practica')

@include('admin.evaluados._antecedentes')

{{-- Estado de evaluación --}}
@if($sesion)
<p class="section-title mt-3">Evaluación</p>
<div class="grid-4 mb-2">
    <div class="stat-card" style="border-top-color:{{ $sesion->estado === 'completada' ? 'var(--verde-dark)' : '#D97706' }};">
        <div class="stat-value" style="font-size:1rem; text-transform:capitalize;">
            {{ str_replace('_', ' ', $sesion->estado) }}
        </div>
        <div class="stat-label">Estado</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $sesion->iniciada_at?->format('d/m H:i') ?? '—' }}</div>
        <div class="stat-label">Inicio</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $sesion->completada_at?->format('d/m H:i') ?? '—' }}</div>
        <div class="stat-label">Finalización</div>
    </div>
    <div class="stat-card" style="border-top-color:{{ ($reporte?->score_cognitivo ?? 0) >= 70 ? 'var(--verde-dark)' : (($reporte?->score_cognitivo ?? 0) >= 50 ? '#D97706' : '#CC2200') }};">
        <div class="stat-value">{{ $reporte?->score_cognitivo !== null ? number_format($reporte->score_cognitivo, 0) : '—' }}</div>
        <div class="stat-label">Score cognitivo</div>
    </div>
</div>

@if($reporte?->disc_perfil_dominante)
<div class="card mb-2">
    <p class="section-title">Perfil DISC</p>
    <div style="display:flex; gap:1.5rem; flex-wrap:wrap; align-items:center;">
        <div>
            <span style="font-size:1.3rem; font-weight:900; letter-spacing:0.05em;">{{ $reporte->disc_perfil_dominante }}</span>
            <span style="font-size:0.78rem; color:var(--texto-2); margin-left:0.5rem;">Perfil dominante</span>
        </div>
        @foreach(['D' => ['Dominancia','#CC2200'], 'I' => ['Influencia','#D97706'], 'S' => ['Estabilidad','var(--verde-dark)'], 'C' => ['Conciencia','#2563EB']] as $eje => [$nombre, $color])
        <div style="text-align:center;">
            <div style="font-size:1.6rem; font-weight:900; color:{{ $color }}; line-height:1;">{{ $reporte->{'disc_'.strtolower($eje)} }}</div>
            <div style="font-size:0.7rem; color:var(--texto-2);">{{ $eje }}</div>
        </div>
        @endforeach
    </div>
</div>
@endif

@if($reporte?->estado === 'completed')
<div style="margin-top:0.5rem;">
    <a href="{{ route('admin.reportes.show', $reporte) }}" class="btn-primary" style="text-decoration:none;">
        Ver informe completo
    </a>
</div>
@elseif($reporte?->estado === 'processing')
<div class="alert alert-info">El informe se está generando.</div>
@elseif($reporte?->estado === 'failed')
<div class="alert alert-error">Error al generar el informe. Contacta soporte técnico.</div>
@endif
@else
<div class="card" style="color:var(--texto-3); text-align:center; padding:2rem;">
    El participante aún no ha iniciado la evaluación.
</div>
@endif

@endsection
