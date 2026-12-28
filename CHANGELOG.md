# Cambios

Qué entra en cada versión de HoldBy, contado para quien la usa o la desarrolla. Sigue el formato de [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [versionado semántico](https://semver.org/lang/es/).

## [Sin publicar]

## [0.1.2] - 2026-12-28

Dos librerías al día, por seguridad. Todavía no se pueden crear bloqueos.

### Seguridad

- `egulias/email-validator` pasa a la 4.0.7 y `league/commonmark` a la 2.12.0. Las versiones anteriores tienen avisos de seguridad.

## [0.1.1] - 2026-12-28

Más espacio para el contenido. Todavía no se pueden crear bloqueos.

### Añadido

- Los primeros componentes de la interfaz, con un catálogo en `/componentes` para quien desarrolla.
- Este registro de cambios, con una comprobación de que coincide con la versión que se va a publicar.

### Cambiado

- Los pull requests entran en `main` con un commit de fusión, para ver qué trajo cada uno y poder deshacerlo entero.
- `main` está protegida: solo se entra con un pull request y las comprobaciones en verde.
- La cabecera es más baja en las pantallas de trabajo y las tarjetas de bloqueo ocupan menos. La cabecera grande queda para la portada.

### Corregido

- Una palabra muy larga ya no se sale de la tarjeta de un bloqueo.

## [0.1.0] - 2026-12-27

Primera versión: la base sobre la que se construirá HoldBy. Todavía no se pueden crear bloqueos y no está desplegada.

### Añadido

**La app**

- Página pública de inicio.
- `/health` dice si funcionan la base de datos y la cola, y qué versión está en marcha (RNF-14).
- La app no arranca si falta una variable obligatoria, y dice cuáles faltan (RNF-06).
- Cola y tareas programadas, listas para los avisos.

**Instalación**

- Todo arranca con `docker compose up`, sin instalar PHP ni PostgreSQL.
- Una sola imagen de producción para la web, la cola, las tareas y las migraciones.

**Desarrollo**

- Cada cambio pasa en GitHub por formato, análisis, pruebas, cobertura y arranque de la imagen de producción.
- Los hooks y la integración continua buscan claves y revisan los mensajes de commit.
- Normas por zona, especificaciones con OpenSpec y decisiones de arquitectura documentadas.
- Versiones calculadas a partir de los commits y publicadas en GitHub.

[Sin publicar]: https://github.com/mrompo/holdby/compare/v0.1.2...main
[0.1.2]: https://github.com/mrompo/holdby/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/mrompo/holdby/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/mrompo/holdby/compare/v0.0.0...v0.1.0
