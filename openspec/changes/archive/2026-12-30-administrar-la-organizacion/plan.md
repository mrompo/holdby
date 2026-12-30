# Administrar la organización

**Requisitos:** RF-01 (áreas y personas), RF-04, RF-36, RF-37, RF-38, RF-46 y RNF-01; CA-33, CA-51 a CA-60, CA-63 a CA-67, CA-142, CA-143, CA-154, CA-155, CA-160 y CA-161. RF-36, RF-37, RF-38, RF-46 y los criterios son nuevos, menos el CA-33, que se adelanta del hito 10: se crean en Notion al aprobar esta especificación. Va después de `entrar-con-cuenta` y antes de `proyectos-y-roles`, que completa RF-01 con los proyectos.

## Decisiones

- **Hay dos niveles de administración** (ADR 0015). La base de datos impide que una persona administre HoldBy y pertenezca a una organización a la vez, o que no haga ninguna de las dos cosas.
- **La organización, su primer administrador y su enlace se crean en una sola transacción,** en lugar de en dos pasos: una organización sin nadie que la gestione no sirve.
- **Del enlace solo se guarda su huella,** en lugar del enlace. Quien lea la base de datos no puede activar cuentas. Por eso se enseña una sola vez, con un botón para copiarlo.
- **Los enlaces dados y usados, y los anulados al recuperar la cuenta de HoldBy, se apuntan aparte,** en un registro que un disparador impide cambiar y borrar, en lugar de guardar solo quién dio el último, que el siguiente enlace tapa. No guarda el enlace ni su huella. Cada apunte lleva su organización desde que se escribe, porque después no se puede añadir. Límite conocido: el usuario dueño de las tablas, que hoy es el propio de la app (`holdby` en `compose.yaml` y `.env.example`), podría desactivar el disparador.
- **El enlace de la primera activación vale 7 días,** en lugar de 48 horas: hay que hacérselo llegar a la persona por otra vía y puede tardar en verlo. El de recuperación sigue en 48 horas, porque abre una cuenta que ya tiene historial.
- **El mensaje para copiar lo redacta la app** y se enseña junto al enlace, la única vez que se ve.
- **Cada persona tiene un solo enlace a la vez.** Regenerarlo sustituye la huella guardada, en lugar de acumular enlaces que habría que anular. Usarlo cierra sus demás sesiones.
- **Al quitar la administración a alguien o desactivarlo se anulan los enlaces sin usar que dio,** porque podría habérselos guardado y entrar como otra persona. Quien los necesite pide uno nuevo.
- **Dar un enlace comprueba que quien lo da sigue administrando, con su fila tomada,** en la misma transacción que lo guarda, en lugar de solo al abrir la página: si se le quita la administración a la vez, no queda un enlace suyo sin anular.
- **Quien administra HoldBy corrige el correo del primer administrador mientras no se haya activado,** porque nadie más podría y la salida sería crear una segunda cuenta. Después no: podría llevarse una cuenta que ya se usa.
- **La organización guarda quién es su primer administrador** al crearla, en lugar de deducirlo de fechas o identificadores: es el único cuyo correo puede corregir quien administra HoldBy.
- **El enlace no se escribe en los registros** del servidor ni se envía a otras páginas: mientras vale, equivale a la cuenta.
- **El correo y los nombres únicos se impiden con índices** que no distinguen mayúsculas, en lugar de solo en el código, que falla si dos personas guardan a la vez.
- **Quitar a un administrador o desactivar su cuenta bloquea antes los de su organización,** en lugar de solo contarlos: si los dos cambios llegan a la vez, el segundo ve el primero y se rechaza.
- **Que una cuenta está activada se guarda como un dato propio,** en lugar de deducirlo de que tenga contraseña: hay métodos de entrada sin ella (ADR 0013), y una cuenta que se vuelve a activar está «Sin activar». También se guarda si se activó alguna vez: entonces su correo ya no se corrige, o su historial pasaría a otra dirección.
- **Contraseñas de 12 caracteres como mínimo y 72 bytes como máximo,** sin exigir símbolos ni mayúsculas: la longitud protege más y se recuerda mejor. El máximo es porque bcrypt no mira lo que pasa de 72 bytes: se rechaza en lugar de ignorarlo en silencio. Se rechazan las más comunes, con una lista incluida en la app, en lugar de consultar un servicio de contraseñas filtradas: sería otra dependencia y habría que decidir qué pasa si no responde. La misma regla vale para el comando.
- **Formularios normales, sin Livewire,** como la entrada.
- **La pantalla de organizaciones (P10) no tiene un diseño propio:** usa la misma lista y los mismos formularios que las áreas y las personas (P7), con los componentes de la librería. La ven muy pocas personas y no pide nada distinto.
- **La zona horaria de una organización es `Europe/Madrid`** para todas, y no se pregunta ni se guarda. El MVP no necesita más.
- **Recuperar la cuenta de un administrador de organización anula los enlaces sin usar que dio,** como la de HoldBy (decidido por el owner el 30 de diciembre). La contraseña y la anulación van en la misma transacción, y cada enlace anulado queda en el registro. La primera activación no anula nada.
- **El nombre de un área admite 100 caracteres,** como los demás nombres (owner).
- **Corregir el correo de una persona sin activar le da un enlace nuevo,** que se enseña, y queda en el registro. Guardar el mismo correo no hace nada (owner).
- **Con la cuenta desactivada solo se puede volver a activar** (owner).
- **Todo enlace sin usar que se anula queda en el registro y su persona sale con «Enlace anulado»:** al recuperar una cuenta, al quitar la administración y al desactivar (owner, 30 de diciembre). La desactivada sale solo como «Desactivada»: no se le puede dar otro hasta volver a activarla. Si no se puede apuntar, no se cambia nada.
- **Las acciones sobre una organización bloquean en el mismo orden:** la fila de la organización, sus personas por identificador y sus enlaces.

