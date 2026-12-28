## ADDED Requirements

### Requirement: RF-18: Panel del proyecto
La app SHALL enseñar a quien tiene un rol en un proyecto todos sus bloqueos por estado, y de cada uno su detalle y su historial.

#### Scenario: CA-110: el panel empieza por lo que hay que hacer
- **GIVEN** un proyecto con bloqueos por aprobar, devueltos, con objeción, esperando y terminados
- **WHEN** alguien de su equipo abre el panel
- **THEN** ve primero los que están por aprobar, devueltos o con objeción, después los que esperan, con su persona y su fecha, y aparte los terminados

#### Scenario: CA-111: cada persona ve solo las acciones que puede hacer
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** lo abren el líder y un miembro que no lo creó
- **THEN** el líder ve aprobar, corregir, devolver, descartar y cancelar, y el miembro solo el detalle y el historial

#### Scenario: RF-18: se filtra por feature y por estado
- **GIVEN** un panel con bloqueos de varias features
- **WHEN** se elige una feature y un estado
- **THEN** solo se ven los que cumplen las dos cosas, y si no hay ninguno se ofrece quitar los filtros

#### Scenario: RF-18: el panel señala lo que espera a una cuenta desactivada
- **GIVEN** un bloqueo «Esperando» a una persona cuya cuenta se ha desactivado
- **WHEN** alguien del equipo abre el panel
- **THEN** lo ve señalado como pendiente de elegir a otra persona
