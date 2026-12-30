## ADDED Requirements

### Requirement: RF-20: Resueltos durante siete días
La app SHALL mantener en el tablero un bloqueo resuelto durante siete días naturales, sin enseñar la respuesta.

#### Scenario: CA-106: lo resuelto se ve siete días
- **GIVEN** un bloqueo resuelto el día 1
- **WHEN** se abre el tablero el día 8 y el día 9, en la hora de Madrid
- **THEN** el día 8 se ve como «Resuelto», con su fecha y sin la respuesta, y el día 9 ya no aparece, pero el equipo lo sigue viendo en el proyecto

## MODIFIED Requirements

### Requirement: RF-17: Tablero de la organización
La app SHALL enseñar en un tablero de solo lectura, en columnas, los bloqueos aprobados de una organización solo a sus personas, después de entrar. Enseña áreas, nunca personas, y solo textos aprobados por un líder. La feature y el área son las de la última aprobación; el área cambia además si el líder la cambia en un bloqueo que espera. Los filtros solo ofrecen lo que se ve en el tablero.

#### Scenario: CA-101: se entiende un bloqueo sin conocer el proyecto
- **GIVEN** un bloqueo «Esperando»
- **WHEN** abre el tablero una persona de la organización sin rol en su proyecto
- **THEN** ve el resumen, qué pasa si no llega, el área, el proyecto, la feature, el estado, la fecha límite y los días naturales desde que se aprobó por primera vez, y nada más del bloqueo

#### Scenario: CA-10: el tablero no envía nombres
- **GIVEN** el tablero abierto por una persona de la organización sin rol en ningún proyecto, que no ha creado, aprobado ni respondido ningún bloqueo ni tiene ninguno por responder
- **WHEN** se revisa todo lo que envía el servidor
- **THEN** no contiene el nombre ni el correo de quien creó, aprobó, respondió o tiene que responder ningún bloqueo, ni features, proyectos o áreas sin ningún bloqueo visible, ni lo escrito en qué hay que decidir, en qué necesita saber quien responde, en las opciones o en la respuesta

#### Scenario: CA-21: sin cuenta no se ve el tablero
- **GIVEN** alguien que no ha entrado
- **WHEN** abre la dirección del tablero, con filtros o sin ellos
- **THEN** la app le pide entrar y no le envía ningún bloqueo, filtro ni nombre de la organización

#### Scenario: RF-17: quien administra HoldBy no ve ningún tablero
- **GIVEN** alguien que administra HoldBy, y una organización con bloqueos en su tablero
- **WHEN** abre el tablero o pide filtrarlo directamente en el servidor
- **THEN** recibe un 403 y no ve ningún dato de la organización

#### Scenario: CA-102: el líder ve cómo quedará en el tablero
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder prepara la aprobación, o crea un bloqueo con todos los datos para publicarlo
- **THEN** ve lo que se leerá en el tablero, con su feature y su área, y un aviso de que no ponga nombres ni datos delicados

#### Scenario: CA-103: lo que vuelve al equipo sigue en revisión
- **GIVEN** un bloqueo del tablero que recibe una objeción o un «no me corresponde»
- **WHEN** alguien abre el tablero, antes o después de que se corrija, o cuando el líder ha devuelto la corrección
- **THEN** lo ve «En revisión», sin fecha límite, con el último texto aprobado y sin el motivo; al aprobarlo de nuevo se ven el texto y la fecha nuevos

#### Scenario: RF-17: elegir otra feature al corregir no la publica
- **GIVEN** un bloqueo del tablero «En revisión»
- **WHEN** quien lo creó, que no lidera el proyecto, lo corrige y elige otra feature
- **THEN** el tablero sigue enseñando la anterior, también al filtrar, hasta que se apruebe

#### Scenario: RF-17: si el líder cambia el área, el tablero enseña la nueva
- **GIVEN** un bloqueo del tablero «Esperando» a una persona de «Legal»
- **WHEN** el líder elige a una persona de «Diseño», con su área
- **THEN** el tablero enseña «Diseño»

