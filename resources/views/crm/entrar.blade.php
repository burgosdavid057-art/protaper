<!DOCTYPE html>
{{-- Entrada desde el CRM del Club. Corre dentro de la sección «Evaluación de
     Talento» de SISPRO (mismo dominio), toma el token de la sesión del Portal y
     lo manda al servidor, que es quien decide. Ver CrmEntradaController. --}}
<html lang="es" class="en-modulo {{ ($temaPortal ?? null) === 'dark' ? 'pp-dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ config('portal.modulo') }}</title>
    @vite(['resources/css/app.css'])
    @include('layouts._portal-skin')
</head>
<body data-vista="crm.entrar">
    <main class="main">
        <div class="crm-entrada" role="status" aria-live="polite">
            <span class="crm-entrada-punto" aria-hidden="true"></span>
            <p id="crmMsg">Abriendo {{ config('portal.modulo') }}…</p>
            <a id="crmPortal" class="btn-secondary" href="{{ config('portal.url') ?: '/' }}" target="_top" hidden>Ir al Portal Promesas</a>
        </div>
    </main>
    @include('layouts._modulo')
<script>
(function(){
  var destino = @json($destino);
  var msg = document.getElementById('crmMsg'), portal = document.getElementById('crmPortal');
  function decir(texto, conPortal){
    msg.textContent = texto;
    portal.hidden = !conPortal;
    document.documentElement.classList.add('crm-entrada-fin');
  }

  // La sesión del CRM vive en el navegador (session.js del Portal): primero la de
  // esta pestaña, luego la compartida entre pestañas.
  var cp = null;
  try { cp = JSON.parse(sessionStorage.getItem('cp_user') || localStorage.getItem('cp_user') || 'null'); } catch (e) {}
  if (!cp || !cp.token) { decir('Entra al Portal Promesas para abrir este módulo.', true); return; }

  fetch(@json(route('crm.entrar.store')), {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({ token: cp.token, destino: destino })
  }).then(function(r){
    return r.json().catch(function(){ return {}; }).then(function(d){ return { ok: r.ok, d: d }; });
  }).then(function(res){
    if (res.ok && res.d.ir) { location.replace(res.d.ir); return; }
    decir(res.d.mensaje || 'No se pudo abrir el módulo. Inténtalo de nuevo.', !!res.d.portal);
  }).catch(function(){
    decir('No hay conexión. Revisa tu internet e inténtalo de nuevo.', false);
  });
})();
</script>
</body>
</html>
