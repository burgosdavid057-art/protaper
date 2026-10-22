"""Escribe por la salida estándar el .env de la instancia del Club (primera instalación).

Genera un APP_KEY nuevo. No lleva claves de terceros: ANTHROPIC_API_KEY queda
vacía y se pega a mano en el servidor (cPanel › Administrador de archivos ›
talento-app/.env). Este archivo no entra a git.
"""
import base64
import secrets

clave = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode()

print(f"""APP_NAME="Evaluación de Talento"
APP_ENV=production
APP_KEY={clave}
APP_DEBUG=false
APP_URL=https://clubpromesas.com/club/talento
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_CO

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=sqlite

# La cookie solo viaja a /club/talento: no se cruza con el CRM ni con otros módulos.
SESSION_DRIVER=file
SESSION_LIFETIME=480
SESSION_ENCRYPT=false
SESSION_PATH=/club/talento
SESSION_COOKIE=talento_session
SESSION_SECURE_COOKIE=true

CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

# Integración con el CRM del Club: el equipo entra SOLO desde el Portal Promesas.
PORTAL_URL=https://clubpromesas.com/club/portal.html
PORTAL_CRM_API=https://clubapi.srv1491684.hstgr.cloud
PORTAL_CRM_MODULO=talento
PORTAL_SOLO_CRM=true
PORTAL_MODULOS=evaluacion,equipos

# IA: Claude Haiku 5.5. Pegar la clave de Anthropic aquí.
IA_PROVEEDOR=claude
ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-haiku-5-5
ANTHROPIC_EFFORT=medium
""")
