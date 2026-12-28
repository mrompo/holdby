## Purpose

Deja probar HoldBy entero en unos minutos, sin crear una cuenta, sin esperar días y sin tocar datos reales.

## ADDED Requirements

### Requirement: RF-44: Probar la demo sin registro
La app SHALL dar a cada visitante que abre la demo una organización de ejemplo propia, con datos inventados y una guía. En ella puede cambiar de papel, avanzar el tiempo y leer los correos. Se borra a las 24 horas. Los nombres y los correos de una demo no cuentan para las reglas de las organizaciones reales, ni al revés. La entrada, la consola del servidor y cualquier búsqueda por correo ignoran a las personas de una demo.

#### Scenario: CA-18: el recorrido principal sin crear cuenta
- **GIVEN** un visitante sin cuenta
- **WHEN** pulsa «Probar la demo» en la portada, crea un bloqueo como miembro, lo aprueba como líder, lo ve en el tablero como visitante y lo responde como la persona de Legal
- **THEN** el bloqueo queda «Resuelto» sin que nadie le haya pedido un nombre, un correo ni una contraseña

#### Scenario: CA-127: hay algo que ver desde el principio
- **GIVEN** una demo recién abierta
- **WHEN** se abren el panel y el tablero
- **THEN** hay dos proyectos con bloqueos «Por aprobar», «Esperando», «Con objeción», «Sin resolver» y «Resuelto»; las fechas se calculan desde ese día, así que nunca está todo vencido, y el enlace del tablero está encendido

#### Scenario: CA-128: la guía acompaña sin obligar
- **GIVEN** una demo recién abierta
- **WHEN** el visitante completa un paso de la guía, en el orden que quiera
- **THEN** el paso se marca solo y se ve cuál es el siguiente; puede cerrar la guía y volver a abrirla sin perder lo hecho

#### Scenario: CA-129: se cambia de papel y se ve lo de cada uno
- **GIVEN** una demo abierta
- **WHEN** el visitante elige entre administrar, liderar, suplir, ser miembro, responder desde Legal o mirar sin cuenta
- **THEN** ve y puede hacer lo mismo que esa persona con su cuenta, ni más ni menos, y siempre se lee qué papel tiene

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

#### Scenario: CA-133: a las 24 horas se borra
- **GIVEN** una demo abierta hace 24 horas de verdad, aunque se haya avanzado su fecha
- **WHEN** el visitante vuelve
- **THEN** ve que ha terminado y puede empezar otra; de la anterior no queda ningún dato

#### Scenario: RF-44: siempre se sabe que es una demo
- **GIVEN** cualquier página de una demo, también su tablero
- **WHEN** alguien la abre
- **THEN** lee que es una demo, que los bloqueos y las decisiones son inventados y cuándo se borra, y los buscadores no la indexan

#### Scenario: RF-44: una demo no ve otras organizaciones
- **GIVEN** dos demos y una organización real
- **WHEN** el visitante de una abre la dirección de un proyecto o de un bloqueo de las otras
- **THEN** recibe un 404

#### Scenario: CA-23: las acciones de la demo no existen fuera de ella
- **GIVEN** una organización que no es de demo
- **WHEN** se pide avanzar un día, cambiar de papel, ver la bandeja o borrar los datos directamente en el servidor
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

#### Scenario: CA-151: se puede volver a la demo mientras dura
- **GIVEN** una demo abierta hace 12 horas, sin usarla desde entonces, y otra de la que se ha salido
- **WHEN** cada visitante vuelve a la portada con el mismo navegador
- **THEN** los dos ven «Volver a la demo», y al pulsarlo la encuentran como estaba, sin que se les pida entrar

#### Scenario: RF-44: solo vuelve a una demo el navegador que la abrió
- **GIVEN** una demo abierta
- **WHEN** otro navegador intenta volver a ella con una marca inventada o sacada de otra demo
- **THEN** no entra en ella, y la marca buena tiene al menos 128 bits al azar

### Requirement: RF-45: Demo de la entrega
La app SHALL dar una demo nueva, con sus propios datos de ejemplo, a quien entra con el usuario fijo de la entrega. Esos datos y esa contraseña se configuran en el servidor y no están en el repositorio. Es la única entrada que crea algo nuevo.

#### Scenario: CA-134: cada entrada recibe su propia copia
- **GIVEN** el usuario fijo y los datos de la entrega configurados
- **WHEN** dos personas entran a la vez con ese usuario desde la página de entrada
- **THEN** cada una recibe una demo nueva con los datos de la entrega, y lo que hace una no lo ve la otra

#### Scenario: CA-135: los datos de la entrega solo se ven con su usuario
- **GIVEN** los datos de la entrega configurados
- **WHEN** un visitante abre la demo sin registro
- **THEN** recibe los datos públicos y nada de los de la entrega

#### Scenario: CA-136: el tablero de la entrega empieza sin enlace
- **GIVEN** una demo de la entrega recién abierta
- **WHEN** se mira su tablero
- **THEN** solo se abre desde dentro de la demo hasta que se encienda su enlace, y aun así no enseña nombres

#### Scenario: RF-45: sin datos de la entrega se usan los públicos
- **GIVEN** el usuario fijo configurado, pero sin sus datos o con un archivo que no vale
- **WHEN** alguien entra con él
- **THEN** recibe una demo con los datos públicos, y el fallo queda registrado sin copiar el contenido del archivo

#### Scenario: RF-45: sin configurar, el usuario fijo no existe
- **GIVEN** un servidor sin el usuario fijo configurado
- **WHEN** alguien intenta entrar con él
- **THEN** recibe el mismo mensaje que con cualquier correo sin cuenta

### Requirement: RNF-12: Abuso de la demo
La app SHALL limitar a 10 por hora las demos sin registro que se abren desde una misma dirección, y a 200 las que hay abiertas a la vez.

#### Scenario: CA-137: al pasar el límite se explica
- **GIVEN** una dirección desde la que se han abierto 10 demos en la última hora
- **WHEN** se intenta abrir otra
- **THEN** no se crea, se explica cuándo se podrá y las que ya estaban abiertas siguen funcionando

#### Scenario: CA-138: el límite no afecta a la entrega
- **GIVEN** cualquiera de los dos límites alcanzado
- **WHEN** alguien entra con el usuario fijo de la entrega
- **THEN** recibe su demo
