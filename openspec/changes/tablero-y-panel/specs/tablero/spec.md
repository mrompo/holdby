## Purpose

Enseña a toda la organización qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

## ADDED Requirements

### Requirement: RF-17: Tablero de la organización
La app SHALL enseñar en un tablero de solo lectura los bloqueos aprobados de una organización a cualquiera de sus personas y a quien tenga su enlace. Enseña áreas, nunca personas, y solo textos que haya aprobado un líder. La feature y el área son las de la última aprobación, y también filtran por ellas. El área cambia además cuando el líder la cambia en un bloqueo que espera.

#### Scenario: CA-101: se entiende un bloqueo sin conocer el proyecto
- **GIVEN** un bloqueo «Esperando»
- **WHEN** alguien abre el tablero con el enlace, sin cuenta
- **THEN** ve el resumen, qué pasa si no llega, el área, el proyecto, la feature, el estado, la fecha límite y los días naturales desde que se aprobó por primera vez, y nada más del bloqueo

#### Scenario: CA-10: el tablero no envía nombres
- **GIVEN** el tablero abierto sin cuenta
- **WHEN** se revisa todo lo que envía el servidor
- **THEN** no contiene el nombre ni el correo de quien creó, aprobó, respondió o tiene que responder ningún bloqueo

#### Scenario: CA-21: el tablero sin menús del equipo
- **GIVEN** un visitante sin cuenta
- **WHEN** abre el tablero
- **THEN** no ve los menús del equipo ni cuántos bloqueos hay por aprobar

#### Scenario: CA-102: el líder ve cómo quedará en el tablero
- **GIVEN** un bloqueo «Por aprobar»
- **WHEN** el líder prepara la aprobación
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
- **WHEN** alguien abre el tablero, con cuenta o sin ella
- **THEN** no aparece ni se cuenta

#### Scenario: RF-17: lo cancelado o descartado sale del tablero
- **GIVEN** un bloqueo que está en el tablero
- **WHEN** el líder lo cancela o lo descarta
- **THEN** deja de verse en el tablero

#### Scenario: CA-104: se filtra por área, proyecto y feature
- **GIVEN** un tablero con bloqueos de varias áreas y proyectos
- **WHEN** se elige un área y un proyecto
- **THEN** solo se ven los que cumplen las dos cosas, y la dirección guarda los filtros para compartirlos

#### Scenario: RF-17: lo más urgente va primero
- **GIVEN** un tablero sin nada fuera de plazo, con bloqueos en espera, en revisión y resueltos
- **WHEN** se abre
- **THEN** primero están los que esperan, por fecha límite; después los que están en revisión, y al final los resueltos

#### Scenario: RF-17: un tablero vacío lo explica
- **GIVEN** una organización sin bloqueos aprobados, o unos filtros sin resultados
- **WHEN** se abre el tablero
- **THEN** en el primer caso dice que no hay nada parado, y en el segundo ofrece quitar los filtros

#### Scenario: CA-105: con cuenta se ve el tablero de la propia organización
- **GIVEN** una persona sin proyectos y otra de otra organización
- **WHEN** cada una abre el tablero desde el menú
- **THEN** ve el de su organización y ningún dato de la otra

### Requirement: RF-20: Resueltos durante siete días
La app SHALL mantener en el tablero un bloqueo resuelto durante siete días naturales, sin enseñar la respuesta.

#### Scenario: CA-106: lo resuelto se ve siete días
- **GIVEN** un bloqueo resuelto el día 1
- **WHEN** se abre el tablero el día 8 y el día 9, en la hora de Madrid
- **THEN** el día 8 se ve como «Resuelto», con su fecha y sin la respuesta, y el día 9 ya no aparece, pero el equipo lo sigue viendo en el proyecto

### Requirement: RNF-03: El enlace del tablero
La app SHALL dejar que el administrador de la organización encienda, cambie y apague el enlace que abre el tablero sin cuenta. Empieza apagado. Su clave tiene al menos 128 bits.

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
La app SHALL poder usarse a 360 px de ancho para consultar el tablero y responder.

#### Scenario: RNF-08: el tablero y la petición funcionan a 360 px
- **GIVEN** una pantalla de 360 px de ancho
- **WHEN** alguien filtra el tablero, y la persona elegida responde su petición
- **THEN** puede hacerlo todo sin desplazarse hacia los lados
