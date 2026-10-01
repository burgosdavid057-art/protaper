@extends('layouts.protaper')
@section('title', 'Compatibilidad — Admin')
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">Panel general</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">Compatibilidad</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">Mejores candidatos por cargo</h1>
    <p class="page-subtitle" style="margin:0.35rem 0 0;">Ranking por compatibilidad con el cargo (aptitud + experiencia del CV + comportamiento). La descripción y el "por qué" los genera la IA en cada informe.</p>
</div>

{{-- Selector de proceso --}}
<div class="card">
    <form method="GET" action="{{ route('admin.compatibilidad') }}">
        <label class="form-label">Proceso / cargo a comparar</label>
        <select name="invite" class="form-input" onchange="this.form.submit()">
            <option value="">— Selecciona un proceso —</option>
            @foreach($invites as $inv)
                <option value="{{ $inv->id }}" @selected($inviteSel && $inviteSel->id === $inv->id)>
                    {{ $inv->nombre_evaluacion ?: $inv->cargo }} — {{ $inv->cargo }} / {{ $inv->area }}
                </option>
            @endforeach
        </select>
    </form>
</div>

@if(! $inviteSel)
    <div class="card" style="text-align:center; color:var(--texto-3); padding:2.5rem;">Elige un proceso para ver el ranking de candidatos.</div>
@elseif($candidatos->isEmpty())
    <div class="card" style="text-align:center; color:var(--texto-3); padding:2.5rem;">Este proceso aún no tiene participantes.</div>
@else
    @php $conData = $candidatos->filter(fn($c) => !is_null($c['compat'])); @endphp
    <p class="section-title">Ranking · {{ $inviteSel->cargo }} <span style="color:var(--texto-3); font-weight:500; text-transform:none; letter-spacing:0;">· {{ $candidatos->count() }} candidato(s)</span></p>

    @foreach($candidatos as $i => $c)
        @php
            $e = $c['evaluado']; $r = $c['reporte']; $compat = $c['compat'];
            $u = $e->user;
            $color = is_null($compat) ? 'var(--texto-3)' : ($compat >= 75 ? 'var(--verde)' : ($compat >= 50 ? 'var(--amarillo-dark)' : 'var(--rojo)'));
            $esTop = !is_null($compat) && $i < 3 && $conData->isNotEmpty();
            $rank = $i + 1;
        @endphp
        <div class="card" style="border-left:4px solid {{ $color }};">
            <div style="display:flex; gap:1.25rem; align-items:flex-start; flex-wrap:wrap;">
                {{-- Rank + compatibilidad --}}
                <div style="text-align:center; flex:0 0 auto; min-width:74px;">
                    <div style="font-size:0.72rem; color:var(--texto-3); font-weight:700;">#{{ $rank }}</div>
                    @if(is_null($compat))
                        <div style="font-size:0.85rem; color:var(--texto-3); margin-top:0.3rem;">—</div>
                    @else
                        <div style="font-size:2rem; font-weight:700; line-height:1; color:{{ $color }};">{{ $compat }}</div>
                        <div style="font-size:0.68rem; color:var(--texto-3);">/100 compat.</div>
                    @endif
                </div>
                {{-- Info --}}
                <div style="flex:1; min-width:240px;">
                    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                        <span style="font-weight:700; font-size:1rem;">{{ $u->name ?? 'Candidato' }}</span>
                        @if($esTop && $rank === 1)<span class="badge badge-verde">Mejor candidato</span>@elseif($esTop)<span class="badge badge-amarillo">Top {{ $rank }}</span>@endif
                    </div>
                    <div style="font-size:0.8rem; color:var(--texto-3); margin:0.1rem 0 0.6rem;">{{ $e->cargo }} · {{ $e->area }} @if($e->cedula)· {{ $e->tipo_documento ?? 'CC' }} {{ $e->cedula }}@endif</div>

                    @if($r && $r->estado === 'completed')
                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:0.6rem;">
                            <span class="badge badge-gris">Cognitivo: {{ rtrim(rtrim(number_format($r->score_cognitivo, 1), '0'), '.') }}/100</span>
                            @if($r->disc_perfil_dominante)<span class="badge badge-gris">DISC: {{ $r->disc_perfil_dominante }}</span>@endif
                            @if(!is_null($r->puntaje_experiencia))<span class="badge badge-azul">Experiencia: {{ $r->puntaje_experiencia }}/100</span>@endif
                        </div>
                        @if($r->recomendacion_final)
                        <div style="font-size:0.88rem; line-height:1.55; color:var(--texto);"><strong>IA:</strong> {{ Str::limit($r->recomendacion_final, 280) }}</div>
                        @endif
                    @else
                        <span class="badge {{ $r ? 'badge-amarillo' : 'badge-gris' }}">{{ $r ? 'Informe en proceso' : 'Sin informe / sin completar' }}</span>
                    @endif
                </div>
                {{-- Acción --}}
                <div style="flex:0 0 auto;">
                    @if($r)
                        <a href="{{ route('admin.reportes.show', $r) }}" class="btn-secondary" style="padding:.45rem .9rem; font-size:.82rem;">Ver informe</a>
                    @else
                        <a href="{{ route('admin.evaluados.show', $e) }}" class="btn-ghost" style="padding:.45rem .9rem; font-size:.82rem;">Ver evaluado</a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach

    <p style="font-size:0.78rem; color:var(--texto-3); margin-top:0.5rem;">Los candidatos sin informe completado aparecen al final. Genera/abre su informe para calcular la compatibilidad.</p>
@endif

@endsection
