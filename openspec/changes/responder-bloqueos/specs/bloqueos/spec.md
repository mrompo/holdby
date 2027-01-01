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

#### Scenario: RF-10: quien ya no tiene que responder no ve el contexto
- **GIVEN** Marta, a quien el líder ha cambiado por otra persona, o cuyo bloqueo se ha cancelado, sin rol en el proyecto
- **WHEN** abre el enlace de su petición
- **THEN** se le explica que ya no tiene que responder y no ve el contexto ni puede responder

#### Scenario: RF-10: si se descarta tras su objeción, deja de ver el contexto
- **GIVEN** un bloqueo al que Marta, sin rol en el proyecto, se opuso, y que después se corrigió y se descartó
- **WHEN** Marta abre el enlace de su petición
- **THEN** se le explica que ya no tiene que responder, y no ve el contexto, el texto corregido ni el motivo del descarte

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

#### Scenario: RF-40: desactivarla a la vez que se aprueba no deja el aviso sin salir
- **GIVEN** un bloqueo que el líder aprueba para Marta
- **WHEN** el administrador desactiva su cuenta a la vez
- **THEN** o se rechaza la aprobación, o queda «Esperando» y el líder y su suplente reciben el aviso

#### Scenario: RF-40: quitarla del área a la vez que se aprueba no deja el aviso sin salir
- **GIVEN** un bloqueo que el líder aprueba para Marta, de «Legal»
- **WHEN** el administrador la quita de «Legal» a la vez
- **THEN** o se rechaza la aprobación, o queda «Esperando» y el líder y su suplente reciben el aviso

## MODIFIED Requirements

### Requirement: RF-06: Aprobar un bloqueo
La app SHALL dejar que el líder o su suplente aprueben un bloqueo «Por aprobar» eligiendo un área, una persona de esa área, un resumen para toda la organización y una fecha límite. Al aprobarlo queda «Esperando», empieza el plazo y sale un correo a la persona elegida. Uno «Con objeción» por «Falta información» se puede aprobar otra vez sin cambiar su texto, con una nota que diga qué se aclaró.

#### Scenario: CA-02: aprobar un bloqueo completo
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder o su suplente lo aprueba con área, persona, resumen y fecha
- **THEN** queda «Esperando» a esa persona hasta esa fecha, y sale un solo correo, dirigido a ella

#### Scenario: CA-01: sin persona elegida no se aprueba
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** se intenta aprobar sin área, sin persona, sin resumen o sin fecha
- **THEN** se rechaza, el error aparece junto a cada campo que falta, se conserva lo escrito y no sale ningún correo

#### Scenario: CA-80: lo sugerido aparece relleno y se puede cambiar
- **GIVEN** un bloqueo con un área y una fecha sugeridas
- **WHEN** el líder abre el formulario de aprobar
- **THEN** las ve ya puestas, marcadas como sugerencia, y puede cambiarlas; una fecha sugerida que ya ha pasado no se rellena

#### Scenario: RF-06: el resumen empieza con lo que está parado
- **GIVEN** un bloqueo que nunca se ha aprobado
- **WHEN** el líder abre el formulario de aprobar
- **THEN** el resumen ya tiene lo que se escribió en qué está parado, y puede cambiarlo

#### Scenario: CA-81: no se elige a quien no ha activado su cuenta
- **GIVEN** un área con una persona activada y otra sin activar
- **WHEN** el líder elige a quién preguntar
- **THEN** ve a las dos, pero la segunda sale como «Sin activar», no se puede elegir y se lee que, para elegirla, pida a quien administra la organización que le dé un enlace, sin nombrar a nadie

#### Scenario: RF-06: la persona tiene que ser del área elegida
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** se envía directamente al servidor una persona que no es de esa área, que no ha activado su cuenta o que es de otra organización
- **THEN** se rechaza, sigue «Por aprobar» y no sale ningún correo

#### Scenario: RF-06: la fecha límite es posterior a hoy
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** se intenta aprobar con la fecha de hoy o una anterior
- **THEN** se rechaza, el error aparece junto a la fecha y sigue «Por aprobar»

#### Scenario: RNF-04: un resumen demasiado largo se rechaza
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** se intenta aprobar con un resumen de más de 200 caracteres o de varias líneas
- **THEN** se rechaza, el error aparece junto al resumen, se conserva lo escrito y sigue «Por aprobar»

