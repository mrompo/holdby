## Purpose

Decide quién puede entrar en HoldBy y qué se ve sin cuenta.

## ADDED Requirements

### Requirement: RF-33: Entrar y salir con cuenta
La app SHALL dejar entrar con correo y contraseña, y salir desde cualquier página con cuenta.

#### Scenario: CA-37: con los datos correctos se llega a «Mis proyectos»
- **GIVEN** una persona con cuenta que no está en ningún proyecto
- **WHEN** escribe su correo y su contraseña
- **THEN** entra y ve «Mis proyectos»

#### Scenario: CA-38: un dato incorrecto no dice cuál falla
- **GIVEN** un correo sin cuenta, o uno con cuenta y otra contraseña
- **WHEN** se intenta entrar
- **THEN** no se entra y el mensaje es el mismo en los dos casos

#### Scenario: RF-33: lo que falta se avisa junto a su campo
- **GIVEN** la página de entrada
- **WHEN** se envía sin correo o sin contraseña
- **THEN** no se entra y el error aparece en el campo vacío

#### Scenario: CA-39: al salir hay que volver a entrar
- **GIVEN** una persona que ha entrado
- **WHEN** sale y vuelve a abrir una página con cuenta
- **THEN** la app le pide entrar

#### Scenario: RF-33: quien ya ha entrado no vuelve a la entrada
- **GIVEN** una persona que ha entrado
- **WHEN** abre la página de entrada
- **THEN** llega a la misma página que al entrar

### Requirement: RNF-05: Contraseñas e intentos
La app SHALL guardar las contraseñas cifradas y frenar los intentos fallidos: cinco por minuto para el mismo correo desde la misma dirección.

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
- **THEN** no entra, no se crea ninguna cuenta y se le dice que la pida a quien administra HoldBy

#### Scenario: RF-35: la app no arranca con un método que no existe
- **GIVEN** una configuración sin métodos de entrada, o con uno que no existe
- **WHEN** se intenta arrancar la app
- **THEN** no arranca y el error dice qué métodos hay
