# ProTaper — Documento de Traspaso (Handoff)

> **Propósito:** contexto completo del proyecto para que otro asistente continúe.
> El usuario está insatisfecho con el ida y vuelta (sobre todo en el diseño y en bugs
> que llegaron a producción). Lee este documento completo antes de tocar nada.
> **Sé honesto sobre lo que está verificado y lo que no. No declares "listo" sin probar.**

Fecha del traspaso: 2026-06-14

---

## 0. Lo más importante / contexto humano

- Es una **plataforma de evaluaciones psicométricas para RRHH** ("ProTaper"). Una empresa
  envía un link a un candidato; el candidato se registra, sube documentos, hace 3 pruebas
  (cognitiva, DISC, situacional) y al final ve un **agradecimiento**. El **informe con IA
  es solo para el admin** (Gestión Humana).
- El usuario ya reportó **varias rondas de feedback**. Históricamente los problemas han sido:
  1. Diseño: primero "muy suave", luego se hizo **neo-brutalista** y lo rechazó, ahora está
     en **moderno-empresarial** (Linear/Stripe/Vercel). **No volver a brutalismo.**
  2. Bugs que llegaron a producción (registro no enviaba, BD bloqueada).
- El usuario prueba **directamente en su dominio** (`https://davidburgos.dev/rrhhpromesas`), no en local.
- **Recomendación fuerte para el siguiente turno:** hacer una **corrida manual completa real**
  en el dominio (registrarse de verdad con archivos, hacer las 3 fases, enviar, y abrir el
  informe como admin) ANTES de prometer que algo funciona. Yo NO hice esa corrida completa
  end-to-end en producción (evité crear datos reales), y esa es probablemente la causa de que
  se le hayan escapado bugs.

---

## 1. ⚠️ Confusión de rutas (IMPORTANTE)

- **El directorio de trabajo de la sesión (cwd) es:**
  `C:\Users\USER\OneDrive\Documentos\Desarrollo\N8N\rh` ← **esto NO es el proyecto.**
  `rh` parece ser un proyecto vacío de un plan antiguo (plataforma de empleabilidad).
- **El proyecto REAL está en:**
  `C:\Users\USER\OneDrive\Documentos\Desarrollo\N8N\protaper`
- Siempre usa rutas absolutas a `...\N8N\protaper`. Un agente de revisión ya se confundió
  una vez y auditó el proyecto equivocado (`rh`, con marca indigo/Tailwind). No repitas eso.

---

## 2. Stack y entorno

| Capa | Detalle |
|---|---|
| Framework | **Laravel 13**, PHP 8.3 (CLI) / 8.4 (web FPM) |
| Auth | Laravel Breeze (Blade) |
| DB | **SQLite** (`database/database.sqlite`) — local y producción |
| Frontend | Blade + Vite. **El sistema de diseño CSS está INLINE** dentro de `resources/views/layouts/protaper.blade.php` (en un `<style>`), NO en `app.css`. Cambios de diseño = editar ese blade, no requiere `npm run build`. |
| JS | Vanilla puro (sin Alpine en el flujo nuevo) |
| IA | **Groq API**, modelo en `.env` (`GROQ_MODEL`, por defecto `openai/gpt-oss-120b`; `llama-3.3-70b-versatile` ya no existe), en `app/Services/ReporteIAService.php`. La API key vive SOLO en `.env` (`GROQ_API_KEY` / `config('services.groq.key')`). **Nunca commitear la key.** |

---

## 3. Despliegue (Plesk, manual por tar+scp)

- **SSH:** alias `davidburgos` (`ssh davidburgos`). Hay un warning de post-quantum, es inofensivo.
- **Ruta de la app en server:** `~/apps/protaper`
- **Webroot:** symlink `~/httpdocs/rrhhpromesas` → `~/apps/protaper/public` (la carpeta de la app sigue llamándose `protaper`)
- **URL pública:** `https://davidburgos.dev/rrhhpromesas` (desde el 17-sep-2026; `/protaper` redirige con 301 vía `~/httpdocs/protaper/.htaccess`)
- **PHP CLI server:** `/opt/plesk/php/8.3/bin/php` (el web usa 8.4 FPM)
- **`APP_URL=https://davidburgos.dev/rrhhpromesas`, `SESSION_PATH=/rrhhpromesas`, `APP_ENV=production`**. Admin: `talento@clubpromesas.com` (antes admin@protaper.co; la contraseña no cambió)
- **NO existe `rsync`** en la máquina local; **no hay deploy por git remoto.** Se despliega
  empaquetando con `tar`, subiendo con `scp` y extrayendo por `ssh`.

### Receta de despliegue (la que vengo usando)
```bash
# 1. (si cambió CSS de app.css o JS) build local — normalmente NO hace falta para diseño
cd "C:/Users/USER/OneDrive/Documentos/Desarrollo/N8N/protaper" && npm run build

# 2. empaquetar SOLO los archivos cambiados (ejemplo)
cd "C:/Users/USER/OneDrive/Documentos/Desarrollo/N8N/protaper" && tar czf /tmp/deploy.tar.gz \
  app/... resources/views/... routes/web.php config/... bootstrap/app.php public/build

# 3. subir
scp /tmp/deploy.tar.gz davidburgos:~/deploy.tar.gz

# 4. extraer + lint + migrar + cachear
ssh davidburgos 'cd ~/apps/protaper && tar xzf ~/deploy.tar.gz && rm ~/deploy.tar.gz && \
  PHP=/opt/plesk/php/8.3/bin/php && \
  $PHP -l <archivos_php_cambiados> && \
  $PHP artisan migrate --force && \
  $PHP artisan config:cache && \
  $PHP artisan view:clear'
```

### ⚠️ Trampas de despliegue conocidas
- **NUNCA `php artisan route:cache`** en el server: con `APP_URL` en subcarpeta genera **405**
  en `GET /`. `config:cache` y `view:clear` sí.
- OPcache está ON con `validate_timestamps=On, revalidate_freq=2` → el código nuevo se toma
  en ~2s; no necesitas reiniciar FPM.
- `fastcgi_finish_request` **SÍ existe** en el FPM web (verificado) → `dispatch()->afterResponse()`
  funciona (la IA corre después de enviar la respuesta).
- Para depurar el SAPI web puedes dejar temporalmente un `public/__probe.php` y borrarlo.
  (Yo dejé y borré varios; no debe quedar ninguno.)

---

## 4. Arquitectura funcional

### Flujo del candidato
1. `GET /evaluar/{token}` → `EvaluarController@bienvenida` (pantalla informativa).
2. `GET /evaluar/{token}/registro` → `registro.blade.php` (formulario).
3. `POST /evaluar/{token}/registro` → `EvaluarController@storeRegistro`.
   - **Se envía por AJAX (fetch + FormData)** con `Accept: application/json`.
   - Valida; si falla → **422 JSON** → errores inline **sin recargar** (los archivos no se pierden).
   - Check de IP duplicada por `invite_link_id`.
   - Guarda User + Evaluado + Sesion **dentro de `DB::transaction`**.
   - Documentos a `storage/app/private/docs/{user_id}/` (disco `local`, privado).
   - Éxito → `{ "redirect": route('evaluacion.inicio') }` → JS redirige.
