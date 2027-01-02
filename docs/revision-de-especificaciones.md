# Revisión de especificaciones

El orden en que se revisa qué hará HoldBy, antes de programarlo. Cuando todos los bloques estén aprobados, las especificaciones estarán revisadas enteras.

Lo que se construye y en qué hito está en el roadmap del proyecto. Aquí solo se sigue la revisión.

**Esto es un registro, no la especificación.** Cada decisión se quedó como se tomó, y algunas las sustituyó otra posterior de este mismo documento. Lo que vale hoy está en [`openspec/specs`](../openspec/specs) y, si aún no está programado, en [`openspec/changes`](../openspec/changes).

## Por dónde vamos

Bloques 1 a 11 aprobados: el MVP está revisado entero. Las [correcciones de la segunda revisión](#segunda-revisión-del-mvp), sus decisiones de producto y las de la revisión final se aprobaron el 29 de diciembre de 2026, al fusionar su pull request. Los [huecos que quedaban](#huecos-cerrados-antes-de-programar) también están escritos. La segunda parte empieza por el 12, Plan B, después de programar el MVP.

El 30 de diciembre de 2026 el owner aprobó los [cambios en los bloques 8, 9 y 10 y el bloque 17](#cambios-aprobados-el-30-de-diciembre-de-2026).

## Cómo se revisa un bloque

1. **Preparar.** La IA escribe o actualiza la especificación en `openspec/changes` y resume qué hará la app, qué ha decidido por su cuenta y qué queda fuera.
2. **Decidir.** Las dudas se resuelven de una en una, cada una con su recomendación.
3. **Corregir.** Los cambios se escriben y se comprueba que no contradicen los bloques ya aprobados.
4. **Aprobar.** Lo hace una persona. Solo entonces se marca aquí, con su fecha.

Cada versión aprobada se guarda en un commit. Lo que cambie después se queda sin commit hasta que se apruebe, así que el editor enseña solo lo nuevo.

Un bloque aprobado ya se puede programar. Si después hay que cambiarlo, vuelve a «En revisión».

| Estado | Qué significa |
| --- | --- |
| Sin escribir | Hay requisitos, pero falta la especificación |
| Escrita | Se puede revisar |
| En revisión | Es el bloque actual. Solo hay uno |
| Aprobada | Una persona la ha dado por buena |

## Huecos cerrados antes de programar

Lo que la última revisión encontró y dejó para más tarde. Está escrito en cada cambio y se aprueba al fusionar el pull request que lo trae.

| Cambio | Qué faltaba | Qué se ha escrito |
| --- | --- | --- |
| `administrar-la-organizacion` | Dar un enlace a la vez que se deja de administrar (RF-38) | Nunca queda un enlace válido dado por quien ya no administra |
| `administrar-la-organizacion` | El diseño de la pantalla de organizaciones (P10) | No tiene uno propio: usa las listas y los formularios de la configuración (P7) |
| `proyectos-y-roles` | Elegir líder o añadir un miembro mientras se desactiva a la persona (RF-01) | Un escenario por cada caso: nunca lidera ni entra alguien desactivado |
| `aprobar-bloqueos` | Cambiar de persona mientras se la desactiva (RF-39) | Se rechaza y se sigue esperando a la anterior |
| `responder-bloqueos` | Qué ve la persona elegida si su objeción acaba en descarte (RF-10) | Que ya no tiene que responder, sin el contexto |
| `plazos` | Dejar el área con algo «Sin resolver» o «Por revisar» (RF-40) | Con «Sin resolver» se avisa al líder. Con «Por revisar» no: la respuesta ya está dada |
| `plazos` | Dar otra fecha mientras se desactiva a la persona, o dos veces a la vez (RF-42) | Un escenario por cada caso |
| `plazos` | Qué ve la persona elegida si un vencido se corrige (RF-08) | Que ya no tiene que responder, sin el texto nuevo |
| `plazos` | CA-148 decía «se eligió a sí mismo» | Dice «que es la persona elegida» |
| `demo-de-ejemplo` | De quién son los papeles si el visitante cambia quién los tiene (RF-44) | De quien los tenga en ese momento. Si nadie puede ocuparlo, se ve apagado |
| `demo-publica` | Cómo sabe el disparador que algo es de una demo (RF-18) | Por la organización guardada en cada fila desde que se escribe |

## Primera parte: el MVP

| Bloque | Qué se decide | Requisitos | Estado |
| --- | --- | --- | --- |
| **1. Administración** | Quién crea organizaciones, áreas y personas, y qué ve cada administrador | RF-01, RF-36, RF-37, RF-38 | Aprobada |
| **2. Activar la cuenta** | Cómo elige su contraseña una persona nueva, y qué pasa si la olvida | RF-04 | Aprobada |
| **3. Entrar con cuenta** | Entrada, salida, límite de intentos y páginas públicas. Se aprobó el 27 de diciembre de 2026: se repasa porque los bloques 1 y 2 le afectan | RF-33, RF-35, RNF-01, RNF-05 | Aprobada |
| **4. Proyectos y roles** | Quién crea proyectos, qué puede hacer cada rol y qué ve cada persona | RF-01, RF-02, RF-34, RNF-02 | Aprobada |
| **5. Crear bloqueos y features** | Qué se pide al crearlos y quién corrige uno devuelto | RF-03, RF-05, RF-08, RNF-04 | Aprobada |
| **6. Aprobar** | Aprobar, devolver, descartar y cancelar; los correos y qué pasa si fallan | RF-06, RF-07, RF-09, RF-32, RF-39, RNF-10 | Aprobada |
| **7. Responder** | Elegir una opción, oponerse o decir que no le corresponde | RF-08, RF-10, RF-11, RF-25, RF-40 | Aprobada |
| **8. Tablero y panel** | Quién ve el tablero, qué ve el equipo y cómo se usa en el móvil | RF-17, RF-18, RF-20, RF-34, RF-41, RNF-01, RNF-03 (descartado), RNF-08 | Aprobada |
| **9. Plazos** | Cómo se cuentan los días, qué ocurre al vencer y qué es «Fuera de plazo» | RF-08, RF-14, RF-15, RF-25, RF-26, RF-27, RF-42, RF-43 | Aprobada |
| **10. Demo** | Probar HoldBy sin registro, sin mezclarlo con datos reales | RF-18, RF-44, RF-45, RNF-01, RNF-07, RNF-11, RNF-12 | Aprobada |
| **11. Repaso del MVP** | El recorrido completo, de crear la organización a ver el bloqueo resuelto: huecos, contradicciones y estados sin salida | RF-46 y los anteriores | Aprobada |
| **17. Marca y portada** | Logotipo, letra y colores, y qué cuenta la portada | RF-47, RF-48 | Aprobada |

Del bloque 14 hay un borrador aparcado con el paso al suplente.

## Segunda parte: las mejoras

Se revisa al acabar la primera, con lo aprendido.

| Bloque | Qué se decide | Requisitos | Estado |
| --- | --- | --- | --- |
| **12. Plan B** | Entregas, aceptar el plan B y lo provisional | RF-12, RF-13, RF-16 | Sin escribir |
| **13. Cerrar features** | Cerrar, reabrir e histórico | RF-22, RF-23, RF-24 | Sin escribir |
| **14. Retrasos** | Paso al suplente, cambio de fecha y resumen | RF-19, RF-28, RF-31 | Sin escribir |
| **15. Configuración** | Archivar, roles propios y que el líder quite miembros | RF-01, RF-29, RF-30 | Sin escribir |
| **16. Repaso final** | Todo junto | Los anteriores | Al final |

Fuera de la revisión: RF-21, el aviso a Teams, porque está en el backlog; y RNF-06, RNF-09, RNF-13, RNF-14 y RNF-15, que tratan de cómo se construye y se publica, no de lo que hace la app.

## Bloques aprobados

### 1. Administración, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| Dos niveles: quien administra HoldBy y el administrador de cada organización | 28 de diciembre de 2026 |
| Varios administradores por organización desde el MVP, y siempre queda uno con la cuenta activada | 28 de diciembre de 2026 |
| El administrador crea también los proyectos (se detalla en el bloque 4) | 28 de diciembre de 2026 |

### 2. Activar la cuenta, el 28 de diciembre de 2026

Incluye dos cambios en el bloque 1: quien administra HoldBy regenera el enlace de cualquier administrador y recupera su cuenta desde el servidor.

| Qué se decidió | Fecha |
| --- | --- |
| Enlace de un solo uso, que caduca a las 48 horas, en lugar de que alguien elija la contraseña de otro | 28 de diciembre de 2026 |
| El administrador puede regenerar el enlace, también a quien olvidó su contraseña, y el anterior deja de valer | 28 de diciembre de 2026 |
| Quien administra HoldBy puede regenerar siempre el enlace de los administradores de cualquier organización | 28 de diciembre de 2026 |
| Con otra cuenta abierta hay que salir antes de usar un enlace | 28 de diciembre de 2026 |
| En el MVP nadie cambia su contraseña por su cuenta: pide un enlace | 28 de diciembre de 2026 |
| Se rechazan las contraseñas más comunes, el nombre y el correo, sin consultar servicios externos | 28 de diciembre de 2026 |
| Quien administra HoldBy recupera su cuenta desde el servidor | 28 de diciembre de 2026 |

### 3. Entrar con cuenta, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| La portada enseña «Entrar» o «Abrir HoldBy», según el caso | 28 de diciembre de 2026 |
| La sesión dura 10 horas sin actividad | 28 de diciembre de 2026 |
| 30 fallos por minuto como máximo desde la misma dirección, además de los cinco por correo | 28 de diciembre de 2026 |
| «Salir» solo cierra ese equipo | 28 de diciembre de 2026 |

### 4. Proyectos y roles, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| Se puede elegir como líder a quien no ha activado su cuenta, y se avisa | 28 de diciembre de 2026 |
| En el MVP solo el administrador pone y quita personas de un proyecto | 28 de diciembre de 2026 |
| El administrador entra como los demás y tiene «Configuración» en el menú | 28 de diciembre de 2026 |
| Todo el equipo ve quién está en su proyecto y con qué rol, sin correos | 28 de diciembre de 2026 |

### 5. Crear bloqueos y features, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| Quien crea puede sugerir el área y la fecha; el líder las confirma o las cambia | 28 de diciembre de 2026 |
| Se responde eligiendo entre 2 y 5 opciones o con texto libre: lo decide quien crea el bloqueo | 28 de diciembre de 2026 |
| El contexto es obligatorio, con tres preguntas guiadas | 28 de diciembre de 2026 |
| Un bloqueo se puede corregir hasta que se aprueba | 28 de diciembre de 2026 |
| La skill de IA que ayuda a redactar bloqueos va al backlog | 28 de diciembre de 2026 |

### 6. Aprobar y elegir quién responde, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| No se elige para responder a quien no ha activado su cuenta | 28 de diciembre de 2026 |
| Después de aprobar se puede cambiar la persona o la fecha, pero no el texto | 28 de diciembre de 2026 |
| El líder y su suplente reciben un correo cuando hay algo por aprobar | 28 de diciembre de 2026 |
| Si el correo no sale, el plazo sigue y se avisa al líder | 28 de diciembre de 2026 |

### 7. Responder, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| Una respuesta de texto libre dentro de plazo resuelve el bloqueo, sin que nadie la confirme | 28 de diciembre de 2026 |
| Falta de información y desacuerdo van en la misma objeción, con dos razones | 28 de diciembre de 2026 |
| Una respuesta enviada no se cambia; se confirma antes | 28 de diciembre de 2026 |
| Si la persona elegida deja el área, el bloqueo sigue y se avisa al líder | 28 de diciembre de 2026 |

### 8. Tablero y panel, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| El tablero enseña también qué pasa si no llega, pero no la respuesta | 28 de diciembre de 2026 |
| Tras una objeción o un «no me corresponde», el bloqueo sigue en el tablero «En revisión» | 28 de diciembre de 2026 |
| Lo que cada persona tiene por responder se ve al entrar, arriba | 28 de diciembre de 2026 |
| El administrador cambia o apaga el enlace del tablero | 28 de diciembre de 2026 |

### 9. Plazos, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| Tras vencer, el líder da otra fecha, con la misma persona o con otra | 28 de diciembre de 2026 |
| La respuesta tardía entra en el MVP: se puede enviar, pero alguien del equipo tiene que aceptarla | 28 de diciembre de 2026 |
| Un solo recordatorio, el día laborable antes | 28 de diciembre de 2026 |

### 10. Demo, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| La demo empieza con datos de ejemplo y una guía corta | 28 de diciembre de 2026 |
| Quien entra con el usuario fijo recibe una demo nueva | 28 de diciembre de 2026 |
| Dos proyectos, y papeles distintos en cada uno; también se prueba la administración | 28 de diciembre de 2026 |
| La demo pública es una empresa de software inventada | 28 de diciembre de 2026 |
| La de la entrega tiene sus propios datos, que no están en el repositorio | 28 de diciembre de 2026 |

### 11. Repaso del MVP, el 28 de diciembre de 2026

| Qué se decidió | Fecha |
| --- | --- |
| Una cuenta se puede desactivar desde el MVP | 28 de diciembre de 2026 |
| Quien sale de un proyecto no corrige ni revisa lo que creó, ni recibe sus correos | 28 de diciembre de 2026 |
| Se puede dar otra fecha a la misma persona aunque haya dejado el área | 28 de diciembre de 2026 |
| Una respuesta tardía que nadie podría revisar no se envía | 28 de diciembre de 2026 |
| Solo el líder o su suplente cambian el nombre de una feature del tablero | 28 de diciembre de 2026 |

Después lo leyeron dos revisores que no habían escrito las especificaciones. Se corrigió lo que confirmaron:

| Qué se corrigió | Fecha |
| --- | --- |
| Una demo no comparte nombres ni correos con lo real, y se puede volver a ella mientras dura | 28 de diciembre de 2026 |
| Lo vencido que vuelve al equipo sale en el tablero «En revisión» y «Fuera de plazo», entre lo primero | 28 de diciembre de 2026 |
| El administrador de una organización no ve la lista de las demás | 28 de diciembre de 2026 |
| La hora de Madrid vale para todas las organizaciones | 28 de diciembre de 2026 |
| El enlace de activación no se envía por correo en el MVP | 28 de diciembre de 2026 |

## Segunda revisión del MVP

Del 28 de diciembre de 2026. Aprobada el 29 de diciembre, al fusionar su pull request.

| Qué se corrigió | Bloques |
| --- | --- |
| El tablero enseña la feature y el área de la última aprobación, y lo devuelto sigue «En revisión» | 6 y 8 |
| Cada enlace de activación dado y usado queda en un registro que solo crece | 1 y 2 |
| La demo modifica los requisitos que contradecía, y la entrada y la consola ignoran sus cuentas | 10 |
| Responder tarde deja de estar prohibido, y lo vencido se marca antes de cualquier acción | 7 y 9 |
| No se decide ni se responde sobre un texto que ha cambiado, y la persona elegida solo ve el aprobado | 6, 7 y 9 |
| Cada correo se ata a su evento, y no sale si ya no hay nada que hacer | 6 y 9 |
| El recordatorio se define en sus casos raros, y se avisa de cuándo no lo habrá | 9 |
| Orden del panel, textos al aprobar, en el tablero y en los avisos, y detalles de cuentas y demo | 1, 4, 6, 8 y 10 |

Se aceptan como límites del MVP: un festivo puede ser la fecha límite, un bloqueo «Por revisar» puede quedarse sin quien lo revise, se puede averiguar si un correo tiene cuenta y el usuario dueño de las tablas, que hoy es el propio de la app (`holdby` en `compose.yaml` y `.env.example`), podría desactivar el disparador que protege el historial y el registro de enlaces.

### Decisiones de producto, el 28 de diciembre de 2026

| Qué se decidió | Bloques |
| --- | --- |
| Quien da un enlace recibe un mensaje listo para copiar, el primero vale 7 días, se ve quién está «Sin activar» y la petición dice a quién acudir | 1, 2 y 6 |
| El líder y su suplente reciben un recordatorio a los dos días laborables, y ven «Por aprobar» al entrar | 6 y 9 |
| Con «Falta información» se puede aprobar otra vez el mismo texto, con una nota que ve el equipo | 6 y 7 |
| El líder y su suplente añaden miembros a su proyecto | 4 |
| Los cambios se programan en otro orden, con el tablero y la demo partidos en dos | 8 y 10 |
| Al dar otra fecha se puede elegir a alguien de otra área, y el tablero enseña la nueva | 8 y 9 |
| El vencimiento se conserva aunque la acción que lo aplica se rechace | 9 |
| Hasta que se pueda responder, el enlace de la petición solo lo dice, y no se despliega con personas reales | 6 y 7 |
| Al volver a encender el enlace del tablero, la dirección es nueva | 8 |
| Desactivar a quien tiene un bloqueo «Sin resolver» o «Por revisar» avisa al líder y se señala | 9 |
| Quien administra HoldBy corrige el correo del primer administrador mientras no esté activado | 2 |
| En la demo, el papel de una persona desactivada se ve apagado y con el motivo | 10 |
| Si el correo del usuario fijo es el de una cuenta real, gana la cuenta real | 10 |

Después del MVP: contar los días que un bloqueo lleva «Devuelto» o «Con objeción», y avisar al líder en su inicio de un correo que no ha salido.

### Orden en que se programa

| Cambio | Qué se puede enseñar al terminarlo |
| --- | --- |
| 1. `entrar-con-cuenta` | Entrar y salir |
| 2. `administrar-la-organizacion` | Organizaciones, áreas y personas |
| 3. `identidad-de-marca` | La marca en todas las pantallas |
| 4. `portada` | Qué es HoldBy, con un ejemplo que se puede responder |
| 5. `proyectos-y-roles` | Proyectos, equipos y roles |
| 6. `crear-bloqueos` | Bloqueos con su historial |
| 7. `aprobar-bloqueos` | Aprobar y avisar por correo |
| 8. `tablero-de-la-organizacion` | Qué está parado y quién puede desbloquearlo |
| 9. `responder-bloqueos` | El recorrido completo, hasta resolverlo |
| 10. `panel` | Todo lo de un proyecto, ordenado |
| 11. `plazos` | Qué pasa si no llega a tiempo |
| 12. `demo-de-ejemplo` | El recorrido con datos inventados, fuera de producción |
| 13. `demo-publica` | La demo abierta y la de la entrega |

## Cambios aprobados el 30 de diciembre de 2026

Los aprobó el owner. Afectan a los bloques 8, 9 y 10, y traen el 17, marca y portada.

| Qué se decidió | Bloques |
| --- | --- |
| El tablero se ve solo después de entrar. Se descartan RNF-03, CA-107 a CA-109, CA-136 y CA-158, y cambian RF-17, CA-10, CA-18, CA-21, CA-101, CA-120, CA-127, CA-129 y CA-132. CA-21 conserva su identificador | 8, 9 y 10 |
| Quien administra HoldBy recibe un 403 en el tablero | 8 |
| El tablero sigue enseñando áreas, nunca nombres de personas | 8 |
| El tablero va en columnas por estado, y lo vencido en la primera (CA-175 a CA-177). Sin nada que enseñar, un mensaje sustituye a las columnas | 8 y 9 |
| Al entrar se ve lo pendiente y los proyectos, con el tablero en el menú, como ya estaba escrito | 8 |
| El cambio `tablero-publico` pasa a llamarse `tablero-de-la-organizacion`, con la fase 2 de `administrar-la-organizacion` ya en `main` | 8 |
| La demo pierde el papel «mirar sin cuenta» | 10 |
| Se prueba que quien administra HoldBy no toca una demo, y el registro de enlaces de una demo solo se borra con ella | 10 |
| Marca y portada (RF-47 y RF-48, hito 2). La portada no enseña bloqueos reales, sale en modo oscuro antes que el resto de la app y el logotipo lleva al inicio de cada persona | 17 |
| Las pruebas de navegador se instalan con `portada` | 17 |
| «RF-48: la portada dice qué falta» lo modifica `crear-bloqueos` | 5 y 17 |
| En la barra del móvil se ve solo la tecla del logotipo | 17 |
| Las opciones del ejemplo de la portada no nombran marcas: «Las dos tarjetas habituales» y «También una tercera» | 17 |
| Un filtro de otra organización puesto en la dirección no enseña nada | 8 |
| El tablero no envía la nota del líder ni el historial | 7 y 8 |

## Cambios aprobados el 1 de enero de 2027

Dudas que salieron al empezar a programar `aprobar-bloqueos`. Las contestó el owner. Afectan al bloque 6.

| Qué se decidió | Requisito |
| --- | --- |
| El resumen va en una línea, de 200 caracteres como máximo | RF-06 |
| Si dos personas del área se llaman igual, quien aprueba ve su correo | RF-06 |
| Repetir un envío que ya se guardó, con los mismos datos, se da por bueno | RF-06 |
| La página del proyecto enseña también lo que ya no está por aprobar | RF-06 |
| Hasta que salgan los correos, la app dice que no avisa a nadie | RF-06 |
| El motivo admite varias líneas y 2.000 caracteres como máximo | RF-07 |
| Descartar tiene su propia página, que avisa de que es definitivo. Su botón, «Descartar para siempre», es la única confirmación | RF-07 |
| Al devolver y al descartar, la app dice que el equipo verá el motivo en el bloqueo | RF-07 |
| Al crear, el líder y su suplente ven «Aprobarlo ya» sin marcar. Si la marcan y falta algo, no se crea nada | RF-06 |
| Crear y aprobar a la vez deja dos apuntes en el historial, o ninguno | RF-06 |
| Si la feature cambia de nombre mientras se crea aprobado, no se crea y se enseña el nombre nuevo | RF-06 |
