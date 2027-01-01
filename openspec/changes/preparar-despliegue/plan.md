# Preparar el primer despliegue

**Requisitos:** RF-04, RNF-05, RNF-10, RNF-11, RNF-14, RNF-16 y RNF-17. RNF-16 (protección en internet) y RNF-17 (volver a la versión anterior) son nuevos: el owner los aprobó con esta especificación. Los escenarios nuevos llevan el código de su requisito, así que no hacen falta criterios nuevos. Amplía RF-04, RNF-10 y RNF-11 sin cambiar lo que ya dicen. RNF-05 solo cambia en IPv6: cuenta la red y no la dirección.

**Cambios de la especificación durante la programación:** el owner los aprobó todos el 1 de enero de 2027. Son HTTPS siempre que lo diga `APP_URL`, prometer solo que ni la barra ni el botón de atrás enseñan el secreto, no arrancar con un proxy o una dirección pública que no valen, abrirse solo con su nombre y apuntar el ajeno, el límite por red en IPv6 y qué pasa con los enlaces antiguos.

## Qué estaba ya hecho o especificado

| Asunto | Dónde está | Qué añade este cambio |
| --- | --- | --- |
| Una imagen con cuatro usos y `/health` con la versión | Hecho, [ADR 0006](../../../docs/adr/0006-despliegue.md) | Nada |
| `check-deployment.sh`, que compara la versión y las tres piezas | Hecho; se usa con la imagen en cada cambio | Usarlo contra la dirección pública |
| Páginas de error en español y sin detalles internos | Hecho, RNF-10 en `marca` | El registro de los fallos |
| Correo que falla: se reintenta y queda registrado | Especificado en `aprobar-bloqueos` | Nada |
| Proveedor de correo y sus variables | Tarea de `aprobar-bloqueos`, fase 2 | Nada aquí: solo se adelanta la comparación |
| No guardar dirección ni navegador en las sesiones | Especificado en `demo-publica` | Nada |
| Límite de demos por dirección de internet | Especificado en `demo-publica` | Los proxies de confianza que necesita para funcionar |
| La activación no se guarda ni se cuenta a otras webs | Hecho, `ProtectActivationLink` | Quitar el secreto de la dirección |
| Cómo se revisa cada cambio | Hecho, [flujo de trabajo](../../../docs/flujo-de-trabajo.md) | Un resumen en el README |

## Decisiones

El alojamiento, el proveedor de correo y el dominio **están sin decidir**: el owner los deja para más adelante. Las fases 1 y 2 valen para cualquier proveedor; la 3 no empieza hasta elegirlo.

