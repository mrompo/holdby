# Responder

**Requisitos:** RF-06, RF-08, RF-10, RF-11, RF-17, RF-20, RF-25, RF-34, RF-40, RF-41 y RNF-08; CA-09, CA-19, CA-20, CA-42 a CA-44, CA-70, CA-71, CA-91 a CA-100, CA-103, CA-106, CA-112, CA-113, CA-145 a CA-147, CA-156, CA-175 y CA-177. RF-40, RF-41 y los criterios desde el CA-91 son nuevos: se crean en Notion al aprobar esta especificación. Va después de `tablero-de-la-organizacion`. Amplía RF-06, RF-08, RF-17, RF-34 y RNF-08, así que se archiva después de los cambios que los crean.

De RF-25 falta decirlo en un bloqueo «Sin resolver»: va con los plazos.

## Decisiones

- **La petición tiene su propia página,** separada de la del bloqueo que ve el equipo, en lugar de una sola que esconda partes. Así no se enseña por error algo del proyecto. Sustituye, en la misma dirección, el aviso provisional de `aprobar-bloqueos`.
- **Quién puede responder se comprueba en el servidor al enviar,** no solo al abrir la página: mientras escribe, el líder puede haber elegido a otra persona.
- **Responder, oponerse y «no me corresponde» llevan el contador del texto que se leyó,** y se comprueba en la misma transacción, como al corregir y al aprobar.
- **La petición enseña el último texto aprobado,** del que se guarda una copia al aprobar, en lugar del texto actual del bloqueo: la persona elegida no ve una corrección que ningún líder ha revisado.
- **La respuesta se guarda aparte y una sola vez por aprobación.** Lo asegura la base de datos, no solo el botón.
- **Falta de información y desacuerdo son la misma acción con dos razones,** en lugar de una conversación aparte: las dos detienen la decisión.
- **«No estoy de acuerdo» se resuelve corrigiendo el texto. «Falta información», también con una nota,** porque la información se puede haber dado fuera de HoldBy y forzar un cambio vacío ensuciaría el historial. Es una transición nueva, de «Con objeción» a «Esperando».
- **La nota la ve quien ve el historial,** el equipo del proyecto. No va en la petición, en el correo ni en el tablero.
- **El tablero enseña de cada respuesta solo el estado:** «En revisión» tras una objeción o un «no me corresponde», y «Resuelto» siete días, nunca lo que se respondió.
- **«En revisión» y «Resuelto» tienen su columna,** después de «Esperando», y se ven aunque estén vacías, salvo que no haya nada que enseñar en ninguna: así el tablero no cambia de forma cada día.
- **«Por responder» va en la página de inicio,** en lugar de en otra página: es lo único que tiene que hacer quien no está en ningún proyecto.
- **El correo no lleva el texto de la respuesta,** igual que el de aprobar no lleva el contexto.
- **Al dejar un área se avisa, pero no se cambia nada.** Quitarla es una acción del administrador, que no sabe qué hay en marcha en cada proyecto.

## Documentación

- **ADR:** el 0012 anota la transición nueva. Se comprueba que el 0004 sigue siendo cierto.
- **README y portada:** se apunta que ya se puede responder y qué enseña el tablero de cada respuesta.
- **CHANGELOG:** se apuntan responder, oponerse, «no me corresponde», «Por responder» y el aviso al dejar un área.

## Fuera de este cambio

- Responder fuera de plazo y vencer: va con los plazos.
- Cambiar una respuesta o preguntar sin detener la decisión: no está previsto.
- Entregas y plan B: segunda parte.

## Fase 1: se responde

- [ ] Escribir las pruebas de RF-10 y RF-11, y verlas fallar
- [ ] Crear en `Domain` responder y oponerse, con lo que exige cada una
- [ ] Guardar al aprobar la copia del texto que ve la persona elegida
- [ ] Sustituir el aviso provisional por la página de la petición, con sus opciones o su texto y la confirmación
- [ ] Rechazar la respuesta de quien ya no es la persona elegida, la repetida y la que llega tras cancelar
- [ ] Enviar el correo a quien creó el bloqueo
- [ ] Enseñar la respuesta en el detalle del bloqueo
- [ ] Añadir «Por responder» a la página de inicio
- [ ] Enseñar en el tablero los resueltos, siete días, en su columna
- [ ] Pasar formato, análisis y pruebas, con el 100 % de cobertura en `app/Domain`

## Fase 2: lo que vuelve al líder

- [ ] Escribir las pruebas de RF-08, RF-25 y RF-40, y verlas fallar
- [ ] Añadir «no me corresponde», y corregir tras una objeción
- [ ] Enseñar en el tablero «En revisión», en su columna y con el último texto aprobado
- [ ] Probar con un navegador a 360 px el tablero y la petición
- [ ] Rellenar el formulario de aprobar con lo que ya se había elegido
- [ ] Dejar aprobar otra vez el mismo texto cuando falta información, con su nota en el historial
- [ ] Avisar al líder y a su suplente cuando la persona deja el área o se desactiva su cuenta
- [ ] Señalar en el bloqueo que hay que elegir a otra persona
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
