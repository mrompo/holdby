## Purpose

Deja probar HoldBy entero en unos minutos, sin crear una cuenta, sin esperar días y sin tocar datos reales.

## ADDED Requirements

### Requirement: RF-44: Demo de ejemplo
La app SHALL dar a quien abre la demo una organización de ejemplo propia, con datos inventados. En ella se cambia de papel, se avanza el tiempo y se leen los correos. Los nombres y los correos de una demo no cuentan para las reglas de las organizaciones reales, ni al revés, ni chocan entre demos. La entrada, la consola del servidor y cualquier búsqueda por correo ignoran a las personas de una demo. Quien administra HoldBy no las ve ni las toca. En una demo no se eligen contraseñas.

#### Scenario: CA-127: hay algo que ver desde el principio
- **GIVEN** una demo sin registro recién abierta
- **WHEN** se abren el panel y el tablero
- **THEN** hay dos proyectos con bloqueos «Por aprobar», «Esperando», «Con objeción», «Sin resolver» y «Resuelto»; las fechas se calculan desde ese día, así que nunca está todo vencido, y el enlace del tablero está encendido

#### Scenario: CA-129: se cambia de papel y se ve lo de cada uno
- **GIVEN** una demo abierta
- **WHEN** el visitante elige entre administrar, liderar, suplir, ser miembro, responder desde Legal o mirar sin cuenta
- **THEN** ve y puede hacer lo mismo que esa persona con su cuenta, ni más ni menos, y siempre se lee qué papel tiene

#### Scenario: CA-163: el papel de una persona desactivada no se puede elegir
- **GIVEN** una demo en la que el visitante ha desactivado a la persona de Legal
- **WHEN** abre la lista de papeles, o pide ese papel directamente en el servidor
- **THEN** lo ve en la lista, apagado y con el motivo, no puede elegirlo y la persona sigue desactivada

#### Scenario: RF-44: el papel es de quien lo tiene en ese momento
- **GIVEN** una demo en la que el visitante ha puesto a Harry a liderar «Tienda en línea»
- **WHEN** elige liderar
- **THEN** actúa como Harry, y lee su nombre junto al papel

#### Scenario: RF-44: un papel que nadie puede ocupar se ve apagado
- **GIVEN** una demo en la que el visitante ha dejado «Tienda en línea» sin suplente, o ha puesto en su lugar a una persona sin activar
- **WHEN** abre la lista de papeles, o pide suplir directamente en el servidor
- **THEN** lo ve apagado y con el motivo, y no puede elegirlo

#### Scenario: CA-130: avanzar un día mueve solo su demo
- **GIVEN** dos demos abiertas, una de ellas con un bloqueo que vence hoy
- **WHEN** el visitante de esa demo pulsa «Avanzar un día»
- **THEN** ve la fecha nueva, el bloqueo queda «Sin resolver» y los recordatorios y avisos de ese día están en la bandeja; la otra demo y las organizaciones reales no cambian

#### Scenario: RF-44: avanzar un día suma un día del calendario
- **GIVEN** una demo poco antes de la medianoche, la víspera de un cambio de hora en Madrid
- **WHEN** el visitante avanza un día
- **THEN** la fecha es el día siguiente del calendario de Madrid, sin saltarse ni repetir ninguno

#### Scenario: CA-131: los correos se leen dentro y nunca salen
- **GIVEN** una demo en la que se aprueba un bloqueo, o en la que se ha creado a una persona con un correo que existe
- **WHEN** la app tiene que enviarle un correo
- **THEN** aparece en la bandeja de la demo, con su destinatario y su enlace, y no se envía ninguno a internet

#### Scenario: CA-132: la administración se puede probar
- **GIVEN** una demo con el papel de administrar
- **WHEN** el visitante crea un área, una persona y un proyecto, y apaga el enlace del tablero
- **THEN** funciona como en una organización real, y al mirar sin cuenta ya no se ve el tablero; pero la persona nueva se queda «Sin activar» y su enlace explica que en la demo no se eligen contraseñas

#### Scenario: RF-44: siempre se sabe que es una demo
- **GIVEN** cualquier página de una demo, también su tablero
- **WHEN** alguien la abre
- **THEN** lee que es una demo, que los bloqueos y las decisiones son inventados, y los buscadores no la indexan

#### Scenario: RF-44: una demo no ve otras organizaciones
- **GIVEN** dos demos y una organización real
- **WHEN** el visitante de una abre la dirección de un proyecto o de un bloqueo de las otras
- **THEN** recibe un 404

#### Scenario: CA-23: las acciones de la demo no existen fuera de ella
- **GIVEN** una organización que no es de demo
- **WHEN** se pide avanzar un día, cambiar de papel o ver la bandeja directamente en el servidor
- **THEN** se rechaza y nada cambia

#### Scenario: RF-44: quien ya ha entrado no pierde su sesión
- **GIVEN** una persona que ha entrado con su cuenta
- **WHEN** abre la dirección de la demo
- **THEN** se le explica que antes tiene que salir, y sigue dentro de su cuenta

#### Scenario: CA-150: una demo no choca con lo real ni con otra demo
- **GIVEN** una organización real con una persona, y dos demos abiertas
- **WHEN** en una demo se crea a alguien con el correo de esa persona, y después una organización real crea a otra con un correo usado en una demo
- **THEN** las dos se crean, sin ninguna pista de que ese correo tenga cuenta, y la persona real sigue entrando con su contraseña en su organización; las dos demos se llaman igual y ninguna sale en la lista de quien administra HoldBy

#### Scenario: RF-44: la consola no encuentra a las personas de una demo
- **GIVEN** un correo que solo tienen personas de demos
- **WHEN** se ejecuta el comando de la primera cuenta con él, o alguien intenta entrar con él
- **THEN** el comando crea la cuenta como si el correo no existiera, y la entrada responde lo mismo que con un correo sin cuenta
