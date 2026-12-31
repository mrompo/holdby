## ADDED Requirements

### Requirement: RF-14: Vencer el plazo
La app SHALL dejar «Sin resolver» un bloqueo «Esperando» cuando termina el día de su fecha límite, en la hora de Madrid, sin respuesta. La fecha límite es un día de lunes a viernes, entre 1 y 60 días laborables después de hoy. Los festivos cuentan como laborables. Antes de cualquier acción se aplica y se guarda el vencimiento que le toque, sin que nadie más pueda cambiar el bloqueo entre las dos cosas; si la acción se rechaza, el vencimiento se conserva.

#### Scenario: CA-17: el fin de semana no cuenta
- **GIVEN** un bloqueo aprobado un viernes con fecha límite el lunes
- **WHEN** pasan el sábado, el domingo y el lunes hasta las 23:59
- **THEN** sigue «Esperando», y el martes a las 00:00 ya no se puede responder a tiempo

#### Scenario: CA-114: al vencer se avisa a quien le afecta
- **GIVEN** un bloqueo «Esperando»
- **WHEN** vence
- **THEN** queda «Sin resolver», y quien lo creó, el líder, su suplente y la persona elegida reciben un correo cada uno, solo uno aunque alguien tenga dos papeles; no lo reciben quien ya no está en el proyecto ni una cuenta desactivada

#### Scenario: CA-05: el equipo sabe si llegó a verlo
- **GIVEN** dos bloqueos vencidos, uno que la persona elegida abrió antes de vencer y otro que no
- **WHEN** el líder los abre
- **THEN** en uno ve cuándo se abrió y en el otro que no se llegó a ver; los dos están «Sin resolver» y ninguno ha pasado solo a otra persona

#### Scenario: CA-115: al cambiar de persona, la nueva aún no lo ha visto
- **GIVEN** un bloqueo que la persona elegida ha abierto
- **WHEN** el líder elige a otra
- **THEN** consta como no visto hasta que lo abra la nueva

#### Scenario: CA-16: vencer dos veces da lo mismo
- **GIVEN** un bloqueo que acaba de vencer
- **WHEN** la app repite la comprobación de los plazos
- **THEN** nada cambia y no sale otro correo

#### Scenario: CA-116: si la app ha estado parada, vence al volver
- **GIVEN** un bloqueo cuya fecha pasó mientras la app no funcionaba
- **WHEN** vuelve a funcionar
- **THEN** queda «Sin resolver» y consta la fecha en que venció, no la de la vuelta

#### Scenario: RF-14: actuar sobre algo vencido y sin marcar lo vence primero
- **GIVEN** un bloqueo cuyo plazo terminó ayer y que no se ha marcado porque la tarea está parada
- **WHEN** el líder cambia su fecha o su persona, lo cancela o lo corrige, o la persona elegida se opone o dice que no le corresponde
- **THEN** primero queda «Sin resolver» y «Fuera de plazo», con su historial y sus avisos, y después se trata como tal: cambiar la fecha o la persona como si siguiera esperando recibe un 409 que ofrece dar otra fecha, y las demás acciones se aplican

#### Scenario: RF-14: el vencimiento se conserva aunque la acción se rechace
- **GIVEN** un bloqueo cuyo plazo terminó ayer y que no se ha marcado
- **WHEN** el líder intenta cambiar su fecha como si siguiera esperando
- **THEN** recibe un 409, el bloqueo queda guardado «Sin resolver» y «Fuera de plazo», con su historial y sus avisos, y del cambio no se guarda nada

#### Scenario: RF-14: no se elige un fin de semana ni una fecha demasiado lejana
- **GIVEN** alguien que sugiere, aprueba o cambia una fecha
- **WHEN** elige un sábado, un domingo o un día a más de 60 días laborables
- **THEN** se rechaza, el error lo explica junto a la fecha y nada cambia

#### Scenario: RF-14: la petición dice hasta cuándo se puede responder
- **GIVEN** una persona elegida
- **WHEN** abre su petición
- **THEN** lee la fecha límite y que puede responder hasta el final de ese día, hora de Madrid