#### Scenario: RF-06: dos personas del área que se llaman igual se distinguen por su correo
- **GIVEN** un área con dos personas que se llaman igual y una tercera con otro nombre
- **WHEN** el líder elige a quién preguntar
- **THEN** ve el correo de las dos primeras y no el de la tercera; quien no puede aprobar no ve ninguno

#### Scenario: RF-06: repetir el mismo envío cuenta como uno
- **GIVEN** un bloqueo que el líder acaba de aprobar
- **WHEN** su envío llega otra vez con los mismos datos, por un doble clic o porque se cortó la red
- **THEN** se da por bueno: no se rechaza, no se apunta otro evento y no sale otro correo

#### Scenario: RF-06: lo que ya no está por aprobar sigue a la vista
- **GIVEN** un proyecto con bloqueos «Por aprobar», «Devuelto», «Esperando» y «Descartado»
- **WHEN** alguien de su equipo abre la página del proyecto
- **THEN** ve primero los que están por aprobar y debajo los demás, cada uno con su estado escrito y un enlace a su detalle: los devueltos, los que esperan, con a quién y hasta cuándo, del plazo más cercano al más lejano, y al final los descartados

#### Scenario: T2: lo que crea el líder con todos los datos no necesita aprobación
- **GIVEN** el líder o su suplente, que crea un bloqueo
- **WHEN** lo envía con área, persona, resumen y fecha
- **THEN** queda «Esperando» y sale el correo a la persona elegida; si no pide aprobarlo ya, queda «Por aprobar»

#### Scenario: T2: aprobar al crear se pide a propósito
- **GIVEN** el líder, que llega al último paso de un bloqueo nuevo con un área y una fecha sugeridas
- **WHEN** mira lo que va a enviar
- **THEN** ve «Aprobarlo ya» sin marcar; al marcarlo salen el área, la persona, el resumen y la fecha, con lo sugerido ya puesto; un miembro no ve esa casilla

#### Scenario: T2: lo que se crea ya aprobado deja dos apuntes
- **GIVEN** el líder, que crea un bloqueo y pide aprobarlo ya
- **WHEN** se guarda
- **THEN** el historial dice que lo creó y que lo aprobó, y no puede quedar guardado solo uno de los dos

#### Scenario: T2: no se crea si la feature ha cambiado de nombre
- **GIVEN** el líder, que tiene en la pantalla un bloqueo nuevo y ha pedido aprobarlo ya
- **WHEN** alguien cambia el nombre de la feature y después el líder lo envía sin haberlo visto
- **THEN** recibe un 409, ve el nombre nuevo, conserva todo lo escrito y no se crea nada

#### Scenario: T2: el nombre nuevo de la feature se enseña antes que los errores
- **GIVEN** el líder, que ha pedido aprobar ya un bloqueo nuevo con algún dato sin rellenar o que no vale
- **WHEN** alguien cambia el nombre de la feature y después el líder lo envía sin haberlo visto
- **THEN** recibe un 409, ve primero el nombre nuevo y conserva todo lo escrito, aunque no valga; los errores salen en el envío siguiente, si siguen ahí; quien ya no puede aprobar recibe un 403 y no ve nada

#### Scenario: T2: volver a un paso anterior no da por leído el nombre nuevo
- **GIVEN** el líder, que ha llegado al último paso de un bloqueo nuevo y ha pedido aprobarlo ya
- **WHEN** alguien cambia el nombre de la feature, y el líder vuelve a un paso anterior, llega otra vez al último y lo envía
- **THEN** recibe un 409, aunque el nombre nuevo ya estuviera en la página o por el camino haya elegido otra feature y vuelto a la primera; después de ver el cambio, lo puede enviar

#### Scenario: T2: un miembro no aprueba al crear
- **GIVEN** un miembro que no es líder ni suplente
- **WHEN** envía directamente al servidor un bloqueo nuevo con área, persona, resumen y fecha
- **THEN** recibe un 403, no se crea el bloqueo, no sale ningún correo y nada llega al tablero

#### Scenario: T2: al crear se comprueba lo mismo que al aprobar
- **GIVEN** el líder o su suplente, que crea un bloqueo
- **WHEN** pide aprobarlo ya y le falta alguno de esos datos, o lo envía con una persona sin activar, de otra área o de otra organización, o con la fecha de hoy o una anterior
- **THEN** se rechaza, el error aparece junto a su campo, no se crea y no sale ningún correo

