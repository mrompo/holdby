#!/bin/sh
# Comprueba con el propio gitleaks qué claves encuentra y qué deja pasar.
# Uso: scripts/test-gitleaks.sh
set -eu
cd "$(dirname "$0")/.."

# Las claves son inventadas. Se montan por partes para que el control no salte con este archivo.
word=PASSWORD
url=pgsql://holdby
key=clave-inventada
key=$key-9931
pids=
failed=0

# Uso: check rechaza|admite LÍNEA. gitleaks termina en 1 si encuentra algo; cualquier otro número es un fallo suyo.
# Cada una arranca un contenedor: van a la vez para no esperar por todas.
check() {
    run "$@" &
    pids="$pids $!"
}

run() {
    result=0
    printf '%s\n' "$2" | scripts/gitleaks.sh text >/dev/null 2>&1 || result=$?
    case "$1$result" in
        rechaza1|admite0) echo "bien   $1: $2" ;;
        *) echo "FALLA  se esperaba «$1» y termina en $result: $2" >&2; return 1 ;;
    esac
}

check rechaza "DB_$word=$key"
check rechaza "DB_$word=\${DB_$word:-$key}"
check rechaza "DB_$word=\${DB_$word-$key}"
check rechaza "DB_$word=\${DB_$word:=$key}"
check rechaza "DB_$word=\${DB_$word:+$key}"
check rechaza "DB_$word=\${DB_$word:?$key}"
check rechaza "      DB_$word: \${DB_$word:-$key}"
check rechaza "      - DB_$word=\${DB_$word:-$key}"
check rechaza "DB_$word=\"\${DB_$word:-$key}\""
check rechaza "MAIL_$word=\"\${X}$key\${Y}\""
check rechaza "MAIL_$word=\${X}$key"
check rechaza "DB_URL=$url:$key@db/holdby"
check rechaza "DB_URL=$url:\${DB_$word:-$key}@db/holdby"
check rechaza "DB_URL=$url:\${X}$key@db/holdby"

check rechaza "DB_$word=\${DB_$word}\"$key\""
check rechaza "DB_$word=\$DB_$word\"$key\""
check rechaza "DB_$word=\${X:-\"$key\"}"
check rechaza "DB_$word=\${X-'$key'}"
check rechaza "DB_$word=\$X\"!$key\""
check rechaza "DB_$word=\${X:-\"!$key\"}"
check rechaza ": \"\${DB_$word:=$key}\""
check rechaza "DB_URL=$url:\$X-$key@db/holdby"
check rechaza "DB_URL=$url:\${DB_$word:-\"$key\"}@db/holdby"
check rechaza "DB_URL=$url:\${X}\"$key\"@db/holdby"
check rechaza "DB_URL=$url:\$X'$key'@db/holdby"
check rechaza "DB_URL=$url:\${X:-\"$key\"}@db/holdby"

check admite "DB_$word=\${DB_$word}"
check admite "DB_$word=\${DB_$word:-}"
check admite "docker run -e DB_$word=\"\$DB_$word\" -e OTRA=valor-largo"
check admite "DB_$word=\"\${DB_$word}\""
check admite "DB_$word=\$DB_$word"
check admite "      DB_$word: \${DB_$word:?}"
check admite "DB_$word="
check admite "La tabla $word-reset-tokens y $word: ver más abajo"
check admite "DB_URL=$url:\${DB_$word}@db/holdby"
check admite "DB_URL=$url:\$DB_$word@db/holdby"
check admite "DB_URL=$url:\${DB_$word:?}@db/holdby"
check admite "DB_URL=\"$url:\$DB_$word\"@db/holdby"
check admite "DB_URL=\"$url:\${DB_$word}\"@db/holdby"
check admite "{\"url\":\"http://localhost:\${PORT}\",\"correo\":\"ana@tienda.example\"}"
check admite "<a href=\"http://localhost:\${PORT}\">ana@tienda.example</a>"

# Una a una: «wait» a secas no dice si alguna falló o se cortó a medias.
for pid in $pids; do
    wait "$pid" || failed=1
done
exit "$failed"
