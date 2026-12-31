# Demo pública

**Requisitos:** RF-04, RF-18, RF-33, RF-35, RF-44, RF-45, RNF-01, RNF-07, RNF-11 y RNF-12; CA-18, CA-128, CA-133 a CA-135, CA-137 a CA-141, CA-151, CA-164 y CA-165. RF-45 y los criterios son nuevos: se crean en Notion al aprobar esta especificación. Es el último cambio del MVP: va después de `demo-de-ejemplo`, y amplía RF-04, RF-18, RF-33, RF-35 y RNF-01.

## Los datos

Los públicos son los de `demo-de-ejemplo`.

**Demo de la entrega.** Una escuela de negocio que prepara un máster, con los mismos papeles y el mismo recorrido. Sus datos no están aquí, porque llevan nombres de personas reales y este repositorio es público.

## Decisiones

- **Los datos de la entrega se leen de un archivo del servidor,** indicado en la configuración, con el mismo formato que los públicos. Una prueba comprueba el formato con datos inventados.
- **Ese formato y su comprobación ya existen:** la carga de desarrollo (`db:seed`) los usa para los ejemplos y para el archivo que diga `PRIVATE_DATA_FILE`, solo en local y en pruebas. Se adelantó con la fase 1 de `proyectos-y-roles`. La demo tendrá que ampliarlo con lo que le falte, como los bloqueos.
- **Las dos demos usan el mismo código** y solo cambian los datos, para no mantener dos recorridos.
- **Las sesiones no guardan la dirección ni el navegador,** tampoco las de cuentas reales: la tabla de Laravel trae las dos columnas y nada las usa (RNF-11).
- **Para volver a una demo, el navegador guarda una clave al azar** de al menos 128 bits, que solo vale para esa demo y caduca con ella.
- **Los disparadores del historial y del registro de enlaces solo dejan borrar lo de una demo.** Deciden por la organización guardada en la propia fila, en lugar de llegar a ella por el bloqueo o por la persona, que la app podría cambiar antes de borrar. Otro impide cambiar la marca de demo, o bastaría marcar una organización real para borrar lo suyo.
- **La sesión de una demo dura lo que la demo,** en lugar de 10 horas: el visitante no tiene contraseña para volver a entrar.
- **El usuario fijo no abre una sesión compartida:** al entrar crea una copia.
- **Si su correo es el de una cuenta real, gana la cuenta real,** tanto si ya existía como si se crea después: una configuración no puede dejar a nadie fuera de su cuenta. El mensaje de la entrada es el de siempre, para no decir que ese correo es también el del usuario fijo.

## Documentación

- **ADR:** el de la demo añade sus datos privados. El 0013 ya anota la única excepción a que entrar no crea nada, el usuario fijo. El 0014 añade el inicio de la demo a las páginas públicas.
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
- [ ] Borrar entera cada demo a las 24 horas, y que los disparadores solo dejen borrar lo de una demo
- [ ] Dejar de guardar la dirección y el navegador en las sesiones
- [ ] Crear la guía, que se marca sola
- [ ] Limitar cuántas se abren
- [ ] Añadir «Probar la demo» a la portada, y abrir su inicio también en producción
- [ ] Pasar formato, análisis y pruebas

## Fase 2: la entrega y la accesibilidad

- [ ] Escribir las pruebas de RF-45, RNF-07 y RNF-11, y verlas fallar
- [ ] Leer los datos de la entrega y crear el usuario fijo
- [ ] Probar con un navegador el recorrido completo, con teclado, a 360 px y con un zoom del 200 %
- [ ] Anotar en el ADR de la demo los datos de la entrega
- [ ] Actualizar README, portada, `.env.example`, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
