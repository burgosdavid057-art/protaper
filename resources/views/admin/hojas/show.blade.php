@extends('layouts.protaper')
@section('title', $hoja->nombreVisible() . ' — ' . config('portal.modulo'))
@php
    use App\Support\EtiquetasHojaVida as E;
    $guia = (array) $hoja->guia;
@endphp
@section('content')

<div style="margin-bottom:1.25rem;">
    <a href="{{ route('admin.convocatorias.index') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Convocatorias</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <a href="{{ route('admin.convocatorias.show', $convocatoria) }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">{{ $convocatoria->agencia }}</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">Informe</span>
</div>

{{-- Quién es --}}
<div class="card" style="margin-bottom:1.25rem;">
    <div class="hv-cabecera">
        @if($hoja->foto_path)
            <img class="hv-foto" src="{{ route('admin.hojas.foto', $hoja) }}" alt="Foto de la hoja de vida">
        @endif
        <div style="flex:1; min-width:240px;">
            <h1 style="font-size:1.35rem; font-weight:900; letter-spacing:-0.02em; margin:0;">{{ $hoja->nombreVisible() }}</h1>
            <div style="display:flex; gap:0.4rem; flex-wrap:wrap; margin-top:0.4rem;">
                {!! E::badge(E::ESTADO, $hoja->estado) !!}
                <span class="badge badge-gris">{{ $hoja->origen === 'link' ? 'Llegó por el link' : 'Carga en lote' }}</span>
            </div>
            <dl class="hv-datos">
                <div><dt>Documento</dt><dd>{{ $hoja->documento ?: '—' }}</dd></div>
                <div><dt>Correo</dt><dd>{{ $hoja->correo ?: '—' }}</dd></div>
                <div><dt>Celular</dt><dd>{{ $hoja->celular ?: '—' }}</dd></div>
                <div><dt>Semestre / nivel</dt><dd>{{ $hoja->semestre ?: '—' }}{{ $hoja->nivel_practica ? ' · Nivel ' . $hoja->nivel_practica : '' }}</dd></div>
                <div><dt>Archivo</dt><dd>{{ $hoja->archivo_nombre }}</dd></div>
            </dl>
        </div>
        <div style="display:flex; flex-direction:column; gap:0.5rem;" class="no-print">
            <a href="{{ route('admin.hojas.archivo', $hoja) }}" class="btn-secondary" style="text-decoration:none; text-align:center;">Descargar hoja de vida</a>
            <form method="POST" action="{{ route('admin.hojas.reanalizar', $hoja) }}"
                  onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Analizando…';">
                @csrf
                <button type="submit" class="btn-secondary" style="width:100%;">Reanalizar</button>
            </form>
            <button type="button" class="btn-ghost" onclick="window.print()">Imprimir</button>
        </div>
    </div>
</div>

@if(! $hoja->analizada())
    <div class="alert {{ $hoja->estado === 'fallida' ? 'alert-error' : 'alert-info' }}">
        @if($hoja->estado === 'fallida')
            No se pudo analizar esta hoja de vida: {{ $hoja->error }}
        @else
            Esta hoja de vida está en cola. Abre la convocatoria para que el análisis avance.
        @endif
    </div>
@else

{{-- Veredicto --}}
<div class="card" style="margin-bottom:1.25rem; border-top:4px solid {{ E::colorPuntaje($hoja->puntaje_total) }};">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
        <div>
            <p class="section-title" style="margin-bottom:0.35rem;">Veredicto para {{ $convocatoria->agencia }}</p>
            <div style="display:flex; gap:0.4rem; flex-wrap:wrap; align-items:center;">
                <span class="badge {{ E::VEREDICTO[$hoja->veredicto][1] ?? 'badge-gris' }}" style="font-size:0.95rem; padding:0.35rem 0.75rem;">{{ E::texto(E::VEREDICTO, $hoja->veredicto) }}</span>
                {!! E::badge(E::BANDA, $hoja->banda) !!}
            </div>
        </div>
        @if($puesto)
        <div style="text-align:right;">
            <div class="puntaje-num">{{ $puesto }}<small> de {{ $total }}</small></div>
            <div style="font-size:0.75rem; color:var(--texto-2);">puesto en la convocatoria</div>
        </div>
        @endif
    </div>

    @if($hoja->falla_excluyente)
        <div class="alert alert-error" style="margin:1rem 0 0;">No cumple al menos un requisito excluyente de la agencia (ver abajo). Por eso queda como «No se ajusta» sin importar el puntaje.</div>
    @endif

    <div class="puntajes">
        @foreach([['Total', $hoja->puntaje_total], ['Perfil de la agencia', $hoja->puntaje_perfil], ['Instructivo de hoja de vida', $hoja->puntaje_guia]] as [$etiqueta, $valor])
        <div>
            <div style="font-size:0.75rem; color:var(--texto-2); font-weight:700; text-transform:uppercase; letter-spacing:0.04em;">{{ $etiqueta }}</div>
            <div class="puntaje-num" style="color:{{ E::colorPuntaje($valor) }};">{{ $valor ?? '—' }}<small>/100</small></div>
            <div class="progress-bar" style="margin-top:0.4rem;"><div class="progress-bar-fill" style="width:{{ (int) $valor }}%;"></div></div>
        </div>
        @endforeach
    </div>

    @if($hoja->resumen)
        <p style="font-size:0.92rem; line-height:1.6; margin:1.1rem 0 0;">{{ $hoja->resumen }}</p>
    @endif
</div>

{{-- Perfil de la agencia --}}
<div class="card" style="padding:0; overflow:hidden; margin-bottom:1.25rem;">
    <div style="padding:1rem 1.25rem 0;">
        <p class="section-title">Ajuste al perfil que busca la agencia</p>
    </div>
    <div class="table-wrap">
    <table class="tabla tabla-criterios">
        <thead><tr><th>Requisito</th><th style="width:120px;">Resultado</th><th>Evidencia en la hoja de vida</th></tr></thead>
        <tbody>
            @foreach((array) $hoja->perfil as $r)
            <tr>
                <td style="font-weight:600;">{{ $r['requisito'] }} @if(($r['tipo'] ?? '') === 'deseable')<span class="badge badge-gris">Deseable</span>@endif</td>
                <td>{!! E::badge(E::CRITERIO, $r['estado']) !!}</td>
                <td class="evid">{{ $r['evidencia'] }}</td>
            </tr>
            @endforeach
            @foreach((array) $hoja->excluyentes as $r)
            <tr>
                <td style="font-weight:600;">{{ $r['requisito'] }} <span class="badge badge-gris">Excluyente</span></td>
                <td>
                    @if($r['cumple'] === true) <span class="badge badge-verde">Cumple</span>
                    @elseif($r['cumple'] === false) <span class="badge badge-rojo">No cumple</span>
                    @else <span class="badge badge-gris">Revisar</span>
                    @endif
                </td>
                <td class="evid">{{ $r['evidencia'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>

{{-- Instructivo --}}
<div class="card" style="padding:0; overflow:hidden; margin-bottom:1.25rem;">
    <div style="padding:1rem 1.25rem 0;">
        <p class="section-title">Cumplimiento del instructivo de hoja de vida</p>
    </div>
    <div class="table-wrap">
    <table class="tabla tabla-criterios">
        <thead><tr><th>Criterio</th><th style="width:130px;">Resultado</th><th>Evidencia</th></tr></thead>
        <tbody>
            @foreach($criterios as $clave => $c)
            @php $g = $guia[$clave] ?? ['estado' => 'no_verificable', 'evidencia' => '—', 'fuente' => 'regla']; @endphp
            <tr>
                <td>
                    <div style="font-weight:600;">{{ $c['nombre'] }}</div>
                    <div style="font-size:0.72rem; color:var(--texto-3);">Peso {{ $c['peso'] }} · {{ E::FUENTE[$g['fuente'] ?? 'ia'] ?? '' }}</div>
                </td>
                <td>{!! E::badge(E::CRITERIO, $g['estado']) !!}</td>
                <td class="evid">{{ $g['evidencia'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>

{{-- Fortalezas, mejoras y alertas --}}
<div class="card listas" style="margin-bottom:1.25rem;">
    <div>
        <p class="section-title">Fortalezas frente a la agencia</p>
        @if($hoja->fortalezas)<ul>@foreach($hoja->fortalezas as $i)<li>{{ $i }}</li>@endforeach</ul>
        @else<p style="font-size:0.85rem; color:var(--texto-3);">—</p>@endif
    </div>
    <div>
        <p class="section-title">Qué corregir en la hoja de vida</p>
        @if($hoja->mejoras)<ul>@foreach($hoja->mejoras as $i)<li>{{ $i }}</li>@endforeach</ul>
        @else<p style="font-size:0.85rem; color:var(--texto-3);">—</p>@endif
    </div>
    <div>
        <p class="section-title">Alertas</p>
        @if($hoja->alertas)<ul>@foreach($hoja->alertas as $i)<li>{{ $i }}</li>@endforeach</ul>
        @else<p style="font-size:0.85rem; color:var(--texto-3);">Sin alertas.</p>@endif
    </div>
</div>

<p style="font-size:0.76rem; color:var(--texto-2); line-height:1.6;">
    <strong>Cómo se calcula.</strong> La IA lee la hoja de vida y dice, criterio por criterio, si cumple y con qué evidencia;
    los números salen de esas respuestas con los pesos del instructivo (cumple = 100 %, parcial = 50 %, no cumple = 0 %;
    lo no verificable no cuenta). Total = perfil de la agencia × {{ 100 - $convocatoria->peso_guia }} % + instructivo × {{ $convocatoria->peso_guia }} %.
    Los datos de contacto se ocultan antes de enviar el texto a la IA. Analizada el {{ $hoja->analizada_at?->format('d/m/Y H:i') }}{{ $hoja->modelo ? ' con ' . $hoja->modelo : '' }}.
    Es un apoyo para decidir: la decisión final es de la coordinación y la agencia.
</p>
@endif

<form method="POST" action="{{ route('admin.hojas.destroy', $hoja) }}" style="text-align:right; margin-top:1rem;" class="no-print"
      onsubmit="return confirm(@js('¿Eliminar la hoja de vida de ' . $hoja->nombreVisible() . '? Se borra también el archivo.'));">
    @csrf
    @method('DELETE')
    <button type="submit" class="badge badge-rojo" style="border:none; cursor:pointer; font-family:inherit;">Eliminar hoja de vida</button>
</form>
@endsection