### Requirement: RF-15: Nada se aprueba por silencio
La app SHALL exigir siempre una acción de una persona para aprobar o resolver un bloqueo.

#### Scenario: CA-04: una decisión vista que vence queda sin resolver
- **GIVEN** un bloqueo «Esperando» con una opción recomendada, que la persona ha visto
- **WHEN** vence sin respuesta
- **THEN** queda «Sin resolver», nunca «Resuelto», y no consta ninguna opción elegida

### Requirement: RF-43: Recordatorios
La app SHALL enviar un recordatorio a la persona elegida a las 9:00 de Madrid del día laborable anterior a la fecha límite, salvo si esa fecha o ella se fijaron ese día o después. Y otro al líder y a su suplente de lo que sigue «Por aprobar», a las 9:00 del segundo día laborable desde que quedó así. Cada uno sale una vez; si la app estaba parada, al volver si todavía toca.

#### Scenario: CA-117: se recuerda el día laborable antes
- **GIVEN** un bloqueo aprobado un miércoles, con fecha límite el lunes siguiente
- **WHEN** llega el viernes a las 9:00 y sigue «Esperando»
- **THEN** la persona elegida recibe un correo con el resumen, la fecha y el enlace, y no recibe ningún otro recordatorio

#### Scenario: CA-118: no se recuerda lo que acaba de llegar o ya no espera
- **GIVEN** un bloqueo aprobado hoy con fecha límite el siguiente día laborable, y otro ya respondido, con objeción o cancelado
- **WHEN** llega la hora del recordatorio
- **THEN** no sale ninguno

#### Scenario: RF-43: al cambiar la fecha se recuerda la nueva
- **GIVEN** un bloqueo «Esperando» del que ya se envió el recordatorio
- **WHEN** el líder pone una fecha posterior, a más de un día laborable
- **THEN** sale otro recordatorio el día laborable anterior a la fecha nueva

#### Scenario: RF-43: lo que se fija cuando ya tocaba recordar no tiene recordatorio
- **GIVEN** un bloqueo aprobado un sábado con fecha límite el lunes, otro al que se le adelanta la fecha al día siguiente laborable y otro en el que se elige a otra persona después de enviado el recordatorio
- **WHEN** pasa la comprobación de los plazos
- **THEN** no sale ningún recordatorio por ninguno de esos cambios

#### Scenario: RF-43: si la app estaba parada a las 9:00, se recuerda al volver
- **GIVEN** un bloqueo cuyo recordatorio tocaba mientras la app no funcionaba
- **WHEN** vuelve a funcionar antes de que venza y repite la comprobación
- **THEN** el recordatorio sale una sola vez

#### Scenario: RF-43: se avisa al elegir una fecha sin recordatorio
- **GIVEN** el líder, que aprueba, cambia una fecha o da otra
- **WHEN** elige una fecha para la que ya no habrá recordatorio
- **THEN** lee junto a la fecha que la persona elegida no lo recibirá

#### Scenario: RF-43: se recuerda al líder a los dos días laborables
- **GIVEN** un bloqueo que queda «Por aprobar» un jueves, en un proyecto con líder y suplente
- **WHEN** llega el lunes siguiente a las 9:00 y sigue «Por aprobar»
- **THEN** los dos reciben un correo cada uno con el proyecto, qué está parado y el enlace para revisarlo, y ningún otro recordatorio después

#### Scenario: RF-43: corregirlo o cambiar de líder no reinicia la cuenta
- **GIVEN** un bloqueo «Por aprobar» desde el día anterior, que se corrige, y cuyo líder cambia
- **WHEN** llega el segundo día laborable desde que quedó por aprobar
- **THEN** el recordatorio sale entonces, una sola vez, a quien lidera y suple en ese momento

#### Scenario: RF-43: quien llega después no recibe un recordatorio que ya salió
- **GIVEN** un bloqueo «Por aprobar» del que ya se envió el recordatorio
- **WHEN** el administrador cambia al líder o nombra un suplente y se repite la comprobación
- **THEN** no sale ningún recordatorio más; quien llega lo ve en «Por aprobar»

