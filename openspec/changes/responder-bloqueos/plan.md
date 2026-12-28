# Responder

**Requisitos:** RF-08, RF-10, RF-11, RF-25 y RF-40; CA-09, CA-19, CA-20, CA-91 a CA-100 y CA-145 a CA-147 y CA-156. RF-40 y los criterios desde el CA-91 son nuevos: se crean en Notion al aprobar esta especificación. Va después de `aprobar-bloqueos` y no se archiva antes que `crear-bloqueos`, porque amplía su RF-08.

De RF-25 falta decirlo en un bloqueo «Sin resolver»: va con los plazos.

## Decisiones

- **La petición tiene su propia página,** separada de la del bloqueo que ve el equipo, en lugar de una sola que esconda partes. Así no se enseña por error algo del proyecto.
- **Quién puede responder se comprueba en el servidor al enviar,** no solo al abrir la página: mientras escribe, el líder puede haber elegido a otra persona.
- **Responder, oponerse y «no me corresponde» llevan el contador del texto que se leyó,** y se comprueba en la misma transacción, como al corregir y al aprobar.
- **La petición enseña el último texto aprobado,** del que se guarda una copia al aprobar, en lugar del texto actual del bloqueo: la persona elegida no ve una corrección que ningún líder ha revisado.
- **La respuesta se guarda aparte y una sola vez por aprobación.** Lo asegura la base de datos, no solo el botón.
- **Falta de información y desacuerdo son la misma acción con dos razones,** en lugar de una conversación aparte: las dos detienen la decisión hasta que se corrige.
- **El correo no lleva el texto de la respuesta,** igual que el de aprobar no lleva el contexto.
- **Al dejar un área se avisa, pero no se cambia nada.** Quitarla es una acción del administrador, que no sabe qué hay en marcha en cada proyecto.

## Documentación

- **ADR:** sin decisiones nuevas. Se comprueba que el 0004 y el 0012 siguen siendo ciertos.
- **README y portada:** se apunta que ya se puede responder.
- **CHANGELOG:** se apuntan responder, oponerse, «no me corresponde» y el aviso al dejar un área.

## Fuera de este cambio

- Responder fuera de plazo y vencer: va con los plazos.
- La lista de lo que cada persona tiene por responder: va con el tablero y el panel.
- Cambiar una respuesta o preguntar sin detener la decisión: no está previsto.
- Entregas y plan B: segunda parte.

## Fase 1: se responde

- [ ] Escribir las pruebas de RF-10 y RF-11, y verlas fallar
- [ ] Crear en `Domain` responder y oponerse, con lo que exige cada una
- [ ] Guardar al aprobar la copia del texto que ve la persona elegida
- [ ] Crear la página de la petición, con sus opciones o su texto y la confirmación
- [ ] Rechazar la respuesta de quien ya no es la persona elegida, la repetida y la que llega tras cancelar
- [ ] Enviar el correo a quien creó el bloqueo
- [ ] Enseñar la respuesta en el detalle del bloqueo
- [ ] Pasar formato, análisis y pruebas, con el 100 % de cobertura en `app/Domain`

## Fase 2: lo que vuelve al líder

- [ ] Escribir las pruebas de RF-08, RF-25 y RF-40, y verlas fallar
- [ ] Añadir «no me corresponde», y corregir tras una objeción
- [ ] Rellenar el formulario de aprobar con lo que ya se había elegido
- [ ] Avisar al líder y a su suplente cuando la persona deja el área o se desactiva su cuenta
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
