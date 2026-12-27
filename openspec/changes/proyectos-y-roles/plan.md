# Proyectos y roles

**Requisitos:** RF-02, RF-34 y RNF-02; CA-42 a CA-47. RF-34 y los criterios son nuevos: se crean en Notion al aprobar esta especificación. Va después de `entrar-con-cuenta`.

## Decisiones

- **Quién es el líder se guarda solo como rol de la librería,** en lugar de repetirlo en una columna del proyecto. Con dos sitios podrían decir cosas distintas. Resuelve el punto que el ADR 0010 dejó abierto.
- **La base de datos impide dos líderes, dos suplentes o dos roles de la misma persona en un proyecto,** con índices únicos. Comprobarlo solo en el código falla si dos personas guardan a la vez. Hay que confirmarlo con las tablas reales de la librería antes de cerrar la fase 1.
- **Que siempre haya un líder se comprueba al crear el proyecto,** en un caso de uso que ya usan los datos de ejemplo, y no con el índice, que solo puede impedir que haya más de uno.
- **El proyecto se indica a la librería en un único punto,** antes de comprobar cualquier permiso. Si se olvida, se rechaza: nunca se usan los permisos del proyecto anterior.

## Documentación

- **ADR:** el 0010 anota en su evolución dónde se guarda el líder y que la librería ya está instalada.
- **README:** se añade que cada persona ve sus proyectos y su rol.
- **CHANGELOG:** se apuntan «Mis proyectos» y los roles iniciales.

## Fuera de este cambio

- Las pantallas para crear proyectos, añadir personas y definir roles propios: hito 10.
- Las acciones de cada permiso. La primera, crear un bloqueo, llega en el hito 3. Cada una comprobará su permiso en el servidor, con su prueba.
- Que siempre quede un administrador (CA-33): hito 10, cuando se pueda quitar.

## Fase 1: cada rol tiene sus permisos

- [ ] Escribir las pruebas de RF-02 y verlas fallar
- [ ] Instalar `spatie/laravel-permission` con equipos activados antes de crear sus tablas
- [ ] Crear los proyectos, la lista fija de permisos y los tres roles iniciales
- [ ] Crear el caso de uso que crea un proyecto con su líder
- [ ] Impedir en la base de datos dos líderes, dos suplentes o dos roles de la misma persona
- [ ] Anotar la evolución del ADR 0010
- [ ] Pasar formato, análisis y pruebas

## Fase 2: cada persona ve sus proyectos

- [ ] Escribir las pruebas de RF-34 y RNF-02, y verlas fallar
- [ ] Añadir proyectos y roles a los datos de ejemplo, con alguien que lidera uno y es miembro de otro
- [ ] Completar «Mis proyectos» y crear la página del proyecto, con su nombre y el rol
- [ ] Actualizar README, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