#### Scenario: RF-43: volver a quedar por aprobar empieza otra cuenta
- **GIVEN** un bloqueo del que ya se recordó, que se devuelve y se reenvía, u otro al que la persona dice que no le corresponde
- **WHEN** pasan dos días laborables desde que vuelve a quedar «Por aprobar»
- **THEN** sale un recordatorio nuevo

#### Scenario: RF-43: lo decidido o lo que no puede recibirlo no se recuerda al líder
- **GIVEN** un bloqueo aprobado, devuelto, descartado o cancelado antes de los dos días, y otro por aprobar de un proyecto sin suplente
- **WHEN** llega la hora del recordatorio
- **THEN** de los primeros no sale ninguno, y del último solo lo recibe el líder

#### Scenario: RF-43: con la app parada, el recordatorio al líder sale al volver
- **GIVEN** un bloqueo «Por aprobar» cuyo recordatorio tocaba mientras la app no funcionaba
- **WHEN** vuelve a funcionar, sigue por aprobar y repite la comprobación
- **THEN** el recordatorio sale una sola vez

### Requirement: RF-26: Marcar fuera de plazo
La app SHALL marcar «Fuera de plazo» el bloqueo que vence, con los días laborables que lleva, contados desde el siguiente a la fecha límite. La marca se cierra al resolverlo, cancelarlo, descartarlo o empezar un plazo nuevo, y el historial guarda cuántos días duró.

#### Scenario: CA-119: se ven los días que lleva
- **GIVEN** un bloqueo que venció un viernes
- **WHEN** el equipo abre el panel el miércoles siguiente
- **THEN** está por delante de los que no están fuera de plazo, «Sin resolver» y «Fuera de plazo», con tres días laborables

#### Scenario: CA-120: el tablero lo enseña con el área, sin la persona
- **GIVEN** un bloqueo «Fuera de plazo»
- **WHEN** una persona de la organización sin rol en el proyecto abre el tablero
- **THEN** lo ve antes que los que esperan, con el área y los días que lleva, y sin decir quién tenía que responder ni si lo vio

#### Scenario: RF-26: la marca queda en el historial
- **GIVEN** un bloqueo que lleva dos días «Fuera de plazo»
- **WHEN** se resuelve, se cancela, se corrige y se descarta, o el líder le da otra fecha
- **THEN** deja de estar marcado, y el historial dice que estuvo dos días fuera de plazo

#### Scenario: CA-152: lo vencido que vuelve al equipo sigue siendo urgente en el tablero
- **GIVEN** tres bloqueos «Fuera de plazo»: uno recibe una objeción, otro un «no me corresponde» y otro se corrige
- **WHEN** alguien abre el tablero antes de que se aprueben de nuevo
- **THEN** los tres están «En revisión» y «Fuera de plazo», con el último texto aprobado y los días que llevan, antes que los que esperan

### Requirement: RF-42: Dar otra fecha
La app SHALL dejar que el líder o su suplente den una fecha nueva a un bloqueo «Sin resolver», con la misma persona o con otra, de la misma área o de otra. Vuelve a «Esperando» sin aprobarlo de nuevo, porque su texto no cambia.

#### Scenario: CA-121: con otra fecha vuelve a esperar
- **GIVEN** un bloqueo «Sin resolver»
- **WHEN** el líder elige una fecha nueva, y si quiere otra persona, de la misma área o de otra
- **THEN** queda «Esperando», empieza el plazo nuevo y la persona elegida recibe un correo; si ha cambiado, la anterior recibe otro que le dice que ya no tiene que hacer nada

#### Scenario: RF-42: se comprueba lo mismo que al aprobar
- **GIVEN** un bloqueo «Sin resolver»
- **WHEN** lo intenta un miembro, o se elige una fecha que no vale, una persona sin activar o desactivada, u otra persona que no pertenece al área elegida
- **THEN** se rechaza, sigue «Sin resolver» y no sale ningún correo

#### Scenario: RF-42: solo se da otra fecha a lo que está sin resolver
- **GIVEN** un bloqueo en cualquier otro estado, salvo «Esperando», que tiene su propia forma de cambiarla
- **WHEN** se intenta dar otra fecha
- **THEN** se rechaza y nada cambia

