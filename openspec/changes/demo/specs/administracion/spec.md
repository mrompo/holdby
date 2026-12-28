## ADDED Requirements

### Requirement: RNF-11: Datos personales mínimos
La app SHALL guardar de cada persona solo su nombre, su correo, sus áreas, sus papeles y lo que hace en HoldBy.

#### Scenario: CA-140: no se piden más datos de los necesarios
- **GIVEN** los formularios para crear y cambiar personas
- **WHEN** se revisa qué piden
- **THEN** solo piden nombre, correo, áreas y si administra la organización

#### Scenario: RNF-11: la dirección de quien abre una demo no se conserva
- **GIVEN** un visitante que ha abierto una demo
- **WHEN** pasa la hora que cuenta para el límite
- **THEN** la app ya no guarda su dirección, tampoco en su sesión

## MODIFIED Requirements

### Requirement: RF-36: Organizaciones
La app SHALL dejar que quien administra HoldBy cree organizaciones, cada una con su primer administrador, y corrija su nombre. No pertenece a ninguna: de cada una solo ve su nombre y sus administradores, y puede regenerar el enlace de estos. Nunca ve sus áreas, sus demás personas ni sus proyectos. Las demos no cuentan: no salen en su lista, no regenera sus enlaces, y ni sus nombres ni sus correos chocan con los de las organizaciones reales ni con los de otra demo.

#### Scenario: CA-51: una organización se crea con su primer administrador
- **GIVEN** alguien que administra HoldBy
- **WHEN** crea una organización con su nombre y con el nombre y el correo de quien la administrará
- **THEN** la ve en la lista y recibe el enlace para que esa persona active su cuenta

#### Scenario: RF-36: una organización no se crea sin administrador
- **GIVEN** alguien que administra HoldBy
- **WHEN** crea una organización sin decir quién la administrará, o con un correo que ya tiene cuenta fuera de las demos
- **THEN** se rechaza, el error aparece junto a su campo y no se crea ni la organización ni la persona

#### Scenario: RF-36: dos organizaciones no se llaman igual
- **GIVEN** una organización real «Tienda Norte»
- **WHEN** se intenta crear otra real que se llama «tienda norte», o cambiar el nombre de otra a ese
- **THEN** se rechaza y nada cambia

#### Scenario: RF-36: quien administra HoldBy llega a las organizaciones
- **GIVEN** alguien que administra HoldBy
- **WHEN** entra sin haber pedido otra página
- **THEN** ve la lista de organizaciones reales, con el nombre de cada una y el nombre y el correo de sus administradores, y nada más de lo que hay dentro

#### Scenario: CA-65: quien administra HoldBy regenera el enlace de un administrador
- **GIVEN** el administrador de una organización, haya activado ya su cuenta o no
- **WHEN** quien administra HoldBy regenera su enlace
- **THEN** recibe uno nuevo que vale 48 horas, el anterior deja de valer y los administradores de esa organización ven quién lo dio y cuándo

#### Scenario: RF-36: quien administra HoldBy no regenera otros enlaces
- **GIVEN** una persona que no administra su organización, o que ha dejado de hacerlo
- **WHEN** quien administra HoldBy intenta regenerar su enlace directamente en el servidor
- **THEN** recibe un 403, y el enlace que le hubiera dado un administrador de su organización sigue valiendo

#### Scenario: CA-52: quien administra HoldBy no gestiona lo de dentro
- **GIVEN** alguien que administra HoldBy
- **WHEN** abre las áreas o las personas, o envía un cambio directamente al servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-154: quien administra una organización no ve las demás
- **GIVEN** el administrador de una organización
- **WHEN** abre la lista de organizaciones, o intenta crear una o cambiar su nombre directamente en el servidor
- **THEN** recibe un 403, no ve ningún nombre ni correo de otra y nada cambia

### Requirement: RF-01: Áreas y personas
La app SHALL dejar que el administrador de una organización cree sus áreas y sus personas, corrija sus nombres y ponga a cada persona en ninguna, una o varias áreas. El correo es único entre las organizaciones reales y, aparte, dentro de cada demo.

#### Scenario: CA-54: un área nueva aparece en la lista
- **GIVEN** el administrador de una organización sin áreas
- **WHEN** crea el área «Legal»
- **THEN** la ve en la lista y puede poner personas en ella

#### Scenario: RF-01: dos áreas de la misma organización no se llaman igual
- **GIVEN** una organización con el área «Legal»
- **WHEN** se intenta crear otra que se llama «legal», o cambiar el nombre de otra a ese
- **THEN** se rechaza y nada cambia, aunque otra organización sí puede tener su área «Legal»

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
- **GIVEN** una persona con cuenta en esta organización real o en otra real
- **WHEN** el administrador crea otra con el mismo correo, aunque cambien las mayúsculas
- **THEN** se rechaza con el mismo mensaje en los dos casos, sin decir de qué organización es

#### Scenario: RF-01: el correo se corrige mientras la cuenta no esté activada
- **GIVEN** una persona sin activar con el correo mal escrito y otra ya activada
- **WHEN** el administrador cambia el correo de cada una
- **THEN** cambia el de la primera, su enlace anterior deja de valer, y el de la segunda se rechaza

#### Scenario: CA-57: solo administra quien es administrador
- **GIVEN** una persona que no es administradora
- **WHEN** abre las áreas, las personas o las organizaciones, o envía un cambio directamente al servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-58: un administrador solo gestiona su organización
- **GIVEN** dos organizaciones con sus administradores
- **WHEN** uno abre o cambia un área o una persona de la otra, o pone a una persona suya en un área de la otra
- **THEN** recibe un 404 y nada cambia
