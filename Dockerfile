# Una sola imagen con cuatro usos: web, cola, tareas y migrar (ADR 0006).
FROM dunglas/frankenphp:1.14.3-php8.5 AS base
RUN install-php-extensions pdo_pgsql pcntl
COPY --from=composer:2.11 /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV SERVER_NAME=:8000
# Los archivos los sirve Caddy sin pasar por la app, que es quien pone las demás cabeceras. El «?» es «si no la lleva ya».
ENV CADDY_SERVER_EXTRA_DIRECTIVES="header ?X-Content-Type-Options nosniff"
# Ninguna respuesta dice qué versión de PHP usa.
RUN echo 'expose_php = Off' > "$PHP_INI_DIR/conf.d/holdby.ini"
EXPOSE 8000
# El heredado mira al servidor web, y la cola y las tareas no lo tienen. Se comprueba con /health.
HEALTHCHECK NONE

# Lo común a desarrollo y a la instalación de dependencias, sin las pruebas de navegador.
FROM base AS tools
RUN install-php-extensions pcov zip
ENV COMPOSER_ALLOW_SUPERUSER=1

FROM node:26.15-trixie-slim AS node

# Con Node y Chromium, para las pruebas de navegador (ADR 0005). Nada de esto llega a producción.
FROM tools AS dev
RUN install-php-extensions sockets
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
ENV PLAYWRIGHT_BROWSERS_PATH=/ms-playwright
# El navegador tiene que ser el de la versión de Playwright que fija package.json.
COPY package.json /tmp/browser/package.json
RUN npx --yes "playwright@$(node -p "require('/tmp/browser/package.json').devDependencies.playwright")" \
        install --with-deps --only-shell chromium \
    && rm -rf /root/.npm /tmp/browser /var/lib/apt/lists/*

FROM tools AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
# Los de npm solo los usa la imagen de desarrollo, que los necesita en el contexto: por eso no van en .dockerignore
RUN composer dump-autoload --no-dev --optimize && rm package.json package-lock.json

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
