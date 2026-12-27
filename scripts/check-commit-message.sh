#!/bin/sh
# Comprueba mensajes de commit: de ellos salen la versión y las notas de cada publicación.
# Uso: scripts/check-commit-message.sh archivo       lo usa el hook commit-msg
#      scripts/check-commit-message.sh --range a..b  lo usa la integración continua; no admite «fixup!»
set -eu

types='feat|fix|perf|refactor|docs|test|build|ci|chore|revert'

check() {
    title=$1

    # Los de Dependabot llevan nombres de paquetes largos y pueden empezar en mayúscula.
    case "$title" in 'chore(deps'*'): '?*) return 0 ;; esac

    if ! printf '%s\n' "$title" | grep -qE "^($types)(\([a-z0-9-]+\))?!?: [^[:upper:][:space:]].*[^.[:space:]]\$"; then
        echo "Mensaje no válido: $title" >&2
        echo "Formato: tipo: qué cambia, en minúscula y sin punto final. Tipos: $types" >&2
        return 1
    fi

    if [ "$(printf '%s' "$title" | LC_ALL=C.UTF-8 wc -m)" -gt 80 ]; then
        echo "Mensaje de más de 80 caracteres: $title" >&2
        return 1
    fi
}

if [ "$1" = --range ]; then
    failed=0
    titles=$(git log --no-merges --format=%s "$2")

    while IFS= read -r title; do
        [ -z "$title" ] || check "$title" || failed=1
    done <<TITLES
$titles
TITLES

    exit "$failed"
fi

title=$(grep -v '^#' "$1" | head -n 1)

case "$title" in
    'fixup! '* | 'Merge '*) exit 0 ;;
esac

check "$title"
