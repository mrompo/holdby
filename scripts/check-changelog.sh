#!/bin/sh
# Comprueba que CHANGELOG.md empieza por la versión que semantic-release va a publicar con los commits de HEAD.
# Uso: scripts/check-changelog.sh
set -eu

last=$(git tag --merged HEAD --list 'v[0-9]*' --sort=-v:refname | head -n 1)
[ -n "$last" ] || { echo 'No hay ninguna etiqueta de versión. Descárgalas con: git fetch --tags' >&2; exit 1; }

# La calcula el propio semantic-release, en una copia dentro del contenedor donde HEAD hace de main.
next=$(git bundle create --quiet - HEAD --tags | docker run --rm -i -v holdby-npm:/root/.npm node:26 sh -c '
    set -eu
    {
        cat > /tmp/repo.bundle
        git init --quiet --initial-branch=main /tmp/repo
        cd /tmp/repo
        git fetch --quiet --tags /tmp/repo.bundle HEAD
        git reset --quiet --hard FETCH_HEAD
        npm ci --prefix .github/release --ignore-scripts --no-fund --no-audit
    } > /tmp/salida 2>&1 || { cat /tmp/salida >&2; exit 1; }
    node .github/release/next-version.mjs /tmp/repo 2> /tmp/salida || { cat /tmp/salida >&2; exit 1; }
')
[ -n "$next" ] || { echo 'semantic-release no ha dicho qué versión toca.' >&2; exit 1; }

written=$(sed -n 's/^## \[\([0-9][0-9.]*\)\].*/\1/p' CHANGELOG.md | head -n 1)

if [ "$next" = ninguna ]; then
    [ "$written" = "${last#v}" ] && { echo "CHANGELOG.md coincide: estos commits no publican versión."; exit 0; }
    echo "CHANGELOG.md anuncia la $written, pero estos commits no publican versión. Déjalo en «Sin publicar»." >&2
    exit 1
fi

if [ "$written" != "$next" ]; then
    echo "Estos commits publican la $next y CHANGELOG.md empieza por la $written. Pasa «Sin publicar» a «[$next] - fecha»." >&2
    exit 1
fi

# Al publicar, lo pendiente entra en esa versión.
if sed -n '/^## \[Sin publicar\]/,/^## \[[0-9]/p' CHANGELOG.md | grep -q '^- '; then
    echo "Estos commits publican la $next: lo que hay en «Sin publicar» entra en ella." >&2
    exit 1
fi

echo "CHANGELOG.md coincide: se publicará la $next."
