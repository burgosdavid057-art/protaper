{{--
  _logo — Wordmark de la cabecera.

  Sigue la convención de las apps del Portal Promesas (referencia:
  `portal/apps/camp-admin/index.html`): el logo NO es un SVG de marca, es un
  **wordmark de texto** "Promesas." con el punto en rojo, seguido del nombre del
  aplicativo, y con versión corta para móvil.

  Esto se desarrolla para el Club Promesas, así que la marca de la cabecera es la
  del Club, no la de ProTaper. Configurable en `config/portal.php` por si algún
  día se vuelve a desplegar como producto suelto.
--}}
@php
    $marca  = config('portal.marca', 'Promesas');
    $modulo = config('portal.modulo', 'Evaluación de Talento');
    $corto  = config('portal.modulo_corto', 'Talento');
@endphp
<div class="app-logo">{{ $marca }}<span>.</span><span class="logo-full"> {{ $modulo }}</span><span class="logo-short"> {{ $corto }}</span></div>
