## ADDED Requirements

### Requirement: RF-06: Aprobar un bloqueo
La app SHALL dejar que el líder o su suplente aprueben un bloqueo «Por aprobar» eligiendo un área, una persona de esa área, un resumen para toda la organización y una fecha límite. Al aprobarlo queda «Esperando», empieza el plazo y sale un correo a la persona elegida.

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
- **GIVEN** un bloqueo en cualquier otro estado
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

### Requirement: RF-39: Cambiar la persona o la fecha
La app SHALL dejar que el líder o su suplente cambien el área, la persona o la fecha límite de un bloqueo «Esperando» mientras nadie haya respondido. El resto del bloqueo no se puede cambiar, y si esos datos han cambiado desde que se abrió, se rechaza.

#### Scenario: CA-85: al cambiar de persona se avisa a las dos
- **GIVEN** un bloqueo «Esperando» a una persona
- **WHEN** el líder elige a otra persona
- **THEN** sigue «Esperando», ahora a la nueva; ella recibe el correo para responder y la anterior otro que le dice que ya no tiene que hacer nada

#### Scenario: CA-86: al cambiar la fecha se avisa a la persona
- **GIVEN** un bloqueo «Esperando»
- **WHEN** el líder cambia solo la fecha por otra posterior a hoy
- **THEN** la persona elegida recibe un correo con la fecha nueva, y el historial guarda la anterior, quién la cambió y cuándo

#### Scenario: RF-39: se comprueba lo mismo que al aprobar
- **GIVEN** un bloqueo «Esperando»
- **WHEN** se elige a una persona sin activar o de otra área, o una fecha que no es posterior a hoy, o lo intenta un miembro
- **THEN** se rechaza, nada cambia y no sale ningún correo

#### Scenario: RF-39: cada cambio avisa, aunque se repita
- **GIVEN** un bloqueo «Esperando» a Marta
- **WHEN** el líder elige a Nora y después vuelve a elegir a Marta
- **THEN** Marta recibe otra vez la petición, y cada cambio apunta su aviso una sola vez; una petición que siga en cola para quien ya no es la persona elegida no sale

#### Scenario: RF-39: dos cambios a la vez no se pisan
- **GIVEN** un bloqueo «Esperando» que el líder y su suplente tienen abierto
- **WHEN** cada uno elige a una persona distinta y lo guarda
- **THEN** solo vale lo primero y sale una sola petición nueva; la otra persona recibe un 409 y ve a quién se está esperando

#### Scenario: RF-39: no se cambia a quien se está desactivando o quitando del área
- **GIVEN** un bloqueo «Esperando» a Marta, y el líder, que elige a Nora, de «Legal»
- **WHEN** el administrador desactiva la cuenta de Nora o la quita de «Legal» a la vez que el líder guarda
- **THEN** si el cambio del administrador va primero, se rechaza, sigue «Esperando» a Marta y no sale ningún correo

### Requirement: RF-07: Devolver o descartar
La app SHALL dejar que el líder o su suplente devuelvan o descarten un bloqueo «Por aprobar», siempre con un motivo que recibe por correo quien lo creó. Descartarlo es definitivo.

#### Scenario: T4: al devolver queda devuelto con su motivo
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder lo devuelve con un motivo
- **THEN** queda «Devuelto», el equipo ve el motivo y quien lo creó lo recibe por correo, con un enlace para corregirlo

#### Scenario: T5: al descartar queda descartado con su motivo
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder confirma que lo descarta, con un motivo
- **THEN** queda «Descartado», el equipo ve el motivo, quien lo creó lo recibe por correo y ya no admite más acciones

#### Scenario: RF-07: sin motivo no se devuelve ni se descarta
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** se devuelve o se descarta con el motivo vacío o solo con espacios
- **THEN** se rechaza, sigue «Por aprobar» y no sale ningún correo

#### Scenario: RF-07: solo se devuelve o se descarta lo que está por aprobar
- **GIVEN** un bloqueo en cualquier otro estado
- **WHEN** se intenta devolver o descartar
- **THEN** se rechaza y nada cambia

#### Scenario: RF-07: un miembro no devuelve ni descarta
- **GIVEN** un miembro que no es líder ni suplente
- **WHEN** intenta devolver o descartar directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: RF-07: no se devuelve ni se descarta un texto que ha cambiado
- **GIVEN** un bloqueo «Por aprobar» que el líder tiene abierto
- **WHEN** quien lo creó lo corrige y después el líder lo devuelve o lo descarta sin haber visto el cambio
- **THEN** recibe un 409, ve qué ha cambiado, conserva el motivo que había escrito, el bloqueo sigue «Por aprobar» y no sale ningún correo

#### Scenario: RF-07: el cambio se enseña antes que el error del motivo
- **GIVEN** un bloqueo «Por aprobar» que el líder tiene abierto para devolverlo o descartarlo, sin motivo o con uno que no vale
- **WHEN** quien lo creó lo corrige y después el líder lo envía sin haber visto el cambio
- **THEN** recibe un 409, ve primero qué ha cambiado y conserva el motivo que había escrito; el error sale en el envío siguiente, si sigue ahí; quien ya no puede decidir recibe un 403 y no ve nada

