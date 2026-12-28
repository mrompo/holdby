## MODIFIED Requirements

### Requirement: RNF-01: Todo cerrado por defecto
La app SHALL pedir la cuenta en todas las páginas, salvo las que estén en una lista corta de páginas públicas.

#### Scenario: CA-41: tras entrar se llega a la página que se pidió
- **GIVEN** una persona sin entrar que abre una página con cuenta
- **WHEN** la app le pide entrar y lo hace
- **THEN** llega a la página que había pedido

#### Scenario: RNF-01: solo son públicas las páginas de la lista
- **GIVEN** la portada, la entrada, la activación de la cuenta, el tablero con su enlace encendido, el inicio de la demo, la comprobación del servicio y el catálogo de componentes, que en producción no existe
- **WHEN** se abre sin cuenta cualquier otra página de la app
- **THEN** la app pide entrar

### Requirement: RF-33: Entrar y salir con cuenta
La app SHALL dejar entrar con correo y contraseña desde la portada, y salir desde cualquier página con cuenta. La sesión se cierra tras 10 horas sin usar HoldBy. En una demo la sesión dura lo que la demo y, desde el mismo navegador, se puede volver aunque se haya salido.

#### Scenario: CA-68: la portada lleva a la entrada o a tu página
- **GIVEN** la portada
- **WHEN** la abre alguien que no ha entrado y alguien que sí
- **THEN** el primero ve «Entrar», que lleva a la página de entrada, y el segundo «Abrir HoldBy», que lleva a la misma página que al entrar

#### Scenario: CA-37: con los datos correctos se llega a «Mis proyectos»
- **GIVEN** una persona con cuenta que no está en ningún proyecto
- **WHEN** escribe su correo y su contraseña
- **THEN** entra y ve «Mis proyectos»

#### Scenario: CA-38: un dato incorrecto no dice cuál falla
- **GIVEN** un correo sin cuenta, o uno con cuenta y otra contraseña
- **WHEN** se intenta entrar
- **THEN** no se entra y el mensaje es el mismo en los dos casos

#### Scenario: RF-33: la entrada dice qué hacer si no se puede entrar
- **GIVEN** la página de entrada
- **WHEN** se abre
- **THEN** dice que, quien haya olvidado su contraseña o no la tenga, pida un enlace a quien administra su organización

#### Scenario: RF-33: el correo vale con mayúsculas o espacios alrededor
- **GIVEN** una persona con cuenta
- **WHEN** escribe su correo con otras mayúsculas o con un espacio al final, y bien su contraseña
- **THEN** entra

#### Scenario: RF-33: lo que falta se avisa junto a su campo
- **GIVEN** la página de entrada
- **WHEN** se envía sin correo o sin contraseña
- **THEN** no se entra y el error aparece en el campo vacío

#### Scenario: CA-39: al salir hay que volver a entrar
- **GIVEN** una persona que ha entrado en su organización
- **WHEN** sale y vuelve a abrir una página con cuenta
- **THEN** la app le pide entrar

#### Scenario: RF-33: salir solo cierra ese equipo
- **GIVEN** una persona que ha entrado en dos equipos
- **WHEN** sale en uno
- **THEN** en el otro sigue dentro

#### Scenario: RF-33: la sesión se cierra tras 10 horas sin usarla
- **GIVEN** una persona que ha entrado en su organización
- **WHEN** vuelve a abrir una página a las 9 horas de la última, y otra vez pasadas más de 10
- **THEN** la primera vez sigue dentro y la segunda la app le pide entrar

#### Scenario: RF-33: quien ya ha entrado no vuelve a la entrada
- **GIVEN** una persona que ha entrado
- **WHEN** abre la página de entrada
- **THEN** llega a la misma página que al entrar

### Requirement: RF-35: Métodos de entrada
La app SHALL admitir varios métodos de entrada y ofrecer solo los activados. Todos llevan a la misma cuenta y ninguno crea cuentas nuevas. La única excepción es el usuario fijo de la entrega, que recibe una demo con sus propias cuentas (RF-45). De momento solo existe el de correo y contraseña.

#### Scenario: CA-48: solo se ofrecen los métodos activados
- **GIVEN** dos métodos de entrada y solo uno activado
- **WHEN** alguien abre la página de entrada
- **THEN** ve el activado y no el otro

#### Scenario: RF-35: un método sin activar se rechaza
- **GIVEN** un método de entrada sin activar
- **WHEN** alguien intenta usarlo directamente en el servidor
- **THEN** recibe un 404 y no entra

#### Scenario: CA-49: con cualquier método se llega a la misma cuenta
- **GIVEN** una persona con cuenta y dos métodos activados
- **WHEN** entra con cada uno de ellos
- **THEN** llega las dos veces a su misma cuenta

#### Scenario: CA-50: quien no tiene cuenta no entra con ningún método
- **GIVEN** alguien a quien el método reconoce, pero que no tiene cuenta en HoldBy
- **WHEN** intenta entrar
- **THEN** no entra, no se crea ninguna cuenta y se le dice que la pida a quien administra su organización

#### Scenario: RF-35: la app no arranca con un método que no existe
- **GIVEN** una configuración sin métodos de entrada, o con uno que no existe
- **WHEN** se intenta arrancar la app
- **THEN** no arranca y el error dice qué métodos hay

