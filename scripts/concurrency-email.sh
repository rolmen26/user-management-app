#!/usr/bin/env bash
# Evidencia de "correo único incluso ante solicitudes concurrentes".
# Crea N usuarios en paralelo con los mismos nombres (Juan Alberto Piguave Loor):
# cada uno debe recibir un correo distinto (jpiguavel@, jpiguavel1@, jpiguavel2@...).
#
# Uso: scripts/concurrency-email.sh [N]   (requiere la BD sembrada: php artisan migrate:fresh --seed)
set -euo pipefail

API="${API_URL:-http://localhost:8000}/api/v1"
N="${1:-8}"
JSON=(-H 'Content-Type: application/json' -H 'Accept: application/json')

TOKEN=$(curl -s "${JSON[@]}" -X POST "$API/auth/login" \
    -d '{"identifier":"Admin2026","password":"Admin#2026"}' | sed -E 's/.*"token":"([0-9a-f]+)".*/\1/')

create() {
    local i=$1
    curl -s "${JSON[@]}" -H "Authorization: Bearer $TOKEN" -X POST "$API/users" -d "{
        \"names\": \"Juan Alberto\", \"last_names\": \"Piguave Loor\",
        \"identification\": \"09$((12345678 + i * 1013))\",
        \"username\": \"Concurrente$i\",
        \"password\": \"Clave#2026\", \"password_confirmation\": \"Clave#2026\" }" \
      | sed -E 's/.*"email":"([^"]+)".*/\1/; s/.*"code":"([^"]+)".*/ERROR \1/'
    echo
}

export API TOKEN
seq "$N" | xargs -P "$N" -I{} bash -c "$(declare -f create); JSON=(-H 'Content-Type: application/json' -H 'Accept: application/json'); create {}" | sort

curl -s "${JSON[@]}" -H "Authorization: Bearer $TOKEN" -X POST "$API/auth/logout" > /dev/null
