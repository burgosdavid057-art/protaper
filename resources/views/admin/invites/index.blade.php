@extends('layouts.protaper')
@section('title', 'Invitaciones — Admin')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem;">
    <div>
        <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:#888; text-decoration:none;">Panel general</a>
        <span style="color:#ccc; margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:#444; font-weight:600;">Invitaciones</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Enlaces de Invitación</h1>
    </div>
    <a href="{{ route('admin.invites.create') }}" class="btn-primary">+ Nuevo enlace</a>
</div>

<div class="card" style="padding:0; overflow:hidden;">
    <table class="tabla">
        <thead>
            <tr>
                <th>Cargo / Área</th>
                <th>Ruta</th>
                <th style="text-align:center;">Usos</th>
                <th>Expira</th>
                <th style="text-align:center;">Estado</th>
                <th>URL de invitación</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invites as $invite)
            <tr>
                <td>
                    <div style="font-weight:600; font-size:0.88rem;">{{ $invite->cargo }}</div>
                    <div style="font-size:0.78rem; color:#888;">{{ $invite->area }}</div>
                    @if($invite->nombre_evaluacion)
                    <div style="font-size:0.75rem; color:#aaa;">{{ $invite->nombre_evaluacion }}</div>
                    @endif
                </td>
                <td>
                    <span class="badge {{ $invite->ruta === 'A' ? 'badge-negro' : 'badge-amarillo' }}">
                        Ruta {{ $invite->ruta }}
                    </span>
                </td>
                <td style="text-align:center;">
                    <span style="font-weight:700;">{{ $invite->uses }}</span>
                    <span style="color:#aaa;">/{{ $invite->max_uses }}</span>
                </td>
                <td style="font-size:0.82rem; color:#666;">
                    {{ $invite->expires_at ? $invite->expires_at->format('d/m/Y H:i') : 'Sin vencimiento' }}
                </td>
                <td style="text-align:center;">
                    @if($invite->isValid())
                        <span class="badge badge-verde">Activo</span>
                    @else
                        <span class="badge badge-rojo">Inactivo</span>
                    @endif
                </td>
                <td>
                    <div style="display:flex; gap:0.5rem; align-items:center;">
                        <input type="text" readonly value="{{ $invite->url() }}"
                            id="url-{{ $invite->id }}"
                            style="font-size:0.75rem; padding:0.35rem 0.5rem; border:1px solid var(--gris-borde); border-radius:3px; background:#fafafa; color:#555; width:200px; font-family:monospace;">
                        <button onclick="copiar('url-{{ $invite->id }}', this)"
                            style="font-size:0.75rem; padding:0.35rem 0.65rem; border:1px solid var(--gris-borde); border-radius:3px; background:var(--blanco); cursor:pointer; white-space:nowrap;">
                            Copiar
                        </button>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center; color:#aaa; padding:2.5rem;">No hay enlaces creados aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $invites->links() }}

@endsection
@push('scripts')
<script>
function copiar(inputId, btn) {
    const input = document.getElementById(inputId);
    input.select();
    document.execCommand('copy');
    const original = btn.textContent;
    btn.textContent = 'Copiado';
    btn.style.borderColor = '#1A7A3C';
    btn.style.color = '#1A7A3C';
    setTimeout(() => {
        btn.textContent = original;
        btn.style.borderColor = '';
        btn.style.color = '';
    }, 2000);
}
</script>
@endpush
