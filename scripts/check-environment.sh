#!/bin/sh
# Comprueba que el equipo tiene lo necesario para desarrollar. No instala ni cambia nada.
# Qué es cada cosa y cómo se instala: docs/entorno.md
set -u

cd "$(dirname "$0")/.."

git_min=2.31
compose_min=2.0
missing=0

ok() { printf 'bien   %s\n' "$1"; }
fail() { printf 'FALTA  %s\n' "$1"; missing=$((missing + 1)); }
warn() { printf 'aviso  %s\n' "$1"; }

# at_least 2.54.0 2.31
at_least() {
    awk -v have="$1" -v min="$2" 'BEGIN {
        split(have, h, "."); split(min, m, ".")
        exit !(h[1] + 0 > m[1] + 0 || (h[1] + 0 == m[1] + 0 && h[2] + 0 >= m[2] + 0))
    }'
}

echo 'Para arrancar la app'

version=$(git --version 2>/dev/null | sed 's/[^0-9]*\([0-9.]*\).*/\1/')
if at_least "${version:-0}" "$git_min"; then ok "git $version"; else fail "git $git_min o posterior"; fi

if docker info >/dev/null 2>&1; then ok 'docker en marcha'; else fail 'docker, instalado y en marcha'; fi

version=$(docker compose version --short 2>/dev/null | sed 's/^v//')
if at_least "${version:-0}" "$compose_min"; then ok "docker compose $version"; else fail "docker compose $compose_min o posterior"; fi

if docker buildx version >/dev/null 2>&1; then ok 'docker buildx'; else fail 'docker buildx, para construir las imágenes'; fi

echo 'Para hacer commits'

if [ "$(git config core.hooksPath)" = .githooks ]; then ok 'hooks activados'; else fail 'hooks: git config core.hooksPath .githooks'; fi

if [ -n "$(git config user.name)" ] && [ -n "$(git config user.email)" ]; then ok 'nombre y correo de git'; else fail 'nombre y correo: git config user.name y user.email'; fi

echo 'Para trabajar con agentes'

for tool in claude gh jq; do
    if command -v "$tool" >/dev/null 2>&1; then ok "$tool"; else warn "no está $tool"; fi
done

if [ -f .claude/rules/back.md ] && [ -f .claude/skills/revisar/SKILL.md ]; then
    ok 'enlaces a normas y skills'
else
    warn 'los enlaces de .claude no funcionan: el agente no verá normas ni skills'
fi

echo 'Estado de la app'

if docker compose ps --services --status running 2>/dev/null | grep -qx web; then
    ok 'en marcha'
else
    warn 'parada: docker compose up'
fi

if [ "$missing" -gt 0 ]; then
    printf '\nFalta por resolver: %s. Cómo hacerlo: docs/entorno.md\n' "$missing" >&2
    exit 1
fi

printf '\nEntorno listo.\n'
