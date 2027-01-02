# HoldBy

[![CI](https://github.com/mrompo/holdby/actions/workflows/ci.yml/badge.svg)](https://github.com/mrompo/holdby/actions/workflows/ci.yml)

Un tablero que enseña a toda la organización qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

> **En construcción.** Hoy se puede entrar y salir con una cuenta; quien administra HoldBy crea organizaciones, cada una con su primer administrador, y este crea sus áreas, sus personas, que activan su cuenta con un enlace, y sus proyectos, con quien los lidera, los suple y sus miembros. Cada persona ve sus proyectos, su rol y el equipo de cada uno, y dentro crea features y bloqueos, que quedan por aprobar y se pueden corregir; quien lidera o suple un proyecto los aprueba, eligiendo a quién se pregunta, los devuelve o los descarta, y le añade miembros. La portada explica qué es HoldBy y deja probarlo con un ejemplo inventado, sin cuenta. Además existen la cola, las tareas programadas y la comprobación del sistema. Todavía no se pueden responder los bloqueos, ni sale ningún correo.

## El problema

Un equipo de desarrollo se queda parado esperando algo de otra área: una decisión, un diseño o una traducción. Lo apunta en su herramienta de tareas, pero quien puede resolverlo no la usa y no se entera.

HoldBy lo cuenta en lenguaje claro a cualquier persona de la organización, aunque no use las herramientas del equipo.

## Instalación

Necesitas [Git](https://git-scm.com/downloads) y [Docker](https://docs.docker.com/get-started/get-docker/) con Compose y Buildx, que Docker Desktop ya incluye. PHP, PostgreSQL y, para las pruebas, Node y Chromium van dentro de Docker.

```sh
git clone https://github.com/mrompo/holdby.git
cd holdby
docker compose up
```

Abre <http://localhost:8000>. La primera vez tarda unos minutos: construye la imagen, instala las dependencias, crea `.env` con su clave y prepara la base de datos.

En <http://localhost:8000/health> verás si funcionan la base de datos y la cola. La cola tarda hasta un minuto en dar su primera señal.

Para pararlo, `docker compose down`. Si añades `--volumes`, también se borran los datos.

## Datos de ejemplo

Con la app en marcha, carga dos organizaciones inventadas, con sus áreas y sus proyectos, y una cuenta que administra HoldBy. Se puede repetir sin duplicar nada:

```sh
docker compose exec web php artisan db:seed
```

| Organización | Correo | Contraseña |
| --- | --- | --- |
| Ninguna: administra HoldBy | `ada@holdby.example` | `holdby-de-ejemplo` |
| Organización Norte, la administra | `leo@norte.example` | `holdby-de-ejemplo` |
| Organización Norte | `vera@norte.example` | `holdby-de-ejemplo` |
| Organización Sur, la administra | `nico@sur.example` | `holdby-de-ejemplo` |

La Organización Norte tiene las áreas Diseño (Vera) y Legal (Leo y Vera), y la Organización Sur, Producto (Nico).

La Organización Norte tiene además dos proyectos: «App de reservas», que Leo lidera y Vera suple, y «Web de la marca», que lidera Vera y en el que Leo es miembro. Cada uno ve los dos en «Mis proyectos», y Leo los cambia en «Configuración», en «Proyectos».

La contraseña es pública: estos datos son solo para desarrollar. Solo se cargan con `APP_ENV` en `local` o `testing`; en cualquier otro entorno se niegan, también con `--force`.

### Datos privados

Para desarrollar con datos que no pueden estar en el repositorio, como los nombres de personas reales, `db:seed` carga además las organizaciones de un archivo que esté fuera de él, con el mismo formato que [los ejemplos](database/seeders/data/example.json). Sus cuentas entran con la misma contraseña.

```sh
docker compose run --rm --no-deps \
    -v "/ruta/a/organizacion.json:/private/organization.json:ro" \
    -e PRIVATE_DATA_FILE=/private/organization.json \
    web php artisan db:seed
```

Cada organización lleva `name` y `people` (`name`, `email` y, en quien la administra, `admin`) y, si las tiene, `areas` (`name` y los correos en `people`) y `projects` (`name`, `leader`, `deputy` y `members`, con correos). El archivo se comprueba entero antes de escribir: si no existe o algo está mal, dice qué es y no carga nada.

Al repetir la carga, dos cosas pasan sin aviso:

- **Una organización que ya existe se reconoce por el correo de cualquiera de sus personas o, si no, por su nombre.** Si el archivo coincide con otra que ya habías cargado o creado en la app, sus personas se añaden a esa. No repitas correos ni nombres entre organizaciones distintas.
- **Las áreas y los proyectos solo se crean si la organización no tiene ninguno.** Los que añadas después al archivo no se cargan: créalos en la app o empieza con una base de datos vacía.

## La primera cuenta

Al instalar HoldBy no hay ninguna cuenta. La que administra HoldBy se crea desde la consola del servidor:

```sh
docker compose exec web php artisan holdby:admin
```

Pide el correo, el nombre y la contraseña dos veces, sin enseñarla. Por eso necesita un terminal: sin él, con `-T` o `docker exec -i`, se niega. Con la imagen de producción el comando es el mismo, `php artisan holdby:admin`, en un contenedor con terminal (`-it`). **Si olvidas la contraseña,** ejecútalo con el mismo correo y confirma: la anterior deja de valer, las sesiones abiertas se cierran y los enlaces sin usar que dio esa cuenta se anulan.

La contraseña tiene 12 caracteres como mínimo, sin contar los espacios de sus extremos, y 72 bytes como máximo (una letra con tilde ocupa dos), y no puede ser una de las más usadas, tu nombre ni tu correo.

## Organizaciones

El orden es: primero la organización; después, sus áreas y sus personas, y por último sus proyectos.

1. Entra con la cuenta que administra HoldBy. Llegarás a la lista de organizaciones.
2. Crea la organización con el nombre y el correo de quien la administrará.
3. Copia el mensaje con su enlace y házselo llegar: HoldBy no envía correos. Solo se enseña esa vez.
4. Esa persona abre el enlace, elige su contraseña y entra. Si su navegador no tiene JavaScript, la página le pide que pegue el enlace.

Después, quien la administra organiza lo suyo desde «Configuración», que reúne «Proyectos», «Áreas» y «Personas»:

1. Crea las áreas. Sus nombres se pueden cambiar.
2. Crea cada persona con su nombre y su correo, copia el mensaje con su enlace y házselo llegar.
3. En la ficha de cada persona, márcale sus áreas, dale o quítale la administración, regenera su enlace o desactiva y vuelve a activar su cuenta. Desde que el primer administrador activa su cuenta, la organización nunca se queda sin uno activado.
4. Crea los proyectos con su nombre, quien lo lidera y, si hacen falta, quien lo suple y sus miembros. Se puede elegir a quien aún no ha activado su cuenta.

Al abrir un proyecto se cambian su nombre y su equipo, todo a la vez. Siempre tiene líder: al elegir a otra persona, quien lo lideraba queda como miembro, y lo mismo pasa con quien lo suplía. Para sacar a alguien se desmarca. Caben 980 miembros como máximo. Si otra persona cambió el proyecto mientras tanto, no se guarda nada y se ve cómo está ahora, con tus cambios encima para revisarlos. **La cuenta de quien lidera un proyecto no se puede desactivar** hasta que lo lidere otra persona; al desactivar una cuenta, sale de todos sus proyectos.

La lista de personas dice quién está «Sin activar» y desde cuándo, y quién dio su último enlace; la ficha de cada una tiene su registro completo. **Para recuperar una contraseña olvidada,** un administrador regenera el enlace de la persona. Al usarlo se cierran sus demás sesiones y se anulan los enlaces sin usar que dio, así que habrá que volver a dárselos a quien siga sin activar. Lo mismo ocurre al quitarle la administración o desactivar su cuenta. Cada enlace anulado queda en el registro, y la lista marca a quién hay que dar otro con «Enlace anulado».

El enlace de la primera activación vale 7 días y el de recuperación, 48 horas. Si se pierde o caduca, «Regenerar enlace» da otro y anula el anterior. Mientras vale, el enlace equivale a la cuenta, así que hazlo llegar solo a esa persona. Su secreto va detrás de `#`, la parte de la dirección que el navegador no envía: no queda en los registros del servidor ni del proveedor. Sí queda en el historial del navegador donde se abre: en un equipo compartido, conviene usarlo enseguida, porque después ya no sirve.

## Entrar

Con los datos de ejemplo cargados, abre <http://localhost:8000/entrar> o pulsa «Entrar» en la portada. Llegarás a «Mis proyectos», con tu rol en cada uno, o directamente a tu proyecto si solo tienes uno. Quien administra una organización llega igual que los demás y tiene además «Configuración» en el menú. Con la cuenta que administra HoldBy se llega a las organizaciones. La sesión se cierra tras 10 horas sin usar HoldBy.

Todas las páginas piden cuenta, salvo la portada, la entrada, la activación de una cuenta, `/health` y el catálogo de componentes. La lista está en [`RequireAccount`](app/Http/Middleware/RequireAccount.php): una página nueva nace cerrada.

La página de un proyecto enseña su nombre y su equipo, con el rol de cada persona y sin sus correos. Solo la abre quien está en él: administrar la organización no basta. **Quien lo lidera y quien lo suple añaden ahí a miembros,** eligiendo entre las personas de la organización con la cuenta activada, de las que ven su nombre y sus áreas, y también el correo si dos se leen igual. Quitar a alguien o cambiar su rol sigue siendo cosa de quien administra.

## Crear, corregir y decidir un bloqueo

En la página de tu proyecto, debajo del equipo, están sus bloqueos, primero los que están por aprobar, y sus features. Cualquiera del equipo puede crear los dos.

1. **Una feature** es el trabajo que queda parado. Solo necesita un nombre, de 512 caracteres como máximo y distinto de los demás del proyecto. La fecha objetivo y el enlace a tu herramienta de tareas, que empieza por `https://`, son opcionales. Después se puede corregir; si otra persona la cambió mientras tanto, no se guarda nada y ves cómo está ahora junto a lo que habías escrito.
2. **«Crear un bloqueo»** tiene tres pasos: qué está parado, qué hace falta y un resumen antes de enviar. Se responde eligiendo entre dos y cinco opciones o con texto libre. Puedes volver atrás sin perder nada, y crear una feature sin salir. Necesita JavaScript.
3. **Al enviarlo queda «Por aprobar».** Lo ve el equipo del proyecto, con su historial, y nadie más. El área y la fecha que sugieras son solo eso: no eligen a nadie ni empiezan ningún plazo. HoldBy no envía ningún correo.
4. **«Corregir»,** en la página del bloqueo, le sale a quien lo creó, al líder y a su suplente mientras está por aprobar o devuelto. Vuelve a quedar por aprobar, y el historial enseña al equipo quién lo cambió, cuándo y qué ponía antes. Si otra persona lo cambia mientras tanto, no se guarda nada: HoldBy lo explica y deja en la pantalla lo que habías escrito, para copiarlo.
5. **«Aprobar»** le sale al líder y a su suplente mientras está por aprobar. Eligen el área, la persona de esa área a la que se pregunta, un resumen de 200 caracteres como máximo y una fecha límite posterior a hoy. Lo sugerido aparece ya puesto y se puede cambiar; si la fecha sugerida es hoy o anterior, el campo queda vacío. Quien no ha activado su cuenta sale en la lista, pero no se puede elegir, y si dos personas del área se llaman igual se ve también su correo. Si el bloqueo o el nombre de su feature cambian mientras tanto, no se aprueba: HoldBy enseña qué ha cambiado, conserva lo elegido y pone al día lo que vino relleno y nadie ha tocado.
6. **Aprobado, queda «Esperando»** a esa persona, y el equipo ve a quién y hasta cuándo. **HoldBy todavía no avisa a nadie:** díselo tú, y cuéntale qué hay que decidir, porque quien no está en el proyecto no puede abrir el bloqueo. Tampoco se puede todavía responder, cancelar ni cambiar la persona o la fecha, así que revísalo antes de aprobarlo. Si lo creas tú y puedes aprobarlo, marca «Aprobarlo ya» en el último paso y se hacen las dos cosas a la vez.
7. **«Devolver» y «Descartar»** les salen a los mismos mientras está por aprobar, y piden un motivo de 2.000 caracteres como máximo, que lee todo el equipo. Lo devuelto se puede corregir y vuelve a quedar por aprobar. **Descartar es definitivo.** Si el bloqueo cambia mientras tanto, no se hace nada: HoldBy enseña qué ha cambiado y conserva el motivo.

No escribas contraseñas, claves ni datos personales: cuando HoldBy tenga su tablero, una parte de lo aprobado la verá toda la organización.

## Variables

Están explicadas en [`.env.example`](.env.example). La app no arranca si falta una de estas, y dice cuál:

| Variable | Para qué |
| --- | --- |
| `APP_ENV` | Entorno: `local` o `production` |
| `APP_KEY` | Clave de cifrado. En local se genera sola |
| `APP_URL` | Dirección pública completa, como `https://holdby.example`, sin tildes, eñes, guiones bajos ni punto final en el nombre. Si no lo está, la app no arranca. Con ella se escriben los enlaces de activación |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Conexión con PostgreSQL |
| `MAIL_MAILER` | Cómo salen los correos. `log` no envía nada |
| `MAIL_FROM_ADDRESS` | Remitente de los correos |

`PRIVATE_DATA_FILE` es opcional y solo la usa la carga de [datos de ejemplo](#datos-de-ejemplo): la ruta de un archivo de datos privados, vista desde el contenedor. Vacía, no carga ninguno.

`LOGIN_METHODS` es opcional: dice qué métodos de entrada están activados, separados por comas. Por defecto, `password` (correo y contraseña), que de momento es el único. La app no arranca si no activa ninguno o si activa uno que no existe.

`TRUSTED_PROXIES` y `CLIENT_IP_HEADER` son opcionales y solo hacen falta si HoldBy está detrás de un proxy, como en casi cualquier alojamiento. La primera dice de qué direcciones o rangos se fía, separados por comas; vacía, de ninguno. Si alguno no es una dirección ni un rango, como `*`, o vale por todas, como `0.0.0.0/0`, la app no arranca. La segunda, en qué cabecera dicen desde qué dirección llega cada visita: por defecto, `X-Real-IP`. Sin ellas todas las visitas parecen venir de la misma dirección, y los fallos al entrar de una persona frenarían a las demás. El proxy tiene que sustituir esa cabecera si la visita la trae.

HoldBy solo se abre con el nombre de `APP_URL`; con otro responde con un error. Si hay un proxy, tiene que pasar el nombre que pidió la visita (`Host`). Si llega otro, el registro dice cuál, como mucho una vez por minuto. `/health` responde con cualquiera, para quien aloja la app, y al desarrollar (`APP_ENV=local`) no se mira. Los estilos, los guiones y los iconos tampoco pasan por esta comprobación, salvo el JavaScript de Livewire.

Si `APP_URL` empieza por `https`, las cookies solo viajan por HTTPS, la app escribe sus direcciones con HTTPS aunque el proxy no lo diga o diga otra cosa y el navegador recuerda durante un año que HoldBy no se abre sin él.

HoldBy no usa todavía ningún servicio externo.

## Cuando algo falla

Quien usa la app ve una página en español, sin detalles. El fallo queda en la salida del contenedor (`docker compose logs`), en una sola línea: cuándo, en qué página, trabajo de la cola o tarea, en qué versión, qué ha fallado y dónde. No lleva los valores de las consultas, ni correos, ni lo que se envió en la petición o se escribió en los pasos anteriores de un formulario, tampoco en mayúsculas o codificado para una dirección o en JSON. Si lo enviado ocupa más de 256 KB, o el mensaje del fallo más de 32 KB, el mensaje no sale: solo su tipo y dónde ha sido. Un límite: un valor de menos de cuatro letras, cortado, cambiado de otra forma o que venga de una cabecera sí saldría si el mensaje del fallo lo cita. Un comando que falla, como las migraciones, solo dice que el motivo está en el registro; al desarrollar (`APP_DEBUG=true`) enseña el error entero.

`LOG_CHANNEL` y `LOG_LEVEL` son opcionales: dónde se escribe el registro y desde qué gravedad. La imagen ya trae `LOG_CHANNEL=stderr`, la salida del contenedor. Si pones otro canal, o un `LOG_LEVEL` más alto que `error`, el motivo de un fallo no sale ahí, tampoco cuando la app no arranca. Solo sale siempre el de un archivo de configuración que falla: aún no se sabe qué canal hay.

## Componentes

Las pantallas se montan con componentes propios. En <http://localhost:8000/componentes> se ven los componentes con sus variantes, salvo la página con menú lateral e inferior, que ve quien administra una organización. En producción el catálogo no existe.

## Pruebas

Con la app en marcha:

```sh
docker compose exec web composer test:coverage
docker compose exec web composer analyse
docker compose exec web composer format:check
```

Las de `tests/Browser` usan un Chromium sin pantalla: en la portada, el ejemplo, el teclado, el móvil, sin JavaScript y los dos modos; en los proyectos, el teclado y el móvil; en los bloqueos, además, los fallos de la red y la sesión cerrada; y aparte, las protecciones del navegador y la activación de una cuenta. Si ya habías arrancado la app antes de que existieran, reconstruye la imagen con `docker compose up --build`: sin eso, ni siquiera arranca.

Cada cambio pasa por estas pruebas en GitHub, que además arranca la imagen de producción y comprueba que detecta una caída. Si algo falla, no se puede fusionar: [este pull request](https://github.com/mrompo/holdby/pull/9) lleva un fallo a propósito y quedó bloqueado.

## Contribuir

Activa una vez los controles que buscan claves y revisan los mensajes de cada commit, y comprueba tu equipo:

```sh
git config core.hooksPath .githooks
scripts/check-environment.sh
```

Qué ha entrado en cada versión está en el [registro de cambios](CHANGELOG.md). Qué instalar y por qué está en [Entorno de desarrollo](docs/entorno.md). Cómo llega un cambio a `main`, en el [flujo de trabajo](docs/flujo-de-trabajo.md).

## Stack y arquitectura

Laravel 13, Livewire 4, PHP 8.5, PostgreSQL 18, FrankenPHP y Pest 5. Las pruebas de navegador usan Playwright. Es un monolito con las reglas de negocio separadas del framework, para poder probarlas solas. El porqué de cada elección está en [`docs/adr`](docs/adr), y el resto, en el [índice de la documentación](docs/README.md).

## Trabajo con IA

El proyecto se desarrolla con ayuda de agentes. Sus reglas están en [`AGENTS.md`](AGENTS.md) y lo que se rechazó, en la [bitácora](docs/bitacora-ia.md).

### Cómo se revisa cada cambio

Cada cambio llega en un pull request. Lo comprueban cuatro controles automáticos y lo revisa CodeRabbit; si un control falla, GitHub no deja fusionarlo. Después, una persona lo lee y decide: ninguna IA fusiona.

El proyecto tiene una sola persona responsable y GitHub no deja aprobar un pull request propio, así que no verás aprobaciones: la revisión está en los hilos de cada pull request y en la bitácora. Los pasos están en el [flujo de trabajo](docs/flujo-de-trabajo.md).

## Seguridad

Si encuentras un fallo de seguridad, no abras una incidencia pública: [así se avisa en privado](SECURITY.md).

## Licencia

[MIT](LICENSE)

La letra, [Rubik](https://github.com/googlefonts/rubik), se sirve desde la app y tiene su propia licencia, la [SIL Open Font License 1.1](public/fonts/OFL.txt).