#### Scenario: RF-17: lo que no se ha aprobado nunca no aparece
- **GIVEN** un bloqueo «Por aprobar» o «Devuelto» que nunca se ha aprobado
- **WHEN** una persona de la organización abre el tablero
- **THEN** no aparece ni se cuenta

#### Scenario: RF-17: lo cancelado o descartado sale del tablero
- **GIVEN** un bloqueo que está en el tablero
- **WHEN** el líder lo cancela o lo descarta
- **THEN** deja de verse en el tablero

#### Scenario: CA-104: se filtra por área, proyecto y feature
- **GIVEN** un tablero con bloqueos de varias áreas y proyectos
- **WHEN** se elige un área y un proyecto
- **THEN** solo se ven los que cumplen las dos cosas, y la dirección guarda los filtros para compartirlos

#### Scenario: RF-17: los filtros no enseñan nombres que nadie ha publicado
- **GIVEN** una organización con una feature, un proyecto y un área sin ningún bloqueo visible en el tablero
- **WHEN** alguien abre los filtros del tablero, o pide filtrar por uno de ellos
- **THEN** no se ofrecen y sus nombres no llegan en la respuesta

#### Scenario: RF-17: un filtro de otra organización no enseña nada
- **GIVEN** un área, un proyecto y una feature de otra organización
- **WHEN** alguien de la organización abre el tablero con cualquiera de ellos en la dirección, solo o con los demás
- **THEN** no ve ningún bloqueo, tampoco los de su organización, ni ningún nombre de la otra, y se le ofrece quitar los filtros

#### Scenario: RF-17: lo más urgente va primero
- **GIVEN** un tablero con bloqueos que esperan dentro de su fecha, en revisión y resueltos
- **WHEN** se abre
- **THEN** primero están los que esperan, por fecha límite; después los que están en revisión, y al final los resueltos

#### Scenario: RF-17: un tablero vacío lo explica
- **GIVEN** una organización sin ningún bloqueo que enseñar en el tablero, o unos filtros sin resultados
- **WHEN** se abre el tablero
- **THEN** en el primer caso dice que no hay nada parado, y en el segundo ofrece quitar los filtros; en los dos, el mensaje sustituye a las columnas y no se ve ninguna

#### Scenario: CA-105: con cuenta se ve el tablero de la propia organización
- **GIVEN** una persona sin proyectos y otra de otra organización
- **WHEN** cada una abre el tablero desde el menú
- **THEN** ve el de su organización y ningún dato de la otra

#### Scenario: CA-175: el tablero se lee por columnas
- **GIVEN** un tablero con bloqueos «Esperando», «En revisión» y «Resuelto»
- **WHEN** se abre, con filtros o sin ellos
- **THEN** cada uno está en la columna de su estado, en este orden: «Esperando», «En revisión» y «Resuelto»; cada columna dice cuántos se ven, y la que no tiene ninguno también se ve y lo dice

### Requirement: RNF-08: Usar HoldBy en el móvil
La app SHALL poder usarse a 360 px de ancho para consultar el tablero y responder.

#### Scenario: RNF-08: el tablero funciona a 360 px
- **GIVEN** una pantalla de 360 px de ancho
- **WHEN** alguien filtra el tablero
- **THEN** puede hacerlo todo sin desplazarse hacia los lados

#### Scenario: RNF-08: la petición funciona a 360 px
- **GIVEN** una pantalla de 360 px de ancho
- **WHEN** la persona elegida responde su petición
- **THEN** puede hacerlo todo sin desplazarse hacia los lados

#### Scenario: CA-177: en el móvil las columnas se apilan
- **GIVEN** una pantalla de 360 px de ancho y un tablero con varias columnas
- **WHEN** se abre
- **THEN** están una debajo de otra, en el mismo orden, y no hay que desplazarse hacia los lados
