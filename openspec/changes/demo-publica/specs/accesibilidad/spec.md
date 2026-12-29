## Purpose

Asegura que HoldBy lo puede usar cualquiera, también con teclado, con lector de pantalla o con el texto ampliado.

## ADDED Requirements

### Requirement: RNF-07: Accesibilidad
La app SHALL poder usarse solo con el teclado, con un contraste mínimo de 4,5:1 en el texto y con un zoom del 200 %.

#### Scenario: CA-139: el recorrido principal, solo con el teclado
- **GIVEN** una persona que no usa el ratón
- **WHEN** crea, aprueba y responde un bloqueo en la demo
- **THEN** puede hacerlo todo, el foco es visible y, si algo falla, el foco va al error

#### Scenario: RNF-07: el análisis automático no encuentra fallos
- **GIVEN** la portada, la entrada, el inicio, el panel, un bloqueo, la petición, el tablero y «Configuración»
- **WHEN** se analizan con una herramienta automática, a tamaño normal y con un zoom del 200 %
- **THEN** no hay fallos de nivel AA

#### Scenario: RNF-07: a mano se revisa el zoom y el color
- **GIVEN** las mismas pantallas
- **WHEN** una persona las revisa con un zoom del 200 % y sin distinguir colores
- **THEN** no se pierde contenido y ningún estado se distingue solo por el color
