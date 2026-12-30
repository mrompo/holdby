#!/bin/sh
# Deja el proyecto listo para desarrollar. Se puede repetir sin riesgo.
set -e

[ -f .env ] || cp .env.example .env
composer install --no-interaction
# «npm ci» lo borra y lo baja todo: solo si el lock ha cambiado, para que arrancar no necesite la red.
[ node_modules/.package-lock.json -nt package-lock.json ] || npm ci --ignore-scripts --no-audit --no-fund
grep -q '^APP_KEY=.' .env || php artisan key:generate
php artisan migrate --force
