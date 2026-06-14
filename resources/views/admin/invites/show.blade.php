@extends('layouts.protaper')
@section('title', 'Proceso — ' . $invite->nombre_evaluacion ?? $invite->cargo)
@section('content')

{{-- Encabezado --}}
<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
    <div>
        <a href="{{ route('admin.invites') }}" style="font-size:0.8rem; color:#888; text-decoration:none;">Procesos</a>
        <span style="color:#ccc; margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:#444; font-weight:600;">{{ $invite->cargo }}</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">
            {{ $invite->nombre_evaluacion ?: $invite->cargo }}
        </h1>
        <p style="color:var(--gris-texto); font-size:0.85rem; margin-top:0.2rem;">
            {{ $invite->cargo }} &mdash; {{ $invite->area }}
        </p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:flex-start;">
        <span class="badge {{ $invite->isValid() ? 'badge-verde' : 'badge-rojo' }}">
            {{ $invite->isValid() ? 'Activo' : 'Inactivo' }}
        </span>
        <span class="badge {{ $invite->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">
            Ruta {{ $invite->ruta }}
        </span>
        <a href="{{ route('admin.invites.edit', $invite) }}" class="btn-secondary" style="text-decoration:none;">Editar</a>
        <form method="POST" action="{{ route('admin.invites.toggle', $invite) }}" style="display:inline;">
            @csrf
            <button type="submit" class="{{ $invite->activo ? 'btn-secondary' : 'btn-primary' }}">
                {{ $invite->activo ? 'Desactivar' : 'Activar' }}
            </button>
        </form>
    </div>
</div>

@if(session('success'))
    <div class="alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>
@endif

{{-- Stat cards --}}
<div class="grid-4 mb-2">
    <div class="stat-card" style="border-top-color: var(--negro);">
        <div class="stat-value">{{ $invite->uses }}</div>
        <div class="stat-label">Registrados</div>
    </div>
    <div class="stat-card" style="border-top-color: #1A7A3C;">
        <div class="stat-value">{{ $invite->evaluados->filter(fn($e) => $e->sesiones->first()?->estado === 'completada')->count() }}</div>
        <div class="stat-label">Completaron</div>
    </div>
    <div class="stat-card" style="border-top-color: #D97706;">
        <div class="stat-value">{{ $invite->max_uses - $invite->uses }}</div>
        <div class="stat-label">Cupos restantes</div>
    </div>
    <div class="stat-card" style="border-top-color: #2563EB;">
        <div class="stat-value">{{ $invite->expires_at ? $invite->expires_at->format('d/m/Y') : '&infin;' }}</div>
        <div class="stat-label">Vencimiento</div>
    </div>
</div>

{{-- Info del proceso --}}
<div class="grid-2 mb-2" style="align-items:start;">
    <div class="card">
        <p class="section-title">Configuración del proceso</p>
        <table style="width:100%; font-size:0.85rem; border-collapse:collapse;">
            @foreach([
                ['Cargo', $invite->cargo],
                ['Área', $invite->area],
                ['Ruta', $invite->ruta === 'A' ? 'A — Selección de personal' : 'B — Desarrollo del empleado'],
                ['Creado por', $invite->creator->name],
                ['Fecha de creación', $invite->created_at->format('d/m/Y H:i')],
            ] as [$k, $v])
            <tr style="border-bottom:1px solid var(--gris-borde);">
                <td style="padding:0.5rem 0.25rem; color:#888; width:38%;">{{ $k }}</td>
                <td style="padding:0.5rem 0.25rem; font-weight:600;">{{ $v }}</td>
            </tr>
            @endforeach
        </table>
    </div>

    <div class="card">
        <p class="section-title">Formularios habilitados</p>
        @foreach([
            [$invite->tiene_cognitivo,   'Fase 1', 'Prueba Cognitiva', '12 preguntas · 6 min'],
            [$invite->tiene_disc,        'Fase 2', 'Perfil DISC', '8 bloques de comportamiento'],
            [$invite->tiene_situacional, 'Fase 3', 'Prueba Situacional', '4 situaciones de personalidad'],
        ] as [$activo, $fase, $nombre, $desc])
        <div style="display:flex; align-items:center; gap:0.75rem; padding:0.6rem 0; border-bottom:1px solid var(--gris-borde);">
            <div style="width:18px; height:18px; border-radius:50%; flex-shrink:0;
                background:{{ $activo ? '#1A7A3C' : '#E5E7EB' }};
                display:flex; align-items:center; justify-content:center;">
                @if($activo)
                <svg width="10" height="10" viewBox="0 0 10 10"><path d="M1.5 5L4 7.5 8.5 2.5" stroke="white" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>
                @endif
            </div>
            <div>
                <div style="font-size:0.82rem; font-weight:700; color:{{ $activo ? '#222' : '#aaa' }};">{{ $fase }} — {{ $nombre }}</div>
                <div style="font-size:0.75rem; color:#aaa;">{{ $desc }}</div>
            </div>
            @if(!$activo)
            <span class="badge badge-gris" style="margin-left:auto; font-size:0.68rem;">Omitida</span>
            @endif
        </div>
        @endforeach

        <div style="margin-top:1rem; padding:0.6rem; background:#F8F8F8; border-radius:3px; font-size:0.8rem; color:#555;">
            <strong>URL del proceso:</strong><br>
            <span style="font-family:monospace; word-break:break-all; color:#333;">{{ $invite->url() }}</span>
            <button onclick="navigator.clipboard.writeText('{{ $invite->url() }}').then(()=>{ this.textContent='Copiado'; setTimeout(()=>this.textContent='Copiar',2000) })"
                style="margin-top:0.4rem; display:block; font-size:0.75rem; padding:0.25rem 0.6rem; border:1px solid var(--gris-borde); border-radius:3px; background:white; cursor:pointer;">
                Copiar
            </button>
        </div>
    </div>
