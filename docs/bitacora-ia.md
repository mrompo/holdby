# Bitácora del trabajo con IA

Qué se pidió, qué se rechazó o se corrigió y con qué prueba. Breve a propósito.

## Hito 1. Base

**Encargo:** proyecto Laravel con PostgreSQL, un comando para arrancar, integración continua y comprobación del despliegue. Hecho con Claude Code.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Imagen basada en Alpine | Rechazado: se usa Debian | Con Colima, el DNS no contesta a las consultas IPv6 y Alpine no podía instalar extensiones |
| `User`, `users`, Vite y Tailwind del esqueleto de Laravel | Rechazado | HoldBy tendrá `people`, y el diseño ya trae su CSS (ADR 0002) |
| Seguir las instrucciones del `AGENTS.md` que trae Laravel, que pide instalar otro paquete | Rechazado | Nadie lo había pedido. Se sustituye por reglas propias |
| `/up` de Laravel como comprobación del despliegue | Sustituido por `/health` | `/up` no mira la cola. `/health` exige un latido que pasa por las tareas programadas y por la cola |
| Control de cobertura por carpeta | Corregido | Una carpeta con código pero sin medir habría pasado. Ahora falla |

**Comprobado:** la app no arranca sin cada una de las nueve variables; la imagen de producción responde con todo en marcha y se detecta la caída de la base de datos.

### Primera revisión de CodeRabbit

Diez hallazgos. Los tres que se podían provocar a mano se reprodujeron antes de decidir.

| Hallazgo | Qué se hizo | Por qué |
| --- | --- | --- |
| Con un `DB_URL` heredado, las pruebas vaciarían otra base de datos | Corregido, pero no como proponía | Era cierto. Su solución, `force="true"`, no bastaba: Laravel lee antes `$_SERVER`. Se vio al repetir la prueba |
| `auth.json` acabaría dentro de la imagen | Corregido | Reproducido |
| La prueba del latido pasaría aunque no usara la cola | Corregido | Ahora falla si se quita `ShouldQueue` |
| Faltaba la prueba de arquitectura del dominio | Añadida | Falla con clases de Laravel y también con `now()` o `config()` |
| Nombres de pruebas sin criterio y dos frases imprecisas en los ADR | Corregido | Eran ciertos |
| `artisan --opción key:generate` no queda exento | Rechazado | Reproducido, pero falla con un mensaje claro y nada en el proyecto lo escribe así |
| Restricciones `CHECK` en la tabla `jobs` | Rechazado | La tabla es de Laravel. Las restricciones propias irán en las tablas de HoldBy |
| Proteger `report()` en `/health` | Rechazado | Solo afecta si también falla el registro. La comprobación falla igual, que es lo que importa |

## Arnés de desarrollo

