# marca Specification

## Purpose

Hace que HoldBy se reconozca en cualquier página y que las pantallas de trabajo se vean igual en cualquier equipo.

## Requirements

### Requirement: RF-47: Reconocer HoldBy
La app SHALL enseñar su logotipo en la barra o en el menú de todas sus páginas que los tengan, y su icono en la pestaña del navegador. El logotipo lleva a la portada a quien no ha entrado y a su página de inicio a quien sí. La letra y las imágenes de la marca salen de la propia app.

#### Scenario: CA-166: el logotipo está en la barra y en el menú
- **GIVEN** una página con barra superior y otra con menú lateral
- **WHEN** se abren
- **THEN** las dos enseñan el logotipo en lugar del texto, y un lector de pantalla lee «HoldBy» una sola vez en cada uno

#### Scenario: CA-167: la pestaña del navegador enseña el icono
- **GIVEN** cualquier página de la app
- **WHEN** se abre en un navegador, o se guarda en la pantalla de inicio de un móvil
- **THEN** se ve el icono de HoldBy

#### Scenario: CA-168: la marca no pide nada a otros servidores
- **GIVEN** la portada y una página con cuenta
- **WHEN** se abren
- **THEN** la letra, los iconos y el logotipo salen de la propia app, y no se pide nada a ningún otro servidor

#### Scenario: RF-47: en la barra del móvil se ve solo la tecla
- **GIVEN** una pantalla de 360 px de ancho y alguien con un nombre largo que ha entrado
- **WHEN** abre una página con barra superior
- **THEN** la barra enseña solo la tecla del logotipo, un lector de pantalla lee «HoldBy» una sola vez, y caben su nombre y «Salir» sin desplazarse hacia los lados

#### Scenario: RF-47: el logotipo lleva al inicio de cada persona
- **GIVEN** alguien de una organización que ha entrado y quien administra HoldBy
- **WHEN** pulsan el logotipo
- **THEN** el primero va a la misma página que al entrar y el segundo a las organizaciones

#### Scenario: RF-47: las pantallas de la app siguen en claro
- **GIVEN** un equipo configurado en modo oscuro
- **WHEN** se abre la entrada o una página con cuenta
- **THEN** se ve en modo claro, con todo su texto legible

### Requirement: RNF-10: Los errores se explican
La app SHALL explicar en español y con su marca que una página no existe, que no se abre así, que ha habido demasiadas peticiones, que algo ha fallado o que no está disponible. Las páginas de error no enseñan detalles internos, y salen aunque no funcione la base de datos.

#### Scenario: RNF-10: los errores se explican en español y con la marca
- **GIVEN** una dirección que no existe, una que no se puede abrir directamente, demasiadas peticiones seguidas, un fallo interno o la app en mantenimiento
- **WHEN** se abre la página
- **THEN** responde con su código (404, 405, 429, 500 o 503) y una página en español con el logotipo de HoldBy, que dice qué hacer y no enseña ningún detalle interno

#### Scenario: RNF-10: un fallo se explica aunque no haya base de datos ni sesión
- **GIVEN** la base de datos caída
- **WHEN** alguien abre una página de la app, falle esta o esté en mantenimiento
- **THEN** ve la misma página de error, en español y con la marca

#### Scenario: RNF-10: lo de otra organización y lo que no existe se ven igual
- **GIVEN** un administrador que ha entrado
- **WHEN** abre la ficha de alguien de otra organización y, después, una que no existe
- **THEN** las dos respuestas son iguales, y ninguna dice que haya algo
