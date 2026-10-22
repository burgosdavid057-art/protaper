#!/usr/bin/env bash
# Prueba de humo de Evaluación de Talento en el hosting del Club. Solo lectura:
# no crea datos (el POST de entrada va con un token falso y debe ser rechazado).
set -uo pipefail
B=https://clubpromesas.com/club/talento
OK=0; MAL=0
ver(){ if [ "$2" = "$3" ]; then echo "  ✓ $1 ($3)"; OK=$((OK+1)); else echo "  ✗ $1: esperaba $2, llegó $3"; MAL=$((MAL+1)); fi; }
codigo(){ curl -s -o /dev/null -w "%{http_code}" "$@"; }

ver "Login de candidatos"                 200 "$(codigo "$B/login")"
ver "Entrada desde el CRM"                200 "$(codigo "$B/crm/entrar")"
ver "Panel sin sesión → entrar por el CRM" 302 "$(codigo "$B/admin")"
dest=$(curl -s -o /dev/null -w "%{redirect_url}" "$B/admin")
case "$dest" in *"/club/talento/crm/entrar"*) ver "…y va a /crm/entrar" si si ;; *) ver "…y va a /crm/entrar" si "$dest" ;; esac
ver "CSS compilado"                       200 "$(codigo "$B/$(curl -s "$B/login" | grep -o 'build/assets/app-[A-Za-z0-9_-]*\.css' | head -1)")"
# 403 o 404 sirven: lo que no puede pasar es un 200.
no200(){ c=$(codigo "$2"); if [ "$c" != 200 ]; then ver "$1" "$c" "$c"; else ver "$1" "no-200" "200"; fi; }
no200 ".env no se sirve"                "$B/.env"
no200 "El código no está en el docroot" "https://clubpromesas.com/talento-app/.env"

# El servidor habla con el club-api: un token inventado debe dar 401 («sesión vencida»),
# no 503 (club-api inalcanzable).
J=$(mktemp); H=$(curl -s -c "$J" "$B/crm/entrar"); T=$(printf '%s' "$H" | grep -o 'name="csrf-token" content="[^"]*"' | cut -d'"' -f4)
ver "club-api alcanzable y token falso rechazado" 401 "$(codigo -b "$J" -H "X-CSRF-TOKEN: $T" -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"token":"00000000000000000000000000000000","destino":"/admin"}' "$B/crm/entrar")"
rm -f "$J"

echo "$OK bien, $MAL mal"
[ "$MAL" -eq 0 ]
