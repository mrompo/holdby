# Tablero de la organización

**Requisitos:** RF-03, RF-17 y RNF-08; CA-10, CA-21, CA-101, CA-102, CA-104, CA-105, CA-149 y CA-175. Los criterios desde el CA-101 son nuevos: se crean en Notion al aprobar esta especificación. Va después de `aprobar-bloqueos`. Amplía RF-03, así que se archiva después del cambio que lo crea.

Completa CA-02: al aprobar, el bloqueo aparece en el tablero.

## Decisiones

- **El tablero lee una copia de lo aprobado,** que se guarda al aprobar: el resumen, qué pasa si no llega, qué feature y qué área. Se enseña esa copia hasta la siguiente aprobación. La fecha límite, el estado y los días se leen del bloqueo, porque pueden cambiar sin aprobar de nuevo. Así una corrección sin aprobar no puede publicarse por error, tampoco eligiendo otra feature, y no hay nombres que ocultar porque no están.
- **Si el líder cambia el área de un bloqueo que espera (RF-39), cambia también la de la copia:** es una decisión suya, y el tablero tiene que decir quién puede desbloquearlo hoy.
- **De la feature y del área se guarda cuál es, no su nombre:** se ve el actual, como el del proyecto, y solo lo cambia quien puede publicar o administrar.
- **El tablero se ve solo con cuenta,** en lugar de poder abrirse además con un enlace. Lo ha decidido el owner: lo que está pendiente se ve después de entrar. Quien es de otra área necesita que le creen su cuenta.
- **Quien administra HoldBy no lo ve:** no pertenece a ninguna organización (ADR 0015).
- **Sigue enseñando áreas, nunca personas,** aunque ya no sea público: lo ve toda la organización, y no sirve para señalar a nadie. El equipo ve los nombres en su panel.
- **El tablero va en columnas por estado,** en lugar de en una lista por fecha: se ve de un vistazo dónde está cada trabajo, y es lo que enseña la portada. Las columnas las pone cada cambio que trae su estado: aquí, «Esperando»; con las respuestas, «En revisión» y «Resuelto»; con los plazos, «Fuera de plazo».
- **Su orden es el de urgencia,** porque en el móvil se apilan y se leen de arriba abajo. Dentro de cada una, la fecha límite más cercana va primero; en «Fuera de plazo», el que lleva más días (CA-176).
- **Cada tarjeta lleva la fecha límite y qué pasa si no llega,** aunque la columna ya diga el estado (lo que está «En revisión» no lleva fecha, CA-103): en la lista, la fecha estaba en el título del grupo.
- **El tablero de la organización tiene su propia pieza en el Sistema de HoldBy.** `hb-board` enseña nombres y se desplaza hacia los lados: vale para el panel, no para este.
- **Sin nada que enseñar, un mensaje sustituye a las columnas,** en lugar de dejarlas todas vacías. Con algo en alguna, las demás se ven aunque no tengan nada (CA-175).
- **El tablero no se actualiza solo.** Se ve lo nuevo al volver a cargarlo.

## Documentación

- **ADR:** sin cambios. El 0014 ya anota que el tablero no es público.
- **README y portada:** se apunta que ya hay tablero y que se ve después de entrar.
- **CHANGELOG:** se apunta el tablero.

## Fuera de este cambio

- Lo que enseña el tablero cuando se responde: cambio `responder-bloqueos`.
- «Sin resolver» y «Fuera de plazo»: cambio `plazos`.
- El plan B y el histórico de features cerradas: segunda parte.
- El resumen para copiar: va con los retrasos.
- Avisar en Teams: backlog.

## Fase única: el tablero

- [ ] Escribir las pruebas de RF-03, RF-17 y RNF-08, y verlas fallar
- [ ] Guardar al aprobar lo que se publica, con su feature y su área, y enseñarlo antes al líder
- [ ] Dejar que solo el líder o su suplente cambien el nombre de una feature del tablero
- [ ] Crear en el Sistema de HoldBy las columnas y la tarjeta del tablero, y copiarlas
- [ ] Crear el tablero en columnas, con sus filtros, solo para las personas de la organización
- [ ] Probar con un navegador a 360 px, y revisar con teclado, vacío y con error
- [ ] Corregir en `.coderabbit.yaml` la regla de las «vistas públicas»: el tablero ya no lo es, y sigue sin enseñar nombres ni correos
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