## Documentación

- **ADR:** se crea el 0015. El 0010 ya anota que hay un segundo nivel. El 0014 anotará que la activación es pública.
- **README:** se explica cómo crear y recuperar la primera cuenta, y el orden: organización, áreas y personas.
- **CHANGELOG:** se apunta que ya se pueden crear organizaciones, áreas y personas.

## Fuera de este cambio

- Crear proyectos: cambio `proyectos-y-roles`.
- Archivar organizaciones o áreas: hito 10. Las personas no se borran: se desactivan.
- Enviar el enlace por correo: fuera del MVP. Quien crea a la persona se lo hace llegar.
- Que la propia persona cambie su contraseña, o la recupere por correo: hito 10. Hasta entonces, le da un enlace un administrador.

## Fase 1: se crea una organización y su administrador entra

- [x] Escribir las pruebas de RF-36, RF-37, RF-04 y RNF-01, y verlas fallar
- [x] Añadir a las personas quién administra HoldBy y quién su organización, con sus restricciones
- [x] Crear el comando de la primera cuenta, que también le pone una contraseña nueva
- [x] Crear la lista de organizaciones, su formulario y el cambio de nombre
- [x] Crear el enlace de activación, su página y la forma de regenerar el de un administrador
- [x] Corregir el correo del primer administrador sin activar, con su apunte en el registro
- [x] Enseñar el mensaje para copiar junto a cada enlace
- [x] Apuntar cada enlace dado y usado, e impedir que el registro se cambie o se borre
- [x] Anotar en el ADR 0014 que la activación es pública
- [x] Explicar la primera cuenta en el README y apuntar el cambio en `CHANGELOG.md`
- [x] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [x] Pasar formato, análisis y pruebas
- [x] Añadir a los datos de ejemplo una cuenta que administra HoldBy, y marcar quién administra cada organización

## Fase 2: el administrador organiza sus áreas y sus personas

- [x] Escribir las pruebas de RF-01, RF-38 y RF-46, y verlas fallar
- [x] Completar lo que la fase 1 dejó sin pantalla: las pruebas de «RF-04: se sabe quién dio el último enlace» y «RF-04: se ve quién está sin activar y desde cuándo», lo que ven los administradores en «RF-04: dar y usar enlaces deja un rastro que no se pierde» y en CA-65, y la prueba de CA-52
- [x] Crear las áreas y su relación con las personas, sin mezclar organizaciones
- [x] Crear la lista y los formularios de áreas
- [x] Crear la lista y los formularios de personas, con sus áreas, el botón para regenerar el enlace, quién dio el último y el registro de enlaces
- [x] Enseñar en la lista de personas quién está «Sin activar» y desde cuándo
- [x] Nombrar y quitar administradores, sin que la organización se quede sin ninguno
- [x] Desactivar una cuenta, con sus sesiones y su enlace, y volver a activarla
- [x] En cada acción que escriba un administrador de organización, comprobar con su fila bloqueada que su permiso y su contraseña siguen siendo los de la petición, como `HoldByAdmins::lock`
- [x] Decidir con el owner si recuperar la cuenta de un administrador de organización anula los enlaces que dio, como la de HoldBy
- [x] Añadir áreas a los datos de ejemplo
- [x] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [x] Actualizar README, `CHANGELOG.md` y bitácora, y archivar este cambio
- [x] Pasar formato, análisis, pruebas y validación de especificaciones

Quien administra HoldBy se bloquea con `for no key update`: apuntar a su nombre una anulación pide su clave, y con `for update` acababa en un bloqueo mutuo.
