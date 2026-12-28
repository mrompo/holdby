# Demo

**Requisitos:** RF-01, RF-04, RF-18, RF-33, RF-35, RF-36, RF-37, RF-44, RF-45, RF-46, RNF-01, RNF-03, RNF-07, RNF-11 y RNF-12; CA-18, CA-23 y CA-127 a CA-141, CA-150 y CA-151. RF-44, RF-45 y los criterios desde el CA-127 son nuevos: se crean en Notion al aprobar esta especificación. Es el último cambio del MVP: va después de `plazos`, y amplía RF-01, RF-04, RF-18, RF-33, RF-35, RF-36, RF-37, RF-46, RNF-01 y RNF-03.

## Los datos

**Demo pública.** Una empresa de software inventada, «Lechuza Software», con nombres de pila de la literatura fantástica. Están en el repositorio.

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

**Demo de la entrega.** Una escuela de negocio que prepara un máster, con los mismos papeles y el mismo recorrido. Sus datos no están aquí, porque llevan nombres de personas reales y este repositorio es público.

## Decisiones

- **Los datos de la entrega se leen de un archivo del servidor,** indicado en la configuración, con el mismo formato que los públicos. Una prueba comprueba el formato con datos inventados.
- **Las dos demos usan el mismo código** y solo cambian los datos, para no mantener dos recorridos.
- **La demo es una organización normal marcada como demo,** en lugar de una app aparte: lo que se prueba es lo que se usa.
- **El reloj de cada demo es la hora de Madrid más los días de calendario avanzados,** en lugar de sumar periodos de 24 horas, que cerca de la medianoche y del cambio de hora se saltan o repiten un día. Los plazos ya reciben el reloj de fuera.
- **Los correos de una demo se guardan en lugar de enviarse,** y se decide por la organización, no por la pantalla, para que ninguno se escape.
- **Avanzar cuenta días naturales,** para que se vea que el fin de semana no gasta plazo. Como máximo, 90.
- **Los correos y los nombres son únicos entre organizaciones reales y, aparte, dentro de cada demo.** Si se mezclaran, un visitante anónimo podría averiguar quién tiene cuenta u ocupar su correo.
- **La entrada, la consola y cualquier búsqueda por correo ignoran a las personas de demo.** Como el correo se puede repetir, un visitante podría crear en su demo a alguien con el de una persona real y dejarla sin entrar.
- **Las personas de ejemplo de una demo nacen activadas y sin contraseña,** para poder elegirlas. Las que crea el visitante se quedan sin activar, y las de ejemplo que desactiva vuelven activadas.
- **Las sesiones no guardan la dirección ni el navegador,** tampoco las de cuentas reales: la tabla de Laravel trae las dos columnas y nada las usa (RNF-11).
- **Para volver a una demo, el navegador guarda una clave al azar** de al menos 128 bits, que solo vale para esa demo y caduca con ella.
- **Los disparadores del historial y del registro de enlaces solo dejan borrar lo de una demo.**
- **La sesión de una demo dura lo que la demo,** en lugar de 10 horas: el visitante no tiene contraseña para volver a entrar.
- **El usuario fijo no abre una sesión compartida:** al entrar crea una copia.

## Documentación

- **ADR:** uno nuevo, sobre la demo como organización propia y sus datos privados. El 0013 ya anota la única excepción a que entrar no crea nada, el usuario fijo, y que la búsqueda por correo ignora las demos. El 0014 añade el inicio de la demo a las páginas públicas.
- **README y portada:** se enlaza la demo y se explica cómo configurar el usuario fijo, sin dar su contraseña ni decir quién aparece en sus datos.
- **`.env.example`:** el usuario fijo, su contraseña y la ruta del archivo, vacíos y opcionales.
- **CHANGELOG:** se apunta la demo. Con ella se publica la versión 1.0.

## Fuera de este cambio

- Plan B, entregas y cerrar features en la demo: segunda parte.
- Conservar una demo o convertirla en una organización real: no está previsto.

## Antes de publicar la entrega

Lo hace una persona:

- [ ] Preparar el archivo de datos fuera del repositorio
- [ ] Decidir si se avisa a las personas que aparecen en él
- [ ] Comprobar que ni el archivo ni la contraseña están en el historial de Git

## Fase 1: la demo pública

- [ ] Escribir las pruebas de RF-18, RF-44 y RNF-12, y verlas fallar
- [ ] Crear una organización de demo con sus datos, y borrarla entera a las 24 horas
- [ ] Dejar fuera de las demos la entrada, la consola, la lista de organizaciones y cualquier búsqueda por correo
- [ ] Dejar de guardar la dirección y el navegador en las sesiones
- [ ] Añadir cambiar de papel, avanzar un día y la bandeja de correos
- [ ] Crear la guía, que se marca sola
- [ ] Limitar cuántas se abren
- [ ] Añadir «Probar la demo» a la portada, y el inicio de la demo a las páginas públicas
- [ ] Pasar formato, análisis y pruebas

## Fase 2: la entrega y la accesibilidad

- [ ] Escribir las pruebas de RF-45, RNF-07 y RNF-11, y verlas fallar
- [ ] Leer los datos de la entrega y crear el usuario fijo
- [ ] Probar con un navegador el recorrido completo, con teclado, a 360 px y con un zoom del 200 %
- [ ] Escribir el ADR de la demo
- [ ] Actualizar README, portada, `.env.example`, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
