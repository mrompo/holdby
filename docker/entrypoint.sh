#!/bin/sh
# Uso: web | cola | tareas | migrar
set -e

# Falla aquí, antes de atender a nadie, si falta una variable obligatoria.
php artisan config:cache

case "$1" in
    web)
        php artisan route:cache
        php artisan view:cache
        exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
        ;;
    cola) exec php artisan queue:work --tries=3 --backoff=10 --max-time=3600 ;;
    tareas) exec php artisan schedule:work ;;
    migrar) exec php artisan migrate --force ;;
    *) exec "$@" ;;
esac
