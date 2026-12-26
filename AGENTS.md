# HoldBy: reglas para agentes

HoldBy enseña qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

## Comandos

Todo se ejecuta dentro de Docker, con PHP 8.5. No uses el PHP del equipo.

- Arrancar: `docker compose up`
- Pruebas y cobertura: `docker compose exec web composer test:coverage`
- Formato: `docker compose exec web composer format`
- Análisis estático: `docker compose exec web composer analyse`
- Imagen de producción: `docker build --target prod --build-arg APP_VERSION=prueba -t holdby:prueba . && scripts/test-image.sh holdby:prueba prueba`

## Normas por zona

Lee la de cada zona antes de tocarla. Claude Code las carga solo; otros agentes tienen que abrirlas.

| Zona | Carpetas | Norma |
| --- | --- | --- |
| Dominio | `app/Domain`, `tests/Unit/Domain` | [dominio.md](docs/normas/dominio.md) |
| Back | `app/Application`, `app/Infrastructure`, `app/Http`, `app/Livewire`, `app/Providers`, `bootstrap/app.php`, `routes`, `config` | [back.md](docs/normas/back.md) |
| Front | `resources/views`, `public/css`, `app/Livewire` | [front.md](docs/normas/front.md) |
| Base de datos | `database`, `app/Infrastructure` | [base-de-datos.md](docs/normas/base-de-datos.md) |
| Pruebas | `tests` | [pruebas.md](docs/normas/pruebas.md) |

Una norma nueva se convierte en prueba siempre que se pueda. Al documento solo va, con su motivo, lo que hay que mirar.

## Reglas generales

- Código en inglés. Textos de la app, pruebas y documentación, en español.
- Toda corrección empieza con una prueba que falla.
- Una variable obligatoria nueva se añade a `RequiredVariables` y a `.env.example`.
- Los ADR evolucionan con el código. Antes de cambiar algo, lee los que le afecten en el [índice](docs/adr/README.md). Una decisión nueva, cambiada o confirmada se refleja en su ADR en el mismo cambio.
- Los ejemplos son inventados. Nunca nombres de personas ni de empresas reales.

## Antes de dar algo por terminado

1. Lee el README entero y corrige lo que haya dejado de ser cierto, sobre todo qué funciona hoy, la instalación y las variables. Haz lo mismo con los ADR afectados. Si no cambia nada, dilo con el motivo.
2. Ejecuta formato, análisis y pruebas, y enseña el resultado. «Debería funcionar» no es una prueba.
3. Anota en `docs/bitacora-ia.md` lo que se rechazó y por qué.
4. Sigue `docs/flujo-de-trabajo.md` para la revisión de CodeRabbit. Nunca fusiones: lo hace una persona.
