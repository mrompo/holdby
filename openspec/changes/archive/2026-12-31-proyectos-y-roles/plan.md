# Proyectos y roles

**Requisitos:** RF-01 (proyectos), RF-02, RF-34 y RNF-02; CA-32, CA-42 a CA-47, CA-61, CA-62, CA-70 a CA-72 y CA-144. Los que van desde el CA-61 son nuevos: se crean en Notion al aprobarlos. Va después de `administrar-la-organizacion`.

## Decisiones

- **Quién es el líder se guarda solo como rol de la librería,** en lugar de repetirlo en una columna del proyecto. Con dos sitios podrían decir cosas distintas. Resuelve el punto que el ADR 0010 dejó abierto.
- **La base de datos impide dos líderes, dos suplentes o dos roles de la misma persona en un proyecto,** con índices únicos. Comprobarlo solo en el código falla si dos personas guardan a la vez. Hay que confirmarlo con las tablas reales de la librería antes de cerrar la fase 1.
- **Que siempre haya un líder se comprueba al crear el proyecto,** en un caso de uso que usan la pantalla y los datos de ejemplo, y no con el índice, que solo puede impedir que haya más de uno.
- **Los cambios de rol de un proyecto se guardan juntos,** en lugar de uno a uno: al cambiar de líder habría un momento sin ninguno o con dos.
- **El proyecto se indica a la librería en un único punto,** antes de comprobar cualquier permiso. Si se olvida, se rechaza: nunca se usan los permisos del proyecto anterior.
- **Elegir líder, suplente o miembro comprueba la cuenta con la fila tomada,** en la misma transacción, para que no se asigne a quien se está desactivando. Desactivar toma esa misma fila antes de mirar los proyectos de la persona, y la mantiene hasta guardar. Las pruebas de estos casos usan dos conexiones a la base de datos.
- **El líder y su suplente tienen el permiso de añadir miembros,** y ninguno el de quitarlos: el suplente tiene todos los permisos del proyecto (CA-45) y se pregunta por el permiso, no por el rol (ADR 0010). Añadir solo da el rol fijo de miembro, así que no reparte permisos.
- **Quien deja de suplir queda como miembro,** igual que quien deja de liderar: nadie pierde el acceso sin querer. Decidido por el owner el 31 de diciembre de 2026. Está solo en `Team::changedTo()`.
- **Guardar el formulario del proyecto comprueba que el equipo no ha cambiado desde que se abrió,** porque ahora lo cambian dos personas y el administrador quitaría sin saberlo a quien se acaba de añadir.
- **Quien añade ve de cada persona su nombre y sus áreas,** que es lo mismo que se verá al elegir a quién preguntar. Nunca sus proyectos ni quién está sin activar. Su correo, solo si dos de las personas que se ofrecen se leen igual, para no añadir a quien no era: el líder no puede quitarla después. Decidido por el owner el 31 de diciembre de 2026.

## Documentación

- **ADR:** el 0010 anota en su evolución dónde se guarda el líder, que la librería ya está instalada y que el líder añade miembros.
- **README:** se añade cómo crear un proyecto, quién añade miembros y que cada persona ve los suyos y su rol.
- **CHANGELOG:** se apuntan crear proyectos, «Mis proyectos» y los roles iniciales.

## Fuera de este cambio

- Que el líder quite miembros o reparta otros roles, definir roles propios y archivar proyectos: hito 10.
- Las acciones de los demás permisos. Aquí solo llega añadir miembros; la siguiente, crear un bloqueo, en el hito 3. Cada una comprueba su permiso en el servidor, con su prueba.

## Fase 1: cada rol tiene sus permisos

- [x] Escribir las pruebas de RF-02 y verlas fallar
- [x] Instalar `spatie/laravel-permission` con equipos activados antes de crear sus tablas
- [x] Crear los proyectos, la lista fija de permisos y los tres roles iniciales
- [x] Crear el caso de uso que crea un proyecto con su líder
- [x] Impedir en la base de datos dos líderes, dos suplentes o dos roles de la misma persona
- [x] Anotar la evolución del ADR 0010
- [x] Pasar formato, análisis y pruebas

## Fase 2: el administrador crea proyectos

- [x] Escribir las pruebas de RF-01 y verlas fallar
- [x] Crear la lista de proyectos y su formulario, con líder, suplente y miembros
- [x] Guardar de una vez los cambios de nombre y de roles
- [x] Pedir otro líder antes de desactivar a quien lidera, y sacar de sus proyectos a quien se desactiva
- [x] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [x] Pasar formato, análisis y pruebas

## Fase 3: cada persona ve sus proyectos

- [x] Escribir las pruebas de RF-34, RNF-02 y de añadir miembros (RF-01), y verlas fallar
- [x] Añadir proyectos y roles a los datos de ejemplo, con alguien que lidera uno y es miembro de otro
- [x] Añadir cada pantalla nueva a la prueba «CA-47: ninguna pantalla de proyectos enseña nada de otra organización», y verla fallar sin su filtro
- [x] Completar «Mis proyectos» y crear la página del proyecto, con su nombre, su equipo y el rol de cada persona
- [x] Dejar que el líder y su suplente añadan miembros desde la página del proyecto, y no perderlos al guardar un formulario antiguo
- [x] Aplicar también al añadir miembros el máximo de 980, que hoy solo comprueba el formulario del administrador: si se pasa, no se podría cambiar el proyecto sin quitar a alguien
- [x] Enseñar «Configuración» en el menú solo a quien administra
- [x] Actualizar README, `CHANGELOG.md` y bitácora, y archivar este cambio
- [x] Pasar formato, análisis, pruebas y validación de especificaciones