#### Scenario: RNF-04: el motivo tiene un máximo y puede ir en varias líneas
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** se devuelve o se descarta con un motivo de más de 2.000 caracteres
- **THEN** se rechaza, el error aparece junto al motivo y se conserva lo escrito; uno más corto se guarda con sus saltos de línea

#### Scenario: T5: antes de descartar se avisa de que es definitivo
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder elige descartarlo
- **THEN** llega a una página que avisa de que no se puede deshacer, con el motivo y un botón que dice «Descartar para siempre», que es la única confirmación

#### Scenario: RF-07: repetir el mismo envío cuenta como uno
- **GIVEN** un bloqueo que el líder acaba de devolver o de descartar
- **WHEN** su envío llega otra vez con el mismo motivo, por un doble clic o porque se cortó la red
- **THEN** se da por bueno: no se rechaza, no se apunta otro evento y no sale otro correo

#### Scenario: RF-07: lo que decide otra persona a la vez no se pisa
- **GIVEN** un bloqueo «Por aprobar» abierto por el líder y su suplente
- **WHEN** uno lo devuelve, lo descarta o lo aprueba a la vez que el otro decide otra cosa
- **THEN** solo vale lo primero; la otra persona recibe un 409 y ve en qué ha quedado

### Requirement: RF-32: Cancelar un bloqueo
La app SHALL dejar que el líder o su suplente cancelen, con un motivo, cualquier bloqueo sin terminar. Cancelarlo es definitivo.

#### Scenario: T18: se cancela cualquier bloqueo sin terminar
- **GIVEN** un bloqueo «Por aprobar», «Devuelto», «Esperando», «Con objeción» o «Sin resolver»
- **WHEN** el líder confirma que lo cancela, con un motivo
- **THEN** queda «Cancelado», el equipo ve el motivo y ya no admite más acciones

#### Scenario: CA-87: al cancelar se avisa a quien le afecta
- **GIVEN** un bloqueo «Esperando» o «Sin resolver»
- **WHEN** el líder lo cancela
- **THEN** la persona elegida recibe un correo que le dice que ya no tiene que responder, y quien lo creó, otro con el motivo

#### Scenario: T18: sin motivo no se cancela
- **GIVEN** un bloqueo sin terminar
- **WHEN** se cancela con el motivo vacío o solo con espacios, o lo intenta un miembro
- **THEN** se rechaza y nada cambia

#### Scenario: RF-32: lo que está en cola no sale si ya no hay nada que hacer
- **GIVEN** una petición que aún está en cola porque el correo falla
- **WHEN** antes de enviarla el bloqueo se cancela, se elige a otra persona o se desactiva la cuenta de quien la iba a recibir
- **THEN** la petición no sale y no cuenta como un correo que ha fallado

### Requirement: RF-09: El silencio del líder no aprueba
La app SHALL avisar por correo al líder y a su suplente de cada bloqueo que queda «Por aprobar», y mantenerlo así, con los días que lleva, hasta que uno de los dos decida.

#### Scenario: CA-88: el líder y su suplente saben que hay algo por aprobar
- **GIVEN** un proyecto con líder y suplente
- **WHEN** un miembro envía un bloqueo, o reenvía uno devuelto
- **THEN** los dos reciben un correo con quién lo envía, qué está parado y un enlace para revisarlo

#### Scenario: CA-89: corregir lo que sigue por aprobar no vuelve a avisar
- **GIVEN** un bloqueo «Por aprobar» del que ya se avisó
- **WHEN** quien lo creó lo corrige
- **THEN** no sale otro correo

#### Scenario: RF-09: pasan los días y sigue por aprobar
- **GIVEN** un bloqueo «Por aprobar» desde hace diez días
- **WHEN** el equipo abre el proyecto
- **THEN** sigue «Por aprobar» y se ve que lleva diez días

#### Scenario: CA-90: el líder nuevo se encarga de lo que estaba por aprobar
- **GIVEN** un proyecto con un bloqueo «Por aprobar»
- **WHEN** el administrador cambia al líder
- **THEN** el nuevo puede aprobarlo, y el anterior recibe un 403 si lo intenta

#### Scenario: RF-09: nadie recibe un correo por lo que hace
- **GIVEN** un líder que ha creado un bloqueo
- **WHEN** él mismo lo envía, lo descarta o lo cancela
- **THEN** él no recibe ningún correo, y los demás a quienes les afecta sí

#### Scenario: RF-09: quien ya no está en el proyecto no recibe sus correos
- **GIVEN** una persona que creó un bloqueo y después salió del proyecto, y otra que creó uno y tiene la cuenta desactivada
- **WHEN** el líder los devuelve, los descarta o los cancela
- **THEN** ninguna recibe un correo, y el motivo queda en cada bloqueo

### Requirement: RNF-10: Los fallos no dejan nada a medias
La app SHALL guardar entera cada acción sobre un bloqueo, o no guardar nada, y explicar el fallo sin enseñar datos internos.

#### Scenario: RNF-10: un fallo al aprobar no deja nada a medias
- **GIVEN** un bloqueo «Por aprobar» y un fallo inesperado al guardar
- **WHEN** el líder lo aprueba
- **THEN** ve un mensaje que le dice que lo intente otra vez, sin datos internos; el bloqueo sigue «Por aprobar», no sale ningún correo y el fallo queda registrado
