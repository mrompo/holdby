# 0010. Roles y permisos por proyecto con laravel-permission

**Estado:** aceptada

## Contexto

Una misma persona lidera un proyecto y es miembro de otro. Además, el administrador tiene que poder crear roles y elegir sus permisos desde la aplicación, sin programar.

## Decisión

[`spatie/laravel-permission`](https://spatie.be/docs/laravel-permission), con su opción de equipos: cada proyecto es un equipo, así que un rol se asigna siempre en un proyecto.

- **La lista de permisos es fija** y vive en el código. Los roles iniciales, líder, suplente y miembro, no se editan ni se borran. Los propios los crea el administrador.
- **El administrador no es un rol de la librería.** Es un dato de la persona, para toda la organización.
- **Se pregunta por el permiso, nunca por el nombre del rol.** Si no, un rol propio no funcionaría.
- **Lo que depende de un bloqueo concreto no es un permiso.** Que solo responda la persona elegida, o que quien lo creó revise la entrega, se comprueba con una política de Laravel.
- **Las reglas del producto no se pueden configurar:** el silencio nunca aprueba y siempre queda un administrador.

## Alternativas descartadas

- **Roles fijos en el código:** más simple, pero no se podrían gestionar desde la aplicación.
- **Tablas propias:** habría que escribir y mantener la caché y las comprobaciones que la librería ya trae.
- **Roles para toda la organización:** quien lidera un proyecto mandaría en todos.

## Consecuencias

- La opción de equipos se activa antes de crear las tablas. Hacerlo después exige otra migración.
- Hay que indicar el proyecto en cada petición, también en las de Livewire. Si se olvida, se comprueban los permisos de otro proyecto o de ninguno: necesita una prueba con dos proyectos.
- El líder no puede repartir roles. Podría dar permisos que no le corresponden.
- Quién es el líder tiene que guardarse en un solo sitio, porque cada proyecto tiene uno. Se decide al especificar el hito 3.

## Cuándo revisarla

Si hace falta un permiso que no dependa de un proyecto, o si una persona tiene que tener varios roles en el mismo.

## Evolución

- **28 de diciembre de 2026.** Por encima del administrador de cada organización hay ahora quien administra HoldBy, que crea las organizaciones ([ADR 0015](0015-dos-niveles-de-administracion.md)). Tampoco es un rol de la librería. Lo demás no cambia.
- **28 de diciembre de 2026.** El líder y su suplente pueden añadir miembros a su proyecto. La consecuencia de que el líder no reparte roles se mantiene: no los elige, solo se da el de miembro, que es fijo.
- **31 de diciembre de 2026.** Programada la primera parte, con la librería instalada (8.6) y los proyectos como equipos (`project_id`):
  - **Quién es el líder se guarda solo como rol.** Cierra la consecuencia que quedaba abierta. Índices únicos en `model_has_roles` impiden dos líderes, dos suplentes o dos roles de la misma persona en un proyecto, confirmados con las tablas reales.
  - **El proyecto se indica en un único sitio,** `ProjectPermissions`, que al acabar lo quita y olvida los roles leídos. Sin proyecto indicado no hay ningún permiso. La comprobación de la librería en las puertas de Laravel está apagada.
  - **La base de datos añade a las tablas de la librería** la organización de cada rol asignado, para que un proyecto no tenga a nadie de otra, solo admite los permisos de la lista e impide dar un permiso suelto a una persona.
  - **Borrar un rol o una persona no lo frena la base de datos si se hace con Eloquent:** antes de borrar, la librería quita sus asignaciones, y un proyecto puede quedarse sin líder. Hoy nada borra ni unos ni otras. Quien lo haga (las demos o los roles propios del hito 10) tiene que comprobarlo antes, dentro de una transacción.
  - La librería guarda en caché qué permisos da cada rol, no quién lo tiene. Quien añada roles propios (hito 10) tiene que comprobar que un proceso que sigue en marcha, como la cola, ve el cambio.
  - **Los comandos `permission:*` de la librería siguen disponibles,** también en la imagen de producción. Desde la consola del servidor pueden cambiar los roles iniciales: `php artisan permission:create-role member web add_members` deja que cualquier miembro añada. «No se editan» vale para la app, no para quien controla el servidor, que ya puede escribir en la base de datos.
- **31 de diciembre de 2026.** Programada la segunda parte, con las pantallas del administrador:
  - **El equipo de un proyecto se lee y se cambia en `ProjectTeam`,** directamente sobre la tabla de la librería y siempre con el proyecto. `removeRole()` filtra por el proyecto indicado y, sin ninguno, no quita nada ni avisa. Los permisos se siguen preguntando solo en `ProjectPermissions`.
  - **Los roles que cambian se quitan antes de darlos,** en la misma transacción: los índices únicos se comprueban fila a fila y no admiten dos líderes ni por un momento.
  - **Nadie desactivado conserva un rol.** Desactivar una cuenta la saca de sus proyectos, y se rechaza si lidera alguno. Lo comprueba el caso de uso con las personas bloqueadas, no la base de datos: son dos tablas y una restricción no llega. Por si algo le dejara un rol, `ProjectPermissions` responde que no a una cuenta desactivada.
- **31 de diciembre de 2026.** Programada la tercera parte, con lo que ve cada persona:
  - **La página de un proyecto se abre con el permiso de ver el panel,** no por tener un rol. Hoy lo tienen los tres. Quien añada roles propios (hito 10) tiene que decidir qué ve quien no lo tenga: su proyecto saldría en «Mis proyectos» y su página respondería 403.
  - **El permiso se pregunta dos veces al añadir a un miembro:** al recibir la petición y otra vez con las personas bloqueadas, por si quien añade deja de liderar a la vez.
  - **El líder y su suplente añaden desde su página,** y entra siempre como miembro: el rol no llega en la petición.
- **31 de diciembre de 2026.** Quién corrige un bloqueo depende de quién lo creó, pero no usa una política de Laravel: la acción del dominio dice qué permiso hace falta en el proyecto, crear bloqueos para quien lo creó y aprobarlos para los demás, y se pregunta en `ProjectPermissions` como cualquier otro (`BlockerAction::requires()`, [ADR 0012](0012-estados-con-enum-y-guarda.md)). Así quien sale del proyecto deja de poder aunque lo creara. Lo que no se pueda decir con un permiso, como que solo responda la persona elegida, sigue previsto con una política.