4. `evaluacion.inicio` enruta a la **primera fase habilitada** del proceso.
5. Fases (wizard paginado, una pregunta a la vez, con progreso/atrás/saltar):
   - `fase1` cognitiva (cronometrada 6 min, `timer-pill` con estados de color).
   - `fase2` DISC (selección +/- por bloque).
   - `fase3` situacional.
   - Cada fase respeta los flags `tiene_cognitivo / tiene_disc / tiene_situacional` del invite.
6. Al terminar la última fase habilitada:
   - Se crea `ReportePsicometrico` (estado `pending`) dentro de transacción.
   - La generación IA se dispara con **`dispatch(closure)->afterResponse()`** (no bloquea).
   - El candidato es redirigido a **`evaluacion.gracias`** (agradecimiento, sin scores ni IA).

### Flujo del admin
- Middleware `admin` (`EnsureAdmin`). Login normal Breeze.
- `admin/dashboard`, `admin/procesos` (CRUD de invite links), `admin/evaluados`,
  `admin/reportes`.
- **Procesos (invite links):** al crear/editar se eligen los formularios (fases) a incluir.
- `AdminController@reporte`: si el informe quedó `pending`/`failed` (o `processing` colgado
  >2 min), lo **regenera de forma síncrona** (el admin sí puede esperar). El informe IA solo
  se ve aquí.

### Modelos / columnas clave
- **`Evaluado`** (`fillable` incluye): `user_id, invite_link_id, cedula, fecha_nacimiento,
  ciudad, telefono, direccion, cargo, area, ruta, ip_registro, acepta_terminos,
  terminos_aceptados_at, cv_path, cedula_path, foto_path, otros_docs`.
  `casts`: `fecha_nacimiento=date, terminos_aceptados_at=datetime, acepta_terminos=bool,
  otros_docs=array`.
- **`InviteLink`**: `token, cargo, area, ruta, nombre_evaluacion, max_uses, uses, expires_at,
  activo, tiene_cognitivo, tiene_disc, tiene_situacional`. Métodos: `isValid()`, `url()`
  (apunta a `evaluar.bienvenida`), `primerEstado()`, `siguienteEstado($actual)`.
- **`CognitivoPregunta`**: `enunciado, opcion_a..d, respuesta_correcta (A/B/C/D), categoria,
  orden`. Helper `opciones()` → `['A'=>..., ...]`. **Nunca renderizar `respuesta_correcta`.**
- **`DiscBloque`** hasMany **`DiscPalabra`** (`palabra, eje (D/I/S/C), orden`). **No exponer `eje`.**
- **`SituacionalSituacion`** hasMany **`SituacionalOpcion`** (`letra, texto, rasgo_personalidad`).
  **No exponer `rasgo_personalidad`.**
- **`ReportePsicometrico`**: `score_cognitivo, disc_perfil_dominante, disc_d/i/s/c,
  aptitud_cargo, fortalezas, areas_desarrollo, estilo_trabajo, manejo_presion,
  relaciones_interpersonales, liderazgo_y_toma_decisiones, recomendacion_final, payload_ia,
  respuesta_ia_raw, estado (pending/processing/completed/failed), generado_at`.

### Rutas (resumen, `routes/web.php`)
- Público: `evaluar.bienvenida`, `evaluar.registro`, `evaluar.registro.store`.
- `evaluacion.*` (mid `auth`,`evaluado`): `inicio, fase1[.submit], fase2[.submit],
  fase3[.submit], gracias`. **OJO: ya NO existe `evaluacion.reporte`** (se eliminó; el
  candidato no ve informe). La vista `evaluacion/reporte.blade.php` fue **borrada**.
- `admin.*` (mid `auth`,`admin`): `dashboard`, `invites`(=procesos), `invites.create/show/
  edit/update/destroy/toggle`, `evaluados`, `evaluados.show`, `evaluados.doc`,
  `evaluados.otros`, `reportes`, `reportes.show`.

---

## 5. Sistema de diseño (estado ACTUAL = moderno-empresarial)

- **Todo el CSS está inline** en `resources/views/layouts/protaper.blade.php` dentro de `<style>`.
- Estilo objetivo: **Linear / Stripe / Vercel**. Limpio, premium, alto contraste pero NO pesado.
- **NO usar:** sombras duras offset (`4px 4px 0`), bordes negros gruesos 2px, mayúsculas en botones,
  tarjetas KPI negras. (Eso es lo "neo" que el usuario rechazó.)
- **Sí usar:** sombras suaves en capas, bordes 1px neutros, botones sentence-case peso 600,
  tablas con cabecera gris clara, badges tipo *pill* suaves, tarjetas KPI blancas.
- Marca: **negro `#0D0D0D` primario** + **amarillo `#FFE000` como acento preciso**
  (logo, progreso, foco, estados activos). El logo oficial es el SVG en el nav (paths reales,
  el archivo original estaba en `C:\Users\USER\Downloads\protaper.svg`).
- **Contrato de clases** (mantener estos nombres; las vistas dependen de ellos):
  `.card .card-tight`, `.btn-primary .btn-secondary .btn-ghost .btn-accent .btn-block`,
  `.form-label .form-input .form-group .form-error .file-upload-label`,
  `.tabla` (+ `.table-wrap`), `.badge .badge-amarillo/negro/verde/rojo/gris/azul`,
  `.alert .alert-success/error/warning/info` (**siempre con la base `.alert`**),
  `.grid-2/3/4`, `.stat-card .stat-value .stat-label`, `.section-title`,
  `.page-title .page-subtitle`, `.separator`, `.mt-* .mb-*`,
  utilidades: `.progress-bar(.progress-bar-fill .is-low/.is-high)`, `.timer-pill(.is-warning/.is-urgent)`,
  `.wizard-nav .wizard-dots .wizard-dot(.is-active/.is-done/.is-skipped)`,
  `.doc-chip(.doc-icon .doc-name .doc-remove)`.
- **Variables CSS:** todas las que usan las vistas DEBEN existir en `:root`. Incluí un alias
  `--gris-borde` (= `--borde`) porque varias vistas lo usan. Si agregas una variable nueva en
  una vista, defínela en `:root` o usa una existente. (Comando para auditar al final.)

---

## 5-bis. Integración con el Portal Promesas (2026-07-29)

ProTaper se engancha al **maestro de aplicativos del CRM del Club**
(`clubpromesas.com/club/portal.html`), como el resto de los módulos. **No se movió
de servidor:** sigue en `davidburgos.dev/protaper`; el portal solo lo lanza por URL
(igual que hace con el Cotizador y el Mathatlon).

