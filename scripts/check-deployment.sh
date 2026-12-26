#!/bin/sh
# Comprueba un despliegue: página, base de datos, cola y versión publicada.
# Uso: scripts/check-deployment.sh URL COMMIT [SEGUNDOS]
set -eu

url=${1%/}
version=$2
deadline=$(( $(date +%s) + ${3:-180} ))

while :; do
    health=$(curl -fsS --max-time 10 "$url/health" 2>/dev/null || true)
    if printf '%s' "$health" | grep -qF "\"version\":\"$version\"" \
        && curl -fsS --max-time 10 "$url/" 2>/dev/null | grep -q 'HoldBy'; then
        echo "Despliegue correcto: $health"
        exit 0
    fi
    if [ "$(date +%s)" -ge "$deadline" ]; then
        echo "El despliegue no responde bien. Última respuesta de $url/health:" >&2
        curl -sS --max-time 10 "$url/health" >&2 || true
        exit 1
    fi
    sleep 3
done