#### Scenario: RF-42: con la misma persona, aunque haya dejado el área
- **GIVEN** un bloqueo «Sin resolver» de Marta, que ya no está en «Legal» y tiene su cuenta activada
- **WHEN** el líder da otra fecha sin cambiar de persona
- **THEN** queda «Esperando» a Marta

#### Scenario: RF-42: dar otra fecha a la vez que se desactiva a la persona
- **GIVEN** un bloqueo «Sin resolver» a Marta
- **WHEN** el líder da otra fecha sin cambiar de persona a la vez que el administrador desactiva la cuenta de Marta
- **THEN** si la desactivación va primero, se rechaza y sigue «Sin resolver»; si va primero la fecha, queda «Esperando»; en los dos casos el líder y su suplente reciben el aviso de que elijan a otra persona

#### Scenario: RF-42: dos fechas a la vez no se pisan
- **GIVEN** un bloqueo «Sin resolver» que el líder y su suplente tienen abierto
- **WHEN** cada uno da una fecha distinta y lo guarda
- **THEN** solo vale lo primero y sale una sola petición; la otra persona recibe un 409 y ve la fecha y a quién se está esperando

### Requirement: RF-27: Responder fuera de plazo
La app SHALL dejar que la persona elegida responda un bloqueo «Sin resolver». Su respuesta no se aplica sola: queda «Por revisar» hasta que la acepte o la rechace quien creó el bloqueo, el líder o su suplente.

#### Scenario: CA-25: elegir fuera de plazo
- **GIVEN** un bloqueo «Sin resolver»
- **WHEN** la persona elegida lo abre y responde
- **THEN** antes de enviar ve que está fuera de plazo y que alguien del equipo tiene que aceptarla; queda «Por revisar», nunca «Resuelto», y el líder, su suplente y quien lo creó, si sigue en el proyecto, reciben un correo

#### Scenario: CA-26: aceptar una respuesta tardía
- **GIVEN** un bloqueo «Por revisar»
- **WHEN** se acepta la respuesta
- **THEN** queda «Resuelto» con esa respuesta, constan los días fuera de plazo y la persona que respondió recibe un correo

#### Scenario: CA-27: no aceptar una respuesta tardía
- **GIVEN** un bloqueo «Por revisar»
- **WHEN** se rechaza la respuesta con un motivo
- **THEN** vuelve a «Sin resolver», sigue «Fuera de plazo», la respuesta y el motivo quedan en el historial y la persona que respondió recibe el motivo por correo

#### Scenario: RF-27: sin motivo no se rechaza
- **GIVEN** un bloqueo «Por revisar»
- **WHEN** se rechaza con el motivo vacío o solo con espacios
- **THEN** no se guarda y sigue «Por revisar»

#### Scenario: CA-122: nadie acepta su propia respuesta
- **GIVEN** un líder al que se eligió para responder y que lo hizo fuera de plazo
- **WHEN** intenta aceptar o rechazar su respuesta
- **THEN** recibe un 403 y sigue «Por revisar»; pueden hacerlo quien creó el bloqueo, si es otra persona, o su suplente

#### Scenario: RF-27: quien lo creó tampoco acepta la suya
- **GIVEN** un miembro que creó un bloqueo, fue elegido para responder y lo hizo fuera de plazo
- **WHEN** intenta aceptar o rechazar su respuesta
- **THEN** recibe un 403 y sigue «Por revisar»; pueden hacerlo el líder o su suplente

#### Scenario: RF-27: otro miembro no la revisa
- **GIVEN** un miembro que no creó el bloqueo, y quien lo creó pero ya no está en el proyecto
- **WHEN** cada uno intenta aceptar o rechazar la respuesta directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: RF-27: dos personas la revisan a la vez
- **GIVEN** un bloqueo «Por revisar» abierto por el líder y por quien lo creó
- **WHEN** uno acepta y el otro rechaza al mismo tiempo
- **THEN** solo vale lo primero, y la otra persona recibe un 409 y ve qué ha pasado