### Archivos nuevos / tocados
| Archivo | Qué es |
|---|---|
| `resources/views/layouts/_portal-skin.blade.php` | **La capa de tema.** Remapea `:root` a los tokens `--pp-*` del portal + script de sincronización |
| `resources/views/layouts/_logo.blade.php` | El logo oficial, extraído del nav para poder reusarlo |
| `config/portal.php` | URL del portal (botón "‹ Portal") y tema por defecto |
| `layouts/protaper.blade.php` | `@include` del skin + botón "‹ Portal" + toggle de tema |
| `layouts/guest.blade.php` | **Reescrito.** Era Breeze puro con el logo de LARAVEL |
| `components/application-logo.blade.php` | Delegaba en el logo de Laravel; ahora al real |
| ~20 vistas | 110 colores hardcodeados llevados a variables (ver abajo) |

### ⚠️ LA REGLA: el sistema VIVO del portal (actualizado 2026-09-16)
**La referencia es producción, no el repo:** el portal del deportista vivo
(`curl https://davidburgos.dev/deportista/`). `portal/apps/camp-admin` del repo quedó
atrasado. Tampoco sirven `portal.html` ni `app-theme.css`: son del portal en sí.

| Regla | Detalle |
|---|---|
| Tokens | `:root` claro + `html.pp-dark` oscuro, con `color-scheme`. Superficies con 3 % de `--acento` (`color-mix`). Además de los `--pp-*` de siempre: `--pp-red-solido` (fondo con texto blanco), `--pp-red-txt` (rojo que es texto), `--pp-chrome-soft`, `--pp-r-sm/--pp-r/--pp-r-lg` (3/5/8 px), `--f-txt` (Inter), `--f-dis` (Outfit) |
| Chrome | **Gris neutro** `--pp-header:#1c1c20` (oscuro `#131316`), no azul marino (S165c del gestor) |
| Tema oscuro | **Clase `pp-dark` en `<html>`** |
| Preferencia | `localStorage.pp_theme`; **vacío = tema del SISTEMA** (`prefers-color-scheme`), decidido en el `<head>` antes de pintar |
| Acento | **Rojo del Club.** Botón principal = `--pp-red-solido` con texto blanco |
| Cabecera | `.app-header` gris con **borde inferior rojo de 3 px**, pestañas `.tab`/`.tab.active`, `.pub-link` |
| **Logo** | **Wordmark de TEXTO** `Promesas<span>.</span>` + nombre del módulo. **NUNCA la marca de ProTaper** |
| Toggle | `#ppToggle` = botón cuadrado de icono (luna/sol), como `.icobtn` del portal |

En ProTaper: `--amarillo` (el acento viejo) apunta al rojo, pero `--amarillo-dark`
apunta al **ámbar**, porque las vistas lo usan como color de "nivel medio".
Configurable en `config/portal.php` (`marca`, `modulo`, `modulo_corto`,
`responsable_datos`, `tema_defecto`).

### `?tema=` y por qué hay un middleware
`localStorage` NO se comparte entre orígenes y ProTaper vive en otro dominio que el
portal, así que el tema viaja en la URL: `portal.js` lo añade al "IR" con
`pasaTema:true`. Del lado de ProTaper lo captura `TemaPortal`, que **lo guarda en
cookie**: sin eso, el 302 a `/login` de un admin sin sesión se llevaba el query string
y la app abría con el tema equivocado. El layout pinta la clase desde el servidor →
cero destello.

### Por qué un remapeo de variables y no reescribir vistas
El sistema de diseño es variable-driven, así que se retematiza remapeando `:root`.
**El contrato de clases del §5 queda intacto**; solo la cabecera se reestructuró para
seguir la convención. Quitar el `@include` devuelve ProTaper a su aspecto original.

### ⚠️ Las tres trampas que tiene este sistema (auditadas, no supuestas)
1. **`--blanco` es fondo en 7 reglas pero TEXTO en 5** (`.btn-primary`, `.badge-negro`,
   `.timer-pill`, `.wizard-dot.is-active`, `.doc-remove:hover`). Remapearlo a una
   superficie oscura deja esos 5 textos invisibles. Se dejó blanco y se sobrescribieron
   los 7 fondos a mano.
2. **`--negro` también se usa como color de texto** en las vistas. En oscuro pasa a ser
   superficie elevada (`#1b2540`), así que `color:var(--negro)` desaparecía. Cambiado a
   `var(--texto)`.
3. **~110 colores hardcodeados en atributos `style=` inline.** Un estilo inline gana a
   cualquier hoja de estilos, así que la capa de tema **no podía alcanzarlos**: hubo que
   llevarlos a variables. De paso mejoró el tema claro (`#ccc` sobre blanco daba 1.5:1,
   muy por debajo de WCAG).

> **Si añades una vista nueva: nada de hex en `style=`.** Usa las variables del §5 o el
> tema oscuro se rompe y no se nota hasta que alguien lo activa.

### Verificación hecha
Auditor de contraste WCAG propio (compone el alfa de los fondos translúcidos) sobre
**14 rutas × 2 temas = 28 pantallas**. Todas por encima de 3:1.
**Lo que NO se probó:** la corrida completa del candidato con archivos reales y el
informe de IA (sigue siendo el pendiente nº1 del §7), y el despliegue.

---

## 5-ter. Convocatoria de ENTRENADORES DE BALONCESTO (2026-09-16)

El Club necesita entrenadores y ProTaper es la herramienta para evaluarlos. Los
perfiles y prompts eran de la planta de accesorios para moto; ahora cada cargo lleva
un **ámbito** (`deportivo` | `empresarial`) que decide quién evalúa y con qué reglas.

| Pieza | Dónde |
|---|---|
| Área y cargos | `config/cargos.php` → `Deportiva — Baloncesto`: Entrenador de baloncesto — Minibaloncesto / Formación / Competencia, Asistente técnico, Preparador físico, Coordinador deportivo |
| Perfil por cargo + ámbito | `PerfilCargoService` (`$porCargo`, `$ambitos`, `contexto()`, `esDeportivo()`) |
| Prompts | `ReporteIAService` toma evaluador, organización, principios extra y destinatario del ámbito. **Protección de menores = excluyente** |
| Mapa de talento | `MapaTalentoService::COLORES_DEPORTIVO` (8 competencias de cancha). La vista usa `definiciones($mapa)`: un informe viejo conserva sus etiquetas |
| Cuestionarios + procesos | `EntrenadorBaloncestoSeeder`: cognitiva (12 preguntas: reglamento FIBA, táctica, metodología, cálculo, primeros auxilios), DISC de cancha (8 bloques), 8 situaciones de cancha **sin color** (modo test de cargo) y **un proceso por etapa** |
| Pruebas | `tests/Feature/EntrenadorBaloncestoTest.php` |

