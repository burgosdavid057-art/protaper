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
<meta name="theme-color" content="#1c1c20">
<link rel="icon" type="image/png" href="{{ asset('img/promesas/escudo-64.png') }}">
<link rel="apple-touch-icon" href="{{ asset('img/promesas/escudo-160.png') }}">

<script>
/* Tema del portal. Va en el <head> y ANTES de la hoja para que no haya destello.

   Prioridad:  ?tema= (el servidor lo guardó en cookie)  →  localStorage.pp_theme
               →  el tema del sistema.
   El servidor solo lo sabe si llegó por URL o cookie: el portal abre ProTaper en
   OTRO origen con `?tema=`, y el 302 a /login se llevaba el query string. */
(function(){
  var SERVIDOR = {!! json_encode($temaPortal ?? null) !!};
  var raiz = document.documentElement;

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
  if (valido(SERVIDOR)){
    tema = SERVIDOR;
    if (guardado !== SERVIDOR){ try{ localStorage.setItem('pp_theme', SERVIDOR); }catch(e){} }
  } else if (valido(guardado)){
    tema = guardado;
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

<style id="protaperPortalSkin">
/* === PORTAL PROMESAS · tokens (claro por defecto, oscuro = html.pp-dark) ===
   Copiados del sistema vivo. Los valores de contraste están medidos allá:
   `--pp-soft` #616d86 da 4.62 sobre el fondo claro, `--pp-red-solido` 4.60 con
   texto blanco, `--pp-red-txt` 4.91 sobre blanco. */
:root{
  --acento:#ef4444;
  --a-05:color-mix(in srgb,var(--acento) 5%,transparent);
  --a-10:color-mix(in srgb,var(--acento) 10%,transparent);
  --a-16:color-mix(in srgb,var(--acento) 16%,transparent);
  --pp-bg:color-mix(in srgb,var(--acento) 3%,#f4f5f7);
  --pp-surface:color-mix(in srgb,var(--acento) 2%,#fafbfc);
  --pp-card:#ffffff;
  --pp-border:color-mix(in srgb,var(--acento) 6%,#e3e6ea);
  --pp-text:#1a1a2e;--pp-soft:#616d86;
  --pp-sky:#38bdf8;--pp-navy:#1d4ed8;--pp-red:var(--acento);--pp-green:#22c55e;--pp-warn:#f59e0b;
  --pp-red-solido:#d53d3d;--pp-red-txt:#d53d3d;
  --pp-chrome-soft:#9d9da6;
  --pp-header:#1c1c20;--ctl-border:color-mix(in srgb,var(--acento) 6%,#dde1ec);
  --row-hover:var(--a-05);--td-line:color-mix(in srgb,var(--pp-border) 60%,transparent);
  --pp-r-sm:3px;--pp-r:5px;--pp-r-lg:8px;
  --f-txt:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;
  --f-dis:'Outfit','Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;
  --pp-shadow:0 1px 3px rgba(16,24,40,.08);
  --pp-foco:#0284c7;
  color-scheme:light;
}
html.pp-dark{
  --pp-bg:#0d0d0f;--pp-surface:#141417;--pp-card:#18181b;
  --pp-border:rgba(255,255,255,.10);
  --pp-text:#ededf0;--pp-soft:#9d9da6;
  --pp-red-solido:#d53d3d;--pp-red-txt:#ef4444;
  --pp-chrome-soft:#9d9da6;
  --pp-header:#131316;--ctl-border:rgba(255,255,255,.14);--row-hover:rgba(255,255,255,.04);--td-line:rgba(255,255,255,.05);
  --pp-shadow:none;
  color-scheme:dark;
}

/* === Remapeo de las variables de ProTaper al sistema del portal ========== */
:root{
  --gris-bg:var(--pp-bg);
  --gris-superficie:var(--pp-surface);
  --gris-bg-2:color-mix(in srgb,var(--acento) 4%,#eceef2);
  --blanco:#ffffff;                 /* trampa (a): sigue siendo blanco */
  --pt-superficie:var(--pp-card);

  --borde:var(--pp-border);
  --borde-fuerte:var(--ctl-border);
  --borde-tabla:var(--td-line);
  --gris-borde:var(--pp-border);

  --texto:var(--pp-text);
  --texto-2:var(--pp-soft);
  --texto-3:var(--pp-soft);
  --gris-texto:var(--pp-soft);

  --negro:var(--pp-header);         /* pills oscuras, timer, paso activo */
  --negro-2:#26262b;
  --negro-3:#34343a;

  --amarillo:var(--pp-red-solido);  /* el acento es el rojo del Club */
  --amarillo-hover:#bf3434;
  --amarillo-dark:#b45309;          /* trampa (b): "nivel medio" = ámbar */

  --verde:#15803d;
  --rojo:var(--pp-red-txt);
  --azul:var(--pp-navy);
  --naranja:#b45309;

  --radio:var(--pp-r-lg); --radio-sm:var(--pp-r);
  --font:var(--f-txt);
  --foco:0 0 0 3px var(--pp-foco);
  --sh-1:var(--pp-shadow);
  --sh-2:0 4px 12px rgba(16,24,40,.08);
  --sh-3:0 12px 28px rgba(16,24,40,.12);
}
html.pp-dark{
  --gris-bg-2:#222226;
  --pt-superficie:var(--pp-card);
  --negro:#26262b; --negro-2:#2e2e34; --negro-3:#3a3a41;
  --amarillo-dark:#fbbf24;
  --verde:#4ade80;

  /* Los `-bg` semánticos eran tintes claros con texto oscuro: en oscuro se
     invierten a tinte translúcido + texto claro. */
  --verde-bg:rgba(34,197,94,.12);   --verde-dark:#4ade80;
  --rojo-bg:rgba(239,68,68,.12);    --rojo-dark:#f87171;
  --azul-bg:rgba(56,189,248,.12);   --azul-dark:#7dd3fc;
  --ambar-bg:rgba(245,158,11,.12);  --ambar-dark:#fbbf24;

  --sh-2:0 4px 14px rgba(0,0,0,.45);
  --sh-3:0 12px 30px rgba(0,0,0,.55);
}

/* Tipografía: Outfit para títulos y cifras, como en el portal */
body{ font-family:var(--f-txt); }
h1.page-title, .stat-value, .app-logo{ font-family:var(--f-dis); }
h1.page-title{ font-weight:800; }
.stat-value{ font-weight:800; font-variant-numeric:tabular-nums; }

/* Botones: el principal es el rojo sólido del portal (`.btn-p`) */
.btn-primary, .btn-accent{ background:var(--pp-red-solido); border-color:var(--pp-red-solido); color:#fff; }
.btn-primary:hover, .btn-accent:hover{ background:var(--amarillo-hover); border-color:var(--amarillo-hover); }
.btn-secondary{ background:var(--pp-card); color:var(--pp-text); border-color:var(--ctl-border); }
.wizard-dot.is-done{ color:#fff; }
/* Las competencias del perfil van en etiquetas y algunas son frases largas:
   deben poder partirse o desbordan la pantalla del celular. */
.badge{ border-radius:var(--pp-r-sm); white-space:normal; max-width:100%; }
.form-input:focus{ border-color:var(--pp-foco); }

/* Trampa (a): los 7 fondos que usaban --blanco */
html.pp-dark .card,
html.pp-dark .card-tight,
html.pp-dark .stat-card,
html.pp-dark .btn-secondary,
html.pp-dark .form-input,
html.pp-dark .tabla,
html.pp-dark .wizard-dot{ background:var(--pt-superficie); }
.tabla tbody tr:hover td{ background:var(--row-hover); }
html.pp-dark .tabla thead th{ background:var(--pp-surface); }
html.pp-dark select.form-input option{ background:var(--pp-card); color:var(--pp-text); }

/* Hex que quedaron dentro del sistema de diseño (no en :root) */
.form-label{ color:var(--pp-soft); }
.form-input::placeholder{ color:var(--pp-soft); }
html.pp-dark .btn-secondary:hover{ border-color:rgba(255,255,255,.30); background:var(--gris-bg-2); }
.badge-amarillo{ background:var(--a-10); color:var(--pp-red-txt); border-color:var(--a-16); }
/* Ámbar = "a medias" (mejorable, alerta media). No confundir con el acento rojo. */
.badge-ambar{ background:var(--ambar-bg); color:var(--ambar-dark); border-color:color-mix(in srgb,var(--pp-warn) 45%,transparent); }
html.pp-dark .badge-gris{ background:rgba(255,255,255,.06); color:var(--pp-soft); border-color:var(--pp-border); }
html.pp-dark .badge-verde{ border-color:rgba(34,197,94,.35); }
html.pp-dark .badge-rojo{ border-color:rgba(239,68,68,.35); }
html.pp-dark .badge-azul{ border-color:rgba(56,189,248,.35); }
html.pp-dark .timer-pill.is-warning{ border-color:rgba(245,158,11,.40); }
html.pp-dark .timer-pill.is-urgent{ border-color:rgba(239,68,68,.40); }
.file-upload-label:hover{ background:var(--a-05); border-color:var(--pp-red); }
html.pp-dark .file-upload-label{ background:rgba(255,255,255,.03); border-color:rgba(255,255,255,.22); }
.section-title::before{ background:var(--pp-red); border-radius:1px; }
.progress-bar-fill{ background:var(--pp-red); }
.progress-bar-fill.is-low{ background:var(--rojo); }
.progress-bar-fill.is-mid{ background:var(--pp-warn); }
::selection{ background:var(--pp-red-solido); color:#fff; }

a:focus-visible, button:focus-visible, input:focus-visible,
select:focus-visible, textarea:focus-visible, [tabindex]:focus-visible{
  outline:3px solid var(--pp-foco); outline-offset:2px;
}

/* ══════════════════════════════════════════════════════════════════════════
   CABECERA — chrome gris con borde rojo, wordmark y pestañas
   ══════════════════════════════════════════════════════════════════════════ */
.app-header{
  background:var(--pp-header); color:#fff; padding:0 18px;
  display:flex; align-items:center; gap:0; min-height:56px;
  border-bottom:3px solid var(--pp-red);
  position:sticky; top:0; z-index:100; overflow-x:auto;
}
.app-logo{
  display:flex; align-items:center; gap:10px;
  font-size:15px; font-weight:800; letter-spacing:-.01em; color:#fff; white-space:nowrap;
  padding:11px 18px 11px 0; margin-right:6px;
  border-right:1px solid rgba(255,255,255,.1);
}
.app-escudo{ width:32px; height:32px; flex:0 0 auto; object-fit:contain; }
.app-logo .punto{ color:var(--pp-red); }
.app-logo .logo-full,
.app-logo .logo-short{ color:#fff; font-weight:600; }
.logo-full{ display:inline; }
.logo-short{ display:none; }

.tabs{ display:flex; align-self:stretch; }
.tab{
  display:inline-flex; align-items:center; gap:.4rem;
  padding:0 12px; font-size:13px; font-weight:600; color:var(--pp-chrome-soft);
  cursor:pointer; text-decoration:none; white-space:nowrap;
  border-bottom:3px solid transparent; margin-bottom:-3px; transition:color .15s, border-color .15s;
}
.tab:hover{ color:#fff; }
.tab.active{ color:#fff; border-bottom-color:var(--pp-red); }

.hdr-right{ margin-left:auto; display:flex; align-items:center; gap:8px; padding-left:14px; }
.hdr-user{ color:var(--pp-chrome-soft); font-size:12px; font-weight:600; white-space:nowrap; }
.pub-link{
  display:inline-flex; align-items:center; min-height:34px;
  font-size:12px; font-weight:600; color:#e4e4e7; text-decoration:none;
  padding:0 12px; border:1px solid rgba(255,255,255,.14); border-radius:var(--pp-r);
  white-space:nowrap; background:rgba(255,255,255,.07); cursor:pointer; font-family:inherit;
}
.pub-link:hover{ color:#fff; background:rgba(255,255,255,.14); }

/* Toggle de tema — el botón de icono del portal (`.icobtn`) */
#ppToggle{
  width:34px; height:34px; flex:0 0 auto; padding:0;
  display:inline-flex; align-items:center; justify-content:center;
  background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.14);
  border-radius:var(--pp-r); color:#cbd5e6; cursor:pointer;
}
#ppToggle:hover{ background:rgba(255,255,255,.14); color:#fff; }
#ppToggle svg{ width:16px; height:16px; }
#ppToggle .pp-sun{ display:none; }
html.pp-dark #ppToggle .pp-sun{ display:block; }
html.pp-dark #ppToggle .pp-moon{ display:none; }

/* Crédito del equipo que construye el sistema, como el «By CAPE» del pie del
   portal. Discreto: la marca de la página es el Club. */
.pp-by{
  display:flex; align-items:center; justify-content:center; gap:7px;
  padding:18px 16px 26px; color:var(--pp-soft);
  font-size:10.5px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
}
.pp-by img{ width:52px; height:auto; display:block; }

/* Impresión / PDF del informe: sin cabecera, pie ni botones. (El botón quita
   el tema oscuro mientras imprime.) */
@media print{
  .app-header, .pp-by, .no-print, form{ display:none !important; }
  body{ background:#fff !important; }
  .main{ max-width:none; padding:0; }
  .card, .ev-sit, .equipo{ break-inside:avoid; box-shadow:none !important; }
}

/* Siete pestañas + el lado derecho no caben en una laptop: primero se va el
   nombre del usuario y luego el nombre largo del módulo. */
@media (max-width:1440px){ .hdr-user{ display:none; } }
@media (max-width:1180px){
  .app-logo .logo-full{ display:none; }
  .app-logo .logo-short{ display:inline; }
  /* Las pestañas bajan a su propia fila (con scroll si hace falta). */
  .app-header{ flex-wrap:wrap; overflow-x:visible; }
  .app-logo{ border-right:0; }
  .tabs{ order:3; flex:0 0 100%; overflow-x:auto; scrollbar-width:none;
    border-top:1px solid rgba(255,255,255,.08); margin:0 -18px; padding:0 8px; }
  .tabs::-webkit-scrollbar{ display:none; }
  .tab{ padding:12px 10px; }
}

@media (max-width:640px){
  .app-header{ padding:0 10px; }
  .tabs{ margin:0 -10px; padding:0 4px; }
  .app-logo{ font-size:13px; padding:10px 10px 10px 0; gap:8px; }
  .app-escudo{ width:28px; height:28px; }
  .logo-full{ display:none; }
  .logo-short{ display:inline; }
  .tab{ padding:0 10px; font-size:12px; }
  .hdr-user{ display:none; }
}
</style>
