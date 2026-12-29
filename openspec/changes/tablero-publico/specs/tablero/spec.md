## Purpose

Enseña a toda la organización qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

## ADDED Requirements

### Requirement: RF-17: Tablero de la organización
La app SHALL enseñar en un tablero de solo lectura los bloqueos aprobados de una organización a sus personas y a quien tenga su enlace. Enseña áreas, nunca personas, y solo textos aprobados por un líder. La feature y el área son las de la última aprobación; el área cambia además si el líder la cambia en un bloqueo que espera. Los filtros solo ofrecen lo que se ve en el tablero.

#### Scenario: CA-101: se entiende un bloqueo sin conocer el proyecto
- **GIVEN** un bloqueo «Esperando»
- **WHEN** alguien abre el tablero con el enlace, sin cuenta
- **THEN** ve el resumen, qué pasa si no llega, el área, el proyecto, la feature, el estado, la fecha límite y los días naturales desde que se aprobó por primera vez, y nada más del bloqueo

#### Scenario: CA-10: el tablero no envía nombres
- **GIVEN** el tablero abierto sin cuenta
- **WHEN** se revisa todo lo que envía el servidor
- **THEN** no contiene el nombre ni el correo de quien creó, aprobó o tiene que responder ningún bloqueo, ni features, proyectos o áreas sin ningún bloqueo visible, ni lo escrito en qué hay que decidir, en qué necesita saber quien responde, en las opciones o en la respuesta

#### Scenario: CA-21: el tablero sin menús del equipo
- **GIVEN** un visitante sin cuenta
- **WHEN** abre el tablero
- **THEN** no ve los menús del equipo ni cuántos bloqueos hay por aprobar

#### Scenario: CA-102: el líder ve cómo quedará en el tablero
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder prepara la aprobación, o crea un bloqueo con todos los datos para publicarlo
- **THEN** ve lo que se leerá en el tablero, con su feature y su área, y un aviso de que no ponga nombres ni datos delicados

#### Scenario: RF-17: si el líder cambia el área, el tablero enseña la nueva
- **GIVEN** un bloqueo del tablero «Esperando» a una persona de «Legal»
- **WHEN** el líder elige a una persona de «Diseño», con su área
- **THEN** el tablero enseña «Diseño»

#### Scenario: RF-17: lo que no se ha aprobado nunca no aparece
- **GIVEN** un bloqueo «Por aprobar» o «Devuelto» que nunca se ha aprobado
- **WHEN** alguien abre el tablero, con cuenta o sin ella
- **THEN** no aparece ni se cuenta

#### Scenario: RF-17: lo cancelado o descartado sale del tablero
- **GIVEN** un bloqueo que está en el tablero
- **WHEN** el líder lo cancela
- **THEN** deja de verse en el tablero

#### Scenario: CA-104: se filtra por área, proyecto y feature
- **GIVEN** un tablero con bloqueos de varias áreas y proyectos
- **WHEN** se elige un área y un proyecto
- **THEN** solo se ven los que cumplen las dos cosas, y la dirección guarda los filtros para compartirlos

#### Scenario: RF-17: los filtros no enseñan nombres que nadie ha publicado
- **GIVEN** una organización con una feature, un proyecto y un área sin ningún bloqueo visible en el tablero
- **WHEN** alguien abre los filtros del tablero, o pide filtrar por uno de ellos
- **THEN** no se ofrecen y sus nombres no llegan en la respuesta

#### Scenario: RF-17: lo más urgente va primero
- **GIVEN** un tablero con varios bloqueos en espera
- **WHEN** se abre
- **THEN** salen por fecha límite, el más cercano primero

#### Scenario: RF-17: un tablero vacío lo explica
- **GIVEN** una organización sin bloqueos aprobados, o unos filtros sin resultados
- **WHEN** se abre el tablero
- **THEN** en el primer caso dice que no hay nada parado, y en el segundo ofrece quitar los filtros

#### Scenario: CA-105: con cuenta se ve el tablero de la propia organización
- **GIVEN** una persona sin proyectos y otra de otra organización
- **WHEN** cada una abre el tablero desde el menú
- **THEN** ve el de su organización y ningún dato de la otra

### Requirement: RNF-03: El enlace del tablero
La app SHALL dejar que el administrador de la organización encienda, cambie y apague el enlace que abre el tablero sin cuenta. Empieza apagado. Su clave tiene al menos 128 bits. Cada vez que se enciende tiene una clave nueva, y las anteriores no vuelven a valer.

#### Scenario: CA-107: el enlace empieza apagado
- **GIVEN** una organización nueva
- **WHEN** el administrador abre «Configuración»
- **THEN** ve que el tablero solo se abre con cuenta, y puede encender el enlace después de leer que lo podrá ver cualquiera que lo tenga

#### Scenario: CA-108: al cambiarlo, el anterior deja de funcionar
- **GIVEN** un tablero abierto con el enlace
- **WHEN** el administrador confirma que lo cambia y se vuelve a cargar el tablero
- **THEN** el enlace anterior responde un 404 y el nuevo funciona

#### Scenario: CA-109: al apagarlo solo se ve con cuenta
- **GIVEN** un enlace encendido
- **WHEN** el administrador lo apaga
- **THEN** responde un 404, igual que uno que no existe, y las personas de la organización siguen viendo el tablero con su cuenta

#### Scenario: CA-158: al volver a encenderlo, la dirección es nueva
- **GIVEN** un enlace encendido, que el administrador apaga
- **WHEN** lo vuelve a encender y alguien abre la dirección antigua
- **THEN** responde un 404, y solo la dirección nueva abre el tablero

#### Scenario: RNF-03: cualquier persona de la organización lo comparte
- **GIVEN** un enlace encendido y una persona que no administra
- **WHEN** abre el tablero con su cuenta
- **THEN** puede copiar el enlace, pero si intenta cambiarlo o apagarlo directamente en el servidor recibe un 403

#### Scenario: RNF-03: los buscadores y otras webs no reciben el enlace
- **GIVEN** el tablero abierto con el enlace
- **WHEN** se revisa la respuesta del servidor
- **THEN** pide que no se indexe, que no se guarde en caché y que no se comunique la dirección a otras webs

#### Scenario: RNF-03: la clave no queda en los registros del servidor
- **GIVEN** el tablero con su enlace encendido
- **WHEN** alguien lo abre, o falla al abrirlo
- **THEN** los registros del servidor no contienen la clave

### Requirement: RNF-08: Usar HoldBy en el móvil
La app SHALL poder usarse a 360 px de ancho para consultar el tablero.

#### Scenario: RNF-08: el tablero funciona a 360 px
- **GIVEN** una pantalla de 360 px de ancho
- **WHEN** alguien filtra el tablero
- **THEN** puede hacerlo todo sin desplazarse hacia los lados
