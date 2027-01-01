# bloqueos Specification

## Purpose

Define qué se cuenta al crear un bloqueo, quién puede cambiarlo y por qué estados pasa. De momento, solo para decisiones.

## Requirements

### Requirement: RF-05: Crear un bloqueo
La app SHALL dejar que quien tiene permiso en un proyecto cree un bloqueo con contexto suficiente: su feature, qué está parado, qué hay que decidir, qué necesita saber quien responde y qué pasa si no llega. Quien lo crea decide si se responde eligiendo entre dos y cinco opciones o con texto libre.

#### Scenario: CA-74: un bloqueo con opciones queda por aprobar
- **GIVEN** un miembro de un proyecto con una feature
- **WHEN** envía un bloqueo completo con tres opciones, una de ellas recomendada
- **THEN** queda «Por aprobar» y el equipo del proyecto lo ve, pero nadie de fuera, y no se envía ningún correo a otra área

#### Scenario: CA-75: un bloqueo de respuesta libre no lleva opciones
- **GIVEN** un miembro de un proyecto con una feature
- **WHEN** envía un bloqueo completo de respuesta libre
- **THEN** queda «Por aprobar» y consta que se responde con texto

#### Scenario: CA-76: sin contexto completo no se envía
- **GIVEN** un bloqueo en el que falta la feature, qué está parado o una de las tres preguntas, o tiene solo espacios
- **WHEN** se intenta enviar
- **THEN** no se crea, el error aparece junto a cada campo que falta y se conserva lo escrito

#### Scenario: RF-05: las opciones son de dos a cinco y distintas
- **GIVEN** un bloqueo que se responde eligiendo
- **WHEN** se envía con una opción, con seis, con dos iguales o con dos recomendadas
- **THEN** no se crea y el error dice qué hay que cambiar

#### Scenario: CA-77: el área y la fecha se pueden sugerir
- **GIVEN** un miembro que crea un bloqueo
- **WHEN** sugiere el área «Legal» y una fecha posterior a hoy, o no sugiere nada
- **THEN** se crea en los dos casos; lo sugerido consta como sugerencia y no elige a nadie ni empieza ningún plazo

#### Scenario: RF-05: una fecha sugerida que ya ha pasado se rechaza
- **GIVEN** un miembro que crea un bloqueo
- **WHEN** sugiere la fecha de hoy o una anterior
- **THEN** no se crea y el error aparece junto a la fecha

#### Scenario: RF-05: antes de enviarlo se revisa
- **GIVEN** un miembro que ha rellenado el bloqueo
- **WHEN** llega al último paso y vuelve atrás para cambiar algo
- **THEN** ve el resumen de todo antes de enviarlo y, al volver, conserva lo escrito

#### Scenario: RF-05: enviarlo dos veces crea uno solo
- **GIVEN** un bloqueo completo
- **WHEN** se pulsa «Enviar» dos veces seguidas
- **THEN** se crea un solo bloqueo

#### Scenario: RF-05: repetir un envío con otro texto lleva al que ya existe
- **GIVEN** un bloqueo ya enviado, con su formulario todavía abierto
- **WHEN** se cambia un texto en ese formulario y se envía otra vez
- **THEN** no se crea otro ni cambia el que hay: la app lleva a él y dice que ya se había enviado

#### Scenario: RF-05: solo se crea en un proyecto propio
- **GIVEN** una persona con rol en un proyecto y sin rol en otro de su organización
- **WHEN** intenta crear directamente en el servidor un bloqueo en una feature del otro, o con un área sugerida de otra organización
- **THEN** recibe un 403 y nada cambia; si la feature o el área sugerida son de otra organización, recibe un 404

#### Scenario: RF-05: una feature de otro proyecto propio no se encuentra en este
- **GIVEN** una persona con rol en dos proyectos
- **WHEN** intenta crear directamente en el servidor un bloqueo en uno con una feature del otro
- **THEN** recibe un 404 y nada cambia