```bash
php artisan migrate --force          # no hay migraciones nuevas, por si acaso
php artisan db:seed --class=EntrenadorBaloncestoSeeder --force   # idempotente
```

⚠️ **Trampas**
- Los **registros** de las opciones usan a propósito las palabras clave de
  `calcularDeportivo()`; las opciones malas las evitan. Si editas unas, revisa las otras.
- Las respuestas correctas de la cognitiva están repartidas 3/3/3/3 (hay prueba).
  Antes 11 de 12 eran B.
- El cargo escrito en el proceso tiene que coincidir con `config/cargos.php` (acepta
  un sufijo: "… — Formación Sub-15"). "Entrenador de baloncesto" sin etapa cae al
  perfil genérico del área.
- **DISC es de elección forzada**: los 4 ejes suman 8. El prompt y la vista decían
  "3/8" y la IA lo leía como nota baja. Ahora se da el reparto y lo esperable por eje.

### Groq: el modelo cambió
**`llama-3.3-70b-versatile` ya no existe** (Groq devuelve `model_not_found`). Sin
cambiar esto, **ningún informe se genera**, ni en producción. Ahora el modelo va en
`.env` (`GROQ_MODEL`, por defecto `openai/gpt-oss-120b`, más `GROQ_REASONING_EFFORT`), y
las 5 llamadas pasan por `ReporteIAService::chat()`. gpt-oss razona y gasta tokens en
eso: `chat()` suma 4000 al tope y sube el timeout a 120 s.

Verificado con Groq real sobre un candidato ficticio (Formación, CV .docx de prueba):
informe completo en ~12 s, 8 diagnósticos, mapa deportivo, "Se recomienda con reservas".

---

## 5-quater. Más formularios, asignación a grupos del Club y análisis más fino (2026-09-16)

### Formularios (`database/seeders/Entrenadores/Bancos.php`)
El contenido vive en `Bancos`; `EntrenadorBaloncestoSeeder` solo decide el orden.

| Tipo | Cuestionarios |
|---|---|
| Conocimiento (12 c/u) | General · Minibaloncesto (pedagogía y juego) · Competencia (táctica y dirección de partido) · Preparación física y salud |
| DISC (8 c/u) | De cancha · Liderazgo en la cancha |
| Situaciones (8 c/u) | De cancha · Minibaloncesto (niños y familias) · Competencia (partido y vestuario) · **Protección de menores y ética** · Cuerpo técnico (trabajo en equipo) |

Seis procesos: Minibaloncesto, Formación, Competencia, **Convocatoria general**, Asistentes técnicos, Preparador físico.
El seeder **re-apunta** un proceso a sus cuestionarios solo si `uses = 0`.

- Conocimiento: la correcta se reparte 3/3/3/3 con un barajado fijo por cuestionario (`letrasCorrectas()`).
- Situaciones: la mejor rota entre C, A, D y B (antes siempre era la A). `EntrenadorBaloncestoSeeder::mejores()` dice cuál es.
- Hay una prueba que falla si una opción MALA usa una palabra clave del mapa, o si una de riesgo no empieza por "Riesgo crítico" / "Falta ética".

### Grupos del Club (`EquiposClubService`, `config/equipos.php`)
- Fuente: `GET https://clubapi.srv1491684.hstgr.cloud/cp-grupos` (pública), en caché 6 h. Si no responde, `equipos.respaldo`.
- **No se guardan correos ni nombres** en el repo (es público): el respaldo solo trae `coach_id`. Los nombres se ven en vivo en el tablero.
- `php artisan equipos:respaldo` refresca la copia. En pruebas `CLUB_GRUPOS_URL=""` (phpunit.xml).
- **Necesidad** de cada grupo: sin entrenador, entrenador con más de `carga_maxima` grupos, grupo grande sin asistente, cupo casi lleno, grupo en arranque.
- **Encaje** candidato↔grupo = 45 % etapa + 25 % horario + 10 % sede + 5 % rama + 15 % necesidad. Si el horario no calza, el encaje se topa en 35. Si hay alerta de protección, la etapa se topa en 30.
- `seCruzan()`: una persona no puede estar en dos canchas a la vez.

### Registro
Los procesos deportivos piden **disponibilidad** (días, franjas, sedes, ramas y etapas con experiencia), todo opcional. Se guarda en `evaluados.disponibilidad`.

### IA (`ReporteIAService`)
- La IA recibe:
  - aciertos por tema de la prueba y el tiempo usado;
  - la situación, **lo que eligió** y la lectura;
  - las elecciones "menos" del DISC;
  - edad, ciudad y disponibilidad (**sin nombre ni documento**);
  - el mapa, el encaje por etapa y el arquetipo ya calculados.
- En cargos deportivos el JSON trae además `etapa_recomendada`, `lectura_arquetipo`, `interpretacion_mapa`, `preguntas_entrevista`, `plan_induccion` y `alertas`. Se guarda en `reportes.extras_ia`.
- Asignación (`asignacion_equipos`): el cálculo arma un ranking y la IA elige hasta 3 de los 6 mejores. Guardas:
  - la IA mueve el encaje como mucho ±10;
  - los códigos inventados se descartan;
  - si omite la mejor calculada, esta entra marcada;
  - si la IA falla, quedan las 3 mejores calculadas;
  - si la recomendación es "No se recomienda" o hay alerta de protección, todo queda en "Observación".
- **Límite de Groq: 8000 tokens/min.**
  - `enviarConEspera()` espera lo que pide el 429 y reintenta, hasta ~2,5 min en total.
  - El margen de razonamiento se bajó a +1500 y las llamadas secundarias usan `reasoning_effort=low`.
  - En cargos deportivos la interpretación del mapa va dentro del informe principal (una llamada menos).
  - Un informe de entrenador tarda entre 20 y 70 s.
- Los campos que la IA devuelve como lista se unen en texto antes de guardar (antes rompía el guardado).

### Pantallas
- Informe (`admin/reportes/_entrenador.blade.php`): arquetipo, encaje por etapa, alertas, grupos sugeridos (con cruces y rol), preguntas para la entrevista y plan de inducción.
- **Tablero** `admin/equipos` (pestaña "Equipos"): necesidad por grupo y candidatos propuestos. Filtra por etapa y tiene un botón para refrescar la API.
- La cabecera baja las pestañas a una segunda fila por debajo de 1180 px.

Verificado con Groq real sobre dos candidatos ficticios:
- **Competencia:** "Se recomienda con reservas" y principal en C2011.
- **Minibaloncesto, entra solo al baño con un niño:** "No se recomienda", las etapas topadas en 30 y ningún grupo asignado.

### Evidencia en el informe (`EvidenciaReporteService`, `admin/reportes/_evidencia.blade.php`)
Sección "Respuestas del candidato" al final del informe. Todo sale de la base, no de la IA:
- **Situaciones:**
  - semáforo por situación (mejor / mejorable / riesgo) y las 4 opciones de cada una, con la elegida, la esperada y las de riesgo;
  - la lectura de cada opción y a qué competencias suma;
  - el diagnóstico de la IA, marcado como tal.