### Requirement: RF-04: Activar la cuenta
La app SHALL dar a quien crea una persona un enlace de un solo uso para que esa persona elija su contraseña. Caduca a los 7 días si la persona nunca ha activado su cuenta, y a las 48 horas si ya la activó alguna vez. El enlace se puede regenerar si se pierde, si caduca o si la persona olvida su contraseña. Quien lo da nunca elige ni ve la contraseña. Cada enlace que se da y cada uso de uno quedan en un registro que solo crece, y los administradores de esa organización lo ven; solo se borra al borrar una demo entera. En una demo no se eligen contraseñas.

#### Scenario: CA-59: con el enlace se elige contraseña y se entra
- **GIVEN** una persona recién creada en una organización real y su enlace
- **WHEN** lo abre, escribe una contraseña de 12 caracteres o más y la repite
- **THEN** entra en HoldBy, y desde entonces puede entrar con su correo y esa contraseña

#### Scenario: RF-04: el primer enlace vale siete días y el de recuperación, 48 horas
- **GIVEN** una persona que nunca ha activado su cuenta y otra que ya la activó, cada una con un enlace recién dado
- **WHEN** pasan 48 horas y después 7 días
- **THEN** el de la segunda deja de valer a las 48 horas y el de la primera sigue valiendo hasta que pasan los 7 días

#### Scenario: RF-04: el enlace se da con un mensaje listo para copiar
- **GIVEN** quien gestiona a una persona
- **WHEN** crea a la persona o regenera su enlace
- **THEN** ve un mensaje ya redactado, con el enlace, para qué sirve y hasta cuándo vale, y puede copiarlo entero

#### Scenario: RF-04: una contraseña corta o mal repetida se rechaza
- **GIVEN** una persona con un enlace que vale
- **WHEN** escribe una contraseña de 11 caracteres, o la repite distinta
- **THEN** no se activa, el error aparece junto a su campo y el enlace sigue valiendo

#### Scenario: RF-04: una contraseña fácil de adivinar se rechaza
- **GIVEN** una persona con un enlace que vale
- **WHEN** escribe una de las contraseñas más comunes, o su propio nombre o correo, aunque cambien las mayúsculas
- **THEN** no se activa, el error explica por qué junto al campo y el enlace sigue valiendo

#### Scenario: CA-66: con otra cuenta abierta hay que salir antes
- **GIVEN** un administrador que ha entrado y el enlace de otra persona
- **WHEN** abre el enlace en el mismo navegador, o envía una contraseña directamente al servidor
- **THEN** ve para quién es el enlace y que antes tiene que salir, no se cambia ninguna contraseña y el enlace sigue valiendo

#### Scenario: CA-60: un enlace que ya no vale no activa nada
- **GIVEN** un enlace usado, caducado, sustituido por otro o inventado
- **WHEN** se abre o se envía con una contraseña
- **THEN** no cambia ninguna cuenta y se ve el mismo mensaje en todos los casos: pedir otro a quien administra

#### Scenario: RF-04: abrir el enlace no lo gasta
- **GIVEN** un enlace que vale
- **WHEN** se abre sin enviar la contraseña, como hace una vista previa de un chat
- **THEN** sigue valiendo

#### Scenario: RF-04: al regenerar el enlace, el anterior deja de valer
- **GIVEN** una persona con un enlace sin usar, haya activado ya su cuenta o no
- **WHEN** quien la gestiona lo regenera
- **THEN** recibe uno nuevo, con el plazo que le corresponde, y el anterior ya no sirve

#### Scenario: CA-64: quien olvida su contraseña elige otra
- **GIVEN** una persona con la cuenta activada, que tiene la app abierta en otro equipo, y un enlace regenerado para ella
- **WHEN** lo abre y elige una contraseña nueva
- **THEN** entra, su contraseña anterior deja de valer y en el otro equipo tiene que volver a entrar

#### Scenario: RF-04: regenerar el enlace no cambia la contraseña
- **GIVEN** una persona con la cuenta activada
- **WHEN** el administrador regenera su enlace y ella no lo usa
- **THEN** sigue entrando con la contraseña que tenía

#### Scenario: RF-04: se sabe quién dio el último enlace
- **GIVEN** una organización con dos administradores
- **WHEN** uno regenera el enlace de una persona
- **THEN** el otro ve en esa persona quién lo dio y cuándo, pero no el enlace

#### Scenario: RF-04: se ve quién está sin activar y desde cuándo
- **GIVEN** una persona recién creada, otra que se volvió a activar después de desactivarla y no ha usado su enlace, y otra activada
- **WHEN** el administrador abre la lista de personas
- **THEN** las dos primeras salen como «Sin activar», cada una con la fecha desde la que lo está, y la tercera no

#### Scenario: RF-04: dar y usar enlaces deja un rastro que no se pierde
- **GIVEN** una organización con dos administradores
- **WHEN** quien administra HoldBy regenera el enlace de uno, alguien lo usa y después se vuelve a regenerar el enlace de esa persona
- **THEN** los administradores ven en orden cada enlace, con quién lo dio y cuándo, y cuándo se usó, sin ver ningún enlace; lo anterior no se sustituye

#### Scenario: RF-04: el registro de enlaces no se cambia ni se borra
- **GIVEN** un enlace ya apuntado en el registro
- **WHEN** se intenta cambiar o borrar su apunte, también directamente en la base de datos con el usuario de la app
- **THEN** se rechaza y sigue igual

#### Scenario: RF-04: sin activar la cuenta no se entra
- **GIVEN** una persona sin activar
- **WHEN** intenta entrar con su correo y cualquier contraseña
- **THEN** no entra y ve el mismo mensaje que con un dato incorrecto
