## Purpose

Protege a quien usa HoldBy en internet: la app sabe quién llama y por dónde, y el navegador solo hace lo que HoldBy necesita.

## ADDED Requirements

### Requirement: RNF-16: Protección en internet
La app SHALL creer lo que un proxy dice de una visita solo si es uno de los configurados. Sin ninguno, no cree a nadie, y con uno mal escrito no arranca. Tampoco sin su dirección pública completa, y solo se abre con ese nombre, salvo la comprobación del sistema, al desarrollar y los estilos, guiones e iconos. Sus respuestas impiden que otra web la muestre dentro de la suya y que el navegador ejecute código que no sea de HoldBy. Ninguna respuesta dice qué versión de PHP usa.

#### Scenario: RNF-16: detrás del proxy de confianza, la app sabe que va por HTTPS
- **GIVEN** la app detrás de un proxy configurado, que recibe la visita por HTTPS
- **WHEN** alguien abre la entrada
- **THEN** las direcciones que escribe la página empiezan por `https` y la cookie de sesión solo viaja por HTTPS

#### Scenario: RNF-16: a quien no es el proxy no se le cree
- **GIVEN** una instalación cuya dirección pública empieza por `http`, un proxy configurado y una petición que llega desde otra dirección
- **WHEN** la petición dice venir de una tercera dirección y por HTTPS
- **THEN** la app usa la dirección desde la que llega de verdad y no la da por HTTPS

#### Scenario: RNF-16: sin proxy configurado no se cree a ninguno
- **GIVEN** una instalación sin proxies configurados
- **WHEN** llega una petición que dice venir de otra dirección
- **THEN** la app usa la dirección desde la que llega de verdad

#### Scenario: RNF-16: con un proxy mal escrito la app no arranca y dice cuál es
- **GIVEN** una instalación con un proxy configurado que no es una dirección ni un rango, como `*`, o que vale por todas, como `0.0.0.0/0`
- **WHEN** arranca
- **THEN** se detiene y dice qué valor no vale

#### Scenario: RNF-16: con un nombre que no es el de HoldBy no se abre nada
- **GIVEN** una instalación con su dirección pública
- **WHEN** llega una petición que pide otro nombre
- **THEN** responde con un error en español, y ninguna dirección de la página ni redirección lleva al otro nombre

#### Scenario: RNF-16: con una dirección pública mal escrita la app no arranca y dice cuál es
- **GIVEN** una instalación cuya dirección pública no está completa, como `holdby.example`
- **WHEN** arranca
- **THEN** se detiene y dice qué valor no vale

#### Scenario: RNF-16: la comprobación del sistema responde con cualquier nombre
- **GIVEN** la misma instalación
- **WHEN** quien la aloja pide `/health` por su dirección interna
- **THEN** responde como siempre

#### Scenario: RNF-16: al desarrollar vale cualquier nombre
- **GIVEN** la app en un equipo de desarrollo
- **WHEN** alguien la abre con un nombre que no es el de su dirección pública
- **THEN** se abre

#### Scenario: RNF-16: los estilos, los guiones y los iconos se sirven con cualquier nombre
- **GIVEN** una instalación con su dirección pública
- **WHEN** alguien pide un estilo, un guion o un icono con otro nombre
- **THEN** lo recibe: son iguales para todos y no pasan por la app. El JavaScript de Livewire sí pasa, y pide el nombre bueno

#### Scenario: RNF-10: el nombre ajeno queda apuntado, como mucho una vez por minuto
- **GIVEN** la misma instalación, detrás de un proxy que cambia el nombre que pidió la visita
- **WHEN** alguien abre varias páginas
- **THEN** el registro dice qué nombre ha llegado y cuál se esperaba, una sola vez por minuto

#### Scenario: RNF-05: detrás del proxy, los fallos de una persona no frenan a las demás
- **GIVEN** dos personas con direcciones distintas que llegan por el mismo proxy de confianza
- **WHEN** una llega al límite de intentos fallidos de su dirección
- **THEN** la otra puede entrar

#### Scenario: RNF-05: inventarse la dirección no salta el límite de intentos
- **GIVEN** alguien que ha llegado al límite de intentos fallidos a través del proxy de confianza
- **WHEN** lo intenta otra vez y añade a su petición una dirección inventada
- **THEN** sigue teniendo que esperar

#### Scenario: RNF-16: la cookie de sesión lleva el nombre de HoldBy
- **GIVEN** una instalación que no ha configurado el nombre de la app
- **WHEN** alguien abre la entrada
- **THEN** la cookie de sesión se llama `holdby-session`

#### Scenario: RNF-16: con una dirección pública segura, la cookie solo viaja por HTTPS
- **GIVEN** una instalación cuya dirección pública empieza por `https`, y un proxy que no dice cómo llegó la visita
- **WHEN** alguien abre la entrada
- **THEN** la cookie de sesión solo viaja por HTTPS

#### Scenario: RNF-16: con dirección HTTPS, la página lo pide todo por HTTPS aunque el proxy no diga nada o diga otra cosa
- **GIVEN** una instalación cuya dirección pública empieza por `https`, y un proxy de confianza que no dice cómo llegó la visita o dice que llegó por HTTP
- **WHEN** alguien abre la entrada
- **THEN** los estilos y el formulario de la página usan direcciones `https`, y el navegador no los bloquea

#### Scenario: RNF-16: con dirección HTTPS, tras entrar se vuelve por HTTPS a la página pedida
- **GIVEN** la misma instalación y alguien sin entrar que ha pedido la página de proyectos
- **WHEN** entra con su cuenta
- **THEN** llega a la página de proyectos, en una dirección `https`

#### Scenario: RNF-16: todas las páginas llevan las protecciones del navegador
- **GIVEN** la portada, la entrada, una página con cuenta y una página de error
- **WHEN** se abren
- **THEN** todas prohíben mostrarse dentro de otra web, ejecutar código que no sea de HoldBy y adivinar el tipo de un archivo, y no cuentan a otras webs de qué página se viene

#### Scenario: RNF-16: el navegador recuerda que HoldBy va por HTTPS
- **GIVEN** una instalación cuya dirección pública empieza por `https` y otra en local, sin HTTPS
- **WHEN** se abre una página de cada una
- **THEN** la primera pide al navegador que use siempre HTTPS, y la segunda no

#### Scenario: RNF-16: las pantallas funcionan con las protecciones puestas
- **GIVEN** la portada, el botón que copia un mensaje y una pantalla que se actualiza sin recargarse
- **WHEN** se usan en un navegador
- **THEN** funcionan, y el navegador no avisa de nada bloqueado

#### Scenario: RNF-16: las respuestas no dicen la versión de PHP
- **GIVEN** la imagen de producción
- **WHEN** responde a una página, a un archivo y a un error
- **THEN** ninguna respuesta dice qué versión de PHP usa
