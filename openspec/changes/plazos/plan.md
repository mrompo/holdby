# Plazos

**Requisitos:** RF-08, RF-11, RF-14, RF-15, RF-17, RF-18, RF-25, RF-26, RF-27, RF-40, RF-42 y RF-43; CA-04, CA-05, CA-16, CA-17, CA-25 a CA-27, CA-114 a CA-126, CA-146, CA-148, CA-152, CA-153, CA-157, CA-159, CA-162, CA-175 y CA-176. RF-42, RF-43 y los criterios desde el CA-114 son nuevos: se crean en Notion al aprobar esta especificación. RF-27 se adelanta desde las mejoras. Va después de `panel`, y amplía RF-08, RF-11, RF-17, RF-18, RF-25 y RF-40.

## Decisiones

- **La fecha límite manda al responder, no el estado.** Si la tarea que marca lo vencido se retrasa, una respuesta tardía no se cuela como si hubiera llegado a tiempo.
- **Cada acción aplica antes el vencimiento,** con la misma regla que la tarea, en lugar de esperar a que pase: con la tarea parada, cambiar la fecha borraría que se llegó tarde. El vencimiento se aplica y se guarda con el bloqueo tomado, para que nadie lo cambie entre eso y la acción. No es parte de la acción: si esta se rechaza o falla, se conserva, y RNF-10 sigue valiendo para lo que la acción iba a guardar. Vencer no sube ningún contador, así que corregir algo recién vencido no choca con la versión leída.
- **Una tarea cada minuto marca lo que ha vencido y envía los recordatorios.** Repetirla no cambia nada: cada aviso lleva su clave única (ADR 0004). El recordatorio no tiene evento propio: su clave usa el que fijó la persona y la fecha, y que es un recordatorio, así que no se confunde con la petición.
- **El recordatorio al líder cuenta desde que el bloqueo quedó «Por aprobar»,** sea al crearlo, al reenviarlo o al volver de la persona elegida. Corregirlo mientras sigue así no reinicia la cuenta, o bastaría retocarlo para que nunca saliera. Cambiar de líder tampoco: lo recibe quien lidere cuando toque, y si ya había salido, el nuevo lo ve en su inicio.
- **Se envía una vez por cada vez que queda por aprobar, no una por persona:** al encolar los dos correos se apunta que ese recordatorio ya salió, y quien lidere o supla después no recibe otro. Su clave usa el evento que lo dejó por aprobar, y antes de enviarlo se comprueba que sigue así y que la cuenta no está desactivada.
- **Una cuenta desactivada se señala también en lo vencido y en lo que respondió tarde y está por revisar,** porque sigue pendiente de alguien que ya no puede entrar. La respuesta vale lo mismo y se puede aceptar o rechazar. Se comprueba con la fila tomada al vencer y al responder tarde, como al asignar, y el aviso del vencimiento lo dice en lugar de mandar otro.
- **Al dejar el área se avisa de lo «Sin resolver», y no de lo «Por revisar»:** la respuesta ya está dada y su cuenta sigue activa, así que el líder no tiene que elegir a nadie.
- **Tras corregir uno vencido, la persona elegida deja de ver la petición,** al revés que tras su objeción: ya recibió un correo que le dice que no tiene que responder.
- **Dar otra fecha toma la fila del bloqueo y la de la persona,** como al aprobar. Las pruebas de los casos simultáneos usan dos conexiones a la base de datos.
- **El reloj se recibe de fuera en `Domain`,** en lugar de leerlo dentro, para probar cualquier día y cualquier hora sin esperar.
- **Se guarda la fecha, no un número de días.** Los días laborables solo se calculan para comprobar el límite, para el recordatorio y para contar los que lleva fuera de plazo.
- **Una sola zona horaria, la de Madrid,** en lugar de una por organización: el MVP no lo necesita, y añadirla después no cambia estas reglas.
- **Dar otra fecha no pide aprobar de nuevo,** porque el texto es el que ya se aprobó. Si cambia el texto, sí. La persona puede ser de otra área, y el tablero enseña el área nueva.
- **Lo vencido tiene su propia columna, la primera,** en lugar de quedarse en la de su estado. CA-120 y CA-152 piden que se vea antes que lo que espera, también lo que está «En revisión»: repartido en dos columnas, no se cumpliría en el móvil. Solo aparece si hay algo vencido, para no dejar un hueco rojo cuando todo va bien.
- **La respuesta tardía se guarda como propuesta,** aparte de la respuesta del bloqueo, para que nada la dé por buena antes de aceptarla. Aceptar o rechazar señala una respuesta concreta, no el bloqueo: entre dos respuestas el texto no cambia, así que ningún contador lo detectaría.

## Documentación

- **ADR:** el 0012 anota cómo se llega a «Sin resolver» y a «Por revisar». Se comprueba que el 0004 sigue siendo cierto.
- **README y portada:** se apunta cómo se cuentan los plazos y qué ocurre al vencer.
- **CHANGELOG:** se apuntan los vencimientos, los recordatorios, «Fuera de plazo» y las respuestas tardías.

## Fuera de este cambio

- Pasar al suplente de quien responde, y proponer otra fecha para la feature: segunda parte.
- Festivos y una zona horaria por organización: no están previstos.
- Parar los plazos al cerrar una feature: segunda parte.

## Límites conocidos

- **Un festivo puede ser la fecha límite o el día del recordatorio.** Los calendarios de festivos son el primer ajuste para después del MVP.
- **En «Devuelto» y «Con objeción» no se cuentan los días que llevan en ese estado ni se recuerda nada.** Los días «Fuera de plazo» sí siguen contando (RF-26). Para después del MVP.
- **Un correo que no sale solo se ve abriendo el bloqueo,** sin aviso en el inicio del líder. Para después del MVP.
- **Un bloqueo «Por revisar» puede quedarse sin quien lo revise:** si el líder sin suplente fue quien respondió, y quien lo creó sale del proyecto después. El líder solo puede cancelarlo hasta que el administrador ponga suplente.

## Fase 1: los plazos vencen

- [ ] Escribir las pruebas de RF-14, RF-15 y RF-26, y verlas fallar
- [ ] Crear en `Domain` el cálculo de los días laborables y vencer, con el reloj recibido
- [ ] Guardar cuándo abre la petición la persona elegida
- [ ] Marcar lo vencido cada minuto, con sus correos y sin repetirlos
- [ ] Aplicar el vencimiento antes de cada acción
- [ ] Ordenar el panel y decir en la petición hasta cuándo se puede responder
- [ ] Enseñar «Sin resolver» y «Fuera de plazo» en el panel, y en el tablero en la primera columna
- [ ] Rechazar en todos los formularios las fechas que no valen
- [ ] Pasar formato, análisis y pruebas, con el 100 % de cobertura en `app/Domain`

## Fase 2: qué se hace con lo vencido

- [ ] Escribir las pruebas de RF-08, RF-25, RF-27, RF-42 y RF-43, y verlas fallar
- [ ] Dar otra fecha, corregir y decir «no me corresponde» en lo vencido
- [ ] Responder tarde, y aceptar o rechazar esa respuesta
- [ ] Enviar el recordatorio, y avisar al elegir una fecha que no lo tendrá
- [ ] Enviar al líder y a su suplente el recordatorio de lo que sigue por aprobar
- [ ] Avisar y señalar lo vencido y lo que está por revisar de una cuenta desactivada, también cuando la persona deja el área, con las pruebas de RF-40
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