#### Scenario: CA-123: responder justo después de la hora cuenta como tarde
- **GIVEN** un bloqueo cuyo plazo terminó hace un minuto y que aún no se ha marcado
- **WHEN** la persona envía la respuesta que tenía abierta
- **THEN** no queda «Resuelto»: conserva lo escrito, se le explica que ha vencido y puede enviarla para que la revisen

#### Scenario: CA-124: oponerse tarde no necesita revisión
- **GIVEN** un bloqueo «Sin resolver»
- **WHEN** la persona elegida se opone con su razón y su motivo
- **THEN** queda «Con objeción», igual que dentro de plazo

#### Scenario: RF-27: tampoco se responde tarde a un texto que ha cambiado
- **GIVEN** un bloqueo que se corrigió, se aprobó otra vez y ha vencido, y la persona elegida con una pestaña del texto anterior
- **WHEN** responde o se opone desde ella
- **THEN** recibe un 409, ve el texto nuevo, conserva lo que había escrito y el bloqueo sigue «Sin resolver»

#### Scenario: CA-125: lo vencido sigue en «Por responder»
- **GIVEN** una persona con un bloqueo «Sin resolver» y otro «Esperando»
- **WHEN** entra
- **THEN** ve los dos, primero el vencido, marcado «Fuera de plazo»; al responderlo desaparece, y vuelve si se rechaza su respuesta

#### Scenario: RF-27: mientras se revisa, el tablero no cambia
- **GIVEN** un bloqueo «Por revisar»
- **WHEN** una persona de la organización abre el tablero
- **THEN** lo sigue viendo «Sin resolver» y «Fuera de plazo»

#### Scenario: T18: lo que está por revisar se puede cancelar
- **GIVEN** un bloqueo «Por revisar»
- **WHEN** el líder lo cancela con un motivo
- **THEN** queda «Cancelado», y la persona que respondió y quien lo creó reciben un correo

#### Scenario: CA-148: si nadie puede revisarla, no se envía
- **GIVEN** un líder sin suplente que es la persona elegida y dejó pasar el plazo, en un bloqueo que creó él o alguien que ya no está en el proyecto
- **WHEN** intenta responder
- **THEN** se le explica que nadie podría aceptar su respuesta y que antes dé otra fecha, y el bloqueo sigue «Sin resolver»

#### Scenario: CA-153: lo que hay que revisar está arriba en el panel
- **GIVEN** un proyecto con un bloqueo «Por revisar» y otros que esperan
- **WHEN** su equipo abre el panel
- **THEN** el que hay que revisar va el primero, con la respuesta propuesta, y solo quien puede aceptarla o rechazarla ve cómo hacerlo

#### Scenario: CA-157: no se acepta una respuesta que ya se sustituyó
- **GIVEN** una respuesta tardía que quien creó el bloqueo tiene abierta, y que el líder rechaza
- **WHEN** la persona envía otra y, sin haberla visto, quien creó el bloqueo acepta o rechaza la primera
- **THEN** recibe un 409, ve la respuesta nueva y el bloqueo sigue «Por revisar»

## MODIFIED Requirements

### Requirement: RF-40: La persona elegida deja el área
La app SHALL mantener lo que una persona tiene pendiente cuando deja el área por la que se la eligió o se desactiva su cuenta, y avisar al líder y a su suplente para que decidan si eligen a otra. También lo que está «Sin resolver». Lo que respondió y está «Por revisar» solo avisa si se desactiva su cuenta. Se avisa y se señala aunque la cuenta ya lo estuviera, o se desactive a la vez, al pasar a esos estados.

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

#### Scenario: RF-40: deja el área con un bloqueo sin resolver
- **GIVEN** un bloqueo «Sin resolver» a Marta, de «Legal»
- **WHEN** el administrador quita a Marta de «Legal»
- **THEN** sigue «Sin resolver» y «Fuera de plazo»; ella puede responder, y el líder y su suplente reciben un correo que lo explica

