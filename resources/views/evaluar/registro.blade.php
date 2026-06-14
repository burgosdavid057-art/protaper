@extends('layouts.protaper')
@section('title', 'Registro — ProTaper')
@section('content')
<div style="max-width: 640px; margin: 0 auto;">

    <div class="mb-2">
        <a href="{{ route('evaluar.bienvenida', $token) }}" class="btn-ghost" style="font-size:0.8rem;">Volver a la información</a>
    </div>

    <div class="card">
        <p class="section-title">Datos del participante</p>
        <p style="font-size:0.88rem; color:var(--gris-texto); margin-bottom:1.5rem;">
            Cargo: <strong>{{ $invite->cargo }}</strong> &mdash; Área: <strong>{{ $invite->area }}</strong>
        </p>

        <form method="POST" action="{{ route('evaluar.registro.store', $token) }}" enctype="multipart/form-data">
            @csrf

            <div class="section-title mt-2">Información de acceso</div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nombre completo *</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-input" required>
                    @error('name') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Correo electrónico *</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-input" required>
                    @error('email') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Contraseña *</label>
                    <input type="password" name="password" class="form-input" required minlength="8">
                    @error('password') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmar contraseña *</label>
                    <input type="password" name="password_confirmation" class="form-input" required>
                </div>
            </div>

            <hr class="separator">
            <div class="section-title">Información personal</div>

            <div class="grid-3">
                <div class="form-group">
                    <label class="form-label">Número de cédula *</label>
                    <input type="text" name="cedula" value="{{ old('cedula') }}" class="form-input" required>
                    @error('cedula') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Fecha de nacimiento *</label>
                    <input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}" class="form-input" required>
                    @error('fecha_nacimiento') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Ciudad de residencia *</label>
                    <input type="text" name="ciudad" value="{{ old('ciudad') }}" class="form-input" required>
                    @error('ciudad') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <hr class="separator">
            <div class="section-title">Documentos requeridos</div>
            <p style="font-size:0.82rem; color:var(--gris-texto); margin-bottom:1rem;">Adjunte los siguientes documentos en formato PDF o imagen. Máximo 5 MB por archivo.</p>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Hoja de vida (CV) *</label>
                    <label class="file-upload-label">
                        <input type="file" name="cv" accept=".pdf,.doc,.docx" required>
                        <span id="cv-name">Seleccionar archivo PDF / Word</span>
                    </label>
                    @error('cv') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Cédula de ciudadanía *</label>
                    <label class="file-upload-label">
                        <input type="file" name="cedula_doc" accept=".pdf,.jpg,.jpeg,.png" required>
                        <span id="cedula-name">Seleccionar PDF o imagen</span>
                    </label>
                    @error('cedula_doc') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Foto reciente (3x4) *</label>
                    <label class="file-upload-label">
                        <input type="file" name="foto" accept=".jpg,.jpeg,.png" required>
                        <span id="foto-name">Seleccionar imagen JPG / PNG</span>
                    </label>
                    @error('foto') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Otros documentos</label>
                    <label class="file-upload-label">
                        <input type="file" name="otros" accept=".pdf,.jpg,.jpeg,.png,.zip">
                        <span id="otros-name">Diplomas, certificados (opcional)</span>
                    </label>
                    @error('otros') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <hr class="separator">

            <div style="background:#FFFBEB; border:1px solid #D97706; border-radius:4px; padding:1rem; margin-bottom:1.1rem;">
                <p style="font-size:0.82rem; font-weight:700; color:#78350F; margin-bottom:0.5rem;">AUTORIZACIÓN DE TRATAMIENTO DE DATOS PERSONALES</p>
                <p style="font-size:0.79rem; color:#78350F; line-height:1.55;">
                    De conformidad con la Ley 1581 de 2012 y el Decreto 1377 de 2013, al marcar la casilla a continuación autoriza a
                    <strong>ProTaper S.A.S.</strong> para recolectar, almacenar y usar sus datos personales y documentos adjuntos
                    exclusivamente con fines de evaluación y selección de personal. Sus datos serán tratados con
                    total confidencialidad y no serán compartidos con terceros sin su consentimiento.
                </p>
            </div>

            <div class="form-group" style="display:flex; align-items:flex-start; gap:0.75rem;">
                <input type="checkbox" name="acepta_terminos" id="acepta_terminos" value="1"
                       style="margin-top:3px; accent-color:var(--negro); width:16px; height:16px; flex-shrink:0;" required>
                <label for="acepta_terminos" style="font-size:0.85rem; cursor:pointer; line-height:1.5;">
                    He leído y acepto la autorización de tratamiento de datos personales y entiendo que
                    la evaluación solo puede realizarse una vez.
                </label>
            </div>
            @error('acepta_terminos') <span class="form-error">{{ $message }}</span> @enderror

            <div class="mt-2">
                <button type="submit" class="btn-primary" style="width:100%; padding:0.85rem; font-size:0.95rem;">
                    Registrarme e iniciar evaluación
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
// Mostrar nombre del archivo seleccionado
document.querySelectorAll('input[type=file]').forEach(input => {
    input.addEventListener('change', () => {
        const span = input.parentElement.querySelector('span');
        if (input.files.length > 0) {
            span.textContent = input.files[0].name;
            span.style.color = '#0D0D0D';
            span.style.fontWeight = '600';
        }
    });
});
</script>
@endpush
