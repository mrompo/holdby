## MODIFIED Requirements

### Requirement: RF-03: Crear features
La app SHALL dejar que quien puede crear bloqueos en un proyecto cree y corrija sus features. Si una ya sale en el tablero, solo el líder o su suplente cambian su nombre. Solo el nombre es obligatorio; la fecha objetivo y el enlace a la herramienta de tareas son opcionales.

#### Scenario: CA-73: una feature se crea solo con su nombre
- **GIVEN** un miembro de un proyecto
- **WHEN** crea la feature «Pago con tarjeta» sin fecha ni enlace
- **THEN** aparece en la página del proyecto y se puede elegir al crear un bloqueo

#### Scenario: RF-03: una feature se crea sin salir del formulario del bloqueo
- **GIVEN** un miembro que está creando un bloqueo y ya ha escrito parte
- **WHEN** crea desde ahí una feature nueva
- **THEN** queda elegida en el bloqueo y no se pierde nada de lo escrito

#### Scenario: RF-03: dos features del mismo proyecto no se llaman igual
- **GIVEN** un proyecto con la feature «Pago con tarjeta»
- **WHEN** se intenta crear otra que se llama «pago con tarjeta», o cambiar el nombre de otra a ese
- **THEN** se rechaza y nada cambia, aunque otro proyecto sí puede tener la suya

#### Scenario: RF-03: dos features que se leen igual tampoco se llaman distinto
- **GIVEN** un proyecto con la feature «Pago con tarjeta»
- **WHEN** se intenta crear otra, o cambiar el nombre de otra, con ese nombre y dos espacios seguidos, un espacio duro, algo que no se ve o la tilde escrita aparte
- **THEN** se rechaza como si fuera el mismo nombre y nada cambia

#### Scenario: RNF-04: el enlace de una feature solo admite https
- **GIVEN** un miembro que crea o corrige una feature
- **WHEN** escribe un enlace que no empieza por «https://»
- **THEN** se rechaza, el error aparece junto al campo y nada cambia

#### Scenario: RF-03: sin permiso en el proyecto no se crean features
- **GIVEN** una persona de la organización sin rol en el proyecto y otra de otra organización
- **WHEN** cada una intenta crear o corregir una feature directamente en el servidor
- **THEN** la primera recibe un 403, la segunda un 404 y nada cambia

#### Scenario: RNF-04: el nombre y el enlace de una feature tienen un máximo
- **GIVEN** un miembro que crea o corrige una feature
- **WHEN** pasa de 512 caracteres en el nombre o de 2048 en el enlace
- **THEN** se rechaza, el error aparece junto al campo con el máximo, se conserva lo escrito y nada cambia

#### Scenario: RF-03: la fecha objetivo puede haber pasado
- **GIVEN** un miembro que crea o corrige una feature
- **WHEN** escribe una fecha objetivo anterior a hoy
- **THEN** se guarda; solo se rechaza lo que no es una fecha

#### Scenario: RF-03: no se corrige una feature sobre datos que ya no son los últimos
- **GIVEN** una feature abierta por dos personas
- **WHEN** una la cambia y después la otra envía una corrección distinta
- **THEN** la segunda recibe un 409 que explica qué ha pasado y cómo está ahora, conserva lo que había escrito y la feature no cambia; si lo que envía es justo lo que ya está guardado, se da por guardado y nada cambia

#### Scenario: CA-149: un cambio de nombre no publica nada sin permiso
- **GIVEN** una feature con un bloqueo en el tablero
- **WHEN** un miembro intenta cambiar su nombre, y después lo hace el líder
- **THEN** al miembro se le rechaza y se le explica por qué, y con el líder el tablero enseña el nombre nuevo

#### Scenario: RF-03: cambiar el nombre a la vez que se aprueba no publica nada que el líder no viera
- **GIVEN** una feature sin bloqueos en el tablero y un bloqueo suyo por aprobar
- **WHEN** un miembro cambia su nombre a la vez que el líder lo aprueba
- **THEN** o el líder recibe un 409 y ve el nombre nuevo, o al miembro se le rechaza el cambio porque ya está en el tablero
