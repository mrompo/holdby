# 0005. PHP 8.5 y Pest 5, dentro de Docker

**Estado:** aceptada

## Contexto

Laravel 13 admite de PHP 8.3 a 8.6 y Pest 5 exige 8.4 o superior. El soporte activo de PHP 8.4 termina el 31 de diciembre de 2026.

## Decisión

PHP 8.5, con soporte activo hasta finales de 2027. Desarrollo, pruebas y producción usan el mismo contenedor base, así que no importa qué PHP tenga cada equipo.

La imagen es FrankenPHP sobre Debian. Alpine ocupa menos, pero no resuelve nombres con el DNS de Colima.

## Alternativas descartadas

- **PHP 8.6:** salió en noviembre de 2026. Es pronto para confiar en todas las extensiones.
- **PHPUnit y Cypress:** dos herramientas para lo que Pest hace solo.
- **Nginx y PHP-FPM:** dos procesos que coordinar en lugar de uno.

## Consecuencias

- Para trabajar solo hace falta Docker.
- La primera construcción tarda más, porque compila extensiones.

## Cuándo revisarla

Antes de que termine el soporte activo de PHP 8.5, a finales de 2027, o si una dependencia exige otra versión.

## Evolución

- **26 de diciembre de 2026.** Para arrancar la app hacen falta Git y Docker. Para colaborar hay que activar además los hooks. Está todo en [Entorno de desarrollo](../entorno.md).
- **30 de diciembre de 2026.** Llegan las pruebas de navegador, con el complemento de Pest y Playwright, decidido por el owner. Se escriben y se ejecutan como las demás. La imagen de desarrollo suma la extensión `sockets`, Node y Chromium; la de producción, no. La versión de Playwright se fija en `package.json`, y de ahí la toma la imagen: es la 1.63.0 porque con la 1.66.1 el complemento (5.3.0) no llegaba a usar su servidor.