- **Prueba de conocimiento:**
  - aciertos por tema, tiempo usado y ritmo por pregunta (avisa si pudo adivinar);
  - la tabla pregunta por pregunta.
- **DISC:** más, menos y neto por eje, la coherencia (cuántas veces se contradice) y los 8 bloques palabra por palabra.
- **Cómo se calculó el mapa:** el desglose de cada competencia (`MapaTalentoService::explicarDeportivo`, la misma función que calcula el mapa, así que no se desalinean), con enlaces a las situaciones.
- Las alertas enlazan "Situación N" a la respuesta. Hay un botón para imprimir o guardar en PDF.
- **Manual de uso** (con plan de pruebas): `manual/Manual-Evaluacion-de-Talento.html`, un archivo autocontenido que **no va al repo** (está en `.gitignore`: trae las respuestas esperadas y el repo es público) y **no se despliega**. Se entrega en local.
- **Reloj de la fase 1**: el tiempo restante lo calcula el servidor desde `cognitivo_sesiones.iniciada_at`; recargar ya no lo reinicia a 6:00.
- **Groq, tamaño por petición**: `topeRespuesta()` ajusta `max_tokens` al tamaño del texto (`GROQ_TPM`, 8000 por defecto); en producción un informe pedía 8457 y Groq lo rechazaba.
- **Deploy del 16-sep**: respaldos en `~/backups/protaper-20260916-*.tgz` (archivos pisados + `database.sqlite` + `.env`). Se agregó `GROQ_MODEL` al `.env` del servidor.
- En cargos deportivos, **una respuesta de riesgo crítico o falta ética topa la compatibilidad en 35** (`extras_ia.compat_topada`); antes un "No se recomienda" podía salir con 79.

---

## 5-quinquies. Áreas de apoyo del Club y antecedentes (2026-10-01)

**Áreas nuevas** (ámbito `club` en `PerfilCargoService`): Administrativa (Club), Marketing, Experiencias (ventas) e Ingeniería.
- **Cargos y perfiles:** 15 cargos en `config/cargos.php`, cada uno con perfil propio, más un perfil por área para cargos nuevos. El ámbito `club` evalúa como psicólogo organizacional del Club. Para todo el Club valen dos principios: la protección de menores es excluyente, y los datos personales y el dinero de las familias son centrales.
- **Bancos:** `database/seeders/Club/Bancos.php` trae 5 pruebas de conocimiento, 4 DISC y 4 de situaciones. Ingeniería tiene dos pruebas de conocimiento: desarrollo, e infraestructura y datos.
- **Seeder y procesos:** `ClubAreasSeeder` crea 11 procesos, uno por cargo principal. Los coordinadores y el líder técnico tienen perfil propio, pero su proceso se crea desde el panel.
- **Lógica compartida:** el orden de las opciones y la idempotencia viven en `SembradorConvocatoria`, de donde ahora heredan los dos seeders.
- **Mapa:** `MapaTalentoService::REGLAS_CLUB` define 8 competencias. Las opciones buenas usan sus palabras clave y las malas las evitan; `ClubAreasTest` lo verifica igual que en entrenadores. El desglose usa la misma función (`explicar`).
- **Informe:** para ámbito `club` es ampliado, igual que el de entrenadores pero sin etapas ni grupos. Trae interpretación del mapa, preguntas de entrevista, plan de inducción y alertas (`_club.blade.php`). El tope de 35 por riesgo crítico aplica también aquí (`PerfilCargoService::conMenores`).
- **Área del cliente anterior:** "Administrativo" sigue siendo el área de ese cliente. "Administrativa (Club)" no cae en ella porque los perfiles del Club se revisan primero.

**Verificación de antecedentes** (`config/antecedentes.php`, `AntecedentesController`, `AntecedentesService`, tabla `antecedentes`):
- **Fuentes:** delitos sexuales contra menores (Ley 1918, excluyente), Policía, Procuraduría, Contraloría y REDAM.
- **No se automatiza:** todas tienen CAPTCHA o piden el usuario del titular (REDAM se descarga desde Carpeta Ciudadana). El panel de la ficha del candidato lleva a la página oficial, copia el documento y registra el resultado, la observación y el certificado (PDF o imagen, disco local privado).
- **Ley 1918:** solo la puede consultar una entidad autorizada por el ICBF; el Club tiene que estar registrado. Mientras dure el vínculo hay que repetir la consulta cada 4 meses.
- **Registro del candidato:** ahora pide tipo y fecha de expedición del documento (la Ley 1918 los exige) y la **autorización expresa** para consultar antecedentes (Ley 1581). Los candidatos anteriores aparecen sin autorización; el admin puede registrar una autorización firmada en papel.
- **En el informe:** sale un resumen arriba, con estos casos:
  - registro en delitos sexuales: "no contratable para cargos con menores", que prevalece sobre la recomendación;
  - registros en otras fuentes: aviso para que decida la Dirección.
- **IA:** los antecedentes **nunca** van a la IA.
- **URLs:** las 5 se verificaron el 01-oct-2026 (responden 200). Si una entidad cambia su página, se ajusta solo `config/antecedentes.php`.

---

## 5-sexies. Varios clientes con el mismo código + Selección de hojas de vida (2026-10-14)

**Cliente nuevo:** Coordinación de Prácticas de Psicología de la **U. Católica Luis Amigó**. Los estudiantes arman su hoja de vida con el «Instructivo hoja de vida 2026-2» y la coordinación tiene que escoger a quién mandar a cada **agencia de práctica**. La agencia pidió: *"las 3 mejores (las que más se acercan a los criterios), 3 más o menos y 3 que nada que ver"* para decidir a quién entrevistar.

**Una instancia por cliente, mismo repo.** Cada cliente vive en su propia carpeta, con su propia URL, base de datos y `.env`. Nada de multi-tenant en una misma BD: las hojas de vida de los estudiantes no se mezclan con los candidatos del Club.
- **Marca:** `config/portal.php` controla nombre, institución, logos (`logo_tipo`: `escudo` u `horizontal`), favicon, crédito del pie (vacío = sin «By CAPE»), color de acento (4 tonos medidos contra WCAG AA) y responsable de datos. Los valores por defecto son los del Club, así que esa instancia sigue igual. `App\Support\Portal` valida los colores antes de meterlos en el CSS: un `.env` mal escrito no rompe la hoja.
- **Módulos:** `PORTAL_MODULOS` = `evaluacion` (procesos psicométricos), `equipos` (tablero del Club) y `hojas_vida`. El middleware `modulo:x` responde 404 a las rutas de un módulo apagado; las pestañas y el inicio del admin (`Portal::inicioAdmin()`) siguen a los módulos.
- **Ejemplo de `.env`** de la universidad: `docs/instancias/universidad-luis-amigo.env.example`. Logo recortado del encabezado de la guía Word: `public/img/luisamigo/`.

