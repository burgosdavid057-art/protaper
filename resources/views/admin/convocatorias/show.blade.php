@extends('layouts.protaper')
@section('title', $convocatoria->agencia . ' — ' . config('portal.modulo'))
@php
    use App\Support\EtiquetasHojaVida as E;
    $total = $hojas->count();
    $analizadas = $hojas->where('estado', 'analizada')->count();
@endphp
@section('content')

<div style="display:flex; justify-content:space-between; align-items:flex-end; gap:1rem; flex-wrap:wrap; margin-bottom:1.25rem;">
    <div>
        <a href="{{ route('admin.convocatorias.index') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Convocatorias</a>
        <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
        <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">{{ $convocatoria->agencia }}</span>
        <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">{{ $convocatoria->agencia }}</h1>
        <p style="font-size:0.88rem; color:var(--texto-2); margin:0.2rem 0 0;">
            {{ $convocatoria->cargo ? $convocatoria->cargo . ' · ' : '' }}{{ $convocatoria->nombreAmbito() }}{{ $convocatoria->periodo ? ' · ' . $convocatoria->periodo : '' }}
        </p>
    </div>
    <div class="hv-acciones">
        @if($analizadas)
            <a href="{{ route('admin.convocatorias.informe', $convocatoria) }}" class="btn-primary" style="text-decoration:none;">Informe para la agencia</a>
        @endif
        <a href="{{ route('admin.convocatorias.edit', $convocatoria) }}" class="btn-secondary" style="text-decoration:none;">Editar perfil</a>
        @if($total)
        <form method="POST" action="{{ route('admin.convocatorias.reanalizar', $convocatoria) }}"
              onsubmit="return confirm(@js('Se volverán a analizar todas las hojas de vida con el perfil actual. ¿Continuar?'));">
            @csrf
            <button type="submit" class="btn-secondary">Reanalizar todas</button>
        </form>
        @endif
    </div>
</div>

{{-- Cifras --}}
<div class="grid-4" style="margin-bottom:1.25rem;">
    <div class="stat-card"><div class="stat-label">Hojas de vida</div><div class="stat-value">{{ $total }}</div></div>
    <div class="stat-card"><div class="stat-label">Analizadas</div><div class="stat-value" id="cifraAnalizadas">{{ $analizadas }}</div></div>
    <div class="stat-card"><div class="stat-label">En cola</div><div class="stat-value" id="cifraCola">{{ $enCola }}</div></div>
    <div class="stat-card"><div class="stat-label">No se pudieron analizar</div><div class="stat-value">{{ $fallidas->count() }}</div></div>
</div>

<div class="grid-2" style="margin-bottom:1.25rem; align-items:start;">
    {{-- Carga en lote --}}
    <div class="card">
        <p class="section-title">Subir hojas de vida</p>
        <label class="hv-drop" id="zonaCarga" for="archivosHv">
            <strong>Arrastra aquí las hojas de vida o haz clic para elegirlas</strong>
            <span>PDF o Word (.docx), hasta {{ (int) (config('hojas_vida.archivo.max_kb') / 1024) }} MB cada una. Puedes subir varias a la vez.</span>
        </label>
        <input type="file" id="archivosHv" multiple accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" hidden>
        <label style="display:flex; gap:0.5rem; align-items:flex-start; font-size:0.78rem; color:var(--texto-2); margin-top:0.75rem; cursor:pointer;">
            <input type="checkbox" id="autorizadoCarga" style="margin-top:2px;">
            <span>Confirmo que la coordinación cuenta con la autorización de estos estudiantes para tratar sus hojas de vida en este proceso,
                incluido su análisis con inteligencia artificial de un proveedor externo (Ley 1581 de 2012).</span>
        </label>
        <ul class="hv-cola" id="colaCarga"></ul>
    </div>

    {{-- Link para estudiantes --}}
    <div class="card">
        <p class="section-title">Link para los estudiantes</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin:0 0 0.75rem;">
            Cada estudiante abre el link, deja sus datos, autoriza el tratamiento de datos y sube su hoja de vida.
            No ve el análisis.
        </p>
        <div class="hv-link">
            <input type="text" class="form-input" id="linkConvocatoria" value="{{ $convocatoria->url() }}" readonly>
            <button type="button" class="btn-secondary" id="copiarLink">Copiar</button>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; margin-top:0.75rem;">
            <span class="badge {{ $convocatoria->link_activo ? 'badge-verde' : 'badge-gris' }}">{{ $convocatoria->link_activo ? 'Abierto' : 'Cerrado' }}</span>
            <form method="POST" action="{{ route('admin.convocatorias.link', $convocatoria) }}">
                @csrf
                <button type="submit" class="btn-ghost" style="font-size:0.8rem;">{{ $convocatoria->link_activo ? 'Cerrar link' : 'Abrir link' }}</button>
            </form>
        </div>
    </div>