#### Scenario: CA-03: un miembro no puede aprobar
- **GIVEN** un miembro que no es líder ni suplente, y una persona de otra organización
- **WHEN** cada uno intenta aprobar directamente en el servidor
- **THEN** el primero recibe un 403, la segunda un 404 y nada cambia

#### Scenario: CA-22: dos aprobaciones a la vez
- **GIVEN** un bloqueo «Por aprobar» abierto por el líder y su suplente
- **WHEN** los dos lo aprueban al mismo tiempo
- **THEN** solo vale una aprobación y sale un solo correo; la otra persona recibe un 409 y ve que ya está aprobado

#### Scenario: CA-82: no se aprueba un texto que ha cambiado
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo
- **WHEN** quien lo creó lo corrige y después el líder lo aprueba sin haber visto el cambio
- **THEN** recibe un 409, ve qué ha cambiado, conserva lo que había elegido y el bloqueo sigue «Por aprobar»

#### Scenario: CA-82: lo que vino relleno y nadie ha tocado se pone al día
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo, con el área, el resumen y la fecha como vinieron rellenos y sin persona elegida
- **WHEN** alguien corrige qué está parado, el área y la fecha sugeridas, y el líder ve lo que ha cambiado
- **THEN** los tres toman lo nuevo con las mismas reglas que al abrir el formulario: si ya no hay sugerencia, o la fecha sugerida ya ha pasado, el campo queda vacío; y lee que lo que no había tocado se ha puesto al día, algo que no se dice si ningún campo ha cambiado

#### Scenario: CA-82: lo que el líder ha cambiado no se pisa
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo, con algunos campos cambiados por él, aunque sea para vaciarlos, y otros como vinieron rellenos
- **WHEN** alguien corrige lo sugerido y el líder ve lo que ha cambiado
- **THEN** cada campo va por su cuenta: conserva los que había cambiado, también si lo corrigen más veces, y los demás toman lo nuevo

#### Scenario: CA-82: con una persona elegida, su área no cambia
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo, con el área como vino rellena y una persona de esa área ya elegida
- **WHEN** alguien corrige el área sugerida y el líder ve lo que ha cambiado
- **THEN** se quedan la persona y su área, y junto al área ve la sugerencia nueva

#### Scenario: CA-82: el cambio se enseña antes que los errores
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo, con algún campo sin rellenar o que no vale
- **WHEN** alguien corrige el bloqueo, o cambia el nombre de su feature, y después el líder lo aprueba sin haberlo visto
- **THEN** recibe un 409, ve primero qué ha cambiado y conserva lo que había escrito, aunque no valga; los errores salen en el envío siguiente, si siguen ahí; quien ya no puede aprobar recibe un 403 y no ve nada

#### Scenario: RF-06: no se aprueba si la feature ha cambiado de nombre
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo
- **WHEN** alguien cambia el nombre de su feature y después el líder lo aprueba sin haberlo visto
- **THEN** recibe un 409, ve el nombre nuevo, conserva lo que había elegido y el bloqueo sigue «Por aprobar»

#### Scenario: RF-06: no se aprueba a quien se está desactivando o quitando del área
- **GIVEN** un bloqueo que el líder tiene abierto para preguntar a Marta, de «Legal»
- **WHEN** el administrador desactiva su cuenta o la quita de «Legal» a la vez que el líder aprueba
- **THEN** si el cambio del administrador va primero, se rechaza, sigue «Por aprobar» y no sale la petición

#### Scenario: RF-06: el nombre aprobado es el que vio el líder
- **GIVEN** un bloqueo que el líder tiene abierto para aprobarlo
- **WHEN** un miembro cambia el nombre de su feature a la vez que el líder aprueba
- **THEN** si el cambio de nombre va primero, el líder recibe un 409 y ve el nombre nuevo

#### Scenario: T3: solo se aprueba lo que está por aprobar
- **GIVEN** un bloqueo en cualquier otro estado, salvo «Con objeción» por «Falta información»
- **WHEN** se intenta aprobar
- **THEN** se rechaza y nada cambia

#### Scenario: CA-15: aprobar con el correo caído
- **GIVEN** el servicio de correo caído
- **WHEN** el líder aprueba
- **THEN** el bloqueo queda «Esperando» con su fecha y el correo se reintenta solo