</div>

{{-- Participantes --}}
<p class="section-title mt-3">Participantes ({{ $invite->evaluados->count() }})</p>

<div class="card" style="padding:0; overflow:hidden;">
    <table class="tabla">
        <thead>
            <tr>
                <th>Participante</th>
                <th style="text-align:center;">Estado</th>
                <th style="text-align:center;">Cognitivo</th>
                <th style="text-align:center;">DISC</th>
                <th>Documentos</th>
                <th style="text-align:center;">Reporte</th>
                <th style="text-align:center;">Detalle</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invite->evaluados as $evaluado)
            @php
                $sesion  = $evaluado->sesiones->first();
                $reporte = $sesion?->reporte;
            @endphp
            <tr>
                <td>
                    <div style="font-weight:600; font-size:0.88rem;">{{ $evaluado->user->name }}</div>
                    <div style="font-size:0.75rem; color:#888;">CC {{ $evaluado->cedula }} &mdash; {{ $evaluado->ciudad }}</div>
                    <div style="font-size:0.73rem; color:#aaa;">{{ $evaluado->user->email }}</div>
                </td>
                <td style="text-align:center;">
                    @if($sesion?->estado === 'completada')
                        <span class="badge badge-verde">Completada</span>
                    @elseif($sesion && $sesion->estado !== 'pendiente')
                        <span class="badge badge-azul">En curso</span>
                    @else
                        <span class="badge badge-gris">Sin iniciar</span>
                    @endif
                </td>
                <td style="text-align:center; font-weight:800; font-size:0.9rem;">
                    @if($reporte?->score_cognitivo !== null)
                        <span style="color:{{ $reporte->score_cognitivo >= 70 ? '#1A7A3C' : ($reporte->score_cognitivo >= 50 ? '#D97706' : '#CC2200') }}">
                            {{ number_format($reporte->score_cognitivo, 0) }}
                        </span>
                    @else
                        <span style="color:#ddd;">—</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    @if($reporte?->disc_perfil_dominante)
                        <span class="badge badge-negro">{{ $reporte->disc_perfil_dominante }}</span>
                    @else
                        <span style="color:#ddd;">—</span>
                    @endif
                </td>
                <td>
                    <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                        @if($evaluado->cv_path)
                            <a href="{{ route('admin.evaluados.doc', [$evaluado, 'cv']) }}" class="badge badge-gris" style="text-decoration:none;">CV</a>
                        @endif
                        @if($evaluado->cedula_path)
                            <a href="{{ route('admin.evaluados.doc', [$evaluado, 'cedula']) }}" class="badge badge-gris" style="text-decoration:none;">CC</a>
                        @endif
                        @if($evaluado->foto_path)
                            <a href="{{ route('admin.evaluados.doc', [$evaluado, 'foto']) }}" class="badge badge-gris" style="text-decoration:none;">Foto</a>
                        @endif
                    </div>
                </td>
                <td style="text-align:center;">
                    @if($reporte?->estado === 'completed')
                        <a href="{{ route('admin.reportes.show', $reporte) }}" class="badge badge-amarillo" style="text-decoration:none;">Ver informe</a>
                    @elseif($reporte?->estado === 'processing')
                        <span class="badge badge-azul">Generando</span>
                    @else
                        <span style="color:#ccc;">—</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <a href="{{ route('admin.evaluados.show', $evaluado) }}" class="badge badge-gris" style="text-decoration:none;">Perfil</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center; color:#aaa; padding:2.5rem;">Ningún participante se ha registrado aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($invite->evaluados->count() === 0)
<div style="margin-top:1rem; padding-top:1rem; border-top:1px solid var(--gris-borde); display:flex; justify-content:flex-end;">
    <form method="POST" action="{{ route('admin.invites.destroy', $invite) }}"
        onsubmit="return confirm('¿Eliminar este proceso? Esta acción no se puede deshacer.')">
        @csrf @method('DELETE')
        <button type="submit" class="btn-secondary" style="color:#CC2200; border-color:#CC2200;">
            Eliminar proceso
        </button>
    </form>
</div>
@endif

@endsection