**Módulo `hojas_vida`** (`config/hojas_vida.php`, `app/Services/HojasVida/`, tablas `convocatorias` y `hojas_vida`):
- **Convocatoria:** lo que busca la agencia. Tiene requisitos principales (peso 1), **deseables** (peso 0,5) y **excluyentes** (si no cumple uno, «No se ajusta» sin importar el puntaje); semestre mínimo y nivel también funcionan como excluyentes. Sin requisitos propios, se usan las competencias COLPSIC del ámbito según la guía (organizacional, educativo, social-comunitario, clínico): ese es el **perfil provisional** mientras la agencia manda su formulario.
- **Entrada:** carga en lote por la coordinación (AJAX, un archivo por petición para no chocar con los límites de PHP) y link público `/hv/{token}` para estudiantes, con consentimiento Ley 1581. Se aceptan PDF y DOCX validados por **contenido** (firma `%PDF-` y ZIP con `word/document.xml`); los duplicados se detectan por sha256.
- **Análisis (`AnalizadorHojaVida`):** una hoja de vida = 1 llamada de texto + 1 de foto.
  1. `ExtractorHojaVida` saca texto, foto y una imagen con forma de firma. En PDF, smalot entrega las imágenes **sin decodificar** (ASCII85/Flate): se decodifican aquí, con predictor PNG.
  2. `ReglasHojaVida` detecta hechos sin IA: correo institucional, documento con o sin puntos, celular, semestre en arábigo, nivel en romano, nombre de archivo y **líneas reales del perfil**.
  3. `PrivacidadTexto` enmascara correos, documentos y teléfonos antes de mandar el texto a Groq.
  4. La foto la juzga `qwen/qwen3.8-27b` (visión; gpt-oss no acepta imágenes) y el texto, `gpt-oss-120b` con evidencia por criterio.
  5. Los puntajes salen de `CalificadorHojaVida`, que es determinista: guía × peso + perfil × (100 − peso).
- **Terna (`ClasificadorHojasVida`):** relativa al grupo, con 3 más cercanas, 3 del centro y 3 lejanas (o por tercios si hay pocas). La banda absoluta (alta/media/baja) va al lado.
- **Cola sin worker:** la cola es la tabla misma (`ProcesadorHojasVida`, que toma cada hoja de forma atómica). Avanza de tres maneras:
  - el navegador de la convocatoria llama `procesar` en bucle y respeta las pausas que pide Groq (no espera del lado del servidor);
  - el link público analiza después de responder;
  - `php artisan hv:procesar [convocatoria] --max=N` sirve por consola o como tarea programada de Plesk.
- **Ritmo:** con el plan gratuito de Groq (8000 TPM) van 1-2 hojas de vida por minuto. Para lotes grandes conviene el plan Developer, que cuesta centavos por lote.

**Lo que destapó la corrida real (y no los tests con Groq simulado):**
- Las fotos de los PDF no se encontraban, por la decodificación de smalot.
- La IA daba requisitos por cumplidos "por suposición". Ahora hay una regla explícita en el prompt y `CalificadorHojaVida::coherente()` corrige un «cumple» cuya propia evidencia dice que no hay evidencia.
- Contaba las líneas del perfil por saltos de línea: en un Word cada párrafo es una línea. Ahora el sistema estima las líneas reales y se las pasa como hecho.
- Penalizaba la firma por ser imagen.
- Todos los requisitos pesaban igual. Por eso existen los deseables.
- Aun con los hechos a la vista, el modelo alucinaba en lo que se MIDE. Dijo que «MARIANA LÓPEZ VÉLEZ (nombre cambiado)» no estaba en mayúsculas y contó 3 líneas en un perfil de 7. **Regla de la casa:** lo que se puede medir lo decide una regla (`evalua: regla_o_ia`), y la IA solo responde si la regla no puede decidir. Aplica a nombre en mayúsculas, extensión del perfil y nombre del archivo.

**En producción (desde el 15-oct-2026):**
- **Carpeta:** `~/apps/hojasdevida`, con su propio `.env` (chmod 600), su `database/database.sqlite` y su `storage`. Se armó copiando el código de `~/apps/protaper` **sin** `.env`, BD, archivos subidos, logs ni `bootstrap/cache/config.php`.
- **Web:** symlink `~/httpdocs/hojasdevida` → `~/apps/hojasdevida/public`. URL: `https://davidburgos.dev/hojasdevida`. La cookie de sesión es `hojasdevida_session` con path `/hojasdevida`, así que no se cruza con el Club.
- **Groq:** usa la misma clave que el Club, por ahora. Comparten el cupo por minuto: si los dos analizan a la vez, se esperan.
- **Desplegar un cambio:** hay que extraer el tar en **las dos** carpetas (`for APP in protaper hojasdevida; do …; done`) y correr `config:cache` y `view:clear` en cada una.
- **Respaldo:** antes de la migración se respaldó la BD del Club en `~/apps/_respaldos-protaper/`.

**GroqClient:** el cliente de Groq salió de `ReporteIAService` a `App\Services\GroqClient`, compartido, con el mismo comportamiento. Suma `vision()` y un tope de espera ante 429 configurable: 150 s después de responder, 0 desde el navegador.

---

## 5-septies. Módulo del CRM del Club, Claude Haiku 5.5 y una sola hoja de estilos (2026-10-22)

**EN PRODUCCIÓN desde el 22-oct en `https://clubpromesas.com/club/talento`, dentro del CRM del Club (SISPRO).** Verificado con una sesión real del Portal: entra sin segundo login, las pestañas manejan el panel, no hay errores en consola y Claude responde desde el servidor. La copia de `davidburgos.dev/rrhhpromesas` sigue viva con su base y sus candidatos, sin tocar.

### Una sola hoja de estilos
- Todo el CSS vive en **`resources/css/app.css`**, en este orden: Tailwind → 1. base → 2. tema del portal → 3. acceso → 4. vistas → 5. dentro del CRM. Compila a un solo archivo (`npm run build`). Ya no hay bloques `<style>` sueltos en las vistas.
- Los bloques de cada vista van bajo `:where([data-vista="<nombre de la ruta>"])`. El `<body>` lleva `data-vista="{{ Route::currentRouteName() }}"`. `:where` tiene especificidad 0, así que la cascada quedó igual que antes y ningún bloque se filtra a otra pantalla.
- Solo quedan inline los 5 colores de la instancia (`config/portal.php`, `<style id="temaPortal">` en `_portal-skin`).
- **Trampa:** la base define sus propios `.mt-1/2/3` y `.mb-1/2/3`, más grandes que los de Tailwind. En `.auth-card` se devuelven a la medida de Tailwind, porque los formularios de Breeze cuentan con ella.
- Regresión visual: `scratchpad/css/capturas.py antes|despues` (42 pantallas, claro/oscuro/móvil). Dieron iguales pixel a pixel.