#### Scenario: RF-05: el formulario no se usa hasta que carga
- **GIVEN** una persona que abre el formulario de un bloqueo con una red lenta
- **WHEN** intenta escribir o enviarlo antes de que termine de cargar
- **THEN** no puede, y la página dice que el formulario se está cargando; en cuanto carga, se activa solo

#### Scenario: RF-05: con la red lenta no se pierde ni se descoloca lo escrito
- **GIVEN** una persona que añade una opción, quita otra o crea una feature en el formulario, y la respuesta tarda
- **WHEN** sigue escribiendo en otro campo mientras llega
- **THEN** al llegar, el foco sigue en su campo y no falta nada de lo escrito; mientras se quita una opción, las demás no se pueden cambiar, y si estaba en una de ellas el foco pasa al grupo de opciones, para que lo que se siga tecleando no caiga en otra

#### Scenario: RNF-04: lo que se escribe se enseña como texto
- **GIVEN** un bloqueo con código HTML en sus textos
- **WHEN** el equipo lo abre
- **THEN** lo ve escrito tal cual y no se ejecuta nada

#### Scenario: RNF-04: un texto demasiado largo se rechaza
- **GIVEN** un miembro que crea un bloqueo
- **WHEN** pasa de 120 caracteres en qué está parado, de 200 en una opción o de 2000 en una de las tres preguntas
- **THEN** no se crea, el error dice el máximo y se conserva lo escrito

#### Scenario: RNF-11: el formulario pide no escribir datos delicados
- **GIVEN** un miembro que crea o corrige un bloqueo
- **WHEN** ve el formulario
- **THEN** lee que no debe escribir contraseñas, claves ni datos personales, porque parte se hará pública

### Requirement: RF-08: Corregir un bloqueo
La app SHALL dejar que quien creó un bloqueo, el líder o su suplente lo corrijan mientras está «Por aprobar» o «Devuelto». Al corregirlo queda «Por aprobar» y consta qué ha cambiado.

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

#### Scenario: CA-146: quien ya no está en el proyecto no corrige lo que creó
- **GIVEN** una persona que creó un bloqueo «Por aprobar» y después salió del proyecto
- **WHEN** intenta corregirlo directamente en el servidor
- **THEN** recibe un 403 y nada cambia; lo pueden corregir el líder y su suplente

### Requirement: RF-18: Historial de cada bloqueo
La app SHALL guardar con cada cambio de un bloqueo quién lo hizo, qué cambió y cuándo, y enseñarlo solo a quien tiene un rol en el proyecto. La app no lo cambia ni lo borra.

#### Scenario: CA-24: cada cambio deja un evento
- **GIVEN** un bloqueo
- **WHEN** se crea, se corrige o cambia por cualquier acción
- **THEN** su historial dice quién, qué y cuándo, con el motivo si lo hay; si el evento no se puede guardar, el bloqueo tampoco cambia

#### Scenario: RF-18: un cambio que puede no apreciarse se explica
- **GIVEN** una corrección en la que, en un texto, solo cambian los espacios, los saltos de línea o caracteres que por sí solos no se ven
- **WHEN** el equipo lee el historial
- **THEN** junto a lo que ponía antes y después, dice que solo ha cambiado eso; si cambia algo más, aunque sea una mayúscula, si el espacio entre dos caracteres aparece o desaparece del todo, como al juntar o separar palabras, o si uno de esos caracteres es parte de un emoji, no lo dice

#### Scenario: RF-18: el historial solo lo ve el equipo del proyecto
- **GIVEN** una persona de la organización sin rol en el proyecto y otra de otra organización
- **WHEN** cada una pide el historial de un bloqueo directamente en el servidor
- **THEN** la primera recibe un 403, la segunda un 404 y ninguna ve nada de él

#### Scenario: RF-18: el historial no se cambia ni se borra
- **GIVEN** un evento del historial
- **WHEN** se intenta cambiar o borrar, también directamente en la base de datos con el usuario de la app
- **THEN** se rechaza y sigue igual
