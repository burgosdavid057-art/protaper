{{--
  Verificación de antecedentes del candidato (ficha del evaluado).

  Las consultas oficiales tienen CAPTCHA o piden el usuario del titular: aquí
  no se automatizan. Quien verifica abre la página oficial con el botón
  "Consultar", copia el documento y registra el resultado con el certificado.
  Fuentes y textos: config/antecedentes.php. Nada de esto va a la IA.
--}}
@php
    $srvAnt  = app(\App\Services\AntecedentesService::class);
    $fuentes = \App\Services\AntecedentesService::fuentes();
    $filas   = $srvAnt->filas($evaluado);
    $resumen = $srvAnt->resumen($evaluado);
    $estados = \App\Models\Antecedente::ESTADOS;
    $tipoDoc = \App\Models\Evaluado::TIPOS_DOCUMENTO[$evaluado->tipo_documento ?? 'CC'] ?? ($evaluado->tipo_documento ?? 'CC');
@endphp


<div class="card mb-2" id="antecedentes" style="scroll-margin-top:110px;">
    <div class="ant-cab">
        <div>
            <p class="section-title" style="margin-bottom:.4rem;">Verificación de antecedentes</p>
            <div class="ant-doc">
                <span>{{ $tipoDoc }}: <b id="ant-num">{{ $evaluado->cedula }}</b>
                    <button type="button" class="ant-copiar" data-copiar="{{ $evaluado->cedula }}">Copiar</button></span>
                <span>Expedición: <b>{{ $evaluado->fecha_expedicion?->format('d/m/Y') ?? 'no registrada' }}</b></span>
                <span>Autorización:
                    @if ($evaluado->autoriza_antecedentes)
                        <b>{{ $evaluado->antecedentes_autorizados_at?->format('d/m/Y H:i') }}</b>
                        <span style="color:var(--texto-3);">({{ $evaluado->antecedentes_autorizacion_origen ?: 'registro' }})</span>
                    @else
                        <b style="color:var(--rojo);">pendiente</b>
                    @endif
                </span>
            </div>
        </div>
        <div class="ant-progreso">
            <div style="font-size:.8rem; color:var(--texto-2);"><b style="color:var(--texto);">{{ $resumen['verificadas'] }} de {{ $resumen['total'] }}</b> fuentes verificadas</div>
            <div class="barra"><i style="width:{{ $resumen['total'] ? round($resumen['verificadas'] / $resumen['total'] * 100) : 0 }}%;"></i></div>
        </div>
    </div>

    @if ($resumen['excluyente'])
        <div class="alert alert-error">
            <strong>No contratable en el Club.</strong> Tiene registro en una fuente excluyente (inhabilidad por delitos sexuales contra menores, Ley 1918 de 2018).
        </div>
    @elseif (count($resumen['hallazgos']))
        <div class="alert alert-warning">
            <strong>{{ count($resumen['hallazgos']) }} {{ count($resumen['hallazgos']) === 1 ? 'fuente con registros' : 'fuentes con registros' }}.</strong> Revisa el detalle; la decisión es de la Dirección.
        </div>
    @endif

    @if (count($resumen['vencidas']))
        <div class="alert alert-warning">
            <strong>Hay que repetir {{ count($resumen['vencidas']) === 1 ? 'una consulta' : count($resumen['vencidas']) . ' consultas' }}:</strong>
            {{ implode(', ', $resumen['vencidas']) }}. Pasó más de {{ config('antecedentes.vigencia_meses', 12) }} meses desde la última verificación.
            Al guardar la nueva, la anterior queda en el historial con su certificado.
        </div>
    @endif

    @if (! $evaluado->autoriza_antecedentes)
        <div class="alert alert-warning">
            <strong>Este candidato no autorizó la consulta al registrarse</strong> (se registró antes de que el formulario la pidiera).
            Para consultar sus antecedentes necesitas su autorización firmada (Ley 1581 de 2012).
            <form method="POST" action="{{ route('admin.antecedentes.autorizar', $evaluado) }}" style="display:flex; gap:.6rem; align-items:center; flex-wrap:wrap; margin-top:.6rem;">
                @csrf
                <label style="display:flex; gap:.45rem; align-items:center; font-size:.85rem; font-weight:600; cursor:pointer;">
                    <input type="checkbox" name="confirmo" value="1" required style="width:16px; height:16px;">
                    Tengo la autorización firmada por el candidato
                </label>
                <button type="submit" class="btn-secondary" style="padding:.4rem .8rem; font-size:.82rem;">Registrar autorización</button>
            </form>
            @error('confirmo')<span class="form-error">{{ $message }}</span>@enderror
        </div>
    @endif

    @foreach ($filas as $clave => $a)
        @php
            $def = $fuentes[$clave];
            $badge = match ($a->estado) {
                'sin_registro' => 'badge-verde',
                'con_registro' => 'badge-rojo',
                'no_aplica'    => 'badge-gris',
                default        => 'badge-amarillo',
            };
        @endphp
        <div class="ant-fila {{ $a->estado === 'con_registro' ? 'is-hallazgo' : '' }}" id="ant-{{ $clave }}">
            <div>
                <h3>
                    {{ $def['nombre'] }}
                    <span class="badge {{ $badge }}">{{ $estados[$a->estado] ?? $a->estado }}</span>
                    @if ($a->vencida())<span class="badge badge-amarillo">Vencida</span>@endif
                    @if ($def['excluyente'])<span class="badge badge-rojo" title="Un registro aquí impide contratar para cargos con menores">Excluyente</span>@endif
                    @if ($def['quien'] === 'candidato')<span class="badge badge-gris">Lo descarga el candidato</span>@endif
                </h3>
                <p class="ent">{{ $def['entidad'] }}</p>
                <p class="que">{{ $def['que'] }}</p>
                <p class="como">{{ $def['como'] }}</p>
                <a href="{{ $def['url'] }}" target="_blank" rel="noopener noreferrer" class="btn-secondary" style="display:inline-flex; padding:.4rem .8rem; font-size:.82rem; text-decoration:none;">
                    {{ $def['quien'] === 'candidato' ? 'Ver la página oficial' : 'Consultar en la página oficial' }} ↗
                </a>
            </div>

            <form method="POST" action="{{ route('admin.antecedentes.guardar', [$evaluado, $clave]) }}" enctype="multipart/form-data">
                @csrf
                <fieldset @disabled(! $evaluado->autoriza_antecedentes) style="border:0; padding:0; margin:0; display:grid; gap:.55rem; min-width:0;">
                    <label class="form-label" for="estado-{{ $clave }}" style="margin:0;">Resultado</label>
                    <select class="form-input" name="estado" id="estado-{{ $clave }}">
                        @foreach ($estados as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected($a->estado === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <textarea class="form-input @error('observacion_' . $clave) has-error @enderror" name="observacion" rows="2" maxlength="1000"
                        placeholder="Qué encontraste (obligatorio si hay registros). Ej.: «No tiene asuntos pendientes con las autoridades judiciales».">{{ old('observacion', $a->observacion) }}</textarea>
                    @error('observacion_' . $clave)<span class="form-error">{{ $message }}</span>@enderror
                    <input type="file" name="soporte" accept=".pdf,.jpg,.jpeg,.png" class="form-input" style="padding:.4rem .6rem; font-size:.82rem;">
                    <div class="acciones">
                        <button type="submit" class="btn-primary" style="padding:.45rem .9rem; font-size:.84rem;">Guardar</button>
                        @if ($a->soporte_path)
                            <a href="{{ route('admin.antecedentes.soporte', [$evaluado, $clave]) }}" class="badge badge-negro" style="text-decoration:none;">Descargar certificado</a>
                        @endif
                    </div>
                    @if ($a->verificado_at)
                        <span class="meta">Verificado el {{ $a->verificado_at->format('d/m/Y H:i') }} por {{ $a->verificador?->name ?? '—' }}
                            @if ($vence = $a->venceEl()) · {{ $a->vencida() ? 'venció' : 'vigente hasta' }} el {{ $vence->format('d/m/Y') }}@endif
                        </span>
                    @endif
                    @if (! empty($a->historial))
                        <details class="ant-historial">
                            <summary>Consultas anteriores ({{ count($a->historial) }})</summary>
                            <ul>
                                @foreach (array_reverse($a->historial, true) as $i => $h)
                                    <li>
                                        {{ \Illuminate\Support\Carbon::parse($h['verificado_at'])->format('d/m/Y') }} ·
                                        {{ $estados[$h['estado']] ?? $h['estado'] }}
                                        @if (! empty($h['verificado_por'])) · {{ $h['verificado_por'] }} @endif
                                        @if (! empty($h['observacion'])) — {{ $h['observacion'] }} @endif
                                        @if (! empty($h['soporte_path']))
                                            · <a href="{{ route('admin.antecedentes.soporte', [$evaluado, $clave, 'anterior' => $i]) }}">certificado</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </fieldset>
            </form>
        </div>
    @endforeach
</div>

@push('scripts')
<script>
document.querySelectorAll('.ant-copiar').forEach(function (b) {
    b.addEventListener('click', function () {
        var txt = b.getAttribute('data-copiar');
        var listo = function () { b.textContent = 'Copiado'; setTimeout(function () { b.textContent = 'Copiar'; }, 1500); };
        if (navigator.clipboard) { navigator.clipboard.writeText(txt).then(listo, listo); } else { listo(); }
    });
});
</script>
@endpush
