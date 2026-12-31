# portada Specification

## Purpose

Explica qué hace HoldBy a quien no lo conoce, y deja probarlo sin cuenta.

## Requirements

### Requirement: RF-48: Entender HoldBy desde la portada
La app SHALL explicar en la portada qué hace HoldBy, cómo funciona y qué no se puede hacer todavía. Deja responder a una petición de ejemplo y ver cómo cambia el tablero. Es un ejemplo inventado: no envía ni guarda nada. La portada no enseña ningún bloqueo real: lo que está pendiente se ve después de entrar.

#### Scenario: CA-169: la portada se entiende sin JavaScript
- **GIVEN** un navegador sin JavaScript
- **WHEN** se abre la portada
- **THEN** se leen el tablero de ejemplo, las opciones de la petición y las explicaciones, y no se ve ningún control que no funcione

#### Scenario: CA-170: el ejemplo empieza sin nada elegido
- **GIVEN** la petición de ejemplo recién abierta
- **WHEN** no se ha elegido nada
- **THEN** ninguna opción está marcada, la recomendada solo lleva una etiqueta y no se puede enviar

#### Scenario: CA-171: al responder, el trabajo pasa de la pausa al play
- **GIVEN** la petición de ejemplo, con una de sus dos opciones propuestas elegida
- **WHEN** se confirma
- **THEN** la tarjeta pasa de «Esperando» a «Resuelto» sin enseñar la respuesta, cambian los contadores, la tecla enseña el play, el resultado lo lee un lector de pantalla y no sale ninguna petición al servidor

#### Scenario: CA-172: una objeción no quita la pausa
- **GIVEN** la petición de ejemplo, con «Ninguna me convence» elegida
- **WHEN** se envía
- **THEN** la tarjeta pasa a «En revisión» sin decir el motivo, y la tecla sigue en pausa

#### Scenario: CA-173: el ejemplo se completa en el móvil y con el teclado
- **GIVEN** una pantalla de 360 px de ancho, y otra persona que solo usa el teclado
- **WHEN** eligen, confirman y vuelven a empezar
- **THEN** pueden hacerlo entero, sin desplazarse hacia los lados y sin perder el foco

#### Scenario: CA-174: la portada sigue el modo del equipo
- **GIVEN** un equipo en modo claro y otro en modo oscuro
- **WHEN** abren la portada
- **THEN** cada uno la ve en su modo, y en los dos el texto llega a un contraste de 4,5:1

#### Scenario: RF-48: la portada no enseña bloqueos reales
- **GIVEN** una organización con áreas, personas, proyectos, features y bloqueos, con nombres que no salen en el ejemplo
- **WHEN** alguien abre la portada, haya entrado o no
- **THEN** no recibe ningún área, persona, proyecto, feature ni bloqueo de la organización, salvo el nombre de quien ha entrado: el tablero que ve es el de ejemplo

#### Scenario: RF-48: el ejemplo se puede repetir
- **GIVEN** el ejemplo ya respondido
- **WHEN** se pulsa «Volver a empezar»
- **THEN** la tarjeta vuelve a «Esperando», la tecla a la pausa y no queda ninguna opción marcada

#### Scenario: RF-48: sin animaciones si se han reducido
- **GIVEN** un equipo configurado para reducir el movimiento
- **WHEN** se responde al ejemplo
- **THEN** la tarjeta y la tecla cambian sin animación

#### Scenario: RF-48: la portada dice qué falta
- **GIVEN** una versión en la que ya se crean bloqueos, pero todavía no se aprueban ni se responden
- **WHEN** se abre la portada
- **THEN** dice que está en construcción, qué se puede hacer ya y a quién pedir una cuenta

#### Scenario: RF-48: con la sesión abierta no se ofrece entrar
- **GIVEN** alguien que ha entrado
- **WHEN** abre la portada
- **THEN** en la barra, en la apertura y en el cierre ve «Abrir HoldBy», y «Entrar» en ninguno

#### Scenario: RF-47: el logotipo de la portada lleva al inicio de cada persona
- **GIVEN** la portada, abierta por alguien que no ha entrado y por alguien que sí
- **WHEN** pulsan el logotipo
- **THEN** el primero se queda en la portada y el segundo va a la misma página que al entrar
