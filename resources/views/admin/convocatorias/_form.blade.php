{{--
  Formulario de convocatoria (crear y editar).
  Requisitos y excluyentes van una frase por línea. Al elegir el ámbito se
  precargan las competencias que la guía asocia a ese ámbito (perfil
  provisional), sin pisar lo que la coordinación ya haya escrito.
--}}
@php
    $ambitos = (array) config('hojas_vida.ambitos');
    $requisitosTexto = old('requisitos', implode("\n", (array) $convocatoria->requisitos));
    $excluyentesTexto = old('excluyentes', implode("\n", (array) $convocatoria->excluyentes));
    $err = fn ($campo) => $errors->has($campo) ? 'has-error' : '';
@endphp

<div style="display:grid; gap:1.1rem;">

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1rem;">
        <div>
            <label class="form-label" for="agencia">Agencia de práctica <span style="color:var(--rojo);">*</span></label>
            <input type="text" id="agencia" name="agencia" value="{{ old('agencia', $convocatoria->agencia) }}" maxlength="150"
                   class="form-input {{ $err('agencia') }}" placeholder="Ej: Fundación Las Golondrinas" required>
            @error('agencia') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="cargo">Práctica / cargo <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
            <input type="text" id="cargo" name="cargo" value="{{ old('cargo', $convocatoria->cargo) }}" maxlength="150"
                   class="form-input {{ $err('cargo') }}" placeholder="Ej: Practicante de psicología organizacional">
            @error('cargo') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
        <div>
            <label class="form-label" for="ambito">Ámbito de práctica <span style="color:var(--rojo);">*</span></label>
            <select id="ambito" name="ambito" class="form-input {{ $err('ambito') }}" required>
                @foreach($ambitos as $clave => $a)
                    <option value="{{ $clave }}" @selected(old('ambito', $convocatoria->ambito ?? 'organizacional') === $clave)>{{ $a['nombre'] }}</option>
                @endforeach
            </select>
            @error('ambito') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="periodo">Periodo</label>
            <input type="text" id="periodo" name="periodo" value="{{ old('periodo', $convocatoria->periodo) }}" maxlength="6"
                   class="form-input {{ $err('periodo') }}" placeholder="2026-2" pattern="\d{4}-[12]">
            @error('periodo') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="form-label" for="descripcion">Lo que cuenta la agencia de la práctica <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000" class="form-input {{ $err('descripcion') }}"
                  placeholder="Funciones, población con la que trabajará, horario…">{{ old('descripcion', $convocatoria->descripcion) }}</textarea>
        @error('descripcion') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label" for="requisitos">Perfil que busca la agencia — un requisito por línea</label>
        <textarea id="requisitos" name="requisitos" rows="8" maxlength="4000" class="form-input {{ $err('requisitos') }}"
                  placeholder="Una competencia, conocimiento o experiencia por línea">{{ $requisitosTexto }}</textarea>
        <p style="font-size:0.78rem; color:var(--texto-2); margin:0.3rem 0 0;">
            Al elegir el ámbito se cargan las competencias que la guía de la Facultad asocia a ese ámbito.
            Ajústalas a lo que pida la agencia. Si lo dejas vacío, se usan esas competencias.
        </p>
        @error('requisitos') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label" for="deseables">Deseables — uno por línea <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
        <textarea id="deseables" name="deseables" rows="3" maxlength="2000" class="form-input {{ $err('deseables') }}"
                  placeholder="Ej: Manejo de Excel">{{ old('deseables', implode("\n", (array) $convocatoria->deseables)) }}</textarea>
        <p style="font-size:0.78rem; color:var(--texto-2); margin:0.3rem 0 0;">
            Suman, pero pesan la mitad que los requisitos de arriba: úsalos para lo que es un plus y no lo central de la práctica.
        </p>
        @error('deseables') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="form-label" for="excluyentes">Requisitos excluyentes — uno por línea <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
        <textarea id="excluyentes" name="excluyentes" rows="3" maxlength="2000" class="form-input {{ $err('excluyentes') }}"
                  placeholder="Ej: Disponibilidad de tiempo completo">{{ $excluyentesTexto }}</textarea>
        <p style="font-size:0.78rem; color:var(--texto-2); margin:0.3rem 0 0;">
            Si una hoja de vida no cumple uno de estos, queda como «No se ajusta» aunque tenga buen puntaje.
        </p>
        @error('excluyentes') <p class="form-error">{{ $message }}</p> @enderror
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
        <div>
            <label class="form-label" for="semestre_minimo">Semestre mínimo <span style="color:var(--texto-3); font-weight:400;">(opcional)</span></label>
            <input type="number" id="semestre_minimo" name="semestre_minimo" min="1" max="12"
                   value="{{ old('semestre_minimo', $convocatoria->semestre_minimo) }}" class="form-input {{ $err('semestre_minimo') }}">
            @error('semestre_minimo') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="nivel_practica">Nivel de práctica</label>
            <select id="nivel_practica" name="nivel_practica" class="form-input {{ $err('nivel_practica') }}">
                <option value="" @selected(old('nivel_practica', $convocatoria->nivel_practica) === null || old('nivel_practica', $convocatoria->nivel_practica) === '')>Cualquiera</option>
                <option value="I" @selected(old('nivel_practica', $convocatoria->nivel_practica) === 'I')>Nivel I</option>
                <option value="II" @selected(old('nivel_practica', $convocatoria->nivel_practica) === 'II')>Nivel II</option>
            </select>
            @error('nivel_practica') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div style="border-top:1px solid var(--borde); padding-top:1.1rem; display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1rem;">
        <div>
            <label class="form-label" for="peso_guia">Peso de cada frente en el puntaje</label>
            <input type="range" id="peso_guia" name="peso_guia" min="0" max="100" step="5"
                   value="{{ old('peso_guia', $convocatoria->peso_guia ?? 40) }}" style="width:100%;">
            <p id="pesoTexto" style="font-size:0.82rem; color:var(--texto-2); margin:0.2rem 0 0;"></p>
            @error('peso_guia') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="por_grupo">Hojas de vida por grupo de la terna</label>
            <input type="number" id="por_grupo" name="por_grupo" min="1" max="10"
                   value="{{ old('por_grupo', $convocatoria->por_grupo ?? 3) }}" class="form-input {{ $err('por_grupo') }}" required>
            <p style="font-size:0.78rem; color:var(--texto-2); margin:0.3rem 0 0;">La agencia pidió 3: las 3 más cercanas, 3 intermedias y 3 lejanas.</p>
            @error('por_grupo') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1rem; align-items:end;">
        <label style="display:flex; gap:0.6rem; align-items:center; font-size:0.88rem; cursor:pointer;">
            <input type="hidden" name="link_activo" value="0">
            <input type="checkbox" name="link_activo" value="1" @checked(old('link_activo', $convocatoria->link_activo ?? true))>
            Link abierto para que los estudiantes suban su hoja de vida
        </label>
        <div>
            <label class="form-label" for="max_envios">Máximo de envíos por el link</label>
            <input type="number" id="max_envios" name="max_envios" min="1" max="2000"
                   value="{{ old('max_envios', $convocatoria->max_envios ?? 200) }}" class="form-input {{ $err('max_envios') }}" required>
            @error('max_envios') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    // Competencias por ámbito según la guía (perfil provisional).
    var porAmbito = @js(collect($ambitos)->map(fn ($a) => implode("\n", $a['competencias']))->all());
    var ambito = document.getElementById('ambito');
    var requisitos = document.getElementById('requisitos');
    var ultimoPrecargado = null;

    function precargar() {
        var actual = requisitos.value.trim();
        // Solo si está vacío o si sigue siendo lo que se precargó antes.
        if (actual === '' || actual === ultimoPrecargado) {
            requisitos.value = porAmbito[ambito.value] || '';
            ultimoPrecargado = requisitos.value.trim();
        }
    }
    ambito.addEventListener('change', precargar);
    if (requisitos.value.trim() === '') { precargar(); }
    else if (requisitos.value.trim() === (porAmbito[ambito.value] || '').trim()) { ultimoPrecargado = requisitos.value.trim(); }

    var peso = document.getElementById('peso_guia');
    var texto = document.getElementById('pesoTexto');
    function pintarPeso() {
        texto.textContent = 'Perfil de la agencia ' + (100 - peso.value) + ' % · Instructivo de hoja de vida ' + peso.value + ' %';
    }
    peso.addEventListener('input', pintarPeso);
    pintarPeso();
})();
</script>
@endpush
