## MODIFIED Requirements

### Requirement: RF-18: Panel del proyecto
La app SHALL enseñar a quien tiene un rol en un proyecto todos sus bloqueos por estado, y de cada uno su detalle y su historial, que nadie puede cambiar. Solo se borra al borrar una demo entera.

#### Scenario: CA-110: el panel empieza por lo que hay que hacer
- **GIVEN** un proyecto con bloqueos en todos los estados
- **WHEN** alguien de su equipo abre el panel
- **THEN** ve primero los que están por revisar; después los demás «Fuera de plazo», los que más días llevan delante; después los que están por aprobar, devueltos o con objeción; después los que esperan, con su persona y su fecha, y aparte los terminados

#### Scenario: CA-111: cada persona ve solo las acciones que puede hacer
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** lo abren el líder y un miembro que no lo creó
- **THEN** el líder ve aprobar, corregir, devolver, descartar y cancelar, y el miembro solo el detalle y el historial

#### Scenario: CA-24: cada cambio deja un evento
- **GIVEN** un bloqueo
- **WHEN** se crea, se corrige, se aprueba, cambia de persona o de fecha, se responde o cambia de estado por cualquier otra acción
- **THEN** su historial dice quién, qué y cuándo, con el motivo si lo hay; si el evento no se puede guardar, el bloqueo tampoco cambia

#### Scenario: RF-18: el historial no se cambia ni se borra
- **GIVEN** un evento del historial
- **WHEN** se intenta cambiar o borrar, también directamente en la base de datos con el usuario de la app
- **THEN** se rechaza y sigue igual

#### Scenario: RF-18: se filtra por feature y por estado
- **GIVEN** un panel con bloqueos de varias features
- **WHEN** se elige una feature y un estado
- **THEN** solo se ven los que cumplen las dos cosas, y si no hay ninguno se ofrece quitar los filtros

#### Scenario: CA-141: al borrar una demo se borra su historial, y ningún otro
- **GIVEN** una demo que ha cumplido 24 horas y una organización real, las dos con historial y enlaces apuntados
- **WHEN** la app borra la demo
- **THEN** no queda nada de su historial ni de su registro de enlaces, y los de la organización real siguen igual; pedir lo mismo para una organización real se rechaza
