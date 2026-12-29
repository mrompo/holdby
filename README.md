# HoldBy

[![CI](https://github.com/mrompo/holdby/actions/workflows/ci.yml/badge.svg)](https://github.com/mrompo/holdby/actions/workflows/ci.yml)

Un tablero que enseña a toda la organización qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

> **En construcción.** Hoy se puede entrar y salir con una cuenta. Además existen la portada, la cola, las tareas programadas y la comprobación del sistema. Todavía no se pueden crear bloqueos, ni cuentas desde la app.

## El problema

Un equipo de desarrollo se queda parado esperando algo de otra área: una decisión, un diseño o una traducción. Lo apunta en su herramienta de tareas, pero quien puede resolverlo no la usa y no se entera.

HoldBy lo cuenta en lenguaje claro, sin pedir cuenta para verlo.

## Instalación

Necesitas [Git](https://git-scm.com/downloads) y [Docker](https://docs.docker.com/get-started/get-docker/) con Compose y Buildx, que Docker Desktop ya incluye. PHP y PostgreSQL van dentro de Docker.

```sh
git clone https://github.com/mrompo/holdby.git
cd holdby
docker compose up
```

Abre <http://localhost:8000>. La primera vez tarda unos minutos: construye la imagen, instala las dependencias, crea `.env` con su clave y prepara la base de datos.

En <http://localhost:8000/health> verás si funcionan la base de datos y la cola. La cola tarda hasta un minuto en dar su primera señal.

Para pararlo, `docker compose down`. Si añades `--volumes`, también se borran los datos.

## Datos de ejemplo

Con la app en marcha, carga dos organizaciones inventadas. Se puede repetir sin duplicar nada:

```sh
docker compose exec web php artisan db:seed
```

| Organización | Correo | Contraseña |
| --- | --- | --- |
| Organización Norte | `leo@norte.example` | `holdby-de-ejemplo` |
| Organización Norte | `vera@norte.example` | `holdby-de-ejemplo` |
| Organización Sur | `nico@sur.example` | `holdby-de-ejemplo` |

La contraseña es pública: estos datos son solo para desarrollar.

## Entrar

Con los datos de ejemplo cargados, abre <http://localhost:8000/entrar> o pulsa «Entrar» en la portada. Llegarás a «Mis proyectos», que de momento está vacía porque todavía no hay proyectos. La sesión se cierra tras 10 horas sin usar HoldBy.

Todas las páginas piden cuenta, salvo la portada, la entrada, `/health` y el catálogo de componentes. La lista está en [`RequireAccount`](app/Http/Middleware/RequireAccount.php): una página nueva nace cerrada.

## Variables

Están explicadas en [`.env.example`](.env.example). La app no arranca si falta una de estas, y dice cuál:

| Variable | Para qué |
| --- | --- |
| `APP_ENV` | Entorno: `local` o `production` |
| `APP_KEY` | Clave de cifrado. En local se genera sola |
| `APP_URL` | Dirección pública |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Conexión con PostgreSQL |
| `MAIL_MAILER` | Cómo salen los correos. `log` no envía nada |
| `MAIL_FROM_ADDRESS` | Remitente de los correos |

`LOGIN_METHODS` es opcional: dice qué métodos de entrada están activados, separados por comas. Por defecto, `password` (correo y contraseña), que de momento es el único. La app no arranca si no activa ninguno o si activa uno que no existe.

HoldBy no usa todavía ningún servicio externo.

## Componentes

Las pantallas se montan con componentes propios. En <http://localhost:8000/componentes> se ven los componentes con sus variantes, salvo dos: la cabecera grande, que está en la portada, y la página con menú lateral e inferior, que se verá en la primera pantalla que la use. En producción el catálogo no existe.

## Pruebas

Con la app en marcha:

```sh
docker compose exec web composer test:coverage
docker compose exec web composer analyse
docker compose exec web composer format:check
```

Cada cambio pasa por estas pruebas en GitHub, que además arranca la imagen de producción y comprueba que detecta una caída. Si algo falla, no se puede fusionar: [este pull request](https://github.com/mrompo/holdby/pull/9) lleva un fallo a propósito y quedó bloqueado.

## Contribuir

Activa una vez los controles que buscan claves y revisan los mensajes de cada commit, y comprueba tu equipo:

```sh
git config core.hooksPath .githooks
scripts/check-environment.sh
```

Qué ha entrado en cada versión está en el [registro de cambios](CHANGELOG.md). Qué instalar y por qué está en [Entorno de desarrollo](docs/entorno.md). Cómo llega un cambio a `main`, en el [flujo de trabajo](docs/flujo-de-trabajo.md).

## Stack y arquitectura

Laravel 13, PHP 8.5, PostgreSQL 18, FrankenPHP y Pest 5. Es un monolito con las reglas de negocio separadas del framework, para poder probarlas solas. El porqué de cada elección está en [`docs/adr`](docs/adr), y el resto, en el [índice de la documentación](docs/README.md).

## Trabajo con IA

El proyecto se desarrolla con ayuda de agentes. Sus reglas están en [`AGENTS.md`](AGENTS.md) y lo que se rechazó, en la [bitácora](docs/bitacora-ia.md). CodeRabbit revisa los cambios y una persona decide: así funciona el [flujo de trabajo](docs/flujo-de-trabajo.md).

## Licencia

[MIT](LICENSE)
