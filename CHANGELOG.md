# Cambios

Qué entra en cada versión de HoldBy, contado para quien la usa o la desarrolla. Sigue el formato de [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [versionado semántico](https://semver.org/lang/es/).

## [Sin publicar]

## [0.13.0] - 2027-01-02

Lo que está por aprobar se puede también devolver o descartar, y quien puede aprobar lo hace también al crear.

### Añadido

- Devolver un bloqueo, para que se corrija, o descartarlo para siempre: el líder y su suplente, con un motivo que ve el equipo (RF-07). Si cambia mientras tanto, no se hace nada sin ver antes qué ha cambiado.
- «Aprobarlo ya», al crear un bloqueo: al líder y a su suplente les sale en el último paso, sin marcar (RF-06). El historial apunta las dos cosas.

### Cambiado

- Al actualizar se aplica una migración, que añade una columna al historial. No se puede deshacer si ya se ha devuelto o descartado algo.

### Corregido

- Con la sesión cerrada, al enviar un bloqueo, sus campos y botones ya no se quedan desactivados (RF-05). Lo escrito se puede copiar antes de volver a entrar.

## [0.12.0] - 2027-01-02

Un bloqueo se aprueba y queda esperando a una persona. HoldBy todavía no la avisa: se lo tiene que decir quien aprueba. Tampoco se puede todavía responder, cancelar ni cambiar la persona o la fecha.

### Añadido

- Aprobar un bloqueo: el líder y su suplente eligen el área, la persona, un resumen y una fecha límite, con lo sugerido ya puesto, salvo una fecha que no sea posterior a hoy (RF-06). Queda «Esperando», y el equipo ve a quién, hasta cuándo y quién lo aprobó. Si cambia el bloqueo o el nombre de su feature mientras tanto, no se aprueba sin ver antes qué ha cambiado, y lo que vino relleno y nadie ha tocado se pone al día.
- La página del proyecto enseña también los bloqueos que ya no están por aprobar, con su estado (RF-06).

### Cambiado

- La portada dice que los bloqueos ya se pueden aprobar y qué falta todavía (RF-48).
- Al actualizar se aplica una migración, que añade cuatro columnas a los bloqueos y a su historial. No se puede deshacer si ya se ha aprobado alguno.

## [0.11.2] - 2027-01-02

### Corregido

- El historial de un bloqueo ya no dice que solo cambia algo que no se ve cuando ese carácter es parte de una tecla, como 1️⃣, o de una bandera de país (RF-18).
- Un signo que se ve ya no se pierde al guardar si está al principio o al final de un texto, como «؁» delante de un año en árabe (RNF-04). Lo que se borró antes no se recupera. Al comparar nombres de features, esos signos siguen sin contar.

## [0.11.1] - 2027-01-01

### Corregido

- El historial de un bloqueo explica también los cambios que antes callaba: con caracteres que no se ven pero que pueden cambiar de sitio o de forma las letras de al lado, como en árabe (RF-18). Ahora dice «Solo cambian los espacios, los saltos de línea o caracteres que por sí solos no se ven.»

## [0.11.0] - 2027-01-01

HoldBy se prepara para publicarse en internet.

### Añadido

- Los proxies de los que se fía la app, con `TRUSTED_PROXIES` y `CLIENT_IP_HEADER` (RNF-16, RNF-05). Detrás de un proxy, la app sabe que va por HTTPS y el límite de intentos cuenta por persona. Son opcionales; sin ellas no se fía de ninguno. Con un proxy mal escrito, como `*`, o que valga por todas las direcciones, no arranca.
- Cómo avisar en privado de un fallo de seguridad ([SECURITY.md](SECURITY.md)) y cómo se revisa cada cambio, en el README.

### Cambiado

- HoldBy solo se abre con el nombre de `APP_URL` (RNF-16). Quien lo abriera con otro nombre o por su dirección IP verá un error que lleva al bueno. `/health` responde con cualquiera, y al desarrollar no se mira. Si `APP_URL` no es una dirección completa, no arranca y dice qué valor no vale. Tampoco con un guion bajo en el nombre, con `HTTPS://` en mayúsculas o con un punto final: si la tuya es así, cámbiala antes de actualizar.
- La cookie de la sesión se llama siempre `holdby-session`, y con una `APP_URL` que empieza por `https` solo viaja por HTTPS (RNF-16). Quien tuviera otro `APP_NAME` tendrá que volver a entrar.
- **Los enlaces de activación dados antes de actualizar dejan de abrirse:** la página dice que se pida otro, y hay que regenerarlos. Mientras no caduquen, siguen valiendo si se pegan en `/activar`. El secreto del enlace va ahora detrás de `#`, que el navegador no envía, y así no queda en los registros del servidor (RF-04). Se abre igual que antes; sin JavaScript, la página pide pegar el enlace.

### Corregido

- Con IPv6, cambiar de dirección dentro de la misma red ya no da más intentos para entrar (RNF-05).
- El navegador solo ejecuta en HoldBy lo que es de HoldBy, no deja mostrarlo dentro de otra web y no cuenta a otras de qué página se viene. Las respuestas ya no dicen la versión de PHP (RNF-16). Para desarrollar hay que reconstruir la imagen con `docker compose up --build`.
- Abrir la portada sin haber entrado ya no guarda una sesión ni deja cookies (RNF-11).
- El registro de los fallos ya no lleva correos, valores de las consultas ni lo que se envió, y dice en qué página, trabajo o tarea fue y en qué versión (RNF-10). La salida de un comando que falla, como las migraciones, tampoco enseña los valores.

## [0.10.0] - 2027-01-01

Un bloqueo se puede corregir sin perder lo que decía antes.

### Añadido

- Corregir un bloqueo por aprobar o devuelto: quien lo creó, el líder y su suplente (RF-08). Queda por aprobar, y su historial enseña qué ponía antes y qué pone después. Si solo cambian espacios o algo que no se ve, lo dice. Si otra persona lo ha cambiado mientras tanto, no se guarda nada, se explica qué ha pasado y lo escrito sigue en la pantalla.

### Cambiado

- La portada dice que los bloqueos ya se pueden corregir y qué falta todavía (RF-48).
- Al actualizar se aplica una migración, que añade dos columnas al historial.

## [0.9.0] - 2027-01-01

El equipo de un proyecto ya puede contar qué está parado.

### Añadido

- Las features de un proyecto: crearlas y corregirlas, con su nombre, de 512 caracteres como máximo y que no se lea igual que otro del proyecto, y, si se quiere, una fecha objetivo y un enlace `https` (RF-03). Si dos personas corrigen la misma a la vez, la segunda no pisa a la primera y conserva lo que había escrito.
- Los bloqueos: se crean en tres pasos, con un resumen antes de enviar, y se responden eligiendo entre dos y cinco opciones o con texto libre (RF-05). Quedan «Por aprobar» y solo los ve el equipo del proyecto. Enviar dos veces el mismo no crea otro. Todavía no se pueden corregir, aprobar ni responder.
- El historial de cada bloqueo, con quién hizo qué y cuándo (RF-18). La base de datos no deja cambiarlo ni borrarlo.
- La página de un proyecto enseña sus bloqueos por aprobar, el más antiguo primero, y sus features.

### Cambiado

- La portada dice que ya se pueden crear bloqueos y qué falta todavía (RF-48).
- Al actualizar se aplica una migración, que solo añade tablas.
- Para desarrollar: Livewire 4. Solo lo carga la página que lo usa, y de sus direcciones quedan dos: la de su JavaScript y la que recibe los formularios.

## [0.8.0] - 2027-01-01

Cada persona ve sus proyectos.

### Añadido

- «Mis proyectos» enseña a cada persona los suyos, con su rol en cada uno, y dice qué hacer si no está en ninguno. Quien solo tiene uno llega a él directamente al entrar, si no había pedido otra página (RF-34).
- La página de un proyecto, con su nombre, su equipo y el rol de cada persona, sin sus correos (RF-34). Solo la abre quien está en él, y el proyecto de otra organización no existe (RNF-02).
- El líder de un proyecto y su suplente le añaden miembros desde su página (RF-01). Solo se puede añadir a quien tiene la cuenta activada, y de cada persona se ven su nombre y sus áreas; si dos se leen igual, también su correo, solo el de esas. El máximo de 980 miembros vale también aquí.

### Cambiado

- «Proyectos», «Áreas» y «Personas» están ahora en «Configuración», que solo tiene en el menú quien administra la organización (RF-34).
- Guardar un proyecto con cientos de miembros tarda menos.

### Corregido

- En el móvil, la barra de abajo ya no tapa el campo que hay que corregir ni su mensaje.
- En el móvil, los desplegables de personas enseñan entera la elegida, en lugar de cortarla.

## [0.7.0] - 2027-01-01

El administrador de una organización ya puede crear sus proyectos.

### Añadido

- Los proyectos de una organización: crearlos con quien los lidera, quien los suple y sus miembros, y cambiar después su nombre, de 255 caracteres como máximo, y su equipo, de 980 miembros como máximo (RF-01). Un proyecto siempre tiene líder. Al cambiar de líder o de suplente, quien lo era queda como miembro.
- Si dos personas cambian un proyecto a la vez, la segunda no pisa a la primera: ve cómo está ahora, con sus cambios encima para revisarlos (RF-01).

### Cambiado

- Quien lidera un proyecto no se puede desactivar hasta que lo lidere otra persona, y desactivar una cuenta la saca de sus proyectos (RF-01, RF-46).
- En el menú de quien administra, «Proyectos» son los de la organización. «Mis proyectos» será para los suyos, pero todavía no los enseña.
- Para desarrollar: las pruebas se niegan a empezar con la configuración en caché o en una base de datos que no sea la de pruebas.

## [0.6.1] - 2026-12-31

Los errores se explican en español.

### Añadido

- Para desarrollar, todavía sin pantallas: los proyectos, con su líder, su suplente y sus miembros, y los permisos de cada rol en cada proyecto, comprobados en el servidor y protegidos en la base de datos (RF-02). Al actualizar se aplica una migración, que no cambia ningún dato.
- Para desarrollar: el nombre de un proyecto tiene 255 caracteres como máximo (RF-01).
- Para desarrollar: los datos de ejemplo traen dos proyectos, y `db:seed` puede cargar además, desde un archivo que no está en el repositorio, una organización con sus áreas, personas y proyectos.

### Corregido

- Una dirección que no existe o que no se abre así, demasiadas peticiones seguidas, un fallo de HoldBy y el mantenimiento se explican en español y con el logotipo, también si la base de datos no responde (RNF-10). Antes salía la página de Laravel, en inglés.
- Las páginas «Sin permiso» y «La página ha caducado» llevan también el logotipo.
- Para desarrollar: el control que busca claves ya no deja pasar una escrita como valor por defecto de otra variable, ni dentro de una dirección.

## [0.6.0] - 2026-12-30

La portada explica qué es HoldBy y deja probarlo.

### Añadido

- La portada nueva (RF-48): un ejemplo inventado que se responde sin cuenta y mueve su tarjeta en el tablero, cómo funciona y qué falta todavía. No envía ni guarda nada, y no enseña ningún bloqueo real.
- El modo oscuro en la portada, cuando el equipo lo pide.
- Para desarrollar: pruebas en un navegador de verdad, dentro de Docker. Hay que reconstruir la imagen con `docker compose up --build`.

### Corregido

- En desarrollo, el navegador ya no se queda con estilos viejos al cambiar de rama: la dirección de cada archivo cambia cuando cambia su contenido.

## [0.5.0] - 2026-12-30

HoldBy ya se reconoce en sus páginas.

### Añadido

- El logotipo en la barra y en el menú, que lleva a la portada o, con cuenta, a la página de inicio (RF-47). En la barra del móvil se ve solo la tecla.
- El icono en la pestaña del navegador y en la pantalla de inicio del móvil.
- La letra Rubik, servida desde la app, con su licencia.

### Cambiado

- La marca de los avisos de éxito pasa a verde. En las variables, «Resuelto» es verde y «Con plan B», violeta.
- Las pantallas de la app se ven en claro aunque el equipo esté en modo oscuro.

### Corregido

- Un correo largo en la cabecera de la ficha de una persona ya no ensancha la página en el móvil.

## [0.4.0] - 2026-12-30

El administrador de una organización ya puede crear sus áreas y sus personas. Todavía no se pueden crear proyectos ni bloqueos.

### Añadido

- Las áreas de una organización: crearlas, cambiar su nombre y poner a cada persona en ninguna, una o varias (RF-01).
- Las personas: crearlas con su enlace de activación, cambiar su nombre y, mientras no hayan activado la cuenta, su correo (RF-01, RF-04).
- Regenerar el enlace de cualquier persona, ver quién dio el último, quién está «Sin activar» y desde cuándo, y el registro de enlaces de la organización (RF-04).
- Nombrar y quitar administradores, sin que la organización se quede sin ninguno con la cuenta activada (RF-38).
- Desactivar una cuenta y volver a activarla (RF-46).
- Áreas en los datos de ejemplo.

### Cambiado

- El mensaje que se copia con el enlace dice para qué es: administrar la organización o entrar en ella.
- La migración de las áreas no se deshace si hay áreas o cuentas desactivadas o reactivadas.

### Seguridad

- Recuperar una cuenta con un enlace anula los enlaces sin usar que dio, y cada uno queda en el registro (RF-04).
- Quien deja de administrar o se desactiva pierde los enlaces sin usar que dio. Al dejar de administrar dejan de valer también los que HoldBy le había dado.
- Desactivar una cuenta cierra sus sesiones y anula su enlace.
- Cada enlace que se anula al quitar la administración o al desactivar queda en el registro, y su persona sale con «Enlace anulado», salvo la desactivada.
- Lo de otra organización responde como si no existiera, y la base de datos impide poner en un área a una persona de otra.

## [0.3.0] - 2026-12-29

Ya se pueden crear organizaciones, cada una con su primer administrador. Todavía no se pueden crear áreas, más personas ni bloqueos.

### Añadido

- Una cuenta que administra HoldBy, que se crea y se recupera desde la consola con `php artisan holdby:admin` (RF-37).
- La lista de organizaciones: crear una con su primer administrador, cambiar su nombre, regenerar el enlace de sus administradores y corregir el correo del primero mientras no haya activado su cuenta (RF-36).
- Activar la cuenta con un enlace de un solo uso, que se enseña una vez con un mensaje listo para copiar (RF-04).
- Una cuenta que administra HoldBy en los datos de ejemplo, `ada@holdby.example`. En ellos, Leo y Nico administran su organización.

### Cambiado

- Sin la cuenta activada no se entra. Las cuentas que ya tenían contraseña siguen activadas.
- Cambiar la contraseña de una cuenta cierra sus sesiones abiertas en otros equipos.
- La migración de la administración no se puede deshacer si se perderían las cuentas de HoldBy o el registro de enlaces.

### Seguridad

- De cada enlace solo se guarda su huella, y no queda en la sesión ni se envía a otras páginas.
- Cada enlace dado o usado, y cada uno que se anula al recuperar la cuenta de HoldBy, se apunta en un registro que la base de datos no deja cambiar ni borrar. Al regenerar un enlace se apunta el nuevo, no la anulación del anterior.
- Las contraseñas nuevas tienen de 12 caracteres, sin contar los espacios ni lo invisible de sus extremos, a 72 bytes, y se rechazan las más usadas, el nombre y el correo.
- `holdby:admin` no pide la contraseña si no hay un terminal que la oculte.
- Recuperar con `holdby:admin` una cuenta anula los enlaces sin usar que dio, y cada uno queda apuntado.
- Los datos de ejemplo solo se cargan en local y en pruebas.
- Quien administra HoldBy no puede abrir «Mis proyectos».
- Dos cambios distintos a la vez sobre el mismo nombre o el mismo correo no se pisan: el segundo recibe un aviso y no guarda nada.

## [0.2.1] - 2026-12-29

Limpieza de los intentos de entrada. Todavía no se pueden crear bloqueos.

### Seguridad

- Los intentos de entrada caducados se borran cada hora. Antes se quedaban en la base de datos, y cualquiera podía hacerla crecer probando correos (RNF-05).

## [0.2.0] - 2026-12-29

Ya se puede entrar y salir con una cuenta. Todavía no se pueden crear bloqueos.

### Añadido

- Entrar con correo y contraseña desde la portada, y salir (RF-33). La sesión se cierra tras 10 horas sin usar HoldBy.
- «Mis proyectos», todavía vacía.
- Todas las páginas piden cuenta, salvo una lista corta de páginas públicas (RNF-01).
- Datos de ejemplo inventados para probar la entrada, con `php artisan db:seed`.
- La variable opcional `LOGIN_METHODS` elige los métodos de entrada activados; la entrada queda preparada para añadir otros (RF-35).
- Si un formulario de «Entrar» o «Salir» se rechaza por caducado, se explica en español y con un enlace a la entrada.

### Seguridad

- Las contraseñas se guardan cifradas y los intentos fallidos se frenan: cinco por minuto para el mismo correo desde la misma dirección, y 30 por minuto desde una dirección con cualquier correo (RNF-05).

## [0.1.2] - 2026-12-28

Dos librerías al día, por seguridad. Todavía no se pueden crear bloqueos.

### Seguridad

- `egulias/email-validator` pasa a la 4.0.7 y `league/commonmark` a la 2.12.0. Las versiones anteriores tienen avisos de seguridad.

## [0.1.1] - 2026-12-28

Más espacio para el contenido. Todavía no se pueden crear bloqueos.

### Añadido

- Los primeros componentes de la interfaz, con un catálogo en `/componentes` para quien desarrolla.
- Este registro de cambios, con una comprobación de que coincide con la versión que se va a publicar.

### Cambiado

- Los pull requests entran en `main` con un commit de fusión, para ver qué trajo cada uno y poder deshacerlo entero.
- `main` está protegida: solo se entra con un pull request y las comprobaciones en verde.
- La cabecera es más baja en las pantallas de trabajo y las tarjetas de bloqueo ocupan menos. La cabecera grande queda para la portada.

### Corregido

- Una palabra muy larga ya no se sale de la tarjeta de un bloqueo.

## [0.1.0] - 2026-12-27

Primera versión: la base sobre la que se construirá HoldBy. Todavía no se pueden crear bloqueos y no está desplegada.

### Añadido

**La app**

- Página pública de inicio.
- `/health` dice si funcionan la base de datos y la cola, y qué está en marcha: el commit que se indicó al construir la imagen, no el número de versión (RNF-14).
- La app no arranca si falta una variable obligatoria, y dice cuáles faltan (RNF-06).
- Cola y tareas programadas, listas para los avisos.

**Instalación**

- Todo arranca con `docker compose up`, sin instalar PHP ni PostgreSQL.
- Una sola imagen de producción para la web, la cola, las tareas y las migraciones.

**Desarrollo**

- Cada cambio pasa en GitHub por formato, análisis, pruebas, cobertura y arranque de la imagen de producción.
- Los hooks y la integración continua buscan claves y revisan los mensajes de commit.
- Normas por zona, especificaciones con OpenSpec y decisiones de arquitectura documentadas.
- Versiones calculadas a partir de los commits y publicadas en GitHub.

[Sin publicar]: https://github.com/mrompo/holdby/compare/v0.13.0...main
[0.13.0]: https://github.com/mrompo/holdby/compare/v0.12.0...v0.13.0
[0.12.0]: https://github.com/mrompo/holdby/compare/v0.11.2...v0.12.0
[0.11.2]: https://github.com/mrompo/holdby/compare/v0.11.1...v0.11.2
[0.11.1]: https://github.com/mrompo/holdby/compare/v0.11.0...v0.11.1
[0.11.0]: https://github.com/mrompo/holdby/compare/v0.10.0...v0.11.0
[0.10.0]: https://github.com/mrompo/holdby/compare/v0.9.0...v0.10.0
[0.9.0]: https://github.com/mrompo/holdby/compare/v0.8.0...v0.9.0
[0.8.0]: https://github.com/mrompo/holdby/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/mrompo/holdby/compare/v0.6.1...v0.7.0
[0.6.1]: https://github.com/mrompo/holdby/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/mrompo/holdby/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/mrompo/holdby/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/mrompo/holdby/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/mrompo/holdby/compare/v0.2.1...v0.3.0
[0.2.1]: https://github.com/mrompo/holdby/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/mrompo/holdby/compare/v0.1.2...v0.2.0
[0.1.2]: https://github.com/mrompo/holdby/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/mrompo/holdby/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/mrompo/holdby/compare/v0.0.0...v0.1.0
