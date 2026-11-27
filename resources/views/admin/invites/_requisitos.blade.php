{{-- Requisitos extra del proceso (Administración, 25-nov; p. ej. diseñador gráfico y audiovisual). --}}
@foreach ([
    'pide_portafolio'       => ['Pedir portafolio en el registro', 'El candidato no puede registrarse sin el enlace a su portafolio (Behance, Drive, web).'],
    'tiene_prueba_practica' => ['Tiene prueba práctica', 'En la ficha de cada candidato aparece una casilla para registrar el resultado de la prueba práctica.'],
] as $campo => [$titulo, $ayuda])
    <label style="display:flex; gap:0.7rem; align-items:flex-start; padding:0.85rem 1rem; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); cursor:pointer;">
        <input type="checkbox" name="{{ $campo }}" value="1" @checked(old($campo, $invite->$campo ?? false)) style="margin-top:2px;">
        <div>
            <div style="font-weight:600; font-size:0.9rem;">{{ $titulo }}</div>
            <div style="font-size:0.78rem; color:var(--texto-2); margin-top:0.1rem;">{{ $ayuda }}</div>
        </div>
    </label>
@endforeach
