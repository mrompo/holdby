# Crear bloqueos y features

**Requisitos:** RF-03, RF-05, RF-08, RF-18 (historial) y RNF-04, y el aviso de RNF-11; CA-11, CA-24, CA-73 a CA-79 y CA-146. Los que van desde el CA-73 son nuevos: se crean en Notion al aprobar esta especificación. Va después de `proyectos-y-roles` y de `portada`.

De RF-05 falta que el bloqueo del líder no necesite aprobación (T2): va con aprobar. De RF-08 falta corregir uno «Con objeción» o «Sin resolver»: va con responder y con los plazos.

## Decisiones

- **Las reglas van en `Domain`,** con los estados en un `enum` (ADR 0012): qué hace falta para crear un bloqueo, cuántas opciones y desde qué estados se corrige.
- **Cada bloqueo lleva dos contadores,** en lugar de quedarse con el último cambio que llegue. Uno sube con cualquier cambio y lo comprueba quien corrige, aprueba, devuelve o descarta. El otro sube solo al cambiar el texto y lo comprueba quien responde. Así nadie pisa, decide ni responde sobre algo distinto de lo que leyó.
- **Cada envío del formulario lleva un identificador único** que la base de datos no deja repetir, en lugar de solo desactivar el botón, que no sirve si falla la red.
- **La sugerencia se guarda aparte del área y del plazo definitivos,** para que nada la confunda con lo que decidió el líder.
- **El formulario usa Livewire,** que se instala aquí: tres pasos que conservan lo escrito y una feature que se crea sin salir son la primera pantalla que lo necesita (ADR 0002).
- **El historial nace aquí,** en la misma transacción que cada cambio, porque ya hace falta para ver qué se ha corregido. Un disparador de la base de datos impide editarlo y borrarlo: quitar permisos no basta si la app es dueña de sus tablas. Cada evento lleva su organización y la versión del bloqueo a la que llega desde que se escribe, porque después no se pueden añadir. La base de datos también rechaza una corrección cuya lista de cambios no tenga sentido. Límite conocido: el usuario dueño de las tablas, que hoy es el propio de la app (`holdby` en `compose.yaml` y `.env.example`), podría desactivar el disparador.
- **Cuenta como texto todo lo que lee quien responde:** la feature, qué está parado, qué hay que decidir, el contexto, la consecuencia y las opciones, con la recomendada. Lo sugerido no: es para quien aprueba.
- **Lo que ha cambiado va en la fila de su evento,** con lo que ponía antes y lo que pone después, en lugar de en otra tabla: así lo protege el mismo disparador y no puede faltar. La feature y el área constan por su nombre de entonces.
- **Repetir una corrección propia que ya se guardó no da un 409.** Pasa si se corta la red y se envía otra vez: lo último es suyo, el bloqueo ya dice eso y no se pisa nada. Si lo último es de otra persona, sí lo da, aunque ponga lo mismo.
- **Un bloqueo devuelto no se reenvía sin cambiar algo,** y una fecha sugerida que ya ha pasado hay que cambiarla o quitarla al corregir. Decidido por el owner el 31 de diciembre de 2026.
- **El motivo de un 409 llega en texto y lo enseña el guion del formulario,** sin volver a pintarlo: lo escrito sigue en sus campos.
- **La app no juzga si el contexto es suficiente,** solo que esté. Lo juzga el líder, que puede devolverlo.

## Documentación

- **ADR:** el 0002 anota que Livewire ya está instalado, y el 0012, cómo se escriben los estados.
- **README:** deja de ser cierto que no se pueden crear bloqueos. La portada también lo dice, y se corrige: este cambio modifica el escenario «RF-48: la portada dice qué falta» del cambio `portada`. También amplía «RF-48: la portada no enseña bloqueos reales», que allí parte solo de áreas y personas, con proyectos, features y bloqueos.
- **CHANGELOG:** se apunta que ya se pueden crear y corregir bloqueos y features.

## Fuera de este cambio

- Aprobar, devolver, descartar y cancelar: cambio `aprobar-bloqueos`.
- Guardar un borrador, y una skill de IA que ayude a redactar el bloqueo: backlog.
- Pantallas, traducciones y otros tipos: hito 7.
- Cerrar features: hito 8.

## Fase 1: se crean features y bloqueos

- [x] Modificar en la especificación «RF-48: la portada dice qué falta», y corregir la portada y su prueba
- [x] Ampliar en la especificación y en su prueba «RF-48: la portada no enseña bloqueos reales» con proyectos, features y bloqueos
- [x] Escribir las pruebas de RF-03, RF-05, RNF-04 y RNF-11, y verlas fallar. **Salvedad:** casi todas se escribieron después del código, así que no se vieron fallar primero. Se comprobaron después, rompiendo el código
- [x] Crear en `Domain` el bloqueo, los nueve estados del MVP y lo que exige para crearse
- [x] Crear las features, su formulario y su lista en la página del proyecto
- [x] Instalar Livewire y crear el formulario del bloqueo en tres pasos
- [x] Enseñar los bloqueos por aprobar en la página del proyecto, y el detalle de cada uno
- [x] Impedir que el mismo envío cree dos bloqueos
- [x] Guardar un evento con cada cambio, e impedir que se edite o se borre
- [x] Anotar la evolución de los ADR 0002 y 0012
- [x] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [x] Pasar formato, análisis y pruebas, con el 100 % de cobertura en `app/Domain`

## Fase 2: se corrigen

- [x] Escribir las pruebas de RF-08 y verlas fallar
- [x] Corregir según el estado y quién lo intenta, y guardar qué ha cambiado en la misma transacción
- [x] Rechazar una corrección hecha sobre una versión anterior, sin perder lo escrito
- [x] Enseñar los cambios en el detalle del bloqueo
- [x] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [x] Pasar formato, análisis, pruebas y validación de especificaciones
