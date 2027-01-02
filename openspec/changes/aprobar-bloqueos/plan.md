# Aprobar bloqueos y elegir quién responde

**Requisitos:** RF-06, RF-07, RF-09, RF-32, RF-34, RF-39 y RNF-10; CA-01, CA-02, CA-03, CA-15, CA-22 y CA-80 a CA-90. RF-32, RF-39 y los criterios desde el CA-80 son nuevos: se crean en Notion al aprobar esta especificación. Va después de `crear-bloqueos`.

La fase 1 va en dos pull requests: aprobar un bloqueo ya creado y, encima, devolver, descartar y aprobar al crear.

De CA-02 falta que el bloqueo aparezca en el tablero: va con `tablero-de-la-organizacion`.

## Decisiones

- **Las transiciones se escriben por acción,** con sus estados de origen y su destino, en lugar de una lista de estados a los que puede pasar cada uno. Aprobar y cambiar la persona acaban en «Esperando»: mirando solo los estados, se podría aprobar algo que no está por aprobar.
- **El correo se guarda en la cola en la misma transacción que el cambio** (ADR 0004). Si falla el guardado no sale, y si falla el envío no se pierde la aprobación.
- **Cada correo lleva una clave única** con el evento del historial que lo provoca, el tipo de aviso y el destinatario, para que un reintento no lo duplique. Cada cambio es un evento nuevo, así que dos cambios seguidos avisan dos veces aunque el texto sea el mismo. Enviarlo otra vez a mano crea un aviso nuevo. «Un solo correo» quiere decir que se registra una vez: si el proceso cae justo después de enviarlo, puede llegar repetido, como ya acepta el ADR 0004.
- **Se intenta cinco veces en una hora, más o menos,** cada vez más espaciadas, en lugar de sin límite: después lo sabe el líder, que puede hacer algo.
- **Cada acción nueva guarda su evento en el historial** (`crear-bloqueos`), que además da la clave de los correos. Cada una sube la versión del bloqueo, como al corregir, y el evento guarda a cuál llega: así se sabe qué ha cambiado desde la que leyó el líder (CA-82).
- **Antes de enviar se vuelve a mirar el bloqueo y la cuenta,** porque un reintento puede llegar una hora después. Un correo que pide hacer algo no sale si ya no hay nada que hacer, y ninguno sale a una cuenta desactivada.
- **«Por aprobar» va arriba en la página de inicio** de quien puede aprobar, porque lo que está por aprobar no sale en el tablero y el primer correo se puede perder.
- **El correo no lleva el contexto,** porque puede reenviarse y acabar fuera de la organización.
- **La petición dice a quién acudir sin nombrar a nadie,** como la entrada: quien responde puede no estar en ningún proyecto y no ve quién administra.
- **La dirección del enlace existe ya en este cambio,** en lugar de llevar a una página que no existe: pide entrar con la cuenta (CA-84) y solo dice que todavía no se puede responder desde HoldBy. No enseña ningún dato del bloqueo. `responder-bloqueos` la sustituye. Condición: no se despliega con personas reales antes de `responder-bloqueos`.
- **El enlace no da acceso por sí solo.** Por eso el líder lo puede copiar y mandar por otra vía.
- **Toda asignación comprueba la cuenta, el área y la feature con la fila tomada,** en la misma transacción que la guarda, en lugar de fiarse de lo que había al abrir el formulario: a la vez se puede desactivar a la persona, quitarla del área o renombrar la feature. Las pruebas usan dos conexiones a la base de datos.
- **Cambiar la persona o la fecha compara una versión de la asignación,** que sube cada vez que cambian el área, la persona o la fecha. Comparar los valores daría por bueno un cambio de ida y vuelta, y usar el contador del texto invalidaría lo que la persona está escribiendo.
- **El permiso depende del rol en ese momento,** no de quién era líder al crearlo: así un cambio de líder no deja nada sin dueño.
- **Al aprobar, devolver y descartar se comprueba la versión que se ha leído,** como al corregir. Al aprobar entra también el nombre de la feature, porque se publicará.
- **Lo que vino relleno se pone al día si nadie lo ha tocado,** cada campo por su cuenta, cuando el líder ve lo que ha cambiado. Dejarlo como estaba hacía fácil aprobar un resumen viejo. Ponerlo todo al día borraría lo que ya ha escrito. Lo decidió el owner, igual que enseñar el cambio antes que los errores de los campos, también al devolver, descartar y crear aprobado.
- **Hasta que salgan los correos, la app lo dice:** «HoldBy todavía no avisa a nadie: díselo tú», al aprobar y en lo que está «Esperando». Callarlo haría creer que la persona ya lo sabe. La fase 2 quita la frase. Al devolver y descartar dice «El equipo verá el motivo en el bloqueo».
- **Si dos personas del área se llaman igual, quien aprueba ve su correo,** como al añadir miembros. Sin él, la pregunta podría llegar a la que no es.
- **Repetir un envío que ya se guardó se da por bueno,** como al corregir, si es la última acción, de la misma persona y con los mismos datos. Un doble clic no es otra persona que se adelanta.
- **Aprobar al crear se pide con una casilla sin marcar,** en lugar de deducirlo de los datos que se rellenen: con tres de cuatro no se sabría si falta uno o si no se quería aprobar. Deja dos eventos, porque son dos decisiones.
- **Descartar tiene su propia página,** con el aviso y un botón que dice lo que hace. Una ventana de confirmación se acepta sin leer.

