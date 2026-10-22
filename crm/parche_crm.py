"""Engancha Evaluación de Talento al CRM del Club (SISPRO).

direccion.html y modulos.js son archivos VIVOS que el gestor edita en producción:
este parche se aplica SIEMPRE sobre la copia recién bajada del servidor, nunca
sobre una copia vieja. Es idempotente: si ya está aplicado, no cambia nada.

Uso:  python parche_crm.py <direccion.html> <modulos.js> <version-talento.js>
Escribe los dos archivos en su sitio y muestra qué insertó.
"""
import sys
from pathlib import Path

MARCA = "S-talento"


def insertar(texto, ancla, bloque, antes=True, nombre=""):
    if bloque.strip().splitlines()[0] in texto:
        print(f"  = {nombre}: ya estaba")
        return texto
    n = texto.count(ancla)
    if n != 1:
        sys.exit(f"ERROR {nombre}: el ancla aparece {n} veces (se esperaba 1). El vivo cambió: revisar a mano.")
    print(f"  + {nombre}")
    return texto.replace(ancla, bloque + ancla) if antes else texto.replace(ancla, ancla + bloque)


def direccion(t, version):
    nav = (
        '        <div class="nav-item" id="navTalento" data-section="secTalento" style="display:none">\n'
        '          <span class="nav-icon"><i data-lucide="user-search"></i></span><span class="nav-label">Evaluación de Talento</span>\n'
        '        </div>\n'
    )
    t = insertar(t, '        <div class="nav-item" id="navDocumentosLegales"', nav, nombre="menú lateral (Operaciones)")

    seccion = f'''      <!-- {MARCA} (David, 22-oct) · Evaluación de Talento. La app vive en /club/talento (Laravel) y se
           muestra aquí en un iframe del MISMO dominio: barra lateral, título y pestañas son del CRM.
           Sin segundo login: la app valida el token del CRM contra el club-api (cp-quien-soy).
           Lógica en talento.js (a pedido, ver A_PEDIDO). -->
      <section class="section" id="secTalento">
        <style>
          #secTalento .talento-marco{{ display:block; width:100%; min-height:480px; border:0; background:transparent; }}
        </style>
        <header class="pz-cab">
          <div><h1 class="pz-h1">Evaluación de Talento</h1><p class="pz-sub">Procesos de selección: pruebas cognitiva, DISC y situacional, antecedentes e informe con IA de cada candidato.</p></div>
          <div class="pz-acc"><button class="btn btn-primary" type="button" data-talento-ir="/admin/procesos/crear"><i data-lucide="plus"></i> Nuevo proceso</button></div>
        </header>
        <div class="tab-nav tabs-uline" id="talentoNav" data-sp-fijo="1">
          <button class="tab-btn active" type="button" data-talento-ir="/admin">Resumen</button>
          <button class="tab-btn" type="button" data-talento-ir="/admin/procesos">Procesos</button>
          <button class="tab-btn" type="button" data-talento-ir="/admin/cuestionarios">Cuestionarios</button>
          <button class="tab-btn" type="button" data-talento-ir="/admin/evaluados">Evaluados</button>
          <button class="tab-btn" type="button" data-talento-ir="/admin/compatibilidad">Compatibilidad</button>
          <button class="tab-btn" type="button" data-talento-ir="/admin/equipos">Equipos</button>
          <button class="tab-btn" type="button" data-talento-ir="/admin/reportes">Informes</button>
          <span class="tabs-uline-ind"></span>
        </div>
        <iframe id="talentoFrame" class="talento-marco" title="Evaluación de Talento"></iframe>
      </section>
'''
    t = insertar(t, '      <section class="section sp-pastillas" id="secCartera">', seccion, nombre="sección secTalento")

    t = insertar(t, "    secCartera: [",
                 f"    secTalento: ['talento.js?v={version}'],   // {MARCA}\n",
                 nombre="carga a pedido (A_PEDIDO)")

    menu = f'''<script id="talentoNavJs">
/* {MARCA} · El menú lateral lo arma MOD_NAV (sispro-app) y Evaluación de Talento no está ahí:
   se muestra aquí con la misma regla. Va ANTES de portalDeeplink, que rebota al Portal si el
   ítem de la sección está escondido. siteadmin ya lo ve por la regla general. */
(function(){{
  try {{
    var u = (typeof getUser === 'function') ? getUser() : null;
    if (!u || u.rol === 'siteadmin') return;
    var tiene = (u.modulos instanceof Array) && u.modulos.indexOf('talento') !== -1;
    if (!tiene || (typeof spMigrado === 'function' && spMigrado(u, 'talento'))) return;
    ['navTalento', 'lblSecOperaciones'].forEach(function(id){{ var el = document.getElementById(id); if (el) el.style.display = ''; }});
  }} catch (e) {{}}
}})();
</script>
'''
    t = insertar(t, '<script id="spAPedidoJs">', menu, nombre="permiso del menú (talentoNavJs)")
    return t


def modulos(t):
    linea = (
        f"  // {MARCA} (David, 22-oct) · Evaluación de Talento: selección de personal con pruebas e informe con IA.\n"
        "  // App aparte (/club/talento, Laravel) que se ve DENTRO de su sección, con la sesión del CRM.\n"
        "  { mod:'talento',                area:'oper', label:'Evaluación de Talento',   section:'secTalento',           icon:'user-add',        lucide:'user' },\n"
    )
    t = insertar(t, "  { mod:'documentos_legales',", linea, nombre="catálogo SP_MODULOS")
    t = insertar(t, "  documentos_legales:    '",
                 "  talento:               'Procesos de selección: pruebas cognitiva, DISC y situacional, verificación de antecedentes e informe con IA de cada candidato.',\n",
                 nombre="descripción")
    ancla = "var SP_NUNCA_COACH = ['cartera', "
    if "'talento'" in t.split(ancla)[1].split("];")[0]:
        print("  = SP_NUNCA_COACH: ya estaba")
    else:
        if t.count(ancla) != 1:
            sys.exit(f"ERROR SP_NUNCA_COACH: el ancla aparece {t.count(ancla)} veces. El vivo cambió: revisar a mano.")
        t = t.replace(ancla, ancla + "'talento', ", 1)
        print("  + SP_NUNCA_COACH (un coach no la ve aunque tenga la casilla)")
    return t


if __name__ == "__main__":
    dir_html, mod_js, version = Path(sys.argv[1]), Path(sys.argv[2]), sys.argv[3]
    print(dir_html.name)
    d = dir_html.read_bytes().decode("utf-8")
    dir_html.write_bytes(direccion(d, version).encode("utf-8"))
    print(mod_js.name)
    m = mod_js.read_bytes().decode("utf-8")
    mod_js.write_bytes(modulos(m).encode("utf-8"))
