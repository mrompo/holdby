# proyectos Specification

## Purpose

Decide qué proyectos ve cada persona y qué puede hacer en cada uno.

## Requirements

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
- **GIVEN** una persona sin ningún proyecto, que no es administradora
- **WHEN** entra
- **THEN** ve que todavía no está en ninguno y que se lo puede pedir a quien administra su organización

#### Scenario: CA-70: el administrador llega como los demás, con «Configuración» en el menú
- **GIVEN** un administrador con un solo proyecto, otro sin ninguno y una persona que no administra
- **WHEN** cada uno entra sin haber pedido otra página
- **THEN** el primero ve su proyecto y el segundo un botón para ir a «Configuración»; los dos la tienen en el menú, y la persona que no administra no

#### Scenario: CA-71: el equipo de un proyecto se ve desde dentro
- **GIVEN** un proyecto con líder, suplente y dos miembros
- **WHEN** un miembro abre su página
- **THEN** ve el nombre y el rol de los cuatro, sin sus correos

### Requirement: RF-02: Roles iniciales del proyecto
La app SHALL dar a cada persona, en cada proyecto, solo los permisos de su rol en ese proyecto. Cada proyecto tiene un líder, un suplente como máximo y los miembros que haga falta. Una persona tiene un solo rol en cada proyecto.

#### Scenario: CA-45: el líder y su suplente tienen todos los permisos del proyecto
- **GIVEN** el líder y el suplente de un proyecto
- **WHEN** se comprueba cada permiso en ese proyecto
- **THEN** los tienen todos: ver el panel; crear bloqueos y features; proponer y decidir retrasos; aprobar, devolver, descartar y cancelar; revisar respuestas; cerrar y reabrir features; y añadir miembros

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

### Requirement: RF-01: Crear proyectos
La app SHALL dejar que el administrador de una organización cree sus proyectos, eligiendo entre sus personas al líder, al suplente si lo hay y a los miembros, y que después cambie el nombre y los roles. El nombre de un proyecto tiene 255 caracteres como máximo, y un proyecto, 980 miembros sin contar a su líder ni a su suplente. El líder y su suplente pueden añadir a su proyecto, como miembros, a personas de la organización con la cuenta activada, y nada más.

#### Scenario: CA-61: un proyecto se crea con sus personas
- **GIVEN** el administrador de una organización con cuatro personas
- **WHEN** crea un proyecto con un líder, un suplente y dos miembros
- **THEN** lo ve en la lista, y cada persona lo ve en «Mis proyectos» con su rol

#### Scenario: CA-72: se puede elegir a quien aún no ha activado su cuenta
- **GIVEN** una persona sin activar
- **WHEN** el administrador la elige como líder de un proyecto
- **THEN** se guarda, y junto a su nombre se ve «Sin activar» hasta que active su cuenta

#### Scenario: RF-01: dos proyectos de la misma organización no se llaman igual
- **GIVEN** una organización con el proyecto «App de reservas»
- **WHEN** se intenta crear otro que se llama «app de reservas», o cambiar el nombre de otro a ese
- **THEN** se rechaza y nada cambia, aunque otra organización sí puede tener el suyo

#### Scenario: RF-01: el nombre de un proyecto tiene 255 caracteres como máximo
- **GIVEN** el administrador de una organización
- **WHEN** crea un proyecto con un nombre de 255 caracteres, y otro con uno de 256
- **THEN** el primero se crea, y el segundo se rechaza diciendo cuál es el máximo

#### Scenario: RF-01: un proyecto tiene 980 miembros como máximo
- **GIVEN** el administrador de una organización
- **WHEN** crea un proyecto con 980 miembros, y otro con 981
- **THEN** el primero se crea y se puede cambiar después, y el segundo se rechaza diciendo cuál es el máximo
- **AND** tampoco se guarda un cambio que lo deje con 981, como elegir líder a alguien de fuera cuando ya tiene 980: quien lideraba queda como miembro

