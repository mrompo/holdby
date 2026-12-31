## ADDED Requirements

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
