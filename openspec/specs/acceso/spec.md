# acceso Specification

## Purpose

Decide quién puede entrar en HoldBy y qué se ve sin cuenta.

## Requirements

### Requirement: RF-33: Entrar y salir con cuenta
La app SHALL dejar entrar con correo y contraseña desde la portada, y salir desde cualquier página con cuenta. La sesión se cierra tras 10 horas sin usar HoldBy.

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
- **GIVEN** una persona que ha entrado
- **WHEN** sale y vuelve a abrir una página con cuenta
- **THEN** la app le pide entrar

#### Scenario: RF-33: salir solo cierra ese equipo
- **GIVEN** una persona que ha entrado en dos equipos
- **WHEN** sale en uno
- **THEN** en el otro sigue dentro

#### Scenario: RF-33: la sesión se cierra tras 10 horas sin usarla
- **GIVEN** una persona que ha entrado
- **WHEN** vuelve a abrir una página a las 9 horas de la última, y otra vez pasadas más de 10
- **THEN** la primera vez sigue dentro y la segunda la app le pide entrar

#### Scenario: RF-33: quien ya ha entrado no vuelve a la entrada
- **GIVEN** una persona que ha entrado
- **WHEN** abre la página de entrada
- **THEN** llega a la misma página que al entrar

### Requirement: RNF-05: Contraseñas e intentos
La app SHALL guardar las contraseñas cifradas y frenar los intentos fallidos: cinco por minuto para el mismo correo desde la misma dirección de internet, y 30 por minuto desde la misma dirección con cualquier correo.

#### Scenario: CA-40: tras cinco fallos hay que esperar
- **GIVEN** cinco intentos fallidos en un minuto con el mismo correo
- **WHEN** se intenta de nuevo, aunque la contraseña sea la correcta
- **THEN** no se entra y se dice cuántos segundos faltan

#### Scenario: RNF-05: pasada la espera se puede entrar
- **GIVEN** una persona que ha tenido que esperar
- **WHEN** termina la espera y escribe bien sus datos
- **THEN** entra

#### Scenario: RNF-05: los fallos con un correo no frenan a otro
- **GIVEN** cinco intentos fallidos con un correo
- **WHEN** otra persona entra con el suyo desde la misma dirección
- **THEN** entra

#### Scenario: CA-69: muchos correos desde la misma dirección también se frenan
- **GIVEN** 30 intentos fallidos en un minuto desde la misma dirección, con correos distintos
- **WHEN** se intenta con otro correo desde ella, aunque los datos sean correctos
- **THEN** no se entra y se dice cuántos segundos faltan, y desde otra dirección sí se puede entrar

#### Scenario: RNF-05: la contraseña no se guarda como texto
- **GIVEN** una persona con contraseña
- **WHEN** se mira lo que hay guardado
- **THEN** no aparece la contraseña, solo su versión cifrada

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
- **WHEN** abre una página que su cuenta no puede ver, y que no es de otra organización
- **THEN** recibe un 403 con una página en español y la forma de volver a la portada

### Requirement: RF-35: Métodos de entrada
La app SHALL admitir varios métodos de entrada y ofrecer solo los activados. Todos llevan a la misma cuenta y ninguno crea cuentas nuevas. De momento solo existe el de correo y contraseña.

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
La app SHALL dar a quien crea una persona un enlace de un solo uso para que elija su contraseña, que quien lo da nunca ve. Caduca a los 7 días si nunca activó su cuenta, y a las 48 horas si ya la activó. Se puede regenerar. Recuperar una cuenta con él, no activarla por primera vez, anula los enlaces sin usar que dio. Cada enlace dado, usado o anulado por seguridad queda en un registro que solo crece y ven los administradores de su organización.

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

#### Scenario: RF-04: al recuperar la cuenta con un enlace se anulan los que dio
- **GIVEN** un administrador con la cuenta activada que ha dado enlaces aún sin usar, y otros enlaces que dieron otras cuentas
- **WHEN** elige una contraseña nueva con su enlace
- **THEN** entra, los enlaces que dio dejan de valer, los demás siguen valiendo y ninguna contraseña de sus destinatarios cambia

#### Scenario: RF-04: la primera activación no anula ningún enlace
- **GIVEN** una persona que nunca ha activado su cuenta y un enlace sin usar que consta como dado por ella
- **WHEN** activa su cuenta
- **THEN** ese enlace sigue valiendo y no se apunta ninguna anulación

#### Scenario: RF-04: cada enlace anulado al recuperar la cuenta con un enlace queda apuntado
- **GIVEN** un administrador con la cuenta activada y enlaces sin usar que dio a dos personas
- **WHEN** recupera su cuenta con un enlace
- **THEN** el registro apunta un anulado por cada uno, con la persona, la cuenta recuperada y cuándo

#### Scenario: RF-04: si la anulación no se puede apuntar, la cuenta no se recupera
- **GIVEN** un administrador con un enlace de recuperación y otro sin usar que él dio
- **WHEN** elige la contraseña nueva y el apunte de la anulación falla
- **THEN** su contraseña no cambia, los dos enlaces siguen valiendo y no se abre sesión

#### Scenario: RF-04: lo que se pide mientras se recupera la cuenta con un enlace no se aplica
- **GIVEN** una petición ya autenticada de un administrador, para dar un enlace o cambiar algo
- **WHEN** su contraseña se cambia con un enlace antes de que la petición llegue a aplicarse
- **THEN** recibe un 403 y no se da ningún enlace ni cambia nada

#### Scenario: RF-04: tras recuperar la cuenta se ve a quién hay que dar un enlace nuevo
- **GIVEN** un administrador que ha recuperado su cuenta y había dado enlaces aún sin usar a otras personas
- **WHEN** abre la lista de personas
- **THEN** cada una de ellas sale con «Enlace anulado», y al darle uno nuevo deja de salir así

#### Scenario: RF-04: sin activar la cuenta no se entra
- **GIVEN** una persona sin activar
- **WHEN** intenta entrar con su correo y cualquier contraseña
- **THEN** no entra y ve el mismo mensaje que con un dato incorrecto
