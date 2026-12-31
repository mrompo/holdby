# administracion Specification

## Purpose

Decide quién crea las organizaciones, sus áreas y sus personas, y qué puede gestionar cada administrador.

## Requirements

### Requirement: RF-36: Organizaciones
La app SHALL dejar que quien administra HoldBy cree organizaciones, cada una con su primer administrador, y corrija su nombre. No pertenece a ninguna: de cada una solo ve su nombre y sus administradores, y puede regenerar el enlace de estos y corregir el correo del primero mientras no haya activado su cuenta. Nunca ve sus áreas, sus demás personas ni sus proyectos, y «Mis proyectos» no es una página suya. Los nombres de las organizaciones y de las personas tienen 100 caracteres como máximo.

#### Scenario: CA-51: una organización se crea con su primer administrador
- **GIVEN** alguien que administra HoldBy
- **WHEN** crea una organización con su nombre y con el nombre y el correo de quien la administrará
- **THEN** la ve en la lista y recibe el enlace para que esa persona active su cuenta

#### Scenario: RF-36: una organización no se crea sin administrador
- **GIVEN** alguien que administra HoldBy
- **WHEN** crea una organización sin decir quién la administrará, o con un correo que ya tiene cuenta
- **THEN** se rechaza, el error aparece junto a su campo y no se crea ni la organización ni la persona

#### Scenario: RF-36: dos organizaciones no se llaman igual
- **GIVEN** una organización «Tienda Norte»
- **WHEN** se intenta crear otra que se llama «tienda norte», o cambiar el nombre de otra a ese
- **THEN** se rechaza y nada cambia

#### Scenario: RF-36: quien administra HoldBy llega a las organizaciones
- **GIVEN** alguien que administra HoldBy
- **WHEN** entra sin haber pedido otra página
- **THEN** ve la lista de organizaciones, con el nombre de cada una y el nombre y el correo de sus administradores, y nada más de lo que hay dentro

#### Scenario: RF-36: un nombre de más de 100 caracteres se rechaza
- **GIVEN** alguien que administra HoldBy
- **WHEN** crea una organización, o cambia su nombre, con un nombre de organización o de persona de más de 100 caracteres
- **THEN** se rechaza junto a su campo y nada cambia

#### Scenario: RF-36: quien administra HoldBy pidió «Mis proyectos» antes de entrar y llega a las organizaciones
- **GIVEN** alguien que administra HoldBy, sin entrar, que abre «Mis proyectos» o la página de un proyecto
- **WHEN** entra
- **THEN** llega a la lista de organizaciones

#### Scenario: RF-36: dos cambios a la vez no se pisan
- **GIVEN** dos personas que administran HoldBy, con la misma lista de organizaciones abierta
- **WHEN** una cambia el nombre de una organización, o corrige el correo de su primer administrador, y después la otra envía un valor distinto para lo mismo
- **THEN** la segunda recibe un 409 que explica que ha cambiado mientras tanto, y no se guarda nada ni se da otro enlace

#### Scenario: CA-65: quien administra HoldBy regenera el enlace de un administrador
- **GIVEN** el administrador de una organización, haya activado ya su cuenta o no
- **WHEN** quien administra HoldBy regenera su enlace
- **THEN** recibe uno nuevo, con el plazo que le corresponde (RF-04), el anterior deja de valer y los administradores de esa organización ven quién lo dio y cuándo

#### Scenario: CA-160: quien administra HoldBy corrige el correo del primer administrador
- **GIVEN** una organización cuyo primer administrador no ha activado nunca su cuenta, con el correo mal escrito
- **WHEN** quien administra HoldBy lo corrige
- **THEN** dejan de valer sus enlaces anteriores, recibe uno nuevo para ese correo, con su plazo (RF-04), y el registro apunta quién lo corrigió y cuándo; si el correo nuevo ya tiene cuenta, se rechaza y nada cambia

#### Scenario: CA-160: guardar el mismo correo no cambia el enlace ni apunta nada
- **GIVEN** un primer administrador sin activar
- **WHEN** quien administra HoldBy guarda el correo que ya tiene, aunque cambien las mayúsculas
- **THEN** se rechaza, se le dice que para darle otro enlace lo regenere, y no cambia ni se apunta nada

