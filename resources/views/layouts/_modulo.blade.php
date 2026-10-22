{{-- Dentro del CRM del Club (iframe en el mismo dominio). Le cuenta a la sección
     «Evaluación de Talento» cuánto mide la página y en qué pantalla está —así el
     CRM ajusta el alto y marca la pestaña— y toma el fondo de la sección para que
     el módulo no se vea como una caja pegada. Fuera de un iframe no hace nada. --}}
<script>
(function(){
  if (window.parent === window) return;
  var raiz = document.documentElement;

  function fondo(){
    try {
      for (var el = window.frameElement; el; el = el.parentElement) {
        var c = getComputedStyle(el).backgroundColor;
        if (c && c !== 'transparent' && c !== 'rgba(0, 0, 0, 0)') { raiz.style.setProperty('--fondo-modulo', c); return; }
      }
    } catch (e) {}
  }
  function avisar(){
    try {
      parent.postMessage({
        talento: 'estado',
        alto: Math.ceil(raiz.getBoundingClientRect().height),
        ruta: location.pathname + location.search,
        vista: document.body ? (document.body.getAttribute('data-vista') || '') : ''
      }, location.origin);
    } catch (e) {}
  }

  fondo();
  avisar();
  window.addEventListener('load', avisar);
  if (window.ResizeObserver && document.body) new ResizeObserver(avisar).observe(document.body);
  // El CRM cambió de tema: el iframe se entera por `storage` (es otro documento).
  window.addEventListener('storage', function(ev){ if (ev.key === 'pp_theme') setTimeout(fondo, 60); });
})();
</script>
