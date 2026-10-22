{{--
  _logo — Marca de la cabecera, según la instancia (config/portal.php).

  · logo_tipo = escudo (Club Promesas): escudo a la izquierda y wordmark de
    TEXTO al lado —"Promesas." con el punto en el color de acento— seguido del
    módulo, con versión corta para móvil. Igual que `.pp-brand` del portal.
  · logo_tipo = horizontal (p. ej. una universidad): el nombre de la
    institución ya está en la imagen, así que solo se añade el módulo.

  Nunca la marca del proveedor: la página es del cliente.
--}}
@php
    $marca      = config('portal.marca');
    $modulo     = config('portal.modulo');
    $corto      = config('portal.modulo_corto');
    $logo       = \App\Support\Portal::imagen('logo');
    $horizontal = \App\Support\Portal::logoHorizontal() && $logo;
@endphp
<div class="app-logo {{ $horizontal ? 'app-logo--horizontal' : '' }}">
    @if ($horizontal)
        <span class="app-logo-placa">
            <img class="app-logo-img" src="{{ $logo }}" alt="{{ config('portal.institucion') }}" height="28"
                 onerror="this.parentNode.style.display='none'">
        </span>
        <span class="app-wordmark"><span class="logo-full">{{ $modulo }}</span><span class="logo-short">{{ $corto }}</span></span>
    @else
        @if ($logo)
            <img class="app-escudo" src="{{ $logo }}" alt="" width="32" height="32"
                 onerror="this.style.display='none'">
        @endif
        <span class="app-wordmark">{{ $marca }}<span class="punto">.</span><span class="logo-full"> {{ $modulo }}</span><span class="logo-short"> {{ $corto }}</span></span>
    @endif
</div>