### IA: Claude Haiku 5.5 o Groq
- La interfaz es `App\Services\ClienteIA`, con dos implementaciones: **`ClaudeClient`** (SDK oficial `anthropic-ai/sdk`) y **`GroqClient`**. Se elige con **`IA_PROVEEDOR=claude|groq`** en `AppServiceProvider`. Por defecto es `groq`, para que una instancia sin clave de Anthropic siga igual.
- `ClaudeClient` responde con la forma de Groq (`choices.0.message.content`) y el mismo código HTTP. Por eso `ReporteIAService` y `AnalizadorHojaVida` no cambiaron.
  - No manda `temperature`: Haiku 5.5 lo rechaza.
  - Suma 6000 tokens para el pensamiento.
  - Pide el JSON en el `system` y extrae el `{…}` de la respuesta.
  - Reintenta los 429 y 5xx él mismo (SDK con `maxRetries: 0`), respetando `$esperaMaxima`.
  - Una negativa del modelo (`refusal`) vuelve como fallo, no como respuesta vacía.
- **`ANTHROPIC_WORKSPACE_ID`**: la clave del Club es de la **organización** (CAPE) y no está atada a un workspace, así que la API exige `anthropic-workspace-id`. Se creó el workspace «Talento Club Promesas»; su ID está en el `.env` del servidor. Con una clave de workspace (`sk-ant-api03-…`) esa línea sobra.
- Variables: `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL` (por defecto `claude-haiku-5-5`), `ANTHROPIC_EFFORT` (`low|medium|high`) y `ANTHROPIC_WORKSPACE_ID`.

### Módulo dentro del CRM, sin segundo login
- **Lado CRM** (archivos del gestor, vivos en producción):
  - `direccion.html`: sección **`secTalento`** con cabecera, 7 pestañas e iframe; ítem `navTalento` en el grupo Operaciones; `secTalento` en `A_PEDIDO`; y `<script id="talentoNavJs">`, que muestra el ítem porque `MOD_NAV` (dentro del bundle `sispro-app.<hash>.js`) no lo trae.
  - `modulos.js`: llave **`talento`** en `SP_MODULOS` (área oper), su descripción y `SP_NUNCA_COACH`.
  - `talento.js`: pestañas → `src` del iframe, alto según lo que avisa el panel y pestaña activa según la ruta.
  - Todo se aplica con **`crm/parche_crm.py`**, que es idempotente y SIEMPRE se corre sobre el vivo recién bajado. Si alguien sube su copia de esos archivos sin el parche, el módulo desaparece del CRM.
- **Lado Talento:**
  - `/crm/entrar` es una página mínima: lee `localStorage.cp_user` (mismo dominio) y manda solo el **token**.
  - El servidor lo valida con **`GET {PORTAL_CRM_API}/cp-quien-soy`** (club-api), que devuelve `id`, `rol`, `modulos` y `coach_id`.
  - Quién entra:
    - siteadmin siempre;
    - los demás, solo con la casilla `talento` (aquí `modulos` vacío **no** es «acceso total»);
    - un coach nunca.
  - La cuenta local se enlaza por `users.crm_usuario_id`.
  - `VerificarSesionCrm` vuelve a preguntar cada `PORTAL_CRM_REVALIDAR_MIN` (10): si cerró sesión en el CRM o le quitaron el módulo, sale.
  - Con **`PORTAL_SOLO_CRM=true`**, una cuenta admin no entra con contraseña: el login queda solo para candidatos.
- **Modo módulo** (`html.en-modulo`, cuando la página va en un iframe):
  - Sin cabecera ni pie propios.
  - Toma el fondo de la sección del CRM.
  - Sin preferencia guardada sigue el tema claro del CRM; con preferencia, sigue `pp_theme`.
  - Avisa su alto y su ruta por `postMessage` (`layouts/_modulo.blade.php`).
  - Un invitado dentro del iframe (`Sec-Fetch-Dest: iframe`) vuelve a `/crm/entrar`, no al login.
- Contrato nuevo con el club-api: si `cp-quien-soy` cambia de nombre o de forma, el equipo no entra a Talento. El CRM no avisa nada.

### Hosting del Club (Banahosting, cPanel, solo FTP)
- **Rutas:**
  - App en **`~/talento-app`**, fuera del docroot, con `.env` y `database/database.sqlite` en chmod 600.
  - Lo público en **`~/clubpromesas.com/club/talento`**, con su propio `index.php`, que apunta a `~/talento-app` y llama a `usePublicPath()`, y su `.htaccess`.
  - Todo en `despliegue/club/`; el paso a paso está en `despliegue/club/LEEME.md`.
- **Sin SSH no hay composer ni artisan.** `empaquetar.sh` arma todo en local: dependencias `--no-dev` y base migrada y sembrada en la primera instalación.
- **No subir 11 000 archivos uno por uno** (a unos 0,7 archivos/s, son horas). El camino rápido:
  - un zip del paquete (17 MB, sube en segundos);
  - un PHP extractor de un solo uso con clave aleatoria, que se borra solo.
- **Trampa de Git Bash:** una ruta FTP que empieza por `/` se convierte en `C:/Program Files/Git/…`. Pasarla sin la barra inicial.
- `humo.sh` es la prueba de solo lectura (8 chequeos, incluye que el hosting alcance al club-api).
- El aviso del deploy está en el repo promesas-infra: `docs/avisos/2026-10-22-david-talento-entra-al-crm-direccion-y-modulos-tocados.md`.

---

## 6. Bugs arreglados en esta sesión (con causa raíz)

| Bug | Causa raíz | Fix | ¿Verificado? |
|---|---|---|---|
| Registro no enviaba ("No se pudo conectar con el servidor") | `bootstrap/app.php` tenía `shouldRenderJsonWhen(fn => $request->is('api/*'))` (default Breeze). Los errores de validación volvían como **redirect HTML**, el `fetch` lo seguía, `res.json()` fallaba. | Cambiado a `... || $request->expectsJson()`. | **Sí** — `curl` confirmó `422 application/json`. |
| "database is locked" (SQLite) al enviar fase 3 | SQLite + generación IA en background escribiendo a la vez. | `config/database.php` sqlite: `journal_mode=WAL`, `busy_timeout=5000`, `synchronous=NORMAL`. | **Sí** — `PRAGMA journal_mode=wal, busy_timeout=5000`. |
| Bordes negros duros en 7 vistas | El layout renombró `--gris-borde`→`--borde`; las vistas seguían usando `var(--gris-borde)` → caía a `currentColor`. | Alias `--gris-borde` en `:root`. | Parcial (var definida; revisar visualmente). |
| `.alert-*` sin caja | Se usaban sin la clase base `.alert`. | Añadida base `alert` en create/edit/evaluados-show; quitados banners de sesión duplicados. | Parcial. |
| DISC/situacional aceptaban envíos incompletos | Validación solo en JS; servidor no exigía completitud. | `submitFase2` valida bloques completos; `submitFase3` valida `count == SituacionalSituacion::count()`. | No probado end-to-end. |
| Usuario huérfano si fallaba el registro | `User::create` fuera de transacción → bloqueaba reintento por email único. | Todo el registro en `DB::transaction` + catch → JSON 500. | No probado el camino de fallo. |
| Doble generación / informe colgado en `processing` | Sin lock; fallback admin no recuperaba `processing`. | Lock atómico `pending/failed→processing` en `generar()`; admin recupera `processing` >2 min. | No probado. |