**Encargo:** normas por zona y una skill de revisión para trabajar con agentes. Ideas tomadas de [CodelyTV/agent-harness](https://github.com/CodelyTV/agent-harness).

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Un `AGENTS.md` dentro de cada carpeta | Rechazado: las normas están en `docs/normas` | Back abarca varias carpetas, y crear `app/Domain` solo para guardarlo haría fallar el control de cobertura |
| Escribir todas las normas como texto | Corregido: las que se pueden comprobar son pruebas | Un texto se puede ignorar; una prueba en rojo, no |
| Pruebas de arquitectura con `expect([a, b])->not->toBeUsedIn()` | Corregido | Pasaban con el código roto: solo fallan si se usan todos los elementos a la vez. Se vio al incumplir cada norma a propósito |

**Primera revisión con la skill:** diez hallazgos en el propio arnés. Seis normas se podían esquivar (por ejemplo, con `new DateTimeImmutable('today')` o con componentes de Livewire de un solo archivo) y tres rechazaban código correcto. Se corrigieron. Queda a la vista de quien revisa que una pantalla no cambie datos con Eloquent: aún no hay modelos con los que escribir la prueba.

**Comprobado:** cada norma automática falla con los incumplimientos ensayados. Claude Code carga la de cada zona al leer uno de sus archivos.

### Especificaciones

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Copiar las especificaciones de Notion a `docs` | Sustituido por OpenSpec (ADR 0008) | Habría dos versiones del mismo texto |
| El flujo estándar de OpenSpec, con cuatro documentos por cambio | Reducido a dos | Demasiado que revisar para una sola persona |

**Comprobado:** RNF-06 ha recorrido el flujo hasta archivarse. Una especificación mal escrita y un escenario sin prueba dan error.

### Commits, versiones y claves

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Fusionar con *squash* | Cambiado a *rebase* (ADR 0009) | Se perderían los commits atómicos |
| Fusionar con *rebase* | Cambiado a commit de fusión tras el primer uso (ADR 0009) | En `main` no se veía dónde empezaba cada cambio ni se podía deshacer de una vez |
| No tener `CHANGELOG.md` y usar solo las notas de GitHub | Se añade, escrito en cada pull request (ADR 0009) | La lista de commits no cuenta qué trae una versión |
| Un guion que repetía las reglas de semantic-release para saber qué versión toca | Sustituido: la calcula el propio semantic-release en modo de prueba | CodeRabbit avisó y se comprobó: fallaba con un `feat` y su `revert`, y con `revert(ui):` |
| semantic-release con sus complementos por defecto | Se retira el de npm | No se usa y traía 18 vulnerabilidades |
| gitleaks leyendo el repositorio desde el contenedor | Corregido: recibe las líneas por la entrada estándar | En un ensayo revisó 0 bytes y dejó pasar una clave |
| Reglas de gitleaks por defecto | Se añade una para `APP_KEY` | No reconocía la clave de Laravel |

**Segunda revisión con la skill:** trece hallazgos, todos ciertos. Los más graves eran controles que daban el visto bueno sin mirar: gitleaks ignora los binarios, así que una clave en UTF-16 o un `.p12` con otro nombre entraban, y `check-commits.sh` terminaba bien si la rama no existía. Se vio fallar cada caso antes de corregirlo.

**Comprobado:** 74 ensayos con claves inventadas y mensajes incorrectos, y la secuencia de versiones de la 0.0.0 a la 1.0.0 en un repositorio de usar y tirar.

### Documentación viva y entorno

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| «Una decisión aceptada no se reescribe» como única regla | Ampliado: cada ADR dice cuándo revisarlo y anota su evolución | Una decisión que nadie vuelve a mirar acaba siendo falsa |
| «Solo necesitas Docker» en el README | Corregido | También hacen falta Git, Buildx y activar los hooks |
| Recordar en un texto que se actualice el README | Una prueba compara las variables y las versiones | Lo que se puede comprobar no depende de acordarse |

**Comprobado:** 15 incoherencias provocadas entre documentos y código; las pruebas las detectan todas.

### Revisión de CodeRabbit del arnés

Dieciséis hallazgos y tres observaciones, todos menores. Se corrigieron quince hallazgos y dos observaciones. Los fallos que se podían provocar se vieron fallar antes.

| Hallazgo | Qué se hizo | Por qué |
| --- | --- | --- |
| Varias normas de front y del reloj se podían esquivar, por ejemplo con `border: 1px solid red` | Corregido | Reproducido |
| Una clave en `composer.lock` o en un `.env.example` ilegible pasaba el hook | Corregido | Se excluían sin motivo: los archivos reales no dan falsas alarmas |
| `git switch main && git push` esquivaba el bloqueo | Corregido | Reproducido |
| Admitir mensajes de una sola letra, como `fix: x` | Rechazado | Un mensaje así no explica nada |
| La publicación no comprueba quién autorizó el cambio | Rechazado | Lo garantizará proteger `main`, que ya está previsto |

## Hito 2. Reglas

### Librería de estados

**Encargo:** decidir con una prueba si `spatie/laravel-model-states` guarda los estados.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Usar la librería como segunda barrera del dominio (ADR 0011) | Rechazado: `enum` y guarda en el modelo (ADR 0012) | Un guardado normal pasó un bloqueo de «Sin resolver» a «Resuelto», que está prohibido |

**Comprobado:** siete ensayos iguales para las dos soluciones, en una copia de usar y tirar con PostgreSQL. Ninguna detiene `saveQuietly()` ni un `update()` sobre una consulta: queda anotado como tarea en el ADR 0012.

### Primeros componentes

**Encargo:** convertir en componentes de Blade las piezas del sistema de diseño que necesita el acceso.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Especificar todas las reglas antes que el acceso | Rechazado: primero el acceso, y cada regla con su pantalla | Crear bloqueos exige saber quién es cada persona. El plan se reordenó para publicar antes un MVP |
| Pasar solo la contraseña como forma de entrar | Ampliado: métodos intercambiables (ADR 0013) | Una organización puede querer entrar con su propio acceso |
| Convertir las 21 piezas de una vez | Rechazado: solo las del acceso | Un componente sin pantalla que lo use se diseña a ciegas |
| Que la prueba de iconos lea también los nombres enlazados, como `:name="$icon"` (CodeRabbit) | Rechazado | Son variables o expresiones: su valor no se sabe leyendo la vista |

**Comprobado:** la portada es idéntica píxel a píxel antes y después. Se rompieron cinco cosas a propósito y cada una hizo fallar una prueba.

### Sistema de diseño

**Encargo:** revisar si convenía apoyarse en un sistema de diseño existente.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Usar el sistema de Atlassian | Rechazado | Su licencia solo cubre complementos integrados con sus productos |
| Pasar a la base de Primer, como recomendaba la IA | Rechazado: se mantiene el diseño propio | Ganaba espacio, pero perdía la imagen de HoldBy |
| Adoptar Tabler, como llegó a recomendar la IA | Rechazado | La IA contó como ahorro piezas que ya teníamos diseñadas. Al medirlo, el borde de sus campos tenía un contraste de 1,26 y se usaba el 4 % de su CSS |
| Usar los recursos de diseño de Apple | Rechazado | Su licencia prohíbe usarlos en contenido web |

**Comprobado:** comparar sirvió para mejorar el diseño propio. La cabecera de las pantallas de trabajo pasa de 134 a 80 px, la tarjeta de ejemplo de la portada baja de 126 a 112 px, y desde 760 px de ancho el nombre del área ya no se descoloca. La revisión encontró que una palabra muy larga se salía de la tarjeta, y se corrigió.

### Especificaciones del MVP

**Encargo:** revisar las especificaciones por bloques, con preguntas de una en una, hasta cubrir el MVP.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Dejar la respuesta fuera de plazo para después del MVP | Rechazado: entra, y alguien del equipo la acepta | Quien llega un día tarde con la respuesta clara tiene que poder darla |
| Regenerar los enlaces de un administrador solo hasta que active su cuenta | Rechazado: siempre | Si olvida la contraseña, nadie más podría ayudarle |
| Usar nombres reales en los datos de la demo pública | Rechazado: se inventan, y los de la entrega quedan fuera del repositorio | Es público, y atribuiría decisiones inventadas a personas reales |
| Permitir aprobar de nuevo el mismo texto tras una objeción (revisor) | Rechazado entonces. Después se acepta solo para «Falta información», con una nota obligatoria | Con «No estoy de acuerdo» hay que corregir. La información que faltaba puede haberse dado fuera, y forzar un cambio vacío ensucia el historial |
| Que el líder revise los nombres de áreas y proyectos antes de verse en el tablero (CodeRabbit) | Rechazado | Solo los cambia el administrador, que también decide si el tablero tiene enlace |
| Dar un único resultado al tablero con el enlace apagado (revisor) | Rechazado | Ya lo tiene: un 404, para no confirmar a nadie que ha acertado |

**Comprobado:** quien escribió las especificaciones las repasó y encontró cinco fallos. Un revisor nuevo encontró 18 más, y otro, con el encargo de desmentirlos, confirmó 12. El más grave: desde la demo, un visitante anónimo podía averiguar quién tiene cuenta.

### Segunda revisión de las especificaciones

Otros dos revisores, uno técnico y de seguridad y otro de producto, leyeron las especificaciones ya corregidas. Archivar los nueve cambios no perdía nada: los problemas estaban en lo que no se había modificado.

| Qué se propuso o había | Qué se hizo | Por qué |
| --- | --- | --- |
| Copiar para el tablero solo el resumen y qué pasa si no llega | Corregido: también qué feature y qué área | Al corregir eligiendo otra feature se publicaba un nombre sin aprobar |
| Recordar solo quién dio el último enlace | Corregido: un registro que solo crece | El siguiente enlace tapaba al anterior, así que entrar en una organización podía pasar inadvertido |
| Impedir cambiar la feature de un bloqueo ya publicado | Rechazado: se publica la copia aprobada | Corregir un bloqueo tiene que poder cambiar cualquier dato |
| Comprobar al enviar cada correo que la cuenta está activada (quien corrigió) | Rechazado: que no esté desactivada | Un líder sin activar se habría quedado sin avisos |
| Un escenario propio para quién no puede ver el registro de enlaces (revisión propia) | Rechazado | El registro está en la ficha de la persona, que ya responde 403 o 404 |
| Que «Por revisar» nunca se quede sin quien lo revise | Rechazado en el MVP: límite conocido | Pide una salida nueva para un caso muy raro, y el líder puede cancelar |
| Impedir que se sepa si un correo tiene cuenta | Rechazado en el MVP: límite en el ADR 0015 | El correo identifica a la persona en toda la instalación |

**Comprobado:** los nueve cambios archivan en orden sobre una copia y las especificaciones finales tienen los 281 escenarios, sin perder ninguno. La revisión propia de las correcciones encontró siete fallos y un revisor intentó desmentirlos: cinco confirmados y uno dudoso, corregidos, y uno descartado.

### Decisiones de producto tras la segunda revisión

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Adelantar un cambio con el panel y el historial (revisor) | Rechazado: el historial pasa a `crear-bloqueos` y el panel va después de responder | El tablero habría quedado en el octavo cambio y no en el sexto |
| Construir los datos de la demo antes de los plazos (revisor) | Rechazado: van después | Los datos de ejemplo tendrían que escribirse dos veces, sin lo vencido y con ello |
| Que la petición nombre a quien administra la organización | Rechazado: dice a quién acudir sin nombres | Quien responde puede no estar en ningún proyecto y hoy no ve quién administra |
| Contar los días que un bloqueo lleva «Devuelto» o «Con objeción», y avisar en el inicio de un correo que no ha salido (revisor) | Fuera del MVP: límites conocidos | No se han decidido, y el MVP funciona sin ellos |

**Comprobado:** los once cambios archivan en orden sobre una copia y las especificaciones finales tienen todos sus escenarios, sin perder ninguno. La revisión propia encontró ocho fallos y un revisor intentó desmentirlos: siete se sostuvieron, al menos en parte, y están corregidos.

Una última lectura de los cambios encontró tres huecos, corregidos: al dar otra fecha a otra área el tablero conservaba la anterior, no se decía si el vencimiento sobrevivía a una acción rechazada y el enlace de la petición llevaba a una página que aún no existe.

Una revisión adversarial encontró huecos de acceso, de publicación y de acciones simultáneas. Los enlaces que dio un administrador que deja de serlo, la aprobación al crear, los nombres en los filtros del tablero y el correo de quien administra HoldBy quedan cerrados con su escenario; lo que cambiaba el producto lo decidió el owner.

Se dejó fuera de este PR pedir un usuario de base de datos dueño de las tablas, distinto del de la app (CodeRabbit): cambia la instalación y el despliegue. Queda como límite conocido hasta que lo decida el owner.

### Huecos cerrados antes de programar

Los diez huecos que la última revisión dejó para más tarde se escriben ahora, antes de empezar con el código.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Resolver cada hueco al programar su cambio | Rechazado por el owner: se cierran antes | Dos afectan a lo que se guarda desde el primer día, y después sería más caro cambiarlo |
| Avisar también si alguien deja el área con su respuesta «Por revisar» | Rechazado: solo si se desactiva su cuenta | La respuesta ya está dada y puede seguir entrando |
| Diseñar aparte la pantalla de organizaciones | Rechazado: usa las piezas de la configuración | La ve muy poca gente y no pide nada distinto |

## Entrar con cuenta

**Encargo:** programar la segunda fase de `entrar-con-cuenta`: entrar y salir, todo cerrado por defecto, límites de intentos y métodos activados. Hecho con Claude Code.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Frenar mirando los intentos y apuntándolos después, como los paquetes de acceso | Rechazado: se apunta antes y se devuelve si la contraseña es buena | Muchas peticiones a la vez pasarían todas |
| `sha1` para la clave del límite | Corregido: `sha256` | La prueba de arquitectura de funciones inseguras lo rechazó |
| Igualar el tiempo con y sin cuenta con el mínimo de 200 ms de Laravel (revisión propia) | Sustituido: sin cuenta se calcula un hash igual | Con un coste de bcrypt mayor, el tiempo decía quién tiene cuenta |
| Ninguna prueba de que insistir durante la espera no gasta los intentos de los demás (revisión propia) | Añadida | Se quitó la protección y todo seguía en verde |
| «Añadir un proveedor es escribir su método» (ADR 0013) | Matizado en su evolución | Un proveedor externo necesita además sus rutas de ida y vuelta |
| Quitar «sin pedir cuenta para verlo» del README (revisión propia) | Rechazado | Describe el producto, cuyo tablero público llega después |
| Devolver un intento sin mirar de qué minuto es (CodeRabbit) | Corregido | Descontaba un fallo de la ventana siguiente |
| Unicidad del correo y rutas sin proteger (CodeRabbit, sin verificar) | Rechazado | Hay un índice único sobre `lower(email)`, y una prueba recorre todas las rutas |
| Pruebas del límite por dirección, de la caducidad de la sesión y de los datos de ejemplo (CodeRabbit) | Reforzadas | Pasaban con el código roto |

**La segunda vuelta de la revisión encontró dos fallos en las correcciones de la primera,** y se corrigieron sin una tercera:

- Una contraseña con un byte nulo daba un 500 si el correo no tenía cuenta, y no si la tenía. Al escribir la prueba se vio además que la contraseña buena seguida de un byte nulo y cualquier cosa entraba.
- Una entrada buena que terminaba justo al caducar su minuto dejaba el contador en -1 y regalaba un intento. La prueba de la primera corrección saltaba 61 segundos y no 60, así que no lo veía. De paso salió que un contador que sobrevive a su ventana alargaba la espera anunciada.

**Comprobado:** con 40 y 60 peticiones simultáneas pasan exactamente 5 fallos por correo y 30 por dirección.

**Una revisión independiente, con otro agente, no vio fallos de comportamiento, pero sí protecciones que ninguna prueba vigilaba:** la ventana al devolver un intento, el byte nulo en el correo y el cambio de sesión al entrar. Las 205 pruebas seguían en verde al quitarlas. Ahora cada una tiene la suya, vista fallar. La página de sesión caducada, que salía en inglés, se ha escrito en español sin requisito nuevo.

**CodeRabbit, ya en el pull request, encontró ocho cosas menores.** Cuatro eran ciertas y se corrigieron, las tres de comportamiento o de pruebas vistas fallar antes: el contador podía quedar en -1 si el minuto acababa al devolver un intento; la prueba de rutas no veía que «salir» se hiciera pública; otra fijaba el puerto, y un estilo repetía `hb-muted`. Las otras cuatro pedían decidir algo, y una pasada posterior añadió otra. El owner decidió las cinco:

| Qué propuso CodeRabbit | Qué se hizo | Por qué |
| --- | --- | --- |
| Borrar los intentos caducados de la base de datos | Aceptado: se limpian cada hora | Cualquiera sin cuenta podía hacerla crecer probando correos |
| Un componente para la tarjeta | Aceptado, y la prueba de normas ya no deja escribirla a mano | Lo pedía la norma de front y nada lo vigilaba |
| `strict_types` en `config` | Rechazado: se aclara la norma de back | Ningún archivo de `config` lo lleva; siguen el formato de Laravel |
| Comprobar el testigo también en formularios del mismo origen | Rechazado | No abre la puerta a otras webs |
| Que la prueba de rutas distinga quién lanza `AuthenticationException` | Rechazado | Hoy ningún controlador la lanza |

**La revisión de esas correcciones encontró una frase falsa en la norma de back,** vista a la vez por un revisor independiente y por CodeRabbit: decía, entre lo que se comprueba solo, que `config` no declara tipos estrictos, y nada lo comprueba. Ahora dice que fuera de `app` no se exigen. Se rechazó añadir otra prueba para la regla de la tarjeta: ya se había visto fallar y solo repetiría su lista.

## Administrar la organización, fase 1

**Encargo:** programar la primera fase de `administrar-la-organizacion`: la primera cuenta, las organizaciones y la activación con enlace. Hecho con Claude Code.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Aceptar contraseñas sin máximo, como decía la especificación | Decisión del owner del 29 de diciembre: se rechazan las de más de 72 bytes, con su aviso, y se añade a la especificación | bcrypt no mira lo que sobra, y la frase parecería más fuerte de lo que es |
| Pasar el enlace recién dado a otra página por la sesión | Rechazado: se enseña en la misma respuesta | La sesión está en la base de datos, y del enlace solo se guarda su huella |
| Dejar que Laravel apunte en la sesión la dirección de cada página | Corregido para la activación | Esa dirección lleva el enlace entero |
| Cerrar las demás sesiones borrando sus filas | Sustituido por la comprobación de Laravel de que la contraseña no ha cambiado | Una petición en marcha puede volver a escribir la fila |
| Usar la ruta con `route()` para escribir el enlace | Sustituido por `APP_URL` | La dirección de la petición puede no ser la pública |
| El criterio de una prueba con dos cifras como máximo | La norma admite tres | Ya hay criterios como el CA-154 |

**La skill `revisar` encontró seis fallos, confirmados por un segundo agente,** y se corrigieron con su prueba vista fallar:

- Un navegador con la sesión caducada que abría un enlace lo dejaba entero en la base de datos: la comprobación de la sesión lo mandaba a la entrada y apuntaba la dirección. Se había protegido una de las dos formas de apuntarla.
- Volver a cargar los datos de ejemplo tras renombrar una organización fallaba y dejaba una vacía.
- La consola recortaba los espacios de la contraseña y la web no, así que la misma no valía en los dos sitios. La respuesta simulada de las pruebas no lo veía.
- Sin enviar la contraseña repetida, la cuenta se activaba igual.
- Guardar el mismo correo apuntaba una corrección en un registro que no se puede borrar.
- Una aserción comparaba un dato consigo mismo.

La segunda vuelta vio que la consola admitía una contraseña de solo espacios, con la que la web no deja entrar, y que ninguna prueba enviaba la activación con la sesión caducada.

**Revisión con CodeRabbit y con un segundo agente.** Ningún fallo crítico ni alto. Se corrigió, entre otras cosas, que la consola enseñaba la contraseña sin terminal, que dos cambios a la vez se pisaban y que se podían quitar los bloqueos y varias protecciones sin que ninguna prueba fallara. Cada prueba nueva se vio fallar quitando lo que protege.

| Qué se rechazó | Qué se hizo | Por qué |
| --- | --- | --- |
| Borrar las cuentas de HoldBy al deshacer la migración | La vuelta atrás se niega | El borrado no avisaba, y el registro de enlaces también se perdía |
| Confiar en que la consola oculte la contraseña con `setHiddenFallback(false)` | Se comprueba que haya terminal | Sin él, quien recoge lo escrito lo enseña |
| Dar un 409 al regenerar dos veces el mismo enlace | Se queda como está | La especificación dice que regenerar sustituye |

**Decidido por el owner el 29 de diciembre,** sobre lo que la revisión dejó abierto:

- Los 12 caracteres de una contraseña se cuentan sin los espacios ni lo invisible de sus extremos; se guarda tal como se escribe.
- Los datos de ejemplo no se cargan en producción, tampoco con `--force`. Tras la segunda revisión, solo se cargan en local y en pruebas.
- Recuperar la cuenta de HoldBy por consola anula los enlaces sin usar que dio.
- Quien administra HoldBy no puede abrir `/proyectos`.
- Se aceptan las decisiones tomadas por el agente al programar la fase 1, y pasan a la especificación.

**Decidido por el agente y aprobado por el agente coordinador,** no por el owner: el registro de enlaces gana el tipo «anulado», solo para los que se anulan al recuperar la cuenta de HoldBy. Apuntarlos como dados o usados habría sido falso. Regenerar un enlace y corregir el correo se apuntan como antes.

**Segunda revisión con un agente.** Encontró que la anulación de enlaces no bastaba: una petición ya autenticada, esperando el bloqueo, daba un enlace después de recuperar la cuenta. Se reprodujo con peticiones simultáneas y se corrigió comparando, con la fila bloqueada, la contraseña con la que se autenticó.

**Tercera revisión con un agente.** Encontró otra forma de saltarse la recuperación: la entrada leía la cuenta dos veces, una para comprobar la contraseña y otra para abrir la sesión, y si la recuperación llegaba en medio, quien entraba con la anterior se quedaba dentro. Se reprodujo con peticiones reales en bucle: 11 sesiones vivas recuperando por consola y 9 con enlaces; después, ninguna. La entrada automática al activar tenía el mismo hueco.

| Qué se rechazó | Qué se hizo | Por qué |
| --- | --- | --- |
| Que el método devuelva la persona que comprobó y la sesión se abra con ella | El método anota la huella comprobada y `SignIn` la compara con la que lee | El contrato del ADR 0013 es devolver el correo, y que el paso común busque a la persona es lo que hace iguales a todos los métodos. Ese paso sigue decidiendo con datos recién leídos, también si la cuenta está activada |
| Dar por bueno lo que no tiene contraseña | Se anota en la sesión la huella de ninguna | Laravel apunta la que encuentre en la primera petición: la sesión de una cuenta sin contraseña habría sobrevivido a su recuperación. Hoy solo pasa con el método de las pruebas |


**CodeRabbit en el pull request.** Diez puntos menores. Se corrigieron nueve: una contraseña con forma de huella se guardaba sin calcular la suya y dejaba la cuenta sin entrada posible; dos `holdby:admin` a la vez cambiaban una contraseña sin confirmar; los datos de ejemplo fallaban con un correo en mayúsculas; el aviso de enlace caducado mandaba al primer administrador a sí mismo; el desplegable daba apariencia desde `pages.css`; dos frases de la documentación prometían de más, y dos grupos de pruebas miraban menos de lo que debían.

| Qué se rechazó | Qué se hizo | Por qué |
| --- | --- | --- |
| Bloquear la fila de la persona en cada entrada, entre leerla y abrir la sesión | Se queda como está | Si la contraseña cambia en ese instante, la sesión lleva la huella anterior y se cierra en la siguiente petición: con bloqueo o sin él, quien entra ve lo mismo |

## Administrar la organización, fase 2

**Encargo:** programar la segunda fase de `administrar-la-organizacion`: áreas, personas, administradores, desactivación y el registro de enlaces. Hecho con Claude Code, con un agente coordinador que llevó las dudas al owner.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Poner un tope de 100 caracteres al nombre de un área, dar un enlace nuevo al corregir un correo y no dejar cambiar una cuenta desactivada | Preguntado antes de decidirlo; el owner aceptó los tres | La especificación no los decía |
| Bloquear la fila de la organización con `for update` | Sustituido por `for no key update` | Apuntar un enlace toma la clave de la organización: una activación de la fase 1 y un administrador se habrían esperado el uno al otro |
| Fiar el cierre de la sesión desactivada a que Laravel compare la contraseña | Se mira además si la cuenta sigue activada | Laravel no compara nada en una cuenta sin contraseña |
| Escribir a mano el grupo de casillas en las vistas | Rechazado: se creó el componente `x-hb.check-group` | La prueba de normas lo detectó |
| Archivar el cambio tal como estaba | Antes se pusieron al día los bloques `MODIFIED` de tres cambios pendientes | La validación estricta fallaba: al archivarse habrían borrado escenarios y frases de ahora |
| Copiar en esos bloques el texto actual y sumarle lo suyo | Tres pasaban de 500 caracteres: sus frases de demo se movieron al RF-44 de su mismo cambio, con permiso del coordinador | No cabían las dos cosas, y CI ejecuta la validación estricta |
| Redirigir con un aviso a quien reactiva una cuenta que otra persona acaba de reactivar (revisión propia) | Corregido: responde 409 | Es lo que pide la norma de back para dos personas a la vez |

**La skill `revisar`** no encontró fallos de funcionamiento ni de seguridad. Un segundo agente confirmó dos de sus tres hallazgos (una frase ambigua del README y el 409) y descartó el tercero: «la organización nunca se queda sin administrador» no era falso, aunque se precisó desde cuándo.

**Comprobado:** 31 variantes del código roto a propósito hacen fallar alguna prueba; cuatro combinaciones de acciones simultáneas con peticiones reales, doce veces cada una, sin errores ni bloqueos mutuos; una base de la 0.3.0 con datos se actualiza sin cambiarlos; y los once cambios archivan en orden sobre una copia.

**CodeRabbit en local** dio un hallazgo y siete dudas que no pudo verificar. Se corrigieron tres, con su prueba vista fallar: las casillas de áreas no se anunciaban como erróneas; una carga de ejemplos cortada a medias dejaba áreas sin gente que la siguiente daba por puestas; y tras un error, un formulario tomaba como «lo que se veía» lo que hubiera ya en la base de datos, y podía pisar un cambio ajeno sin avisar.

| Qué se rechazó | Qué se hizo | Por qué |
| --- | --- | --- |
| Que las áreas vistas y las actuales se comparen en distinto orden o tipo | Se queda como está | Se ordenan las tres listas y PostgreSQL devuelve enteros |
| Que una cuenta desactivada cuente como administradora | Se queda como está | Pierde el permiso y la activación, y una restricción de la base de datos lo impide |
| Asignar áreas a una cuenta recién desactivada | Se queda como está | Se mira con la organización bloqueada y se rechaza |
| Bloqueos fuera de una transacción | Se queda como está | Todos los que bloquean abren antes la suya |
| Que la prueba de actualización cree datos con columnas nuevas | Se queda como está | Los crea con las de la 0.3.0 y la prueba pasa |

La pantalla de organizaciones, de la fase 1, tiene el mismo caso del formulario tras un error. No entra en este cambio.

**Tras la revisión, el owner decidió** que los enlaces anulados al quitar la administración o desactivar también se apuntan y se enseñan. Se había decidido no apuntarlos porque la especificación solo hablaba de la recuperación: era una duda que había que preguntar, no decidir. Se añadió además la prueba del orden y el modo de los bloqueos, que ninguna vigilaba, y en `demo-de-ejemplo` se repuso «ni entre demos», perdido al mover una frase a RF-44.

**CodeRabbit en el pull request** señaló cinco puntos menores, uno trivial y la descripción. Se corrigieron todos los de código. El más serio: al apuntar las anulaciones, quitar la administración a la vez que HoldBy daba un enlace acababa en un 500 por bloqueo mutuo, 23 veces de 60 con peticiones reales; después, ninguna. Las pruebas de bloqueos miraban el orden de una acción, no su cruce con las de la otra fase. La precisión del escenario del 403 se preguntó antes, por tocar la especificación.

## Marca, portada y tablero solo con cuenta, 30 de diciembre de 2026

Solo especificaciones, a partir de una entrega preparada antes de dos decisiones del owner.

| Qué se rechazó | Qué se hizo | Por qué |
| --- | --- | --- |
| Abrir el tablero sin cuenta con un enlace (estaba aprobado) | Se descartan RNF-03 y sus criterios | Decidido por el owner: lo pendiente se ve después de entrar |
| Enseñar en la portada lo que está parado de verdad | La portada solo lleva el ejemplo inventado | Decidido por el owner |
| Exigir CA-177, con varias columnas, en el cambio que solo trae «Esperando» (entrega) | Se queda en el cambio que trae las respuestas | No se podía probar |
| «Que todas las páginas se vean igual en cualquier equipo» (entrega) | Solo las pantallas de trabajo | La portada sigue el modo del equipo (CA-174) |
| Nombrar marcas de tarjetas en el ejemplo de la portada (entrega y CA-171) | El criterio habla de «una de sus dos opciones propuestas», y los textos se inventan al programar | El repositorio es público y los ejemplos no llevan empresas reales. Lo encontró la revisión propia |
| Anunciar que los errores pasan a un rojo más oscuro (IA) | Se quita: cambia la variable, no el color | El valor es el mismo. Lo encontró otro agente al revisar |
| Probar que la portada no enseña bloqueos cuando aún no existen (IA) | El escenario parte de áreas y personas, y `crear-bloqueos` lo amplía | No se podía probar al programar la portada |
| Remitir los textos de la portada a una referencia que no está en el repositorio | Van en `textos.md`, dentro del cambio | Quien programe o revise no los tendría |

## Identidad de marca

**Encargo:** programar el cambio `identidad-de-marca`: logotipo, icono, letra y colores (RF-47). Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Copiar los estilos de la entrega sin mirar | Se compararon antes con los de `main` | La copia los sustituye: lo que solo estuviera en `main` se habría perdido. No faltaba nada |
| Esconder el nombre del logotipo en el móvil con `display: none` (descartado al escribir la prueba) | Se quita de la vista sin quitarlo del árbol de accesibilidad | El lector de pantalla se habría quedado sin «HoldBy» |
| Dar por buenas unas capturas de «antes» | Repetidas | Docker no dejó cambiar el contenedor y se habían hecho con el código nuevo. Se vio en su salida |
| Dar la ficha de una persona por correcta a 360 px | Corregida, con su prueba | Las capturas de `main` ya mostraban que un correo largo la ensanchaba a 400 px |

**Comprobado:** en un navegador, a 360, 759, 760 y 1280 px y con el equipo en oscuro, «HoldBy» se lee una vez, la página no se ensancha y no se pide nada a otro servidor. Las pruebas de PHP leen las hojas de estilo, pero no dibujan la página: las de navegador llegan con `portada`.

**La skill `revisar`** no vio fallos de funcionamiento ni de seguridad. Un segundo agente confirmó sus tres puntos: ninguna prueba miraba a dónde lleva el logotipo del menú, que en el ordenador es el único a la vista (añadida y vista fallar); su destino estaba copiado en las dos barras (ahora es el del componente), y `tokens.css` dice que sustituye al archivo que es él mismo (no se edita aquí: queda para el Sistema de HoldBy).

**Otro revisor independiente** vio que la prueba del nombre en el móvil solo fallaba si aparecían `display` y `visibility` a la vez, así que `display: none` pasaba. Ahora son dos comprobaciones, vistas fallar. También exige los seis trazos del nombre y que la letra usada sea Rubik.

**CodeRabbit en local:** ningún hallazgo confirmado y dos dudas que no pudo verificar.

| Qué preguntaba | Qué se hizo | Por qué |
| --- | --- | --- |
| Si las dos letras se despliegan, porque no las veía entre los cambios | Nada | Están en `public/fonts`: una prueba las comprueba y se vieron dentro de la imagen de producción. Son binarios |
| Si el destino del logotipo es una dirección y no el nombre de una ruta | Nada | Es una dirección: la prueba del logotipo la compara con la de cada ruta |

## Portada

**Encargo:** programar el cambio `portada` (RF-48) y que en desarrollo no se queden los estilos viejos. Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Fijar la última versión de Playwright, la 1.66.1 (IA) | La 1.63.0 | Las pruebas de navegador no llegaban a arrancar: el complemento de Pest no usaba su servidor |
| Pasar `:theme="null"` para que la portada siguiera el modo del equipo (IA) | `theme=""` | Blade cambia un `null` por el valor por defecto y la página se quedaba en claro. Lo vio la prueba de CA-174 |
| Copiar de la referencia el desplazamiento hasta la tarjeta | Primero se deja a la vista lo que tiene el foco | A 360×740, con la objeción, el resultado y el botón quedaban debajo de la pantalla. No lo veía ninguna prueba; ahora CA-173 lo mide |
| Un punto blanco o una marca con un color escrito a mano para la opción elegida en oscuro (IA) | Un punto con `--on-primary` sobre `--primary` | La marca de `holdby.css` es blanca y no se ve sobre el azul claro. Así no hay colores a mano en ningún modo |
| Quitar los degradados de la tecla porque la norma de colores rechazaba `fill="url(#…)"` (IA) | La norma admite esa referencia | No es un color: los del degradado son variables |
| Dar por probado que la tarjeta no enseña «Vence hoy» con `assertDontSeeIn` (IA) | Se compara el texto visible de la tarjeta | Esa comprobación también cuenta lo oculto y fallaba con la página bien |
| Dar la suite por buena con `exec` en el contenedor en marcha (IA) | Se ejecutó además como lo hace la integración continua, y `phpunit.xml` sube la memoria a 512 MB | Con cobertura se agotaban los 128 MB: sin las pruebas de navegador ya iba por 123 |

**La skill `revisar`** no vio fallos en la portada. Un segundo agente confirmó, con matices, cuatro puntos, ya corregidos: `npm ci` en cada arranque podía dejar la app sin arrancar sin red; la norma contra repetir HTML no cubría las piezas nuevas; las pruebas de navegador esperaban un tiempo fijo, contra la norma de pruebas; y la columna del tablero llevaba un atributo que solo servía a la portada. Queda sin probar el anuncio del resultado con un lector de pantalla real.

Una revisión aparte encontró que la prueba de CA-171 pasaba con la región del resultado escondida por CSS, y que la de CA-174 no veía un contraste bajo en ella: axe se salta los textos cuyo fondo no sabe calcular. Las dos fallan ahora al romper el código a propósito.

Otra revisión vio que CA-169 pasaba sin tablero a la vista, que CA-173 pasaba con el ejemplo recortado por un lado y que CA-174 solo medía a mano el contraste del resultado. Ahora cuentan las tarjetas, miran que nada se salga y miden todos los textos.

## Proyectos y roles, fase 1

**Encargo:** que existan los proyectos y que cada rol tenga sus permisos (RF-02), sin pantallas. Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Usar las tablas de la librería tal como las publica | Se les añade la organización de cada rol asignado y varias restricciones | Sin ella, la base de datos no puede impedir que un proyecto tenga a alguien de otra organización, y la librería deja dar permisos sueltos |
| Crear los roles en la migración a partir de los `enum` del código (descartado al escribirla) | La migración lleva la lista escrita y una prueba la compara | Una migración publicada no puede cambiar cuando cambie el código |
| Dejar que la librería responda a `can()` | Apagado | Contestaría con el proyecto que hubiera quedado indicado |
| Probar dos cambios a la vez mirando las consultas, como hasta ahora | Dos conexiones de verdad, en `tests/Concurrency` | Lo pedía el encargo. Sin una transacción por prueba, y sin vaciar tablas: el registro de enlaces lo impide |
| Dar por buena la prueba de que la persona queda bloqueada | Corregida | Desactivaba a medias la segunda conexión y PostgreSQL rechazaba la restricción antes de esperar la fila: no probaba el bloqueo |
| La prueba de la cola, en verde sola | Corregida | Con la suite entera el proceso superaba su memoria y paraba tras el primer trabajo |

**Comprobado entonces:** 28 roturas del código, una a una, hacían fallar alguna prueba.


**La skill `revisar`** encontró dos cosas, confirmadas por un segundo agente. La prueba del único sitio dejaba pasar lecturas como `getRoleNames()` o `->roles`: ampliada, con esos incumplimientos vistos pasar antes y fallar después. Y el ADR 0010 decía que no se puede borrar un rol que alguien tiene, cuando la librería quita antes las asignaciones: corregido, sin añadir una protección, porque hoy nada borra roles ni personas.

**Una revisión con otro agente** no vio fallos en el código, pero sí que la prueba del único sitio seguía en verde con ocho incumplimientos, como `with('roles')`, `assignRole()` o `can('add_members')`. Se usó su arreglo, corregido: marcaba también la llamada buena, `allows($persona, $proyecto, ProjectPermission::…)`, que la fase 3 habría escrito. De paso, la base de datos ya no admite dos roles iniciales con el mismo nombre, porque dos proyectos nulos no chocaban en el índice; los borrados en cascada y el tipo de modelo tienen prueba, y la de la cola falla si el trabajo no pasa por ella. Los comandos `permission:*` se quedan y se anotan en el ADR 0010.

**Comprobado:** 36 roturas del código, todas detectadas.

**Antes de publicar,** el owner pidió además datos para desarrollar con proyectos, y un máximo de 255 caracteres para el nombre.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Escribir los datos privados en el seeder | Un archivo fuera del repositorio, con el mismo formato que los ejemplos, que pasan a otro archivo | El repositorio es público y esos datos llevan nombres de personas reales |
| Reconocer una organización ya cargada por el correo de cualquiera de sus personas, como hasta ahora | Se sigue haciendo, pero sin reutilizar la de otra del mismo archivo | Un correo de los ejemplos en el archivo privado metía a sus personas en la organización de ejemplo. Lo vio su prueba |
| Validar el archivo con los mensajes de Laravel | Mensajes propios, con las claves que admite cada objeto | No hay traducciones, y el de las claves no permitidas no las decía |

**La skill `revisar`,** sobre lo añadido, encontró dos fallos de la carga, reproducidos con su prueba. Una organización del archivo privado que se llamara como una de ejemplo se mezclaba con ella. Y un texto vacío donde va una lista acababa en un `TypeError`, porque Laravel no mira las demás reglas de un texto vacío. Se descartó renombrar las pruebas de la carga: siguen la costumbre de las de los datos de ejemplo. No tiene requisito propio: la recoge el plan de `demo-publica`, de donde se adelanta.


**CodeRabbit,** en el pull request, encontró un suplente `"0"` que se cargaba como si no hubiera, las pruebas leyendo la configuración en caché, una lectura de `permissions` que la prueba del sitio único no veía y pruebas sin la hora fijada. Los cuatro se corrigieron.

## Correcciones de la revisión de conjunto

**Encargo:** corregir lo que encontró una revisión de todo lo publicado: huecos en las pruebas, el control de claves, las páginas de error y documentos atrasados. Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Tres `not->toContain` con varias palabras, escritos por la IA en la portada | Una comprobación por palabra, y una prueba que prohíbe la forma | En Pest esa forma solo falla si están todas. Al añadir la prueba apareció una cuarta, en la activación |
| Permitir en el control de claves cualquier mensaje tras `:?` | Solo la variable, con `:?` vacío como mucho | El mensaje también puede llevar la clave. Se cerró además el mismo hueco en las claves dentro de una dirección |
| Comprobar las reglas de gitleaks con las expresiones regulares de PHP | Un guion que pasa el gitleaks de verdad, también en la integración continua | Otro motor podría decir que sí donde gitleaks dice que no |
| Llevar el logotipo a las páginas de error tal como estaba | El componente ya no mira quién ha entrado si se le da la dirección | Lo miraba siempre, así que la página de «ha caído la base de datos» habría preguntado a la base de datos |
| Una prueba para `regenerateToken()` al salir | Descartada | `invalidate()` ya vacía el testigo y Laravel crea otro: quitarlo no cambia nada que se pueda ver |
| Corregir el comentario de `tokens.css` | Sin tocar | El archivo viene del sistema de diseño y no se edita aquí: hay que corregirlo allí |

**La skill `revisar`** encontró huecos en lo recién escrito, reproducidos uno a uno. La prueba de aislamiento no abría las páginas con identificadores ajenos ni veía una tilde en JSON; la de la página de fallo pasaba aunque consultara un modelo; la de los formularios aceptaba un `@csrf` comentado; faltaba la cookie solo por https; y el control de claves dejaba pasar una pegada a la variable tras unas comillas. Todos se corrigieron viendo fallar antes cada caso.

**Comprobado:** 42 roturas del código y de las pruebas, todas detectadas menos la de `regenerateToken()`, que no cambia nada, y 41 líneas en el control de claves.

**CodeRabbit,** en el pull request, encontró que el logotipo de la página de mantenimiento seguía llevando a la portada, que las pruebas de las páginas de error no miraban el texto del aviso, que la de aislamiento se saltaba lo ajeno enseñado con un 403, que las de los formularios y las listas negadas se confundían con algunos textos y que una clave entre comillas como valor por defecto se colaba si la variable tenía un nombre corto. Todo era cierto y se corrigió. En la segunda vuelta vio tres casos más: una clave que empieza por un símbolo, un formulario entero dentro de `@verbatim` y que el guion del control daba por bueno un caso cortado a medias. En la tercera, ocho más, todos menores: una clave entre comillas tras una variable en una dirección; en la prueba de aislamiento, las direcciones con una parte opcional, el contenido de las páginas de HoldBy y la hora sin fijar, que tampoco lo estaba en las de error; y en la de los formularios, un botón de fuera, un `@csrf` dentro de un área de texto y un `data-method`.

**Una revisión con otro agente** no vio fallos en el código, pero sí seis roturas que ninguna prueba detectaba: proyectos reales en la portada, suplentes o cuentas desactivadas de otra organización, una página abierta a todos entre las excluidas del recorrido, y las páginas 403 y 419 sin logotipo. Se usaron sus pruebas, tras ver que cada una falla con su rotura.

## Proyectos y roles, fase 2

**Encargo:** que el administrador cree sus proyectos y cambie su nombre y su equipo (RF-01, CA-144). Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Que quien deja de suplir saliera del proyecto, porque la especificación no lo decía | Se preguntó, y queda como miembro. Se añadió su escenario | El owner lo decidió: nadie pierde el acceso sin querer, igual que quien deja de liderar |
| Llamar `roles()` a lo que dice quién tiene cada rol en un equipo | `assignments()` | La prueba del único sitio lo marcaba. Se cambió el nombre y no la norma |
| Responder a un formulario antiguo con la página genérica «Ha cambiado mientras tanto», como en las áreas | El mismo formulario, con los cambios puestos sobre lo que hay ahora | La especificación pide conservar lo que se había cambiado y ver a quien ha entrado |
| Dejar solo en el controlador la comprobación de que el proyecto es de la organización | Una prueba más, directa al caso de uso | Al quitar ese filtro del caso de uso, ninguna prueba fallaba: el controlador lo tapaba |
| Al juntar los cambios de dos administradores, un formulario con la misma persona de líder y de suplente | Uno que siempre se puede guardar, con su prueba | Lo encontró la revisión: pedía revisar y guardar algo que después se rechazaba |
| Confiar en que la lista de miembros llega entera | Un tope de 980 miembros, el mismo al crear y al cambiar | Lo encontró la revisión: con 600 miembros, PHP recortaba la lista sin avisar y guardar sin tocar nada sacaba a 206. El primer arreglo solo rechazaba el formulario, y dejaba crear proyectos que después no se podían ni renombrar |
| Probar el aislamiento solo pidiendo por su identificador el proyecto ajeno | Una prueba más: con datos en dos organizaciones, ninguna pantalla enseña nada de la otra | Una lista sin filtro enseña lo ajeno sin que nadie lo pida |
| Dar por buenas las pruebas de dos acciones a la vez, que repiten la segunda entera | Dos pruebas más, que miran si la fila está tomada justo al leer o al escribir | Otra revisión tomó las filas fuera de la transacción y todo seguía en verde, aunque por HTTP quedaban líderes desactivados |

**Comprobado:** 70 roturas del código, una a una. Las que al principio no se detectaban tienen ahora su prueba.

**Una segunda revisión** encontró que el tope de 980 miembros se había programado sin escribirlo en la especificación, y cuatro roturas más sin detectar. Dos eran del mismo hueco de antes: las pruebas miraban si la fila estaba tomada al escribir, pero no al leer.

**CodeRabbit,** en el pull request, encontró que el registro de cambios daba a entender que «Mis proyectos» ya enseña los proyectos, que una variable heredada cambiaba la caché de las pruebas y que dos pruebas no miraban si existe el texto al que apunta `aria-describedby`.

**Queda para la fase 3:** «Mis proyectos» dice «Todavía no estás en ningún proyecto» también a quien ya está en uno. Lo señaló la revisión y se aplaza a propósito: esa fase la llena.

## Proyectos y roles, fase 3

**Encargo:** que cada persona vea sus proyectos y el equipo de cada uno, y que el líder y su suplente añadan miembros (RF-34, RF-01, RNF-02). Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Comprobar el máximo de 980 miembros también en la acción de añadir | El máximo está en `Team`, y lo usan las dos pantallas y los datos de ejemplo | Con dos comprobaciones, la siguiente forma de añadir a alguien se la habría saltado |
| Enseñar el equipo con la misma vista que ve quien administra | La misma vista, sin decir quién está «Sin activar» | La especificación no deja que lo vea quien añade, y un miembro tampoco lo necesita |
| Explicar por qué no se puede añadir a una persona | «No se puede añadir a esa persona», sin el motivo | Decir que está sin activar es enseñar justo lo que se oculta |
| Un menú de cuatro entradas también en el móvil | Dos: «Mis proyectos» y «Configuración» | Con cuatro no cabían los nombres |
| Dar por buena la prueba de que un miembro no añade a nadie | Una petición más, sin datos | Con el permiso equivocado en el controlador todo seguía en verde: lo tapaba el caso de uso |
| Dar por bueno que el foco vuelva al campo con el error | Una prueba que mira además si se ve | En el recorrido, la barra del móvil tapaba el campo y su mensaje |

**La skill `revisar`** no encontró nada que bloquee, pero sí tres roturas que ninguna prueba detectaba: abrir la página con otro permiso, señalar un campo que ya no está con el proyecto lleno y ofrecer a las personas sin orden. Vio además que quien administra HoldBy acababa en «Sin permiso» si había pedido un proyecto antes de entrar, y que «Configuración» decía que solo ella cambia los miembros. Todo se corrigió. Los hallazgos se confirmaron con pruebas que fallaban, sin un segundo agente.

**Una revisión con otro agente** no vio nada que bloquee. La especificación no decía a dónde llega quien administra HoldBy si había pedido un proyecto, el submenú de «Configuración» no tenía nombre para un lector de pantalla, y dos casos de uso no anunciaban que un equipo puede pasar del máximo. Los tres se corrigieron, y se repartieron mejor los commits. Propuso además que ninguna página prohibida que se pida antes de entrar acabe en «Sin permiso»: se aplaza, porque ya pasaba con «Áreas».

**El owner decidió** que, al añadir, dos personas que se leen igual enseñen su correo, que la especificación prohibía. Se compara solo entre quienes se ofrecen: contar también a las demás delataría a quien está sin activar.

**CodeRabbit,** en el pull request, encontró que quien añade a alguien a quien otra persona acaba de añadir era redirigido con un aviso, en lugar de recibir el 409 que pide la norma de back. También, que una tilde separada de su letra por algo invisible escapaba a la comparación, lo mismo que vio a la vez una revisión con otro agente. Los dos se corrigieron. Esa revisión vio además que en el móvil no se leía entera a la persona elegida, y después, que el menú no señalaba dónde se estaba en la página del 409 y que la especificación no lo recogía.

**Comprobado:** 68 roturas del código, una a una, todas detectadas. Las cuatro que se escapaban al principio tienen ahora su prueba.

## Crear bloqueos, fase 1

**Encargo:** crear features y bloqueos, que quedan por aprobar con su historial (RF-03, RF-05, RF-18). Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Un máximo de 100 caracteres para el nombre de una feature, que la especificación no decía | 512 | Se preguntó y lo decidió el owner. También aprobó el enlace de 2048, la fecha objetivo pasada y el 409 al corregir a la vez |
| Dejar abiertas todas las direcciones que publica Livewire | Solo dos | Las pruebas de páginas públicas lo marcaron: ocho direcciones respondían sin cuenta |
| Desactivar «Siguiente» con `wire:loading` mientras se envía | Quitado: Livewire ya desactiva los botones del formulario | Los dos a la vez lo dejaban desactivado para siempre tras un fallo de red. Lo encontró la prueba en el navegador |
| Avisar de «sesión cerrada» ante cualquier redirección | Solo si lleva a la entrada | Al enviarlo bien también se redirige, y el aviso impedía llegar al bloqueo |
| Crear la función del historial con `CREATE FUNCTION` | `CREATE OR REPLACE` | `migrate:fresh` borra las tablas pero no las funciones, y la segunda vez fallaba |
| Quitar solo los espacios de los extremos de un texto | Quitar también lo que no se ve | Lo encontró la revisión: una feature pegada con un carácter invisible daba siempre un 409 falso al corregirla, porque Laravel sí lo quitaba al volver |
| Confiar en que PHP y PostgreSQL pasan a minúsculas igual | El rechazo de la base de datos se explica junto a las opciones | Lo encontró la revisión: «İ» e «i» daban un error 500 |
| Leer sin más la fecha en el resumen | Si no se entiende, se rechaza al enviar | Lo encontró la revisión: cambiada a mano, daba un error 500 |
| Dar otra clave a cada opción al añadir o quitar una | La misma, por su posición | Se creaba de nuevo el campo y se podía perder lo recién escrito |

**Límite reconocido:** casi todo el código se escribió antes que sus pruebas, así que no se vieron fallar primero, como pide la norma. Sí las de lo que encontró la revisión. Se comprobaron después, rompiendo el código.

**Comprobado:** 76 roturas del código. Al principio nueve no se detectaban. Cuatro eran huecos de las pruebas y ya tienen la suya: cuenta desactivada o contraseña cambiada durante el envío, historial de otro bloqueo y feature leída sin tomar su fila. En otras cuatro, una segunda barrera da el mismo resultado: tres filtros de organización y la comprobación del permiso al empezar cada petición. La última era un estilo que sobraba.

**Una segunda revisión,** de otro agente, no encontró nada que bloqueara, y sí seis fallos menores que las pruebas no veían. Se corrigieron con su prueba primero:

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Leer el área y la feature sin tomar su fila | Tomarlas con `for key share` | Si desaparecían a la vez, un error 500 en lugar de un 404 |
| Comparar los nombres de las features solo sin mayúsculas | Guardar también cómo se lee el nombre, y comparar eso | Se admitían dos «Pago con tarjeta», una con dos espacios. No se cambia lo escrito: quitar lo que no se ve rompería algunos emojis |
| El índice único sobre esa columna, sin más | Sobre una expresión | PostgreSQL la trataba como una clave, y renombrar una feature esperaba a quien creaba un bloqueo en ella. Lo vio una prueba que ya existía |
| Dejar «Sí» con la tilde aparte como un texto distinto | Unir cada letra a su tilde al guardar, salvo en los enlaces | En un enlace podría llevar a otro sitio |
| Llevar siempre el foco al campo que toca | Solo si la persona no ha entrado ya en otro | Era la causa de dos pruebas inestables. Se grabó lo que pasaba en la página: el foco cambiaba entre que se entraba en un campo y se escribía, y el texto caía en el de al lado. No era solo de las pruebas |
| Un formulario que se puede usar antes de que cargue su JavaScript | Nace desactivado y dice que se está cargando | El recorrido fallaba a veces. No era la carga del equipo: con una red lenta, «Siguiente» lo enviaba el navegador por su cuenta y se perdía lo escrito |
| Una forma propia de comparar a dos personas al añadirlas, hecha a la vez en otra rama | Una sola, `Text::readAs`, con los casos de las dos | Ninguna veía igual una letra con algo invisible antes de su tilde, y cada una trataba a su manera los caracteres de relleno: los que no se pintan cuentan como invisibles, y los tres que dejan un hueco, como un espacio |
| Subir la página hasta el aviso de un fallo y dar por hecho que se lee | Se deja sitio para la cabecera, el foco va al aviso y una prueba mira si se ve | La cabecera fija lo tapaba. La prueba miraba que el texto existiera, y la captura era de la página entera |
| Mirar si la persona ha cambiado de campo al llegar la respuesta | Mirar dónde estaba al pedirlo | Con la red lenta ya estaba escribiendo en otro campo, y el foco saltaba igual. Las pruebas no lo veían porque la respuesta llegaba enseguida: ahora tarda de verdad |
| Dar por bueno el arreglo del foco para no perder texto al añadir una opción | Se copia lo enviado antes de esperar la respuesta | Al escribir en la prueba letra a letra, el campo volvía a su texto anterior. Livewire comparaba con la misma lista en la que se seguía escribiendo |
| Dejar cambiar las opciones mientras se quita una | Las demás no se tocan hasta que llega la respuesta | Cambian de sitio con lo que tenían al pedirlo, y lo escrito entretanto se perdía |
| Probar que el formulario no se usa sin JavaScript quitando el JavaScript | La prueba retrasa el archivo de verdad e intenta escribir | Sin él no se probaba que se activara después |
| Una prueba de concurrencia sin área sugerida | Con área, y otra persona cambiándola a la vez | Bloquear el área entera no la hacía fallar |
| Una tarea del plan marcada sin salvedad: «y verlas fallar» | Se añade la salvedad | No se vieron fallar primero |

**CodeRabbit,** en el pull request, encontró ocho fallos menores. Siete se corrigieron, cada uno con su prueba o su rotura:

| Qué había | Qué se hizo | Por qué |
| --- | --- | --- |
| Avisar solo si la petición no sale | También si la red se corta a mitad de la respuesta | Livewire no avisaba y dejaba el formulario desactivado: había que recargar y se perdía lo escrito |
| Comprobar la fecha sugerida al repetir un envío ya guardado | Llevar al bloqueo que ya existe | Si la respuesta se perdía y se repetía pasada la medianoche, decía que la fecha no valía |
| Buscar el envío repetido antes de comprobar que su área existe (CodeRabbit) | Rechazado por el owner | Las áreas no se borran: la app no lo permite, y la base de datos impide borrar la que sugiere un bloqueo |
| Dar un 409 a quien corrige una feature y envía justo lo que otra persona ya ha guardado | Se da por guardado, y lo dice la especificación | Lo decidió el owner: no hay nada que pisar |
| U+1D159, una nota sin cabeza, contaba como algo que se ve | Se quita al comparar y no vale como texto | Laravel ya la trataba como invisible. Admitía dos features que se leen igual |
| Una prueba que cambiaba todas las opciones a la vez | Cambia una sola | La rechazaba otra regla de la base de datos, y sin el límite de cinco seguía en verde |
| Buscar los cambios que se saltan la guarda en una línea | También con los argumentos partidos | Una consulta escrita en varias líneas se escapaba |
| Dejar pasar un cambio si en la misma instrucción se busca el modelo | Solo si se busca en la misma consulta | En una lista, la búsqueda de otra línea tapaba el cambio. Además, una expresión que se agota ya no da un archivo por bueno: hace fallar la norma |
| Probar la página del 409 solo con una feature | También con un bloqueo | Son dos consultas distintas |

**Una revisión con otro agente** probó el formulario con la red lenta. Vio que el foco aún podía saltar, que lo tecleado aún podía caer en otra opción y que el registro de cambios no anunciaba la versión:

| Qué había | Qué se hizo | Por qué |
| --- | --- | --- |
| Apuntar dónde estaba la persona al enviar la petición | Al pedirla | La segunda espera a la primera, y al salir la persona ya estaba en otro campo |
| El arreglo que propuso esa revisión, tal cual | Se mira también dónde está la persona al llegar la respuesta | Se quitaba el foco a quien volvía enseguida al mismo botón. Una prueba que ya existía falló 4 veces de 12; ahora, ninguna de 20 |
| Llevar el foco a «Añadir otra opción» al quitar una | Al grupo de opciones, que se lee y no se puede pulsar | Quien sigue tecleando pulsaría el botón con el espacio |
| Mover solo el foco | Quitar también el cursor del campo | Una tilde seguía cayendo en él y le devolvía el foco. Se vio al repetir el guion de la revisión |
| Olvidar dónde estaba la persona tras mover el foco una vez | No se olvida hasta la respuesta siguiente | Con tres peticiones seguidas, dos salen juntas y su respuesta pide moverlo dos veces: la segunda se lo quitaba a quien escribía |
| Dejar el foco en el grupo de opciones sin más | Allí el espacio no hace nada | Bajaba la página, y el grupo quedaba fuera de la pantalla |

## Crear bloqueos, fase 2

**Encargo:** corregir un bloqueo por aprobar o devuelto, con lo que ha cambiado en su historial (RF-08). Hecho con Claude Code, con un agente coordinador. Esta vez, las pruebas primero.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Comparar las opciones con `==` | Comparar lo que dicen, con `===` | PHP compara los textos numéricos como números: cambiar «10» por «10.0» no habría constado. Se escribió la prueba y se vio fallar |
| Una prueba de CA-79 que parecía preparar el cambio de la otra persona, pero no lo ejecutaba | Corregida, y ahora mira el mensaje entero | Se vio porque respondía 200 y no 409. Escrita después del código, se habría podido dar por buena quitando lo que fallaba |
| Llamar `permission()` a la regla del dominio que dice qué permiso hace falta | `requires()` | La norma que vigila la librería de permisos la confundía con ella. Se cambió el nombre y no la norma |
| Dar por probado que el permiso se mira en cada paso | Una prueba más | Lo encontró una rotura: solo se probaba al enviar |
| Dar por guardada una corrección si el bloqueo ya decía lo mismo | Solo si lo último lo hizo la misma persona | Lo encontró la revisión: a la segunda de dos personas que cambian lo mismo se le decía que su corrección se había guardado, y en el historial no estaba |
| Un 409 que nombraba siempre a quien se adelantó | Si es la misma persona, se le dice que ya había guardado otra | Lo encontró la revisión: tras un corte de red, Ana leía «Ana lo ha corregido mientras lo hacías tú» |
| Enseñar «Antes» y «Después» sin más | Si no se aprecia la diferencia, se dice | Con un espacio de más, los dos textos parecían iguales. Una mayúscula se aprecia, así que no se avisa |
| Un historial sin la versión del bloqueo | Cada evento guarda a cuál llega | El historial no se puede cambiar: después de publicar ya no se podría completar |
| Comprobar en la base de datos que la lista de cambios no esté vacía | Que cada cambio tenga sentido, mirando el tipo de cada cosa | Admitía `[1, "x"]`. La primera versión dejaba pasar una lista dentro de otra, porque PostgreSQL mira también dentro al filtrar: lo vio la prueba |
| Dar por invisible todo lo que no se ve suelto | Los emojis se comparan enteros | Lo encontró la revisión: al cambiar la bandera de Inglaterra por la de Escocia, el historial decía que no se apreciaba |
| Comprobar solo la forma de una fecha en el historial | También que exista | Lo encontró la revisión: con «2027-99-99» en la base, la página del bloqueo no se abría |
| Escribir en el ADR que ya hay una sola forma de comparar textos | Decir cuáles faltan y qué no detecta la prueba | Lo encontró la revisión: las áreas y los proyectos aún se comparan solo sin mayúsculas |
| Cargar todo el historial para mirar el último evento | Leer solo ese | Crece con cada corrección |
| Mirar la fecha sugerida al repetir una corrección ya guardada | No se mira si el bloqueo ya no está como se leyó, porque entonces no se guarda nada | Pasada la medianoche decía que la fecha no valía, aunque ya estaba guardada. El primer arreglo la miraba con el día en que se guardó, y pedía un caso de uso más |

**Pruebas antes que código.** Primero se escribieron las del dominio, las del guardado y las de la pantalla, cada grupo con un esqueleto sin comportamiento, para que fallaran por lo que comprueban y no porque faltara una clase. Cinco casos pasaban ya con el esqueleto, porque comprueban que algo no ocurre: esos se comprobaron rompiendo el código.

**Comprobado:** 54 roturas del código. Al principio tres no se detectaban. Una era un hueco y ya tiene su prueba. En las otras dos, el filtro de organización del proyecto da el mismo resultado que el del bloqueo.

**CodeRabbit,** en el pull request, encontró tres fallos menores en el código. Los tres se corrigieron, y sus pruebas se vieron fallar antes:

| Qué había | Qué se hizo | Por qué |
| --- | --- | --- |
| Leer el nombre de la feature elegida y, después, el de la anterior | Los dos en la misma consulta, y también los de las áreas | Si alguien los intercambiaba entre medias, parecían la misma y el cambio no constaba |
| Quitar todo lo que no se ve antes de decir si un cambio se aprecia | Lo que hace leer de derecha a izquierda sí cuenta, y con letras árabes o hebreas, cualquier marca de dirección | Cambia las letras de sitio, y el historial decía que no se apreciaba. Se comparó con lo que pinta Chromium en 60 casos: en ninguno dice algo falso, y en 12 que se ven iguales no lo explica. Fuera de esos casos no está comprobado |
| Dar por no apreciado un U+200C o un U+200D en cualquier texto | Cuentan si hay letras que puedan unirse, como las árabes o las hindis | Cambian la forma de las letras. Lo encontró CodeRabbit: de 302 casos en 31 idiomas, 70 se veían distintos en Chromium y el historial decía que no. Ahora ninguno, y en 152 que se ven iguales no lo explica |
| Mirar la fecha antes que si se ha cambiado algo | Sin cambios, se dice eso | Si la fecha pasaba con el formulario abierto, pedía otra para un envío que no cambiaba nada |

## Preparar el primer despliegue, fases 1 y 2

**Encargo:** que HoldBy pueda ponerse en internet con cualquier proveedor: proxies, protecciones del navegador, registro de fallos y el enlace de activación sin su secreto en la dirección. El alojamiento, el correo y el dominio siguen sin decidir. Hecho con Claude Code, con un agente coordinador.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Confiar en cualquier proxy con `*`, como en muchas guías | Una lista que se configura, vacía por defecto | Una instalación sin proxy se creería una dirección inventada, y el límite de intentos no serviría |
| Escribir los fallos con el registro de Laravel | Uno propio | El de Laravel escribe la consulta con sus valores, y entre ellos hay correos |
| Mantener que los errores de la contraseña volvieran a la página del enlace, como antes | Salen en la misma respuesta | Volver obligaba a guardar el secreto en la sesión. A cambio, recargar esa página vuelve a enviarla |
| Enviar la contraseña a la misma dirección `/activar` | Direcciones distintas | Al abrir otro enlace en esa pestaña solo cambiaba lo que va tras la almohadilla, y la página no se enteraba |
| Abrir el enlace en las pruebas solo con su ruta | La dirección completa | El complemento de navegador de Pest quita lo que va tras la almohadilla: la prueba habría abierto la página sin enlace |

**La skill `revisar`** encontró siete cosas y un segundo agente no pudo desmentir ninguna. Con dirección HTTPS y un proxy que no lo dice, la página pedía sus estilos y enviaba la entrada por HTTP, y la propia protección nueva lo bloqueaba: nadie habría podido entrar. El registro no decía por qué no había conexión con la base de datos, partía en varias líneas un mensaje con saltos y no apuntaba el trabajo de la cola que tarda demasiado. Una prueba del registro seguía en verde sin el orden que protege. Volver a pedir la dirección en mitad de la activación mandaba a la portada, sin salida. Las seis se corrigieron, viendo fallar antes su prueba. La séptima es del owner: `SECURITY.md` pide avisar por un botón de GitHub que entonces no estaba activado; lo está desde el 1 de enero de 2027. En la segunda vuelta vio que el arreglo del HTTPS se quedaba corto: al entrar tras pedir una página, la vuelta a ella seguía en HTTP y el navegador la bloqueaba. Se arregló en la petición en lugar de en cada dirección, y se comprobó en un navegador con un proxy de verdad.

**También se corrigió** un error de la propia rama: las protecciones nuevas cambiaban la norma más estricta que ya tenía la activación. Lo vio una prueba que ya existía.

**Comprobado:** 91 roturas del código. A la primera quedaron diez sin detectar: siete se cubrieron, dos demostraron que un trozo recién escrito sobraba y se quitó, y la última, admitir secretos de 63 cifras, no cambia nada que se pueda ver.

**Una revisión con otro agente** no dio la rama por lista. Reprodujo que la salida de un comando que falla, como las migraciones, enseñaba los valores de la consulta, que un valor enviado se escapaba del registro si cambiaba de forma y que un enlace antiguo no decía qué hacer. Los tres se corrigieron viendo fallar antes su prueba. También mostró que la especificación prometía de más: el secreto sí queda en el historial general del navegador, y una página no puede borrarlo. Se cambió el escenario y se anotó el límite.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Quitar el aviso de trabajo terminado, porque parecía sobrar | Se queda, con su prueba | Sin él, si una página lanza un trabajo en el momento y luego falla, el registro culpa al trabajo |
| Prometer que el registro oculta todo lo enviado | Se ocultan las formas más comunes y el README dice el límite | Un valor recortado o transformado de otra manera no se puede reconocer |
| Corregir aquí el doble clic en Firefox, que acaba en «El enlace ya no vale» | Sin tocar, avisado | Pasaba igual antes de la rama: 3 de 3 en las dos versiones |

**La skill `revisar`,** sobre estos arreglos, vio cuatro cosas más, comprobadas antes de corregirlas. Con una `APP_URL` incompleta la app arrancaba, no abría ninguna página y `/health` decía que todo iba bien: ahora no arranca. La página del nombre ajeno salía también con peticiones mal escritas desde la dirección buena, y mentía. El límite por red de IPv6 contradecía el requisito que ya estaba publicado. Y el ADR 0006 no contaba dos de las decisiones.

**Comprobado:** 54 roturas más. Dos descubrieron huecos en las pruebas del registro, ya cubiertos, y otras dos no cambian nada que se pueda ver.

**Una segunda vuelta de ese agente** encontró que los arreglos traían un fallo que bloqueaba: con algunas `APP_URL` mal escritas, la app se paraba y remitía a un registro vacío. La prueba solo arrancaba con un valor que sí funcionaba; ahora arranca con once. También vio que la página del nombre ajeno salía sin estilos, que la de los enlaces antiguos había perdido sus tres cabeceras y que `0.0.0.0/0` valía como proxy.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Un parche que comprobaba antes solo `APP_URL` | Se comprueban también las variables que faltan y los proxies, en un único sitio | Con un espacio como `APP_URL`, el parche dejaba un mensaje de Laravel que no se entendía |
| Esperar otro texto en la prueba que fallaba a veces | Ir atrás después de responder al controlador del navegador | Esperando seguía fallando, 3 de 60: el controlador repetía la orden y retrocedía dos páginas. Ahora, 200 de 200 |
| Evitar el doble envío al pulsar Intro dos veces, por si era un retroceso de la rama | Sin tocar, medido | No lo es. Con 60 ms o más entre pulsaciones falla siempre, 80 de 80 antes y después. Con 10 ms, 152 y 171 errores de 320, una diferencia que puede ser azar |

**La skill `revisar`** vio que aún se escapaba una IP incompleta, como `https://192.168.1`, y que el aviso del nombre ajeno se perdía con `LOG_LEVEL=error`. Se corrigieron los dos.

**Comprobado:** 22 roturas más, todas detectadas.

**La tercera vuelta** dio la rama por apta, con cuatro fallos menores ya corregidos. El más útil: si no se podía escribir en el disco, la página del nombre ajeno daba un 500 y el límite del aviso dejaba de funcionar. Otras 6 roturas, todas detectadas.

**Al unir la rama con los bloqueos** chocaron siete archivos, casi todos por añadir en el mismo sitio. Las protecciones rompieron una cosa: el formulario de bloqueos se abría, pero ningún botón respondía, y 27 pruebas de navegador lo vieron. Se arregló con el modo compatible de Livewire, sin aflojar la política. Las demás pantallas nuevas funcionaron sin tocarlas.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Dejar las pruebas de proyectos y bloqueos como estaban, ya en verde | Se abren con la política puesta | Pest se la salta si no se le dice, y no avisaría de lo que el navegador bloquea |
| Dar por bueno que el registro oculta lo enviado | Mira también dentro del estado de Livewire | Lo escrito en un paso anterior viaja en JSON, y salía entero |
| Apuntar solo la ruta a la que llega un formulario de Livewire | También la página en la que está | Todos llegan a la misma, y el registro no decía cuál había fallado |

**La skill `revisar`,** sobre la unión y los cinco últimos commits, encontró seis cosas ciertas. La más seria la traía el arreglo del registro: al mirar dentro de un envío de casi 1 MB se agotaba la memoria, y el fallo no quedaba apuntado. Ahora, por encima de 256 KB, sale sin su mensaje. Las otras: los nombres internos de Livewire salían tapados, un archivo de configuración roto se apuntaba sin la hora, el README y dos ADR tenían una frase falsa cada uno y sobraba un argumento en una prueba. Se deja así que un valor corriente, como `options`, se tape también en el nombre de una tabla: distinguirlo complicaría lo que protege los datos.

**Comprobado:** 13 roturas distintas. Tres no se detectaron a la primera: dos ya tienen su prueba, y la otra enseñó que un trozo sobraba y se quitó.

**La revisión de CodeRabbit en el pull request** encontró cinco cosas ciertas y pequeñas: un proxy podía bajar a HTTP las direcciones de la página, al pegar el mensaje se podía coger un nombre en lugar del secreto, un mensaje enorme retrasaba el registro, y al README y a `SECURITY.md` les faltaba un caso a cada uno. Se corrigieron, las tres de código con su prueba. Del registro avisaba de una búsqueda que tardaba segundos: con la imagen de producción no se reproduce, pero al medirlo apareció otra parte lenta, y por eso se puso un tope de 32 KB.

**El owner aprobó el 1 de enero de 2027** los cambios que la programación había pedido a la especificación: escribir HTTPS siempre que lo diga `APP_URL`, diga lo que diga el proxy; prometer solo que ni la barra ni el botón de atrás enseñan el secreto; y las protecciones nuevas, con sus detalles.

**Otra revisión con otro agente** dio la rama por apta, sin fallos. Vio que se podía volver a la búsqueda lenta de correos sin que ninguna prueba avisara. La nueva no mide tiempo, que cambia de un equipo a otro: limita los pasos que puede dar la búsqueda.

**La segunda pasada de CodeRabbit** encontró un fallo menor: si lo enviado coincidía con un trozo del secreto de un enlace, el registro tapaba solo ese trozo. Proponía tapar el secreto antes de buscar lo enviado, pero entonces un mensaje pegado con el enlace dentro dejaba de reconocerse y salía el resto. Se tapa a la vez en los dos sitios, con una prueba para cada caso.

## Cierre del hito 2

**Encargo:** tres cosas que decidió el owner tras las revisiones: la norma de probar con dos conexiones lo que dos personas puedan guardar a la vez, un mínimo de cobertura en `app/Application` y otra frase en el historial. Hecho con Claude Code, con un agente coordinador.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Seguir ampliando la lista de letras y marcas que cambian cómo se ve un texto | Una frase que también es cierta cuando el cambio se ve, y sin esas listas | Lo propuso la revisión: con la frase anterior, 152 cambios de los 302 medidos quedaban sin explicar |
| Dar por invisible todo lo que Unicode llama formato | Cuentan como visibles los signos que se pintan solos, como U+06DD | Con ellos la frase sería falsa. La skill `revisar` vio que faltaban los controles de los jeroglíficos egipcios |
| Explicar también un carácter que no se ve pegado a un emoji | La excepción se escribe en RF-18 | Ya pasaba antes: el emoji se compara entero, y así no se confunden dos banderas. CodeRabbit vio que la especificación no lo decía |
| Añadir las pruebas con dos conexiones que faltan en áreas, personas, organizaciones y activación | Solo la norma, y la lista al owner | El encargo era avisar, no añadirlas aquí |

**Después, el owner pidió las pruebas que faltaban.** Son para las 14 acciones de áreas, personas, organizaciones y cuentas, y para crear dos proyectos con el mismo nombre. No apareció ningún fallo en la app.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Hacer la primera acción entera y repetir la segunda, como en otras pruebas | Cada acción va en su proceso: la segunda espera a la primera y sigue con lo que ya había leído | De 8 roturas, 6 seguían en verde: la segunda esperaba al escribir y, al repetirla, veía ya el cambio |
| Que la segunda llegue cuando la primera ya ha leído, y repetirla después | Lo mismo: dos procesos, también en las pruebas que ya había | Notaba que faltara un bloqueo, pero no que algo se leyera antes de tomarlo. En la app, eso pisaría el cambio de otra persona. Lo encontró la revisión |
| Una prueba para cada bloqueo de filas | Dos quedan sin prueba propia: el de la organización y el del enlace al usarlo | Van junto al de las personas, que ya basta: quitando solo uno no cambia nada. Quitando los dos, las pruebas fallan |

**Qué no notan:** lo que lea antes de tiempo la primera acción. Por eso cada acción que comprueba algo va de segunda en alguna prueba, detrás de otra que lo cambia.

**Dos fallos en los textos,** que encontró la revisión: un signo que se ve se borraba al guardar si estaba en un extremo, y RF-18 no decía que juntar o separar palabras no se explica. Con ellos se corrigió también la frase del historial con teclas y banderas de país.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Tener en cuenta esos signos también al comparar nombres | Se guardan, pero «؁ Plan» y «Plan» siguen contando como el mismo nombre | Pedía una migración que recalculara cómo se lee cada nombre guardado. Sin ella se podrían crear dos features iguales. Lo que aprobó el owner era no perder lo que alguien escribe |
| Dar por bueno cualquier texto con uno de esos signos | El nombre de una feature que solo lleva signos se sigue rechazando | Al compararlo queda vacío, y no se distinguiría de otro igual |
| Reconocer las banderas de país con una línea | Hizo falta además unir lo que va detrás | PHP separa de la bandera el carácter que lleva pegado, y la frase seguía saliendo |

## Aprobar bloqueos, fase 1

**Encargo:** aprobar, devolver y descartar, todavía sin correos. Hecho con Claude Code, con un agente coordinador. Va en dos pull requests: primero, aprobar.

**Antes de programar** salieron nueve dudas que la especificación no resolvía. El owner las contestó el 1 de enero de 2027, y las que usa cada pull request se escriben en la especificación antes que el código.

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| No decir nada de los correos hasta que salgan | «HoldBy todavía no avisa a nadie: díselo tú», al aprobar y en lo que espera | Sin la frase, quien aprueba creería que la persona ya lo sabe |
| Rechazar con un 409 todo lo que llegue después de la primera aprobación | La misma aprobación, de la misma persona, se da por buena | Un doble clic o un corte de red no es otra persona que se adelanta |
| Tras un 409, solo el motivo, como al corregir | El formulario enseña qué ha cambiado y conserva lo elegido | CA-82 pide ver el texto nuevo antes de decidir |
| Dar por leído lo último al volver a pintar el formulario | Solo cuando se ha pedido ver los cambios | Cambiar de área también lo vuelve a pintar, y se aprobaría algo sin leerlo |
| Tomar solo la fila de quien aprueba | También la de la persona elegida, por orden de identificador | Se la podía desactivar o sacar del área entre la comprobación y el guardado |
| Comprobar en `app/Application` que el registro no lleva datos personales | En la prueba de navegador, que pasa por la app entera, con un fallo que cita el resumen y un correo | La primera versión apuntaba el fallo a mano y pasaba aunque se rompiera lo que protege |

**Comprobado:** se ha roto el código a propósito de 51 maneras. Cuatro no se detectaron a la primera. Dos enseñaron huecos en las pruebas del texto que ha cambiado, ya tapados; otra, una consulta que repetía un método que ya existía y se quitó. La cuarta no cambia nada: el bloqueo de otra organización se rechaza también al buscar su proyecto. CodeRabbit lo señaló después, y la prueba mira ahora que lo que no existe sea el bloqueo.

**Las capturas** enseñaron lo que las pruebas no veían: al mostrar lo que había cambiado seguía el error del intento anterior, «Falta escribir el resumen», con el resumen ya escrito. Corregido, con su prueba.

**La skill `revisar`** encontró seis cosas ciertas y ninguna grave. Tres eran del formulario, al coincidir con otra persona: elegir otra feature al corregir salía como si le hubieran cambiado el nombre, un nombre que cambiaba y volvía daba un rechazo sin explicar, y lo ya aprobado podía salir como «No se ha aprobado» si a lo enviado le faltaba algo o había cambiado el día. Las otras, de documentos: el README hablaba de una parte pública que aún no existe, faltaba apuntar lo decidido en la revisión de especificaciones, y esta bitácora decía de la prueba del registro más de lo que comprobaba. Corregidas, las del código con una prueba que fallaba antes.

**Después se midió si las pruebas con dos conexiones fallan al quitar lo que protegen.** Una no lo hacía: la del área miraba después de guardar, cuando ya la sujeta la clave ajena. Ahora mira antes.

**Aun así, faltaba romper otra cosa.** Se quitó cada bloqueo de filas, pero no se probó a leer antes de tenerlo. Otra revisión lo hizo, y nada notaba que el bloqueo, lo último del historial o la cuenta de quien aprueba se leyeran antes de tiempo. Con las dos acciones en procesos distintos, las dos primeras ya se notan, y la tercera tiene su prueba. La app ya lo hacía bien.

**Lo que venía relleno se quedaba viejo.** Lo vio otra revisión: si alguien corregía el bloqueo con el formulario de aprobar abierto, el resumen seguía siendo el anterior, y era fácil aprobarlo así. El owner decidió que cada campo se ponga al día si el líder no lo ha tocado. Se descartó vaciar a la persona ya elegida cuando cambia el área sugerida: obligaría a elegir otra vez sin haberlo pedido. Las pruebas del formulario pasaban, pero la del navegador vio que el área no cambiaría nunca: si faltaba la persona, salían los errores y no el cambio. Ahora el cambio va primero.

**Otra revisión probó a escribir mientras llegaba lo nuevo.** Con la red lenta, lo escrito en un campo sin tocar se borraba al ponerse al día. Los campos se desactivan ahora durante esa petición, y vuelven a activarse si falla la red o el servidor. Con la sesión cerrada se quedaban desactivados, también al enviar: se corrigió después, con su prueba. También vio que la copia de RF-06 en `responder-bloqueos` no tenía los cuatro escenarios nuevos: `validate --strict` no avisa de eso.

### Devolver, descartar y aprobar al crear

| Qué se propuso | Qué se hizo | Por qué |
| --- | --- | --- |
| Deducir que se quiere aprobar al crear si se rellenan los cuatro datos | Una casilla, «Aprobarlo ya», sin marcar | Con tres de cuatro no se sabría si falta uno o si no se quería aprobar |
| Copiar en crear las comprobaciones de aprobar | Las dos usan las mismas, en `BlockerApprovals` | Dos copias acaban diciendo cosas distintas |
| Ocultar las personas del área solo con la casilla | También se mira el permiso al pintarlas | Un miembro puede marcar la casilla a mano y vería nombres y, si se repiten, correos |
| Una ventana para confirmar el descarte | Una página propia, con un botón que dice lo que hace | Una ventana se acepta sin leer, y necesitaría JavaScript |
| Guardar el motivo en el bloqueo | En el evento del historial | Si se devuelve dos veces, hay dos motivos |

**Comprobado:** 62 roturas más. Dos no se detectaron a la primera y ya tienen su prueba: un motivo antiguo que seguía arriba después de corregir, y un cambio de nombre ya leído que volvía a salir.

**Revisión:** un agente que no había visto el código encontró cinco cosas ciertas y ninguna grave, todas corregidas. Lo sugerido no siempre salía ya puesto. Quien dejaba de liderar a medias no podía ni enviarlo por aprobar. El aviso de quien corrige no decía que se lo habían devuelto. Un motivo que no valía se perdía si otra persona ya había decidido. Y un comentario decía que lo creado queda siempre por aprobar.

**Al medir aquí las pruebas con dos conexiones** faltaba una: ninguna notaba que no se tomara la fila de quien devuelve o descarta. Ya la tiene.

**Después, otra revisión** probó a adelantar cada lectura, y seis casos no los notaba ninguna prueba. Tres se ven ya con las dos acciones en procesos distintos. Los otros tres tienen su prueba: la cuenta de quien devuelve, la de quien crea aprobado y su permiso. También faltaban pruebas del orden de las filas, del permiso al responder que algo ha cambiado, de dos textos que se enseñan y del máximo del motivo en la base de datos. En la app solo cambió una cosa: tras un error, el foco va al motivo.

**El nombre nuevo de la feature se daba por leído** al volver al último paso de crear aprobado, y una prueba lo daba por bueno. Con un error en un paso anterior, se guardaba sin haber dicho que había cambiado. El owner decidió que ver el nombre en la página no cuenta como haberlo leído, y que el cambio salga siempre antes que los errores, también al devolver y descartar. Se recuerda el nombre de cada feature elegida: con solo el de la última, pasar por otra y volver lo borraba. Otra revisión vio después que, si «Aprobarlo ya» no llegaba a pintarse, el aviso salía en cada envío sin enseñar el nombre nuevo. Ya se enseña.

**Un motivo que no valía se podía perder** si otra persona decidía el bloqueo antes de que volviera a cargar el formulario: se iba al detalle sin enseñarlo. Lo vio CodeRabbit. Propuso no enseñar qué había cambiado; se enseña, como cuando el envío llega tarde. Y la prueba de quien deja de liderar justo al enviarlo cuenta ya solo desde que se lee el bloqueo: otra consulta de papeles anterior la habría engañado. Otra revisión vio que lo escrito podía salir en otro bloqueo, si se abría su página en ese instante. Se descartó guardarlo para enseñarlo luego en el suyo: ahí se pierde, como al abrir cualquier otra página.
