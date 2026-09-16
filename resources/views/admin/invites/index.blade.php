@extends('layouts.protaper')
@section('title', 'Procesos — Admin')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem;">
    <div>
        <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Panel general</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">Procesos</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Procesos de Evaluación</h1>
    </div>
    <a href="{{ route('admin.invites.create') }}" class="btn-primary">+ Nuevo proceso</a>
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <table class="tabla">
        <thead>
            <tr>
                <th>Proceso</th>
                <th>Ruta</th>
                <th>Formularios</th>
                <th style="text-align:center;">Participantes</th>
                <th>Vencimiento</th>
                <th style="text-align:center;">Estado</th>
                <th style="text-align:center;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invites as $invite)
            <tr>
                <td>
                    <a href="{{ route('admin.invites.show', $invite) }}"
                        style="font-weight:700; font-size:0.9rem; color:var(--texto); text-decoration:none; display:block;">
                        {{ $invite->nombre_evaluacion ?: $invite->cargo }}
                    </a>
                    <div style="font-size:0.78rem; color:var(--texto-2); margin-top:0.1rem;">{{ $invite->cargo }} &mdash; {{ $invite->area }}</div>
                    <div style="font-size:0.72rem; color:var(--texto-3); margin-top:0.1rem;">Creado {{ $invite->created_at->format('d/m/Y') }}</div>
                </td>
                <td>
                    <span class="badge {{ $invite->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">
                        Ruta {{ $invite->ruta }}
                    </span>
                </td>
                <td>
                    <div style="display:flex; gap:0.3rem; flex-wrap:wrap;">
                        @if($invite->tiene_cognitivo)   <span class="badge badge-gris" title="Prueba Cognitiva">F1</span>   @endif
                        @if($invite->tiene_disc)        <span class="badge badge-gris" title="DISC">F2</span>               @endif
                        @if($invite->tiene_situacional) <span class="badge badge-gris" title="Situacional">F3</span>        @endif
                    </div>
                </td>
                <td style="text-align:center;">
                    <span style="font-weight:700;">{{ $invite->evaluados_count }}</span>
                    <span style="color:var(--texto-3); font-size:0.82rem;">/{{ $invite->max_uses }}</span>
                </td>
                <td style="font-size:0.82rem; color:var(--texto-2);">
                    {{ $invite->expires_at ? $invite->expires_at->format('d/m/Y H:i') : 'Sin vencimiento' }}
                </td>
                <td style="text-align:center;">
                    @if($invite->isValid())
                        <span class="badge badge-verde">Activo</span>
                    @else
                        <span class="badge badge-rojo">Inactivo</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <div style="display:flex; gap:0.4rem; justify-content:center; align-items:center; flex-wrap:wrap;">
                        <a href="{{ route('admin.invites.show', $invite) }}" class="badge badge-negro" style="text-decoration:none;">Ver</a>
                        <a href="{{ route('admin.invites.edit', $invite) }}" class="badge badge-gris" style="text-decoration:none;">Editar</a>
                        <form method="POST" action="{{ route('admin.invites.toggle', $invite) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="badge {{ $invite->activo ? 'badge-amarillo' : 'badge-verde' }}"
                                style="border:none; cursor:pointer; font-family:inherit;">
                                {{ $invite->activo ? 'Desact.' : 'Activar' }}
                            </button>
                        </form>
                        @if($invite->evaluados_count == 0)
                        <form method="POST" action="{{ route('admin.invites.destroy', $invite) }}" style="display:inline;"
                            onsubmit="return confirm('¿Eliminar el proceso «{{ addslashes($invite->nombre_evaluacion ?: $invite->cargo) }}»? Esta acción no se puede deshacer.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="badge badge-rojo"
                                style="border:none; cursor:pointer; font-family:inherit;">
                                Eliminar
                            </button>
                        </form>
                        @else
                        <span class="badge badge-gris" title="No se puede eliminar: tiene participantes registrados." style="opacity:0.55; cursor:not-allowed;">Eliminar</span>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center; color:var(--texto-3); padding:2.5rem;">No hay procesos creados aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $invites->links() }}
@endsection
