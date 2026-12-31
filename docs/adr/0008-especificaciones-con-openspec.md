# 0008. Requisitos en Notion y comportamiento en OpenSpec

**Estado:** aceptada

## Contexto

Los requisitos se escribieron en Notion antes que el código. Copiarlos al repositorio crearía dos versiones, y dejarlos solo en Notion los separa del cambio que los cumple.

## Decisión

- **Notion** guarda qué hace falta y por qué: requisitos, criterios, hito y estado.
- **`openspec/specs`** guarda el comportamiento exacto de lo que ya está en `main`, con los mismos identificadores.
- Cada cambio tiene dos documentos: la especificación y un plan con decisiones y tareas.
- El título de cada escenario es el nombre de su prueba. Otra prueba falla si alguno no la tiene.
- El cambio se archiva en el mismo pull request que el código.
- «Implementado» se marca en Notion solo si está en `main`, con la integración continua en verde.

OpenSpec se ejecuta con `scripts/openspec.sh`, en Docker y con la versión fijada. La app sigue sin necesitar Node.

## Alternativas descartadas

- **El flujo estándar de OpenSpec, con cuatro documentos:** demasiado que revisar para una sola persona.
- **Todo en el repositorio:** se pierden la vista por hitos y la edición cómoda de Notion.
- **Sincronizar con un programa:** necesitaría una clave de Notion en la integración continua. Una skill con aprobación basta para este tamaño.

## Consecuencias

- Hay que mantener la relación entre dos sitios. Los identificadores y la skill `sincronizar-notion` la hacen comprobable.
- Quien no tenga acceso a Notion ve el comportamiento, pero no el estado ni las prioridades.
- La prueba comprueba que el test existe, no que sea bueno. Eso lo mira `revisar`.

## Cuándo revisarla

Al terminar el primer requisito del hito 2: será la primera vez que se recorra el flujo entero.

## Evolución

- **26 de diciembre de 2026.** OpenSpec ya funciona en el repositorio. Falta crear la base de requisitos en Notion.
- **27 de diciembre de 2026.** Creada la base «HoldBy · Requisitos», con 30 requisitos funcionales, 15 no funcionales y 33 criterios. Es la única copia de esos textos: la página de especificaciones los enseña con vistas. Diez requisitos funcionales aún no tienen criterios, y no se pueden dar por implementados hasta tenerlos. Falta recorrer el flujo entero con uno del hito 2.
- **31 de diciembre de 2026.** Aceptada. El flujo entero ya se ha recorrido varias veces, con la entrada, la administración, la marca y la portada, archivadas cada una en el pull request que terminó su código. Se revisó como estaba previsto y se mantiene sin cambios.
