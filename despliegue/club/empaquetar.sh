#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# Arma el paquete de Evaluación de Talento para el hosting del Club.
#
# El hosting (Banahosting, cPanel) no tiene SSH: no se puede correr composer ni
# artisan allá. Todo se prepara aquí y se sube armado:
#   scratchpad/despliegue-club/talento-app/  → ~/talento-app        (fuera del docroot)
#   scratchpad/despliegue-club/talento/      → ~/clubpromesas.com/club/talento
#
# Uso:  bash despliegue/club/empaquetar.sh [--con-base]
#   --con-base  crea una base SQLite NUEVA (migrada y sembrada) y un .env nuevo.
#               Solo para la PRIMERA instalación: después la base y el .env viven
#               en el servidor y no se pisan.
# ─────────────────────────────────────────────────────────────────────────────
set -euo pipefail

RAIZ=$(cd "$(dirname "$0")/../.." && pwd)
PHP=${PHP:-/c/laragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe}
COMPOSER=${COMPOSER:-/c/laragon/bin/composer/composer.phar}
# Fuera de OneDrive: allá las carpetas nuevas quedan de solo lectura y composer no
# puede escribir bootstrap/cache.
OUT=${OUT:-${TMPDIR:-/tmp}/despliegue-club-talento}
APP="$OUT/talento-app"
WEB="$OUT/talento"

rm -rf "$OUT"
mkdir -p "$APP" "$WEB"
cd "$RAIZ"

# 1. Código: lo versionado + lo nuevo sin commit, sin lo que no corre en producción.
git ls-files -co --exclude-standard \
  | grep -vE '^(tests|docs|crm|despliegue|scratchpad|manual|public|node_modules|\.github)/' \
  | grep -vE '^resources/(css|js)/' \
  | grep -vE '^(HANDOFF\.md|README\.md|phpunit\.xml|package(-lock)?\.json|vite\.config\.js|tailwind\.config\.js|postcss\.config\.js|\.editorconfig|\.gitattributes|\.gitignore|\.env\.example)$' \
  > "$OUT/archivos.txt"
tar cf - -T "$OUT/archivos.txt" | (cd "$APP" && tar xf -)
mkdir -p "$APP"/storage/app/private "$APP"/storage/app/public \
         "$APP"/storage/framework/cache/data "$APP"/storage/framework/sessions \
         "$APP"/storage/framework/views "$APP"/storage/logs "$APP"/bootstrap/cache

# 2. Dependencias de producción (sin las de desarrollo).
(cd "$APP" && "$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet)

# 3. Lo público: el build de Vite y las imágenes, con el index.php y el .htaccess del hosting.
(cd "$RAIZ/public" && tar cf - --exclude=./index.php --exclude=./.htaccess --exclude=./hot --exclude=./storage .) \
  | (cd "$WEB" && tar xf -)
cp "$RAIZ/despliegue/club/index.php" "$RAIZ/despliegue/club/.htaccess" "$WEB/"
[ -f "$WEB/build/manifest.json" ] || { echo "Falta public/build: corre npm run build"; exit 1; }

# 4. Primera instalación: base nueva y .env nuevo.
if [ "${1:-}" = "--con-base" ]; then
  : > "$APP/database/database.sqlite"
  # La cuenta de AdminSeeder queda con una clave al azar que nadie conoce: en el
  # Club el equipo entra SOLO desde el CRM (PORTAL_SOLO_CRM).
  (cd "$APP" && ADMIN_SEED_PASSWORD=$(python -c "import secrets;print(secrets.token_urlsafe(32))") \
     "$PHP" artisan migrate --seed --force --no-interaction >/dev/null)
  python "$RAIZ/despliegue/club/env_club.py" > "$APP/.env"
fi

echo "Paquete listo en $OUT"
echo "  talento-app: $(find "$APP" -type f | wc -l) archivos"
echo "  talento:     $(find "$WEB" -type f | wc -l) archivos"
