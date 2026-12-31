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
