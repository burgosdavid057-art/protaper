@extends('layouts.protaper')
@section('title', 'Ajustes de la compatibilidad — Promesas · Evaluación de Talento')
@section('content')

<div style="margin-bottom:1.25rem;">
    <a href="{{ route('admin.dashboard') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Panel general</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; font-weight:600;">Ajustes</span>
    <h1 class="page-title" style="margin:0.25rem 0 0;">Ajustes de la compatibilidad</h1>
    <p class="page-subtitle" style="margin:0.35rem 0 0;">
        Rigen para los informes que se generen o regeneren desde que se guardan. Cada informe
        dice con qué pesos se calculó, así que los anteriores no cambian solos.
    </p>
</div>

@if ($errors->any())
    <div class="alert alert-error mb-2">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('admin.ajustes.guardar') }}">
    @csrf

    <div class="card mb-2">
        <p class="section-title">Pesos de la compatibilidad con el cargo</p>
        <p class="aj-ayuda">Cuánto cuenta cada parte en el puntaje de 0 a 100. Tienen que sumar 100.</p>
        <div class="aj-pesos">
            @foreach (['cognitivo' => 'Prueba de conocimiento', 'experiencia' => 'Experiencia del CV', 'situacional' => 'Situaciones'] as $clave => $rotulo)
                <label class="aj-campo">
                    <span class="form-label">{{ $rotulo }}</span>
                    <span class="aj-num"><input type="number" name="pesos[{{ $clave }}]" class="form-input" min="0" max="100" required
                           value="{{ old("pesos.$clave", $pesos[$clave]) }}" data-peso> %</span>
                    <small>De fábrica: {{ $defecto['pesos'][$clave] }} %</small>
                </label>
            @endforeach
            <div class="aj-campo aj-suma"><span class="form-label">Suma</span><strong id="aj-suma">{{ array_sum($pesos) }}</strong></div>
        </div>
    </div>

    <div class="card mb-2">
        <p class="section-title">Tope por riesgo en cargos con menores</p>
        <p class="aj-ayuda">
            Si el candidato marca una respuesta de riesgo crítico o falta ética en un cargo con menores,
            la compatibilidad no pasa de este valor, por bueno que sea el resto.
        </p>
        <label class="aj-campo">
            <span class="aj-num"><input type="number" name="tope" class="form-input" min="0" max="100" required value="{{ old('tope', $tope) }}"> / 100</span>
            <small>De fábrica: {{ $defecto['tope'] }}</small>
        </label>
    </div>

    <div class="card mb-2">
        <p class="section-title">Mínimo de la prueba de conocimiento por cargo</p>
        <p class="aj-ayuda">El puntaje que se espera en la prueba de conocimiento para cada cargo (0 a 100).</p>
        <div class="table-wrap">
            <table class="tabla">
                <thead><tr><th>Cargo</th><th>Ámbito</th><th style="text-align:center;">De fábrica</th><th style="width:9rem;">Mínimo</th></tr></thead>
                <tbody>
                @foreach ($cargos as $c)
                    <tr>
                        <td>{{ $c['nombre'] }}</td>
                        <td style="color:var(--texto-2); font-size:.82rem;">{{ ['deportivo' => 'Deportivo', 'club' => 'Áreas del Club', 'empresarial' => 'Otros'][$c['ambito']] ?? $c['ambito'] }}</td>
                        <td style="text-align:center; color:var(--texto-3);">{{ $c['defecto'] }}</td>
                        <td><input type="number" name="minimos[{{ $c['clave'] }}]" class="form-input" min="0" max="100"
                                   value="{{ old('minimos.' . $c['clave'], $c['actual']) }}"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <button type="submit" class="btn-primary">Guardar ajustes</button>
</form>

@endsection
@push('scripts')
<script>
(function(){
    var campos = document.querySelectorAll('[data-peso]'), suma = document.getElementById('aj-suma');
    function sumar(){
        var s = 0; campos.forEach(function(c){ s += parseInt(c.value || 0, 10); });
        suma.textContent = s;
        suma.classList.toggle('aj-mal', s !== 100);
    }
    campos.forEach(function(c){ c.addEventListener('input', sumar); });
    sumar();
})();
</script>
@endpush
