#!/bin/sh
# Pasa formato, análisis y pruebas a cada commit por separado, en una copia dentro del contenedor.
# Uso: scripts/check-commits.sh origin/main
set -eu

commits=$(git rev-list --reverse --no-merges "$1..HEAD")
[ -n "$commits" ] || { echo "No hay commits entre $1 y HEAD: no se ha comprobado nada." >&2; exit 1; }

for commit in $commits; do
    git log -1 --format='%n== %h %s' "$commit"
    git archive "$commit" | docker compose exec -T web sh -c '
        set -eu
        copy=$(mktemp -d) && cd "$copy"
        trap "rm -rf $copy" EXIT
        tar x
        cp -R /app/vendor . && cp /app/.env .
        mkdir -p bootstrap/cache storage/framework/views
        # Las dependencias y las clases de este commit, que pueden no ser las de la carpeta de trabajo.
        composer install --no-interaction --no-scripts > salida.txt 2>&1 || { tail -n 30 salida.txt; echo "FALLAN las dependencias"; exit 1; }
        # Lo mismo con las de npm, que abren el navegador de las pruebas, en los commits que las traen.
        if [ -f package-lock.json ]; then
            npm ci --ignore-scripts --no-audit --no-fund > salida.txt 2>&1 || { tail -n 30 salida.txt; echo "FALLAN las dependencias de npm"; exit 1; }
        fi
        vendor/bin/pint --test > salida.txt 2>&1 || { tail -n 30 salida.txt; echo "FALLA el formato"; exit 1; }
        vendor/bin/phpstan analyse --memory-limit=1G --no-progress > salida.txt 2>&1 || { tail -n 30 salida.txt; echo "FALLA el análisis"; exit 1; }
        vendor/bin/pest > salida.txt 2>&1 || { tail -n 40 salida.txt; echo "FALLAN las pruebas"; exit 1; }
        echo bien
    '
done
