## MODIFIED Requirements

### Requirement: RF-18: Historial de cada bloqueo
La app SHALL guardar con cada cambio de un bloqueo quién lo hizo, qué cambió y cuándo, y enseñarlo solo a quien tiene un rol en el proyecto. La app no lo cambia ni lo borra, salvo al borrar una demo entera, y tampoco cambia la marca de demo de una organización.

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

#### Scenario: CA-141: al borrar una demo se borra su historial, y ningún otro
- **GIVEN** una demo que ha cumplido 24 horas y una organización real, las dos con historial y enlaces apuntados
- **WHEN** la app borra la demo
- **THEN** no queda nada de su historial ni de su registro de enlaces, y los de la organización real siguen igual; pedir lo mismo para una organización real se rechaza

#### Scenario: RF-18: la marca de demo no se cambia
- **GIVEN** una organización real y una demo
- **WHEN** se intenta marcar la real como demo, o quitar la marca a la demo, directamente en la base de datos con el usuario de la app
- **THEN** se rechaza y las dos siguen como estaban