---

## 7. ⚠️ Pendiente / NO verificado / riesgos

1. **Corrida completa real en producción:** registrarse de verdad (con archivos PDF/imagen),
   completar las 3 fases, enviar, y abrir el informe como admin. **Esto NO se hizo.** Es lo
   primero que debe hacer el siguiente turno. Probable que aparezcan detalles.
2. **Diseño:** el usuario ya rechazó 2 estilos. Antes de grandes cambios visuales, **mostrarle
   o confirmar dirección**. No re-brutalizar. Si pide cambios, que sean acotados.
3. **Subida de archivos grandes:** revisar límites PHP-FPM (`upload_max_filesize`,
   `post_max_size`) y `client_max_body_size` de nginx/Plesk. Si un CV+imágenes superan el
   límite, el `fetch` puede fallar como error de red. No lo verifiqué a fondo.
4. **Sin JS / navegadores viejos:** el registro depende de `fetch` + `DataTransfer`. Sin JS
   no hay degradación elegante (los `<span class="form-error">` se llenan por JS; el layout no
   pinta `$errors`). Es una herramienta interna, bajo impacto, pero está ahí.
5. **Mensajes de error 419 (CSRF expirado) / 500** en el registro muestran un banner genérico.
   Mejorable (decir "recarga la página").
6. **`payload_ia`** se guarda como string JSON sin cast `array` (no es bug activo; nadie lo lee).
7. **Credenciales admin:** revisar `database/seeders/` para el usuario admin sembrado
   (no tengo las credenciales a la mano). En logs apareció `userId:2`.
8. **Token de invite de prueba** que usé para smoke tests:
   `OPNUdB0NYTTRSKab6ykD1iArwMhBDUgxspLD6Gm5K7VjX9Ht` (proceso "Practicante Financiero" /
   área Financiera). Puede expirar o agotar usos.

---

## 8. Seguridad / secretos (NO commitear)

- `GROQ_KEY` solo en `.env` del server (y local). No aparece en git.
- Documentos de candidatos en `storage/app/private/docs/{user_id}/` (privados, se sirven solo
  por rutas admin autenticadas `evaluados.doc` / `evaluados.otros`).
- Datos personales bajo Ley 1581 de 2012 (hay bloque de aceptación de términos en el registro).
- Clave SSH privada del usuario: `~/.ssh/davidburgos_dev` (no la toques/expongas).

---

## 9. Comandos útiles de diagnóstico

```bash
# Logs de Laravel en server (errores reales)
ssh davidburgos 'cd ~/apps/protaper && grep -a "production.ERROR" storage/logs/laravel.log | tail -5'

# Probar que el registro devuelve 422 JSON (con cookie jar para CSRF)
#  (ver historial: GET registro -> extraer meta csrf-token -> POST con _token + Accept: application/json)

# Auditar variables CSS usadas vs definidas en el layout
cd "C:/Users/USER/OneDrive/Documentos/Desarrollo/N8N/protaper/resources/views"
grep -rho "var(--[a-z0-9-]*)" . | sort -u            # usadas
grep -o -- "--[a-z0-9-]*:" layouts/protaper.blade.php | sort -u   # definidas

# Lint PHP en server antes de cachear
ssh davidburgos 'cd ~/apps/protaper && /opt/plesk/php/8.3/bin/php -l app/Http/Controllers/EvaluarController.php'

# Estado SQLite
ssh davidburgos 'cd ~/apps/protaper && /opt/plesk/php/8.3/bin/php artisan tinker --execute="echo DB::select(\"PRAGMA journal_mode\")[0]->journal_mode;"'
```

---

## 10. Archivos clave (mapa rápido)

```
resources/views/layouts/protaper.blade.php   <- TODO el sistema de diseño (inline <style>) + nav + logo SVG
resources/views/evaluar/bienvenida.blade.php
resources/views/evaluar/registro.blade.php   <- formulario AJAX + gestor de archivos (chips, multi)
resources/views/evaluacion/inicio.blade.php
resources/views/evaluacion/fase1.blade.php   <- wizard cognitivo + timer
resources/views/evaluacion/fase2.blade.php   <- wizard DISC (+/-)
resources/views/evaluacion/fase3.blade.php   <- wizard situacional
resources/views/evaluacion/gracias.blade.php <- agradecimiento (candidato)
resources/views/admin/dashboard.blade.php
resources/views/admin/invites/{index,create,edit,show}.blade.php
resources/views/admin/evaluados/{index,show}.blade.php
resources/views/admin/reportes/{index,show}.blade.php   <- informe IA (solo admin)

app/Http/Controllers/EvaluarController.php       <- bienvenida/registro/storeRegistro
app/Http/Controllers/EvaluacionController.php     <- inicio/fase1-3/submit/gracias + rutaDeEstado/completarSinFases
app/Http/Controllers/Admin/AdminController.php    <- CRUD procesos, evaluados, reportes, descargas
app/Services/ReporteIAService.php                 <- llamada Groq + lock atómico
app/Models/{Evaluado,InviteLink,CognitivoPregunta,DiscBloque,DiscPalabra,
            SituacionalSituacion,SituacionalOpcion,ReportePsicometrico,SesionEvaluacion}.php
app/Http/Middleware/{EnsureAdmin,EnsureEvaluado}.php
bootstrap/app.php          <- alias middleware + shouldRenderJsonWhen (FIX importante aquí)
config/database.php        <- sqlite WAL/busy_timeout (FIX)
routes/web.php
database/migrations/        <- 15 base (2026_06_13_*) + add_registro_fields + add_fase_flags + add_contacto_y_otros_docs
database/seeders/           <- revisar para admin + bancos de preguntas
```

---

## 11. Sugerencia de primeros pasos para el siguiente asistente

1. Leer este doc. Confirmar que estás en `...\N8N\protaper` (no `rh`).
2. Hacer una **corrida manual real** del flujo candidato en `davidburgos.dev/protaper`
   (pedir al usuario un proceso/token activo o crear uno desde el admin).
3. Revisar `storage/logs/laravel.log` después de esa corrida.
4. Confirmar con el usuario la **dirección de diseño** antes de cambiarla; no re-brutalizar.
5. Verificar límites de subida de archivos en el server si el registro falla con archivos reales.
6. No declarar nada "terminado" sin evidencia (output de comandos / corrida real).
```
```