#### Scenario: RF-01: el líder no añade al miembro 981
- **GIVEN** un proyecto con 979 miembros, y dos personas activadas de la organización que no están en él
- **WHEN** su líder añade a una y después intenta añadir a la otra, o su suplente la añade a la vez
- **THEN** la primera queda como miembro, y la segunda se rechaza con un 409 que dice cuál es el máximo
- **AND** el administrador puede seguir cambiando el proyecto

#### Scenario: RF-01: quien sale de un proyecto deja de verlo al momento
- **GIVEN** un miembro que tiene abierta la página de su proyecto
- **WHEN** el administrador lo quita del proyecto y él vuelve a abrirla
- **THEN** recibe un 403 y el proyecto ya no está en «Mis proyectos»

#### Scenario: RF-01: el líder no se quita sin elegir a otro
- **GIVEN** un proyecto con líder
- **WHEN** el administrador lo quita sin elegir a otra persona
- **THEN** se rechaza, el error lo explica y el proyecto sigue igual

#### Scenario: CA-62: al cambiar de líder, el anterior sigue como miembro
- **GIVEN** un proyecto con líder y un miembro
- **WHEN** el administrador elige a ese miembro como líder
- **THEN** pasa a liderarlo, quien lo lideraba queda como miembro y el proyecto tiene un solo líder

#### Scenario: RF-01: quien deja de suplir sigue como miembro
- **GIVEN** un proyecto con líder y suplente
- **WHEN** el administrador elige a otro suplente, o deja el proyecto sin ninguno
- **THEN** quien lo suplía queda como miembro, igual que quien deja de liderar, y para sacarlo del proyecto se desmarca después

#### Scenario: RF-01: el líder y su suplente añaden miembros a su proyecto
- **GIVEN** el líder y el suplente de un proyecto, y dos personas activadas de la organización que no están en él
- **WHEN** cada uno añade a una
- **THEN** las dos quedan como miembros y ven el proyecto en «Mis proyectos»

#### Scenario: RF-01: un formulario antiguo no quita a quien se acaba de añadir
- **GIVEN** el administrador con el formulario de un proyecto abierto
- **WHEN** el líder añade a un miembro y después el administrador guarda sus cambios
- **THEN** recibe un 409, ve al miembro nuevo, conserva lo que había cambiado y el equipo no cambia

#### Scenario: RF-01: al añadir solo se ven nombres y áreas
- **GIVEN** un líder que no administra la organización
- **WHEN** busca a quién añadir a su proyecto
- **THEN** ve el nombre y las áreas de las personas activadas que no están en él, sin correos salvo que dos se lean igual, sin sus otros proyectos y sin las que están sin activar o desactivadas

#### Scenario: RF-01: al añadir, si dos personas se leen igual se ve también su correo
- **GIVEN** el líder de un proyecto y varias personas a las que puede añadir, dos de ellas con el mismo nombre y las mismas áreas, aunque cambien las mayúsculas, los espacios o algo que no se ve
- **WHEN** busca a quién añadir
- **THEN** ve el correo de esas dos y el de nadie más, tampoco el de quien se llama igual pero tiene otras áreas; un miembro que no puede añadir no ve ninguno
- **AND** en un móvil, lo elegido se lee entero
- **AND** las letras parecidas de otros alfabetos no cuentan como iguales

#### Scenario: RF-01: al añadir, el correo de una persona no delata a otra que no se ofrece
- **GIVEN** el líder de un proyecto y una persona a la que puede añadir, con el mismo nombre y las mismas áreas que otra sin activar, desactivada, que ya está en el proyecto o de otra organización
- **WHEN** busca a quién añadir
- **THEN** ve a la primera sin su correo, igual que si la otra no existiera

#### Scenario: RF-01: solo se añade a quien tiene la cuenta activada en la organización
- **GIVEN** el líder de un proyecto
- **WHEN** intenta añadir directamente en el servidor a una persona sin activar o desactivada, a una que ya está en el proyecto o a una de otra organización
- **THEN** se rechaza con un 409 y nada cambia; la de otra organización, con un 404

