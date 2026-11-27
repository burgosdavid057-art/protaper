@extends('layouts.protaper')
@section('title', 'Cuestionarios — Admin')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem; gap:1rem; flex-wrap:wrap;">
    <div>
        <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">Panel general</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">Cuestionarios</span>
        <h1 class="page-title" style="margin:0.25rem 0 0;">Cuestionarios</h1>
        <p class="page-subtitle" style="margin:0.35rem 0 0;">Bancos de preguntas que luego eliges al crear un proceso.</p>
    </div>
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <a href="{{ route('admin.cuestionarios.importar') }}" class="btn-secondary">Importar desde Excel / CSV</a>
        <a href="{{ route('admin.cuestionarios.create') }}" class="btn-primary">+ Nuevo cuestionario</a>
    </div>
</div>

@php $porTipo = $cuestionarios->groupBy('tipo'); @endphp
@php
    $tiposMeta = [
        'cognitivo'   => ['Cognitiva', 'badge-azul'],
        'disc'        => ['DISC', 'badge-amarillo'],
        'situacional' => ['Situacional', 'badge-verde'],
    ];
@endphp

@forelse(['cognitivo','disc','situacional'] as $tipo)
    @php $items = $porTipo[$tipo] ?? collect(); @endphp
    <p class="section-title">{{ $tiposMeta[$tipo][0] }} <span style="color:var(--texto-3); font-weight:500; text-transform:none; letter-spacing:0;">· {{ $items->count() }}</span></p>
    @if($items->isEmpty())
        <div class="card" style="margin-bottom:1.5rem; color:var(--texto-3); font-size:0.88rem;">No hay cuestionarios de este tipo todavía.</div>
    @else
    <div class="card" style="padding:0; overflow:hidden; margin-bottom:1.75rem;">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th style="text-align:center;">Ítems</th>
                    <th style="text-align:center;">Estado</th>
                    <th style="text-align:right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $c)
                <tr>
                    <td>
                        <a href="{{ route('admin.cuestionarios.show', $c) }}" style="font-weight:600; color:var(--texto); text-decoration:none;">{{ $c->nombre }}</a>
                        <span class="badge {{ $tiposMeta[$tipo][1] }}" style="margin-left:0.4rem;">{{ $c->tipoLabel() }}</span>
                        @if(($c->version ?? 1) > 1)<span class="badge badge-gris" style="margin-left:0.25rem;">v{{ $c->version }}</span>@endif
                    </td>
                    <td style="text-align:center; font-weight:700;">{{ $c->itemsCount() }}</td>
                    <td style="text-align:center;">
                        <span class="badge {{ $c->activo ? 'badge-verde' : 'badge-gris' }}">{{ $c->activo ? 'Activo' : 'Inactivo' }}</span>
                    </td>
                    <td style="text-align:right;">
                        <div style="display:flex; gap:0.4rem; justify-content:flex-end; align-items:center;">
                            <a href="{{ route('admin.cuestionarios.show', $c) }}" class="badge badge-negro" style="text-decoration:none;">Gestionar</a>
                            <a href="{{ route('admin.cuestionarios.exportar', $c) }}" class="badge badge-gris" style="text-decoration:none;">Exportar</a>
                            <form method="POST" action="{{ route('admin.cuestionarios.destroy', $c) }}" style="display:inline;"
                                onsubmit="return confirm('¿Eliminar el cuestionario «{{ addslashes($c->nombre) }}»? Sus preguntas quedarán sin asignar.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="badge badge-rojo" style="border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
@empty
@endforelse

@endsection
