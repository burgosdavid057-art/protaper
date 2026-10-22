@extends('layouts.protaper')
@section('title', 'Convocatorias — ' . config('portal.modulo'))
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;">
    <div>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0;">Convocatorias</h1>
        <p style="font-size:0.88rem; color:var(--texto-2); margin:0.3rem 0 0; max-width:640px;">
            Cada convocatoria es lo que busca una agencia de práctica. Las hojas de vida se comparan con ese perfil
            y con el instructivo de hoja de vida, y quedan ordenadas para escoger a quién llevar a entrevista.
        </p>
    </div>
    <a href="{{ route('admin.convocatorias.create') }}" class="btn-primary" style="text-decoration:none;">+ Nueva convocatoria</a>
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
    <table class="tabla">
        <thead>
            <tr>
                <th>Agencia / práctica</th>
                <th>Ámbito</th>
                <th style="text-align:center;">Periodo</th>
                <th style="text-align:center;">Hojas de vida</th>
                <th style="text-align:center;">Link</th>
                <th style="text-align:center;"></th>
            </tr>
        </thead>
        <tbody>
            @forelse($convocatorias as $c)
            <tr>
                <td>
                    <a href="{{ route('admin.convocatorias.show', $c) }}" style="font-weight:700; font-size:0.9rem; color:var(--texto); text-decoration:none;">{{ $c->agencia }}</a>
                    @if($c->cargo)
                        <div style="font-size:0.78rem; color:var(--texto-2);">{{ $c->cargo }}</div>
                    @endif
                </td>
                <td style="font-size:0.85rem;">{{ $c->nombreAmbito() }}</td>
                <td style="text-align:center; font-size:0.85rem;">{{ $c->periodo ?: '—' }}</td>
                <td style="text-align:center;">
                    <strong>{{ $c->analizadas_count }}</strong><span style="color:var(--texto-3);"> / {{ $c->hojas_vida_count }}</span>
                    @if($c->en_cola_count)
                        <div><span class="badge badge-azul">{{ $c->en_cola_count }} en cola</span></div>
                    @endif
                </td>
                <td style="text-align:center;">
                    <span class="badge {{ $c->link_activo ? 'badge-verde' : 'badge-gris' }}">{{ $c->link_activo ? 'Abierto' : 'Cerrado' }}</span>
                </td>
                <td style="text-align:center;">
                    <a href="{{ route('admin.convocatorias.show', $c) }}" class="badge badge-amarillo" style="text-decoration:none;">Abrir</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align:center; color:var(--texto-3); padding:2.5rem;">
                    Todavía no hay convocatorias. Crea la primera con lo que busca la agencia.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

{{ $convocatorias->links() }}
@endsection
