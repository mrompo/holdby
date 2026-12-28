## ADDED Requirements

### Requirement: RF-04: Activar la cuenta
La app SHALL dar a quien crea una persona un enlace de un solo uso, que caduca a las 48 horas, para que esa persona elija su contraseña. Quien la crea nunca elige ni ve la contraseña.

#### Scenario: CA-59: con el enlace se elige contraseña y se entra
- **GIVEN** una persona recién creada y su enlace
- **WHEN** lo abre, escribe una contraseña de 12 caracteres o más y la repite
- **THEN** entra en HoldBy, y desde entonces puede entrar con su correo y esa contraseña

#### Scenario: RF-04: una contraseña corta o mal repetida se rechaza
- **GIVEN** una persona con un enlace que vale
- **WHEN** escribe una contraseña de 11 caracteres, o la repite distinta
- **THEN** no se activa, el error aparece junto a su campo y el enlace sigue valiendo

#### Scenario: CA-60: un enlace que ya no vale no activa nada
- **GIVEN** un enlace usado, caducado, sustituido por otro o inventado
- **WHEN** se abre o se envía con una contraseña
- **THEN** no cambia ninguna cuenta y se ve el mismo mensaje en todos los casos: pedir otro a quien administra

#### Scenario: RF-04: abrir el enlace no lo gasta
- **GIVEN** un enlace que vale
- **WHEN** se abre sin enviar la contraseña, como hace una vista previa de un chat
- **THEN** sigue valiendo

#### Scenario: RF-04: se puede pedir un enlace nuevo
- **GIVEN** una persona sin activar cuyo enlace se ha perdido o ha caducado
- **WHEN** quien la puede gestionar pide otro
- **THEN** recibe uno nuevo que vale 48 horas y el anterior deja de valer

#### Scenario: RF-04: una cuenta activada no admite otro enlace
- **GIVEN** una persona con la cuenta activada
- **WHEN** alguien pide un enlace para ella
- **THEN** se rechaza y su contraseña no cambia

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
