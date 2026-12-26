---
name: revisar
description: Revisa los cambios de HoldBy antes de abrir o actualizar un pull request, con las normas de cada zona tocada (dominio, back, front, base de datos, pruebas). Úsala cuando pidan «revisa», «revisa el código», «revisa la rama» o «¿está listo para el pull request?», y siempre antes de publicar. Solo informa. No corrige, no comenta en GitHub y no fusiona.
---

# Revisar

Una revisión útil tiene pocos hallazgos y todos ciertos. Por eso uno busca fallos y otro intenta desmentirlos.

## 1. Qué ha cambiado

```bash
git fetch origin main
git diff --stat "$(git merge-base origin/main HEAD)"
git status --short
```

Se compara la carpeta de trabajo con el punto en que la rama salió de `main`, así que entran los cambios sin commit. Los archivos nuevos sin seguimiento solo salen en `git status`: léelos enteros. Si la rama sale de otra aún sin fusionar, usa esa como base y dilo.

Si pasa de 400 líneas sin contar documentación ni archivos generados, propón cómo dividirlo. Revísalo igualmente.

## 2. Qué normas se aplican

La tabla de [AGENTS.md](../../../AGENTS.md) dice qué norma corresponde a cada carpeta. Lee entera la de cada zona tocada.

- Un archivo puede tener varias: un componente de Livewire es back y front.
- Si cambia cualquier código, lee también `docs/normas/pruebas.md`: ¿hay una prueba que lo cubra?

## 3. Comprobaciones automáticas

Lánzalas a la vez:

```bash
docker compose exec -T web composer format:check
docker compose exec -T web composer analyse
docker compose exec -T web composer test:coverage
```

Si alguna falla, enséñala y para: no se revisa a mano lo que ya se sabe que está roto. Si pasan, no hace falta repasar lo que cada norma lista en «Se comprueban solas». Pero un incumplimiento que se les haya escapado sí es un hallazgo.

## 4. Buscar

Lanza un agente nuevo, sin contarle qué opinas del cambio. Dale la base, los archivos, las normas que se aplican, el README, el [índice de los ADR](../../../docs/adr/README.md) y estas seis preguntas:

1. **¿Hace lo que se pidió?** Compáralo con su requisito y sus criterios (RF, CA, RNF). Señala lo que falta y también lo que sobra.
2. **¿Es correcto?** Casos límite, errores y dos peticiones a la vez.
3. **¿Es seguro?** Permisos, organización, entradas y datos personales. El repositorio es público: ni claves, ni personas, ni empresas reales.
4. **¿Encaja?** Está en su capa, sigue los ADR y no repite algo que ya existe.
5. **¿Se entiende?** Quien no lo ha escrito podría explicarlo.
6. **¿Los documentos siguen siendo ciertos?** Busca cada frase del README, del entorno y de los ADR afectados que este cambio vuelve falsa. ¿Se ha tomado una decisión sin ADR, se contradice uno aceptado o se cumple lo que dice «Cuándo revisarla»?

Cada hallazgo lleva archivo y línea, qué ocurre y una de estas cosas: la entrada que lo provoca, si es un fallo, la frase que ha dejado de ser cierta, o la norma, el criterio o el ADR que incumple. Sin ninguna es un gusto, y no cuenta.

## 5. Desmentir

Pasa los hallazgos a otro agente nuevo. Su encargo es demostrar que son falsos leyendo el código o reproduciéndolos en una copia temporal, sin tocar la carpeta de trabajo. Cada uno acaba en:

- **Confirmado:** se ha reproducido o se sigue en el código paso a paso.
- **Descartado:** con el motivo.
- **Dudoso:** no se ha podido comprobar, y se dice qué falta.

Si no hay hallazgos, sáltate este paso.

## 6. Informar

Empieza por la conclusión: listo, o qué lo impide. Después, una tabla:

| Gravedad | Dónde | Qué ocurre | Propuesta |
| --- | --- | --- | --- |

- **Bloquea:** fallo, agujero de seguridad, pérdida de datos, criterio sin cumplir, o un README o un ADR que dicen algo falso.
- **Conviene:** incumple una norma sin romper nada.

Añade los descartados en una línea cada uno, los dudosos y lo que no se ha revisado.

Decide una persona. Si se corrige algo, empieza por una prueba que falle y repite la revisión solo sobre lo corregido. **Dos vueltas como máximo:** si a la segunda salen asuntos nuevos, para y pregunta.

Lo que se descarte y enseñe algo se anota en `docs/bitacora-ia.md`.
