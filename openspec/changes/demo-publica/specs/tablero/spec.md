## MODIFIED Requirements

### Requirement: RNF-03: El enlace del tablero
La app SHALL dejar que el administrador de la organización encienda, cambie y apague el enlace que abre el tablero sin cuenta. Empieza apagado, salvo en la demo, donde está encendido para ver el recorrido; en la de la entrega empieza apagado. Su clave tiene al menos 128 bits. Cada vez que se enciende tiene una clave nueva, y las anteriores no vuelven a valer.

#### Scenario: CA-107: el enlace empieza apagado
- **GIVEN** una organización real nueva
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
