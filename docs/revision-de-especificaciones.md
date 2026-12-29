# Revisión de especificaciones

El orden en que se revisa qué hará HoldBy, antes de programarlo. Cuando todos los bloques estén aprobados, las especificaciones estarán revisadas enteras.

Lo que se construye y en qué hito está en el roadmap del proyecto. Aquí solo se sigue la revisión.

## Por dónde vamos

Bloques 1 a 11 aprobados: el MVP está revisado entero. Las [correcciones de la segunda revisión](#segunda-revisión-del-mvp), sus decisiones de producto y las de la revisión final no están aprobadas todavía: la aprobación pendiente es la del owner al fusionar. La segunda parte empieza por el 12, Plan B, después de programar el MVP.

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

## Pendiente para otros bloques

Lo que la última revisión encontró y puede esperar. Se resuelve al programar su cambio, especificándolo primero.

| Cambio | Qué falta | Arreglo propuesto |
| --- | --- | --- |
| `administrar-la-organizacion` | Generar un enlace a la vez que se quita la administración a quien lo genera (RF-38) | Comprobar que sigue administrando, con la fila tomada, al generarlo, y su escenario |
| `proyectos-y-roles` | Elegir líder o añadir un miembro mientras se desactiva a la persona | La desactivación toma la fila de la cuenta antes de mirar sus proyectos y la mantiene hasta guardar. Un escenario por cada caso; la prueba necesita dos conexiones |
| `aprobar-bloqueos` | Cambiar de persona mientras se la desactiva (RF-39) | Un escenario; la prueba necesita dos conexiones |
| `responder-bloqueos` | Qué ve al abrir el enlace la persona elegida tras objeción, corrección y descarte (RF-10) | Escenario: se le explica que ya no tiene que responder, sin el contexto |
| `responder-bloqueos` | Quitar del área a quien tiene un bloqueo «Sin resolver», y si en «Por revisar» se avisa (RF-40) | Avisar con «Sin resolver»; decidir qué pasa en «Por revisar», y sus escenarios. Como los estados llegan con los plazos, se escriben allí |
| `plazos` | Dar otra fecha mientras se desactiva a la persona, o dos veces a la vez (RF-42) | Un escenario por cada caso; las pruebas necesitan dos conexiones |
| `plazos` | Qué ve al abrir el enlace la persona elegida si un vencido se corrige (RF-10) | Escenario: se le explica que ya no tiene que responder, sin el texto nuevo |
| `plazos` | CA-148 dice «se eligió a sí mismo» | Decir «que es la persona elegida» |
| `demo-de-ejemplo` | Qué son los papeles de suplir y administrar si el visitante cambia quién lo hace (CA-129) | Decir que el papel sigue a quien lo tiene en ese momento, con su escenario |
| `demo-publica` | El disparador mira la marca de demo de la organización | Que decida por la organización guardada en la propia fila del historial y del registro |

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
| **8. Tablero y panel** | Qué se ve sin cuenta, qué ve el equipo y cómo se usa en el móvil | RF-17, RF-18, RF-20, RF-34, RF-41, RNF-01, RNF-03, RNF-08 | Aprobada |
| **9. Plazos** | Cómo se cuentan los días, qué ocurre al vencer y qué es «Fuera de plazo» | RF-08, RF-14, RF-15, RF-25, RF-26, RF-27, RF-42, RF-43 | Aprobada |
| **10. Demo** | Probar HoldBy sin registro, sin mezclarlo con datos reales | RF-18, RF-44, RF-45, RNF-01, RNF-07, RNF-11, RNF-12 | Aprobada |
| **11. Repaso del MVP** | El recorrido completo, de crear la organización a ver el bloqueo resuelto: huecos, contradicciones y estados sin salida | RF-46 y los anteriores | Aprobada |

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

Del 28 de diciembre de 2026. Pendiente de aprobar.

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
| 3. `proyectos-y-roles` | Proyectos, equipos y roles |
| 4. `crear-bloqueos` | Bloqueos con su historial |
| 5. `aprobar-bloqueos` | Aprobar y avisar por correo |
| 6. `tablero-publico` | Qué está parado y quién puede desbloquearlo |
| 7. `responder-bloqueos` | El recorrido completo, hasta resolverlo |
| 8. `panel` | Todo lo de un proyecto, ordenado |
| 9. `plazos` | Qué pasa si no llega a tiempo |
| 10. `demo-de-ejemplo` | El recorrido con datos inventados, fuera de producción |
| 11. `demo-publica` | La demo abierta y la de la entrega |
