@extends('layouts.protaper')
@section('title', $cuestionario->nombre . ' — Cuestionario')
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:1.5rem; gap:1rem; flex-wrap:wrap;">
    <div>
        <a href="{{ route('admin.cuestionarios') }}" style="font-size:0.8rem; color:var(--texto-3); text-decoration:none;">Cuestionarios</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto-2); font-weight:600;">{{ $cuestionario->tipoLabel() }}</span>
        <h1 class="page-title" style="margin:0.25rem 0 0;">{{ $cuestionario->nombre }}</h1>
    </div>
    @php $conRespuestas = \App\Services\CuestionarioArchivo::tieneRespuestas($cuestionario); @endphp
    @if($conRespuestas)
        {{-- con respuestas no se agregan ítems: se corrige en una versión nueva --}}
    @elseif($cuestionario->tipo === 'cognitivo')
        <a href="{{ route('admin.cuestionarios.preguntas.create', $cuestionario) }}" class="btn-primary">+ Agregar pregunta</a>
    @elseif($cuestionario->tipo === 'disc')
        <a href="{{ route('admin.cuestionarios.bloques.create', $cuestionario) }}" class="btn-primary">+ Agregar bloque</a>
    @else
        <a href="{{ route('admin.cuestionarios.situaciones.create', $cuestionario) }}" class="btn-primary">+ Agregar situación</a>
    @endif
</div>

{{-- Archivo y versiones --}}
<div class="card cuest-version" style="margin-bottom:1.5rem;">
    <div class="cuest-version-info">
        <strong>Versión {{ $cuestionario->version ?? 1 }}</strong>
        @if($cuestionario->version_de_id)
            · viene de <a href="{{ route('admin.cuestionarios.show', $cuestionario->version_de_id) }}">la versión 1</a>
        @endif
        @if($conRespuestas)
            <p>Ya hay candidatos que lo respondieron, así que sus preguntas no se editan: los resultados dejarían de ser comparables. Para corregirlo, crea una versión nueva (los informes anteriores siguen mostrando esta).</p>
        @else
            <p>Todavía nadie lo ha respondido: puedes corregirlo aquí mismo.</p>
        @endif
    </div>
    <div class="cuest-version-acciones">
        <a href="{{ route('admin.cuestionarios.exportar', $cuestionario) }}" class="btn-secondary">Exportar CSV</a>
        <a href="{{ route('admin.cuestionarios.importar', ['version_de' => $cuestionario->id]) }}" class="btn-secondary">Versión nueva desde archivo</a>
        <form method="POST" action="{{ route('admin.cuestionarios.version', $cuestionario) }}" class="cuest-version-form">
            @csrf
            <label><input type="checkbox" name="usar_en_procesos" value="1" checked> Usarla en los procesos que tienen esta</label>
            <button type="submit" class="btn-primary">Crear versión nueva</button>
        </form>
    </div>
</div>

{{-- Renombrar / activar --}}
<div class="card" style="margin-bottom:1.5rem;">
    <form method="POST" action="{{ route('admin.cuestionarios.update', $cuestionario) }}" style="display:flex; gap:0.75rem; align-items:flex-end; flex-wrap:wrap;">
        @csrf @method('PUT')
        <div class="form-group" style="margin:0; flex:1 1 280px;">
            <label class="form-label">Nombre</label>
            <input type="text" name="nombre" value="{{ old('nombre', $cuestionario->nombre) }}" class="form-input" required>
        </div>
        <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.88rem; padding-bottom:0.55rem;">
            <input type="checkbox" name="activo" value="1" @checked($cuestionario->activo)> Activo
        </label>
        <button type="submit" class="btn-secondary" style="margin-bottom:0;">Guardar</button>
    </form>
</div>

@if($cuestionario->tipo === 'cognitivo')

    @if($cuestionario->preguntasCognitivo->isEmpty())
        <div class="card" style="text-align:center; color:var(--texto-3); padding:2.5rem;">
            Este cuestionario aún no tiene preguntas.
            <div style="margin-top:0.9rem;"><a href="{{ route('admin.cuestionarios.preguntas.create', $cuestionario) }}" class="btn-primary">+ Agregar la primera pregunta</a></div>
        </div>
    @else
        @foreach($cuestionario->preguntasCognitivo as $p)
        <div class="card" style="margin-bottom:1rem;">
            <div style="display:flex; justify-content:space-between; gap:1rem; align-items:flex-start;">
                <div style="flex:1; min-width:0;">
                    <div style="font-size:0.72rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; color:var(--texto-3); margin-bottom:0.3rem;">
                        Pregunta {{ $loop->iteration }}@if($p->categoria) · {{ $p->categoria }} @endif
                    </div>
                    <div style="font-weight:600; margin-bottom:0.75rem;">{{ $p->enunciado }}</div>
                    <div style="display:grid; gap:0.35rem;">
                        @foreach($p->opciones() as $letra => $texto)
                        <div style="display:flex; gap:0.5rem; align-items:center; font-size:0.9rem; {{ $p->respuesta_correcta === $letra ? 'color:var(--verde-dark); font-weight:600;' : 'color:var(--texto-2);' }}">
                            <span style="font-weight:700;">{{ $letra }}.</span> {{ $texto }}
                            @if($p->respuesta_correcta === $letra)<span class="badge badge-verde" style="margin-left:0.2rem;">Correcta</span>@endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @unless($conRespuestas)
                <div style="display:flex; gap:0.4rem; flex:0 0 auto;">
                    <a href="{{ route('admin.cuestionarios.preguntas.edit', [$cuestionario, $p]) }}" class="badge badge-gris" style="text-decoration:none;">Editar</a>
                    <form method="POST" action="{{ route('admin.cuestionarios.preguntas.destroy', [$cuestionario, $p]) }}" style="display:inline;"
                        onsubmit="return confirm('¿Eliminar esta pregunta?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="badge badge-rojo" style="border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
                    </form>
                </div>
                @endunless
            </div>
        </div>
        @endforeach
    @endif

