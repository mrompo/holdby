## ADDED Requirements

### Requirement: RF-04: Activar la cuenta
La app SHALL dar a quien crea una persona un enlace de un solo uso, que caduca a las 48 horas, para que esa persona elija su contraseña. El enlace se puede regenerar si se pierde, si caduca o si la persona olvida su contraseña. Quien lo da nunca elige ni ve la contraseña. Cada enlace que se da y cada uso de uno quedan en un registro que solo crece, y los administradores de esa organización lo ven.

#### Scenario: CA-59: con el enlace se elige contraseña y se entra
- **GIVEN** una persona recién creada y su enlace
- **WHEN** lo abre, escribe una contraseña de 12 caracteres o más y la repite
- **THEN** entra en HoldBy, y desde entonces puede entrar con su correo y esa contraseña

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
- **THEN** recibe uno nuevo que vale 48 horas y el anterior ya no sirve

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

## MODIFIED Requirements

### Requirement: RNF-01: Todo cerrado por defecto
La app SHALL pedir la cuenta en todas las páginas, salvo las que estén en una lista corta de páginas públicas.

#### Scenario: CA-41: tras entrar se llega a la página que se pidió
- **GIVEN** una persona sin entrar que abre una página con cuenta
- **WHEN** la app le pide entrar y lo hace
- **THEN** llega a la página que había pedido

#### Scenario: RNF-01: solo son públicas las páginas de la lista
- **GIVEN** la portada, la entrada, la activación de la cuenta, la comprobación del servicio y el catálogo de componentes, que en producción no existe
- **WHEN** se abre sin cuenta cualquier otra página de la app
- **THEN** la app pide entrar
