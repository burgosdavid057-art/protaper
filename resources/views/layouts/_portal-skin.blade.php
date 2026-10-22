{{--
  ============================================================================
  _portal-skin — Tema del Portal Promesas para ProTaper.

  SIGUE EL SISTEMA VIVO DEL PORTAL (sep-2026), no el de julio. La referencia es
  el portal del deportista en producción (`davidburgos.dev/deportista/`); el de
  `portal/apps/` del repo va atrasado. Lo que cambió respecto a camp-admin:

    · Chrome GRIS NEUTRO (`--pp-header:#1c1c20`, oscuro `#131316`), no azul
      marino — decisión S165c del gestor.
    · Radios rectos 3/5/8 (`--pp-r-sm/--pp-r/--pp-r-lg`), petición del 31-ago.
    · Outfit para títulos y cifras (`--f-dis`), Inter para leer (`--f-txt`).
    · El ACENTO es el rojo del Club (`--acento`) y las superficies llevan un 3 %
      de él. Tres rojos: `--pp-red` (marca, sin texto), `--pp-red-solido`
      (fondo con texto blanco) y `--pp-red-txt` (rojo que es texto).
    · Tema por defecto = el del SISTEMA cuando `pp_theme` está vacío, y se
      decide en el <head> antes de pintar.
    · Toggle = botón cuadrado de icono (luna/sol), no la píldora.

  Lo que se mantiene: tokens `--pp-*` en `:root` + `html.pp-dark`, preferencia
  en `localStorage.pp_theme`, cabecera con borde inferior rojo de 3px, wordmark
  de TEXTO del Club y un segundo bloque que remapea las variables de ProTaper.

  DOS TRAMPAS DEL SISTEMA DE PROTAPER (auditadas, no supuestas):

  a. `--blanco` es FONDO en 7 reglas (.card, .card-tight, .stat-card,
     .btn-secondary, .form-input, .tabla, .wizard-dot) pero TEXTO en 5
     (.btn-primary, .badge-negro, .timer-pill, .wizard-dot.is-active,
     .doc-remove:hover). Se deja blanco y se sobrescriben los 7 fondos a mano.

  b. `--amarillo` era el acento y `--amarillo-dark` las vistas lo usan como
     color de "nivel medio" (entre verde y rojo). Por eso el acento pasa al
     rojo pero `--amarillo-dark` pasa al ÁMBAR: si también fuera rojo, un 60 %
     se vería igual que un 20 %.

  Si añades una vista: nada de hex en `style=`, que un estilo inline le gana a
  esta hoja.
  ============================================================================
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
@php
    // Marca de la instancia (config/portal.php). Los colores llegan validados
    // como hex: van dentro del <style> y no deben poder romperlo.
    $acentoBase        = \App\Support\Portal::acento('base');
    $acentoSolido      = \App\Support\Portal::acento('solido');
    $acentoTexto       = \App\Support\Portal::acento('texto');
    $acentoTextoOscuro = \App\Support\Portal::acento('texto_oscuro');
    $favicon           = \App\Support\Portal::imagen('favicon');
    $iconoGrande       = \App\Support\Portal::imagen('logo_grande') ?? $favicon;
@endphp
<meta name="theme-color" content="#1c1c20">
@if ($favicon)
<link rel="icon" type="image/png" href="{{ $favicon }}">
@endif
@if ($iconoGrande)
<link rel="apple-touch-icon" href="{{ $iconoGrande }}">
@endif

<script>
/* Tema del portal. Va en el <head> y ANTES de la hoja para que no haya destello.

   Prioridad:  ?tema= (el servidor lo guardó en cookie)  →  localStorage.pp_theme
               →  el tema del sistema.
   El servidor solo lo sabe si llegó por URL o cookie: el portal abre esta app en
   OTRO origen con `?tema=`, y el 302 a /login se llevaba el query string. */
(function(){
  var SERVIDOR = {!! json_encode($temaPortal ?? null) !!};
  var raiz = document.documentElement;
  // Dentro del CRM (iframe): sin cabecera ni pie propios, y se marca antes de
  // pintar para que no aparezcan un instante.
  var enModulo = window.parent !== window;
  if (enModulo) raiz.classList.add('en-modulo');

  function valido(t){ return t === 'light' || t === 'dark'; }
  function cookie(t){
    try{
      document.cookie = 'pp_theme=' + t + ';path=/;max-age=' + (60*60*24*365) + ';samesite=Lax'
        + (location.protocol === 'https:' ? ';secure' : '');
    }catch(e){}
  }
  function paint(t){
    raiz.classList.toggle('pp-dark', t === 'dark');
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.content = t === 'dark' ? '#131316' : '#1c1c20';
    var b = document.getElementById('ppToggle');
    if (b){
      b.setAttribute('aria-pressed', t === 'dark' ? 'true' : 'false');
      b.title = t === 'dark' ? 'Pasar a tema claro' : 'Pasar a tema oscuro';
    }
  }
  function set(t){
    try{ localStorage.setItem('pp_theme', t); }catch(e){}
    cookie(t); paint(t);
  }

  var guardado = null;
  try{ guardado = localStorage.getItem('pp_theme'); }catch(e){}
  var tema;
  if (enModulo && valido(guardado)){
    tema = guardado;   // mismo dominio que el CRM: su preferencia manda sobre la cookie
  } else if (valido(SERVIDOR)){
    tema = SERVIDOR;
    if (guardado !== SERVIDOR){ try{ localStorage.setItem('pp_theme', SERVIDOR); }catch(e){} }
  } else if (valido(guardado)){
    tema = guardado;
  } else if (enModulo) {
    tema = 'light';   // el CRM, sin preferencia guardada, va en claro (app-theme.js)
  } else {
    tema = (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
  }

  window.ppTema   = function(){ return raiz.classList.contains('pp-dark') ? 'dark' : 'light'; };
  window.ppToggle = function(){ set(window.ppTema() === 'dark' ? 'light' : 'dark'); };

  paint(tema);

  document.addEventListener('DOMContentLoaded', function(){
    paint(window.ppTema());
    var b = document.getElementById('ppToggle');
    if (b) b.onclick = window.ppToggle;
  });

  /* Sin preferencia guardada, sigue al sistema si este cambia. */
  if (window.matchMedia){
    var mq = matchMedia('(prefers-color-scheme: dark)');
    var alCambiar = function(e){
      var g = null; try{ g = localStorage.getItem('pp_theme'); }catch(_){}
      if (!valido(g)) paint(e.matches ? 'dark' : 'light');
    };
    if (mq.addEventListener) mq.addEventListener('change', alCambiar);
  }

  /* Cambio de tema en otra pestaña del mismo origen. */
  window.addEventListener('storage', function(ev){
    if (ev.key === 'pp_theme' && valido(ev.newValue)){ cookie(ev.newValue); paint(ev.newValue); }
  });
})();
</script>

{{-- Colores de la instancia (config/portal.php). El resto del tema está en
     resources/css/app.css con los del Club; esto los pisa si el .env trae otros. --}}
<style id="temaPortal">
:root{--acento:{{ $acentoBase }};--pp-red-solido:{{ $acentoSolido }};--pp-red-txt:{{ $acentoTexto }}}
html.pp-dark{--pp-red-solido:{{ $acentoSolido }};--pp-red-txt:{{ $acentoTextoOscuro }}}
</style>
