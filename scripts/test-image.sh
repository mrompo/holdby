#!/bin/sh
# Arranca la imagen de producción y comprueba lo bueno y lo malo.
# Uso: scripts/test-image.sh IMAGEN VERSION
set -eu
cd "$(dirname "$0")/.."

export IMAGE=$1
version=$2
APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
export APP_KEY
compose() { docker compose -f docker/compose.image.yaml "$@"; }
trap 'compose down --volumes --timeout 2 >/dev/null 2>&1' EXIT

echo '1. Sin variables, no arranca'
if output=$(docker run --rm "$IMAGE" web 2>&1); then
    echo 'ERROR: ha arrancado sin variables' >&2
    exit 1
fi
printf '%s' "$output" | grep -q 'Faltan variables de entorno: APP_ENV, APP_KEY' || { echo "$output" >&2; exit 1; }

echo '2. No lleva lo que solo sirve para las pruebas de navegador'
docker run --rm --entrypoint sh "$IMAGE" -c 'test ! -e /app/package.json && test ! -e /app/package-lock.json' \
    || { echo 'ERROR: la imagen lleva package.json o package-lock.json' >&2; exit 1; }

echo '3. Con todo en marcha, responde'
compose up --detach --quiet-pull
scripts/check-deployment.sh http://localhost:8001 "$version" 120 || { compose logs --tail 40 >&2; exit 1; }

echo '4. Sin base de datos, la comprobación falla'
compose stop db --timeout 2
if scripts/check-deployment.sh http://localhost:8001 "$version" 5 2>/dev/null; then
    echo 'ERROR: no ha detectado la caída' >&2
    exit 1
fi
echo 'Imagen correcta'
