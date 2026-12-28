## ADDED Requirements

### Requirement: RF-10: Solo responde la persona elegida
La app SHALL enseñar a la persona elegida solo su petición, y dejar que responda ella y nadie más, identificada con su cuenta.

#### Scenario: CA-91: la persona elegida ve todo lo que necesita
- **GIVEN** una persona elegida para responder, sin rol en el proyecto
- **WHEN** abre el enlace del correo y entra con su cuenta
- **THEN** ve el proyecto, la feature, qué está parado, las tres respuestas del contexto y la fecha límite, sin acceso al resto del proyecto

#### Scenario: CA-09: el enlace de otra persona
- **GIVEN** el enlace de la petición de Marta
- **WHEN** lo abre Nora, que no tiene rol en el proyecto, con su cuenta
- **THEN** recibe un 403, no ve nada de la petición y no puede responder; si es de otra organización, recibe un 404

#### Scenario: RF-10: el equipo la ve, pero no responde por ella
- **GIVEN** un bloqueo «Esperando» a Marta
- **WHEN** el líder del proyecto intenta responder directamente en el servidor
- **THEN** recibe un 403 y nada cambia, aunque sí puede ver el bloqueo

#### Scenario: RF-10: mientras se corrige, la persona elegida ve el último texto aprobado
- **GIVEN** un bloqueo al que Marta se opuso y que ya se ha corregido, pero que aún no se ha aprobado otra vez
- **WHEN** Marta abre su petición
- **THEN** ve el último texto aprobado y que está en revisión, nada del texto nuevo, y no puede responder

#### Scenario: CA-92: si se elige a otra persona, la anterior ya no responde
- **GIVEN** Marta, que tiene abierta su petición y ha empezado a escribir
- **WHEN** el líder elige a otra persona y después Marta envía su respuesta
- **THEN** se rechaza, se le explica que ya no tiene que responder y nada cambia

### Requirement: RF-11: Responder una decisión
La app SHALL dejar que la persona elegida responda un bloqueo «Esperando» eligiendo una opción o con texto libre, según se haya creado, o se oponga con un motivo. Al responder queda «Resuelto»; al oponerse, «Con objeción». La respuesta enviada no se puede cambiar.

#### Scenario: T7: al elegir una opción queda resuelto
- **GIVEN** un bloqueo «Esperando» que se responde eligiendo
- **WHEN** la persona elige una opción y lo confirma, con un comentario o sin él
- **THEN** queda «Resuelto», y el equipo ve la opción, el comentario, quién respondió y cuándo

#### Scenario: CA-93: al escribir la respuesta queda resuelto
- **GIVEN** un bloqueo «Esperando» de respuesta libre
- **WHEN** la persona escribe su respuesta y la confirma
- **THEN** queda «Resuelto», sin que nadie más tenga que aceptarla, y el equipo ve la respuesta, quién la dio y cuándo

#### Scenario: CA-20: ninguna opción aparece marcada
- **GIVEN** un bloqueo con tres opciones, una de ellas recomendada
- **WHEN** la persona lo abre y no ha elegido nada
- **THEN** no hay ninguna marcada, la recomendada solo lleva una etiqueta, y si intenta enviar, el error le pide elegir una

#### Scenario: CA-94: antes de enviar se confirma
- **GIVEN** una persona que ha preparado su respuesta
- **WHEN** va a enviarla
- **THEN** ve lo que va a responder y que después no se podrá cambiar, y puede volver atrás sin perder nada

#### Scenario: CA-95: una respuesta enviada no se cambia
- **GIVEN** un bloqueo «Resuelto»
- **WHEN** la persona vuelve a abrirlo, o envía otra respuesta directamente al servidor
- **THEN** ve lo que respondió, la segunda respuesta se rechaza y nada cambia

#### Scenario: RF-11: una respuesta vacía o que no corresponde se rechaza
- **GIVEN** un bloqueo «Esperando»
- **WHEN** se envía un texto vacío o solo con espacios, uno de más de 2000 caracteres o una opción que no es de ese bloqueo
- **THEN** se rechaza, el error dice qué hay que cambiar, se conserva lo escrito y sigue «Esperando»

