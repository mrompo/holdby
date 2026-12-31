#!/bin/sh
# Busca claves: archivos que suelen llevarlas, binarios que no se pueden leer y, con gitleaks, el texto.
# gitleaks va en Docker, con la versión fijada.
# Uso: scripts/gitleaks.sh staged   lo que va a entrar en el commit
#      scripts/gitleaks.sh history  todo el historial
#      scripts/gitleaks.sh text     lo que llega por la entrada estándar
set -eu

image=ghcr.io/gitleaks/gitleaks:v8.30.1@sha256:c00b6bd0aeb3071cbcb79009cb16a60dd9e0a7c60e2be9ab65d25e6bc8abbb7f
config=$(cat "$(dirname "$0")/../.gitleaks.toml")

# Un archivo por línea y su nombre sin comillas añadidas: Git solo lo da así separando con NUL.
# Si Git falla, la línea añadida hace que se rechace en lugar de dar por bueno un resultado vacío.
one_per_line() {
    { git "$@" -z || printf -- '-\t-\t(Git ha fallado)\0'; } | LC_ALL=C tr '\n\0' '?\n'
}

# Recibe las líneas de «git … --numstat». Los binarios llevan un guion en lugar del número de líneas.
reject_files() {
    files=$(LC_ALL=C awk -F '\t' '
        NF < 3 { next }
        { path = $0; sub(/^[^\t]*\t[^\t]*\t/, "", path); name = tolower(path) }
        name !~ /(^|\/)\.env\.example$/ && (name ~ /(^|\/)(\.env(\..+)?|auth\.json|id_(rsa|ed25519|ecdsa|dsa))$/ || name ~ /\.(pem|key|p12|pfx|jks|keystore|kdbx|ovpn)$/) { print "  " path; next }
        $1 == "-" && name !~ /\.(png|jpe?g|gif|webp|avif|ico|woff2?)$/ { print "  " path " (binario: no se puede revisar)" }
    ')
    [ -z "$files" ] && return
    printf 'Estos archivos no pueden entrar:\n%s\n' "$files" >&2
    exit 1
}

# Las líneas se leen aquí y se entregan por la entrada estándar. Si gitleaks las busca desde el contenedor,
# a veces ve una versión anterior de la carpeta compartida, no revisa nada y da el visto bueno.
# LC_ALL=C: el awk de macOS se detiene con un texto que no sea UTF-8.
staged_lines() {
    git diff --cached --no-ext-diff --no-color --unified=0 --diff-filter=ACMRT -- "$@" |
        LC_ALL=C awk '/^diff --git / { content = 0 } content && /^\+/ { print substr($0, 2) } /^@@ / { content = 1 }'
}

scan() {
    docker run --rm -i -e GITLEAKS_CONFIG_TOML="$config" "$image" stdin --no-banner --redact "$@"
}

case "${1:-}" in
    staged)
        numbers=$(one_per_line diff --cached --no-ext-diff --no-renames --numstat --diff-filter=ACMRT)
        printf '%s\n' "$numbers" | reject_files

        lines=$(staged_lines .)
        [ -n "$lines" ] || exit 0
        printf '%s\n' "$lines" | scan --log-level=error && exit 0

        echo 'gitleaks no da el visto bueno. Archivos señalados:' >&2
        one_per_line diff --cached --name-only --diff-filter=ACMRT | while IFS= read -r file; do
            staged_lines ":(literal)$file" | scan --log-level=error || echo "  $file" >&2
        done
        exit 1
        ;;
    history)
        numbers=$(one_per_line log --no-ext-diff --no-renames --numstat --format= --diff-filter=ACMRT)
        printf '%s\n' "$numbers" | reject_files

        root=$(git rev-parse --show-toplevel)
        # En un worktree, la carpeta de Git está fuera del proyecto.
        git_dir=$(git rev-parse --path-format=absolute --git-common-dir)

        exec docker run --rm \
            -v "$root:$root:ro" -v "$git_dir:$git_dir:ro" -w "$root" \
            -e GITLEAKS_CONFIG_TOML="$config" \
            -e GIT_CONFIG_COUNT=1 -e GIT_CONFIG_KEY_0=safe.directory -e GIT_CONFIG_VALUE_0='*' \
            "$image" git --no-banner --redact --verbose
        ;;
    text)
        scan --log-level=error
        ;;
    *)
        echo "Uso: $0 staged|history|text" >&2
        exit 64
        ;;
esac
