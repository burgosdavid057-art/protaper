@extends('layouts.protaper')
@section('title', 'Registro — Promesas · Evaluación de Talento')
@push('styles')
<style>
    .reg-chips{ display:flex; flex-direction:column; gap:0.4rem; margin-top:0.5rem; }
    .file-upload-label .fu-icon{ width:34px; height:34px; background:var(--amarillo); border:2px solid var(--negro); border-radius:var(--radio-sm); flex:0 0 auto; }
    .reg-doc.has-files .file-upload-label{ border-style:solid; border-color:var(--verde); background:var(--verde-bg); }

    /* Casillas de disponibilidad como "chips" que se pueden tocar en el celular. */
    .chips-set{ border:0; padding:0; margin:0 0 1rem; }
    .chips-set:last-child{ margin-bottom:0; }
    .chips{ display:flex; flex-wrap:wrap; gap:.45rem; }
    .chip-check{ position:relative; cursor:pointer; }
    .chip-check input{ position:absolute; opacity:0; width:1px; height:1px; }
    .chip-check span{
        display:inline-flex; align-items:center; min-height:38px; padding:0 .85rem;
        border:1px solid var(--borde-fuerte); border-radius:var(--pp-r); background:var(--pt-superficie);
        color:var(--texto); font-size:.85rem; font-weight:600; transition:background .15s, border-color .15s, color .15s;
    }
    .chip-check:hover span{ border-color:var(--pp-red); }
    .chip-check input:checked + span{ background:var(--pp-red-solido); border-color:var(--pp-red-solido); color:#fff; }
    .chip-check input:focus-visible + span{ outline:3px solid var(--pp-foco); outline-offset:2px; }
</style>
@endpush
@section('content')
<div style="max-width:680px; margin:0 auto;">

    <div class="mb-2">
        <a href="{{ route('evaluar.bienvenida', $token) }}" class="btn-ghost" style="font-size:0.78rem;">&larr; Volver a la información</a>
    </div>

    <h1 class="page-title">Registro del participante</h1>
    <p class="page-subtitle">
        Cargo: <strong>{{ $invite->cargo }}</strong> &mdash; Área: <strong>{{ $invite->area }}</strong>
    </p>

    {{-- Banner de errores (poblado por JS) --}}
    <div class="alert alert-error" id="error-banner" style="display:none;">
        <strong>Revisa los siguientes datos:</strong>
        <ul id="error-list" style="margin:0.5rem 0 0; padding-left:1.1rem;"></ul>
    </div>

    <form method="POST" action="{{ route('evaluar.registro.store', $token) }}" enctype="multipart/form-data" id="form-registro">
        @csrf

        {{-- ── Acceso ── --}}
        <div class="card">
            <p class="section-title">Información de acceso</p>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nombre completo *</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-input" maxlength="120" autocomplete="name" required>
                    <span class="form-error" id="err-name"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Correo electrónico *</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-input" required>
                    <span class="form-error" id="err-email"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Contraseña *</label>
                    <input type="password" name="password" class="form-input" required minlength="8">
                    <span class="form-error" id="err-password"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmar contraseña *</label>
                    <input type="password" name="password_confirmation" class="form-input" required>
                    <span class="form-error" id="err-password_confirmation"></span>
                </div>
            </div>
        </div>

        {{-- ── Datos personales y de contacto ── --}}
        <div class="card">
            <p class="section-title">Datos personales y de contacto</p>
            <div class="grid-3">
                <div class="form-group">
                    <label class="form-label">Tipo de documento *</label>
                    <select name="tipo_documento" class="form-input" required>
                        @foreach (\App\Models\Evaluado::TIPOS_DOCUMENTO as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(old('tipo_documento', 'CC') === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <span class="form-error" id="err-tipo_documento"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Número de documento *</label>
                    <input type="text" name="cedula" value="{{ old('cedula') }}" class="form-input" maxlength="15" placeholder="Sin puntos ni espacios" required>
                    <span class="form-error" id="err-cedula"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de expedición del documento *</label>
                    <input type="date" name="fecha_expedicion" value="{{ old('fecha_expedicion') }}" class="form-input" required>
                    <span class="form-error" id="err-fecha_expedicion"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de nacimiento *</label>
                    <input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}" class="form-input" required>
                    <span class="form-error" id="err-fecha_nacimiento"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Teléfono de contacto *</label>
                    <input type="tel" name="telefono" value="{{ old('telefono') }}" class="form-input" inputmode="tel" maxlength="20" placeholder="Ej: 300 123 4567" required>
                    <span class="form-error" id="err-telefono"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Ciudad de residencia *</label>
                    <input type="text" name="ciudad" value="{{ old('ciudad') }}" class="form-input" maxlength="100" placeholder="Solo letras" required>
                    <span class="form-error" id="err-ciudad"></span>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label class="form-label">Dirección de residencia *</label>
                    <input type="text" name="direccion" value="{{ old('direccion') }}" class="form-input" placeholder="Calle / carrera, número, barrio" required>
                    <span class="form-error" id="err-direccion"></span>
                </div>
            </div>
        </div>

        {{-- ── Disponibilidad (solo procesos deportivos) ──
             Con esto la IA propone grupos reales del Club con horario que le calce. --}}
        @if (app(\App\Services\PerfilCargoService::class)->esDeportivo($invite->area, $invite->cargo))
        @php
            $grupoChips = [
                'dias'    => ['¿Qué días puedes entrenar?', collect(\App\Services\EquiposClubService::DIAS)->except(7)->all()],
                'franjas' => ['¿En qué franjas?', [
                    'manana' => 'Mañana (antes de 12 m)',
                    'tarde'  => 'Tarde (12 m – 6 p. m.)',
                    'noche'  => 'Noche (después de 6 p. m.)',
                ]],
                'sedes'   => ['¿En qué sedes podrías estar?', collect(config('equipos.sedes', []))->mapWithKeys(fn ($dir, $sede) => [$sede => $sede])->all()],
                'ramas'   => ['¿Con qué ramas te gustaría trabajar?', array_combine(\App\Services\EquiposClubService::RAMAS, \App\Services\EquiposClubService::RAMAS)],
                'etapas'  => ['¿Con qué etapas ya has trabajado?', array_combine(\App\Services\EquiposClubService::ETAPAS, \App\Services\EquiposClubService::ETAPAS)],
            ];
        @endphp
        <div class="card">
            <p class="section-title">Disponibilidad y experiencia</p>
            <p style="font-size:0.85rem; color:var(--texto-2); margin:0 0 1rem;">
                Marca todo lo que aplique. Nos ayuda a proponerte el grupo del Club que mejor te calza.
            </p>
            @foreach ($grupoChips as $clave => [$pregunta, $opciones])
            <fieldset class="chips-set">
                <legend class="form-label">{{ $pregunta }}</legend>
                <div class="chips">
                    @foreach ($opciones as $valor => $etiqueta)
                    <label class="chip-check">
                        <input type="checkbox" name="disponibilidad[{{ $clave }}][]" value="{{ $valor }}"
                               @checked(in_array((string) $valor, array_map('strval', (array) old("disponibilidad.$clave", [])), true))>
                        <span>{{ $etiqueta }}</span>
                    </label>
                    @endforeach
                </div>
            </fieldset>
            @endforeach
        </div>
        @endif

        {{-- ── Documentos ── --}}
        <div class="card">
            <p class="section-title">Documentos requeridos</p>
            <p style="font-size:0.85rem; color:var(--texto-2); margin-bottom:1rem;">
                Adjunta tus documentos. Si te equivocas, puedes quitar un archivo y subir otro; tus datos no se perderán.
            </p>

            <div class="grid-2">
                {{-- CV --}}
                <div class="form-group reg-doc" id="doc-cv">
                    <label class="form-label">Hoja de vida (CV) *</label>
                    <label class="file-upload-label" id="drop-cv">
                        <span class="fu-icon"></span>
                        <span>Seleccionar archivo PDF o Word</span>
                        <small>Máx. 5 MB</small>
                        <input type="file" name="cv" accept=".pdf,.doc,.docx" hidden>
                    </label>
                    <div class="reg-chips" id="chips-cv"></div>
                    <span class="form-error" id="err-cv"></span>
                </div>

                {{-- Cédula --}}
                <div class="form-group reg-doc" id="doc-cedula_doc">
                    <label class="form-label">Documento de identidad (foto o PDF) *</label>
                    <label class="file-upload-label" id="drop-cedula_doc">
                        <span class="fu-icon"></span>
                        <span>Seleccionar PDF o imagen</span>
                        <small>Máx. 5 MB</small>
                        <input type="file" name="cedula_doc" accept=".pdf,.jpg,.jpeg,.png" hidden>
                    </label>
                    <div class="reg-chips" id="chips-cedula_doc"></div>
                    <span class="form-error" id="err-cedula_doc"></span>
                </div>

                {{-- Foto --}}
                <div class="form-group reg-doc" id="doc-foto">
                    <label class="form-label">Foto reciente (3x4) *</label>
                    <label class="file-upload-label" id="drop-foto">
                        <span class="fu-icon"></span>
                        <span>Seleccionar imagen JPG o PNG</span>
                        <small>Máx. 3 MB</small>
                        <input type="file" name="foto" accept=".jpg,.jpeg,.png" hidden>
                    </label>
                    <div class="reg-chips" id="chips-foto"></div>
                    <span class="form-error" id="err-foto"></span>
                </div>

                {{-- Otros (múltiples) --}}
                <div class="form-group reg-doc" id="doc-otros">
                    <label class="form-label">Otros documentos <span style="color:var(--texto-3); font-weight:400; text-transform:none;">(opcional)</span></label>
                    <label class="file-upload-label" id="drop-otros">
                        <span class="fu-icon"></span>
                        <span>Diplomas, certificados (varios)</span>
                        <small>PDF, imagen o Word (.docx) · Máx. 10 MB c/u · hasta 6 archivos</small>
                        <input type="file" name="otros[]" accept=".pdf,.jpg,.jpeg,.png,.docx" multiple hidden>
                    </label>
                    <div class="reg-chips" id="chips-otros"></div>
                    <span class="form-error" id="err-otros"></span>
                </div>
            </div>
        </div>

        {{-- ── Términos ── --}}
        <div class="card">
            <div class="alert alert-warning" style="margin-bottom:1.1rem;">
                <strong>AUTORIZACIÓN DE TRATAMIENTO DE DATOS PERSONALES</strong><br>
                <span style="font-size:0.85rem;">
                    De conformidad con la Ley 1581 de 2012 y el Decreto 1377 de 2013, autorizas a
                    <strong>{{ config('portal.responsable_datos') }}</strong> a recolectar, almacenar y usar tus datos personales y documentos
                    exclusivamente con fines de evaluación y selección de personal. Tus datos se tratarán con total
                    confidencialidad y no serán compartidos con terceros sin tu consentimiento.
                </span>
            </div>

            <div class="form-group" style="display:flex; align-items:flex-start; gap:0.75rem; margin-bottom:0;">
                <input type="checkbox" name="acepta_terminos" id="acepta_terminos" value="1"
                    style="margin-top:3px; accent-color:var(--texto); width:18px; height:18px; flex-shrink:0;" required>
                <label for="acepta_terminos" style="font-size:0.9rem; cursor:pointer; line-height:1.5;">
                    He leído y acepto la autorización de tratamiento de datos personales y entiendo que
                    la evaluación solo puede realizarse una vez.
                </label>
            </div>
            <span class="form-error" id="err-acepta_terminos"></span>

            <div class="form-group" style="display:flex; align-items:flex-start; gap:0.75rem; margin:1rem 0 0;">
                <input type="checkbox" name="autoriza_antecedentes" id="autoriza_antecedentes" value="1"
                    style="margin-top:3px; accent-color:var(--texto); width:18px; height:18px; flex-shrink:0;" required>
                <label for="autoriza_antecedentes" style="font-size:0.9rem; cursor:pointer; line-height:1.5;">
                    Autorizo a <strong>{{ config('portal.responsable_datos') }}</strong> a consultar mis antecedentes judiciales
                    (Policía Nacional), disciplinarios (Procuraduría), fiscales (Contraloría), el Registro de Deudores
                    Alimentarios Morosos (REDAM) y el registro de inhabilidades por delitos sexuales contra menores
                    (Ley 1918 de 2018), únicamente para este proceso de selección. El Club trabaja con menores de edad
                    y esta verificación es obligatoria.
                </label>
            </div>
            <span class="form-error" id="err-autoriza_antecedentes"></span>
        </div>

        <button type="submit" class="btn-primary btn-block" id="btn-registro" style="padding:0.9rem; font-size:1rem;">
            Registrarme e iniciar evaluación
        </button>
    </form>
</div>
@endsection
@push('scripts')
<script>
(function(){
    const form  = document.getElementById('form-registro');
    const btn   = document.getElementById('btn-registro');
    const token = document.querySelector('meta[name=csrf-token]').content;
    const SINGLES = ['cv','cedula_doc','foto'];

    function makeChip(nombre, onRemove){
        const chip = document.createElement('div');
        chip.className = 'doc-chip';
        chip.innerHTML = '<span class="doc-icon"></span><span class="doc-name"></span>' +
                         '<button type="button" class="doc-remove" aria-label="Quitar">&times;</button>';
        chip.querySelector('.doc-name').textContent = nombre;
        chip.querySelector('.doc-remove').addEventListener('click', onRemove);
        return chip;
    }

    // --- Campos de un solo archivo ---
    SINGLES.forEach(field => {
        const input = document.querySelector(`#drop-${field} input[type=file]`);
        const chips = document.getElementById(`chips-${field}`);
        const wrap  = document.getElementById(`doc-${field}`);
        input.addEventListener('change', () => {
            chips.innerHTML = '';
            if (input.files.length){
                wrap.classList.add('has-files');
                chips.appendChild(makeChip(input.files[0].name, () => {
                    input.value = '';
                    chips.innerHTML = '';
                    wrap.classList.remove('has-files');
                }));
            } else {
                wrap.classList.remove('has-files');
            }
            limpiarError(field);
        });
    });

    // --- Otros (múltiples, acumulables) ---
    const otrosInput = document.querySelector('#drop-otros input[type=file]');
    const otrosChips = document.getElementById('chips-otros');
    const otrosWrap  = document.getElementById('doc-otros');
    let otrosDt = new DataTransfer();

    otrosInput.addEventListener('change', () => {
        for (const f of otrosInput.files){
            let dup = false;
            for (const e of otrosDt.files){ if (e.name === f.name && e.size === f.size) dup = true; }
            if (!dup && otrosDt.files.length < 6) otrosDt.items.add(f);
        }
        otrosInput.files = otrosDt.files;
        renderOtros();
        limpiarError('otros');
    });
    function renderOtros(){
        otrosChips.innerHTML = '';
        Array.from(otrosDt.files).forEach((f, idx) => {
            otrosChips.appendChild(makeChip(f.name, () => {
                const nt = new DataTransfer();
                Array.from(otrosDt.files).forEach((ff, i) => { if (i !== idx) nt.items.add(ff); });
                otrosDt = nt;
                otrosInput.files = otrosDt.files;
                renderOtros();
            }));
        });
        otrosWrap.classList.toggle('has-files', otrosDt.files.length > 0);
    }

    // --- Manejo de errores ---
    function limpiarError(field){
        const el = document.getElementById('err-' + field);
        if (el) el.textContent = '';
        const inp = form.querySelector(`[name="${field}"]`);
        if (inp) inp.classList.remove('has-error');
    }
    function limpiarTodo(){
        form.querySelectorAll('.form-error').forEach(e => e.textContent = '');
        form.querySelectorAll('.has-error').forEach(e => e.classList.remove('has-error'));
        document.getElementById('error-banner').style.display = 'none';
        document.getElementById('error-list').innerHTML = '';
    }
    function mostrarErrores(errores){
        const lista = document.getElementById('error-list');
        const banner = document.getElementById('error-banner');
        const vistos = new Set();
        Object.keys(errores).forEach(key => {
            const msgs = errores[key];
            const campo = key.split('.')[0]; // otros.0 -> otros
            const inline = document.getElementById('err-' + campo);
            if (inline) inline.textContent = msgs[0];
            const inp = form.querySelector(`[name="${campo}"]`) || form.querySelector(`[name="${campo}[]"]`);
            if (inp) inp.classList.add('has-error');
            msgs.forEach(m => {
                if (!vistos.has(m)){
                    vistos.add(m);
                    const li = document.createElement('li');
                    li.textContent = m;
                    lista.appendChild(li);
                }
            });
        });
        banner.style.display = 'block';
        banner.scrollIntoView({ behavior:'smooth', block:'center' });
    }
    function mostrarBanner(msg){
        const lista = document.getElementById('error-list');
        const banner = document.getElementById('error-banner');
        lista.innerHTML = '';
        const li = document.createElement('li'); li.textContent = msg; lista.appendChild(li);
        banner.style.display = 'block';
        banner.scrollIntoView({ behavior:'smooth', block:'center' });
    }

    // --- Envío AJAX: si falla la validación, NO se recarga y los archivos se conservan ---
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        limpiarTodo();
        btn.disabled = true;
        btn.textContent = 'Enviando…';
        try{
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            if (res.ok){
                const data = await res.json();
                window.location = data.redirect;
                return;
            }
            if (res.status === 422){
                const data = await res.json();
                mostrarErrores(data.errors || {});
            } else {
                mostrarBanner('Ocurrió un error al enviar el registro. Inténtalo de nuevo.');
            }
        } catch (err){
            mostrarBanner('No se pudo conectar con el servidor. Verifica tu conexión e inténtalo de nuevo.');
        }
        btn.disabled = false;
        btn.textContent = 'Registrarme e iniciar evaluación';
    });
})();

/* Filtro de entrada por tipo de campo (UX). La validación real es del servidor. */
(function(){
    function filtrar(name, regex){
        const el = document.querySelector(`[name="${name}"]`);
        if (!el) return;
        el.addEventListener('input', () => {
            const limpio = el.value.replace(regex, '');
            if (limpio !== el.value) el.value = limpio;
        });
    }
    filtrar('cedula',   /[^0-9]/g);                 // solo números
    filtrar('telefono', /[^0-9()+\s-]/g);           // números y + ( ) -
    filtrar('name',     /[^\p{L}\p{M}\s.'-]/gu);     // solo letras y espacios
    filtrar('ciudad',   /[^\p{L}\p{M}\s.'-]/gu);     // solo letras y espacios
})();
</script>
@endpush
