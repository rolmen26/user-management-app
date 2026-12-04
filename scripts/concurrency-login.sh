#!/usr/bin/env bash
# Evidencia de "una única sesión activa por usuario, incluso con inicios simultáneos".
# Lanza N logins en paralelo para el mismo usuario: debe haber exactamente 1 respuesta 200
# y el resto 409 (ACTIVE_SESSION_EXISTS).
#
# Uso: scripts/concurrency-login.sh [identificador] [contraseña] [N]
set -euo pipefail

API="${API_URL:-http://localhost:8000}/api/v1"
IDENTIFIER="${1:-CMendoza01}"
PASSWORD="${2:-Usuario#2026}"
N="${3:-5}"

seq "$N" | xargs -P "$N" -I{} curl -s -o /dev/null -w '%{http_code}\n' \
    -H 'Content-Type: application/json' -H 'Accept: application/json' \
    -X POST "$API/auth/login" \
    -d "{\"identifier\":\"$IDENTIFIER\",\"password\":\"$PASSWORD\"}" \
  | sort | uniq -c
