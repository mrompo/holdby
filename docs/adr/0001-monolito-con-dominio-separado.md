# 0001. Un monolito de Laravel con el dominio separado

**Estado:** aceptada

## Contexto

HoldBy lo hace una sola persona, que tiene que poder defenderlo. Lo difícil no es la escala, sino las reglas: 19 transiciones de estado, plazos en días laborables y permisos por papel. Conviene que no dependan del framework.

## Decisión

Una sola aplicación con Laravel 13 y cuatro capas:

- `Domain`: estados, transiciones, plazos y plan B. PHP puro, sin Laravel.
- `Application`: un caso de uso por acción, como `ApproveBlocker`.
- `Infrastructure`: Eloquent, correo, reloj y configuración.
- `Http` y `Livewire`: pantallas y permisos.

Una prueba de arquitectura falla si `Domain` usa Laravel. El reloj se inyecta: sin eso no se pueden probar los plazos ni ofrecer «Avanzar un día» en la demo.

## Alternativas descartadas

- **Laravel con la lógica en los modelos:** más rápido al principio, pero las reglas solo se prueban con base de datos.
- **Microservicios:** añaden red, despliegues y fallos parciales que esta app no necesita.
- **API con una interfaz en React:** dos proyectos y validaciones repetidas.

## Consecuencias

- Las reglas se prueban en milisegundos y pueden llegar al 100 % de cobertura.
- Hay que convertir entre modelos de Eloquent y objetos del dominio.

## Cuándo revisarla

Si una regla de negocio necesita el framework para funcionar, o si otra aplicación tiene que usar las mismas reglas.

## Evolución

- **27 de diciembre de 2026.** `Infrastructure` y `Http` ya existen. `Domain` y `Application` llegan con el primer requisito del hito 2.
- **27 de diciembre de 2026.** Las transiciones pasan de 19 a 22, por las respuestas fuera de plazo. Los permisos los gestiona una librería ([ADR 0010](0010-roles-y-permisos.md)) y se propone otra para guardar los estados sin sacar las reglas del dominio ([ADR 0011](0011-maquina-de-estados.md)).
- **27 de diciembre de 2026.** La librería de estados se descarta tras probarla. Los estados son un `enum` de `Domain` y el modelo rechaza al guardar un cambio que no esté en su lista ([ADR 0012](0012-estados-con-enum-y-guarda.md)).
- **29 de diciembre de 2026.** `Application` llega con la entrada (`SignIn`). `Domain` sigue sin existir: entrar no tiene reglas propias del negocio, y llegará con las de los bloqueos.
- **31 de diciembre de 2026.** `Domain` ya existe, antes de lo previsto: llegó el 30 de diciembre con las reglas de las contraseñas y de los enlaces de activación, y después con los roles y permisos de los proyectos. Se le exige el 100 % de cobertura. Las de los bloqueos siguen pendientes.
- **31 de diciembre de 2026.** Las reglas de los bloqueos y de las features ya están en `Domain`: qué hace falta para crearlos, los estados y a cuáles lleva cada acción.
- **31 de diciembre de 2026.** Saber si dos textos se leen igual es una regla del dominio: `Text::readAs`. La usan los nombres de las features, las opciones de un bloqueo y las personas que se añaden a un proyecto. Los nombres de las áreas, los proyectos y las organizaciones son anteriores y todavía se comparan en la base de datos, solo sin mayúsculas. No distingue mayúsculas, espacios de más o de otro tipo, lo que no se ve (tampoco los caracteres de relleno, salvo tres que dejan un hueco y cuentan como un espacio) ni una tilde escrita aparte. Sí distingue las tildes. Lo que se guarda es lo escrito, no esta forma. Una prueba de normas falla si otra parte de la app une tildes o busca lo que no se ve por su cuenta; una comparación solo sin mayúsculas no la detecta, y hay que mirarla. El historial necesita además saber si un cambio se aprecia, y ahí una mayúscula sí cuenta: usa `Text::looksLike`, que parte de la misma forma antes de pasarla a minúsculas y mira aparte los emojis.
- **1 de enero de 2027.** Unas decenas de signos, como los que en árabe van delante de un año, se ven aunque Unicode los cuente entre los de formato. Se guardan como se escriben, también en un extremo, y el historial los tiene en cuenta. `Text::readAs` sigue sin contarlos: así se guardó ya cómo se lee el nombre de cada feature, y cambiarlo pediría una migración.
