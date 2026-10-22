# Despliegue en el hosting del Club

Evaluación de Talento vive en el hosting del Club (Banahosting, cPanel) dentro del
CRM: `https://clubpromesas.com/club/talento`. El hosting **no tiene SSH**: no hay
composer ni artisan allá, así que todo se arma en local y se sube por FTP.

| Qué | Dónde |
|---|---|
| Código, `.env`, base SQLite, archivos subidos | `~/talento-app` (fuera del docroot) |
| Lo público (`index.php`, `.htaccess`, `build/`, `img/`) | `~/clubpromesas.com/club/talento` |
| Credenciales FTP | `secrets/CONEXIONES.md` del repo promesas-infra (sección «FTP Club»); se cargan con `scripts/lib-credenciales.sh` y **nunca se imprimen** |

## Archivos de esta carpeta

- `index.php` y `.htaccess`: van al docroot. `index.php` busca la app en
  `dirname(__DIR__, 3)/talento-app` y le dice a Laravel dónde está lo público.
- `empaquetar.sh`: arma el paquete fuera de OneDrive.
  - `talento-app/`: dependencias `--no-dev`, sin pruebas ni fuentes de CSS/JS.
  - `talento/`: lo público.
  - Con `--con-base` crea además una base nueva y un `.env` nuevo (solo la primera vez).
- `env_club.py`: el `.env` de la instancia del Club. Sin claves de terceros; la de Anthropic se pega a mano.
- `subir.py`: sube una carpeta por una sola conexión FTP con TLS.
  - `--reanudar` salta lo que ya está con el mismo tamaño.
  - `--no-pisar` no toca lo que exista.
- `humo.sh`: prueba de solo lectura en producción (8 chequeos).

## Redesplegar un cambio de código

1. `npm run build` si cambió el CSS o el JS. Corre las pruebas con `php artisan test`.
2. `OUT=<carpeta fuera de OneDrive> bash despliegue/club/empaquetar.sh`. Sin `--con-base`: la base y el `.env` del servidor no se tocan.
3. Para pocos archivos, súbelos a mano con `subir.py` desde una carpeta que contenga solo esos archivos.
   - **En Git Bash, la ruta remota va sin la barra inicial** (`talento-app`, no `/talento-app`). Si no, se convierte en `C:/Program Files/Git/talento-app`.
4. Para muchos archivos (por ejemplo, `vendor/`):
   - arma un zip del paquete sin `.env` ni `database/database.sqlite` y súbelo a `~/talento-app/_paquete.zip`;
   - sube un extractor PHP de un solo uso al docroot, con una clave aleatoria en el nombre;
   - el extractor descomprime con `ZipArchive` en `~/talento-app`, borra el zip y se borra a sí mismo.
   - Archivo por archivo el FTP va a menos de 1 archivo/s.
5. Si hay migraciones nuevas, no hay `artisan` en el servidor. Usa un PHP de un solo uso que arranque la app y llame a `Artisan::call('migrate', ['--force' => true])`, y que se borre al terminar. **Respalda antes la base** (descárgala por FTP).
6. `bash despliegue/club/humo.sh` tiene que dar 8/8.
7. Deja aviso en el buzón del equipo (repo promesas-infra, `docs/avisos/`).

No hay `config:cache`: la app lee el `.env` en cada petición, así que un cambio en el
`.env` aplica al instante.

## El CRM (archivos del gestor)

El módulo aparece en el CRM gracias a `crm/parche_crm.py`, que edita `direccion.html`
y `modulos.js`. Esos dos archivos los edita también el gestor **directo en
producción**, así que el ritual es:

1. Bajar el vivo por FTP y guardar una copia de respaldo.
2. `python crm/parche_crm.py direccion.html modulos.js <versión de talento.js>`. Es idempotente: si ya está aplicado, no cambia nada.
3. Cambiar el sello `modulos.js?v=` en `direccion.html`, `portal.html` y `login.html` si cambió `modulos.js`.
4. Antes de subir, comprobar por md5 que el vivo no cambió mientras tanto.
5. Subir y verificar que lo que sirve el sitio es idéntico a lo parcheado.

## Instalación inicial (ya hecha el 22-oct-2026)

`empaquetar.sh --con-base` → zip y extractor para `talento-app` → `.env` y base con
chmod 600 → `subir.py` para el docroot → parche del CRM → `humo.sh`. La base nueva
trae los 17 procesos del Club y ningún candidato.