</div>

{{-- Progreso del análisis --}}
<div class="card" id="panelAnalisis" style="margin-bottom:1.25rem; {{ $enCola ? '' : 'display:none;' }}">
    <div style="display:flex; justify-content:space-between; align-items:baseline; gap:1rem; flex-wrap:wrap;">
        <p class="section-title" style="margin:0;">Analizando hojas de vida</p>
        <span class="mini" id="estadoAnalisis">Preparando…</span>
    </div>
    <div class="progress-bar" style="margin:0.75rem 0;"><div class="progress-bar-fill" id="barraAnalisis" style="width:0%;"></div></div>
    <p class="mini" style="margin:0;">
        La IA lee una hoja de vida a la vez. Deja esta pestaña abierta; al terminar, la página se actualiza sola con la terna.
    </p>
    <ul class="hv-cola" id="logAnalisis"></ul>
</div>

{{-- Terna --}}
@if($analizadas)
<div class="card" style="margin-bottom:1.25rem;">
    <p class="section-title">Terna para la agencia</p>
    <p style="font-size:0.82rem; color:var(--texto-2); margin:-0.35rem 0 1rem;">
        Ordenadas por cercanía al perfil de la agencia, en relación con las {{ $analizadas }} hojas de vida analizadas.
        La etiqueta de ajuste dice qué tan buena es cada una en términos absolutos.
    </p>
    <div class="terna">
        @foreach(['mejores', 'intermedias', 'lejanas'] as $g)
        <div class="terna-col">
            <h3>{{ E::GRUPO[$g][0] }}</h3>
            <p>{{ E::GRUPO[$g][2] }}</p>
            @forelse($terna[$g] as $h)
            <a class="terna-item" href="{{ route('admin.hojas.show', $h) }}">
                <div class="fila">
                    <span class="nombre">{{ $h->nombreVisible() }}</span>
                    <span class="puntaje" style="color:{{ E::colorPuntaje($h->puntaje_total) }};">{{ $h->puntaje_total }}</span>
                </div>
                <div style="display:flex; gap:0.35rem; flex-wrap:wrap; margin-top:0.35rem;">
                    {!! E::badge(E::BANDA, $h->banda) !!}
                    @if($h->falla_excluyente)<span class="badge badge-rojo">No cumple un excluyente</span>@endif
                </div>
                <div class="mini" style="margin-top:0.35rem;">Perfil {{ $h->puntaje_perfil ?? '—' }} · Guía {{ $h->puntaje_guia ?? '—' }}</div>
                @if($h->resumen)<p class="resumen">{{ $h->resumen }}</p>@endif
            </a>
            @empty
            <div class="terna-vacio">Sin hojas de vida en este grupo.</div>
            @endforelse
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Ranking completo --}}
<div class="card" style="padding:0; overflow:hidden; margin-bottom:1.25rem;">
    <div style="padding:1rem 1.25rem 0;"><p class="section-title">Todas las hojas de vida</p></div>
    <div class="table-wrap">
    <table class="tabla">
        <thead>
            <tr>
                <th style="text-align:center;">#</th>
                <th>Estudiante</th>
                <th style="text-align:center;">Total</th>
                <th style="text-align:center;">Perfil</th>
                <th style="text-align:center;">Guía</th>
                <th>Resultado</th>
                <th style="text-align:center;"></th>
            </tr>
        </thead>
        <tbody>
            @php $puesto = 0; @endphp
            @foreach($terna['ranking'] as $h)
            @php $puesto++; @endphp
            <tr>
                <td style="text-align:center; font-weight:800;">{{ $puesto }}</td>
                <td>
                    <div style="font-weight:600; font-size:0.88rem;">{{ $h->nombreVisible() }}</div>
                    <div class="mini">{{ $h->origen === 'link' ? 'Por el link' : 'Carga en lote' }}{{ $h->semestre ? ' · Semestre ' . $h->semestre : '' }}</div>
                </td>
                <td style="text-align:center; font-weight:800; color:{{ E::colorPuntaje($h->puntaje_total) }};">{{ $h->puntaje_total }}</td>
                <td style="text-align:center;">{{ $h->puntaje_perfil ?? '—' }}</td>
                <td style="text-align:center;">{{ $h->puntaje_guia ?? '—' }}</td>
                <td>
                    {!! E::badge(E::VEREDICTO, $h->veredicto) !!}
                    @if(isset($grupoDe[$h->id]))
                        <div class="mini" style="margin-top:0.2rem;">{{ E::GRUPO[$grupoDe[$h->id]][0] }}</div>
                    @endif
                </td>
                <td style="text-align:center;"><a href="{{ route('admin.hojas.show', $h) }}" class="badge badge-amarillo" style="text-decoration:none;">Informe</a></td>
            </tr>
            @endforeach

            {{-- Las que aún no tienen resultado van al final, con su estado. --}}
            @foreach($hojas->where('estado', '!=', 'analizada') as $h)
            <tr>
                <td style="text-align:center; color:var(--texto-3);">—</td>
                <td>
                    <div style="font-weight:600; font-size:0.88rem;">{{ $h->nombreVisible() }}</div>
                    <div class="mini">{{ $h->archivo_nombre }}</div>
                </td>
                <td colspan="3" style="text-align:center; color:var(--texto-3);">—</td>
                <td>
                    {!! E::badge(E::ESTADO, $h->estado) !!}
                    @if($h->estado === 'fallida' && $h->error)
                        <div class="mini" style="margin-top:0.2rem; color:var(--rojo);">{{ $h->error }}</div>
                    @endif
                </td>
                <td style="text-align:center;"><a href="{{ route('admin.hojas.show', $h) }}" class="badge badge-gris" style="text-decoration:none;">Ver</a></td>
            </tr>
            @endforeach

            @if($total === 0)
            <tr><td colspan="7" style="text-align:center; color:var(--texto-3); padding:2.5rem;">Aún no hay hojas de vida. Súbelas arriba o comparte el link con los estudiantes.</td></tr>
            @endif
        </tbody>
    </table>
    </div>
