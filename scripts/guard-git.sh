#!/bin/sh
# Impide que un agente fusione, suba cambios a main o se salte los hooks. Claude Code lo ejecuta antes de cada orden (.claude/settings.json).
# Es una ayuda contra despistes. La barrera real es la protección de la rama en GitHub.
set -u
export LC_ALL=C

input=$(cat)
# Sin jq se lee el JSON tal cual, deshaciendo sus saltos de línea y comillas.
command=$(printf '%s' "$input" | jq -r '.tool_input.command // empty' 2>/dev/null) ||
    command=$(printf '%s' "$input" | sed 's/.*"command"[[:space:]]*:[[:space:]]*"//' |
        awk '{ gsub(/\\\\\\n/, " "); gsub(/\\n/, "\n"); gsub(/\\"/, "\""); print }')

# Una orden partida con «\» al final de la línea es una sola.
command=$(printf '%s\n' "$command" | awk '{ if (sub(/\\$/, "")) printf "%s ", $0; else print }')

# Lo que va entre comillas puede ser un mensaje, no una opción.
unquoted=$(printf '%s\n' "$command" | awk '
    BEGIN { RS = "\001" }
    { gsub(/"[^"]*"/, "\"\""); gsub(/\047[^\047]*\047/, "\"\""); printf "%s", $0 }')

# El texto de un mensaje no se ejecuta, salvo que lleve «$(…)».
text=$(printf '%s\n' "$command" | awk '
    BEGIN { RS = "\001"; option = "(-[a-z]*m|--message|--title|--body)[ =]*" }
    { gsub(option "\"([^\"$`]|[$][^(\"`])*[$]?\"", "-m \"\""); gsub(option "\047[^\047]*\047", "-m \"\""); printf "%s", $0 }')

block() {
    echo "Bloqueado: $1 Lo decide una persona (docs/flujo-de-trabajo.md)." >&2
    exit 2
}

matches() {
    printf '%s\n' "${2-$command}" | grep -qE "$1"
}

push='(^|[^[:alnum:]_./-])git([[:space:]]+-[^[:space:]]+([[:space:]]+[^-[:space:]][^[:space:]]*)?)*[[:space:]]+push([^[:alnum:]_-]|$)'

matches '(^|[^[:alnum:]_./-])gh[[:space:]]([^;|&]*[[:space:]])?pr[[:space:]]+merge([^[:alnum:]_-]|$)' "$text" && block 'fusionar un pull request.'
matches '(^|[^[:alnum:]_./-])gh[[:space:]]([^;|&]*[[:space:]])?api[[:space:]][^;|&]*(/merges?([^[:alnum:]_-]|$)|mergePullRequest|enablePullRequestAutoMerge)' "$text" && block 'fusionar con la API.'
matches "$push[^;|&]*([[:space:]:/+\"'])main([^[:alnum:]_./-]|\$)" "$text" && block 'subir cambios a main.'
matches "$push[^;|&]*--(all|mirror)" "$text" && block 'subir todas las ramas, incluida main.'

git='(^|[^[:alnum:]_./-])git[[:space:]]([^;|&]*[[:space:]])?'
hooks_path='core\.[hH]ooks[pP]ath'

matches "$git--no-verify([^[:alnum:]_-]|\$)" "$unquoted" && block 'saltarse los hooks que buscan claves.'
matches "${git}commit[[:space:]]+([^;|&]*[[:space:]])?-[a-z]*n[a-z]*([^[:alnum:]_-]|\$)" "$unquoted" && block 'saltarse los hooks que buscan claves.'
matches "$git[^;|&]*$hooks_path=" && block 'desactivar los hooks que buscan claves.'
matches "${git}config[[:space:]][^;|&]*unset[^;|&]*$hooks_path" && block 'desactivar los hooks que buscan claves.'
# Las redirecciones, como «2>/dev/null», no son un valor.
plain=$(printf '%s\n' "$command" | sed -E 's/[0-9]*>+[[:space:]]*[^[:space:];|]+//g')
# Con un valor solo se admite el del proyecto. Sin valor, es una consulta.
matches "${git}config[[:space:]]([^;|&]*[[:space:]])?$hooks_path[[:space:]]+[^[:space:];|&]" "$plain" &&
    ! matches "$hooks_path[[:space:]]+[\"']?\.githooks([[:space:];|&\"']|\$)" && block 'desactivar los hooks que buscan claves.'

# Al comprobarla, la orden aún no ha cambiado de rama.
if matches "$push" "$text" && matches "${git}(switch|checkout)[[:space:]]+([^;|&]*[[:space:]])?main[[:space:]]*([;|&]|\$)" "$text"; then
    block 'cambiar a main y subir en la misma orden.'
fi

if matches "$push" "$text" && [ "$(git -C "${CLAUDE_PROJECT_DIR:-.}" branch --show-current 2>/dev/null)" = main ]; then
    block 'subir cambios desde main.'
fi

exit 0
