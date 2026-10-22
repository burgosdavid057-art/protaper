@extends('layouts.protaper')
@section('title', 'Postulación — ' . $convocatoria->agencia)
@php
    $criterios = (array) config('hojas_vida.criterios_guia');
    $maxMb = (int) (config('hojas_vida.archivo.max_kb') / 1024);
@endphp
@section('content')
<div class="post">

    <div class="card" style="margin-bottom:1.25rem;">
        <p class="section-title">Postulación a práctica profesional</p>
        <h1 style="font-size:1.35rem; font-weight:900; letter-spacing:-0.02em; margin:0;">{{ $convocatoria->agencia }}</h1>
        <p style="font-size:0.88rem; color:var(--texto-2); margin:0.25rem 0 0;">
            {{ $convocatoria->cargo ? $convocatoria->cargo . ' · ' : '' }}{{ $convocatoria->nombreAmbito() }}{{ $convocatoria->periodo ? ' · ' . $convocatoria->periodo : '' }}
        </p>
        @if($convocatoria->descripcion)
            <p style="font-size:0.88rem; margin:0.85rem 0 0; white-space:pre-line;">{{ $convocatoria->descripcion }}</p>
        @endif
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
        <p class="section-title">Antes de enviar, revisa tu hoja de vida</p>
        <p style="font-size:0.82rem; color:var(--texto-2); margin:-0.3rem 0 0.75rem;">Se evalúa con el instructivo de hoja de vida de la Facultad:</p>
        <ul class="post-check">
            @foreach($criterios as $c)<li>{{ $c['nombre'] }}</li>@endforeach
        </ul>
    </div>

    <div class="card">
        <form id="formPostulacion" method="POST" action="{{ route('postulacion.store', ['token' => $convocatoria->token]) }}" enctype="multipart/form-data" novalidate>
            @csrf
            <div id="errorGeneral" class="alert alert-error" style="display:none;"></div>

            <div style="display:grid; gap:1rem;">
                <div>
                    <label class="form-label" for="nombre">Nombre completo <span style="color:var(--rojo);">*</span></label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="150" class="form-input" autocomplete="name" required>
                    <p class="form-error" data-error="nombre">@error('nombre'){{ $message }}@enderror</p>
                </div>
                <div class="post-grid">
                    <div>
                        <label class="form-label" for="documento">Documento de identidad <span style="color:var(--rojo);">*</span></label>
                        <input type="text" id="documento" name="documento" value="{{ old('documento') }}" inputmode="numeric" maxlength="15" class="form-input" placeholder="Solo números" required>
                        <p class="form-error" data-error="documento">@error('documento'){{ $message }}@enderror</p>
                    </div>
                    <div>
                        <label class="form-label" for="celular">Celular <span style="color:var(--rojo);">*</span></label>
                        <input type="tel" id="celular" name="celular" value="{{ old('celular') }}" maxlength="20" class="form-input" autocomplete="tel" required>
                        <p class="form-error" data-error="celular">@error('celular'){{ $message }}@enderror</p>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="correo">Correo institucional <span style="color:var(--rojo);">*</span></label>
                    <input type="email" id="correo" name="correo" value="{{ old('correo') }}" maxlength="150" class="form-input" autocomplete="email" required>
                    <p class="form-error" data-error="correo">@error('correo'){{ $message }}@enderror</p>
                </div>
                <div class="post-grid">
                    <div>
                        <label class="form-label" for="semestre">Semestre que cursará en la práctica <span style="color:var(--rojo);">*</span></label>
                        <input type="number" id="semestre" name="semestre" value="{{ old('semestre') }}" min="1" max="12" class="form-input" required>
                        <p class="form-error" data-error="semestre">@error('semestre'){{ $message }}@enderror</p>
                    </div>
                    <div>
                        <label class="form-label" for="nivel">Nivel de práctica <span style="color:var(--rojo);">*</span></label>
                        <select id="nivel" name="nivel" class="form-input" required>
                            <option value="">Elige…</option>
                            <option value="I" @selected(old('nivel') === 'I')>Nivel I</option>
                            <option value="II" @selected(old('nivel') === 'II')>Nivel II</option>
                        </select>
                        <p class="form-error" data-error="nivel">@error('nivel'){{ $message }}@enderror</p>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="archivo">Hoja de vida (PDF o Word, máx. {{ $maxMb }} MB) <span style="color:var(--rojo);">*</span></label>
                    <input type="file" id="archivo" name="archivo" accept=".pdf,.docx" class="form-input" required>
                    <p style="font-size:0.76rem; color:var(--texto-2); margin:0.3rem 0 0;">Nómbrala como pide el instructivo: «HV. APELLIDOS NOMBRES ({{ $convocatoria->periodo ?: now()->year . '-' . (now()->month >= 7 ? 2 : 1) }})».</p>
                    <p class="form-error" data-error="archivo">@error('archivo'){{ $message }}@enderror</p>
                </div>

                <label style="display:flex; gap:0.6rem; align-items:flex-start; font-size:0.82rem; line-height:1.5; cursor:pointer;">
                    <input type="checkbox" name="consentimiento" value="1" @checked(old('consentimiento')) style="margin-top:3px;" required>
                    <span>
                        Autorizo a <strong>{{ config('portal.responsable_datos') }}</strong> a tratar mis datos personales y mi hoja de vida
                        para este proceso de selección de prácticas, incluido su análisis con herramientas de inteligencia artificial
                        de un proveedor externo (con servidores fuera de Colombia, sin enviarle mis datos de contacto),
                        y a compartirlos con la agencia de práctica, conforme a la Ley 1581 de 2012.
                    </span>
                </label>
                <p class="form-error" data-error="consentimiento">@error('consentimiento'){{ $message }}@enderror</p>

                <button type="submit" class="btn-primary btn-block" id="btnEnviar">Enviar hoja de vida</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Envío por fetch: si algo no valida, los errores salen junto a cada campo
    // y el archivo elegido NO se pierde (con un envío normal habría que volver a adjuntarlo).
    var form = document.getElementById('formPostulacion');
    var boton = document.getElementById('btnEnviar');
    var general = document.getElementById('errorGeneral');

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        form.querySelectorAll('[data-error]').forEach(function (p) { p.textContent = ''; });
        form.querySelectorAll('.has-error').forEach(function (i) { i.classList.remove('has-error'); });
        general.style.display = 'none';
        boton.disabled = true; boton.textContent = 'Enviando…';

        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { status: r.status, j: j }; }); })
            .then(function (res) {
                if (res.status < 300 && res.j.redirect) { window.location.href = res.j.redirect; return; }
                var errores = res.j.errors || {};
                var primero = null;
                Object.keys(errores).forEach(function (campo) {
                    var p = form.querySelector('[data-error="' + campo + '"]');
                    if (p) { p.textContent = errores[campo][0]; }
                    var input = form.querySelector('[name="' + campo + '"]');
                    if (input) { input.classList.add('has-error'); primero = primero || input; }
                });
                if (!Object.keys(errores).length) {
                    general.textContent = res.status === 429 ? 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.' : (res.j.message || 'No se pudo enviar. Inténtalo de nuevo.');
                    general.style.display = '';
                }
                if (primero) { primero.focus(); }
                boton.disabled = false; boton.textContent = 'Enviar hoja de vida';
            })
            .catch(function () {
                general.textContent = 'No se pudo conectar. Revisa tu internet e inténtalo de nuevo.';
                general.style.display = '';
                boton.disabled = false; boton.textContent = 'Enviar hoja de vida';
            });
    });
})();
</script>
@endpush