#### Scenario: RF-36: si el primer administrador dejó de serlo, no se corrige su correo
- **GIVEN** un primer administrador sin activar que ya no administra su organización
- **WHEN** quien administra HoldBy intenta cambiar su correo directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-161: activada la cuenta, ya no se corrige
- **GIVEN** un primer administrador que ha activado su cuenta, aunque se desactivara después
- **WHEN** quien administra HoldBy intenta cambiar su correo directamente en el servidor
- **THEN** se rechaza y no cambia ni el correo ni ningún enlace

#### Scenario: RF-36: quien administra HoldBy no corrige el correo de otro administrador
- **GIVEN** una organización con el primer administrador activado y un segundo administrador sin activar
- **WHEN** quien administra HoldBy intenta cambiar el correo del segundo directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: RF-36: quien administra HoldBy no regenera otros enlaces
- **GIVEN** una persona que no administra su organización, o que ha dejado de hacerlo
- **WHEN** quien administra HoldBy intenta regenerar su enlace directamente en el servidor
- **THEN** recibe un 403, y el enlace que le hubiera dado un administrador de su organización sigue valiendo

#### Scenario: CA-52: quien administra HoldBy no gestiona lo de dentro
- **GIVEN** alguien que administra HoldBy
- **WHEN** abre las áreas, las personas o «Mis proyectos», o envía un cambio directamente al servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-154: quien administra una organización no ve las demás
- **GIVEN** el administrador de una organización
- **WHEN** abre la lista de organizaciones, o intenta crear una o cambiar su nombre directamente en el servidor
- **THEN** recibe un 403, no ve ningún nombre ni correo de otra y nada cambia

### Requirement: RF-37: Primera cuenta
La app SHALL permitir crear desde la consola del servidor una cuenta que administra HoldBy, porque al instalarla nadie puede entrar todavía, y ponerle una contraseña nueva si se olvida. La contraseña cumple las mismas reglas que al activar una cuenta, y el comando solo la pide si puede ocultarla. Recuperar una cuenta anula los enlaces sin usar que dio. Los datos de ejemplo, que llevan una contraseña pública, solo se cargan en local y en pruebas.

#### Scenario: CA-53: la primera cuenta se crea desde la consola
- **GIVEN** una instalación sin ninguna cuenta
- **WHEN** se ejecuta el comando y se escriben el nombre, el correo y la contraseña
- **THEN** esa persona puede entrar y crear organizaciones, y la contraseña no se ha visto en la pantalla

#### Scenario: CA-67: quien administra HoldBy recupera su cuenta desde la consola
- **GIVEN** alguien que administra HoldBy, ha olvidado su contraseña y tiene la app abierta en otro equipo
- **WHEN** se ejecuta el comando con su correo, se confirma y se escribe una contraseña nueva
- **THEN** entra con la nueva, la anterior deja de valer y en el otro equipo tiene que volver a entrar

#### Scenario: RF-37: recuperar la cuenta anula los enlaces sin usar que dio
- **GIVEN** una cuenta que administra HoldBy y que ha dado enlaces aún sin usar
- **WHEN** se le pone una contraseña nueva desde la consola
- **THEN** esos enlaces dejan de valer, los que dio otra cuenta siguen valiendo y ninguna contraseña de sus destinatarios cambia

#### Scenario: RF-37: cada enlace anulado al recuperar la cuenta queda apuntado
- **GIVEN** una cuenta que administra HoldBy con enlaces sin usar para personas de varias organizaciones
- **WHEN** se le pone una contraseña nueva desde la consola
- **THEN** el registro apunta un anulado por cada enlace, con su organización, la persona, la cuenta recuperada y cuándo

#### Scenario: RF-37: si la anulación no se puede apuntar, no se cambia nada
- **GIVEN** una cuenta que administra HoldBy con un enlace sin usar
- **WHEN** se recupera y el apunte falla
- **THEN** la contraseña no cambia y el enlace sigue valiendo

#### Scenario: CA-53: sin un terminal que oculte la contraseña, el comando no la pide
- **GIVEN** la consola sin terminal, como con `docker exec -i`
- **WHEN** se ejecuta el comando
- **THEN** se niega, explica cómo ejecutarlo y no crea ni cambia ninguna cuenta

#### Scenario: RF-37: sin confirmar, el comando no cambia nada
- **GIVEN** alguien que administra HoldBy
- **WHEN** se ejecuta el comando con su correo y no se confirma
- **THEN** su contraseña, sus sesiones y los enlaces que dio siguen igual

#### Scenario: RF-37: el comando rechaza el correo de una organización
- **GIVEN** una persona de una organización
- **WHEN** se ejecuta el comando con su correo
- **THEN** se rechaza con un error y su cuenta no cambia

