## ADDED Requirements

### Requirement: RF-04: El secreto del enlace no viaja en la dirección
La app SHALL dar enlaces de activación cuyo secreto no llegue al servidor como parte de la dirección, para que no quede en los registros del proveedor. Sin JavaScript, la cuenta se activa pegando el enlace en la página.

#### Scenario: RF-04: el secreto no aparece en ninguna dirección que se pide al servidor
- **GIVEN** una persona con un enlace que vale
- **WHEN** lo abre en un navegador, elige su contraseña y entra
- **THEN** ninguna de las direcciones pedidas al servidor contiene el secreto

#### Scenario: RF-04: al abrir el enlace no hay que pegar nada
- **GIVEN** una persona con un enlace que vale y un navegador con JavaScript
- **WHEN** lo abre
- **THEN** llega a la página donde elige su contraseña sin escribir ni pegar nada antes

#### Scenario: RF-04: sin JavaScript se activa pegando el enlace
- **GIVEN** una persona con un enlace que vale y un navegador sin JavaScript
- **WHEN** lo abre
- **THEN** la página le explica que pegue el enlace, y al hacerlo puede elegir su contraseña

#### Scenario: RF-04: el secreto desaparece de la barra de direcciones
- **GIVEN** una persona que ha abierto su enlace en un navegador con JavaScript
- **WHEN** ve la página donde elige su contraseña y pulsa el botón de atrás
- **THEN** ni la barra de direcciones ni la página a la que vuelve enseñan el secreto

#### Scenario: RF-04: un enlace antiguo dice que se pida otro
- **GIVEN** una persona con un enlace dado antes de este cambio, con el secreto en la dirección
- **WHEN** lo abre
- **THEN** la página dice que ese enlace ya no se abre y que pida otro, y la cuenta sigue igual

#### Scenario: RF-04: un enlace antiguo vale pegado hasta que caduca o se regenera
- **GIVEN** una persona con un enlace dado antes de este cambio
- **WHEN** lo pega en la página de activación
- **THEN** puede elegir su contraseña, salvo que el enlace haya caducado o se haya regenerado

## MODIFIED Requirements

### Requirement: RNF-05: Contraseñas e intentos
La app SHALL guardar las contraseñas cifradas y frenar los intentos fallidos: cinco por minuto para el mismo correo desde la misma dirección de internet, y 30 por minuto desde la misma dirección con cualquier correo. En IPv6 cuenta la red (`/64`) en lugar de la dirección, porque quien la tiene puede usar todas las suyas.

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

#### Scenario: RNF-05: cambiar de dirección dentro de la misma red IPv6 no da más intentos
- **GIVEN** alguien que ha llegado al límite de intentos fallidos con direcciones de una red IPv6 (`/64`)
- **WHEN** lo intenta desde otra dirección de la misma red
- **THEN** sigue teniendo que esperar, y desde otra red se puede entrar
