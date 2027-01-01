# 0013. Métodos de entrada intercambiables

**Estado:** aceptada

## Contexto

El MVP solo necesita correo y contraseña. Más adelante, una organización puede querer entrar con Google, con Microsoft o con su propio acceso único (SSO). Si la contraseña se mezcla con la sesión y los permisos, añadir otro método obligaría a rehacer la entrada.

## Decisión

Cada forma de entrar es un método con el mismo contrato: **comprueba quién es alguien y devuelve su correo verificado.** No abre la sesión ni conoce los permisos.

- **Un solo paso común** busca a la persona por ese correo, abre la sesión y la lleva a su página. Es igual para todos los métodos.
- **Los métodos activos se eligen por configuración.** La página de entrada solo ofrece esos, y los demás se rechazan. La app no arranca si se activa uno que no existe.
- **Ningún método crea cuentas.** Solo entra quien ya existe en HoldBy: tener una cuenta de Google no da acceso.
- **La contraseña es opcional** en los datos de la persona.
- **En el MVP solo hay un método:** correo y contraseña.

## Alternativas descartadas

- **Solo contraseña, y ya se verá:** ahorra poco ahora y después obliga a tocar la entrada, la sesión y sus pruebas.
- **Incluir ya Google o Microsoft:** exige registrar la app en cada proveedor y guardar sus claves, y la demo no lo necesita.
- **Un servicio externo de identidad,** como Auth0 o Keycloak: otra pieza que mantener o pagar para un solo método.

## Consecuencias

- Añadir un proveedor es escribir su método y activarlo. [`laravel/socialite`](https://laravel.com/docs/socialite) ya resuelve la conexión con Google y otros; se instala con el primero que lo necesite.
- El correo tiene que venir verificado por el proveedor. Si no, alguien podría entrar como otra persona.
- El límite de intentos es del método de contraseña. Los proveedores externos tienen el suyo.
- Se prueba con un segundo método que solo existe en las pruebas. Así se sabe que el contrato sirve para más de uno.

## Cuándo revisarla

Al añadir el primer proveedor externo: habrá que decidir si basta el correo o se guarda también el identificador del proveedor, por si el correo cambia de dueño.

## Evolución

- **27 de diciembre de 2026.** Decidida antes de programarla. El contrato, el método de contraseña y el paso común llegan con la página de entrada, en el hito 2.
- **28 de diciembre de 2026.** La demo añade dos precisiones. El paso común no busca entre las personas de una demo, porque su correo puede repetir el de una real. Y el usuario fijo de la entrega es la única entrada que crea algo: una demo con sus propias cuentas.
- **29 de diciembre de 2026.** Programada: el contrato, el método de contraseña y el paso común `SignIn` ya existen. El contrato vive en `Http`, porque cada método recibe un formulario o una respuesta del navegador y dice con qué vista se ofrece. `LOGIN_METHODS` elige los activados. Un método nuevo se registra en `AppServiceProvider`, y el segundo que exige este ADR está en las pruebas.
- **29 de diciembre de 2026.** «Escribir su método y activarlo» vale para un método que envíe su formulario a `/entrar/{método}`. Un proveedor externo vuelve con su propia petición, así que necesitará además sus rutas de ida y de vuelta, y añadirlas a las páginas públicas ([ADR 0014](0014-todo-cerrado-por-defecto.md)).
- **29 de diciembre de 2026.** Sin la cuenta activada no se entra con ningún método: que lo está se guarda como un dato propio, no se deduce de la contraseña. Cambiar la contraseña cierra las sesiones abiertas en otros equipos.
- **29 de diciembre de 2026.** La sesión queda ligada a la contraseña que se comprobó. El método y el paso común leen la cuenta por separado, y una recuperación entre las dos lecturas dejaba viva la sesión de quien tenía la contraseña anterior. El contrato no cambia: sigue devolviendo el correo. El método que comprueba la contraseña de HoldBy anota además su huella en la petición, y el paso común no abre la sesión si ya es otra. Quien añada un método que use esa contraseña tiene que anotarla; uno externo no anota nada.
- **30 de diciembre de 2026.** Desactivar una cuenta le quita la marca de activada, así que no entra con ningún método, y sus sesiones abiertas se cierran en la siguiente petición.
- **31 de diciembre de 2026.** El límite de intentos cuenta por persona también detrás de un proxy, si está configurado ([ADR 0006](0006-despliegue.md)). Se anotan sus límites conocidos, que se aceptan:
  - **Muchas entradas buenas a la vez con la misma cuenta.** De 20 simultáneas pasan 5: cada una reserva un intento mientras se comprueba, y las demás tienen que esperar. Una persona no entra 20 veces a la vez.
  - **No hay un tope total.** Quien use muchas direcciones de internet puede probar más. Un tope por cuenta dejaría que cualquiera bloqueara a otra persona. Lo compensan los 12 caracteres y rechazar las contraseñas más usadas.
  - **Los contadores ocupan sitio** en la base de datos hasta la limpieza de cada hora: un ataque desde muchas direcciones la haría crecer.
  - **Quienes comparten dirección,** como en una oficina, comparten los 30 fallos por minuto. En IPv6 cuenta la red (`/64`) y no la dirección: quien la tiene puede usar todas las suyas.
