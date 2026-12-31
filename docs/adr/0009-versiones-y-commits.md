# 0009. Commits atómicos y versiones calculadas

**Estado:** aceptada

## Contexto

Hay que poder decir qué versión está publicada, qué trae y cómo volver atrás. Escribir el número y las notas a mano se olvida. El repositorio es público, así que una clave en un commit queda expuesta al momento.

## Decisión

- **Commits atómicos con Conventional Commits.** Se fusiona con *rebase* para que lleguen enteros a `main`.
- **semantic-release** calcula la versión y publica las notas en GitHub, solo si pasa toda la integración continua.
- Se empieza en `0.0.0`. La `1.0.0` se publica al cerrar el hito 6, cuando el TFM se puede presentar.
- **gitleaks** revisa cada commit en el equipo y todo el historial en la integración continua.
- Las herramientas de publicación viven en `.github/release`, con versiones fijadas. La app sigue sin necesitar Node.

## Alternativas descartadas

- **Fusionar con *squash*:** un pull request con varios pasos quedaría en un solo commit y se perdería el reparto.
- **Guardar un `CHANGELOG.md`:** obligaría a que un programa escriba en `main`, que va a estar protegida. Las notas están en cada publicación.
- **commitlint y husky:** más paquetes de Node para lo que hace un guion corto.
- **El complemento de npm de semantic-release:** no se publica nada en npm y arrastraba 18 vulnerabilidades. Se sustituye por un paquete vacío.

## Consecuencias

- El tipo de cada commit importa: un `feat` mal puesto publica una versión.
- Para hacer un commit hace falta Docker en marcha.
- Unir los `fixup!` reescribe la rama antes de fusionar, y la integración continua se repite.
- El número de versión todavía no se enseña en la app: llegará con el despliegue ([ADR 0006](0006-despliegue.md)). Lo que dice `/health` es el commit que se indica al construir la imagen, como hace la integración continua; sin él, «desconocida».

## Cuándo revisarla

Al cerrar el hito 6, para publicar la 1.0.0, o si trabaja en el proyecto más de una persona.

## Evolución

- **27 de diciembre de 2026.** Se fusiona con un commit de fusión en lugar de *rebase*. Los commits siguen llegando enteros, y además se ve qué entró en cada pull request y se puede deshacer de una vez. El resto de la decisión se mantiene.
- **27 de diciembre de 2026.** Se añade un `CHANGELOG.md`, que se había descartado. Lo escribe una persona o un agente en cada pull request, así que ningún programa necesita escribir en `main`. A cambio hay que mantenerlo: la integración continua comprueba que la versión coincide.
