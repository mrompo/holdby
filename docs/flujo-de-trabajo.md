# Flujo de trabajo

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
| Una decisión de arquitectura | Su [ADR](adr/README.md): línea de evolución o uno nuevo que lo sustituye | Una prueba mira el formato y el índice; `revisar`, el contenido |

Se decide al planificar, se escribe con el código y se justifica en el pull request, también cuando no hay nada que cambiar.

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