#### Scenario: RF-01: si dos personas añaden a la misma, la segunda recibe un 409 con el equipo como ha quedado
- **GIVEN** el líder y el suplente de un proyecto, los dos con su página abierta
- **WHEN** uno añade a una persona y después el otro intenta añadir a la misma
- **THEN** el segundo recibe un 409 que explica que ya está en el proyecto, con el equipo como ha quedado, puede elegir a otra ahí mismo y nada cambia

#### Scenario: CA-32: añadir es lo único que el líder cambia del equipo
- **GIVEN** el líder o el suplente de un proyecto que no administra la organización
- **WHEN** intenta directamente en el servidor quitar a alguien, dar otro rol, añadir a un proyecto que no lidera ni suple o crear una persona
- **THEN** recibe un 403 y nada cambia

#### Scenario: RF-01: un miembro no añade a nadie
- **GIVEN** un miembro de un proyecto
- **WHEN** intenta añadir a una persona directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: RF-01: un proyecto no admite personas de otra organización
- **GIVEN** dos organizaciones
- **WHEN** el administrador de una pone en su proyecto a una persona de la otra
- **THEN** recibe un 404 y nada cambia

#### Scenario: RF-01: solo el administrador crea y cambia proyectos
- **GIVEN** el líder de un proyecto que no es administrador, y alguien que administra HoldBy
- **WHEN** cada uno intenta crear un proyecto, cambiar su nombre o cambiar los roles de quienes están en él directamente en el servidor
- **THEN** recibe un 403 y nada cambia

#### Scenario: CA-144: quien lidera un proyecto no se desactiva sin elegir a otra persona
- **GIVEN** una persona que lidera un proyecto y es miembro de otro
- **WHEN** el administrador intenta desactivar su cuenta
- **THEN** se rechaza y ve qué proyecto necesita otro líder; cuando lo tiene, puede desactivarla, deja de estar en los dos y no se la puede elegir para otro

#### Scenario: RF-01: elegir a quien lidera a la vez que se desactiva su cuenta
- **GIVEN** un proyecto con líder, y otra persona con la cuenta activada
- **WHEN** un administrador la elige como líder a la vez que otro desactiva su cuenta
- **THEN** si la desactivación va primero, se rechaza elegirla y el proyecto conserva su líder; si va primero la elección, se rechaza desactivarla porque lidera un proyecto

#### Scenario: RF-01: añadir a un miembro a la vez que se desactiva su cuenta
- **GIVEN** un proyecto, y una persona con la cuenta activada que no está en él
- **WHEN** el líder la añade a la vez que el administrador desactiva su cuenta
- **THEN** queda desactivada y fuera del proyecto, vaya primero lo que vaya

### Requirement: RNF-02: Cada organización solo ve lo suyo
La app SHALL ocultar los proyectos de otra organización como si no existieran, y rechazar los de la propia en los que no se tiene un rol.

#### Scenario: CA-47: un proyecto de otra organización no existe
- **GIVEN** una persona que ha entrado
- **WHEN** abre la dirección de un proyecto de otra organización
- **THEN** recibe un 404, igual que con uno que no existe

#### Scenario: CA-47: ninguna pantalla de proyectos enseña nada de otra organización
- **GIVEN** dos organizaciones, cada una con sus personas, sus áreas y sus proyectos
- **WHEN** alguien de una abre cualquier pantalla con proyectos, o en la que se elige a personas para uno
- **THEN** sus listas, sus fichas y lo que se puede elegir solo tienen lo de su organización
- **AND** no aparece ningún nombre de la otra, ni de persona, ni de área, ni de proyecto

#### Scenario: CA-47: un proyecto propio sin rol se rechaza
- **GIVEN** una persona que ha entrado, sin rol en un proyecto de su organización
- **WHEN** abre la dirección de ese proyecto
- **THEN** recibe un 403 y no ve su nombre
