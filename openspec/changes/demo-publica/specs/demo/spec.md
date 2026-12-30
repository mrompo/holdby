## ADDED Requirements

### Requirement: RF-44: Probar la demo sin registro
La app SHALL dejar probar la demo sin registro desde la portada, también en producción, con una guía. Cada demo se borra a las 24 horas. El registro de enlaces solo se borra al borrar una demo entera.

#### Scenario: CA-18: el recorrido principal sin crear cuenta
- **GIVEN** un visitante sin cuenta
- **WHEN** pulsa «Probar la demo» en la portada, crea un bloqueo como miembro, lo aprueba como líder, lo ve en el tablero como visitante y lo responde como la persona de Legal
- **THEN** el bloqueo queda «Resuelto» sin que nadie le haya pedido un nombre, un correo ni una contraseña

#### Scenario: CA-128: la guía acompaña sin obligar
- **GIVEN** una demo recién abierta
- **WHEN** el visitante completa un paso de la guía, en el orden que quiera
- **THEN** el paso se marca solo y se ve cuál es el siguiente; puede cerrar la guía y volver a abrirla sin perder lo hecho

#### Scenario: CA-133: a las 24 horas se borra
- **GIVEN** una demo abierta hace 24 horas de verdad, aunque se haya avanzado su fecha
- **WHEN** el visitante vuelve
- **THEN** ve que ha terminado y puede empezar otra; de la anterior no queda ningún dato

#### Scenario: RF-44: se sabe cuándo se borra
- **GIVEN** cualquier página de una demo, también su tablero
- **WHEN** alguien la abre
- **THEN** lee cuándo se borrará

#### Scenario: CA-151: se puede volver a la demo mientras dura
- **GIVEN** una demo abierta hace 12 horas, sin usarla desde entonces, y otra de la que se ha salido
- **WHEN** cada visitante vuelve a la portada con el mismo navegador
- **THEN** los dos ven «Volver a la demo», y al pulsarlo la encuentran como estaba, sin que se les pida entrar

#### Scenario: RF-44: solo vuelve a una demo el navegador que la abrió
- **GIVEN** una demo abierta
- **WHEN** otro navegador intenta volver a ella con una marca inventada o sacada de otra demo
- **THEN** no entra en ella, y la marca buena tiene al menos 128 bits al azar

### Requirement: RF-45: Demo de la entrega
La app SHALL dar una demo nueva, con sus propios datos de ejemplo, a quien entra con el usuario fijo de la entrega. Esos datos y esa contraseña se configuran en el servidor y no están en el repositorio. Es la única entrada que crea algo nuevo. Si su correo es el de una cuenta real, manda la cuenta real y ese usuario no abre ninguna demo.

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

#### Scenario: CA-164: el usuario fijo se configura con el correo de una cuenta real
- **GIVEN** una cuenta real, en el estado que esté, y un usuario fijo configurado después con su mismo correo
- **WHEN** alguien entra con ese correo, con la contraseña de la cuenta o con la del usuario fijo
- **THEN** con la de la cuenta, si está activada, entra como siempre en lo suyo, aunque sea la misma que la del usuario fijo; en cualquier otro caso ve el mismo mensaje que con un dato incorrecto; en ningún caso se abre una demo y el error de configuración queda registrado, sin contraseñas

#### Scenario: CA-165: se crea una cuenta real con el correo del usuario fijo
- **GIVEN** un usuario fijo configurado
- **WHEN** se crea después una cuenta real con su mismo correo, y alguien intenta entrar con la contraseña del usuario fijo, que no es la de la cuenta
- **THEN** la cuenta se crea como cualquier otra, sin ninguna pista; desde entonces esa contraseña da el mismo mensaje que un dato incorrecto, no se abre ninguna demo y el error queda registrado, sin contraseñas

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
