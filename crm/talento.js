/* ============================================================================
   EVALUACIÓN DE TALENTO dentro de SISPRO (David, 22-oct-2026)

   La app vive en /club/talento (Laravel, mismo dominio que el CRM) y se muestra
   aquí, en la sección `secTalento`, dentro de un iframe: la barra lateral, el
   título y las pestañas son del CRM; el panel es de la app.

   Sin segundo login: el iframe entra por /club/talento/crm/entrar, que toma el
   token de la sesión del CRM (`cp_user`, mismo dominio) y lo valida contra el
   club-api (`cp-quien-soy`). Entra quien sea siteadmin o tenga la casilla
   «Evaluación de Talento» (llave `talento`) en el Panel de Usuarios.

   Se carga a pedido (A_PEDIDO en direccion.html) la primera vez que se abre.
   ========================================================================== */
(function(){
  var BASE = typeof window.TALENTO_BASE === 'string' ? window.TALENTO_BASE : 'talento';   // relativo a /club/ (la prueba local usa '')
  var listo = false;              // el panel ya abrió sesión: las pestañas van directo
  var ultimaRuta = '/admin';

  function marco(){ return document.getElementById('talentoFrame'); }
  function nav(){ return document.getElementById('talentoNav'); }

  function abrir(ruta){
    var f = marco(); if (!f) return;
    ultimaRuta = ruta;
    f.src = listo ? (BASE + ruta) : (BASE + '/crm/entrar?destino=' + encodeURIComponent(ruta));
    marcar(ruta);
  }

  // La pestaña activa es la de la ruta más larga que encaje (/admin/evaluados/5 → Evaluados).
  function marcar(ruta){
    var n = nav(); if (!n) return;
    var mejor = null, largo = -1;
    n.querySelectorAll('.tab-btn[data-talento-ir]').forEach(function(b){
      var r = b.getAttribute('data-talento-ir');
      var encaja = r === '/admin' ? (ruta === '/admin' || ruta === '/admin/') : (ruta === r || ruta.indexOf(r + '/') === 0 || ruta.indexOf(r + '?') === 0);
      if (encaja && r.length > largo) { mejor = b; largo = r.length; }
    });
    if (!mejor) return;   // pantallas sin pestaña propia (Mi cuenta…): se deja la que estaba
    n.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.toggle('active', b === mejor); });
    if (typeof cartSliderMover === 'function') requestAnimationFrame(function(){ cartSliderMover(n); });
  }

  // Lo que cuenta el panel (layouts/_modulo.blade.php): su alto y en qué pantalla está.
  window.addEventListener('message', function(ev){
    if (ev.origin !== location.origin || !ev.data || ev.data.talento !== 'estado') return;
    var f = marco(); if (!f || ev.source !== f.contentWindow) return;
    var ruta = String(ev.data.ruta || '').replace(/^\/club\/talento/, '');
    if (ruta.indexOf('/admin') === 0) { listo = true; ultimaRuta = ruta; marcar(ruta.split('?')[0]); }
    var alto = Math.max(480, Math.min(40000, parseInt(ev.data.alto, 10) || 0));
    f.style.height = alto + 'px';
  });

  document.addEventListener('click', function(ev){
    var b = ev.target.closest('#secTalento [data-talento-ir]'); if (!b) return;
    ev.preventDefault();
    abrir(b.getAttribute('data-talento-ir'));
  });

  // Primera vez que se abre la sección: el panel arranca en el Resumen. Las siguientes
  // se deja donde quedó (volver de otro módulo no lo devuelve al inicio).
  sectionLoaders['secTalento'] = function(){
    var f = marco();
    if (f && !f.getAttribute('src')) abrir(ultimaRuta);
    if (typeof hideLoader === 'function') hideLoader();
    var n = nav();
    if (n && typeof cartSliderMover === 'function') requestAnimationFrame(function(){ cartSliderMover(n); });
  };
})();