</div>

{{-- Perfil con el que se compara --}}
<details class="card" style="margin-bottom:1.25rem;">
    <summary style="cursor:pointer; font-weight:700; font-size:0.92rem;">Perfil con el que se comparan las hojas de vida</summary>
    @if($convocatoria->descripcion)
        <p style="font-size:0.85rem; margin:0.85rem 0 0; white-space:pre-line;">{{ $convocatoria->descripcion }}</p>
    @endif
    <p class="form-label" style="margin:1rem 0 0.35rem;">Requisitos {{ $convocatoria->requisitos ? '' : '(competencias del ámbito según la guía)' }}</p>
    <ol style="margin:0; padding-left:1.2rem; font-size:0.85rem;">
        @foreach($convocatoria->requisitosEfectivos() as $r)<li>{{ $r }}</li>@endforeach
    </ol>
    @if($convocatoria->deseables)
        <p class="form-label" style="margin:1rem 0 0.35rem;">Deseables (pesan la mitad)</p>
        <ol style="margin:0; padding-left:1.2rem; font-size:0.85rem;">
            @foreach($convocatoria->deseables as $r)<li>{{ $r }}</li>@endforeach
        </ol>
    @endif
    @if($convocatoria->excluyentesEfectivos())
        <p class="form-label" style="margin:1rem 0 0.35rem;">Excluyentes</p>
        <ol style="margin:0; padding-left:1.2rem; font-size:0.85rem;">
            @foreach($convocatoria->excluyentesEfectivos() as $r)<li>{{ $r }}</li>@endforeach
        </ol>
    @endif
    <p class="mini" style="margin:1rem 0 0;">
        Puntaje total = perfil de la agencia × {{ 100 - $convocatoria->peso_guia }} % + instructivo de hoja de vida × {{ $convocatoria->peso_guia }} %.
    </p>