- **Alojamiento, sin decidir. Propuesta: Railway, plan Hobby, región de Ámsterdam,** en lugar de Render, porque cuesta unos 5 $ al mes en lugar de 27 $. Lo que este plan dice de Railway sirve para comparar y se revisa al elegir.
- **El secreto del enlace va detrás de `#` en la dirección.** Aprobado: vale para cualquier proveedor. El navegador no envía esa parte. Un guion propio la manda en el cuerpo de una petición y la borra de la barra. Se descarta dejarlo como está: hay proveedores que guardan la ruta completa de cada petición, como Railway durante siete días, y el README ya pide no hacer eso. También se descarta elegir proveedor solo por esto.
- **Los fallos se miran en el registro del proveedor,** en lugar de contratar un servicio como Sentry. Es una cuenta menos y ningún dato sale a otro sitio. A cambio, nadie recibe un aviso y el registro dura lo que guarde el proveedor: siete días en Railway Hobby.
- **Los proxies de confianza se configuran con una variable opcional, vacía por defecto,** en lugar de confiar en cualquiera con `*`: así una instalación sin proxy no se cree cabeceras inventadas. Con uno mal escrito no arranca, porque no se notaría de otra forma.
- **La dirección de la visita sale de una sola cabecera, también configurable.** Por defecto, `X-Real-IP`, que es la que documenta Railway. No se usa la lista de `X-Forwarded-For`, porque cada proveedor la rellena a su manera y no siempre dice qué valor es fiable. Solo se lee si la petición llega de un proxy de confianza.
- **La cookie y el aviso de «usa siempre HTTPS» dependen también de `APP_URL`.** Si empieza por `https`, se activan, y la app escribe HTTPS, aunque el proxy no diga nada o diga otra cosa. Es más seguro que depender solo de una cabecera.
- **HoldBy solo se abre con el nombre de `APP_URL`,** porque el de la petición lo escribe quien llama. Tiene tres excepciones: `/health`, que el proveedor pide por su dirección interna; al desarrollar; y los estilos, guiones e iconos que no pasan por la app: todos menos el JavaScript de Livewire. Si `APP_URL` no tiene un nombre que se pueda leer, no arranca: no se abriría ninguna página y `/health` diría que todo va bien. Al elegir proveedor hay que comprobar que pasa el `Host`.
- **La cookie se llama `holdby-session`,** sin el prefijo `__Host-`: los navegadores lo rechazan sin HTTPS y en local no se podría entrar.
- **Las cabeceras las pone la app en todas sus respuestas,** en lugar del servidor web, para probarlas con Pest y que valgan en cualquier proveedor. El servidor solo añade `X-Content-Type-Options` a los archivos que sirve sin pasar por la app.
- **La política de contenido solo admite lo propio:** nada de otros servidores, ni `unsafe-eval` ni `unsafe-inline`. Livewire, que llegó con `crear-bloqueos`, inserta un estilo en línea y evalúa expresiones. Se resuelve con un valor aleatorio por respuesta (`nonce`) y con su [modo compatible](https://livewire.laravel.com/docs/4.x/csp) (`csp_safe`), que no admite expresiones complejas en las vistas.
- **La portada solo abre la sesión si la visita trae la cookie,** en lugar de acortar la sesión de todos. Cuando `demo-publica` añada «Probar la demo», tendrá que ser un enlace a otra página, no un formulario en la portada.
- **Se publica en GitHub Container Registry, con el commit como etiqueta,** la imagen que se ha probado en el mismo trabajo, en lugar de dejar que el proveedor construya otra. El repositorio es público, así que la imagen también: no lleva claves.
- **El despliegue es un trabajo del mismo flujo y depende de las cuatro comprobaciones.** Usa un entorno de GitHub limitado a `main`, que guarda la clave del proveedor. Los despliegues van de uno en uno y no se cancelan a medias.
- **Primero las migraciones y después la web, la cola y las tareas.** Si fallan las migraciones, no se cambia nada más.
- **La vuelta atrás la pide una persona, con un botón de GitHub,** en lugar de ser automática: un fallo pasajero del proveedor podría cambiar la versión sin motivo. Usa la misma orden que el despliegue, sin migraciones.
- **La base de datos no vuelve atrás con el código.** Vale porque las migraciones añaden antes de quitar, norma que ya existe. Una migración que quite algo va en una versión posterior a la que dejó de usarlo.
- **El registro no guarda los valores de las consultas.** El mensaje de error de Laravel los incluye, y entre ellos puede haber correos. Se apuntan la consulta sin valores y el lugar del fallo.

## Límites conocidos

De la entrada. Se vieron al revisar los pull requests 18 y 19, y pasan al ADR 0013:

- **Muchas entradas correctas a la vez con la misma cuenta:** de 20 simultáneas pasan 5. Cada una reserva un intento mientras se comprueba. Las demás ven que tienen que esperar. Se acepta: una persona no entra 20 veces a la vez.
- **No hay un tope total de intentos.** El límite es por dirección de internet, así que quien use muchas direcciones puede probar más. Un tope por cuenta dejaría que cualquiera bloquease a otra persona. Lo compensan la contraseña de 12 caracteres y el rechazo de las más usadas.
- **Los contadores ocupan sitio en la base de datos** hasta que se limpian, así que un ataque desde muchas direcciones la haría crecer. Se vigila el tamaño.
- **Las personas de una misma oficina comparten dirección,** y por tanto los 30 fallos por minuto. En IPv6 cuenta la red (`/64`).

Del enlace de activación. Pasa al ADR 0014:

- **El secreto sí queda en el historial general del navegador** donde se abre, y una página no puede borrarlo. Quien use ese equipo podría abrirlo mientras el enlace valga; después de usarlo ya no sirve. Se limpian la barra y el botón de atrás.

Del despliegue:

- **Abrir la entrada sin cuenta sí guarda una sesión,** porque el formulario la necesita. Se borra al caducar.
- **Si se elige Railway, no publica las direcciones de sus proxies** ni garantiza por escrito que sustituya una `X-Real-IP` inventada. Se comprueba en la fase 4 y, si no se cumple, no se dan cuentas a personas reales.
- **Las copias son diarias:** se puede perder hasta un día de datos, salvo que se active la recuperación a un momento exacto.
- **Restaurar una copia también recupera lo antiguo:** cuentas ya desactivadas, contraseñas cambiadas y enlaces ya usados. La guía dice qué revisar antes de abrir.

## Documentación

- **ADR 0006:** pasa a aceptada, con el proveedor, el precio del día y cómo se despliega y se vuelve atrás.
- **ADR 0013:** los límites conocidos de la entrada y los proxies de confianza.
- **ADR 0014:** el secreto ya no va en la dirección. Tapar `/activar/…` en los registros del proveedor solo deja de hacer falta cuando los enlaces dados antes de actualizar hayan caducado o se hayan regenerado. Caducan a los 7 días si la cuenta nunca se activó y a las 48 horas si ya se activó. Regenerar uno anula el anterior.
- **ADR 0002:** el modo compatible de Livewire y qué limita en las vistas.
- **ADR 0004:** sin cambios. Se acepta en `aprobar-bloqueos`, con los primeros correos.
- **README:** la dirección pública, cómo se despliega, las variables opcionales nuevas y cómo se revisa cada cambio. Dejan de ser ciertas «HoldBy no usa todavía ningún servicio externo» y la petición de no registrar `/activar/…`, esta con la condición del ADR 0014.
- **`docs/despliegue.md`, nuevo:** desplegar, volver atrás, restaurar una copia y la fecha del último ensayo.
- **`SECURITY.md`, nuevo:** cómo avisar en privado de un fallo de seguridad desde GitHub, qué versión se mantiene (la última) y qué no hacer, como probar con datos de otras personas. Sin correos ni plazos que una sola persona no pueda cumplir.
- **`.env.example`:** los proxies de confianza y la cabecera de la dirección, opcionales. No entran en `RequiredVariables`: en local no hay proxy.
- **CHANGELOG:** se apuntan las protecciones, el enlace nuevo y la dirección pública.

El README explicará la revisión así:

> Cada cambio llega en un pull request. Lo comprueban cuatro controles automáticos y lo revisa CodeRabbit; si algo falla, GitHub no deja fusionarlo. Después, una persona lo lee y decide: ninguna IA fusiona. El proyecto tiene una sola persona responsable y GitHub no deja aprobar un pull request propio, así que no verás aprobaciones: la revisión está en los hilos y en la bitácora.

## Fuera de este cambio

- Los correos: llegan con `aprobar-bloqueos`.
- El aviso de privacidad, en el hito 6, y la demo, en `demo-publica`.
- Un entorno de pruebas aparte: duplica el coste. La imagen de producción ya se prueba en cada cambio.
- Avisos automáticos si la app se cae entre dos despliegues.
- Cuentas de personas reales: siguen esperando a `responder-bloqueos`. Hasta entonces, solo datos inventados.

## Fase 1: protecciones, sin proveedor

- [x] Escribir las pruebas de RNF-16, RNF-05, RNF-10 y RNF-11, y verlas fallar
- [x] Añadir los proxies de confianza y la cabecera de la dirección, vacíos por defecto
- [x] Poner nombre propio a la cookie y enviarla solo por HTTPS cuando la dirección pública lo sea
- [x] Añadir las cabeceras de seguridad a todas las respuestas, también a las de error y a los archivos
- [x] Al unir con `crear-bloqueos`, que trae Livewire. La app ya le da el valor de un solo uso, y no hace falta aflojar la política:
  - [x] Encender `livewire.csp_safe`. Sin él, el formulario de bloqueos no funciona con la política puesta
  - [x] Abrir las páginas de `tests/Browser/BlockersTest.php` con `['bypassCSP' => false]`: sin eso se saltan la política y siguen en verde aunque la pantalla no funcione
  - [x] Mirar dentro del estado de Livewire al ocultar lo enviado en `FailureLog`: llega como un texto JSON, y lo escrito en pasos anteriores no se reconocería. Con su prueba
- [x] Quitar la versión de PHP de las respuestas y comprobarlo en `scripts/test-image.sh`
- [x] Abrir la portada sin guardar sesión
- [x] Registrar los fallos de la web, la cola y las tareas, con la versión y sin datos personales
- [x] Escribir `SECURITY.md`, la explicación de la revisión en el README y los límites en el ADR 0013
- [x] Actualizar `.env.example`, README, el ADR 0002 y `CHANGELOG.md`
- [x] Pasar formato, análisis, pruebas y validación de especificaciones

## Fase 2: el enlace de activación sin secreto en la dirección

- [x] Escribir las pruebas nuevas de RF-04, con navegador y sin JavaScript, y verlas fallar
- [x] Dar los enlaces con el secreto detrás de `#` y recibirlo en el cuerpo de la petición
- [x] Comprobar que los escenarios actuales de RF-04 siguen pasando, sobre todo CA-60 y CA-66
- [x] Actualizar el README, el ADR 0014 y `CHANGELOG.md`
- [x] Pasar formato, análisis, pruebas y validación de especificaciones

## Antes de fusionar las fases 1 y 2

- [x] El owner activa en GitHub el aviso privado de vulnerabilidades: `SECURITY.md` ya manda usarlo

## Antes de la fase 3

Lo hace el owner, porque necesita cuentas, pagos o claves:

- [ ] Elegir el proveedor y crear la cuenta, con un límite de gasto
- [ ] Elegir y comprar el dominio, y apuntarlo al proveedor
- [ ] Crear el proyecto en la región europea y activar las copias diarias
- [ ] Poner las variables de producción en el proveedor, con una `APP_KEY` nueva, y guardar esa clave aparte
- [ ] Crear en GitHub el entorno `produccion`, limitado a `main`, con la clave del proveedor
- [ ] Activar en GitHub las actualizaciones de seguridad de Dependabot

## Fase 3: un cambio correcto llega solo a la dirección pública

- [ ] Escribir las pruebas de RNF-14 y RNF-17, con un proveedor simulado, y verlas fallar
- [ ] Publicar la imagen probada, con el commit como etiqueta
- [ ] Comprobar con el proveedor real que su clave de proyecto permite cambiar la imagen de cada servicio
- [ ] Añadir el trabajo que despliega y comprueba, y el botón para volver a una versión publicada
- [ ] Escribir `docs/despliegue.md`, que pida regenerar los enlaces de activación pendientes dados antes de actualizar, y actualizar el README, el ADR 0006 y `CHANGELOG.md`
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones

## Fase 4: ensayos en el proveedor real

Cada ensayo se anota en `docs/despliegue.md`, con su fecha, lo que tardó y el resultado. No son escenarios porque ninguna prueba automática puede repetirlos.

- [ ] Desplegar un fallo a propósito y ver el despliegue en rojo
- [ ] Volver a la versión anterior con el botón
- [ ] Restaurar una copia en una base de datos nueva, arrancar la app con ella y comprobar que se entra y que están los datos y el historial
- [ ] Enviar direcciones inventadas desde fuera y comprobar que no saltan el límite de intentos ni frenan a otra persona
- [ ] Activar una cuenta inventada y comprobar que su secreto no está en el registro del proveedor
- [ ] Mirar el gasto de la primera semana, si se paga por uso, y anotarlo en el ADR 0006
- [ ] Actualizar la bitácora y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
