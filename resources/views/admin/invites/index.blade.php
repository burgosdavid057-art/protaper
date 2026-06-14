@extends('layouts.protaper')
@section('title', 'Invites — Admin')
@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
    <h1 style="font-size:1.4rem; font-weight:900; margin:0;">Enlaces de invitación</h1>
    <a href="{{ route('admin.invites.create') }}" class="pt-btn-primary" style="text-decoration:none;">+ Crear enlace</a>
</div>

<div class="pt-card" style="padding:0; overflow:hidden;">
    <table style="width:100%; border-collapse:collapse;">
        <thead style="background:#0D0D0D; color:#FFE000;">
            <tr>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Cargo / Área</th>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Ruta</th>
                <th style="padding:.75rem 1rem; text-align:center; font-size:.85rem;">Usos</th>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">Expira</th>
                <th style="padding:.75rem 1rem; text-align:left; font-size:.85rem;">URL</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invites as $invite)
            <tr style="border-bottom:1px solid #f0f0f0;">
                <td style="padding:.75rem 1rem;">
                    <div style="font-weight:700;">{{ $invite->cargo }}</div>
                    <div style="font-size:.8rem; color:#888;">{{ $invite->area }}</div>
                </td>
                <td style="padding:.75rem 1rem;">
                    <span class="pt-badge {{ $invite->ruta === 'A' ? 'pt-badge-black' : 'pt-badge-yellow' }}">
                        Ruta {{ $invite->ruta }}
                    </span>
                </td>
                <td style="padding:.75rem 1rem; text-align:center;">
                    {{ $invite->uses }} / {{ $invite->max_uses }}
                </td>
                <td style="padding:.75rem 1rem; font-size:.85rem; color:#666;">
                    {{ $invite->expires_at ? $invite->expires_at->format('d/m/Y H:i') : 'Sin vencimiento' }}
                </td>
                <td style="padding:.75rem 1rem;">
                    <input type="text" readonly value="{{ $invite->url() }}"
                        onclick="this.select(); document.execCommand('copy');"
                        title="Clic para copiar"
                        style="width:180px; padding:.35rem .5rem; border:1px solid #ddd; border-radius:4px; font-size:.78rem; cursor:pointer; color:#555;">
                </td>
            </tr>
            @empty
            <tr><td colspan="5" style="padding:2rem; text-align:center; color:#888;">No hay enlaces aún.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $invites->links() }}
@endsection
