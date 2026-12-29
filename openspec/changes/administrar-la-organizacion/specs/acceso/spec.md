## ADDED Requirements

### Requirement: RF-04: Activar la cuenta
La app SHALL dar a quien crea una persona un enlace de un solo uso para que elija su contraseña, que quien lo da nunca ve. Caduca a los 7 días si nunca activó su cuenta, y a las 48 horas si ya la activó. Se puede regenerar, también si la olvida. Cada enlace dado, usado o anulado al recuperar la cuenta de HoldBy queda en un registro que solo crece, visible para los administradores de su organización.

#### Scenario: CA-59: con el enlace se elige contraseña y se entra
- **GIVEN** una persona recién creada y su enlace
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

#### Scenario: RF-04: una contraseña de más de 72 bytes se rechaza
- **GIVEN** una persona con un enlace que vale
- **WHEN** escribe una contraseña que ocupa más de 72 bytes, aunque tenga menos de 72 caracteres porque lleva acentos
- **THEN** no se activa, el error aparece junto a su campo y el enlace sigue valiendo; con 72 bytes justos se activa

#### Scenario: RF-04: una contraseña rellenada con espacios se rechaza
- **GIVEN** una persona con un enlace que vale
- **WHEN** escribe algo que solo llega a 12 caracteres con espacios, u otros que no se ven, al principio o al final, o que son solo eso
- **THEN** no se activa, el error aparece junto a su campo y el enlace sigue valiendo

#### Scenario: RF-04: la contraseña se guarda con sus espacios, tal como se escribe
- **GIVEN** una contraseña válida con espacios al principio o al final
- **WHEN** se activa la cuenta con ella
- **THEN** se entra escribiéndola igual, y no sin los espacios

#### Scenario: RF-04: con la sesión caducada, la activación dice que se vuelva a abrir el enlace
- **GIVEN** la página de activación abierta con una sesión que ya no vale
- **WHEN** se envía la contraseña
- **THEN** no se activa y una página en español dice que se vuelva a abrir el enlace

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

#### Scenario: RF-04: si la contraseña cambia mientras se entra con la anterior, no se abre sesión
- **GIVEN** una persona cuya contraseña se cambia, por consola o con un enlace
- **WHEN** alguien entra con la anterior y el cambio llega entre que se comprueba y se abre la sesión
- **THEN** no se abre sesión, y ve el mismo mensaje que con un dato incorrecto

#### Scenario: RF-04: si la cuenta se recupera antes de la entrada automática al activar, no se abre sesión
- **GIVEN** una persona que activa su cuenta con un enlace
- **WHEN** la contraseña se vuelve a cambiar antes de que se abra su sesión
- **THEN** no entra con la que acaba de guardar, y la app le pide entrar

#### Scenario: RF-04: la sesión de una cuenta sin contraseña se cierra cuando se le pone una
- **GIVEN** una persona sin contraseña que ha entrado con otro método
- **WHEN** se le pone una, como al recuperar su cuenta
- **THEN** esa sesión deja de valer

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

#### Scenario: RF-04: al migrar, quien ya tenía contraseña queda activado
- **GIVEN** una instalación con cuentas anteriores a la activación por enlace
- **WHEN** se actualiza la app
- **THEN** las que tenían contraseña siguen entrando y constan como activadas, y las demás no

#### Scenario: RF-04: sin activar la cuenta no se entra
- **GIVEN** una persona sin activar
- **WHEN** intenta entrar con su correo y cualquier contraseña
- **THEN** no entra y ve el mismo mensaje que con un dato incorrecto

## MODIFIED Requirements

### Requirement: RNF-01: Todo cerrado por defecto
La app SHALL pedir la cuenta en todas las páginas, salvo las que estén en una lista corta de páginas públicas.

#### Scenario: CA-41: tras entrar se llega a la página que se pidió
- **GIVEN** una persona sin entrar que abre una página con cuenta que puede ver
- **WHEN** la app le pide entrar y lo hace
- **THEN** llega a la página que había pedido

#### Scenario: RNF-01: solo son públicas las páginas de la lista
- **GIVEN** la portada, la entrada, la activación de la cuenta, la comprobación del servicio y el catálogo de componentes, que en producción no existe
- **WHEN** se abre sin cuenta cualquier otra página de la app
- **THEN** la app pide entrar

#### Scenario: RNF-01: sin permiso se explica en español
- **GIVEN** una persona que ha entrado
- **WHEN** abre una página que su cuenta no puede ver
- **THEN** recibe un 403 con una página en español y la forma de volver a la portada
