{{--
  _logo — Marca de la cabecera: el ESCUDO del Club + wordmark de texto.

  Igual que el portal en vivo (`.pp-brand` de portal.html): escudo a la
  izquierda y el nombre al lado. El wordmark es texto —"Promesas." con el punto
  en rojo— seguido del módulo, con versión corta para móvil.

  El escudo es el oficial (`portal/Logo_Club.png` del repo promesas-infra),
  reducido a 64 y 160 px en `public/img/promesas/`. Nunca la marca de ProTaper.
--}}
@php
    $marca  = config('portal.marca', 'Promesas');
    $modulo = config('portal.modulo', 'Evaluación de Talento');
    $corto  = config('portal.modulo_corto', 'Talento');
@endphp
<div class="app-logo">
    <img class="app-escudo" src="{{ asset('img/promesas/escudo-64.png') }}" alt="" width="32" height="32"
         onerror="this.style.display='none'">
    <span class="app-wordmark">{{ $marca }}<span class="punto">.</span><span class="logo-full"> {{ $modulo }}</span><span class="logo-short"> {{ $corto }}</span></span>
</div>
