# Flujo de trabajo

Antes de empezar, el [entorno](entorno.md) tiene que estar listo: `scripts/check-environment.sh`.

1. **Especificación.** La skill [`especificar`](../.agents/skills/especificar/SKILL.md) convierte un requisito de Notion en escenarios y un plan. No se programa hasta aprobarlos.
2. **Rama.** Cada cambio sale de `main` en su propia rama.
3. **Cambio.** Código, pruebas, especificación archivada y [documentación al día](#documentación-al-día) van juntos, en [commits atómicos](../.agents/skills/commitear/SKILL.md).
4. **Revisión propia.** La skill [`revisar`](../.agents/skills/revisar/SKILL.md) aplica las [normas](normas) de cada zona tocada: un agente busca fallos y otro intenta desmentirlos.
5. **Pull request.** La skill [`publicar`](../.agents/skills/publicar/SKILL.md) escribe la descripción y no publica nada sin permiso.
6. **Integración continua.** Pasan búsqueda de claves, mensajes de commit, formato, análisis, dependencias, especificaciones, pruebas, cobertura e imagen de producción.
7. **CodeRabbit.** Revisa el cambio con las reglas de [`.coderabbit.yaml`](../.coderabbit.yaml) y de [`AGENTS.md`](../AGENTS.md).
8. **Persona.** Lee el cambio y decide. Ninguna IA fusiona.
9. **Notion.** Tras fusionar, la skill [`sincronizar-notion`](../.agents/skills/sincronizar-notion/SKILL.md) propone qué requisitos pasan a «Implementado».

## Documentación al día

Un cambio no está terminado si deja un documento diciendo algo falso.

| Si cambia… | Se actualiza | Lo comprueba |
| --- | --- | --- |
| Lo que la app permite hacer | README: qué funciona hoy | `revisar` y CodeRabbit |
| Una variable obligatoria o la versión de PHP, Laravel, PostgreSQL o Pest | README | Una prueba |
| Una herramienta o su versión mínima | [Entorno](entorno.md) y `check-environment.sh` | Una prueba |
| Algo que nota quien usa o desarrolla la app | [CHANGELOG.md](../CHANGELOG.md) | `check-changelog.sh` mira la versión; `revisar`, el contenido |
| Una decisión de arquitectura | Su [ADR](adr/README.md): línea de evolución o uno nuevo que lo sustituye | Una prueba mira el formato y el índice; `revisar`, el contenido |

Se decide al planificar, se escribe con el código y se justifica en el pull request, también cuando no hay nada que cambiar.

## Normas de fusión

- Una rama corta por asunto y un pull request que se pueda revisar de una vez: unas 400 líneas, sin documentación.
- Las cuatro comprobaciones en verde y todos los hilos contestados.
- Se fusiona con un **commit de fusión**, el único método activado en GitHub. Los commits llegan a `main` tal como se revisaron y la fusión marca dónde entró cada cambio. Antes se unen los `fixup!`.
- Fusiona una persona. [`guard-git.sh`](../scripts/guard-git.sh) para a Claude Code si intenta fusionar, subir cambios a `main` o saltarse los hooks. Evita despistes, no es una barrera.
- La barrera es la protección de `main` en GitHub: solo se entra con un pull request y las cuatro comprobaciones en verde, y la rama no se puede reescribir ni borrar. No pide aprobaciones, porque nadie puede aprobar su propio pull request.

### Ver qué ha entrado y deshacerlo

`git log --first-parent main` enseña una línea por pull request. Para retirar uno entero, en una rama nueva y con su pull request:

```bash
git revert -m 1 --no-commit <commit de fusión>
git commit -m "revert: qué se retira" -m "This reverts commit <commit de fusión>."
```

El mensaje que propone Git no sirve: el hook lo rechaza y no publicaría versión. Deshacer la fusión no deshace las migraciones ya ejecutadas. Para volver a meter ese cambio más adelante, primero se deshace el `revert`: Git considera que la rama ya está fusionada.

## Claves

Tres barreras, de la más cercana a la más lejana:

1. **Antes del commit,** un hook pasa [gitleaks](https://github.com/gitleaks/gitleaks) y rechaza archivos como `.env` o `.p12` y los binarios que no sean imágenes o fuentes, porque no se pueden leer. Necesita Docker en marcha. Se activa una vez por copia del repositorio: `git config core.hooksPath .githooks`. Si cambias sus reglas, `scripts/test-gitleaks.sh` comprueba qué rechaza y qué admite.
2. **Al subir,** GitHub rechaza las claves de proveedores conocidos.
3. **En la integración continua,** la misma revisión pasa por todo el historial.

Una clave que ha llegado a GitHub se cambia siempre, aunque se borre del historial.

## Versiones

Al llegar un cambio a `main`, [semantic-release](https://semantic-release.gitbook.io) lee los commits, calcula la versión y la publica en GitHub con sus notas. Nadie escribe el número a mano.

- **Punto de partida, una sola vez:** antes de la primera fusión en `main`, una persona con permiso crea la etiqueta `v0.0.0` en el primer commit del repositorio y la sube. Sin ella, la publicación falla a propósito: empezaría en la 1.0.0.
- `fix`, `perf` y `revert` suben el último número; `feat`, el segundo. Los demás tipos no publican nada.
- Hasta la 1.0, un cambio incompatible sube solo el segundo número.
- **La 1.0.0 se publica al cerrar el hito 6:** se quita `releaseRules` de `.releaserc.json` en un commit cuyo cuerpo empiece por `BREAKING CHANGE:`.

### Registro de cambios

[`CHANGELOG.md`](../CHANGELOG.md) cuenta qué entra en cada versión, para personas. Las notas de GitHub son la lista de commits y salen solas. Se escribe a mano, en el mismo pull request que el cambio:

- **Si el pull request no publica versión,** el cambio se apunta en «Sin publicar», si alguien lo va a notar.
- **Si la publica,** «Sin publicar» pasa a ser esa versión, con su fecha, y queda una sección «Sin publicar» vacía encima. Al final del archivo se añade el enlace de la versión nueva y el de «Sin publicar» pasa a comparar desde ella. `scripts/check-changelog.sh` dice qué número toca: se lo pregunta a semantic-release, así que lee los commits ya creados y necesita Docker.

La integración continua lo comprueba antes de fusionar y antes de publicar.

## Qué necesita quien revisa

La [plantilla](../.github/pull_request_template.md) responde a cinco preguntas: qué cambia y por qué, por dónde empezar a leer, qué se decidió, cómo se ha comprobado y qué queda fuera. Cada criterio va con el nombre de su prueba. Las pantallas llevan capturas.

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
