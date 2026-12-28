## Purpose

Decide qué proyectos ve cada persona y qué puede hacer en cada uno.

## ADDED Requirements

### Requirement: RF-34: Mis proyectos
La app SHALL enseñar a cada persona solo los proyectos en los que tiene un rol, y llevarla directamente al proyecto si solo tiene uno y no había pedido otra página.

#### Scenario: CA-42: con varios proyectos se elige y se ve el rol en cada uno
- **GIVEN** una persona que lidera un proyecto y es miembro de otro
- **WHEN** entra
- **THEN** ve los dos, con «Líder» en uno y «Miembro» en el otro, y ningún proyecto más

#### Scenario: CA-43: con un solo proyecto se llega directamente
- **GIVEN** una persona con un solo proyecto
- **WHEN** entra sin haber pedido otra página
- **THEN** ve ese proyecto, con su nombre y su rol

#### Scenario: CA-44: sin proyectos se explica qué ocurre
- **GIVEN** una persona sin ningún proyecto
- **WHEN** entra
- **THEN** ve que todavía no está en ninguno y que se lo puede pedir a quien administra HoldBy

### Requirement: RF-02: Roles iniciales del proyecto
La app SHALL dar a cada persona, en cada proyecto, solo los permisos de su rol en ese proyecto. Cada proyecto tiene un líder, un suplente como máximo y los miembros que haga falta. Una persona tiene un solo rol en cada proyecto.

#### Scenario: CA-45: el líder y su suplente tienen todos los permisos del proyecto
- **GIVEN** el líder y el suplente de un proyecto
- **WHEN** se comprueba cada permiso en ese proyecto
- **THEN** los tienen todos: ver el panel; crear bloqueos y features; proponer y decidir retrasos; aprobar, devolver, descartar y cancelar; revisar respuestas; cerrar y reabrir features; y añadir y quitar miembros

#### Scenario: CA-45: un miembro solo puede ver, crear y proponer retrasos
- **GIVEN** un miembro de un proyecto
- **WHEN** se comprueba cada permiso en ese proyecto
- **THEN** puede ver el panel, crear bloqueos y features y proponer retrasos, y ninguna otra cosa

#### Scenario: CA-46: el rol de un proyecto no vale en otro
- **GIVEN** una persona que lidera un proyecto y es miembro de otro
- **WHEN** se comprueba si puede aprobar en cada uno
- **THEN** puede en el que lidera y no puede en el otro

#### Scenario: RF-02: un proyecto no admite dos líderes ni dos suplentes
- **GIVEN** un proyecto con líder y suplente
- **WHEN** se intenta añadir otro líder u otro suplente
- **THEN** se rechaza y siguen los que había

#### Scenario: RF-02: un proyecto no se crea sin líder
- **GIVEN** una organización
- **WHEN** se intenta crear un proyecto sin decir quién lo lidera
- **THEN** se rechaza y no se crea

#### Scenario: RF-02: una persona no tiene dos roles en el mismo proyecto
- **GIVEN** el líder de un proyecto
- **WHEN** se intenta añadirlo también como suplente o como miembro
- **THEN** se rechaza y sigue siendo solo el líder

#### Scenario: RF-02: administrar la organización no da permisos en sus proyectos
- **GIVEN** un administrador sin rol en un proyecto
- **WHEN** se comprueba cada permiso en ese proyecto
- **THEN** no tiene ninguno

### Requirement: RNF-02: Cada organización solo ve lo suyo
La app SHALL ocultar los proyectos de otra organización como si no existieran, y rechazar los de la propia en los que no se tiene un rol.

#### Scenario: CA-47: un proyecto de otra organización no existe
- **GIVEN** una persona que ha entrado
- **WHEN** abre la dirección de un proyecto de otra organización
- **THEN** recibe un 404, igual que con uno que no existe

#### Scenario: CA-47: un proyecto propio sin rol se rechaza
- **GIVEN** una persona que ha entrado, sin rol en un proyecto de su organización
- **WHEN** abre la dirección de ese proyecto
- **THEN** recibe un 403 y no ve su nombre