</details>

<form method="POST" action="{{ route('admin.convocatorias.destroy', $convocatoria) }}" style="text-align:right;"
      onsubmit="return confirm(@js('¿Eliminar la convocatoria «' . $convocatoria->agencia . '» con sus ' . $total . ' hojas de vida? Se borran también los archivos. No se puede deshacer.'));">
    @csrf
    @method('DELETE')
    <button type="submit" class="badge badge-rojo" style="border:none; cursor:pointer; font-family:inherit;">Eliminar convocatoria</button>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var URL_SUBIR = @js(route('admin.convocatorias.subir', $convocatoria));
    var URL_PROCESAR = @js(route('admin.convocatorias.procesar', $convocatoria));
    var total = {{ $total }};
    var analizadas = {{ $analizadas }};

    // ── Copiar link
    document.getElementById('copiarLink').addEventListener('click', function () {
        var campo = document.getElementById('linkConvocatoria');
        campo.select();
        (navigator.clipboard ? navigator.clipboard.writeText(campo.value) : Promise.reject())
            .catch(function () { document.execCommand('copy'); });
        this.textContent = 'Copiado';
        var b = this; setTimeout(function () { b.textContent = 'Copiar'; }, 1800);
    });

    function fila(lista, texto) {
        var li = document.createElement('li');
        var a = document.createElement('span'); a.textContent = texto;
        var b = document.createElement('span');
        li.appendChild(a); li.appendChild(b);
        lista.insertBefore(li, lista.firstChild);
        return b;
    }

    // ── Carga en lote: un archivo por petición, en orden.
    var zona = document.getElementById('zonaCarga');
    var input = document.getElementById('archivosHv');
    var cola = document.getElementById('colaCarga');
    var subiendo = false;
    var porSubir = [];
    var subidasOk = 0;
    var huboErroresCarga = false;

    var autorizado = document.getElementById('autorizadoCarga');

    function encolar(archivos) {
        if (!autorizado.checked) {
            alert('Antes de subir, confirma que la coordinación tiene la autorización de los estudiantes.');
            autorizado.focus();
            return;
        }
        for (var i = 0; i < archivos.length; i++) { porSubir.push({ archivo: archivos[i], estado: fila(cola, archivos[i].name) }); }
        porSubir.forEach(function (p) { if (!p.estado.textContent) { p.estado.textContent = 'En espera'; } });
        if (!subiendo) { subirSiguiente(); }
    }

    function subirSiguiente() {
        var p = porSubir.shift();
        if (!p) {
            subiendo = false;
            if (subidasOk > 0) { iniciarAnalisis(); }
            return;
        }
        subiendo = true;
        p.estado.textContent = 'Subiendo…';
        var datos = new FormData();
        datos.append('archivo', p.archivo);
        datos.append('autorizado', '1');
        fetch(URL_SUBIR, { method: 'POST', body: datos, headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (res.ok) {
                    p.estado.textContent = '✓ Recibida'; p.estado.className = 'hv-ok';
                    total++; subidasOk++;
                    // Si el análisis ya corre, la toma solo; si no, arranca al final de la carga.
                } else {
                    var msj = res.j.mensaje || (res.j.errors && res.j.errors.archivo && res.j.errors.archivo[0]) || res.j.message || 'No se pudo subir';
                    p.estado.textContent = msj; p.estado.className = 'hv-mal';
                    huboErroresCarga = true;
                }
            })
            .catch(function () { p.estado.textContent = 'Error de conexión'; p.estado.className = 'hv-mal'; huboErroresCarga = true; })
            .then(subirSiguiente);
    }

    zona.addEventListener('dragover', function (e) { e.preventDefault(); zona.classList.add('is-over'); });
    zona.addEventListener('dragleave', function () { zona.classList.remove('is-over'); });
    zona.addEventListener('drop', function (e) { e.preventDefault(); zona.classList.remove('is-over'); encolar(e.dataTransfer.files); });
    input.addEventListener('change', function () { encolar(input.files); input.value = ''; });

    // ── Análisis: una hoja de vida por petición, respetando las pausas de Groq.
    var panel = document.getElementById('panelAnalisis');
    var estado = document.getElementById('estadoAnalisis');
    var barra = document.getElementById('barraAnalisis');
    var log = document.getElementById('logAnalisis');
    var analizando = false;
    var erroresSeguidos = 0;
    var hechasEnEstaVisita = 0;

    function pintar(pendientes) {
        var hechas = Math.max(0, total - pendientes);
        barra.style.width = (total ? Math.round(hechas / total * 100) : 0) + '%';
        document.getElementById('cifraCola').textContent = pendientes;
    }

    function iniciarAnalisis() {
        if (analizando) { return; }
        analizando = true;
        panel.style.display = '';
        paso();
    }

    function paso() {
        estado.textContent = 'Analizando…';
        fetch(URL_PROCESAR, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (j) {
                erroresSeguidos = 0;
                pintar(j.pendientes);
                if (j.hoja && j.esperar === null) {
                    var b = fila(log, j.hoja.nombre);
                    if (j.hoja.estado === 'analizada') {
                        b.textContent = j.hoja.puntaje + '/100'; b.className = 'hv-ok';
                        hechasEnEstaVisita++;
                        document.getElementById('cifraAnalizadas').textContent = ++analizadas;
                    } else if (j.hoja.estado === 'fallida') {
                        b.textContent = j.hoja.error || 'No se pudo analizar'; b.className = 'hv-mal';
                    } else {
                        b.textContent = 'Se reintentará';
                    }
                }
                if (j.esperar !== null) {
                    var s = Math.ceil(j.esperar);
                    estado.textContent = 'La IA pidió una pausa de ' + s + ' s (límite por minuto del plan de Groq)…';
                    setTimeout(paso, s * 1000);
                } else if (j.pendientes > 0) {
                    setTimeout(paso, 400);
                } else {
                    analizando = false;
                    if (hechasEnEstaVisita > 0 && !huboErroresCarga) {
                        estado.textContent = 'Listo. Actualizando…';
                        setTimeout(function () { location.reload(); }, 900);
                    } else {
                        // Hubo archivos rechazados: no se recarga sola para no borrar esos mensajes.
                        estado.innerHTML = 'Listo. <a href="" style="font-weight:700;">Actualizar para ver la terna</a>';
                    }
                }
            })
            .catch(function () {
                // 504 del proxy en un análisis largo, o un corte: el servidor
                // termina igual (ignore_user_abort) y se reintenta.
                if (++erroresSeguidos > 6) {
                    estado.textContent = 'Se perdió la conexión con el servidor. Recarga la página para continuar.';
                    analizando = false;
                    return;
                }
                estado.textContent = 'Reintentando…';
                setTimeout(paso, 5000);
            });
    }

    if ({{ $enCola }} > 0) { iniciarAnalisis(); }
})();
</script>
@endpush
