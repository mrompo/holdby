# Demo con datos de ejemplo

**Requisitos:** RF-01, RF-04, RF-36, RF-37, RF-44, RF-46, RNF-01 y RNF-03; CA-23, CA-127, CA-129 a CA-132, CA-150 y CA-163. RF-44 y los criterios son nuevos: se crean en Notion al aprobar esta especificación. Va después de `plazos`, para que los datos de ejemplo nazcan con todos los estados. Amplía RF-01, RF-04, RF-36, RF-37, RF-46, RNF-01 y RNF-03.

Sirve para recorrer HoldBy entero con datos inventados. En producción todavía no se abre.

## Los datos

**Datos públicos.** Una empresa de software inventada, «Lechuza Software», con nombres de pila de la literatura fantástica. Están en el repositorio.

| Persona | Área | Papel |
| --- | --- | --- |
| Minerva | Dirección | Administra la organización |
| Hermione | Producto | Lidera «Tienda en línea», y es miembro de «App de reparto» |
| Harry | Producto | Suple a Hermione |
| Ron | Desarrollo | Es miembro de «Tienda en línea», y lidera «App de reparto» |
| Percy | Legal | Responde, sin proyectos |

- **Tienda en línea:** «Pago con tarjeta», «Cuenta de cliente» y «Devoluciones».
- **App de reparto:** «Seguimiento del pedido» y «Avisos al cliente».

Solo se usan los nombres de pila: ni marcas, ni lugares, ni imágenes, ni textos de ninguna obra.

## Decisiones

- **La demo es una organización normal marcada como demo,** en lugar de una app aparte: lo que se prueba es lo que se usa.
- **Se puede abrir sin cuenta solo fuera de producción,** como el catálogo de componentes, hasta que tenga sus límites y su borrado.
- **Administrar, liderar, suplir y ser miembro son de quien los tenga en ese momento,** en lugar de una persona fija: si el visitante cambia al líder, liderar es entrar como el nuevo. Los tres últimos son los de «Tienda en línea». Si varias personas activadas tienen el mismo papel, entra la primera por orden de creación. Responder desde Legal es siempre Percy.
- **El papel de una persona desactivada se ve apagado y con el motivo,** en lugar de desaparecer o de reactivarla sola: así se entiende qué ha pasado y no se deshace lo que hizo el visitante.
- **El reloj de cada demo es la hora de Madrid más los días de calendario avanzados,** en lugar de sumar periodos de 24 horas, que cerca de la medianoche y del cambio de hora se saltan o repiten un día. Los plazos ya reciben el reloj de fuera.
- **Avanzar cuenta días naturales,** para que se vea que el fin de semana no gasta plazo. Como máximo, 90.
- **Los correos de una demo se guardan en lugar de enviarse,** y se decide por la organización, no por la pantalla, para que ninguno se escape.
- **Los correos son únicos entre todas las cuentas que no son de demo,** también las que administran HoldBy, que no están en ninguna organización, y aparte dentro de cada demo. Los nombres, entre organizaciones reales y, aparte, dentro de cada demo. Si se mezclaran, un visitante podría averiguar quién tiene cuenta u ocupar su correo.
- **La entrada, la consola y cualquier búsqueda por correo ignoran a las personas de demo.** Como el correo se puede repetir, se podría crear en una demo a alguien con el de una persona real y dejarla sin entrar.
- **Las personas de ejemplo de una demo nacen activadas y sin contraseña,** para poder elegirlas. Las que crea el visitante se quedan sin activar, y las de ejemplo que desactiva vuelven activadas.

## Documentación

- **ADR:** uno nuevo, sobre la demo como organización propia. El 0013 ya anota que la búsqueda por correo ignora las demos.
- **README:** se explica cómo abrir la demo en local.
- **CHANGELOG:** sin cambios: en producción no se nota.

## Fuera de este cambio

- Abrirla en producción, la guía, el borrado, los límites y la demo de la entrega: cambio `demo-publica`.
- Plan B, entregas y cerrar features en la demo: segunda parte.

## Fase única: se prueba con datos de ejemplo

- [ ] Escribir las pruebas de RF-44 y de los requisitos que amplía, y verlas fallar
- [ ] Crear una organización de demo con sus datos, y su inicio, que en producción no existe
- [ ] Dejar fuera de las demos la entrada, la consola, la lista de organizaciones y cualquier búsqueda por correo
- [ ] Añadir cambiar de papel, avanzar un día y la bandeja de correos
- [ ] Escribir el ADR de la demo
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
