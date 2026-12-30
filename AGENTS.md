# HoldBy: reglas para agentes

HoldBy enseña qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

## Comandos

Todo se ejecuta dentro de Docker, con PHP 8.5. No uses el PHP del equipo.

- Comprobar el equipo, antes de la primera tarea: `scripts/check-environment.sh` ([qué hace falta](docs/entorno.md))
- Arrancar: `docker compose up`
- Pruebas y cobertura: `docker compose exec web composer test:coverage`
- Formato: `docker compose exec web composer format`
- Análisis estático: `docker compose exec web composer analyse`
- Especificaciones: `scripts/openspec.sh validate --all --strict`
- Imagen de producción: `docker build --target prod --build-arg APP_VERSION=prueba -t holdby:prueba . && scripts/test-image.sh holdby:prueba prueba`

## Normas por zona

Lee la de cada zona antes de tocarla. Claude Code las carga solo; otros agentes tienen que abrirlas.

| Zona | Carpetas | Norma |
| --- | --- | --- |
| Dominio | `app/Domain`, `tests/Unit/Domain` | [dominio.md](docs/normas/dominio.md) |
| Back | `app/Application`, `app/Console`, `app/Infrastructure`, `app/Http`, `app/Livewire`, `app/Providers`, `bootstrap/app.php`, `routes`, `config` | [back.md](docs/normas/back.md) |
| Front | `resources/views`, `public/css`, `app/Livewire` | [front.md](docs/normas/front.md) |
| Base de datos | `database`, `app/Infrastructure` | [base-de-datos.md](docs/normas/base-de-datos.md) |
| Pruebas | `tests` | [pruebas.md](docs/normas/pruebas.md) |

Una norma nueva se convierte en prueba siempre que se pueda. Al documento solo va, con su motivo, lo que hay que mirar.

## Reglas generales

- Un comportamiento nuevo se especifica antes de programarlo, con la skill `especificar` ([instrucciones](.agents/skills/especificar/SKILL.md)). Lo ya especificado está en `openspec/specs`; lo anterior a OpenSpec se añade la primera vez que cambie.
- Si el código tiene que apartarse de la especificación, primero cambia la especificación.
- Código en inglés. Textos de la app, pruebas y documentación, en español.
- Toda corrección empieza con una prueba que falla.
- Una variable obligatoria nueva se añade a `RequiredVariables` y a `.env.example`.
- Los ADR evolucionan con el código. Antes de cambiar algo, lee los que le afecten en el [índice](docs/adr/README.md). Una decisión nueva, cambiada o confirmada se refleja en su ADR en el mismo cambio.
- Una herramienta nueva para desarrollar va dentro de Docker. Si no puede, se añade a `docs/entorno.md` y a `scripts/check-environment.sh`.
- Los commits son atómicos y su tipo decide la versión: usa la skill `commitear` ([instrucciones](.agents/skills/commitear/SKILL.md)). Los hooks no se saltan.
- Los ejemplos son inventados. Nunca nombres de personas ni de empresas reales.

## Antes de dar algo por terminado

1. Archiva el cambio de OpenSpec: va en el mismo pull request que el código.
2. Lee el README entero y corrige lo que haya dejado de ser cierto, sobre todo qué funciona hoy, la instalación y las variables. Haz lo mismo con los ADR afectados y apunta el cambio en `CHANGELOG.md`. Si no cambia nada, dilo con el motivo.
3. Ejecuta formato, análisis, pruebas y validación de especificaciones, y enseña el resultado. «Debería funcionar» no es una prueba.
4. Pasa la skill `revisar` ([instrucciones](.agents/skills/revisar/SKILL.md)).
5. Anota en `docs/bitacora-ia.md` lo que se rechazó y por qué.
6. Publica con la skill `publicar` ([instrucciones](.agents/skills/publicar/SKILL.md)): enseña el texto y espera permiso. Nunca fusiones: lo hace una persona.
