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

# Uso: check_error_page RUTA ESTADO TÍTULO
check_error_page() {
    page=$(curl -sS --max-time 10 --write-out '\nestado:%{http_code}' "http://localhost:8001$1")
    for expected in "estado:$2" '<html lang="es"' "<title>$3 · HoldBy</title>" 'aria-label="HoldBy"'; do
        printf '%s' "$page" | grep -qF "$expected" || { printf 'ERROR: %s no contiene «%s»:\n%s\n' "$1" "$expected" "$page" >&2; exit 1; }
    done
    if leaked=$(printf '%s' "$page" | grep -iE 'exception|SQLSTATE|stack trace|vendor/|/app/|pgsql|solo-para-esta-prueba'); then
        printf 'ERROR: %s enseña detalles internos:\n%s\n' "$1" "$leaked" >&2
        exit 1
    fi
}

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

echo '4. Las respuestas llevan las protecciones del navegador y no dicen la versión de PHP'
for path in / /entrar /no-existe /css/holdby.css; do
    headers=$(curl -sS --max-time 10 --output /dev/null --dump-header - "http://localhost:8001$path")
    if [ "$(printf '%s' "$headers" | grep -ic '^X-Content-Type-Options: nosniff')" != 1 ] || printf '%s' "$headers" | grep -iE '^X-Powered-By|PHP/'; then
        printf 'ERROR: cabeceras de %s:\n%s\n' "$path" "$headers" >&2
        exit 1
    fi
    case $path in /css/*) continue ;; esac
    printf '%s' "$headers" | grep -qi "^Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" \
        || { printf 'ERROR: %s no lleva la política de contenido:\n%s\n' "$path" "$headers" >&2; exit 1; }
done

echo '5. Los errores se explican en español y sin detalles internos'
check_error_page /no-existe 404 'No encontramos esta página'
check_error_page /salir 405 'Esta dirección no se abre así'
curl -sS --max-time 10 -H 'Host: mala.example' http://localhost:8001/entrar | grep -q 'La dirección no es la de HoldBy' \
    || { echo 'ERROR: la app se abre con un nombre que no es el suyo' >&2; exit 1; }
curl -fsS --max-time 10 -H 'Host: 10.0.0.7' http://localhost:8001/health >/dev/null \
    || { echo 'ERROR: /health no responde con otro nombre, y quien aloja la app la llama así' >&2; exit 1; }
curl -fsS --max-time 10 -H 'Host: mala.example' http://localhost:8001/css/holdby.css >/dev/null \
    || { echo 'ERROR: los estilos no se sirven con otro nombre' >&2; exit 1; }
compose exec -T web php artisan down >/dev/null
check_error_page /entrar 503 'HoldBy no está disponible'
compose exec -T web php artisan up >/dev/null

echo '6. Sin base de datos, la comprobación falla, las páginas lo explican y el fallo queda registrado'
compose stop db --timeout 2
check_error_page /entrar 500 'Algo ha fallado'
log=$(compose logs --no-log-prefix web 2>&1)
for expected in '"page":"GET entrar"' "\"version\":\"$version\"" 'SQLSTATE[08006]'; do
    printf '%s' "$log" | grep -qF "$expected" || { printf 'ERROR: el registro no contiene «%s»:\n%s\n' "$expected" "$log" >&2; exit 1; }
done
if printf '%s' "$log" | grep -qF 'solo-para-esta-prueba'; then
    echo 'ERROR: el registro lleva la contraseña de la base de datos' >&2
    exit 1
fi
console=$(compose exec -T web php artisan migrate --force 2>&1 || true)
if ! printf '%s' "$console" | grep -qF 'El motivo está en el registro.' || printf '%s' "$console" | grep -qF '(Connection:'; then
    printf 'ERROR: un comando que falla enseña el texto de Laravel, con los valores de la consulta:\n%s\n' "$console" >&2
    exit 1
fi
compose exec -T web php artisan down >/dev/null
check_error_page /entrar 503 'HoldBy no está disponible'
compose exec -T web php artisan up >/dev/null
if scripts/check-deployment.sh http://localhost:8001 "$version" 5 2>/dev/null; then
    echo 'ERROR: no ha detectado la caída' >&2
    exit 1
fi
echo 'Imagen correcta'