## Documentación

- **ADR:** el 0004 pasa a aceptado si salen los primeros correos, con el proveedor elegido, y el 0012 ya anota que las transiciones se escriben por acción.
- **README y portada:** se apunta que ya se aprueba, con «Por aprobar» en el inicio, y qué variables pide el correo.
- **CHANGELOG:** se apuntan aprobar, devolver, descartar, cancelar y los avisos.

## Fuera de este cambio

- Responder, y la petición que sustituye al aviso provisional: cambio `responder-bloqueos`.
- El tablero de la organización: cambio `tablero-de-la-organizacion`.
- Contar días laborables, el máximo de días y vencer: va con los plazos.
- Recordar al líder lo que sigue por aprobar: cambio `plazos`, que trae los días laborables y los recordatorios.

## Fase 1: se aprueba, se devuelve y se descarta

- [x] Escribir las pruebas de RF-06, RF-07 y RNF-10 sin los correos, y verlas fallar
- [x] Crear en `Domain` las acciones, con sus estados de origen y su destino
- [x] Crear el formulario de aprobar, con lo sugerido ya puesto y las personas sin activar a la vista
- [x] Aprobar al crear, si lo hace el líder con todos los datos
- [x] Rechazar dos aprobaciones a la vez, y aprobar, devolver o descartar un texto que ha cambiado
- [x] Guardar el evento de cada acción en la misma transacción
- [x] Enseñar en la página del proyecto también los bloqueos que ya no están por aprobar, cada uno con su detalle
- [x] Comprobar que el ADR 0012 sigue siendo cierto
- [x] Pasar formato, análisis y pruebas, con el 100 % de cobertura en `app/Domain`

## Fase 2: salen los correos

- [ ] Elegir el proveedor de correo y anotarlo en el ADR 0004
- [ ] Escribir las pruebas de los correos de RF-06, RF-07 y RF-09, y verlas fallar
- [ ] Crear la dirección de la petición, que pide entrar y solo dice que todavía no se puede responder desde HoldBy, con su prueba
- [ ] Quitar «HoldBy todavía no avisa a nadie: díselo tú», que deja de ser cierto
- [ ] Guardar cada correo en la misma transacción, con su clave única y sus reintentos
- [ ] Comprobar al enviar que el correo sigue teniendo sentido y que la cuenta no está desactivada
- [ ] Enseñar al líder el correo que no ha salido, con enviar otra vez y copiar el enlace
- [ ] Enseñar los días que lleva cada bloqueo por aprobar
- [ ] Enseñar «Por aprobar» arriba en la página de inicio de quien puede aprobarlo
- [ ] Que `failed_jobs` no guarde datos personales de más: hoy guarda el error completo y los datos del trabajo, y nada la limpia. Con los correos llevará direcciones
- [ ] Añadir las variables del correo a `RequiredVariables` y a `.env.example`
- [ ] Pasar formato, análisis y pruebas

## Fase 3: se cambia y se cancela

- [ ] Escribir las pruebas de RF-32 y RF-39, y verlas fallar
- [ ] Cambiar la persona o la fecha, y cancelar, con sus correos y su historial
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