#### Scenario: CA-96: si falta información o no está de acuerdo, se opone
- **GIVEN** un bloqueo «Esperando»
- **WHEN** la persona pulsa «No puedo decidirlo así», elige «Falta información» o «No estoy de acuerdo» y escribe el motivo
- **THEN** queda «Con objeción», deja de correr el plazo y el equipo ve la razón y el motivo

#### Scenario: T8: sin motivo no hay objeción
- **GIVEN** un bloqueo «Esperando»
- **WHEN** la persona se opone sin elegir la razón, o con el motivo vacío o solo con espacios
- **THEN** se rechaza y sigue «Esperando»

#### Scenario: CA-97: quien lo creó se entera
- **GIVEN** un bloqueo «Esperando»
- **WHEN** la persona responde o se opone
- **THEN** quien lo creó recibe un solo correo cuyo asunto dice si ha quedado resuelto o con objeción, con un enlace que lleva al bloqueo y sin el texto de la respuesta; si ya no está en el proyecto, lo reciben el líder y su suplente

#### Scenario: RF-11: responder a la vez que se cancela
- **GIVEN** un bloqueo «Esperando» que la persona tiene abierto
- **WHEN** el líder lo cancela y después ella envía su respuesta
- **THEN** recibe un 409 que explica que se ha cancelado, y el bloqueo sigue «Cancelado»

#### Scenario: RF-39: no se cambia si ya se ha respondido
- **GIVEN** un bloqueo «Esperando» que el líder tiene abierto
- **WHEN** la persona elegida responde y después el líder envía el cambio
- **THEN** recibe un 409, ve la respuesta y nada cambia

#### Scenario: RF-11: enviarla dos veces cuenta como una
- **GIVEN** una respuesta confirmada
- **WHEN** se pulsa «Enviar» dos veces seguidas
- **THEN** se guarda una sola y sale un solo correo

#### Scenario: RF-11: solo se responde lo que está esperando
- **GIVEN** un bloqueo en cualquier otro estado
- **WHEN** se intenta responder u oponerse
- **THEN** se rechaza y nada cambia

#### Scenario: CA-156: no se responde a un texto que ha cambiado
- **GIVEN** una persona con la petición abierta en dos pestañas, que en una se opone; el bloqueo se corrige y se aprueba otra vez para ella
- **WHEN** responde, se opone o dice que no le corresponde desde la otra pestaña, que aún tiene el texto anterior
- **THEN** recibe un 409, ve el texto nuevo, conserva lo que había escrito y el bloqueo sigue «Esperando»

### Requirement: RF-25: No me corresponde
La app SHALL dejar que la persona elegida diga que un bloqueo «Esperando» no le corresponde. Vuelve a «Por aprobar» para que el líder elija a otra. Explicar a quién le corresponde es opcional.

#### Scenario: CA-19: si no le corresponde vuelve a por aprobar
- **GIVEN** un bloqueo «Esperando» a Marta
- **WHEN** Marta dice que no le corresponde, con una explicación o sin ella
- **THEN** queda «Por aprobar», sin persona ni plazo; el líder y su suplente reciben un correo, el equipo ve la explicación si la hay, y Marta ya no puede abrir la petición ni responder; solo sigue viendo el bloqueo si tiene un rol en el proyecto

#### Scenario: CA-98: al elegir a otra no se escribe todo de nuevo
- **GIVEN** un bloqueo que ha vuelto a «Por aprobar» porque a Marta no le correspondía
- **WHEN** el líder abre el formulario de aprobar
- **THEN** el resumen y el área ya están puestos, la persona y la fecha están vacías, y junto a Marta se ve que dijo que no le corresponde

#### Scenario: T19: no se rechaza el encargo en los demás estados
- **GIVEN** un bloqueo que ya no está «Esperando»
- **WHEN** se intenta decir que no le corresponde
- **THEN** se rechaza y nada cambia

### Requirement: RF-40: La persona elegida deja el área
La app SHALL mantener lo que una persona tiene pendiente cuando deja el área por la que se la eligió o se desactiva su cuenta, y avisar al líder y a su suplente para que decidan si eligen a otra.