@elseif($cuestionario->tipo === 'disc')

    @if($cuestionario->bloquesDisc->isEmpty())
        <div class="card" style="text-align:center; color:var(--texto-3); padding:2.5rem;">
            Este cuestionario aún no tiene bloques.
            <div style="margin-top:0.9rem;"><a href="{{ route('admin.cuestionarios.bloques.create', $cuestionario) }}" class="btn-primary">+ Agregar el primer bloque</a></div>
        </div>
    @else
        @foreach($cuestionario->bloquesDisc as $b)
        <div class="card" style="margin-bottom:1rem;">
            <div style="display:flex; justify-content:space-between; gap:1rem; align-items:flex-start;">
                <div style="flex:1; min-width:0;">
                    <div style="font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:var(--texto-3); margin-bottom:0.5rem;">Bloque {{ $loop->iteration }}</div>
                    <div style="display:grid; gap:0.3rem;">
                        @foreach($b->palabras as $pal)
                        <div style="display:flex; gap:0.5rem; align-items:center; font-size:0.9rem;">
                            <span class="badge badge-gris" style="width:1.6rem; justify-content:center;">{{ $pal->eje }}</span>
                            <span>{{ $pal->palabra }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @unless($conRespuestas)
                <div style="display:flex; gap:0.4rem; flex:0 0 auto;">
                    <a href="{{ route('admin.cuestionarios.bloques.edit', [$cuestionario, $b]) }}" class="badge badge-gris" style="text-decoration:none;">Editar</a>
                    <form method="POST" action="{{ route('admin.cuestionarios.bloques.destroy', [$cuestionario, $b]) }}" style="display:inline;"
                        onsubmit="return confirm('¿Eliminar este bloque?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="badge badge-rojo" style="border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
                    </form>
                </div>
                @endunless
            </div>
        </div>
        @endforeach
    @endif

@else

    @if($cuestionario->situaciones->isEmpty())
        <div class="card" style="text-align:center; color:var(--texto-3); padding:2.5rem;">
            Este cuestionario aún no tiene situaciones.
            <div style="margin-top:0.9rem;"><a href="{{ route('admin.cuestionarios.situaciones.create', $cuestionario) }}" class="btn-primary">+ Agregar la primera situación</a></div>
        </div>
    @else
        @foreach($cuestionario->situaciones as $s)
        <div class="card" style="margin-bottom:1rem;">
            <div style="display:flex; justify-content:space-between; gap:1rem; align-items:flex-start;">
                <div style="flex:1; min-width:0;">
                    <div style="font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:0.05em; color:var(--texto-3); margin-bottom:0.3rem;">Situación {{ $loop->iteration }}</div>
                    <div style="font-weight:600; margin-bottom:0.6rem;">{{ $s->enunciado }}</div>
                    <div style="display:grid; gap:0.3rem;">
                        @foreach($s->opciones as $o)
                        <div style="font-size:0.9rem; color:var(--texto-2);">
                            <strong>{{ $o->letra }}.</strong> {{ $o->texto }}
                            <span class="badge badge-gris" style="margin-left:0.3rem;">{{ $o->rasgo_personalidad }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @unless($conRespuestas)
                <div style="display:flex; gap:0.4rem; flex:0 0 auto;">
                    <a href="{{ route('admin.cuestionarios.situaciones.edit', [$cuestionario, $s]) }}" class="badge badge-gris" style="text-decoration:none;">Editar</a>
                    <form method="POST" action="{{ route('admin.cuestionarios.situaciones.destroy', [$cuestionario, $s]) }}" style="display:inline;"
                        onsubmit="return confirm('¿Eliminar esta situación?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="badge badge-rojo" style="border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
                    </form>
                </div>
                @endunless
            </div>
        </div>
        @endforeach
    @endif

@endif

@endsection
