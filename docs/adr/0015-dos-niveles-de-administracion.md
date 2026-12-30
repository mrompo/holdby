# 0015. Quien administra HoldBy no administra las organizaciones por dentro

**Estado:** aceptada

## Contexto

Hasta ahora había un solo administrador, el de cada organización ([ADR 0010](0010-roles-y-permisos.md)). Para usar el MVP con datos propios, alguien tiene que crear también las organizaciones, y eso queda por encima de cualquiera de ellas. A la vez, nadie debe ver datos de una organización que no es la suya.

## Decisión

Hay dos niveles, y cada uno termina donde empieza el otro:

| Quién | Qué hace | Qué no ve |
| --- | --- | --- |
| **Quien administra HoldBy** | Crea organizaciones y a su primer administrador, corrige el correo de este mientras no haya activado su cuenta y regenera el enlace de cualquier administrador | Las áreas, las demás personas y los proyectos |
| **El administrador de una organización** | Crea sus áreas, sus personas y sus proyectos, y nombra a otros administradores | Las demás organizaciones |

- **Quien administra HoldBy no pertenece a ninguna organización.** Los dos niveles no se juntan en la misma cuenta.
- **La primera cuenta se crea, y se recupera, desde la consola del servidor.** No hay ninguna página para hacerse administrador.
- **Ninguno de los dos es un rol de proyecto.** Administrar no da permisos sobre los bloqueos.

## Alternativas descartadas

- **Un solo administrador para todo:** más sencillo, pero vería a las personas de todas las organizaciones, y ninguna podría gestionarse sola.
- **Que cualquiera cree su organización al registrarse:** abre el registro al público, con sus abusos, y el MVP no lo necesita.
- **Crear las organizaciones solo desde la consola:** obliga a entrar en el servidor para cada una.

## Consecuencias

- La regla «cada consulta filtra por organización» tiene una sola excepción: la lista de organizaciones, que enseña el nombre de cada una y sus administradores.
- **Quien administra HoldBy podría entrar en una organización** usando el enlace de uno de sus administradores. Se acepta para que ninguna se quede sin acceso. No pasa inadvertido: la contraseña anterior deja de valer, y cada enlace dado, usado o anulado al recuperar la cuenta de HoldBy queda en un registro que solo crece y que ven los administradores de la organización. La aplicación no lo cambia ni lo borra, pero quien controla el servidor, o el usuario dueño de las tablas desactivando el disparador que lo protege, sí podría. Hoy ese dueño es el propio usuario de la app (`holdby` en `compose.yaml` y `.env.example`): es un límite conocido.
- **Se puede saber si un correo tiene cuenta.** Como no puede repetirse, cualquier administrador y quien administra HoldBy lo averiguan probándolo, también el de una persona de otra organización. Además, desactivar una cuenta no libera su correo: solo se corrige el de una que nunca se ha activado. Se acepta como límite del MVP.
- Quien administra HoldBy y además trabaja en una organización necesita dos cuentas, con dos correos.
- Una organización puede tener varios administradores. Desde que el primero activa su cuenta, siempre queda al menos uno con la cuenta activada. Así no depende de una sola persona ni de quien administra HoldBy.

## Cuándo revisarla

Si quien administra HoldBy tiene que dar soporte dentro de una organización.

## Evolución

- **28 de diciembre de 2026.** Decidida antes de programarla. Llega en el hito 2, después de la entrada.
- **29 de diciembre de 2026.** Programada la primera parte: la cuenta que administra HoldBy, las organizaciones con su primer administrador, sus enlaces y el registro. La base de datos impide que los dos niveles se junten en una cuenta, o que no tenga ninguno. Faltan las áreas y las personas, y que los administradores vean el registro.
- **29 de diciembre de 2026.** Tras revisar la primera parte: si dos personas cambian a la vez, con valores distintos, el nombre de una organización o el correo de su primer administrador, la segunda recibe un 409 y no guarda nada. La base de datos impide además que el registro de una organización apunte a una persona de otra.
- **29 de diciembre de 2026.** Decidido por el owner: quien administra HoldBy recibe un 403 en «Mis proyectos», y recuperar su cuenta por consola anula los enlaces sin usar que dio, y el registro apunta cada uno como anulado. Los datos de ejemplo solo se cargan en local y en pruebas.
- **29 de diciembre de 2026.** Tras la segunda revisión: lo que quien administra HoldBy pide con una contraseña que ya no es, porque su cuenta se recuperó mientras tanto, no se aplica.
- **30 de diciembre de 2026.** Programada la segunda parte: las áreas, las personas, los administradores, la desactivación y el registro de enlaces que ven los administradores. La base de datos impide unir un área y una persona de organizaciones distintas. Las acciones sobre una organización bloquean en el mismo orden: su fila, sus personas y sus enlaces.
- **30 de diciembre de 2026.** Decidido por el owner: recuperar la cuenta de un administrador de organización anula los enlaces sin usar que dio, como la de HoldBy.
- **30 de diciembre de 2026.** Decidido por el owner: el registro apunta también los enlaces sin usar que se anulan al quitar la administración o al desactivar una cuenta, a nombre de quien los había dado.
- **30 de diciembre de 2026.** Quien administra HoldBy se bloquea sin su clave (`for no key update`): apuntar a su nombre una anulación la pide, y con `for update` acababa en un bloqueo mutuo.
