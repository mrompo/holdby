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
