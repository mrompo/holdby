#!/bin/sh
# Deja el proyecto listo para desarrollar. Se puede repetir sin riesgo.
set -e

[ -f .env ] || cp .env.example .env
composer install --no-interaction
grep -q '^APP_KEY=.' .env || php artisan key:generate
php artisan migrate --force
