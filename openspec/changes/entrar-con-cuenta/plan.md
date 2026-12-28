# Entrar con cuenta

**Requisitos:** RF-33, RF-35, RNF-01 y RNF-05; CA-37 a CA-41, CA-48 a CA-50, CA-68 y CA-69. RF-33, RF-35 y sus criterios son nuevos: se crean en Notion al aprobar esta especificación.

## Decisiones

- **La sesión y el límite de intentos son los de Laravel,** en lugar de un paquete de acceso como Fortify o Breeze: solo hacen falta entrar y salir, y esos paquetes traen registro, recuperación y pantallas que no se usarán.
- **Cada forma de entrar es un método intercambiable** que comprueba quién es la persona; abrir la sesión es un paso común (ADR 0013). El segundo método existe solo en las pruebas.
- **`LOGIN_METHODS` dice cuáles están activos,** con la contraseña por defecto. Al tener un valor por defecto, no entra en `RequiredVariables`.
- **La entrada es un formulario normal, sin Livewire,** para que funcione aunque falle el JavaScript. Livewire llega con la primera pantalla que lo necesite (ADR 0002).
- **La cuenta se exige a todas las rutas y se exceptúan las públicas,** en lugar de protegerlas una a una (ADR 0014). El catálogo de componentes es una de ellas: no enseña datos y en producción no existe.
- **La sesión caduca tras 10 horas sin actividad,** en lugar de las dos de Laravel, para entrar una vez al día. No hay «Recordarme»: una sesión olvidada duraría semanas.
- **No se frena un correo que falla desde muchas direcciones,** porque cualquiera podría dejar fuera a otra persona fallando a propósito.

## Documentación

- **ADR:** se aceptan el 0013 y el 0014 al aprobar esta especificación. El 0002 anota en su evolución que los componentes de Blade ya existen.
- **README:** deja de ser cierto que no se puede entrar. Se explican `LOGIN_METHODS`, cómo cargar los datos de ejemplo y con qué cuentas probar.
- **CHANGELOG:** se apunta que ya se puede entrar con cuenta.

## Fuera de este cambio

- Entrar con Google, Microsoft u otro proveedor: queda preparado, pero no se programa. Va al backlog.
- Crear organizaciones y personas, y activar la cuenta con un enlace: cambio `administrar-la-organizacion`. Hasta entonces, las personas salen de datos de ejemplo.
- Recuperar la contraseña por correo: hito 10. Hasta entonces, un administrador regenera el enlace.
- Los datos de ejemplo en producción: se decide al desplegar, en el hito 3.
- Proyectos y roles: cambio `proyectos-y-roles`.

## Fase 1: los componentes se ven en el catálogo

Va en su propio pull request, porque no cambia lo que hace la app.

- [x] Escribir las pruebas de los componentes y del catálogo, que en producción no existe, y verlas fallar
- [x] Crear la plantilla de página, `Icon`, `Button`, `Field`, `Header`, `ActionBar`, `TopBar`, `SideNav`, `TabBar`, `EmptyState` y el aviso
- [x] Usar la plantilla y los componentes en la portada, sin que cambie su aspecto
- [x] Revisar el catálogo con teclado, a 360 px y con zoom del 200 %
- [x] Anotar la evolución del ADR 0002
- [x] Pasar formato, análisis y pruebas

## Fase 2: se puede entrar y salir

- [ ] Escribir las pruebas de RF-33, RF-35, RNF-01 y RNF-05, y verlas fallar
- [ ] Crear organizaciones y personas, con sus datos de ejemplo inventados
- [ ] Crear el contrato de los métodos de entrada, el de correo y contraseña y el paso común que abre la sesión
- [ ] Comprobar al arrancar los métodos activados, y añadir `LOGIN_METHODS` a `.env.example`
- [ ] Crear la página de entrada, el botón de la portada, la salida y los dos límites de intentos
- [ ] Fijar la sesión en 10 horas
- [ ] Exigir la cuenta en todas las rutas, con la lista de páginas públicas, que incluye el catálogo
- [ ] Crear «Mis proyectos» vacía, con el nombre de la persona y la salida
- [ ] Actualizar README, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
