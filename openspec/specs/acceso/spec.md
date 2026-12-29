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
- **GIVEN** una persona sin entrar que abre una página con cuenta
- **WHEN** la app le pide entrar y lo hace
- **THEN** llega a la página que había pedido

#### Scenario: RNF-01: solo son públicas las páginas de la lista
- **GIVEN** la portada, la entrada, la comprobación del servicio y el catálogo de componentes, que en producción no existe
- **WHEN** se abre sin cuenta cualquier otra página de la app
- **THEN** la app pide entrar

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
