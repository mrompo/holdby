## MODIFIED Requirements

### Requirement: RF-34: Mis proyectos
La app SHALL enseñar a cada persona solo los proyectos en los que tiene un rol, debajo de lo que pueda aprobar y esté «Por aprobar». La lleva directamente al proyecto si solo tiene uno, no tiene nada por aprobar y no había pedido otra página.

#### Scenario: CA-42: con varios proyectos se elige y se ve el rol en cada uno
- **GIVEN** una persona que lidera un proyecto y es miembro de otro
- **WHEN** entra
- **THEN** ve los dos, con «Líder» en uno y «Miembro» en el otro, y ningún proyecto más

#### Scenario: CA-43: con un solo proyecto se llega directamente
- **GIVEN** una persona con un solo proyecto y nada por aprobar
- **WHEN** entra sin haber pedido otra página
- **THEN** ve ese proyecto, con su nombre y su rol

#### Scenario: CA-44: sin proyectos se explica qué ocurre
- **GIVEN** una persona sin ningún proyecto, que no es administradora
- **WHEN** entra
- **THEN** ve que todavía no está en ninguno y que se lo puede pedir a quien administra su organización

#### Scenario: CA-70: el administrador llega como los demás, con «Configuración» en el menú
- **GIVEN** un administrador con un solo proyecto, otro sin ninguno y una persona que no administra, los tres sin nada por aprobar
- **WHEN** cada uno entra sin haber pedido otra página
- **THEN** el primero ve su proyecto y el segundo un botón para ir a «Configuración»; los dos la tienen en el menú, y la persona que no administra no

#### Scenario: CA-71: el equipo de un proyecto se ve desde dentro
- **GIVEN** un proyecto con líder, suplente y dos miembros
- **WHEN** un miembro abre su página
- **THEN** ve el nombre y el rol de los cuatro, sin sus correos

#### Scenario: RF-34: lo que espera su aprobación está arriba
- **GIVEN** una persona que lidera un proyecto y suple en otro, con bloqueos por aprobar en los dos, y otra líder con un solo proyecto y uno por aprobar
- **WHEN** entran sin haber pedido otra página
- **THEN** las dos ven «Por aprobar» arriba, con el proyecto, qué está parado y los días que lleva cada bloqueo, el más antiguo primero, y sus proyectos debajo

#### Scenario: RF-34: solo se ve lo que se puede aprobar
- **GIVEN** un bloqueo «Por aprobar», un miembro de su proyecto y el líder de otro
- **WHEN** cada uno entra, y después entra el líder del proyecto cuando ya se ha aprobado, devuelto o descartado
- **THEN** ninguno de los tres lo ve en «Por aprobar»
