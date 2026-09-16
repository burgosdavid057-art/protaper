@php
    $cargosPorArea = config('cargos.por_area', []);
    $areas         = array_keys($cargosPorArea);
    $todosCargos   = collect($cargosPorArea)->flatten();
    $cargoActual   = old('cargo', $invite->cargo ?? '');
    $areaActual    = old('area', $invite->area ?? '');
    $cargoFuera    = $cargoActual !== '' && ! $todosCargos->contains($cargoActual);
@endphp

<div>
    <label class="form-label">Cargo a evaluar <span style="color:var(--rojo);">*</span></label>
    <select name="cargo" id="cargo-select" class="form-input @error('cargo') has-error @enderror" required>
        <option value="">Seleccionar cargo...</option>
        @if($cargoFuera)
            {{-- Conserva un cargo anterior que no esté en el catálogo actual --}}
            <option value="{{ $cargoActual }}" selected>{{ $cargoActual }} (actual)</option>
        @endif
        @foreach($cargosPorArea as $area => $cargos)
            <optgroup label="{{ $area }}">
                @foreach($cargos as $cargo)
                    <option value="{{ $cargo }}" data-area="{{ $area }}" @selected($cargoActual === $cargo)>{{ $cargo }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @error('cargo') <span class="form-error">{{ $message }}</span> @enderror
</div>

<div>
    <label class="form-label">Área <span style="color:var(--rojo);">*</span></label>
    <select name="area" id="area-select" class="form-input @error('area') has-error @enderror" required>
        <option value="">Seleccionar área...</option>
        @foreach($areas as $area)
            <option value="{{ $area }}" @selected($areaActual === $area)>{{ $area }}</option>
        @endforeach
    </select>
    @error('area') <span class="form-error">{{ $message }}</span> @enderror
    <p style="font-size:0.75rem; color:var(--texto-3); margin-top:0.3rem;">Se completa sola al elegir el cargo; puedes cambiarla si lo necesitas.</p>
</div>

<script>
(function(){
    var cargo = document.getElementById('cargo-select');
    var area  = document.getElementById('area-select');
    if (!cargo || !area) return;
    cargo.addEventListener('change', function(){
        var opt = cargo.options[cargo.selectedIndex];
        var a = opt ? opt.getAttribute('data-area') : null;
        if (a) area.value = a;
    });
})();
</script>