#### Scenario: RF-40: deja el área con su respuesta por revisar
- **GIVEN** un bloqueo «Por revisar» que respondió Marta, de «Legal»
- **WHEN** el administrador quita a Marta de «Legal»
- **THEN** sigue «Por revisar» y no sale ningún correo; la respuesta se puede aceptar o rechazar y, si se rechaza, Marta puede responder otra vez

#### Scenario: CA-159: desactivar a quien tiene un bloqueo sin resolver
- **GIVEN** un bloqueo «Sin resolver» a Marta
- **WHEN** el administrador desactiva la cuenta de Marta
- **THEN** sigue «Sin resolver» y «Fuera de plazo», el líder y su suplente reciben un correo que les pide elegir a otra persona, el bloqueo y el panel lo señalan y a Marta no le llega ningún correo más

#### Scenario: CA-162: desactivar a quien respondió tarde y está por revisar
- **GIVEN** un bloqueo «Por revisar» que respondió Marta
- **WHEN** el administrador desactiva la cuenta de Marta
- **THEN** sigue «Por revisar» con su respuesta, que se puede aceptar o rechazar como antes; el líder y su suplente reciben un correo que les dice que la cuenta está desactivada, el bloqueo y el panel lo señalan y a Marta no le llega ningún correo más

#### Scenario: RF-40: vence con la cuenta ya desactivada
- **GIVEN** un bloqueo «Esperando» a Marta, que tiene la cuenta desactivada
- **WHEN** vence
- **THEN** queda «Sin resolver», el aviso al líder y a su suplente dice además que la cuenta está desactivada y que elijan a otra persona, y el panel lo señala

#### Scenario: RF-40: se desactiva a la vez que vence
- **GIVEN** un bloqueo «Esperando» a Marta cuyo plazo termina
- **WHEN** el administrador desactiva su cuenta a la vez que la app lo marca vencido
- **THEN** queda «Sin resolver» y señalado, y el líder y su suplente saben que tienen que elegir a otra persona

#### Scenario: RF-40: se desactiva a la vez que responde tarde
- **GIVEN** un bloqueo «Sin resolver» a Marta
- **WHEN** el administrador desactiva su cuenta a la vez que ella envía su respuesta
- **THEN** o se rechaza la respuesta y sigue «Sin resolver», o queda «Por revisar»; en los dos casos el líder y su suplente reciben el aviso y el panel lo señala

#### Scenario: RF-40: rechazar la respuesta de una cuenta desactivada
- **GIVEN** un bloqueo «Por revisar» respondido por Marta, que tiene ya la cuenta desactivada
- **WHEN** el líder rechaza la respuesta
- **THEN** vuelve a «Sin resolver», señalado para elegir a otra persona, y a Marta no le llega ningún correo

### Requirement: RF-08: Corregir un bloqueo
La app SHALL dejar que quien creó un bloqueo, el líder o su suplente lo corrijan mientras está «Por aprobar», «Devuelto», «Con objeción» o «Sin resolver». Al corregirlo queda «Por aprobar» y consta qué ha cambiado.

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
- **GIVEN** un bloqueo «Esperando», «Por revisar», «Resuelto», «Descartado» o «Cancelado»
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

#### Scenario: CA-126: corregir uno vencido obliga a aprobarlo otra vez
- **GIVEN** un bloqueo «Sin resolver»
- **WHEN** quien lo creó, el líder o su suplente cambia el texto
- **THEN** queda «Por aprobar» y sigue «Fuera de plazo» hasta que se apruebe con una fecha nueva; la persona elegida recibe un correo que le dice que ya no tiene que responder

#### Scenario: RF-08: al corregir uno vencido, quien tenía que responder no ve el texto nuevo
- **GIVEN** un bloqueo «Sin resolver» a Marta, sin rol en el proyecto, que se ha corregido y sigue «Por aprobar»
- **WHEN** Marta abre el enlace de su petición
- **THEN** se le explica que ya no tiene que responder, y no ve el contexto ni el texto nuevo

#### Scenario: CA-146: quien ya no está en el proyecto no corrige lo que creó
- **GIVEN** una persona que creó un bloqueo «Por aprobar» y después salió del proyecto
- **WHEN** intenta corregirlo directamente en el servidor
- **THEN** recibe un 403 y nada cambia; lo pueden corregir el líder y su suplente