#### Scenario: RF-37: el comando rechaza una contraseña de más de 72 bytes
- **GIVEN** el comando de la primera cuenta
- **WHEN** se escribe una contraseña que ocupa más de 72 bytes, aunque tenga menos de 72 caracteres porque lleva acentos
- **THEN** la consola lo avisa y no se crea ni se cambia ninguna cuenta; con 72 bytes justos se acepta

#### Scenario: RF-37: el comando rechaza una contraseña rellenada con espacios
- **GIVEN** el comando de la primera cuenta
- **WHEN** se escribe una contraseña que solo llega a 12 caracteres con los espacios de sus extremos
- **THEN** la consola lo avisa y no se crea ni se cambia ninguna cuenta

#### Scenario: RF-37: los datos de ejemplo solo se cargan en local y en pruebas
- **GIVEN** una instalación cuyo entorno no es local ni de pruebas
- **WHEN** se intenta cargar los datos de ejemplo, también forzándolo
- **THEN** se niega con un mensaje que explica por qué y no se crea nada

#### Scenario: RF-37: lo que se pide mientras se recupera la cuenta no se aplica
- **GIVEN** una petición ya autenticada de la cuenta que administra HoldBy, para dar un enlace o cambiar algo
- **WHEN** se le pone una contraseña nueva antes de que la petición llegue a aplicarse
- **THEN** recibe un 403 y no se da ningún enlace ni cambia nada

### Requirement: RF-01: Áreas y personas
La app SHALL dejar que el administrador de una organización cree sus áreas y sus personas, corrija sus nombres y ponga a cada persona en ninguna, una o varias áreas. El nombre de un área tiene 100 caracteres como máximo, como los demás nombres. El correo de una persona solo se corrige mientras nunca haya activado su cuenta, y entonces recibe un enlace nuevo.

#### Scenario: CA-54: un área nueva aparece en la lista
- **GIVEN** el administrador de una organización sin áreas
- **WHEN** crea el área «Legal»
- **THEN** la ve en la lista y puede poner personas en ella

#### Scenario: RF-01: dos áreas de la misma organización no se llaman igual
- **GIVEN** una organización con el área «Legal»
- **WHEN** se intenta crear otra que se llama «legal», o cambiar el nombre de otra a ese
- **THEN** se rechaza y nada cambia, aunque otra organización sí puede tener su área «Legal»

#### Scenario: RF-01: un nombre de área de más de 100 caracteres se rechaza
- **GIVEN** el administrador de una organización con un área
- **WHEN** crea otra, o cambia el nombre de la que tiene, con más de 100 caracteres
- **THEN** se rechaza junto a su campo y nada cambia; con 100 justos se acepta

#### Scenario: CA-55: una persona puede estar en varias áreas
- **GIVEN** una organización con las áreas «Legal», «Diseño» y «Producto»
- **WHEN** el administrador crea una persona en «Legal» y «Diseño»
- **THEN** la persona aparece en las dos, y no en «Producto»

#### Scenario: RF-01: una persona puede no estar en ninguna área
- **GIVEN** una organización sin áreas
- **WHEN** el administrador crea una persona
- **THEN** se crea y aparece sin área

#### Scenario: RF-01: las áreas de una persona se pueden cambiar
- **GIVEN** una persona en «Legal» y «Diseño»
- **WHEN** el administrador quita «Diseño» y añade «Producto»
- **THEN** la persona está en «Legal» y «Producto»

#### Scenario: CA-56: un correo solo puede tener una cuenta
- **GIVEN** una persona con cuenta en esta organización o en otra
- **WHEN** el administrador crea otra con el mismo correo, aunque cambien las mayúsculas
- **THEN** se rechaza con el mismo mensaje en los dos casos, sin decir de qué organización es

#### Scenario: RF-01: tampoco se repite el correo de quien administra HoldBy
- **GIVEN** el correo de alguien que administra HoldBy
- **WHEN** el administrador de una organización crea una persona con él
- **THEN** se rechaza con el mismo mensaje que con el de otra organización

#### Scenario: RF-01: un correo no se corrige hacia uno que ya existe
- **GIVEN** una persona sin activar y otra cuenta con otro correo
- **WHEN** el administrador cambia el de la primera por el de la segunda, aunque cambien las mayúsculas
- **THEN** se rechaza y no cambia ni el correo ni su enlace

