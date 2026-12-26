# Una sola imagen con cuatro usos: web, cola, tareas y migrar (ADR 0006).
FROM dunglas/frankenphp:1.14.3-php8.5 AS base
RUN install-php-extensions pdo_pgsql pcntl
COPY --from=composer:2.11 /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV SERVER_NAME=:8000
EXPOSE 8000
# El heredado mira al servidor web, y la cola y las tareas no lo tienen. Se comprueba con /health.
HEALTHCHECK NONE

FROM base AS dev
RUN install-php-extensions pcov zip
ENV COMPOSER_ALLOW_SUPERUSER=1

FROM dev AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize

FROM base AS prod
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm /usr/bin/composer \
    && useradd --uid 1000 --create-home holdby \
    && setcap -r /usr/local/bin/frankenphp \
    && mkdir -p /config/caddy /data/caddy \
    && chown -R holdby:holdby /config/caddy /data/caddy
COPY --from=vendor /app /app
RUN chown -R holdby:holdby storage bootstrap/cache
ARG APP_VERSION=desconocida
ENV APP_VERSION=$APP_VERSION LOG_CHANNEL=stderr APP_LOCALE=es
USER holdby
ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["web"]