#### Scenario: CA-83: si el correo no sale, el líder lo ve y puede actuar
- **GIVEN** un bloqueo «Esperando» cuyo correo ha fallado en todos los intentos
- **WHEN** el líder o su suplente lo abre
- **THEN** ve que el correo no ha salido y que el plazo sigue, y puede enviarlo otra vez o copiar el enlace

#### Scenario: CA-84: el correo no cuenta el contexto
- **GIVEN** un bloqueo aprobado
- **WHEN** la persona elegida recibe el correo
- **THEN** ve el proyecto, el resumen, la fecha límite y un enlace para responder que pide entrar con su cuenta, y nada más del bloqueo; lee además que, si no puede entrar, pida un enlace nuevo a quien administra su organización, sin nombrar a nadie

#### Scenario: RF-06: si solo faltaba información, se aprueba el mismo texto
- **GIVEN** un bloqueo «Con objeción» por «Falta información»
- **WHEN** el líder o su suplente escribe qué se aclaró y lo aprueba sin cambiar su texto, con área, persona, resumen y una fecha límite
- **THEN** queda «Esperando» a esa persona hasta esa fecha, ella recibe la petición y el historial guarda la nota, quién la escribió y cuándo

#### Scenario: RF-06: sin nota no se aprueba otra vez el mismo texto
- **GIVEN** un bloqueo «Con objeción» por «Falta información»
- **WHEN** el líder lo aprueba con la nota vacía o solo con espacios
- **THEN** se rechaza, el error aparece junto a la nota, sigue «Con objeción» y no sale ningún correo

#### Scenario: RF-06: la fecha tiene que valer al aprobar otra vez
- **GIVEN** un bloqueo «Con objeción» por «Falta información», cuya fecha anterior ya ha pasado
- **WHEN** el líder abre el formulario e intenta aprobarlo sin fecha, con la de hoy o con una anterior
- **THEN** la fecha aparece vacía, se rechaza y el bloqueo sigue «Con objeción»

#### Scenario: RF-06: con «No estoy de acuerdo» hay que corregir el texto
- **GIVEN** un bloqueo «Con objeción» por «No estoy de acuerdo»
- **WHEN** el líder intenta aprobarlo sin corregirlo, también directamente en el servidor
- **THEN** se rechaza y sigue «Con objeción»

#### Scenario: RF-06: la nota la ve quien ve el historial
- **GIVEN** un bloqueo aprobado otra vez con su nota
- **WHEN** lo abren el equipo del proyecto y la persona elegida sin rol en él, y otra persona de la organización abre el tablero
- **THEN** la nota la ve el equipo en el historial; no sale en la petición, en el correo ni en el tablero

#### Scenario: RF-06: desde el tablero no se ve el historial
- **GIVEN** un bloqueo aprobado con una nota del líder
- **WHEN** una persona de la organización sin rol en su proyecto abre el tablero, o pide el detalle del bloqueo directamente en el servidor
- **THEN** en el tablero ve solo lo que dice CA-101, y de ninguna de las dos formas recibe la nota ni el historial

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

#### Scenario: RF-08: sin cambiar nada no se reenvía
- **GIVEN** un bloqueo «Por aprobar» o «Devuelto»
- **WHEN** quien puede corregirlo lo envía sin haber cambiado nada
- **THEN** lee que no ha cambiado nada, y ni el bloqueo ni su historial cambian

#### Scenario: RF-08: una fecha sugerida que ha pasado se cambia al corregir
- **GIVEN** un bloqueo «Por aprobar» cuya fecha sugerida ya ha pasado
- **WHEN** quien puede corregirlo cambia otra cosa y lo envía
- **THEN** no se guarda y el error aparece junto a la fecha, hasta que pone una posterior a hoy o la quita

#### Scenario: CA-100: tras una objeción se corrige y se aprueba otra vez
- **GIVEN** un bloqueo «Con objeción»
- **WHEN** quien lo creó, el líder o su suplente lo corrige y lo reenvía
- **THEN** queda «Por aprobar», el líder y su suplente reciben un correo, y al aprobarlo encuentran puestos el resumen, el área y la persona, pero no la fecha

#### Scenario: CA-146: quien ya no está en el proyecto no corrige lo que creó
- **GIVEN** una persona que creó un bloqueo «Por aprobar» y después salió del proyecto
- **WHEN** intenta corregirlo directamente en el servidor
- **THEN** recibe un 403 y nada cambia; lo pueden corregir el líder y su suplente
