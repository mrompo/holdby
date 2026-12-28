## ADDED Requirements

### Requirement: RNF-11: Datos personales mínimos
La app SHALL guardar de cada persona solo su nombre, su correo, sus áreas, sus papeles y lo que hace en HoldBy.

#### Scenario: CA-140: no se piden más datos de los necesarios
- **GIVEN** los formularios para crear y cambiar personas
- **WHEN** se revisa qué piden
- **THEN** solo piden nombre, correo, áreas y si administra la organización

#### Scenario: RNF-11: la dirección de quien abre una demo no se conserva
- **GIVEN** un visitante que ha abierto una demo
- **WHEN** pasa la hora que cuenta para el límite
- **THEN** la app ya no guarda su dirección, tampoco en su sesión

#### Scenario: RNF-11: las sesiones no guardan la dirección ni el navegador
- **GIVEN** una persona que ha entrado con su cuenta y un visitante de una demo
- **WHEN** se mira lo guardado de sus sesiones
- **THEN** no aparece la dirección ni el navegador de ninguno