#### Scenario: RF-01: el correo se corrige mientras la cuenta no esté activada
- **GIVEN** una persona que nunca ha activado su cuenta, con el correo mal escrito, y otra que la activó, aunque después se desactivara y se volviera a activar
- **WHEN** el administrador cambia el correo de cada una
- **THEN** cambia el de la primera, su enlace anterior deja de valer, y el de la segunda se rechaza

#### Scenario: RF-01: al corregir el correo se da un enlace nuevo y queda apuntado
- **GIVEN** una persona que nunca ha activado su cuenta, con el correo mal escrito y un enlace sin usar
- **WHEN** el administrador corrige su correo
- **THEN** el enlace anterior deja de valer, el administrador recibe y ve uno nuevo para ese correo, con su plazo (RF-04), y el registro apunta quién lo corrigió y cuándo

#### Scenario: RF-01: guardar el mismo correo no cambia el enlace ni apunta nada
- **GIVEN** una persona sin activar con un enlace sin usar
- **WHEN** el administrador guarda el correo que ya tiene, aunque cambien las mayúsculas, con el mismo nombre o con otro
- **THEN** su correo y su enlace siguen igual y no se apunta nada; si el nombre es otro, se guarda

#### Scenario: CA-57: solo administra quien es administrador
- **GIVEN** una persona que no es administradora
- **WHEN** abre las áreas, las personas o las organizaciones, o envía un cambio directamente al servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-58: un administrador solo gestiona su organización
- **GIVEN** dos organizaciones con sus administradores
- **WHEN** uno abre o cambia un área o una persona de la otra, o pone a una persona suya en un área de la otra
- **THEN** recibe un 404 y nada cambia

### Requirement: RF-38: Administradores de la organización
La app SHALL dejar que un administrador decida qué personas de su organización también la administran, y que lo cambie después. Desde que el primero activa su cuenta, siempre queda al menos un administrador con la cuenta activada. Quien deja de administrar, o se desactiva, no deja válidos los enlaces que dio, y cada uno anulado queda en el registro.

#### Scenario: CA-63: un administrador nombra a otro
- **GIVEN** una organización con un administrador y otra persona
- **WHEN** el administrador marca que esa persona administra la organización
- **THEN** los dos pueden gestionar sus áreas y sus personas, y ninguno gana permisos en los proyectos

#### Scenario: RF-38: quien deja de administrar pierde el permiso al momento
- **GIVEN** dos administradores con la cuenta activada, los dos dentro de la app
- **WHEN** uno quita al otro como administrador
- **THEN** el otro recibe un 403 en su siguiente acción de administración y conserva su cuenta, sus áreas y sus proyectos

#### Scenario: CA-33: siempre queda un administrador
- **GIVEN** el único administrador de una organización
- **WHEN** intenta dejar de serlo
- **THEN** se rechaza, se le dice que antes nombre a otro y nada cambia

#### Scenario: CA-33: un administrador sin activar no cuenta
- **GIVEN** un administrador con la cuenta activada y otro sin activar
- **WHEN** el primero intenta dejar de serlo
- **THEN** se rechaza y nada cambia, porque nadie podría entrar a administrar

#### Scenario: CA-33: dos administradores no se quitan a la vez
- **GIVEN** una organización con dos administradores con la cuenta activada
- **WHEN** cada uno quita al otro al mismo tiempo
- **THEN** solo se aplica uno de los dos cambios y queda un administrador

#### Scenario: CA-155: al dejar de administrar, el enlace de HoldBy deja de valer
- **GIVEN** un administrador con un enlace sin usar que le dio quien administra HoldBy
- **WHEN** otro administrador lo quita como administrador, y después se abre el enlace o se envía con una contraseña
- **THEN** no cambia ninguna contraseña y se ve el mismo mensaje que con un enlace que ya no vale

#### Scenario: RF-38: al dejar de administrar o desactivarse, los enlaces que dio dejan de valer
- **GIVEN** dos administradores, y uno de ellos ha regenerado el enlace del otro y se lo ha guardado
- **WHEN** el otro le quita la administración o desactiva su cuenta, y después se abre ese enlace o se envía con una contraseña
- **THEN** no cambia ninguna contraseña y se ve el mismo mensaje que con un enlace que ya no vale; lo mismo pasa con cualquier otro enlace sin usar que hubiera dado

