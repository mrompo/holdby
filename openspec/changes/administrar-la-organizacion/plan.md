# Administrar la organización

**Requisitos:** RF-01 (áreas y personas), RF-04, RF-36, RF-37, RF-38 y RNF-01; CA-33, CA-51 a CA-60 y CA-63. RF-36, RF-37, RF-38 y los criterios son nuevos, menos el CA-33, que se adelanta del hito 10: se crean en Notion al aprobar esta especificación. Va después de `entrar-con-cuenta` y antes de `proyectos-y-roles`, que completa RF-01 con los proyectos.

## Decisiones

- **Hay dos niveles de administración** (ADR 0015). La base de datos impide que una persona administre HoldBy y pertenezca a una organización a la vez, o que no haga ninguna de las dos cosas.
- **La organización, su primer administrador y su enlace se crean en una sola transacción,** en lugar de en dos pasos: una organización sin nadie que la gestione no sirve.
- **Del enlace solo se guarda su huella,** en lugar del enlace. Quien lea la base de datos no puede activar cuentas. Por eso se enseña una sola vez, con un botón para copiarlo.
- **El enlace no se escribe en los registros** del servidor ni se envía a otras páginas: mientras vale, equivale a la cuenta.
- **El correo y los nombres únicos se impiden con índices** que no distinguen mayúsculas, en lugar de solo en el código, que falla si dos personas guardan a la vez.
- **Quitar a un administrador bloquea antes los de su organización,** en lugar de solo contarlos: si dos se quitan a la vez, el segundo cambio ve el primero y se rechaza.
- **Contraseñas de 12 caracteres como mínimo,** sin exigir símbolos ni mayúsculas: la longitud protege más y se recuerda mejor. La misma regla vale para el comando.
- **Formularios normales, sin Livewire,** como la entrada.
- **La zona horaria de una organización es `Europe/Madrid`** y no se pregunta. Se podrá elegir cuando haya plazos, en el hito 5.

## Documentación

- **ADR:** se crea el 0015. El 0010 ya anota que hay un segundo nivel. El 0014 anotará que la activación es pública.
- **README:** se explica cómo crear la primera cuenta y el orden: organización, áreas y personas.
- **CHANGELOG:** se apunta que ya se pueden crear organizaciones, áreas y personas.

## Fuera de este cambio

- Crear proyectos: cambio `proyectos-y-roles`.
- Archivar organizaciones, áreas o personas: hito 10.
- Enviar el enlace por correo: hito 3, con los primeros correos.
- Recuperar una contraseña olvidada: hito 10. Hasta entonces, quien la olvide no puede entrar.

## Fase 1: se crea una organización y su administrador entra

- [ ] Escribir las pruebas de RF-36, RF-37, RF-04 y RNF-01, y verlas fallar
- [ ] Añadir a las personas quién administra HoldBy y quién su organización, con sus restricciones
- [ ] Crear el comando de la primera cuenta
- [ ] Crear la lista de organizaciones, su formulario y el cambio de nombre
- [ ] Crear el enlace de activación, su página y la petición de uno nuevo
- [ ] Anotar en el ADR 0014 que la activación es pública
- [ ] Explicar la primera cuenta en el README y apuntar el cambio en `CHANGELOG.md`
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Pasar formato, análisis y pruebas

## Fase 2: el administrador organiza sus áreas y sus personas

- [ ] Escribir las pruebas de RF-01 y RF-38, y verlas fallar
- [ ] Crear las áreas y su relación con las personas, sin mezclar organizaciones
- [ ] Crear la lista y los formularios de áreas
- [ ] Crear la lista y los formularios de personas, con sus áreas y la petición de otro enlace
- [ ] Nombrar y quitar administradores, sin que la organización se quede sin ninguno
- [ ] Añadir áreas a los datos de ejemplo
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