#### Scenario: CA-99: el bloqueo sigue y se avisa al líder
- **GIVEN** un bloqueo «Esperando» a Marta, de «Legal»
- **WHEN** el administrador quita a Marta de «Legal»
- **THEN** sigue «Esperando» a Marta con la misma fecha y consta como de «Legal»; ella puede responder, y el líder y su suplente reciben un correo que lo explica

#### Scenario: RF-40: sin nada pendiente por esa área no se avisa
- **GIVEN** una persona con dos áreas y un bloqueo pendiente por una de ellas
- **WHEN** el administrador la quita de la otra
- **THEN** no sale ningún correo y el bloqueo no cambia

#### Scenario: CA-147: se puede cambiar solo la fecha
- **GIVEN** un bloqueo «Esperando» a Marta, que ya no está en «Legal»
- **WHEN** el líder cambia la fecha y no la persona
- **THEN** se guarda y sigue esperando a Marta; solo si elige a otra persona tiene que ser del área

#### Scenario: CA-145: si se desactiva su cuenta, el líder tiene que elegir a otra
- **GIVEN** un bloqueo «Esperando» a Marta
- **WHEN** el administrador desactiva la cuenta de Marta
- **THEN** sigue «Esperando» con la misma fecha, el líder y su suplente reciben un correo que les pide elegir a otra persona, el bloqueo lo señala y a Marta no le llega ningún correo más

#### Scenario: RF-40: no se da una fecha nueva a una cuenta desactivada
- **GIVEN** un bloqueo «Esperando» a Marta, que tiene la cuenta desactivada
- **WHEN** el líder cambia la fecha sin elegir a otra persona
- **THEN** se rechaza, se le explica que antes elija a otra, nada cambia y no sale ningún correo

## MODIFIED Requirements

### Requirement: RF-08: Corregir un bloqueo
La app SHALL dejar que quien creó un bloqueo, el líder o su suplente lo corrijan mientras está «Por aprobar», «Devuelto» o «Con objeción». Al corregirlo queda «Por aprobar» y consta qué ha cambiado.

#### Scenario: CA-78: se corrige mientras está por aprobar
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** quien lo creó, el líder o su suplente cambia un texto
- **THEN** sigue «Por aprobar» con el texto nuevo, y el equipo ve quién lo cambió, cuándo y qué ponía antes

#### Scenario: CA-11: al corregir uno devuelto vuelve a por aprobar
- **GIVEN** un bloqueo «Devuelto»
- **WHEN** quien lo creó lo corrige y lo reenvía
- **THEN** queda «Por aprobar», y el líder ve el texto nuevo y qué ha cambiado

#### Scenario: RF-08: otro miembro no puede corregirlo
- **GIVEN** un bloqueo «Por aprobar» creado por otra persona
- **WHEN** un miembro que no es líder ni suplente intenta cambiarlo directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-79: no se corrige sobre un texto que ya no es el último
- **GIVEN** un bloqueo «Por aprobar» abierto por dos personas
- **WHEN** una lo cambia o deja de estar por aprobar, y después la otra envía su corrección
- **THEN** la segunda recibe un 409 que explica qué ha pasado, conserva lo que había escrito y el bloqueo no cambia

#### Scenario: T6: no se corrige en los demás estados
- **GIVEN** un bloqueo «Esperando», «Resuelto», «Descartado» o «Cancelado»
- **WHEN** se intenta corregir
- **THEN** se rechaza y nada cambia

#### Scenario: CA-100: tras una objeción se corrige y se aprueba otra vez
- **GIVEN** un bloqueo «Con objeción»
- **WHEN** quien lo creó, el líder o su suplente lo corrige y lo reenvía
- **THEN** queda «Por aprobar», el líder y su suplente reciben un correo, y al aprobarlo encuentran puestos el resumen, el área y la persona, pero no la fecha

#### Scenario: CA-146: quien ya no está en el proyecto no corrige lo que creó
- **GIVEN** una persona que creó un bloqueo «Por aprobar» y después salió del proyecto
- **WHEN** intenta corregirlo directamente en el servidor
- **THEN** recibe un 403 y nada cambia; lo pueden corregir el líder y su suplente