#### Scenario: RF-38: dar un enlace a la vez que se deja de administrar
- **GIVEN** dos administradores, y uno de ellos va a regenerar el enlace de otra persona
- **WHEN** lo regenera a la vez que el otro le quita la administración o desactiva su cuenta
- **THEN** o se rechaza y el enlace que esa persona ya tenía sigue igual, o se genera y deja de valer con el cambio; en ningún caso queda uno válido dado por quien ya no administra

#### Scenario: RF-38: cada enlace anulado al dejar de administrar queda apuntado
- **GIVEN** un administrador con un enlace sin usar que le dio quien administra HoldBy, y otros sin usar que dio a dos personas
- **WHEN** otro administrador le quita la administración
- **THEN** el registro apunta un anulado por cada uno, con la persona, quién lo había dado y cuándo, y esas personas salen con «Enlace anulado»

#### Scenario: RF-38: si la anulación no se puede apuntar, no se le quita la administración
- **GIVEN** un administrador que ha dado un enlace aún sin usar
- **WHEN** otro le quita la administración y el apunte de la anulación falla
- **THEN** sigue administrando y el enlace sigue valiendo

### Requirement: RF-46: Desactivar una cuenta
La app SHALL dejar que un administrador desactive la cuenta de una persona de su organización y la vuelva a activar. Una cuenta desactivada no puede entrar, pero lo que hizo se conserva con su nombre. Al desactivarla se anulan su enlace y los que dio, y queda en el registro.

#### Scenario: CA-142: quien se desactiva deja de entrar al momento
- **GIVEN** una persona dentro de la app en dos equipos y con un enlace sin usar
- **WHEN** el administrador confirma que desactiva su cuenta
- **THEN** en los dos equipos se le pide entrar, no puede hacerlo y ve el mismo mensaje que con un dato incorrecto, y su enlace deja de valer

#### Scenario: RF-46: al desactivarla pierde sus áreas y la administración
- **GIVEN** una persona con dos áreas que también administra la organización
- **WHEN** otro administrador desactiva su cuenta
- **THEN** ya no está en ninguna área ni administra, y sigue en la lista de personas como «Desactivada»

#### Scenario: CA-143: volver a activarla da un enlace nuevo
- **GIVEN** una cuenta desactivada
- **WHEN** el administrador la vuelve a activar
- **THEN** recibe un enlace para que esa persona elija otra contraseña, la anterior no vale, empieza sin áreas y está «Sin activar» hasta que use el enlace; sin volver a activarla, regenerar su enlace se rechaza

#### Scenario: RF-46: con la cuenta desactivada solo se puede volver a activar
- **GIVEN** una cuenta desactivada
- **WHEN** el administrador intenta cambiar su nombre, su correo, sus áreas o si administra, o darle un enlace, directamente en el servidor
- **THEN** se rechaza, se le dice que antes vuelva a activarla y nada cambia

#### Scenario: RF-46: no se desactiva al último administrador
- **GIVEN** una organización con un solo administrador con la cuenta activada
- **WHEN** intenta desactivar su propia cuenta
- **THEN** se rechaza, se le dice que antes nombre a otro y nada cambia

#### Scenario: RF-46: dejar de administrar y desactivar a la vez no deja sin administrador
- **GIVEN** una organización con dos administradores con la cuenta activada
- **WHEN** al mismo tiempo uno quita al otro como administrador y el otro desactiva la cuenta del primero
- **THEN** solo se aplica uno de los dos cambios y queda un administrador con la cuenta activada

#### Scenario: RF-46: solo la desactiva quien administra su organización
- **GIVEN** una persona que no administra, el administrador de otra organización y alguien que administra HoldBy
- **WHEN** cada uno intenta desactivarla directamente en el servidor
- **THEN** la primera y quien administra HoldBy reciben un 403, el de otra organización un 404 y nada cambia

#### Scenario: RF-46: cada enlace anulado al desactivar la cuenta queda apuntado
- **GIVEN** una persona con un enlace sin usar para ella y otros sin usar que dio a dos personas
- **WHEN** un administrador desactiva su cuenta
- **THEN** el registro apunta un anulado por cada uno, con la persona, quién lo había dado y cuándo; las dos personas salen con «Enlace anulado»; ella sale como «Desactivada» y sin esa etiqueta, porque no se le puede dar otro hasta volver a activarla

#### Scenario: RF-46: si la anulación no se puede apuntar, la cuenta no se desactiva
- **GIVEN** una persona con un enlace sin usar
- **WHEN** un administrador desactiva su cuenta y el apunte de la anulación falla
- **THEN** la cuenta sigue como estaba y el enlace sigue valiendo