### Requirement: RF-25: No me corresponde
La app SHALL dejar que la persona elegida diga que un bloqueo «Esperando» o «Sin resolver» no le corresponde. Vuelve a «Por aprobar» para que el líder elija a otra. Explicar a quién le corresponde es opcional.

#### Scenario: CA-19: si no le corresponde vuelve a por aprobar
- **GIVEN** un bloqueo «Esperando» a Marta, o «Sin resolver» tras vencer su plazo
- **WHEN** Marta dice que no le corresponde, con una explicación o sin ella
- **THEN** queda «Por aprobar», sin persona ni plazo; el líder y su suplente reciben un correo, el equipo ve la explicación si la hay, y Marta ya no puede abrir la petición ni responder; solo sigue viendo el bloqueo si tiene un rol en el proyecto

#### Scenario: CA-98: al elegir a otra no se escribe todo de nuevo
- **GIVEN** un bloqueo que ha vuelto a «Por aprobar» porque a Marta no le correspondía
- **WHEN** el líder abre el formulario de aprobar
- **THEN** el resumen y el área ya están puestos, la persona y la fecha están vacías, y junto a Marta se ve que dijo que no le corresponde

#### Scenario: T19: no se rechaza el encargo en los demás estados
- **GIVEN** un bloqueo que no está «Esperando» ni «Sin resolver»
- **WHEN** se intenta decir que no le corresponde
- **THEN** se rechaza y nada cambia

### Requirement: RF-11: Responder una decisión
La app SHALL dejar que la persona elegida responda un bloqueo «Esperando» eligiendo una opción o con texto libre, según se haya creado, o se oponga con un motivo. Al responder queda «Resuelto»; al oponerse, «Con objeción». En uno «Sin resolver» también puede responder, y entonces queda «Por revisar» (RF-27), u oponerse. La respuesta enviada no se puede cambiar.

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
- **GIVEN** un bloqueo en cualquier estado salvo «Esperando» y «Sin resolver»
- **WHEN** se intenta responder u oponerse
- **THEN** se rechaza y nada cambia

#### Scenario: CA-156: no se responde a un texto que ha cambiado
- **GIVEN** una persona con la petición abierta en dos pestañas, que en una se opone; el bloqueo se corrige y se aprueba otra vez para ella
- **WHEN** responde, se opone o dice que no le corresponde desde la otra pestaña, que aún tiene el texto anterior
- **THEN** recibe un 409, ve el texto nuevo, conserva lo que había escrito y el bloqueo sigue «Esperando»

### Requirement: RF-18: Panel del proyecto
La app SHALL enseñar a quien tiene un rol en un proyecto todos sus bloqueos por estado, y de cada uno su detalle y su historial.

#### Scenario: CA-110: el panel empieza por lo que hay que hacer
- **GIVEN** un proyecto con bloqueos en todos los estados
- **WHEN** alguien de su equipo abre el panel
- **THEN** ve primero los que están por revisar; después los demás «Fuera de plazo», los que más días llevan delante; después los que están por aprobar, devueltos o con objeción; después los que esperan, con su persona y su fecha, y aparte los terminados

#### Scenario: CA-111: cada persona ve solo las acciones que puede hacer
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** lo abren el líder y un miembro que no lo creó
- **THEN** el líder ve aprobar, corregir, devolver, descartar y cancelar, y el miembro solo el detalle y el historial

#### Scenario: RF-18: se filtra por feature y por estado
- **GIVEN** un panel con bloqueos de varias features
- **WHEN** se elige una feature y un estado
- **THEN** solo se ven los que cumplen las dos cosas, y si no hay ninguno se ofrece quitar los filtros

#### Scenario: RF-18: el panel señala lo que espera a una cuenta desactivada
- **GIVEN** un bloqueo «Esperando» o «Sin resolver» a una persona cuya cuenta se ha desactivado
- **WHEN** alguien del equipo abre el panel
- **THEN** lo ve señalado como pendiente de elegir a otra persona
