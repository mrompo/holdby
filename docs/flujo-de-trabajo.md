# Flujo de trabajo

Antes de empezar, el [entorno](entorno.md) tiene que estar listo: `scripts/check-environment.sh`.

1. **Rama.** Cada cambio sale de `main` en su propia rama.
2. **Cambio.** Código, pruebas y documentación van juntos.
3. **Pull request.** La plantilla recuerda qué hay que contar y comprobar.
4. **Integración continua.** Pasan formato, análisis, dependencias, pruebas, cobertura e imagen de producción.
5. **CodeRabbit.** Revisa el cambio con las reglas de [`.coderabbit.yaml`](../.coderabbit.yaml) y de [`AGENTS.md`](../AGENTS.md).
6. **Persona.** Lee el cambio y decide. Ninguna IA fusiona.

## Documentación al día

Un cambio no está terminado si deja un documento diciendo algo falso.

| Si cambia… | Se actualiza | Lo comprueba |
| --- | --- | --- |
| Lo que la app permite hacer | README: qué funciona hoy | `revisar` y CodeRabbit |
| Una variable obligatoria o la versión de PHP, Laravel, PostgreSQL o Pest | README | Una prueba |
| Una herramienta o su versión mínima | [Entorno](entorno.md) y `check-environment.sh` | Una prueba |
| Una decisión de arquitectura | Su [ADR](adr/README.md): línea de evolución o uno nuevo que lo sustituye | Una prueba mira el formato y el índice; `revisar`, el contenido |

Se decide al planificar, se escribe con el código y se justifica en el pull request, también cuando no hay nada que cambiar.

## Normas de fusión

- Una rama corta por asunto y un pull request que se pueda revisar de una vez: unas 400 líneas, sin documentación.
- Las cuatro comprobaciones en verde y todos los hilos contestados.
- Se fusiona con *rebase*: cada commit llega a `main` tal como se revisó, sin commits de fusión. Antes se unen los `fixup!`.
- Fusiona una persona. [`guard-git.sh`](../scripts/guard-git.sh) para a Claude Code si intenta fusionar, subir cambios a `main` o saltarse los hooks. Evita despistes, no es una barrera: esa será proteger `main` en GitHub, que está pendiente.

## Claves

Tres barreras, de la más cercana a la más lejana:

1. **Antes del commit,** un hook pasa [gitleaks](https://github.com/gitleaks/gitleaks) y rechaza archivos como `.env` o `.p12` y los binarios que no sean imágenes o fuentes, porque no se pueden leer. Necesita Docker en marcha. Se activa una vez por copia del repositorio: `git config core.hooksPath .githooks`.
2. **Al subir,** GitHub rechaza las claves de proveedores conocidos.
3. **En la integración continua,** la misma revisión pasa por todo el historial.

Una clave que ha llegado a GitHub se cambia siempre, aunque se borre del historial.

## Versiones

Al llegar un cambio a `main`, [semantic-release](https://semantic-release.gitbook.io) lee los commits, calcula la versión y la publica en GitHub con sus notas. Nadie escribe el número a mano.

- **Punto de partida, una sola vez:** antes de la primera fusión en `main`, una persona con permiso crea la etiqueta `v0.0.0` en el primer commit del repositorio y la sube. Sin ella, la publicación falla a propósito: empezaría en la 1.0.0.
- `fix`, `perf` y `revert` suben el último número; `feat`, el segundo. Los demás tipos no publican nada.
- Hasta la 1.0, un cambio incompatible sube solo el segundo número.
- **La 1.0.0 se publica al cerrar el hito 6:** se quita `releaseRules` de `.releaserc.json` en un commit cuyo cuerpo empiece por `BREAKING CHANGE:`.

## Pedir la revisión de CodeRabbit

CodeRabbit no revisa por su cuenta los repositorios públicos con menos de 10 estrellas. Hay que pedírselo con un comentario en el pull request, sin más texto en la línea:

| Comentario | Qué hace |
| --- | --- |
| `@coderabbitai review` | Revisa lo que ha cambiado desde la última revisión |
| `@coderabbitai full review` | Revisa todo desde cero |

Conviene pedirla cuando las comprobaciones están en verde: las revisiones por hora son limitadas.

## Qué se hace con cada hallazgo

- **Se comprueba antes de corregir.** Si es un fallo, primero se escribe una prueba que lo reproduzca.
- **Si no es cierto o no compensa,** se responde en el hilo con el motivo.
- **Lo rechazado que enseñe algo** se anota en la [bitácora](bitacora-ia.md).
- **Dos vueltas como máximo.** Si a la segunda siguen saliendo asuntos nuevos, decide una persona.
